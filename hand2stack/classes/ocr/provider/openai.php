<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
/**
 * OpenAI (GPT) recognition through the Responses API.
 *
 * GPT receives the same instructions as Claude and DeepSeek
 * (transcription_prompt) and answers in a strict JSON schema, with the text
 * in Mathpix's format, so everything after recognition is shared. The request
 * sets store: false, so OpenAI keeps no conversation state with the image.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_hand2stack\ocr\provider;

use local_hand2stack\ocr\recognizer;
use local_hand2stack\ocr\response_parser;
use local_hand2stack\ocr\stroke_renderer;
use local_hand2stack\ocr\transcription_prompt;

defined('MOODLE_INTERNAL') || die();

final class openai implements recognizer {
    public const NAME = 'openai';

    /** A fast vision model; any current GPT model accepts images. */
    public const DEFAULT_MODEL = 'gpt-6.1-terra';

    /** Reasoning effort, sent explicitly because models differ in their default. */
    public const EFFORTS = ['low', 'medium', 'high'];

    public const DEFAULT_EFFORT = 'medium';

    public const DEFAULT_TIMEOUT = 90;

    private const ENDPOINT = 'https://api.openai.com/v1/responses';

    public function name(): string {
        return self::NAME;
    }

    public static function is_configured(): bool {
        return trim((string)get_config('local_hand2stack', 'openaiapikey')) !== '';
    }

    public function recognize_image(string $filepath, string $filename, string $mimetype): array {
        if (!is_readable($filepath)) {
            throw new \moodle_exception('invaliduploadedfile', 'local_hand2stack');
        }
        return $this->transcribe((string)file_get_contents($filepath), $mimetype);
    }

    public function recognize_strokes(array $x, array $y): array {
        stroke_renderer::validate($x, $y);
        return $this->transcribe(stroke_renderer::to_png($x, $y), 'image/png');
    }

    public static function model(): string {
        $model = trim((string)get_config('local_hand2stack', 'openaimodel'));
        return $model !== '' ? $model : self::DEFAULT_MODEL;
    }

    /** The request body for an image. Public for the tests. */
    public static function request_body(string $imagebytes, string $mimetype): array {
        $effort = (string)get_config('local_hand2stack', 'openaieffort');
        return [
            'model' => self::model(),
            'instructions' => transcription_prompt::SYSTEM,
            'input' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'input_image',
                        'image_url' => 'data:' . $mimetype . ';base64,' . base64_encode($imagebytes),
                        // Full resolution: small handwritten symbols matter.
                        'detail' => 'high'],
                    ['type' => 'input_text', 'text' => 'Transcribe this work.'],
                ],
            ]],
            'text' => ['format' => [
                'type' => 'json_schema',
                'name' => 'transcription',
                'strict' => true,
                'schema' => transcription_prompt::schema(),
            ]],
            'reasoning' => ['effort' => in_array($effort, self::EFFORTS, true) ? $effort : self::DEFAULT_EFFORT],
            'max_output_tokens' => 16000,
            // No server-side state: the learner's image is not kept for later turns.
            'store' => false,
        ];
    }

    private function transcribe(string $imagebytes, string $mimetype): array {
        $apikey = trim((string)get_config('local_hand2stack', 'openaiapikey'));
        if ($apikey === '') {
            throw new \moodle_exception('missingopenaicredentials', 'local_hand2stack');
        }
        // Moodle's \curl needs the PHP extension; say so, as Mathpix does.
        if (!function_exists('curl_init')) {
            throw new \moodle_exception('curlrequired', 'local_hand2stack');
        }
        if (!in_array($mimetype, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
            throw new \moodle_exception('invaliduploadedfile', 'local_hand2stack');
        }
        $payload = json_encode(self::request_body($imagebytes, $mimetype), JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            throw new \moodle_exception('invaliduploadedfile', 'local_hand2stack');
        }

        [$response, $errno, $error, $status] = self::post($payload, [
            'Authorization: Bearer ' . $apikey,
            'Content-Type: application/json',
        ]);
        $answer = self::parse_answer($response, $errno, $error, $status);
        return response_parser::from_transcription($answer['text'], $answer['formulas']);
    }

    /**
     * The transcription in a Responses API response. Public for the tests.
     *
     * @return array ['text' => string, 'formulas' => [[LaTeX, AsciiMath], ...]]
     */
    public static function parse_answer($response, int $errno, string $error, int $status): array {
        if ($response === false || $errno !== 0 || $status === 0) {
            throw new \moodle_exception('openairequestfailed', 'local_hand2stack', '', null, $error);
        }
        $data = json_decode((string)$response, true);
        if (!is_array($data)) {
            throw new \moodle_exception('openaiinvalidresponse', 'local_hand2stack');
        }
        if ($status < 200 || $status >= 300) {
            $message = $data['error']['message'] ?? ('HTTP ' . $status);
            throw new \moodle_exception('openairequestfailed', 'local_hand2stack', '', null, (string)$message);
        }
        if (($data['status'] ?? '') === 'incomplete') {
            // content_filter is a refusal; max_output_tokens cut the JSON short.
            $reason = (string)($data['incomplete_details']['reason'] ?? '');
            throw new \moodle_exception($reason === 'content_filter' ? 'openairefused' : 'openaiinvalidresponse',
                'local_hand2stack', '', null, $reason);
        }
        $text = '';
        // Reasoning items come before the message; only output_text is the answer.
        foreach (is_array($data['output'] ?? null) ? $data['output'] : [] as $item) {
            if (!is_array($item) || ($item['type'] ?? '') !== 'message') {
                continue;
            }
            foreach (is_array($item['content'] ?? null) ? $item['content'] : [] as $part) {
                if (($part['type'] ?? '') === 'refusal') {
                    throw new \moodle_exception('openairefused', 'local_hand2stack', '', null,
                        (string)($part['refusal'] ?? ''));
                }
                if (($part['type'] ?? '') === 'output_text') {
                    $text .= (string)($part['text'] ?? '');
                }
            }
        }
        $answer = transcription_prompt::read_answer($text);
        if ($answer === null) {
            throw new \moodle_exception('openaiinvalidresponse', 'local_hand2stack');
        }
        return $answer;
    }

    /** Send through Moodle's HTTP client, as the other backends do. */
    private static function post(string $payload, array $headers): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $timeout = (int)get_config('local_hand2stack', 'openaitimeout');
        $timeout = $timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT;
        // An LLM can take longer than PHP's time limit where waiting counts.
        \core_php_time_limit::raise($timeout + 30);
        $curl = new \curl();
        $curl->setHeader($headers);
        $body = $curl->post(self::ENDPOINT, $payload, ['CURLOPT_TIMEOUT' => $timeout]);
        $errno = (int)$curl->get_errno();
        $status = (int)($curl->get_info()['http_code'] ?? 0);
        $error = $errno !== 0 ? (string)$curl->error : ($status === 0 ? (string)$body : '');
        return [$body, $errno, $error, $status];
    }
}

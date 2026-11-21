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
 * DeepSeek recognition through its OpenAI-compatible Chat Completions API.
 *
 * DeepSeek receives the same instructions as Claude (transcription_prompt)
 * and returns its transcription in Mathpix's text format, so everything after
 * recognition is shared. Its JSON mode guarantees a JSON object but takes no
 * schema, so the shape is stated in the prompt and checked here.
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

final class deepseek implements recognizer {
    public const NAME = 'deepseek';

    /** The model that accepts images. */
    public const DEFAULT_MODEL = 'deepseek-flash';

    public const DEFAULT_TIMEOUT = 90;

    private const ENDPOINT = 'https://api.deepseek.com/chat/completions';

    public function name(): string {
        return self::NAME;
    }

    public static function is_configured(): bool {
        return trim((string)get_config('local_hand2stack', 'deepseekapikey')) !== '';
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
        $model = trim((string)get_config('local_hand2stack', 'deepseekmodel'));
        return $model !== '' ? $model : self::DEFAULT_MODEL;
    }

    /** The request body for an image. Public for the tests. */
    public static function request_body(string $imagebytes, string $mimetype): array {
        return [
            'model' => self::model(),
            'max_tokens' => 8000,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => transcription_prompt::SYSTEM . "\n\n" . transcription_prompt::JSON_SHAPE],
                ['role' => 'user', 'content' => [
                    ['type' => 'image_url', 'image_url' => [
                        'url' => 'data:' . $mimetype . ';base64,' . base64_encode($imagebytes),
                        // Full resolution: small handwritten symbols matter.
                        'detail' => 'high',
                    ]],
                    ['type' => 'text', 'text' => 'Transcribe this work.'],
                ]],
            ],
        ];
    }

    private function transcribe(string $imagebytes, string $mimetype): array {
        $apikey = trim((string)get_config('local_hand2stack', 'deepseekapikey'));
        if ($apikey === '') {
            throw new \moodle_exception('missingdeepseekcredentials', 'local_hand2stack');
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
     * The transcription in a Chat Completions response. Public for the tests.
     *
     * @return array ['text' => string, 'formulas' => [[LaTeX, AsciiMath], ...]]
     */
    public static function parse_answer($response, int $errno, string $error, int $status): array {
        if ($response === false || $errno !== 0 || $status === 0) {
            throw new \moodle_exception('deepseekrequestfailed', 'local_hand2stack', '', null, $error);
        }
        $data = json_decode((string)$response, true);
        if (!is_array($data)) {
            throw new \moodle_exception('deepseekinvalidresponse', 'local_hand2stack');
        }
        if ($status < 200 || $status >= 300) {
            $message = $data['error']['message'] ?? ('HTTP ' . $status);
            throw new \moodle_exception('deepseekrequestfailed', 'local_hand2stack', '', null, (string)$message);
        }
        $choice = $data['choices'][0] ?? null;
        $finish = (string)($choice['finish_reason'] ?? '');
        if ($finish === 'content_filter') {
            throw new \moodle_exception('deepseekrefused', 'local_hand2stack');
        }
        if ($finish === 'length') {
            throw new \moodle_exception('deepseekinvalidresponse', 'local_hand2stack');
        }
        // The reasoning, if any, is in reasoning_content; the answer is content.
        $answer = transcription_prompt::read_answer((string)($choice['message']['content'] ?? ''));
        if ($answer === null) {
            throw new \moodle_exception('deepseekinvalidresponse', 'local_hand2stack');
        }
        return $answer;
    }

    /** Send through Moodle's HTTP client, as the other backends do. */
    private static function post(string $payload, array $headers): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $timeout = (int)get_config('local_hand2stack', 'deepseektimeout');
        $timeout = $timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT;
        // An LLM can take longer than PHP's time limit where waiting counts.
        \core_php_time_limit::raise($timeout + 30);
        $curl = new \curl();
        $curl->setHeader($headers);
        $body = $curl->post(self::ENDPOINT, $payload,
            ['CURLOPT_TIMEOUT' => $timeout]);
        $errno = (int)$curl->get_errno();
        $status = (int)($curl->get_info()['http_code'] ?? 0);
        $error = $errno !== 0 ? (string)$curl->error : ($status === 0 ? (string)$body : '');
        return [$body, $errno, $error, $status];
    }
}

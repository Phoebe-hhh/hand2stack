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
 * Google Gemini recognition through the generateContent API.
 *
 * Gemini receives the same instructions as the other LLM backends
 * (transcription_prompt) and answers in a JSON schema, with the text in
 * Mathpix's format, so everything after recognition is shared.
 * generateContent is stateless; Google's newer Interactions API stores
 * requests unless told not to, and is not needed for one image.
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

final class gemini implements recognizer {
    public const NAME = 'gemini';

    /** Google's recommended model for new projects; it accepts images. */
    public const DEFAULT_MODEL = 'gemini-4-hydrogen';

    public const DEFAULT_TIMEOUT = 90;

    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    /** Finish reasons that mean Gemini declined the image or its answer. */
    private const REFUSALS = ['SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST', 'SPII', 'IMAGE_SAFETY'];

    public function name(): string {
        return self::NAME;
    }

    public static function is_configured(): bool {
        return trim((string)get_config('local_hand2stack', 'geminiapikey')) !== '';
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
        $model = trim((string)get_config('local_hand2stack', 'geminimodel'));
        return $model !== '' ? $model : self::DEFAULT_MODEL;
    }

    /** The URL for the configured model. Public for the tests. */
    public static function endpoint(): string {
        return sprintf(self::ENDPOINT, rawurlencode(self::model()));
    }

    /** The request body for an image. Public for the tests. */
    public static function request_body(string $imagebytes, string $mimetype): array {
        return [
            'system_instruction' => ['parts' => [['text' => transcription_prompt::SYSTEM]]],
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['inline_data' => ['mime_type' => $mimetype, 'data' => base64_encode($imagebytes)]],
                    ['text' => 'Transcribe this work.'],
                ],
            ]],
            'generationConfig' => [
                'maxOutputTokens' => 16000,
                'responseFormat' => ['text' => [
                    'mimeType' => 'APPLICATION_JSON',
                    'schema' => transcription_prompt::schema(),
                ]],
            ],
        ];
    }

    private function transcribe(string $imagebytes, string $mimetype): array {
        $apikey = trim((string)get_config('local_hand2stack', 'geminiapikey'));
        if ($apikey === '') {
            throw new \moodle_exception('missinggeminicredentials', 'local_hand2stack');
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

        // The key goes in a header, never in the URL, where logs would keep it.
        [$response, $errno, $error, $status] = self::post($payload, [
            'x-goog-api-key: ' . $apikey,
            'Content-Type: application/json',
        ]);
        $answer = self::parse_answer($response, $errno, $error, $status);
        return response_parser::from_transcription($answer['text'], $answer['formulas']);
    }

    /**
     * The transcription in a generateContent response. Public for the tests.
     *
     * @return array ['text' => string, 'formulas' => [[LaTeX, AsciiMath], ...]]
     */
    public static function parse_answer($response, int $errno, string $error, int $status): array {
        if ($response === false || $errno !== 0 || $status === 0) {
            throw new \moodle_exception('geminirequestfailed', 'local_hand2stack', '', null, $error);
        }
        $data = json_decode((string)$response, true);
        if (!is_array($data)) {
            throw new \moodle_exception('geminiinvalidresponse', 'local_hand2stack');
        }
        if ($status < 200 || $status >= 300) {
            $message = $data['error']['message'] ?? ('HTTP ' . $status);
            throw new \moodle_exception('geminirequestfailed', 'local_hand2stack', '', null, (string)$message);
        }
        // A blocked prompt has no candidate, only the reason.
        if (!empty($data['promptFeedback']['blockReason'])) {
            throw new \moodle_exception('geminirefused', 'local_hand2stack', '', null,
                (string)$data['promptFeedback']['blockReason']);
        }
        $candidate = $data['candidates'][0] ?? null;
        $finish = (string)($candidate['finishReason'] ?? '');
        if (in_array($finish, self::REFUSALS, true)) {
            throw new \moodle_exception('geminirefused', 'local_hand2stack', '', null, $finish);
        }
        if ($finish !== '' && $finish !== 'STOP') {
            // MAX_TOKENS cuts the JSON short; RECITATION and others leave no usable answer.
            throw new \moodle_exception('geminiinvalidresponse', 'local_hand2stack', '', null, $finish);
        }
        $text = '';
        foreach (is_array($candidate['content']['parts'] ?? null) ? $candidate['content']['parts'] : [] as $part) {
            // A thought summary is not the answer.
            if (is_array($part) && empty($part['thought']) && is_string($part['text'] ?? null)) {
                $text .= $part['text'];
            }
        }
        $answer = transcription_prompt::read_answer($text);
        if ($answer === null) {
            throw new \moodle_exception('geminiinvalidresponse', 'local_hand2stack');
        }
        return $answer;
    }

    /** Send through Moodle's HTTP client, as the other backends do. */
    private static function post(string $payload, array $headers): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $timeout = (int)get_config('local_hand2stack', 'geminitimeout');
        $timeout = $timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT;
        // An LLM can take longer than PHP's time limit where waiting counts.
        \core_php_time_limit::raise($timeout + 30);
        $curl = new \curl();
        $curl->setHeader($headers);
        $body = $curl->post(self::endpoint(), $payload, ['CURLOPT_TIMEOUT' => $timeout]);
        $errno = (int)$curl->get_errno();
        $status = (int)($curl->get_info()['http_code'] ?? 0);
        $error = $errno !== 0 ? (string)$curl->error : ($status === 0 ? (string)$body : '');
        return [$body, $errno, $error, $status];
    }
}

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
 * Any service with an OpenAI-compatible Chat Completions API, configured by
 * the administrator: a local open model (Ollama, vLLM, LM Studio) or a hosted
 * one (OpenRouter, Groq, Azure OpenAI and others).
 *
 * The administrator gives the full endpoint URL, the model, an optional key
 * and the header it goes in, and how the service returns JSON. The service
 * receives the shared transcription instructions and answers in Mathpix's
 * text format, so everything after recognition is shared with the other
 * backends.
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

final class custom implements recognizer {
    public const NAME = 'custom';

    /** How the service is asked for JSON: a schema it enforces, any JSON object, or only the prompt. */
    public const FORMATS = ['json_schema', 'json_object', 'prompt'];

    public const DEFAULT_FORMAT = 'json_object';

    /**
     * The reasoning_effort to send, or '' to send none. A thinking model may
     * spend the whole token limit thinking; "none" turns that off on services
     * that accept it, such as Ollama.
     */
    public const REASONING = ['', 'none', 'low', 'medium', 'high'];

    public const DEFAULT_AUTH_HEADER = 'Authorization';

    public const DEFAULT_MAX_TOKENS = 8000;

    /** A local model on modest hardware can take a while. */
    public const DEFAULT_TIMEOUT = 120;

    public function name(): string {
        return self::NAME;
    }

    /** An endpoint and a model are enough; a local server needs no key. */
    public static function is_configured(): bool {
        return self::url() !== '' && self::model() !== '';
    }

    /** The administrator's name for the service, shown where backends are chosen. */
    public static function display_name(): string {
        $name = trim((string)get_config('local_hand2stack', 'customname'));
        return $name !== '' ? $name : get_string('recognizer_custom', 'local_hand2stack');
    }

    public static function url(): string {
        return trim((string)get_config('local_hand2stack', 'customurl'));
    }

    public static function model(): string {
        return trim((string)get_config('local_hand2stack', 'custommodel'));
    }

    public static function format(): string {
        $format = (string)get_config('local_hand2stack', 'customformat');
        return in_array($format, self::FORMATS, true) ? $format : self::DEFAULT_FORMAT;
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

    /** The request body for an image. Public for the tests. */
    public static function request_body(string $imagebytes, string $mimetype): array {
        $format = self::format();
        $maxtokens = (int)get_config('local_hand2stack', 'custommaxtokens');
        $system = transcription_prompt::SYSTEM;
        if ($format !== 'json_schema') {
            // Without a schema the service has to be told the shape.
            $system .= "\n\n" . transcription_prompt::JSON_SHAPE;
        }
        $body = [
            'model' => self::model(),
            'max_tokens' => $maxtokens > 0 ? $maxtokens : self::DEFAULT_MAX_TOKENS,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => [
                    ['type' => 'image_url', 'image_url' => [
                        'url' => 'data:' . $mimetype . ';base64,' . base64_encode($imagebytes),
                        'detail' => 'high',
                    ]],
                    ['type' => 'text', 'text' => 'Transcribe this work.'],
                ]],
            ],
        ];
        $reasoning = (string)get_config('local_hand2stack', 'customreasoning');
        if ($reasoning !== '' && in_array($reasoning, self::REASONING, true)) {
            $body['reasoning_effort'] = $reasoning;
        }
        if ($format === 'json_schema') {
            $body['response_format'] = ['type' => 'json_schema', 'json_schema' => [
                'name' => 'transcription',
                'strict' => true,
                'schema' => transcription_prompt::schema(),
            ]];
        } else if ($format === 'json_object') {
            $body['response_format'] = ['type' => 'json_object'];
        }
        return $body;
    }

    /** The request headers. Public for the tests. */
    public static function headers(): array {
        $headers = ['Content-Type: application/json'];
        $key = trim((string)get_config('local_hand2stack', 'customapikey'));
        if ($key !== '') {
            $header = trim((string)get_config('local_hand2stack', 'customauthheader'));
            $header = preg_match('/^[A-Za-z0-9-]+$/', $header) ? $header : self::DEFAULT_AUTH_HEADER;
            $headers[] = strcasecmp($header, 'Authorization') === 0
                ? 'Authorization: Bearer ' . $key : $header . ': ' . $key;
        }
        return $headers;
    }

    private function transcribe(string $imagebytes, string $mimetype): array {
        if (!self::is_configured()) {
            throw new \moodle_exception('missingcustomconfig', 'local_hand2stack');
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

        [$response, $errno, $error, $status] = self::post($payload, self::headers());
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
            throw new \moodle_exception('customrequestfailed', 'local_hand2stack', '', null, $error);
        }
        $data = json_decode((string)$response, true);
        if (!is_array($data)) {
            throw new \moodle_exception('custominvalidresponse', 'local_hand2stack', '', null,
                'HTTP ' . $status . ': ' . substr((string)$response, 0, 200));
        }
        if ($status < 200 || $status >= 300) {
            $message = $data['error']['message'] ?? $data['error'] ?? $data['message'] ?? ('HTTP ' . $status);
            throw new \moodle_exception('customrequestfailed', 'local_hand2stack', '', null,
                is_string($message) ? $message : json_encode($message));
        }
        $choice = $data['choices'][0] ?? null;
        $finish = (string)($choice['finish_reason'] ?? '');
        if ($finish === 'content_filter' || !empty($choice['message']['refusal'])) {
            throw new \moodle_exception('customrefused', 'local_hand2stack');
        }
        if ($finish === 'length') {
            throw new \moodle_exception('custominvalidresponse', 'local_hand2stack', '', null, 'length');
        }
        $answer = self::read_lenient((string)($choice['message']['content'] ?? ''));
        if ($answer === null) {
            throw new \moodle_exception('custominvalidresponse', 'local_hand2stack');
        }
        return $answer;
    }

    /**
     * An open model without enforced JSON may think aloud in <think> tags,
     * wrap its JSON in a code fence or add a sentence around it. Read the
     * JSON object inside; the transcription itself is never altered.
     */
    private static function read_lenient(string $content): ?array {
        $content = trim(preg_replace('/<think>[\s\S]*?<\/think>/i', '', $content));
        $answer = transcription_prompt::read_answer($content);
        if ($answer !== null) {
            return $answer;
        }
        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        return $start === false || $end === false || $end < $start ? null
            : transcription_prompt::read_answer(substr($content, $start, $end - $start + 1));
    }

    /** Send through Moodle's HTTP client, as the other backends do. */
    private static function post(string $payload, array $headers): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $timeout = (int)get_config('local_hand2stack', 'customtimeout');
        $timeout = $timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT;
        $curl = new \curl();
        // Moodle blocks local and private addresses, and ports other than 80
        // and 443, by default; a local model server is usually both. Say so
        // instead of a bare failure.
        if ($curl->get_security()->url_is_blocked(self::url())) {
            throw new \moodle_exception('customurlblocked', 'local_hand2stack', '', null, self::url());
        }
        // An LLM can take longer than PHP's time limit where waiting counts.
        \core_php_time_limit::raise($timeout + 30);
        $curl->setHeader($headers);
        $body = $curl->post(self::url(), $payload, ['CURLOPT_TIMEOUT' => $timeout]);
        $errno = (int)$curl->get_errno();
        $status = (int)($curl->get_info()['http_code'] ?? 0);
        $error = $errno !== 0 ? (string)$curl->error : ($status === 0 ? (string)$body : '');
        return [$body, $errno, $error, $status];
    }
}

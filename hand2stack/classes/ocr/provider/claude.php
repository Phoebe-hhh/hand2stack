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
 * Claude recognition through the Anthropic Messages API.
 *
 * Claude reads the image and returns a transcription in Mathpix's text
 * format (prose with `$...$` and `\[...\]` maths), so the review rows, the
 * Free-text working and the STACK conversion are the same as for Mathpix.
 * Claude returns no AsciiMath: every formula takes the conservative LaTeX
 * path, which keeps ambiguous notation such as p(x) for the learner to decide.
 *
 * Requests go through Moodle's HTTP client rather than the Anthropic PHP SDK,
 * so the site's proxy and HTTP security settings apply, as they do for Mathpix,
 * and the plugin needs no Composer dependencies.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_hand2stack\ocr\provider;

use local_hand2stack\ocr\recognizer;
use local_hand2stack\ocr\response_parser;
use local_hand2stack\ocr\stroke_renderer;

defined('MOODLE_INTERNAL') || die();

final class claude implements recognizer {
    public const NAME = 'claude';

    public const DEFAULT_MODEL = 'claude-opus-5-5';

    public const EFFORTS = ['low', 'medium', 'high'];

    public const DEFAULT_EFFORT = 'medium';

    public const DEFAULT_TIMEOUT = 90;

    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    private const API_VERSION = '2026-10-21';

    /**
     * Models that accept server-side refusal fallbacks. On a safety decline
     * the API re-runs the request on a fallback model within the same call.
     */
    private const FALLBACK_MODELS = ['claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5',
        'claude-fable-5-2', 'claude-fable-5-1'];

    private const FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /**
     * Transcribe, never correct: the plugin assesses what the learner wrote.
     * The format is the one Mathpix's text field uses, which document_builder reads.
     */
    private const SYSTEM_PROMPT = <<<'PROMPT'
You transcribe a learner's handwritten or photographed mathematics for an online assessment system. The transcription is graded, so it must record exactly what the learner wrote.

Rules:
- Transcribe only. Never correct, complete, simplify, reorder or solve anything. If the learner made a mistake, transcribe the mistake. If a step is missing, leave it missing.
- Keep the learner's layout: one line of output for each written line, in reading order. Keep prose words as written, including spelling mistakes.
- Write mathematics as LaTeX. Inside a line of prose, wrap it in single dollar signs: $x+1$. A line that is only mathematics goes on its own between \[ and \], each delimiter on its own line. Several consecutive lines of working (for example a chain of equalities) go in one \[ \begin{aligned} ... \end{aligned} \] block, one written line per row, rows separated by \\.
- Write implicit multiplication as the learner wrote it (2x, not 2 \cdot x). Use \frac, \sqrt, ^{}, _{} and standard function names (\sin, \log, \ln).
- Write a symbol you cannot read as \square. Do not guess a missing or unreadable part.
- Ignore crossed-out writing, doodles and the page background.
- If there is no mathematics or writing at all, return an empty text.
PROMPT;

    public function name(): string {
        return self::NAME;
    }

    public static function is_configured(): bool {
        return trim((string)get_config('local_hand2stack', 'claudeapikey')) !== '';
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

    /** The configured model, or the default when the setting is empty. */
    public static function model(): string {
        $model = trim((string)get_config('local_hand2stack', 'claudemodel'));
        return $model !== '' ? $model : self::DEFAULT_MODEL;
    }

    /**
     * The request body for an image. Public for the tests, which check it
     * without calling the API.
     */
    public static function request_body(string $imagebytes, string $mimetype): array {
        $effort = (string)get_config('local_hand2stack', 'claudeeffort');
        $model = self::model();
        $body = [
            'model' => $model,
            'max_tokens' => 16000,
            'system' => self::SYSTEM_PROMPT,
            'output_config' => [
                // Set explicitly: Claude Opus 5.5's default is medium, other models' high.
                'effort' => in_array($effort, self::EFFORTS, true) ? $effort : self::DEFAULT_EFFORT,
                'format' => [
                    'type' => 'json_schema',
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'text' => [
                                'type' => 'string',
                                'description' => 'The whole transcription: prose with $...$ inline maths and \\[...\\] display maths.',
                            ],
                        ],
                        'required' => ['text'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'messages' => [[
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'image',
                        'source' => [
                            'type' => 'base64',
                            'media_type' => $mimetype,
                            'data' => base64_encode($imagebytes),
                        ],
                    ],
                    ['type' => 'text', 'text' => 'Transcribe this work.'],
                ],
            ]],
        ];
        if (in_array($model, self::FALLBACK_MODELS, true)) {
            $body['fallbacks'] = 'default';
        }
        return $body;
    }

    private function transcribe(string $imagebytes, string $mimetype): array {
        $apikey = trim((string)get_config('local_hand2stack', 'claudeapikey'));
        if ($apikey === '') {
            throw new \moodle_exception('missingclaudecredentials', 'local_hand2stack');
        }
        if (!in_array($mimetype, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true)) {
            throw new \moodle_exception('invaliduploadedfile', 'local_hand2stack');
        }

        $body = self::request_body($imagebytes, $mimetype);
        $headers = [
            'x-api-key: ' . $apikey,
            'anthropic-version: ' . self::API_VERSION,
            'Content-Type: application/json',
        ];
        if (isset($body['fallbacks'])) {
            $headers[] = 'anthropic-beta: ' . self::FALLBACK_BETA;
        }
        $payload = json_encode($body, JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            throw new \moodle_exception('invaliduploadedfile', 'local_hand2stack');
        }

        [$response, $errno, $error, $status] = self::post($payload, $headers);
        return response_parser::from_response(['text' => self::parse_text($response, $errno, $error, $status)]);
    }

    /**
     * The transcription in a Messages API response. Public for the tests.
     */
    public static function parse_text($response, int $errno, string $error, int $status): string {
        if ($response === false || $errno !== 0 || $status === 0) {
            throw new \moodle_exception('clauderequestfailed', 'local_hand2stack', '', null, $error);
        }
        $data = json_decode((string)$response, true);
        if (!is_array($data)) {
            throw new \moodle_exception('claudeinvalidresponse', 'local_hand2stack');
        }
        if ($status < 200 || $status >= 300) {
            $message = $data['error']['message'] ?? ('HTTP ' . $status);
            throw new \moodle_exception('clauderequestfailed', 'local_hand2stack', '', null, (string)$message);
        }
        $stop = (string)($data['stop_reason'] ?? '');
        if ($stop === 'refusal') {
            throw new \moodle_exception('clauderefused', 'local_hand2stack');
        }
        if ($stop === 'max_tokens') {
            throw new \moodle_exception('claudeinvalidresponse', 'local_hand2stack');
        }
        // Thinking and fallback blocks are skipped; the answer is the text.
        $json = '';
        foreach (is_array($data['content'] ?? null) ? $data['content'] : [] as $block) {
            if (is_array($block) && ($block['type'] ?? '') === 'text' && is_string($block['text'] ?? null)) {
                $json .= $block['text'];
            }
        }
        $result = json_decode($json, true);
        if (!is_array($result) || !is_string($result['text'] ?? null)) {
            throw new \moodle_exception('claudeinvalidresponse', 'local_hand2stack');
        }
        return trim($result['text']);
    }

    /** Send through Moodle's HTTP client, as provider\mathpix does. */
    private static function post(string $payload, array $headers): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $timeout = (int)get_config('local_hand2stack', 'claudetimeout');
        $curl = new \curl();
        $curl->setHeader($headers);
        $body = $curl->post(self::ENDPOINT, $payload,
            ['CURLOPT_TIMEOUT' => $timeout > 0 ? $timeout : self::DEFAULT_TIMEOUT]);
        $errno = (int)$curl->get_errno();
        $status = (int)($curl->get_info()['http_code'] ?? 0);
        $error = $errno !== 0 ? (string)$curl->error : ($status === 0 ? (string)$body : '');
        return [$body, $errno, $error, $status];
    }
}

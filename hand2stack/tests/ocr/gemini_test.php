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
namespace local_hand2stack;

use local_hand2stack\ocr\provider\gemini;
use local_hand2stack\ocr\transcription_prompt;

/**
 * Tests for the Google Gemini recognition backend, without calling the API.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_hand2stack\ocr\provider\gemini
 */
final class gemini_test extends \advanced_testcase {
    private static function reply(array $parts, string $finish = 'STOP'): string {
        return json_encode(['candidates' => [[
            'content' => ['role' => 'model', 'parts' => $parts],
            'finishReason' => $finish,
        ]]]);
    }

    private function assert_error(string $code, callable $call): void {
        try {
            $call();
            $this->fail("Expected $code");
        } catch (\moodle_exception $error) {
            $this->assertSame($code, $error->errorcode);
        }
    }

    public function test_the_request_sends_the_image_inline_with_a_json_schema(): void {
        $this->resetAfterTest();
        $body = gemini::request_body('JPEGBYTES', 'image/jpeg');

        $this->assertSame(transcription_prompt::SYSTEM, $body['system_instruction']['parts'][0]['text']);
        $image = $body['contents'][0]['parts'][0]['inline_data'];
        $this->assertSame('image/jpeg', $image['mime_type']);
        $this->assertSame(base64_encode('JPEGBYTES'), $image['data']);
        $format = $body['generationConfig']['responseFormat']['text'];
        $this->assertSame('APPLICATION_JSON', $format['mimeType']);
        $this->assertSame(transcription_prompt::schema(), $format['schema']);
    }

    public function test_the_model_is_in_the_url_and_the_key_is_not(): void {
        $this->resetAfterTest();
        $this->assertSame('https://generativelanguage.googleapis.com/v1beta/models/gemini-4-hydrogen:generateContent',
            gemini::endpoint());
        set_config('geminimodel', 'gemini-3.5-flash-lite', 'local_hand2stack');
        $this->assertStringContainsString('/models/gemini-3.5-flash-lite:generateContent', gemini::endpoint());
        set_config('geminiapikey', 'secret-key', 'local_hand2stack');
        $this->assertStringNotContainsString('secret-key', gemini::endpoint());
    }

    public function test_the_answer_skips_thought_parts(): void {
        $answer = gemini::parse_answer(self::reply([
            ['text' => 'Let me look at the image.', 'thought' => true],
            ['text' => json_encode(['text' => 'So $x=2$', 'formulas' => [['latex' => 'x=2', 'asciimath' => 'x=2']]])],
        ]), 0, '', 200);
        $this->assertSame(['text' => 'So $x=2$', 'formulas' => [['x=2', 'x=2']]], $answer);
    }

    public function test_a_blocked_image_is_a_refusal(): void {
        $this->assert_error('geminirefused', static function() {
            gemini::parse_answer(json_encode(['promptFeedback' => ['blockReason' => 'SAFETY']]), 0, '', 200);
        });
        $this->assert_error('geminirefused', static function() {
            gemini::parse_answer(self::reply([], 'IMAGE_SAFETY'), 0, '', 200);
        });
    }

    public function test_a_cut_short_or_unusable_answer_is_invalid(): void {
        $this->assert_error('geminiinvalidresponse', static function() {
            gemini::parse_answer(self::reply([['text' => '{"text": "So']], 'MAX_TOKENS'), 0, '', 200);
        });
        $this->assert_error('geminiinvalidresponse', static function() {
            gemini::parse_answer(self::reply([['text' => 'not json']]), 0, '', 200);
        });
        $this->assert_error('geminiinvalidresponse', static function() {
            gemini::parse_answer('<html>502</html>', 0, '', 502);
        });
    }

    public function test_an_api_error_reports_its_message(): void {
        try {
            gemini::parse_answer(json_encode(['error' => ['code' => 400, 'message' => 'API key not valid.',
                'status' => 'INVALID_ARGUMENT']]), 0, '', 400);
            $this->fail('Expected an error');
        } catch (\moodle_exception $error) {
            $this->assertSame('geminirequestfailed', $error->errorcode);
            $this->assertSame('API key not valid.', $error->debuginfo);
        }
    }

    public function test_a_missing_key_fails_before_any_request(): void {
        $this->resetAfterTest();
        set_config('geminiapikey', '', 'local_hand2stack');
        $this->assertFalse(gemini::is_configured());
        $this->assert_error('missinggeminicredentials', static function() {
            (new gemini())->recognize_strokes([[0, 10]], [[0, 10]]);
        });
    }
}

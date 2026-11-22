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

use local_hand2stack\ocr\provider\openai;
use local_hand2stack\ocr\transcription_prompt;

/**
 * Tests for the OpenAI (GPT) recognition backend, without calling the API.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_hand2stack\ocr\provider\openai
 */
final class openai_test extends \advanced_testcase {
    private static function reply(array $content, string $status = 'completed', ?string $reason = null): string {
        return json_encode([
            'object' => 'response',
            'status' => $status,
            'incomplete_details' => $reason === null ? null : ['reason' => $reason],
            'output' => [
                ['type' => 'reasoning', 'summary' => []],
                ['type' => 'message', 'role' => 'assistant', 'content' => $content],
            ],
        ]);
    }

    private static function text(string $json): array {
        return [['type' => 'output_text', 'text' => $json]];
    }

    private function assert_error(string $code, callable $call): void {
        try {
            $call();
            $this->fail("Expected $code");
        } catch (\moodle_exception $error) {
            $this->assertSame($code, $error->errorcode);
        }
    }

    public function test_the_request_uses_a_strict_schema_and_stores_nothing(): void {
        $this->resetAfterTest();
        $body = openai::request_body('PNGBYTES', 'image/png');

        $this->assertSame(openai::DEFAULT_MODEL, $body['model']);
        $this->assertSame(transcription_prompt::SYSTEM, $body['instructions']);
        $this->assertFalse($body['store']);
        $this->assertSame('json_schema', $body['text']['format']['type']);
        $this->assertTrue($body['text']['format']['strict']);
        $this->assertSame(transcription_prompt::schema(), $body['text']['format']['schema']);
        $this->assertSame(['effort' => 'medium'], $body['reasoning']);
        $image = $body['input'][0]['content'][0];
        $this->assertSame('input_image', $image['type']);
        $this->assertSame('data:image/png;base64,' . base64_encode('PNGBYTES'), $image['image_url']);
        $this->assertSame('high', $image['detail']);
    }

    public function test_the_configured_model_and_effort_are_used(): void {
        $this->resetAfterTest();
        set_config('openaimodel', 'gpt-6.2-sol', 'local_hand2stack');
        set_config('openaieffort', 'low', 'local_hand2stack');
        $body = openai::request_body('x', 'image/png');
        $this->assertSame('gpt-6.2-sol', $body['model']);
        $this->assertSame('low', $body['reasoning']['effort']);
        set_config('openaieffort', 'ludicrous', 'local_hand2stack');
        $this->assertSame('medium', openai::request_body('x', 'image/png')['reasoning']['effort']);
    }

    public function test_the_answer_skips_reasoning_items(): void {
        $answer = openai::parse_answer(self::reply(self::text(json_encode([
            'text' => 'So $x=2$', 'formulas' => [['latex' => 'x=2', 'asciimath' => 'x=2']],
        ]))), 0, '', 200);
        $this->assertSame(['text' => 'So $x=2$', 'formulas' => [['x=2', 'x=2']]], $answer);
    }

    public function test_a_refusal_is_an_error_not_an_empty_result(): void {
        $this->assert_error('openairefused', static function() {
            openai::parse_answer(self::reply([['type' => 'refusal', 'refusal' => 'No.']]), 0, '', 200);
        });
        $this->assert_error('openairefused', static function() {
            openai::parse_answer(self::reply([], 'incomplete', 'content_filter'), 0, '', 200);
        });
    }

    public function test_a_cut_short_answer_is_invalid(): void {
        $this->assert_error('openaiinvalidresponse', static function() {
            openai::parse_answer(self::reply(self::text('{"text": "So'), 'incomplete', 'max_output_tokens'), 0, '', 200);
        });
        $this->assert_error('openaiinvalidresponse', static function() {
            openai::parse_answer(self::reply(self::text('not json')), 0, '', 200);
        });
    }

    public function test_an_api_error_reports_its_message(): void {
        try {
            openai::parse_answer(json_encode(['error' => ['message' => 'Incorrect API key provided']]), 0, '', 401);
            $this->fail('Expected an error');
        } catch (\moodle_exception $error) {
            $this->assertSame('openairequestfailed', $error->errorcode);
            $this->assertSame('Incorrect API key provided', $error->debuginfo);
        }
        $this->assert_error('openairequestfailed', static function() {
            openai::parse_answer(false, 28, 'timeout', 0);
        });
    }

    public function test_a_missing_key_fails_before_any_request(): void {
        $this->resetAfterTest();
        set_config('openaiapikey', '', 'local_hand2stack');
        $this->assertFalse(openai::is_configured());
        $this->assert_error('missingopenaicredentials', static function() {
            (new openai())->recognize_strokes([[0, 10]], [[0, 10]]);
        });
    }
}

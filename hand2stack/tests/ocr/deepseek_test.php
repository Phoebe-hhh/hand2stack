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

use local_hand2stack\ocr\provider\deepseek;
use local_hand2stack\ocr\transcription_prompt;

/**
 * Tests for the DeepSeek recognition backend, without calling the API.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_hand2stack\ocr\provider\deepseek
 */
final class deepseek_test extends \advanced_testcase {
    private static function reply(?string $content, string $finish = 'stop'): string {
        return json_encode(['choices' => [[
            'index' => 0,
            'message' => ['role' => 'assistant', 'content' => $content, 'reasoning_content' => 'thinking...'],
            'finish_reason' => $finish,
        ]]]);
    }

    public function test_the_request_sends_the_image_as_a_data_url_in_json_mode(): void {
        $this->resetAfterTest();
        $body = deepseek::request_body('JPEGBYTES', 'image/jpeg');

        $this->assertSame(deepseek::DEFAULT_MODEL, $body['model']);
        $this->assertSame(['type' => 'json_object'], $body['response_format']);
        $this->assertSame('system', $body['messages'][0]['role']);
        // The same instructions as Claude, plus the JSON shape JSON mode needs in the prompt.
        $this->assertStringStartsWith(transcription_prompt::SYSTEM, $body['messages'][0]['content']);
        $this->assertStringContainsString('{"text":', $body['messages'][0]['content']);
        $this->assertStringContainsString('"formulas":', $body['messages'][0]['content']);
        $image = $body['messages'][1]['content'][0];
        $this->assertSame('image_url', $image['type']);
        $this->assertSame('data:image/jpeg;base64,' . base64_encode('JPEGBYTES'), $image['image_url']['url']);
    }

    public function test_the_configured_model_is_used(): void {
        $this->resetAfterTest();
        set_config('deepseekmodel', 'deepseek-v4-pro', 'local_hand2stack');
        $this->assertSame('deepseek-v4-pro', deepseek::request_body('x', 'image/png')['model']);
    }

    public function test_the_transcription_is_the_content_not_the_reasoning(): void {
        $this->assertSame(['text' => '$x=2$', 'formulas' => [['x=2', 'x=2']]], deepseek::parse_answer(
            self::reply('{"text": " $x=2$ ", "formulas": [{"latex": "x=2", "asciimath": "x=2"}]}'), 0, '', 200));
    }

    public function test_a_content_filter_stop_is_a_refusal(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('deepseekrefused', 'local_hand2stack'));
        deepseek::parse_answer(self::reply('', 'content_filter'), 0, '', 200);
    }

    public function test_a_truncated_reply_is_an_invalid_response(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('deepseekinvalidresponse', 'local_hand2stack'));
        deepseek::parse_answer(self::reply('{"text": "x', 'length'), 0, '', 200);
    }

    public function test_json_without_the_text_field_is_an_invalid_response(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('deepseekinvalidresponse', 'local_hand2stack'));
        deepseek::parse_answer(self::reply('{"latex": "x=2"}'), 0, '', 200);
    }

    public function test_an_api_error_reports_its_message(): void {
        $response = json_encode(['error' => ['message' => 'Authentication Fails', 'type' => 'authentication_error']]);
        try {
            deepseek::parse_answer($response, 0, '', 401);
            $this->fail('An HTTP 401 must fail.');
        } catch (\moodle_exception $error) {
            $this->assertSame('deepseekrequestfailed', $error->errorcode);
            $this->assertSame('Authentication Fails', $error->debuginfo);
        }
    }

    public function test_a_missing_key_is_reported_before_any_request(): void {
        $this->resetAfterTest();
        set_config('deepseekapikey', '', 'local_hand2stack');
        $this->assertFalse(deepseek::is_configured());
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('missingdeepseekcredentials', 'local_hand2stack'));
        (new deepseek())->recognize_strokes([[0, 10]], [[0, 10]]);
    }
}

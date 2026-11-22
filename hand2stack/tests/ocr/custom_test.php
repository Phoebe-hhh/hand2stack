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

use local_hand2stack\ocr\provider\custom;
use local_hand2stack\ocr\recognizer_factory;
use local_hand2stack\ocr\transcription_prompt;

/**
 * Tests for the custom OpenAI-compatible recognition backend, without calling it.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_hand2stack\ocr\provider\custom
 */
final class custom_test extends \advanced_testcase {
    private static function reply(?string $content, string $finish = 'stop'): string {
        return json_encode(['choices' => [[
            'message' => ['role' => 'assistant', 'content' => $content],
            'finish_reason' => $finish,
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

    private function configure(array $settings): void {
        foreach ($settings as $name => $value) {
            set_config($name, $value, 'local_hand2stack');
        }
    }

    public function test_an_endpoint_and_a_model_are_enough(): void {
        $this->resetAfterTest();
        $this->configure(['customurl' => '', 'custommodel' => '', 'customapikey' => '']);
        $this->assertFalse(custom::is_configured());
        $this->assert_error('missingcustomconfig', static function() {
            (new custom())->recognize_strokes([[0, 10]], [[0, 10]]);
        });
        $this->configure(['customurl' => 'http://localhost:11434/v1/chat/completions', 'custommodel' => 'qwen2.5vl:7b']);
        $this->assertTrue(custom::is_configured());
        // No key needed, and the quiz settings page then offers it.
        $this->assertArrayHasKey('custom', recognizer_factory::quiz_choices());
    }

    public function test_the_administrator_names_the_service(): void {
        $this->resetAfterTest();
        $this->configure(['customname' => '']);
        $this->assertSame(get_string('recognizer_custom', 'local_hand2stack'), recognizer_factory::choices()['custom']);
        $this->configure(['customname' => 'Qwen on our GPU server']);
        $this->assertSame('Qwen on our GPU server', recognizer_factory::choices()['custom']);
    }

    public function test_each_json_format_asks_for_json_its_own_way(): void {
        $this->resetAfterTest();
        $this->configure(['custommodel' => 'qwen2.5vl:7b', 'customformat' => 'json_schema']);
        $body = custom::request_body('PNG', 'image/png');
        $this->assertSame('qwen2.5vl:7b', $body['model']);
        $this->assertSame('json_schema', $body['response_format']['type']);
        $this->assertSame(transcription_prompt::schema(), $body['response_format']['json_schema']['schema']);
        $this->assertSame(transcription_prompt::SYSTEM, $body['messages'][0]['content']);
        $this->assertSame('data:image/png;base64,' . base64_encode('PNG'), $body['messages'][1]['content'][0]['image_url']['url']);

        $this->configure(['customformat' => 'json_object']);
        $body = custom::request_body('PNG', 'image/png');
        $this->assertSame(['type' => 'json_object'], $body['response_format']);
        $this->assertStringContainsString(transcription_prompt::JSON_SHAPE, $body['messages'][0]['content']);

        $this->configure(['customformat' => 'prompt', 'custommaxtokens' => 3000]);
        $body = custom::request_body('PNG', 'image/png');
        $this->assertArrayNotHasKey('response_format', $body);
        $this->assertArrayNotHasKey('reasoning_effort', $body);
        $this->configure(['customreasoning' => 'none']);
        $this->assertSame('none', custom::request_body('PNG', 'image/png')['reasoning_effort']);
        $this->assertStringContainsString(transcription_prompt::JSON_SHAPE, $body['messages'][0]['content']);
        $this->assertSame(3000, $body['max_tokens']);
    }

    public function test_the_key_goes_in_the_configured_header(): void {
        $this->resetAfterTest();
        $this->configure(['customapikey' => '']);
        $this->assertSame(['Content-Type: application/json'], custom::headers());
        $this->configure(['customapikey' => 'sk-1', 'customauthheader' => 'Authorization']);
        $this->assertContains('Authorization: Bearer sk-1', custom::headers());
        $this->configure(['customauthheader' => 'api-key']);
        $this->assertContains('api-key: sk-1', custom::headers());
        // A malformed header name cannot inject another header.
        $this->configure(['customauthheader' => "x\r\nEvil: 1"]);
        $this->assertContains('Authorization: Bearer sk-1', custom::headers());
    }

    public function test_an_open_model_reply_is_read_leniently(): void {
        $json = json_encode(['text' => 'So $x=2$', 'formulas' => [['latex' => 'x=2', 'asciimath' => 'x=2']]]);
        $expected = ['text' => 'So $x=2$', 'formulas' => [['x=2', 'x=2']]];
        $this->assertSame($expected, custom::parse_answer(self::reply($json), 0, '', 200));
        $this->assertSame($expected, custom::parse_answer(self::reply("```json\n$json\n```"), 0, '', 200));
        $this->assertSame($expected, custom::parse_answer(
            self::reply("<think>The image shows x=2.</think>\nHere is the transcription:\n$json"), 0, '', 200));
        $this->assert_error('custominvalidresponse', static function() {
            custom::parse_answer(self::reply('I cannot read this image.'), 0, '', 200);
        });
    }

    public function test_failures_are_reported(): void {
        $this->assert_error('customrefused', static function() {
            custom::parse_answer(self::reply(null, 'content_filter'), 0, '', 200);
        });
        $this->assert_error('custominvalidresponse', static function() {
            custom::parse_answer(self::reply('{"text": "So', 'length'), 0, '', 200);
        });
        try {
            custom::parse_answer(json_encode(['error' => 'model "qwen" not found, try pulling it first']), 0, '', 404);
            $this->fail('Expected an error');
        } catch (\moodle_exception $error) {
            $this->assertSame('customrequestfailed', $error->errorcode);
            $this->assertSame('model "qwen" not found, try pulling it first', $error->debuginfo);
        }
        $this->assert_error('customrequestfailed', static function() {
            custom::parse_answer(false, 7, 'Failed to connect', 0);
        });
    }

    public function test_a_blocked_local_address_says_so(): void {
        $this->resetAfterTest();
        // Moodle's default HTTP security blocks localhost and port 11434.
        set_config('curlsecurityblockedhosts', "127.0.0.0/8\nlocalhost");
        set_config('curlsecurityallowedport', "443\n80");
        $this->configure(['customurl' => 'http://localhost:11434/v1/chat/completions', 'custommodel' => 'qwen2.5vl:7b']);
        $this->assert_error('customurlblocked', static function() {
            (new custom())->recognize_strokes([[0, 10]], [[0, 10]]);
        });
    }
}

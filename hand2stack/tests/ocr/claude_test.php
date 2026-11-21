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

use local_hand2stack\ocr\provider\claude;
use local_hand2stack\ocr\response_parser;
use local_hand2stack\ocr\stroke_renderer;

/**
 * Tests for the Claude recognition backend, without calling the API.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_hand2stack\ocr\provider\claude
 * @covers     \local_hand2stack\ocr\stroke_renderer
 */
final class claude_test extends \advanced_testcase {
    private static function reply(array $content, string $stop = 'end_turn'): string {
        return json_encode(['type' => 'message', 'content' => $content, 'stop_reason' => $stop]);
    }

    public function test_the_request_asks_for_a_json_transcription_of_the_image(): void {
        $this->resetAfterTest();
        $body = claude::request_body('PNGBYTES', 'image/png');

        $this->assertSame(claude::DEFAULT_MODEL, $body['model']);
        $this->assertSame('medium', $body['output_config']['effort']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        $this->assertSame(['text', 'formulas'], $body['output_config']['format']['schema']['required']);
        $image = $body['messages'][0]['content'][0];
        $this->assertSame('image', $image['type']);
        $this->assertSame('image/png', $image['source']['media_type']);
        $this->assertSame(base64_encode('PNGBYTES'), $image['source']['data']);
        $this->assertStringContainsString('Never correct', $body['system']);
        $this->assertArrayNotHasKey('thinking', $body);
        $this->assertSame('default', $body['fallbacks']);
    }

    public function test_a_model_without_server_side_fallbacks_is_sent_none(): void {
        $this->resetAfterTest();
        set_config('claudemodel', 'claude-haiku-5-5', 'local_hand2stack');
        set_config('claudeeffort', 'high', 'local_hand2stack');
        $body = claude::request_body('x', 'image/jpeg');

        $this->assertSame('claude-haiku-5-5', $body['model']);
        $this->assertSame('high', $body['output_config']['effort']);
        $this->assertArrayNotHasKey('fallbacks', $body);
    }

    public function test_the_transcription_is_read_past_thinking_and_fallback_blocks(): void {
        $response = self::reply([
            ['type' => 'thinking', 'thinking' => ''],
            ['type' => 'fallback', 'from' => ['model' => 'a'], 'to' => ['model' => 'b']],
            ['type' => 'text', 'text' => json_encode(['text' => " So \$x=2\$ \n",
                'formulas' => [['latex' => 'x=2', 'asciimath' => 'x=2']]])],
        ]);
        $this->assertSame(['text' => 'So $x=2$', 'formulas' => [['x=2', 'x=2']]],
            claude::parse_answer($response, 0, '', 200));
    }

    public function test_a_refusal_is_an_error_not_an_empty_result(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('clauderefused', 'local_hand2stack'));
        claude::parse_answer(self::reply([], 'refusal'), 0, '', 200);
    }

    public function test_an_api_error_reports_its_message(): void {
        $response = json_encode(['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']]);
        try {
            claude::parse_answer($response, 0, '', 401);
            $this->fail('An HTTP 401 must fail.');
        } catch (\moodle_exception $error) {
            $this->assertSame('clauderequestfailed', $error->errorcode);
            $this->assertSame('invalid x-api-key', $error->debuginfo);
        }
    }

    public function test_text_that_is_not_the_schema_is_an_invalid_response(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('claudeinvalidresponse', 'local_hand2stack'));
        claude::parse_answer(self::reply([['type' => 'text', 'text' => 'x=2']]), 0, '', 200);
    }

    public function test_a_truncated_reply_is_an_invalid_response(): void {
        $this->expectException(\moodle_exception::class);
        claude::parse_answer(self::reply([['type' => 'text', 'text' => '{"text": "x']], 'max_tokens'), 0, '', 200);
    }

    public function test_a_transcription_becomes_review_rows_on_the_latex_path(): void {
        $text = "First \$p(x)=2x\$ so\n\\[\n\\begin{aligned}\n2x+4 & =10 \\\\\nx & =3\n\\end{aligned}\n\\]";
        $result = response_parser::from_response(['text' => $text]);

        $this->assertSame('', $result['raw_asciimath']);
        $stacks = array_values(array_filter(array_column($result['lines'], 'stack')));
        $this->assertContains('x=3', $stacks);
        $this->assertSame('x=3', $result['stack']);
        // No Mathpix AsciiMath: no row is marked as such.
        foreach ($result['lines'] as $line) {
            $this->assertEmpty($line['ascii_from_mathpix'] ?? false);
        }
    }

    public function test_free_text_shows_the_llm_asciimath_but_the_rows_keep_the_latex_path(): void {
        $text = "Since \$x \\neq -1\$, \$\\frac{\\pi \\theta}{2}\$ and\n\\[\n\\begin{aligned}\nf(2) & =2-1+\\sqrt{8} \\\\\n& =1+2 \\sqrt{2}\n\\end{aligned}\n\\]";
        $formulas = [
            // Copied with different spacing: paired by order, all three match.
            ['x\\neq-1', 'x!=-1'],
            ['\\frac{\\pi\\theta}{2}', '(pi theta)/(2)'],
            ['\\begin{aligned} f(2)&=2-1+\\sqrt{8}\\\\&=1+2\\sqrt{2}\\end{aligned}', '{:[f(2)=2-1+sqrt8],[=1+2sqrt2]:}'],
        ];
        $result = response_parser::from_transcription($text, $formulas);

        $this->assertStringContainsString('`x!=-1`', $result['freetext']);
        $this->assertStringContainsString('`(pi theta)/(2)`', $result['freetext']);
        $this->assertStringContainsString('=1+2sqrt2', $result['freetext']);
        $this->assertStringNotContainsString('not(', $result['freetext']);
        $this->assertStringNotContainsString('%pi', $result['freetext']);
        // The algebraic rows never receive the LLM's AsciiMath.
        $this->assertSame('', $result['raw_asciimath']);
        foreach ($result['lines'] as $line) {
            $this->assertEmpty($line['ascii_from_mathpix'] ?? false);
        }
    }

    public function test_a_formula_list_that_does_not_match_the_text_falls_back_to_latex(): void {
        $text = "So \$x \\neq -1\$ and \$y=2\$";
        // One formula missing: paired by LaTeX, and the unmatched one is converted from LaTeX.
        $result = response_parser::from_transcription($text, [['y=2', 'y=2']]);
        $this->assertStringContainsString('`y=2`', $result['freetext']);
        $this->assertStringNotContainsString('x!=-1', $result['freetext']);
    }

    public function test_prose_without_formulas_stays_prose(): void {
        $result = response_parser::from_transcription('I could not solve it', []);
        $this->assertSame('', $result['raw_latex']);
        $this->assertSame('', $result['stack']);
        $this->assertStringNotContainsString('*', $result['freetext']);
        foreach ($result['lines'] as $line) {
            $this->assertSame('', $line['stack']);
        }
    }

    public function test_the_first_formula_is_the_raw_latex(): void {
        $result = response_parser::from_transcription("So \$x \\neq -1\$\nthen \$y=2\$", []);
        $this->assertSame('x \\neq -1', $result['raw_latex']);
    }

    public function test_a_malformed_formula_entry_is_dropped(): void {
        $answer = \local_hand2stack\ocr\transcription_prompt::read_answer(json_encode([
            'text' => '$x=1$',
            'formulas' => [['latex' => 'x=1'], ['latex' => 'x=1', 'asciimath' => ' '], 'x=1',
                ['latex' => 'x=1', 'asciimath' => 'x=1']],
        ]));
        $this->assertSame([['x=1', 'x=1']], $answer['formulas']);
    }

    public function test_strokes_are_drawn_as_a_png_that_keeps_their_proportions(): void {
        $png = stroke_renderer::to_png([[0, 100, 200], [50]], [[0, 50, 0], [25]]);
        $this->assertSame("\x89PNG", substr($png, 0, 4));
        [$width, $height] = getimagesizefromstring($png);
        $this->assertSame(1400 + 48, $width);
        $this->assertSame(350 + 48, $height);
    }

    public function test_mismatched_strokes_are_refused_before_drawing(): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('invalidstrokes', 'local_hand2stack'));
        stroke_renderer::validate([[1, 2]], [[1]]);
    }
}

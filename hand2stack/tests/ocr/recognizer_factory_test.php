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

use local_hand2stack\local\input_mode;
use local_hand2stack\ocr\provider\mathpix;
use local_hand2stack\ocr\recognizer;
use local_hand2stack\ocr\recognizer_factory;

/**
 * Tests for choosing the recognition backend.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_hand2stack\ocr\recognizer_factory
 */
final class recognizer_factory_test extends \advanced_testcase {
    public function test_a_model_id_keeps_its_dots(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $setting = new \admin_setting_configtext('local_hand2stack/claudemodel', '', '', '',
            recognizer_factory::MODEL_ID_PARAM);
        $this->assertTrue($setting->validate('deepseek-v3.2'));
        $this->assertTrue($setting->validate('claude-opus-5-5'));
        $this->assertNotTrue($setting->validate('model; rm -rf'));
    }

    public function test_a_quiz_lists_only_backends_with_a_key(): void {
        $this->resetAfterTest();
        set_config('mathpixappid', 'id', 'local_hand2stack');
        set_config('mathpixappkey', 'key', 'local_hand2stack');
        set_config('claudeapikey', 'sk-test', 'local_hand2stack');
        set_config('deepseekapikey', '', 'local_hand2stack');

        $this->assertSame(['mathpix', 'claude'], array_keys(recognizer_factory::quiz_choices()));
        // A quiz that saved DeepSeek before its key was removed still shows it, marked.
        $choices = recognizer_factory::quiz_choices('deepseek');
        $this->assertSame(['mathpix', 'claude', 'deepseek'], array_keys($choices));
        $this->assertStringContainsString('not configured', $choices['deepseek']);
    }

    public function test_a_site_that_never_chose_uses_mathpix(): void {
        $this->resetAfterTest();
        unset_config('recognizer', 'local_hand2stack');

        $this->assertSame(mathpix::NAME, recognizer_factory::site_choice());
        $this->assertInstanceOf(mathpix::class, recognizer_factory::for_request());
    }

    public function test_an_unknown_saved_backend_falls_back_to_mathpix(): void {
        $this->resetAfterTest();
        // A setting saved by a later version, after a downgrade.
        set_config('recognizer', 'removedbackend', 'local_hand2stack');

        $this->assertSame(mathpix::NAME, recognizer_factory::site_choice());
    }

    public function test_every_choice_creates_its_backend(): void {
        foreach (array_keys(recognizer_factory::choices()) as $name) {
            $backend = recognizer_factory::create($name);
            $this->assertInstanceOf(recognizer::class, $backend);
            $this->assertSame($name, $backend->name());
        }
    }

    public function test_an_unknown_name_is_a_coding_error(): void {
        $this->expectException(\coding_exception::class);
        recognizer_factory::create('nosuchbackend');
    }

    public function test_mathpix_is_configured_only_with_both_credentials(): void {
        $this->resetAfterTest();
        set_config('mathpixappid', 'id', 'local_hand2stack');
        set_config('mathpixappkey', '', 'local_hand2stack');
        $this->assertFalse(mathpix::is_configured());

        set_config('mathpixappkey', 'key', 'local_hand2stack');
        $this->assertTrue(mathpix::is_configured());
    }
    public function test_a_quiz_keeps_its_own_backend_choice(): void {
        $this->resetAfterTest();
        input_mode::set_recognizer_for_cm(42, mathpix::NAME);

        $this->assertSame(mathpix::NAME, input_mode::recognizer_for_cm(42));
        $this->assertSame(mathpix::NAME, recognizer_factory::choice_for_cm(42));
    }

    public function test_a_quiz_on_the_site_default_stores_no_row(): void {
        global $DB;
        $this->resetAfterTest();
        input_mode::set_recognizer_for_cm(43, '');

        $this->assertFalse($DB->record_exists('local_hand2stack_cm', ['cmid' => 43]));
        $this->assertSame('', input_mode::recognizer_for_cm(43));
    }

    public function test_a_backend_removed_since_the_quiz_chose_it_falls_back_to_the_site(): void {
        global $DB;
        $this->resetAfterTest();
        $DB->insert_record('local_hand2stack_cm', (object)[
            'cmid' => 44, 'inputmode' => input_mode::NORMAL, 'identified' => 0,
            'recognizer' => 'removedbackend', 'timemodified' => time(),
        ]);

        $this->assertSame(recognizer_factory::site_choice(), recognizer_factory::choice_for_cm(44));
    }

    public function test_the_site_can_force_its_backend_on_every_quiz(): void {
        global $DB;
        $this->resetAfterTest();
        // A quiz whose own choice is not the site's.
        $DB->insert_record('local_hand2stack_cm', (object)[
            'cmid' => 45, 'inputmode' => input_mode::NORMAL, 'identified' => 0,
            'recognizer' => 'otherbackend', 'timemodified' => time(),
        ]);
        set_config('recognizerforce', 1, 'local_hand2stack');

        $this->assertTrue(recognizer_factory::site_forced());
        $this->assertSame(recognizer_factory::site_choice(), recognizer_factory::choice_for_cm(45));
        // The quiz's choice is kept for when the override is turned off.
        $this->assertSame('otherbackend', input_mode::recognizer_for_cm(45));
    }

    public function test_a_mobile_session_uses_the_backend_saved_when_it_opened(): void {
        $this->resetAfterTest();
        $this->assertSame(mathpix::NAME, recognizer_factory::saved(mathpix::NAME)->name());
        $this->assertSame(recognizer_factory::site_choice(), recognizer_factory::saved(null)->name());
        $this->assertSame(recognizer_factory::site_choice(), recognizer_factory::saved('removedbackend')->name());
    }
}

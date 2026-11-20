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
    public function test_a_site_that_never_chose_uses_mathpix(): void {
        $this->resetAfterTest();
        unset_config('recognizer', 'local_hand2stack');

        $this->assertSame(mathpix::NAME, recognizer_factory::site_choice());
        $this->assertInstanceOf(mathpix::class, recognizer_factory::get());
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
}

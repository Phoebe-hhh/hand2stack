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
 * A recognition backend: turns an image or digital ink into the result the browser receives.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_hand2stack\ocr;

defined('MOODLE_INTERNAL') || die();

interface recognizer {
    /** The short name stored in settings and written to the research log. */
    public function name(): string;

    /**
     * Recognize an uploaded image.
     *
     * @return array the keys response_parser::parse() returns
     */
    public function recognize_image(string $filepath, string $filename, string $mimetype): array;

    /**
     * Recognize pen strokes, one x and one y array per stroke.
     *
     * @return array the keys response_parser::parse() returns
     */
    public function recognize_strokes(array $x, array $y): array;
}

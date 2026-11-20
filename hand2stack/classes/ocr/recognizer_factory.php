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
 * Choose the recognition backend for a request.
 *
 * The site administrator picks the backend in the plugin settings. Mathpix is
 * the default, so a site that never visits the setting keeps the behaviour of
 * 0.6.3 and earlier.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_hand2stack\ocr;

use local_hand2stack\ocr\provider\mathpix;

defined('MOODLE_INTERNAL') || die();

final class recognizer_factory {
    public const DEFAULT = mathpix::NAME;

    /** Every backend, by the name stored in the setting. */
    private const PROVIDERS = [
        mathpix::NAME => mathpix::class,
    ];

    /** Backend names with their display names, for the settings page. */
    public static function choices(): array {
        $choices = [];
        foreach (array_keys(self::PROVIDERS) as $name) {
            $choices[$name] = get_string('recognizer_' . $name, 'local_hand2stack');
        }
        return $choices;
    }

    /** The site's chosen backend name; an unknown or empty value means the default. */
    public static function site_choice(): string {
        $name = (string)get_config('local_hand2stack', 'recognizer');
        return isset(self::PROVIDERS[$name]) ? $name : self::DEFAULT;
    }

    /** The backend that serves recognition requests. */
    public static function get(): recognizer {
        return self::create(self::site_choice());
    }

    public static function create(string $name): recognizer {
        if (!isset(self::PROVIDERS[$name])) {
            throw new \coding_exception('Unknown Hand2STACK recognizer: ' . $name);
        }
        $class = self::PROVIDERS[$name];
        return new $class();
    }
}

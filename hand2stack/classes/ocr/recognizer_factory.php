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
 * The site administrator picks the site's backend in the plugin settings, and
 * a teacher may pick another for one quiz on its settings page. The
 * administrator can also force the site's backend on every quiz, whatever the
 * quizzes chose. Mathpix is the default, so a site that never visits the
 * settings keeps the behaviour of 0.6.3 and earlier.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_hand2stack\ocr;

use local_hand2stack\local\input_mode;
use local_hand2stack\ocr\provider\claude;
use local_hand2stack\ocr\provider\custom;
use local_hand2stack\ocr\provider\deepseek;
use local_hand2stack\ocr\provider\gemini;
use local_hand2stack\ocr\provider\mathpix;
use local_hand2stack\ocr\provider\openai;

defined('MOODLE_INTERNAL') || die();

final class recognizer_factory {
    public const DEFAULT = mathpix::NAME;

    /**
     * What a model ID setting accepts: letters, digits and . _ - : / @, so
     * an ID such as deepseek-v3.2 is kept rather than cleaned to deepseek-v32.
     */
    public const MODEL_ID_PARAM = '/^[A-Za-z0-9._:\/@-]*$/';

    /** Every backend, by the name stored in the setting. */
    private const PROVIDERS = [
        mathpix::NAME => mathpix::class,
        claude::NAME => claude::class,
        deepseek::NAME => deepseek::class,
        openai::NAME => openai::class,
        gemini::NAME => gemini::class,
        custom::NAME => custom::class,
    ];

    /** Backend names with their display names, for the settings page. */
    public static function choices(): array {
        $choices = [];
        foreach (array_keys(self::PROVIDERS) as $name) {
            // The administrator names a custom service, e.g. "Qwen on our GPU server".
            $choices[$name] = $name === custom::NAME ? custom::display_name()
                : get_string('recognizer_' . $name, 'local_hand2stack');
        }
        return $choices;
    }

    /**
     * The backends a teacher can pick for a quiz: those with credentials, so a
     * quiz cannot end up with one that fails every request. A quiz's saved
     * choice stays listed, marked, if its key has since been removed.
     */
    public static function quiz_choices(string $saved = ''): array {
        $choices = [];
        foreach (self::choices() as $name => $label) {
            if (self::PROVIDERS[$name]::is_configured()) {
                $choices[$name] = $label;
            } else if ($name === $saved) {
                $choices[$name] = get_string('recognizer_notconfigured', 'local_hand2stack', $label);
            }
        }
        return $choices;
    }

    /** The site's chosen backend name; an unknown or empty value means the default. */
    public static function site_choice(): string {
        $name = (string)get_config('local_hand2stack', 'recognizer');
        return self::is_known($name) ? $name : self::DEFAULT;
    }

    /** Whether the site's backend overrides every quiz's own choice. */
    public static function site_forced(): bool {
        return (bool)get_config('local_hand2stack', 'recognizerforce');
    }

    public static function is_known(string $name): bool {
        return isset(self::PROVIDERS[$name]);
    }

    /** The backend name a quiz uses: the forced site backend, the quiz's own, or the site's. */
    public static function choice_for_cm(int $cmid): string {
        if (!self::site_forced()) {
            $name = input_mode::recognizer_for_cm($cmid);
            if (self::is_known($name)) {
                return $name;
            }
        }
        return self::site_choice();
    }

    /** choice_for_cm() of the quiz a context belongs to; the site's outside a quiz. */
    public static function choice_for_context(?\context $context): string {
        if ($context && $context->contextlevel == CONTEXT_MODULE) {
            return self::choice_for_cm((int)$context->instanceid);
        }
        return self::site_choice();
    }

    /**
     * The backend name for a request from a page, which names itself with its
     * context id as input_mode::require_recognition_allowed() reads it.
     */
    public static function choice_for_request(): string {
        $contextid = optional_param('contextid', 0, PARAM_INT);
        $context = $contextid > 0 ? \context::instance_by_id($contextid, IGNORE_MISSING) : null;
        return self::choice_for_context($context ?: null);
    }

    /** The backend that serves a recognition request from a page. */
    public static function for_request(): recognizer {
        return self::create(self::choice_for_request());
    }

    /** A backend saved earlier (a mobile session's); the site's if unknown or unset. */
    public static function saved(?string $name): recognizer {
        return self::create(self::is_known((string)$name) ? (string)$name : self::site_choice());
    }

    /**
     * Seconds a backend waits for its service, as its own setting gives it:
     * the page waits about as long before it calls the recognition stuck.
     */
    public static function timeout_seconds(string $name): int {
        $class = self::PROVIDERS[self::is_known($name) ? $name : self::site_choice()];
        $configured = (int)get_config('local_hand2stack', $name . 'timeout');
        return $configured > 0 ? $configured : (int)$class::DEFAULT_TIMEOUT;
    }

    public static function create(string $name): recognizer {
        if (!self::is_known($name)) {
            throw new \coding_exception('Unknown Hand2STACK recognizer: ' . $name);
        }
        $class = self::PROVIDERS[$name];
        return new $class();
    }
}

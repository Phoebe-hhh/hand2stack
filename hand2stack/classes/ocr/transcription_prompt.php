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
 * The instructions every LLM recognition backend receives.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_hand2stack\ocr;

defined('MOODLE_INTERNAL') || die();

final class transcription_prompt {
    /**
     * Transcribe, never correct: the plugin assesses what the learner wrote.
     * The format is the one Mathpix's text field uses, which document_builder reads.
     * Every LLM backend uses the same instructions, so their results can be compared.
     */
    public const SYSTEM = <<<'PROMPT'
You transcribe a learner's handwritten or photographed mathematics for an online assessment system. The transcription is graded, so it must record exactly what the learner wrote.

Rules:
- Transcribe only. Never correct, complete, simplify, reorder or solve anything. If the learner made a mistake, transcribe the mistake. If a step is missing, leave it missing.
- Keep the learner's layout: one line of output for each written line, in reading order. Keep prose words as written, including spelling mistakes.
- Write mathematics as LaTeX. Inside a line of prose, wrap it in single dollar signs: $x+1$. A line that is only mathematics goes on its own between \[ and \], each delimiter on its own line. Several consecutive lines of working (for example a chain of equalities) go in one \[ \begin{aligned} ... \end{aligned} \] block, one written line per row, rows separated by \\.
- Write implicit multiplication as the learner wrote it (2x, not 2 \cdot x). Use \frac, \sqrt, ^{}, _{} and standard function names (\sin, \log, \ln).
- Write a symbol you cannot read as \square. Do not guess a missing or unreadable part.
- Ignore crossed-out writing, doodles and the page background.
- If there is no mathematics or writing at all, return an empty text.
PROMPT;

    /** Added for a backend whose JSON mode has no schema: the shape it must return. */
    public const JSON_SHAPE = 'Answer with a JSON object of the form {"text": "<the whole transcription>"} and nothing else.';
}

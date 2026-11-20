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
 * Draw pen strokes as a PNG, for backends that read images but not digital ink.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_hand2stack\ocr;

defined('MOODLE_INTERNAL') || die();

final class stroke_renderer {
    /** Longest side of the drawing, in pixels, before the margin. */
    private const MAX_SIDE = 1400;

    private const MARGIN = 24;

    private const PEN = 4;

    /**
     * Render strokes, one x and one y array per stroke, black on white.
     * The writing keeps its proportions; a single dot is still drawn.
     *
     * @return string PNG bytes
     */
    public static function to_png(array $x, array $y): string {
        if (!function_exists('imagecreatetruecolor')) {
            throw new \moodle_exception('gdrequired', 'local_hand2stack');
        }
        $minx = $miny = INF;
        $maxx = $maxy = -INF;
        foreach ($x as $i => $xs) {
            foreach ($xs as $j => $px) {
                $px = (float)$px;
                $py = (float)$y[$i][$j];
                $minx = min($minx, $px);
                $maxx = max($maxx, $px);
                $miny = min($miny, $py);
                $maxy = max($maxy, $py);
            }
        }
        if ($minx === INF) {
            throw new \moodle_exception('invalidstrokes', 'local_hand2stack');
        }
        $span = max($maxx - $minx, $maxy - $miny, 1.0);
        // Small writing is enlarged too, so thin strokes stay legible.
        $scale = self::MAX_SIDE / $span;
        $width = (int)ceil(($maxx - $minx) * $scale) + 2 * self::MARGIN;
        $height = (int)ceil(($maxy - $miny) * $scale) + 2 * self::MARGIN;

        $image = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $white);
        imagesetthickness($image, self::PEN);

        $point = static function(float $px, float $py) use ($minx, $miny, $scale): array {
            return [(int)round(($px - $minx) * $scale) + self::MARGIN, (int)round(($py - $miny) * $scale) + self::MARGIN];
        };
        foreach ($x as $i => $xs) {
            $previous = null;
            foreach ($xs as $j => $px) {
                $current = $point((float)$px, (float)$y[$i][$j]);
                if ($previous === null) {
                    imagefilledellipse($image, $current[0], $current[1], self::PEN, self::PEN, $black);
                } else {
                    imageline($image, $previous[0], $previous[1], $current[0], $current[1], $black);
                    // Round joins: imageline with a thickness leaves gaps at sharp turns.
                    imagefilledellipse($image, $current[0], $current[1], self::PEN, self::PEN, $black);
                }
                $previous = $current;
            }
        }

        ob_start();
        imagepng($image);
        $png = (string)ob_get_clean();
        imagedestroy($image);
        return $png;
    }

    /** Refuse stroke data a browser would not send: mismatched, too large or not numeric. */
    public static function validate(array $x, array $y): void {
        if (!$x || count($x) !== count($y) || count($x) > 1000) {
            throw new \moodle_exception('invalidstrokes', 'local_hand2stack');
        }
        $pointcount = 0;
        foreach ($x as $index => $xstroke) {
            $ystroke = $y[$index] ?? null;
            if (!is_array($xstroke) || !is_array($ystroke) || !$xstroke || count($xstroke) !== count($ystroke)) {
                throw new \moodle_exception('invalidstrokes', 'local_hand2stack');
            }
            $pointcount += count($xstroke);
            if ($pointcount > 50000) {
                throw new \moodle_exception('invalidstrokes', 'local_hand2stack');
            }
            foreach ($xstroke as $pointindex => $xvalue) {
                $yvalue = $ystroke[$pointindex];
                if (!is_numeric($xvalue) || !is_numeric($yvalue)
                        || abs((float)$xvalue) > 100000 || abs((float)$yvalue) > 100000) {
                    throw new \moodle_exception('invalidstrokes', 'local_hand2stack');
                }
            }
        }
    }
}

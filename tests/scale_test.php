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

namespace local_fiftheye;

/**
 * The one piece of arithmetic in this plugin that writes a number into somebody's real
 * gradebook. Everything else is plumbing; this is the part that must not be wrong.
 *
 *   vendor/bin/phpunit local/fiftheye/tests/scale_test.php
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers    \local_fiftheye\client::scale_grade
 */
final class scale_test extends \advanced_testcase {
    public function test_scales_onto_the_assignment_maximum(): void {
        // FifthEye always scores out of 10; the assignment decides the real maximum.
        $this->assertEquals(70.0, client::scale_grade(7, 10, 100));
        $this->assertEquals(17.5, client::scale_grade(7, 10, 25));
        $this->assertEquals(0.0, client::scale_grade(0, 10, 100));
        $this->assertEquals(100.0, client::scale_grade(10, 10, 100));
    }

    public function test_clamps_before_scaling(): void {
        // A malformed score must never write a negative or over-max grade. Clamping after
        // scaling would still let 12/10 through as 120 on a 100-point assignment.
        $this->assertEquals(0.0, client::scale_grade(-4, 10, 100), 'negative scores floor at zero');
        $this->assertEquals(100.0, client::scale_grade(12, 10, 100), 'over-max scores cap at the maximum');
    }

    public function test_survives_a_nonsense_denominator(): void {
        // Rather than dividing by zero and writing NAN into the gradebook.
        $this->assertEquals(0.0, client::scale_grade(7, 0, 100));
        $this->assertEquals(0.0, client::scale_grade(7, -10, 100));
    }

    public function test_rounds_to_two_decimals(): void {
        // Moodle stores grades as floats, but a gradebook full of 6.6666666 is unreadable.
        $this->assertEquals(6.67, client::scale_grade(2, 3, 10));
    }
}

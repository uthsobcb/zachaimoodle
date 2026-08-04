<?php
// This file is part of local_fiftheye — AI grading for Moodle assignments via FifthEye.

/**
 * Plugin version and requirements.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_fiftheye';
$plugin->version   = 2026072901;
// Moodle 4.1 LTS. Nothing here needs anything newer, and 4.1 is what schools actually run.
$plugin->requires  = 2022112800;
$plugin->maturity  = MATURITY_ALPHA;
$plugin->release   = '0.1.0';

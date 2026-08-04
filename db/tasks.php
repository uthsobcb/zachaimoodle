<?php
// This file is part of local_fiftheye — AI grading for Moodle assignments via FifthEye.

/**
 * Scheduled tasks.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    [
        // Polls open runs and writes approved grades into the gradebook.
        'classname' => 'local_fiftheye\task\poll',
        'blocking'  => 0,
        // Every 5 minutes. FifthEye asks for 30–60s from a plugin, but a run waits on a human
        // reading 30 scripts — five minutes is well inside the noise, and it keeps cron light.
        'minute'    => '*/5',
        'hour'      => '*',
        'day'       => '*',
        'dayofweek' => '*',
        'month'     => '*',
    ],
];

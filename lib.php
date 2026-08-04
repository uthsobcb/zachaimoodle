<?php
// This file is part of local_fiftheye — AI grading for Moodle assignments via FifthEye.

/**
 * Navigation hook: put the entry point where a teacher is already standing.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Add "Grade with FifthEye" to an assignment's settings menu.
 *
 * Without this the teacher has to know a URL, which in practice means the plugin never gets used.
 *
 * @param settings_navigation $settingsnav
 * @param context $context
 */
function local_fiftheye_extend_settings_navigation(settings_navigation $settingsnav, context $context) {
    global $PAGE;

    if (!$context instanceof context_module) {
        return;
    }

    // $PAGE->cm rather than reaching through $settingsnav — it is the documented way to get the
    // current activity from this hook, and it is stable across versions.
    $cm = $PAGE->cm;
    if (!$cm || $cm->modname !== 'assign') {
        return;
    }
    if (!has_capability('local/fiftheye:push', $context)) {
        return;
    }

    // Anchor onto the activity's own settings node so the link lands in the assignment's menu
    // rather than at the bottom of the course administration tree.
    $node = $settingsnav->find('modulesettings', navigation_node::TYPE_SETTING);
    if (!$node) {
        return;
    }

    $node->add(
        get_string('pushheading', 'local_fiftheye'),
        new moodle_url('/local/fiftheye/push.php', ['cmid' => $cm->id]),
        navigation_node::TYPE_SETTING,
        null,
        'local_fiftheye_push',
        new pix_icon('i/grades', '')
    );
}

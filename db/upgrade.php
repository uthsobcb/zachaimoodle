<?php
// This file is part of local_fiftheye — AI grading for Moodle assignments via FifthEye.

/**
 * Schema upgrades.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_fiftheye_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026072901) {
        // Remember the marking instructions so a second push of the same assignment pre-fills.
        // Resubmissions require a fresh run by design, so re-pushing is routine, not rare.
        $table = new xmldb_table('local_fiftheye_run');
        $field = new xmldb_field('rubric', XMLDB_TYPE_TEXT, null, null, null, null, null, 'pushedby');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026072901, 'local', 'fiftheye');
    }

    return true;
}

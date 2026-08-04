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
 * Schema upgrades.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Apply schema changes for a site upgrading from an earlier version of the plugin.
 *
 * @param int $oldversion The currently installed version, from the config table.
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

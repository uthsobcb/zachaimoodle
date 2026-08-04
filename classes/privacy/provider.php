<?php
// This file is part of local_fiftheye — AI grading for Moodle assignments via FifthEye.

namespace local_fiftheye\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy metadata and subject-access support.
 *
 * This plugin sends student work to a third party, so the external-service declaration is the
 * important half: a school has to be able to answer "where does my child's work go?" from the
 * privacy registry, not from a support ticket.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    /**
     * Declare what is stored locally and what leaves the site.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_fiftheye_run', [
            'pushedby' => 'privacy:metadata:local_fiftheye_run:pushedby',
            'written'  => 'privacy:metadata:local_fiftheye_run:written',
        ], 'privacy:metadata:local_fiftheye_run');

        // The part that matters: submitted files and a student reference go off-site.
        $collection->add_external_location_link('fiftheye', [
            'userid'     => 'privacy:metadata:fiftheye:userid',
            'submission' => 'privacy:metadata:fiftheye:submission',
        ], 'privacy:metadata:fiftheye');

        return $collection;
    }

    /**
     * Contexts holding data about this user — the module contexts of assignments they pushed.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            "SELECT ctx.id
               FROM {local_fiftheye_run} r
               JOIN {course_modules} cm ON cm.id = r.cmid
               JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :modulelevel
              WHERE r.pushedby = :userid",
            ['modulelevel' => CONTEXT_MODULE, 'userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * Users with data in a given context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $userlist->add_from_sql(
            'pushedby',
            'SELECT pushedby FROM {local_fiftheye_run} WHERE cmid = :cmid',
            ['cmid' => $context->instanceid]
        );
    }

    /**
     * Export the runs this user pushed.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $runs = $DB->get_records('local_fiftheye_run', ['cmid' => $context->instanceid, 'pushedby' => $userid]);
            if (!$runs) {
                continue;
            }
            $export = [];
            foreach ($runs as $run) {
                $export[] = (object)[
                    'runid'       => $run->runid,
                    'status'      => $run->status,
                    'timecreated' => \core_privacy\local\request\transform::datetime($run->timecreated),
                ];
            }
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_fiftheye')],
                (object)['runs' => $export]
            );
        }
    }

    /**
     * Delete every run recorded in a context.
     *
     * Note this deletes only Moodle's bookkeeping. Work already sent to FifthEye is deleted
     * there, by the account that owns it — which is what the external-location declaration above
     * is telling the site admin.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context instanceof \context_module) {
            $DB->delete_records('local_fiftheye_run', ['cmid' => $context->instanceid]);
        }
    }

    /**
     * Delete this user's runs.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_module) {
                $DB->delete_records('local_fiftheye_run', ['cmid' => $context->instanceid, 'pushedby' => $userid]);
            }
        }
    }

    /**
     * Delete the given users' runs in one context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['cmid'] = $context->instanceid;
        $DB->delete_records_select('local_fiftheye_run', "cmid = :cmid AND pushedby {$insql}", $params);
    }
}

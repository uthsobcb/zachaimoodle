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
 * Poll open FifthEye runs and write approved grades into the gradebook.
 *
 * Nothing is written until FifthEye reports `status: approved`, which only happens after a
 * teacher has reviewed the marks in FifthEye and pressed Approve. That gate is FifthEye's, not
 * ours — an unapproved run answers `results: null`, so there is nothing here to write even if
 * this task wanted to.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_fiftheye\task;

use local_fiftheye\client;
use local_fiftheye\api_exception;
use local_fiftheye\source;

/**
 * Poll open FifthEye runs and write approved grades into the gradebook.
 *
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class poll extends \core\task\scheduled_task {
    /**
     * Name shown on the scheduled tasks admin screen.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task_poll', 'local_fiftheye');
    }

    /**
     * Poll every run that is not already finished or dead.
     */
    public function execute() {
        global $DB;

        $client = new client();
        if (!$client->is_configured()) {
            mtrace('local_fiftheye: no API key configured, nothing to poll.');
            return;
        }

        // The states 'written' and 'failed' are terminal. Everything else is still worth a look.
        $runs = $DB->get_records_select(
            'local_fiftheye_run',
            'status <> :written AND status <> :failed',
            ['written' => 'written', 'failed' => 'failed']
        );

        mtrace('local_fiftheye: polling ' . count($runs) . ' open run(s).');
        $this->poll_all($client, $runs);
    }

    /**
     * Poll just one assignment's runs, right now.
     *
     * Backs the "Check for grades now" button. Cron runs every five minutes, and a teacher who
     * has just pressed Approve should not have to wait it out or wonder whether anything is
     * happening — waiting on a schedule you cannot see is the worst kind of waiting.
     *
     * @param int $cmid Course module id of the assignment.
     * @return int How many runs were looked at.
     */
    public function execute_for_cmid(int $cmid): int {
        global $DB;

        $client = new client();
        if (!$client->is_configured()) {
            return 0;
        }

        $runs = $DB->get_records_select(
            'local_fiftheye_run',
            'cmid = :cmid AND status <> :written AND status <> :failed',
            ['cmid' => $cmid, 'written' => 'written', 'failed' => 'failed']
        );

        $this->poll_all($client, $runs);
        return count($runs);
    }

    /**
     * Poll a set of runs, surviving a failure in any one of them.
     *
     * @param client $client
     * @param array $runs Rows from local_fiftheye_run.
     */
    private function poll_all(client $client, array $runs) {
        foreach ($runs as $run) {
            try {
                $this->poll_run($client, $run);
            } catch (\Throwable $e) {
                // One broken run must not stop the others — a whole cron pass failing because of
                // a single deleted assignment is how a pilot silently stops working.
                mtrace('local_fiftheye: run ' . $run->runid . ' failed: ' . $e->getMessage());
                $this->record_error($run, $e->getMessage());
            }
        }
    }

    /**
     * Poll one run, and write its grades if FifthEye has released them.
     *
     * @param client $client
     * @param object $run Row from local_fiftheye_run.
     */
    private function poll_run(client $client, object $run) {
        global $DB;

        try {
            $body = $client->get_run($run->runid);
        } catch (api_exception $e) {
            // A 404 means the run is gone from FifthEye — deleted, or the key was rotated to a
            // different install. Nothing will ever arrive, so stop asking.
            if ($e->httpstatus === 404) {
                $run->status = 'failed';
                $run->lasterror = 'run_not_found in FifthEye';
                $run->timemodified = time();
                $DB->update_record('local_fiftheye_run', $run);
                return;
            }
            throw $e;
        }

        $status = (string)($body['status'] ?? 'unknown');
        if ($status !== $run->status) {
            $run->status = $status;
            $run->timemodified = time();
            $DB->update_record('local_fiftheye_run', $run);
        }

        mtrace("local_fiftheye: run {$run->runid} is {$status} "
            . '(' . ($body['completedItems'] ?? 0) . '/' . ($body['totalItems'] ?? 0) . ' graded).');

        if ($status !== 'approved') {
            // Review_pending is the interesting one: the teacher has to go and approve.
            return;
        }

        $results = $body['results'] ?? null;
        if (!is_array($results)) {
            // Approved with no results is a contract violation, not a transient state.
            throw new \moodle_exception('apierror', 'local_fiftheye', '', (object)[
                'status' => 200, 'code' => 'approved_without_results', 'detail' => '',
            ]);
        }

        $this->write_grades($run, $results);
    }

    /**
     * Write an approved run's scores into the assignment's gradebook.
     *
     * @param object $run
     * @param array  $results Frozen snapshot from FifthEye.
     */
    private function write_grades(object $run, array $results) {
        global $DB, $CFG;

        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        require_once($CFG->dirroot . '/mod/assign/externallib.php');

        // Save_grade does the whole job — assign grade record, feedback plugin, gradebook sync
        // and events — which is why it is worth depending on rather than reimplementing. But it
        // is a legacy-style external class, so fail loudly if a future Moodle moves it rather
        // than half-writing grades.
        if (!class_exists('\mod_assign_external')) {
            $run->status = 'failed';
            $this->record_error($run, 'mod_assign_external is missing — this Moodle version needs a plugin update');
            return;
        }

        $cm = get_coursemodule_from_id('assign', $run->cmid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            $run->status = 'failed';
            $this->record_error($run, 'the assignment no longer exists');
            return;
        }

        // The name field is here for the notification — without it the message reads "written to ".
        $instance = $DB->get_record('assign', ['id' => $run->assignid], 'id, name, grade, markingworkflow', MUST_EXIST);

        // A negative `grade` is a scale id, not a maximum; 0 means the assignment is ungraded.
        // Either way there is no number to scale onto, and guessing would write nonsense into
        // somebody's real gradebook.
        if ($instance->grade <= 0) {
            $run->status = 'failed';
            $this->record_error($run, 'this assignment is ungraded or uses a scale, not points');
            return;
        }

        // Write as the teacher who pushed, so mod/assign:grade is checked against a real person
        // who really has it — and so the gradebook records a plausible grader. If they have left
        // the course, save_grade throws and the run is marked failed, which is correct.
        $teacher = $DB->get_record('user', ['id' => $run->pushedby]);
        if (!$teacher) {
            $run->status = 'failed';
            $this->record_error($run, 'the teacher who pushed this run no longer exists');
            return;
        }
        \core\session\manager::set_user($teacher);

        // Save_grade validates plugindata against the feedback subplugins that are *visible*
        // site-wide, so sending a comments payload to a site with assignfeedback_comments
        // disabled throws rather than degrading. Check once, then write scores either way —
        // a grade without a comment beats no grade at all.
        $cancomment = !get_config('assignfeedback_comments', 'disabled');
        if (!$cancomment) {
            mtrace('local_fiftheye: assignfeedback_comments is disabled site-wide; writing scores without feedback.');
        }

        // An assignment using a rubric or marking guide takes its grade from the criteria, not
        // from a number, so a single overall score is accepted and then thrown away. Say so once
        // rather than reporting two dozen mysterious per-student failures.
        $advanced = source::advanced_grading_method(\context_module::instance($run->cmid));
        if ($advanced) {
            mtrace("local_fiftheye: WARNING — this assignment grades by {$advanced}. Moodle will discard "
                . 'a plain score, so only feedback will be published. Switch it to simple direct grading.');
        }

        // Users whose grade did not survive the write.
        $stuck = [];

        $written = json_decode((string)$run->written, true);
        if (!is_array($written)) {
            $written = [];
        }
        $before = count($written);

        // How many of the approved results are actually publishable. Counted up front so a run
        // that writes none of them is not mistaken for a run that had nothing to write.
        $publishable = 0;
        foreach ($results as $r) {
            if (
                ($r['status'] ?? '') === 'completed' && isset($r['score'])
                && (string)($r['externalSubmissionId'] ?? '') !== '' && (int)($r['externalUserId'] ?? 0)
            ) {
                $publishable++;
            }
        }

        foreach ($results as $result) {
            $submissionid = (string)($result['externalSubmissionId'] ?? '');
            $userid = (int)($result['externalUserId'] ?? 0);

            if ($submissionid === '' || !$userid) {
                continue;
            }
            // Already written on an earlier pass. Re-writing is harmless in the gradebook, but
            // it re-fires the "your assignment was graded" notification at the student.
            if (in_array($submissionid, $written, true)) {
                continue;
            }
            // A failed or unscored item has nothing to write. It stays unwritten so a later
            // re-grade in FifthEye can still be published by a fresh run.
            if (($result['status'] ?? '') !== 'completed' || !isset($result['score'])) {
                continue;
            }

            $grade = client::scale_grade(
                (float)$result['score'],
                (float)($result['outOf'] ?? 10),
                (float)$instance->grade
            );

            $feedback = (string)($result['feedback'] ?? '');
            $plugindata = ($feedback === '' || !$cancomment) ? [] : [
                'assignfeedbackcomments_editor' => [
                    // FORMAT_PLAIN: the grader writes prose, not HTML, and trusting it as HTML
                    // would put model output straight into a page.
                    'text'   => $feedback,
                    'format' => FORMAT_PLAIN,
                ],
            ];

            \mod_assign_external::save_grade(
                $cm->instance,
                $userid,
                $grade,
                -1, // Current attempt.
                false, // Do not open a new attempt.
                '', // Leave marking workflow state alone.
                false, // Not a team grade.
                $plugindata
            );

            // Read back what Moodle actually stored rather than assuming the call worked. It can
            // accept a grade and discard it — an assignment using advanced grading derives its
            // grade from the rubric filling and writes -1 for a plain number. Reporting success
            // on that basis is how a teacher ends up with an empty gradebook and no warning.
            $stored = $DB->get_field_sql(
                'SELECT grade FROM {assign_grades}
                  WHERE assignment = ? AND userid = ?
               ORDER BY attemptnumber DESC',
                [$cm->instance, $userid],
                IGNORE_MULTIPLE
            );

            if ($stored === false || (float)$stored < 0 || abs((float)$stored - $grade) > 0.01) {
                $stuck[] = $userid;
                mtrace("local_fiftheye:   FAILED for user {$userid}: asked for {$grade}, Moodle stored "
                    . ($stored === false ? 'nothing' : $stored) . '.');
                continue;
            }

            $written[] = $submissionid;
            mtrace("local_fiftheye:   wrote {$grade}/{$instance->grade} for user {$userid} (verified).");
        }

        $run->written = json_encode(array_values($written));
        $run->timemodified = time();

        // Only terminal once every publishable result is in the gradebook. Marking a run
        // 'written' when it wrote nothing is how a broken publish turns into a silent one: the
        // run stops being polled and nobody ever finds out the grades never arrived.
        if (count($written) >= $publishable) {
            $run->status = 'written';
            $run->lasterror = null;
        } else if ($advanced) {
            // Not retryable: it will fail identically until the assignment's grading method
            // changes, so say what to do instead of looping every five minutes.
            $run->status = 'failed';
            $run->lasterror = get_string('err_advancedgrading', 'local_fiftheye', $advanced);
            mtrace('local_fiftheye: ' . $run->lasterror);
        } else {
            $run->lasterror = sprintf(
                'wrote %d of %d approved grades (%d rejected by Moodle, %s); will retry',
                count($written),
                $publishable,
                count($stuck),
                $stuck ? 'users ' . implode(',', $stuck) : 'none attributable to a student'
            );
            mtrace('local_fiftheye: ' . $run->lasterror);
        }

        $DB->update_record('local_fiftheye_run', $run);

        $new = count($written) - $before;
        mtrace('local_fiftheye: run ' . $run->runid . ' wrote ' . $new
            . ' new grade(s), ' . count($written) . '/' . $publishable . ' total.');

        if ($new > 0) {
            $this->notify_teacher($teacher, $cm, $instance, $new);
        }

        if ($instance->markingworkflow) {
            // Grades written under marking workflow stay hidden until released, so a teacher
            // who does not know that will think nothing happened.
            mtrace('local_fiftheye: NOTE — marking workflow is on; grades stay hidden until released.');
        }
    }

    /**
     * Tell the teacher their grades have landed.
     *
     * Cron decides when this happens, and a teacher watching an unchanging page has no way to
     * tell "not yet" from "broken". The link goes straight to the grading table, because that is
     * where they were heading anyway.
     *
     * @param \stdClass $teacher Recipient — whoever pushed the run.
     * @param \stdClass $cm Course module, for the link.
     * @param \stdClass $instance The assign record, for its name.
     * @param int $count How many grades were just written.
     */
    private function notify_teacher(\stdClass $teacher, \stdClass $cm, \stdClass $instance, int $count) {
        $assignname = format_string($instance->name ?? '', true, ['context' => \context_module::instance($cm->id)]);
        $args = (object)['count' => $count, 'assignment' => $assignname];

        $gradingurl = new \moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'grading']);

        $message = new \core\message\message();
        $message->component = 'local_fiftheye';
        $message->name = 'gradeswritten';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $teacher;
        $message->subject = get_string('msg_gradeswritten_subject', 'local_fiftheye', $args);
        $message->fullmessage = get_string('msg_gradeswritten_body', 'local_fiftheye', $args);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = \html_writer::tag(
            'p',
            get_string('msg_gradeswritten_body', 'local_fiftheye', $args)
        );
        $message->smallmessage = get_string('msg_gradeswritten_subject', 'local_fiftheye', $args);
        $message->notification = 1;
        $message->contexturl = $gradingurl->out(false);
        $message->contexturlname = get_string('msg_gradeswritten_link', 'local_fiftheye');

        try {
            message_send($message);
        } catch (\Throwable $e) {
            // A messaging failure must not undo a successful publish — the grades are already in.
            mtrace('local_fiftheye: grades written but the notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Store the last failure on the run so the teacher sees it on the push page.
     *
     * @param object $run
     * @param string $message
     */
    private function record_error(object $run, string $message) {
        global $DB;
        $run->lasterror = \core_text::substr($message, 0, 1000);
        $run->timemodified = time();
        $DB->update_record('local_fiftheye_run', $run);
    }
}

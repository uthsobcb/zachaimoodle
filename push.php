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
 * Send an assignment's submitted files to Zachai for AI grading.
 *
 * Flow: this page creates a run and pushes every submitted script, then stops. Grading is started
 * and reviewed by the teacher in Zachai, and the scheduled task writes the approved grades back.
 *
 * @package   local_zachai
 * @copyright 2026 Zachai
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

use local_zachai\client;
use local_zachai\api_exception;
use local_zachai\form\push_form;
use local_zachai\source;

$cmid = required_param('cmid', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'assign');
require_login($course, false, $cm);

$context = context_module::instance($cm->id);
require_capability('local/zachai:push', $context);

$url = new moodle_url('/local/zachai/push.php', ['cmid' => $cmid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_cm($cm, $course);
$PAGE->set_title(get_string('pushheading', 'local_zachai'));
$PAGE->set_heading(format_string($course->fullname));

$assign = new assign($context, $cm, $course);
$client = new client();

// Both of these send the teacher elsewhere, so they come before anything is printed.
if (optional_param('cancel', '', PARAM_RAW) !== '') {
    redirect(new moodle_url('/mod/assign/view.php', ['id' => $cmid]));
}
// The "check for grades now" action polls this assignment's runs on demand, so nobody has to wait out a
// cron schedule they cannot see or wonder whether it is stuck.
if ($client->is_configured() && optional_param('check', 0, PARAM_BOOL)) {
    require_sesskey();
    // The task mtraces its progress, which belongs in a cron log rather than on a teacher's page;
    // the refreshed status table below says everything they need.
    ob_start();
    (new \local_zachai\task\poll())->execute_for_cmid($cmid);
    ob_end_clean();
    redirect($url, get_string('checkeddone', 'local_zachai'), null, \core\output\notification::NOTIFY_INFO);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pushheading', 'local_zachai'));

if (!$client->is_configured()) {
    echo $OUTPUT->notification(get_string('notconfigured', 'local_zachai'), 'error');
    echo $OUTPUT->footer();
    exit;
}

$baseurl = rtrim((string)get_config('local_zachai', 'baseurl'), '/');

// Runs already pushed for this assignment.
$existing = $DB->get_records('local_zachai_run', ['cmid' => $cmid], 'timecreated DESC');
if ($existing) {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable';
    $table->head = [
        get_string('col_started', 'local_zachai'),
        get_string('col_status', 'local_zachai'),
        get_string('col_review', 'local_zachai'),
    ];
    $anyopen = false;
    foreach ($existing as $run) {
        $review = html_writer::link(
            new moodle_url($baseurl . '/batches/' . $run->runid),
            get_string('openinzachai', 'local_zachai'),
            ['target' => '_blank', 'rel' => 'noopener', 'class' => 'btn btn-sm btn-secondary']
        );
        // Whitelisted, not interpolated straight into get_string: Zachai owns the status
        // vocabulary, and a new value it invents must not become a missing-string error here.
        $known = ['awaiting_submissions', 'processing', 'review_pending', 'approved', 'written', 'failed'];
        $status = in_array($run->status, $known, true)
            ? get_string('status_' . $run->status, 'local_zachai')
            : s($run->status);

        // A badge, so the one row that needs attention is findable without reading every row.
        $tone = ['written' => 'success', 'failed' => 'danger', 'review_pending' => 'warning'];
        $colour = $tone[$run->status] ?? 'info';
        $status = html_writer::tag('span', $status, [
            // Moodle 4.5 colours a badge with badge-*, 5.0 and later with bg-*.
            'class' => 'badge badge-' . $colour . ' bg-' . $colour . ($colour === 'warning' ? ' text-dark' : ' text-white'),
        ]);
        if ($run->lasterror) {
            $status .= html_writer::tag('div', s($run->lasterror), ['class' => 'text-danger small mt-1']);
        }
        if (!in_array($run->status, ['written', 'failed'], true)) {
            $anyopen = true;
        }
        // A relative time beats a full timestamp for a table you glance at; the exact time is on
        // hover for anyone who wants it.
        $table->data[] = [
            html_writer::tag(
                'span',
                get_string('timeago', 'local_zachai', format_time(time() - $run->timecreated)),
                ['title' => userdate($run->timecreated)]
            ),
            $status,
            $review,
        ];
    }
    echo html_writer::tag('h3', get_string('previousruns', 'local_zachai'));
    echo html_writer::table($table);

    if ($anyopen) {
        // The button that removes the waiting. Only shown when something could actually change.
        echo html_writer::div(
            html_writer::link(
                new moodle_url($url, ['check' => 1, 'sesskey' => sesskey()]),
                get_string('checknow', 'local_zachai'),
                ['class' => 'btn btn-secondary']
            ) . ' ' . html_writer::tag('span', get_string('checknow_hint', 'local_zachai'), [
                'class' => 'text-muted small ml-2 ms-2',
            ]),
            'mb-4'
        );
    }
}

// The form, pre-filled from the assignment.
// Nothing here is asked for twice if Moodle already holds it: the question paper comes from the
// assignment's attachments, and the marking instructions from its rubric / marking guide / the
// last run / its description, in that order.
$attached = source::question_files($context);
[$suggestedrubric, $rubricsource] = source::suggested_rubric($context, $cmid, $assign->get_instance());

$form = new push_form($url, [
    'cmid'         => $cmid,
    'attached'     => $attached,
    'rubric'       => $suggestedrubric,
    'rubricsource' => $rubricsource,
]);

// Both of these make a run unpublishable, so they are checked before any credits are spent
// rather than discovered as an empty gradebook afterwards.
$blockers = [];
if ($assign->get_instance()->grade <= 0) {
    // Nothing to scale a score onto.
    $blockers[] = get_string('err_notpointgraded', 'local_zachai');
}
$advanced = source::advanced_grading_method($context);
if ($advanced) {
    // Assign derives the grade from the criteria filling and discards a plain number, storing
    // -1. The feedback would arrive and the grade would not.
    $blockers[] = get_string('err_advancedgrading', 'local_zachai', $advanced);
}

$data = $form->get_data();
if ($blockers || !$data) {
    foreach ($blockers as $blocker) {
        echo $OUTPUT->notification($blocker, 'error');
    }
    if (!$blockers) {
        // Say what pressing the button will do, before it is pressed. Everything here was
        // previously only discoverable afterwards, from the results.
        [$willsend, $wontsend] = source::submission_counts($assign, $context);

        if (!$willsend) {
            echo $OUTPUT->notification(get_string('nothingtosend', 'local_zachai'), 'warning');
        } else {
            $summary = html_writer::tag('p', get_string('willsend', 'local_zachai', [
                'send'  => $willsend,
                'total' => $willsend + count($wontsend),
            ]), ['class' => 'mb-1']);

            if ($wontsend) {
                // Named, not just counted: "2 skipped" invites a hunt for which two.
                $summary .= html_writer::tag('p', get_string('wontsend', 'local_zachai', [
                    'count' => count($wontsend),
                    'names' => s(implode(', ', array_slice($wontsend, 0, 8)))
                        . (count($wontsend) > 8 ? ', …' : ''),
                ]), ['class' => 'text-muted small mb-1']);
            }

            // Credits, so a run cannot fail halfway for the one reason that is knowable up front.
            try {
                $ping = $client->ping();
                $balance = (int)($ping['credits']['balance'] ?? 0);
                $needed = $willsend * (int)($ping['credits']['perSubmission'] ?? 2);
                $summary .= html_writer::tag('p', get_string(
                    $balance >= $needed ? 'creditsok' : 'creditsshort',
                    'local_zachai',
                    ['balance' => $balance, 'needed' => $needed]
                ), ['class' => ($balance >= $needed ? 'text-muted' : 'text-danger') . ' small mb-0']);
            } catch (api_exception $e) {
                $summary .= html_writer::tag('p', s($e->getMessage()), ['class' => 'text-danger small mb-0']);
            }

            echo $OUTPUT->notification($summary, 'info');
        }

        // Grades written under marking workflow stay hidden until released. Cron used to be the
        // only place this was mentioned, and no teacher reads a cron log.
        if (!empty($assign->get_instance()->markingworkflow)) {
            echo $OUTPUT->notification(get_string('warn_markingworkflow', 'local_zachai'), 'warning');
        }

        $form->display();
    }
    echo $OUTPUT->footer();
    exit;
}

// Create the run.
// Either reuse a file already on the assignment, or take the one just uploaded. The reuse path
// is the common one and costs the teacher nothing.
$papersource = $data->papersource ?? push_form::UPLOAD;
$questionbytes = null;
$questionname = null;
$questiontemp = null;

if ($attached && $papersource !== push_form::UPLOAD) {
    // Re-validated against this assignment's own file areas inside question_file_by_id.
    $file = source::question_file_by_id($context, (int)$papersource);
    if ($file) {
        $questionbytes = $file->get_content();
        $questionname = $file->get_filename();
    }
} else {
    // Save_temp_file keeps us out of the draft-area dance: we need the bytes once, not a stored file.
    $questiontemp = $form->save_temp_file('questionpaper');
    if ($questiontemp) {
        $questionbytes = file_get_contents($questiontemp);
        $questionname = $form->get_new_filename('questionpaper') ?: 'question.jpg';
    }
}

if ($questionbytes === null || $questionbytes === false) {
    echo $OUTPUT->notification(get_string('err_noquestionpaper', 'local_zachai'), 'error');
    echo $OUTPUT->footer();
    exit;
}

$instance = $assign->get_instance();

// Stable per (site, assignment, rubric+paper). Re-submitting the same form returns the existing
// run rather than creating a second one, so a push that times out is safe to simply repeat.
$idempotencykey = 'moodle:' . md5($CFG->wwwroot) . ':' . $cm->instance . ':'
    . substr(sha1($data->rubric . $questionname . strlen($questionbytes)), 0, 12);

try {
    $run = $client->create_run(
        $idempotencykey,
        [
            'externalId'        => (string)$cm->instance,
            'courseExternalId'  => (string)$course->id,
            'name'              => $instance->name,
            'maxGrade'          => (float)$instance->grade,
        ],
        $data->rubric,
        [
            'filename'      => $questionname,
            'contentBase64' => base64_encode($questionbytes),
        ]
    );
} catch (api_exception $e) {
    if ($questiontemp) {
        @unlink($questiontemp);
    }
    echo $OUTPUT->notification($e->getMessage(), 'error');
    echo $OUTPUT->footer();
    exit;
}
if ($questiontemp) {
    @unlink($questiontemp);
}

$runid = (string)$run['runId'];

// Record it before pushing anything, so a timeout mid-push still leaves a run the teacher can
// see and the task can poll.
$existingrow = $DB->get_record('local_zachai_run', ['runid' => $runid]);
if (!$existingrow) {
    $DB->insert_record('local_zachai_run', (object)[
        'courseid'     => $course->id,
        'cmid'         => $cmid,
        'assignid'     => $cm->instance,
        'runid'        => $runid,
        'status'       => (string)($run['status'] ?? 'awaiting_submissions'),
        'pushedby'     => $USER->id,
        // Kept so the next push of this assignment pre-fills instead of asking again.
        'rubric'       => $data->rubric,
        'written'      => null,
        'lasterror'    => null,
        'timecreated'  => time(),
        'timemodified' => time(),
    ]);
}

// Push each submission.
// ponytail: pushed inline, one HTTP request per student. A 200-student class will outlive a PHP
// request — and that is survivable, because Zachai dedupes on externalSubmissionId, so
// re-running this form resumes instead of double-grading. Move to an ad-hoc task if a real
// cohort makes that annoying rather than merely inelegant.
core_php_time_limit::raise();
raise_memory_limit(MEMORY_EXTRA);

// Constant lives in mod/assign/submission/file/locallib.php; hardcoded to avoid requiring a
// subplugin's locallib just for a string.
$filearea = 'submission_files';
$maxbytes = 3 * 1024 * 1024;

$fs = get_file_storage();
$participants = $assign->list_participants(0, false);

$pushed = 0;
$skipped = [];
$rejected = [];

echo html_writer::tag('h3', get_string('pushing', 'local_zachai'));
echo html_writer::start_tag('ul', ['class' => 'text-muted small']);

foreach ($participants as $participant) {
    $submission = $assign->get_user_submission($participant->id, false);
    if (!$submission || $submission->status !== ASSIGN_SUBMISSION_STATUS_SUBMITTED) {
        $skipped[] = fullname($participant) . ' — ' . get_string('skip_nosubmission', 'local_zachai');
        continue;
    }

    $files = $fs->get_area_files(
        $context->id,
        'assignsubmission_file',
        $filearea,
        $submission->id,
        'itemid, filepath, filename',
        false
    );
    if (!$files) {
        $skipped[] = fullname($participant) . ' — ' . get_string('skip_nofiles', 'local_zachai');
        continue;
    }

    $payload = [];
    foreach ($files as $file) {
        if ($file->get_filesize() > $maxbytes) {
            // Caught here rather than at Zachai: a 10MB scan would be a wasted upload of
            // 10MB before being told no.
            $rejected[] = fullname($participant) . ' — ' . $file->get_filename() . ' '
                . get_string('skip_toolarge', 'local_zachai');
            continue;
        }
        $payload[] = [
            'filename'      => $file->get_filename(),
            'contentBase64' => base64_encode($file->get_content()),
        ];
    }

    if (!$payload) {
        continue;
    }

    try {
        $response = $client->add_submission(
            $runid,
            (string)$participant->id,
            (string)$submission->id,
            (int)$submission->attemptnumber,
            $payload
        );
    } catch (api_exception $e) {
        // Keep going: one student's bad scan should not stop a class of thirty.
        $rejected[] = fullname($participant) . ' — ' . $e->getMessage();
        continue;
    }

    foreach (($response['rejected'] ?? []) as $reject) {
        $reason = (string)($reject['reason'] ?? '?');
        if (strpos($reason, 'unsupported_file_type') === 0) {
            $reason = get_string('reject_filetype', 'local_zachai');
        }
        $rejected[] = fullname($participant) . ' — ' . s((string)($reject['filename'] ?? '?'))
            . ': ' . s($reason);
    }

    if (!empty($response['duplicate'])) {
        echo html_writer::tag('li', fullname($participant) . ' — ' . get_string('alreadypushed', 'local_zachai'));
        continue;
    }
    if (!empty($response['accepted'])) {
        $pushed++;
        $pages = (int)($response['pages'] ?? 1);
        echo html_writer::tag('li', fullname($participant) . ' — '
            . get_string('pushedpages', 'local_zachai', $pages));
    }

    // Flush as we go: on a big class this page is the only progress indicator there is.
    flush();
}

echo html_writer::end_tag('ul');

// What happened.
echo $OUTPUT->notification(get_string('pushdone', 'local_zachai', $pushed), 'success');

// The handoff. This is the only thing on the page the teacher must act on, so it leads — as three
// numbered steps rather than a paragraph, because it spans two systems and that is the part
// people get lost in.
$reviewurl = $baseurl . '/batches/' . $runid;
echo html_writer::start_div('card mb-4');
echo html_writer::start_div('card-body');
echo html_writer::tag('h4', get_string('nextstepsheading', 'local_zachai'), ['class' => 'card-title h5']);
echo html_writer::alist([
    get_string('nextstep1', 'local_zachai'),
    get_string('nextstep2', 'local_zachai'),
    get_string('nextstep3', 'local_zachai'),
], ['class' => 'mb-3'], 'ol');
echo html_writer::div(
    html_writer::link($reviewurl, get_string('opentograde', 'local_zachai'), [
        'class' => 'btn btn-primary',
        'target' => '_blank',
        'rel' => 'noopener',
    ])
    . ' '
    . html_writer::link(
        new moodle_url('/mod/assign/view.php', ['id' => $cmid, 'action' => 'grading']),
        get_string('backtoassignment', 'local_zachai'),
        ['class' => 'btn btn-secondary']
    )
);
echo html_writer::end_div();
echo html_writer::end_div();

// Anything that did not go, below the action — real information, but not what to do next.
if ($rejected) {
    echo html_writer::tag('h4', get_string('rejectedheading', 'local_zachai'), ['class' => 'h6']);
    echo html_writer::alist(array_map('s', $rejected), ['class' => 'text-muted small']);
}
if ($skipped) {
    echo html_writer::tag('h4', get_string('skippedheading', 'local_zachai'), ['class' => 'h6']);
    echo html_writer::alist(array_map('s', $skipped), ['class' => 'text-muted small']);
}
echo $OUTPUT->footer();

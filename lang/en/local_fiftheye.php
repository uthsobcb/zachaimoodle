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
 * English strings.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'FifthEye AI grading';
$string['fiftheye:push'] = 'Send assignment submissions to FifthEye for grading';

// Settings.
$string['setting_baseurl'] = 'FifthEye URL';
$string['setting_baseurl_desc'] = 'Where FifthEye is hosted, with no trailing slash. For example https://www.fiftheyeai.com';
$string['setting_apikey'] = 'API key';
$string['setting_apikey_desc'] = 'Create a connection in FifthEye under Dashboard → Connections and paste the key here. The key is shown once; if it is lost, revoke it there and create another. Credits are billed to the FifthEye account that created it.';
$string['notconfigured'] = 'FifthEye is not set up on this site yet. An administrator needs to add the FifthEye URL and API key in Site administration → Plugins → Local plugins → FifthEye AI grading.';

// Push page.
$string['pushheading'] = 'Grade with FifthEye';
$string['questionpaper'] = 'Question paper';
$string['questionpaper_help'] = 'A photo, scan or PDF of the question paper. FifthEye marks each answer against this rather than reading answers in isolation, so it is required. A multi-page PDF is fine — every page is used.

Files already attached to this assignment are offered here, so if the question paper is attached there is nothing to upload.';
$string['attachedtoassignment'] = 'already attached to this assignment';
$string['uploadinstead'] = 'Upload a different file…';
$string['uploadedpaper'] = 'File to upload';
$string['nopaperattached'] = 'Tip: attach the question paper to the assignment itself (Edit settings → Additional files) and it will be offered here automatically next time.';

// Where a pre-filled rubric came from.
$string['rubricfrom_grading'] = 'Pre-filled from this assignment\'s Moodle rubric / marking guide. Edit it if you want FifthEye to weigh things differently.';
$string['rubricfrom_lastrun'] = 'Pre-filled from the last time you sent this assignment to FifthEye.';
$string['rubricfrom_description'] = 'Pre-filled from the assignment description, which may not be marking criteria — worth a read before sending.';
$string['rubricfrom_nothing'] = 'This assignment has no Moodle rubric or marking guide to borrow from, so this one needs writing. Set up a rubric on the assignment and it will be used automatically next time.';
$string['rubric'] = 'Marking instructions';
$string['rubric_help'] = 'How you want the work marked, in your own words. For example: "Score out of 10. 4 marks for the correct method, 4 for the working, 2 for presentation." FifthEye always scores out of 10 and this plugin scales that onto the assignment\'s maximum grade.';
$string['pushbutton'] = 'Send submissions to FifthEye';

// Said before the button is pressed, so nothing about the outcome is a surprise.
$string['willsend'] = '<strong>{$a->send} of {$a->total} students</strong> will be sent for marking.';
$string['wontsend'] = 'Not sent ({$a->count}): {$a->names}';
$string['nothingtosend'] = 'No submitted files to send yet. Once students submit their work, come back here — nothing is sent, and nothing is charged, until then.';
$string['creditsok'] = 'This will use {$a->needed} of your {$a->balance} FifthEye credits.';
$string['creditsshort'] = 'Not enough credits: this needs {$a->needed} but only {$a->balance} are available. Top up in FifthEye first, or some students will be missed.';
$string['warn_markingworkflow'] = 'This assignment uses marking workflow, so grades written here stay hidden from students until you release them (Grading action → Set marking workflow state). Everything else works normally.';

// The handoff to FifthEye and back, which spans two systems and is where people get lost.
$string['nextstepsheading'] = 'What happens next';
$string['nextstep1'] = 'Open the run in FifthEye and press <strong>Start grading</strong>. This is the point credits are spent.';
$string['nextstep2'] = 'Review the marks — every score is yours to change — then press <strong>Approve &amp; release</strong>.';
$string['nextstep3'] = 'Grades appear in this gradebook within a few minutes. You will get a notification, so there is no need to keep checking.';
$string['opentograde'] = 'Open in FifthEye to grade';
$string['backtoassignment'] = 'Back to the assignment';

// Removes the wait on cron.
$string['checknow'] = 'Check for grades now';
$string['checknow_hint'] = 'Already approved in FifthEye? This fetches the grades immediately instead of waiting for the next check.';
$string['checkeddone'] = 'Checked FifthEye. Any approved grades have been written — the status below is up to date.';
$string['timeago'] = '{$a} ago';

// Notification sent when grades land, so the teacher does not have to watch for them.
$string['messageprovider:gradeswritten'] = 'FifthEye grades written to the gradebook';
$string['msg_gradeswritten_subject'] = '{$a->count} FifthEye grade(s) written to {$a->assignment}';
$string['msg_gradeswritten_body'] = 'FifthEye grades you approved have been written into the gradebook for "{$a->assignment}" — {$a->count} student(s). Open the assignment to see them.';
$string['msg_gradeswritten_link'] = 'View the grades';
$string['pushing'] = 'Sending submissions';
$string['pushedpages'] = 'sent ({$a} page(s))';
$string['alreadypushed'] = 'already sent, skipped';
$string['pushdone'] = '{$a} submission(s) sent to FifthEye.';
$string['previousruns'] = 'Previous runs for this assignment';
$string['openinfiftheye'] = 'Open in FifthEye';
$string['nextsteps'] = 'Nothing has been graded yet, and no credits have been spent. Open the run in FifthEye, press Start grading, review the marks, then press Approve. Grades appear in this gradebook within a few minutes of approval.';
$string['rejectedheading'] = 'Files FifthEye could not accept';
$string['skippedheading'] = 'Students skipped';
$string['skip_nosubmission'] = 'has not submitted';
$string['skip_nofiles'] = 'submitted no files';
$string['skip_toolarge'] = 'is larger than 3 MB';

// Table columns.
$string['col_started'] = 'Started';
$string['col_status'] = 'Status';
$string['col_review'] = 'Review';

// Run statuses, mirroring FifthEye's own vocabulary.
$string['status_awaiting_submissions'] = 'Waiting — not started in FifthEye yet';
$string['status_processing'] = 'Grading in FifthEye';
$string['status_review_pending'] = 'Graded — waiting for you to approve in FifthEye';
$string['status_approved'] = 'Approved — grades will be written on the next cron run';
$string['status_written'] = 'Grades written to this gradebook';
$string['status_failed'] = 'Failed';
$string['status_unknown'] = 'Unknown';

// Errors.
$string['apierror'] = 'FifthEye returned an error (HTTP {$a->status}, {$a->code}). {$a->detail}';
$string['err_noquestionpaper'] = 'The question paper did not upload. Try again.';
$string['err_notpointgraded'] = 'This assignment is not graded out of a number of points, so there is nothing for a score to be scaled onto. Set a maximum grade on the assignment first — FifthEye cannot write to a scale or an ungraded activity.';
$string['err_advancedgrading'] = 'This assignment is graded with a Moodle {$a} (advanced grading), and Moodle takes the grade from the criteria rather than from a number. FifthEye returns one overall score, which Moodle would accept and then discard — the feedback would arrive but the grade would stay empty. To publish grades, change the assignment\'s Grading method to "Simple direct grading". Your criteria are not wasted: FifthEye uses them as the marking instructions.';
$string['err_urlblocked'] = 'Moodle blocked this connection before sending it. This happens when the FifthEye URL is not the hosted https://www.fiftheyeai.com — typically a developer pointing at localhost. Moodle\'s cURL security has two gates and either one blocks you: "curlsecurityblockedhosts" rejects private addresses, and "curlsecurityallowedport" allows only ports 80 and 443. Both are under Site administration → General → Security → HTTP security. Keep 169.254.169.254 blocked.';

// Tasks.
$string['task_poll'] = 'Poll FifthEye for approved grades';

// Privacy.
$string['privacy:metadata:local_fiftheye_run'] = 'Which assignments have been sent to FifthEye, and which submissions have had a grade written back.';
$string['privacy:metadata:local_fiftheye_run:pushedby'] = 'The teacher who sent the assignment for grading.';
$string['privacy:metadata:local_fiftheye_run:written'] = 'The submission ids that have already had a grade written, so a student is not notified twice.';
$string['privacy:metadata:fiftheye'] = 'Submitted files and the question paper are sent to FifthEye to be graded. Students are identified to FifthEye only by their Moodle user id; no name or email address is sent.';
$string['privacy:metadata:fiftheye:userid'] = 'The Moodle user id, sent as an opaque reference so the returned grade can be matched to the right student.';
$string['privacy:metadata:fiftheye:submission'] = 'The files the student submitted, which FifthEye reads in order to mark them.';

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
 * @package   local_zachai
 * @copyright 2026 Zachai
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alreadypushed'] = 'already sent, skipped';
$string['apierror'] = 'Zachai returned an error (HTTP {$a->status}, {$a->code}). {$a->detail}';
$string['attachedtoassignment'] = 'already attached to this assignment';
$string['backtoassignment'] = 'Back to the assignment';
$string['checkeddone'] = 'Checked Zachai. Any approved grades have been written — the status below is up to date.';
$string['checknow'] = 'Check for grades now';
$string['checknow_hint'] = 'Already approved in Zachai? This fetches the grades immediately instead of waiting for the next check.';
$string['col_review'] = 'Review';
$string['col_started'] = 'Started';
$string['col_status'] = 'Status';
$string['creditsok'] = 'This will use {$a->needed} of your {$a->balance} Zachai credits.';
$string['creditsshort'] = 'Not enough credits: this needs {$a->needed} but only {$a->balance} are available. Top up in Zachai first, or some students will be missed.';
$string['err_advancedgrading'] = 'This assignment is graded with a Moodle {$a} (advanced grading), and Moodle takes the grade from the criteria rather than from a number. Zachai returns one overall score, which Moodle would accept and then discard — the feedback would arrive but the grade would stay empty. To publish grades, change the assignment\'s Grading method to "Simple direct grading". Your criteria are not wasted: Zachai uses them as the marking instructions.';
$string['err_noquestionpaper'] = 'The question paper did not upload. Try again.';
$string['err_notpointgraded'] = 'This assignment is not graded out of a number of points, so there is nothing for a score to be scaled onto. Set a maximum grade on the assignment first — Zachai cannot write to a scale or an ungraded activity.';
$string['err_urlblocked'] = 'Moodle blocked this connection before sending it. This happens when the Zachai URL is not the hosted https://www.zachai.co — typically a developer pointing at localhost. Moodle\'s cURL security has two gates and either one blocks you: "curlsecurityblockedhosts" rejects private addresses, and "curlsecurityallowedport" allows only ports 80 and 443. Both are under Site administration → General → Security → HTTP security. Keep 169.254.169.254 blocked.';
$string['messageprovider:gradeswritten'] = 'Zachai grades written to the gradebook';
$string['msg_gradeswritten_body'] = 'Zachai grades you approved have been written into the gradebook for "{$a->assignment}" — {$a->count} student(s). Open the assignment to see them.';
$string['msg_gradeswritten_link'] = 'View the grades';
$string['msg_gradeswritten_subject'] = '{$a->count} Zachai grade(s) written to {$a->assignment}';
$string['nextstep1'] = 'Open the run in Zachai and press <strong>Start grading</strong>. This is the point credits are spent.';
$string['nextstep2'] = 'Review the marks — every score is yours to change — then press <strong>Approve &amp; release</strong>.';
$string['nextstep3'] = 'Grades appear in this gradebook within a few minutes. You will get a notification, so there is no need to keep checking.';
$string['nextstepsheading'] = 'What happens next';
$string['nopaperattached'] = 'Tip: attach the question paper to the assignment itself (Edit settings → Additional files) and it will be offered here automatically next time.';
$string['notconfigured'] = 'Zachai is not set up on this site yet. An administrator needs to add the Zachai URL and API key in Site administration → Plugins → Local plugins → Zachai AI grading.';
$string['nothingtosend'] = 'No submitted files to send yet. Once students submit their work, come back here — nothing is sent, and nothing is charged, until then.';
$string['openinzachai'] = 'Open in Zachai';
$string['opentograde'] = 'Open in Zachai to grade';
$string['pluginname'] = 'Zachai AI grading';
$string['previousruns'] = 'Previous runs for this assignment';
$string['privacy:metadata:local_zachai_run'] = 'Which assignments have been sent to Zachai, and which submissions have had a grade written back.';
$string['privacy:metadata:local_zachai_run:pushedby'] = 'The teacher who sent the assignment for grading.';
$string['privacy:metadata:local_zachai_run:written'] = 'The submission ids that have already had a grade written, so a student is not notified twice.';
$string['privacy:metadata:zachai'] = 'Submitted files and the question paper are sent to Zachai to be graded. Students are identified to Zachai only by their Moodle user id; no name or email address is sent.';
$string['privacy:metadata:zachai:submission'] = 'The files the student submitted, which Zachai reads in order to mark them.';
$string['privacy:metadata:zachai:userid'] = 'The Moodle user id, sent as an opaque reference so the returned grade can be matched to the right student.';
$string['pushbutton'] = 'Send submissions to Zachai';
$string['pushdone'] = '{$a} submission(s) sent to Zachai.';
$string['pushedpages'] = 'sent ({$a} page(s))';
$string['pushheading'] = 'Grade with Zachai';
$string['pushing'] = 'Sending submissions';
$string['questionpaper'] = 'Question paper';
$string['questionpaper_help'] = 'A photo, scan or PDF of the question paper. Zachai marks each answer against this rather than reading answers in isolation, so it is required. A multi-page PDF is fine — every page is used.

Files already attached to this assignment are offered here, so if the question paper is attached there is nothing to upload.';
$string['reject_filetype'] = 'Zachai cannot read this kind of file. It reads photos (JPG, PNG, WebP) and PDF.';
$string['rejectedheading'] = 'Files Zachai could not accept';
$string['rubric'] = 'Marking instructions';
$string['rubric_help'] = 'How you want the work marked, in your own words. For example: "Score out of 10. 4 marks for the correct method, 4 for the working, 2 for presentation." Zachai always scores out of 10 and this plugin scales that onto the assignment\'s maximum grade.';
$string['rubricfrom_description'] = 'Pre-filled from the assignment description, which may not be marking criteria — worth a read before sending.';
$string['rubricfrom_grading'] = 'Pre-filled from this assignment\'s Moodle rubric / marking guide. Edit it if you want Zachai to weigh things differently.';
$string['rubricfrom_lastrun'] = 'Pre-filled from the last time you sent this assignment to Zachai.';
$string['rubricfrom_nothing'] = 'This assignment has no Moodle rubric or marking guide to borrow from, so this one needs writing. Set up a rubric on the assignment and it will be used automatically next time.';
$string['setting_apikey'] = 'API key';
$string['setting_apikey_desc'] = 'Sign in to Zachai, open Connections, choose Get a key beside Moodle, and paste the key here. The key is shown once; if it is lost, revoke it there and create another. Credits are billed to the Zachai account that created it.';
$string['setting_baseurl'] = 'Zachai URL';
$string['setting_baseurl_desc'] = 'Where Zachai is hosted, with no trailing slash. For example https://www.zachai.co';
$string['skip_nofiles'] = 'submitted no files';
$string['skip_nosubmission'] = 'has not submitted';
$string['skip_toolarge'] = 'is larger than 3 MB';
$string['skippedheading'] = 'Students skipped';
$string['status_approved'] = 'Approved — grades will be written on the next cron run';
$string['status_awaiting_submissions'] = 'Waiting — not started in Zachai yet';
$string['status_failed'] = 'Failed';
$string['status_processing'] = 'Grading in Zachai';
$string['status_review_pending'] = 'Graded — waiting for you to approve in Zachai';
$string['status_unknown'] = 'Unknown';
$string['status_written'] = 'Grades written to this gradebook';
$string['task_poll'] = 'Poll Zachai for approved grades';
$string['timeago'] = '{$a} ago';
$string['uploadedpaper'] = 'File to upload';
$string['uploadinstead'] = 'Upload a different file…';
$string['warn_markingworkflow'] = 'This assignment uses marking workflow, so grades written here stay hidden from students until you release them (Grading action → Set marking workflow state). Everything else works normally.';
$string['willsend'] = '<strong>{$a->send} of {$a->total} students</strong> will be sent for marking.';
$string['wontsend'] = 'Not sent ({$a->count}): {$a->names}';
$string['zachai:push'] = 'Send assignment submissions to Zachai for grading';

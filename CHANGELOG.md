# Changelog

All notable changes to `local_zachai`. Format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions are the plugin's
`$plugin->release`, with the `$plugin->version` date stamp in brackets.

## [0.2.0] — 2026-12-24 (2026122400)

First version for Moodle Marketplace.

### Changed

- FifthEye is now Zachai, so the plugin is `local_zachai` and talks to `https://www.zachai.co`.
  Moodle treats this as a new plugin: a site that tried `local_fiftheye` removes it and installs
  this one.
- The credits a class needs are shown correctly. It said 1 for each student, and it is 2.
- **Check for grades now** and **Cancel** no longer print a warning on sites with debugging on.
- Supports Moodle 4.5 to 5.3. Status colours show on both.

## [0.1.0] — 2026-07-29 (2026072901)

First release. Alpha: verified end to end against Moodle 4.5.12 / PHP 8.2 / PostgreSQL 16,
but not yet used on a real class.

### Added

- Send an assignment's submitted files to FifthEye for marking, from the assignment's settings
  menu (`local/fiftheye:push`, editing teachers and managers).
- Scheduled task that polls open runs every five minutes and writes approved grades into the
  gradebook, scaling FifthEye's score out of 10 onto the assignment's own maximum.
- Grades are never written without a human approving them in FifthEye first — an unapproved run
  returns no results, so there is nothing the task could publish early.
- Multi-page answers: a PDF submission is graded as pages, not just its first page.
- Pre-fills the push form from what Moodle already knows — the question paper from the
  assignment's attachments, and the marking instructions from its rubric or marking guide, else
  the previous run, else the assignment description. A note says which was used.
- Records which submissions have been written, so a re-poll cannot re-notify students.
- Privacy provider declaring the external service; students are identified to FifthEye only by
  an opaque Moodle user id, never a name or email address.
- `tests/scale_test.php` covering the grade scaling, including clamping before scaling so a
  malformed score cannot write a negative or over-maximum grade.

### Refuses early, rather than failing later

Each of these was found by running the plugin against a real Moodle, and each one silently
lost grades before it was handled:

- **Advanced grading.** An assignment graded by rubric or marking guide takes its grade from the
  criteria and discards a plain score, storing `-1`. Feedback arrived and the grade did not.
  The push page now blocks before credits are spent, and says to switch to simple direct grading.
- **Unverified writes.** The task reads back what Moodle stored rather than trusting that
  `save_grade` worked, and reports the mismatch when it did not.
- **Partial publishes.** A run only becomes terminal once every publishable result is in the
  gradebook. Marking a run "written" after writing nothing turned a broken publish into a
  silent one.
- **Scale-graded or ungraded assignments**, which have no number for a score to scale onto.
- **Moodle's cURL security**, which has two independent gates — blocked hosts *and* an
  allowlist of ports 80/443. Both are now named in the error instead of surfacing as a parse
  failure.
- **`assignfeedback_comments` disabled site-wide**, which used to throw; scores are now written
  without feedback instead.

### Known limitations

- The push is synchronous, one request per student. A very large class can outlive the PHP
  request; this is safe to re-run because FifthEye de-duplicates on submission id, so a repeat
  resumes rather than double-grading.
- Resubmissions are not detected — a student who resubmits after a push needs a new run.
- Feedback is a numeric grade plus one overall comment. Per-criterion detail and the annotated
  script stay in FifthEye.
- Marking workflow is left untouched, so grades written under it stay hidden until released.

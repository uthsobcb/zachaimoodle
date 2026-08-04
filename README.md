# local_fiftheye — AI grading for Moodle assignments

Sends an assignment's submitted scripts to [FifthEye](https://www.fiftheyeai.com) to be marked
against a rubric, and writes the approved grades back into the Moodle gradebook.

**A grade is never written without a human approving it.** FifthEye withholds results until a
teacher has reviewed them and pressed Approve; until then this plugin polls and gets `null`.

```
push.php  ── create run ──▶ FifthEye
push.php  ── one submission per student ──▶ FifthEye
                                            teacher opens FifthEye, grades, reviews, approves
task/poll ◀── approved scores + feedback ──
task/poll ── save_grade() ──▶ Moodle gradebook
```

Nothing calls back into Moodle. There is no web service to enable, no token to mint, and no URL
to expose to the internet — which is the point of the design.

## Install

```bash
cd /path/to/moodle
git clone <this repo> local/fiftheye
php admin/cli/upgrade.php
```

Then, as an admin: **Site administration → Plugins → Local plugins → FifthEye AI grading**

| Setting | Value |
|---|---|
| FifthEye URL | `https://www.fiftheyeai.com` (or your own instance, no trailing slash) |
| API key | from FifthEye → Dashboard → Connections → Connect. **Shown once.** |

Credits are billed to the FifthEye account that created the key. One key per site means one
shared pool, which is usually what an institution wants.

FifthEye is a hosted service at `https://www.fiftheyeai.com`, which needs no special network
config. The one place that bites is **pointing the plugin at a dev FifthEye on localhost** — see
Testing below.

## Use

On any assignment, **Settings menu → Grade with FifthEye**. Upload the question paper, write the
marking instructions, and send. Then follow the link into FifthEye to start grading, review, and
approve. Grades land in the gradebook within five minutes of approval (cron).

Requires the `local/fiftheye:push` capability — editing teachers and managers by default.

## What it needs from the assignment

- **Graded out of points.** A scale or an ungraded activity has no number to scale a score onto,
  so the push page refuses before spending anything.
- **File submissions.** Online-text submissions are not read (nothing is rendered to mark).
- **Marking workflow off**, or you will need to release grades yourself afterwards — the poll
  task writes the grade but deliberately does not change workflow state.

Accepted files: `jpg`, `jpeg`, `png`, `webp`, `pdf`. A multi-page PDF is rendered to one image per
page and marked as pages, up to 8 pages per PDF and 10 per student. DOCX is rejected per file,
with a reason, without failing the run. Anything over 3 MB is skipped before upload.

## Testing it

**Test the protocol before trusting the plugin.** The FifthEye repo has a driver that exercises
the whole contract from node — idempotent run creation, per-submission dedupe, file rejection,
and the approval gate — with no Moodle involved:

```bash
node scripts/lms-e2e.mjs --key fe_lms_… --url http://localhost:3000 --wait
```

Then the plugin:

```bash
# 1. A Moodle to break. moodle-docker, not bitnami — plugin mounts are less of a fight.
git clone https://github.com/moodlehq/moodle-docker && cd moodle-docker
export MOODLE_DOCKER_WWWROOT=/path/to/moodle MOODLE_DOCKER_DB=pgsql
bin/moodle-docker-compose up -d
bin/moodle-docker-compose exec webserver php admin/cli/install_database.php \
    --agree-license --adminpass=test --adminemail=admin@example.com

# 2. Point the plugin at a local FifthEye. From inside the container the host reachable as
#    host.docker.internal on Docker Desktop — no tunnel needed:
#      FifthEye URL = http://host.docker.internal:3000
#    Moodle will REFUSE that until you open BOTH of its cURL security gates, because it has
#    two and either one blocks you (the plugin reports `url_blocked` when this happens):
#      curlsecurityblockedhosts  — drop 192.168.0.0/16 (host.docker.internal lives there)
#      curlsecurityallowedport   — add 3000 (default allows ONLY 80 and 443)
#    Site administration → General → Security → HTTP security. Keep 169.254.169.254 blocked.
#    None of this applies to the hosted https://www.fiftheyeai.com.

# 3. Unit test, then cron on demand rather than waiting five minutes.
bin/moodle-docker-compose exec webserver vendor/bin/phpunit local/fiftheye/tests/scale_test.php
bin/moodle-docker-compose exec webserver php admin/cli/scheduled_task.php \
    --execute='\local_fiftheye\task\poll'
```

A full manual pass: one assignment, two students with a JPEG each and one with a 3-page PDF, push,
then in FifthEye start → review → approve, then run the poll task and check the gradebook. Push
the same assignment twice on purpose — the second push must report "already sent" for everyone and
must not double-charge.

## Known limits

| | |
|---|---|
| Push is synchronous | One HTTP request per student, inline in the page. A very large class can outlive the PHP request — that is survivable, because FifthEye dedupes on submission id, so re-running the form resumes rather than double-grading. Marked `ponytail:` in `push.php` with the upgrade path (an ad-hoc task). |
| Resubmissions | Not detected. A student who resubmits after a push needs a fresh run. |
| Feedback | A numeric grade plus one overall comment. Per-criterion detail and the annotated script stay in FifthEye. |
| Grader identity | The teacher who pushed. Grades are written as that user so capability checks are honest; if they have left the course the run is marked failed rather than written by a phantom. |
| Untested | Written against the Moodle 4.1 APIs but not yet run against a live Moodle. Treat the first pilot as a shakedown. |

## Layout

```
version.php              component, version, requires 4.1
settings.php             site settings: URL + API key
lib.php                  navigation hook → the assignment's settings menu
push.php                 the teacher page: create run, push submissions
classes/client.php       HTTP client for /api/lms/v1 + grade scaling
classes/form/push_form.php
classes/task/poll.php    cron: poll, then write approved grades
classes/privacy/provider.php
db/install.xml           local_fiftheye_run
db/tasks.php  db/access.php
lang/en/local_fiftheye.php
tests/scale_test.php
```

The wire contract is `docs/LMS-PLUGIN-API.md` in the FifthEye repo. It is versioned in the path
(`/api/lms/v1`), so a breaking change ships as `v2` and this plugin keeps working until updated.

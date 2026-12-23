# Zachai AI grading for Moodle assignments

Sends the work students handed in for an assignment to [Zachai](https://www.zachai.co), where AI
drafts a mark and comments against your marking instructions. You check them in Zachai, and the
marks you approve are written into the Moodle gradebook.

**No mark reaches Moodle until a teacher has approved it.**

## You need a Zachai account

This plugin is free, and it does nothing without [Zachai](https://www.zachai.co), a separate online
service that charges for AI marking.

- A free account includes 25 credits a month. Marking one student's work uses 2 credits.
  More credits are paid for: see [prices](https://www.zachai.co/pricing).
- To get your key, sign in to Zachai, open **Connections**, and choose **Get a key** beside Moodle.
  The key is shown once.
- Students need no account.

## What is sent to Zachai

The question paper, your marking instructions, the assignment's name and number, the course number,
the files students handed in, and each student's Moodle user number. Names and email addresses are
not sent, although a student may have written their name on the work itself. The plugin says the
same in Moodle's privacy registry.

## Install

1. In Moodle, open **Site administration > Plugins > Install plugins** and add the ZIP file.
   Or put this folder at `local/zachai` (`public/local/zachai` from Moodle 5.1) and run
   `php admin/cli/upgrade.php`.
2. Open **Site administration > Plugins > Local plugins > Zachai AI grading** and paste the key.
   Leave the address as it is.

One key serves the whole site. The credits come from the Zachai account or school that made it.

Works with Moodle 4.5 to 5.3.

## Use

1. Open an assignment and choose **Grade with Zachai** from its menu.
2. Check the question paper and the marking instructions. They are filled in from the assignment
   when it has them.
3. Send the work. Follow the link to Zachai, start the marking, check the marks, and approve them.
4. The marks arrive in the gradebook within about five minutes, or at once if you press
   **Check for grades now**.

Editing teachers and managers can do this. The permission is `local/zachai:push`.

## What the assignment needs

- **A maximum grade in points.** A scale has no number to write a mark to.
- **Simple direct grading.** With a Moodle rubric or marking guide, Moodle works the grade out
  itself and throws a plain mark away. The page says so before any credit is used.
- **File submissions**: `jpg`, `jpeg`, `png`, `webp` or `pdf`, up to 3 MB each and 10 pages for
  each student. Text typed into Moodle and Word files are not read.
- With **marking workflow** on, marks stay hidden from students until you release them.

## How it works

Moodle always makes the connection. Zachai never connects to your Moodle, so there is no web
service to switch on and nothing to open to the internet.

## Testing it

**Test the protocol before trusting the plugin.** The Zachai repo has a driver that exercises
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

# 2. Point the plugin at a local Zachai. From inside the container the host reachable as
#    host.docker.internal on Docker Desktop — no tunnel needed:
#      Zachai URL = http://host.docker.internal:3000
#    Moodle will REFUSE that until you open BOTH of its cURL security gates, because it has
#    two and either one blocks you (the plugin reports `url_blocked` when this happens):
#      curlsecurityblockedhosts  — drop 192.168.0.0/16 (host.docker.internal lives there)
#      curlsecurityallowedport   — add 3000 (default allows ONLY 80 and 443)
#    Site administration → General → Security → HTTP security. Keep 169.254.169.254 blocked.
#    None of this applies to the hosted https://www.zachai.co.

# 3. Unit test, then cron on demand rather than waiting five minutes.
bin/moodle-docker-compose exec webserver vendor/bin/phpunit local/zachai/tests/scale_test.php
bin/moodle-docker-compose exec webserver php admin/cli/scheduled_task.php \
    --execute='\local_zachai\task\poll'
```

A full manual pass: one assignment, two students with a JPEG each and one with a 3-page PDF, push,
then in Zachai start → review → approve, then run the poll task and check the gradebook. Push
the same assignment twice on purpose — the second push must report "already sent" for everyone and
must not double-charge.

## Known limits

| | |
|---|---|
| Push is synchronous | One HTTP request per student, inline in the page. A very large class can outlive the PHP request — that is survivable, because Zachai dedupes on submission id, so re-running the form resumes rather than double-grading. Marked `ponytail:` in `push.php` with the upgrade path (an ad-hoc task). |
| Resubmissions | Not detected. A student who resubmits after a push needs a fresh run. |
| Feedback | A numeric grade plus one overall comment. Per-criterion detail and the annotated script stay in Zachai. |
| Grader identity | The teacher who pushed. Grades are written as that user so capability checks are honest; if they have left the course the run is marked failed rather than written by a phantom. |

## Layout

```
version.php              component, version, requires 4.5
settings.php             site settings: URL + API key
lib.php                  navigation hook → the assignment's settings menu
push.php                 the teacher page: create run, push submissions
classes/client.php       HTTP client for /api/lms/v1 + grade scaling
classes/form/push_form.php
classes/task/poll.php    cron: poll, then write approved grades
classes/privacy/provider.php
db/install.xml           local_zachai_run
db/tasks.php  db/access.php
lang/en/local_zachai.php
tests/scale_test.php
```

The wire contract is `docs/LMS-PLUGIN-API.md` in the Zachai repo. It is versioned in the path
(`/api/lms/v1`), so a breaking change ships as `v2` and this plugin keeps working until updated.

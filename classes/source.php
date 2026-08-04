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
 * Find what Moodle already knows, so the teacher is not asked to supply it again.
 *
 * An assignment usually already carries the question paper as an attachment, and if the teacher
 * set up a Moodle rubric or marking guide then the marking criteria exist too. Asking for both a
 * second time is friction we invented, not a constraint of the API.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_fiftheye;

/**
 * Find what Moodle already knows, so the teacher is not asked to supply it again.
 *
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class source {
    /** File areas on mod_assign that can legitimately hold a question paper. */
    const PAPER_AREAS = ['introattachment', 'intro'];

    /**
     * Files already attached to this assignment that FifthEye could grade against.
     *
     * @param \context_module $context
     * @return \stored_file[] keyed by file id, newest area first.
     */
    public static function question_files(\context_module $context): array {
        $fs = get_file_storage();
        $found = [];

        foreach (self::PAPER_AREAS as $area) {
            foreach ($fs->get_area_files($context->id, 'mod_assign', $area, false, 'filename', false) as $file) {
                $ext = strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION));
                // Same list the API accepts; no point offering a .docx it will reject.
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
                    continue;
                }
                $found[$file->get_id()] = $file;
            }
        }

        return $found;
    }

    /**
     * Load one of those files back, by id.
     *
     * The id arrives from a form submission, so it is re-checked against this assignment's own
     * areas — otherwise a crafted id would read any file in the site out of the file store.
     *
     * @param \context_module $context
     * @param int $fileid
     * @return \stored_file|null
     */
    public static function question_file_by_id(\context_module $context, int $fileid): ?\stored_file {
        $file = get_file_storage()->get_file_by_id($fileid);
        if (
            !$file
            || (int)$file->get_contextid() !== (int)$context->id
            || $file->get_component() !== 'mod_assign'
            || !in_array($file->get_filearea(), self::PAPER_AREAS, true)
        ) {
            return null;
        }
        return $file;
    }

    /**
     * Best marking instructions available without asking, in order of how specific they are.
     *
     * @param \context_module $context
     * @param int $cmid
     * @param \stdClass $instance The assign record.
     * @return array [text, whereitcamefrom] — the second is a lang-string key for the hint.
     */
    public static function suggested_rubric(\context_module $context, int $cmid, \stdClass $instance): array {
        $fromgrading = self::rubric_from_advanced_grading($context);
        if ($fromgrading !== '') {
            return [$fromgrading, 'rubricfrom_grading'];
        }

        $last = self::rubric_from_last_run($cmid);
        if ($last !== '') {
            return [$last, 'rubricfrom_lastrun'];
        }

        $intro = trim(html_to_text((string)$instance->intro, 0, false));
        if ($intro !== '') {
            return [$intro, 'rubricfrom_description'];
        }

        return ['', 'rubricfrom_nothing'];
    }

    /**
     * Who a push would actually send, and who it would pass over.
     *
     * Shown on the form so the outcome is visible before the button is pressed. Previously the
     * only way to learn that half a class had not submitted was to send the other half first.
     *
     * @param \assign $assign
     * @param \context_module $context
     * @return array [int $sendable, string[] $skipped] — skipped entries read "Name — reason".
     */
    public static function submission_counts(\assign $assign, \context_module $context): array {
        $fs = get_file_storage();
        $sendable = 0;
        $skipped = [];

        foreach ($assign->list_participants(0, false) as $participant) {
            $submission = $assign->get_user_submission($participant->id, false);
            if (!$submission || $submission->status !== ASSIGN_SUBMISSION_STATUS_SUBMITTED) {
                $skipped[] = fullname($participant) . ' — ' . get_string('skip_nosubmission', 'local_fiftheye');
                continue;
            }
            $files = $fs->get_area_files(
                $context->id,
                'assignsubmission_file',
                'submission_files',
                $submission->id,
                'id',
                false
            );
            if (!$files) {
                $skipped[] = fullname($participant) . ' — ' . get_string('skip_nofiles', 'local_fiftheye');
                continue;
            }
            $sendable++;
        }

        return [$sendable, $skipped];
    }

    /**
     * Which advanced grading method the assignment uses, if any.
     *
     * This decides whether a grade can be published at all. When a rubric or marking guide is
     * active, assign takes the grade from the criteria filling and discards a plain number —
     * it stores -1 and the gradebook stays empty. FifthEye returns one overall score, so there
     * is nothing to fill criteria with.
     *
     * @param \context_module $context
     * @return string|null 'rubric', 'guide', … or null for simple direct grading.
     */
    public static function advanced_grading_method(\context_module $context): ?string {
        global $CFG;
        require_once($CFG->dirroot . '/grade/grading/lib.php');
        $method = get_grading_manager($context, 'mod_assign', 'submissions')->get_active_method();
        return $method ?: null;
    }

    /**
     * Turn a Moodle rubric or marking guide into the plain text the grader reads.
     *
     * @param \context_module $context
     * @return string '' when the assignment uses simple direct grading.
     */
    private static function rubric_from_advanced_grading(\context_module $context): string {
        $method = self::advanced_grading_method($context);
        if (!$method) {
            return '';
        }
        $manager = get_grading_manager($context, 'mod_assign', 'submissions');

        try {
            $definition = $manager->get_controller($method)->get_definition();
        } catch (\Throwable $e) {
            // A method selected but never defined throws; that is not an error worth surfacing.
            return '';
        }
        if (!$definition) {
            return '';
        }

        $lines = [];
        $strip = static fn($html) => trim(html_to_text((string)$html, 0, false));

        if ($method === 'rubric' && !empty($definition->rubric_criteria)) {
            $total = 0;
            foreach ($definition->rubric_criteria as $criterion) {
                $levels = $criterion['levels'] ?? [];
                $max = 0;
                $descs = [];
                foreach ($levels as $level) {
                    $max = max($max, (float)($level['score'] ?? 0));
                    $score = rtrim(rtrim(number_format((float)($level['score'] ?? 0), 2, '.', ''), '0'), '.');
                    $descs[] = $score . ' = ' . $strip($level['definition'] ?? '');
                }
                $total += $max;
                $lines[] = '- ' . $strip($criterion['description'] ?? '') . ' (max ' . $max . '): ' . implode('; ', $descs);
            }
            array_unshift($lines, 'Mark against this rubric, total ' . $total . ' marks:');
            return implode("\n", $lines);
        }

        if ($method === 'guide' && !empty($definition->guide_criteria)) {
            $total = 0;
            foreach ($definition->guide_criteria as $criterion) {
                $max = (float)($criterion['maxscore'] ?? 0);
                $total += $max;
                $name = $strip($criterion['shortname'] ?? '');
                $desc = $strip($criterion['description'] ?? '');
                $lines[] = '- ' . ($name !== '' ? $name . ': ' : '') . $desc . ' (max ' . $max . ')';
            }
            array_unshift($lines, 'Mark against this marking guide, total ' . $total . ' marks:');
            return implode("\n", $lines);
        }

        return '';
    }

    /**
     * The rubric used the last time this assignment was pushed.
     *
     * Resubmissions need a new run by design, so a teacher pushing the same assignment twice is
     * the normal case rather than the exception.
     *
     * @param int $cmid
     * @return string
     */
    private static function rubric_from_last_run(int $cmid): string {
        global $DB;
        $rubric = $DB->get_field_sql(
            'SELECT rubric FROM {local_fiftheye_run}
              WHERE cmid = ? AND rubric IS NOT NULL AND ' . $DB->sql_isnotempty('local_fiftheye_run', 'rubric', false, false) . '
           ORDER BY timecreated DESC',
            [$cmid],
            IGNORE_MULTIPLE
        );
        return $rubric === false ? '' : (string)$rubric;
    }
}

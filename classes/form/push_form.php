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
 * What FifthEye needs before a run can start — pre-filled from the assignment wherever possible.
 *
 * A teacher who attached the question paper to the assignment and set up a Moodle rubric should
 * be able to press the button without typing anything. See local_fiftheye\source.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
namespace local_fiftheye\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * What FifthEye needs before a run can start — pre-filled from the assignment wherever possible.
 *
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class push_form extends \moodleform {
    /** Value of the paper-source select meaning "I will upload one". */
    const UPLOAD = '__upload__';

    /**
     * Build the form.
     */
    protected function definition() {
        $mform = $this->_form;
        $cmid = $this->_customdata['cmid'];
        /** @var \stored_file[] $attached */
        $attached = $this->_customdata['attached'];
        $rubric = $this->_customdata['rubric'];
        $rubricsource = $this->_customdata['rubricsource'];

        $mform->addElement('hidden', 'cmid', $cmid);
        $mform->setType('cmid', PARAM_INT);

        // Question paper.
        // Required by FifthEye: it marks each answer *against* the paper rather than grading
        // answers in isolation. But the assignment usually already has it.
        if ($attached) {
            $choices = [];
            foreach ($attached as $id => $file) {
                $choices[$id] = $file->get_filename() . ' — ' . get_string('attachedtoassignment', 'local_fiftheye');
            }
            $choices[self::UPLOAD] = get_string('uploadinstead', 'local_fiftheye');

            $mform->addElement('select', 'papersource', get_string('questionpaper', 'local_fiftheye'), $choices);
            $mform->setDefault('papersource', array_key_first($choices));
            $mform->addHelpButton('papersource', 'questionpaper', 'local_fiftheye');

            $mform->addElement('filepicker', 'questionpaper', get_string('uploadedpaper', 'local_fiftheye'), null, [
                'accepted_types' => ['.jpg', '.jpeg', '.png', '.webp', '.pdf'],
                'maxbytes'       => 3 * 1024 * 1024,
            ]);
            // Only relevant once "upload a different file" is chosen.
            $mform->hideIf('questionpaper', 'papersource', 'neq', self::UPLOAD);
        } else {
            $mform->addElement('filepicker', 'questionpaper', get_string('questionpaper', 'local_fiftheye'), null, [
                'accepted_types' => ['.jpg', '.jpeg', '.png', '.webp', '.pdf'],
                'maxbytes'       => 3 * 1024 * 1024,
            ]);
            $mform->addRule('questionpaper', get_string('required'), 'required', null, 'client');
            $mform->addHelpButton('questionpaper', 'questionpaper', 'local_fiftheye');
            $mform->addElement('static', 'nopaperhint', '', get_string('nopaperattached', 'local_fiftheye'));
        }

        // Marking instructions.
        $mform->addElement('textarea', 'rubric', get_string('rubric', 'local_fiftheye'), [
            'rows' => 8, 'cols' => 70, 'style' => 'width:100%',
        ]);
        $mform->setType('rubric', PARAM_TEXT);
        $mform->setDefault('rubric', $rubric);
        $mform->addRule('rubric', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('rubric', 'rubric', 'local_fiftheye');
        // Say where the prefill came from — an unexplained wall of text in a box is worse than
        // an empty box.
        $mform->addElement('static', 'rubricorigin', '', get_string($rubricsource, 'local_fiftheye'));

        $this->add_action_buttons(true, get_string('pushbutton', 'local_fiftheye'));
    }

    /**
     * A paper has to come from somewhere.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $usingupload = empty($this->_customdata['attached'])
            || ($data['papersource'] ?? self::UPLOAD) === self::UPLOAD;

        if ($usingupload && empty($this->get_new_filename('questionpaper'))) {
            $errors['questionpaper'] = get_string('err_noquestionpaper', 'local_fiftheye');
        }

        return $errors;
    }
}

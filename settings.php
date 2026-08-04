<?php
// This file is part of local_fiftheye — AI grading for Moodle assignments via FifthEye.

/**
 * Site-level settings: where FifthEye lives and which key to talk to it with.
 *
 * One key per Moodle site, held by an admin. FifthEye bills the teacher who minted it, so a
 * site sharing one key shares one credit pool — which is what an institution wants.
 *
 * @package   local_fiftheye
 * @copyright 2026 FifthEye
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_fiftheye', get_string('pluginname', 'local_fiftheye'));

    $settings->add(new admin_setting_configtext(
        'local_fiftheye/baseurl',
        get_string('setting_baseurl', 'local_fiftheye'),
        get_string('setting_baseurl_desc', 'local_fiftheye'),
        'https://www.fiftheyeai.com',
        PARAM_URL
    ));

    // configpasswordunmask, not configtext: the key is a credential and should not sit in
    // plain sight on a shared admin screen.
    $settings->add(new admin_setting_configpasswordunmask(
        'local_fiftheye/apikey',
        get_string('setting_apikey', 'local_fiftheye'),
        get_string('setting_apikey_desc', 'local_fiftheye'),
        ''
    ));

    $ADMIN->add('localplugins', $settings);
}

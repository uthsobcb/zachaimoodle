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
 * Site-level settings: where Zachai lives and which key to talk to it with.
 *
 * One key per Moodle site, held by an admin. Zachai bills the teacher who minted it, so a
 * site sharing one key shares one credit pool — which is what an institution wants.
 *
 * @package   local_zachai
 * @copyright 2026 Zachai
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_zachai', get_string('pluginname', 'local_zachai'));

    $settings->add(new admin_setting_configtext(
        'local_zachai/baseurl',
        get_string('setting_baseurl', 'local_zachai'),
        get_string('setting_baseurl_desc', 'local_zachai'),
        'https://www.zachai.co',
        PARAM_URL
    ));

    // Configpasswordunmask, not configtext: the key is a credential and should not sit in
    // plain sight on a shared admin screen.
    $settings->add(new admin_setting_configpasswordunmask(
        'local_zachai/apikey',
        get_string('setting_apikey', 'local_zachai'),
        get_string('setting_apikey_desc', 'local_zachai'),
        ''
    ));

    $ADMIN->add('localplugins', $settings);
}

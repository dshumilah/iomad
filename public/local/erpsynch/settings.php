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
 * Admin Settings configuration for local_erpsynch.
 * Includes connection details, theme color pickers, endpoint URIs, login lock,
 * and course resource re-use settings.
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category('local_erpsynch_category', get_string('pluginname', 'local_erpsynch')));

    $ADMIN->add('local_erpsynch_category', new admin_externalpage(
        'local_erpsynch_dashboard',
        'ERP Integration Control Panel',
        new moodle_url('/local/erpsynch/index.php'),
        'local/erpsynch:manage'
    ));

    $ADMIN->add('local_erpsynch_category', new admin_externalpage(
        'local_erpsynch_company_settings',
        'Per-Institution API Endpoints',
        new moodle_url('/local/erpsynch/company_settings.php'),
        'local/erpsynch:manage'
    ));

    $settings = new admin_settingpage('local_erpsynch', get_string('settings_heading', 'local_erpsynch'));
    $ADMIN->add('local_erpsynch_category', $settings);

    // ==========================================
    // 1. UI Theme & Custom Color Settings
    // ==========================================
    $settings->add(new admin_setting_heading(
        'local_erpsynch/theme_heading',
        get_string('theme_heading', 'local_erpsynch'),
        get_string('theme_heading_desc', 'local_erpsynch')
    ));

    $settings->add(new admin_setting_configcolourpicker(
        'local_erpsynch/primarycolor',
        get_string('primarycolor', 'local_erpsynch'),
        get_string('primarycolor_desc', 'local_erpsynch'),
        '#334155'
    ));

    $settings->add(new admin_setting_configcolourpicker(
        'local_erpsynch/accentcolor',
        get_string('accentcolor', 'local_erpsynch'),
        get_string('accentcolor_desc', 'local_erpsynch'),
        '#ea580c'
    ));

    // ==========================================
    // 2. Active Session Portal Login Lock
    // ==========================================
    $settings->add(new admin_setting_heading(
        'local_erpsynch/sessionlock_heading',
        get_string('sessionlock_heading', 'local_erpsynch'),
        get_string('sessionlock_heading_desc', 'local_erpsynch')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_erpsynch/sessionloginlock',
        get_string('sessionloginlock', 'local_erpsynch'),
        get_string('sessionloginlock_desc', 'local_erpsynch'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/sessionlock_message',
        get_string('sessionlock_message', 'local_erpsynch'),
        get_string('sessionlock_message_desc', 'local_erpsynch'),
        'Access Restricted: You currently have 0 registered units for the active academic session. Please register your units or contact the administrator.',
        PARAM_TEXT
    ));

    // ==========================================
    // 3. Course Resource Re-use & Content Duplication
    // ==========================================
    $settings->add(new admin_setting_heading(
        'local_erpsynch/reuse_heading',
        get_string('reuse_heading', 'local_erpsynch'),
        get_string('reuse_heading_desc', 'local_erpsynch')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_erpsynch/enableresourcereuse',
        get_string('enableresourcereuse', 'local_erpsynch'),
        get_string('enableresourcereuse_desc', 'local_erpsynch'),
        1
    ));

    // ==========================================
    // 4. Group Password Reset Security Settings
    // ==========================================
    $settings->add(new admin_setting_heading(
        'local_erpsynch/resetsecurity_heading',
        get_string('resetsecurity_heading', 'local_erpsynch'),
        get_string('resetsecurity_heading_desc', 'local_erpsynch')
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_erpsynch/resetsecretpassword',
        get_string('resetsecretpassword', 'local_erpsynch'),
        get_string('resetsecretpassword_desc', 'local_erpsynch'),
        'ResetSecret@2026'
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_erpsynch/deletionsecretpassword',
        get_string('deletionsecretpassword', 'local_erpsynch'),
        get_string('deletionsecretpassword_desc', 'local_erpsynch'),
        'DeleteSecret@2026'
    ));

    // ==========================================
    // 4. ERP API Connection Settings
    // ==========================================
    $settings->add(new admin_setting_heading(
        'local_erpsynch/connection_heading',
        get_string('connection_heading', 'local_erpsynch'),
        get_string('connection_heading_desc', 'local_erpsynch')
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/apiurl',
        get_string('apiurl', 'local_erpsynch'),
        get_string('apiurl_desc', 'local_erpsynch'),
        'http://localhost:1083/api/',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/username',
        get_string('username', 'local_erpsynch'),
        get_string('username_desc', 'local_erpsynch'),
        '',
        PARAM_RAW
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_erpsynch/password',
        get_string('password', 'local_erpsynch'),
        get_string('password_desc', 'local_erpsynch'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/apikey',
        get_string('apikey', 'local_erpsynch'),
        get_string('apikey_desc', 'local_erpsynch'),
        '',
        PARAM_RAW
    ));

    // ==========================================
    // 5. Endpoint URIs
    // ==========================================
    $settings->add(new admin_setting_heading(
        'local_erpsynch/endpoints_heading',
        get_string('endpoints_heading', 'local_erpsynch'),
        get_string('endpoints_heading_desc', 'local_erpsynch')
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/students_endpoint',
        get_string('students_endpoint', 'local_erpsynch'),
        get_string('students_endpoint_desc', 'local_erpsynch'),
        'courses/getstudents',
        PARAM_RAW
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/staff_endpoint',
        get_string('staff_endpoint', 'local_erpsynch'),
        get_string('staff_endpoint_desc', 'local_erpsynch'),
        'courses/getstaffs',
        PARAM_RAW
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/session_endpoint',
        get_string('session_endpoint', 'local_erpsynch'),
        get_string('session_endpoint_desc', 'local_erpsynch'),
        'session/current',
        PARAM_RAW
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/courses_endpoint',
        get_string('courses_endpoint', 'local_erpsynch'),
        get_string('courses_endpoint_desc', 'local_erpsynch'),
        'courses/getcourses',
        PARAM_RAW
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/enrolments_endpoint',
        get_string('enrolments_endpoint', 'local_erpsynch'),
        get_string('enrolments_endpoint_desc', 'local_erpsynch'),
        'enrolments/registered',
        PARAM_RAW
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/student_units_endpoint',
        get_string('student_units_endpoint', 'local_erpsynch'),
        get_string('student_units_endpoint_desc', 'local_erpsynch'),
        'courses/registeredunitcodes',
        PARAM_RAW
    ));

    // ==========================================
    // 6. API & Sync Options
    // ==========================================
    $settings->add(new admin_setting_heading(
        'local_erpsynch/options_heading',
        get_string('options_heading', 'local_erpsynch'),
        get_string('options_heading_desc', 'local_erpsynch')
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/timeout',
        get_string('timeout', 'local_erpsynch'),
        get_string('timeout_desc', 'local_erpsynch'),
        30,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configselect(
        'local_erpsynch/sslverify',
        get_string('sslverify', 'local_erpsynch'),
        get_string('sslverify_desc', 'local_erpsynch'),
        1,
        [1 => get_string('yes'), 0 => get_string('no')]
    ));

    $settings->add(new admin_setting_heading(
        'local_erpsynch/sync_heading',
        get_string('sync_heading', 'local_erpsynch'),
        get_string('sync_heading_desc', 'local_erpsynch')
    ));

    $settings->add(new admin_setting_configtext(
        'local_erpsynch/batchsize',
        get_string('batchsize', 'local_erpsynch'),
        get_string('batchsize_desc', 'local_erpsynch'),
        100,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_erpsynch/autosync',
        get_string('autosync', 'local_erpsynch'),
        get_string('autosync_desc', 'local_erpsynch'),
        1
    ));

    $settings->add(new admin_setting_heading(
        'local_erpsynch/debug_heading',
        get_string('debug_heading', 'local_erpsynch'),
        get_string('debug_heading_desc', 'local_erpsynch')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_erpsynch/debugmode',
        get_string('debugmode', 'local_erpsynch'),
        get_string('debugmode_desc', 'local_erpsynch'),
        0
    ));
}

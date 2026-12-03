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
 * Library functions, navigation hooks, and course access gate hooks for local_erpsynch.
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use local_erpsynch\company_config;
use local_erpsynch\sync_manager;

/**
 * Extend navigation menu to include ERP Sync control panel and Student Self-Enrolment.
 * Protects course content access when Active Session Login Lock is enabled for the user's institution.
 *
 * @param global_navigation $navigation
 */
function local_erpsynch_extend_navigation(global_navigation $navigation) {
    global $PAGE, $CFG, $USER;

    $context = \context_system::instance();
    $usercompanyid = (!empty($USER->id) && isloggedin() && !isguestuser()) ? company_config::get_user_companyid((int)$USER->id) : 0;
    $config  = company_config::get_effective_config($usercompanyid);

    // 1. Course Content Gate (Restricts /course/view.php ONLY, allowing standard site navigation)
    if (!empty($config->sessionloginlock) && isloggedin() && !isguestuser() && !is_siteadmin()) {
        $current_url = $PAGE->url->out_as_local_url();

        // Lock access ONLY when attempting to view course content (/course/view.php)
        if (strpos($current_url, '/course/view.php') !== false) {
            $has_enrolment = sync_manager::has_active_session_enrolment((int)$USER->id);
            if (!$has_enrolment) {
                $msg = !empty($config->sessionlock_message) ?
                    $config->sessionlock_message :
                    'Course content access is locked. You must have registered units for the active academic session.';

                redirect(
                    new moodle_url('/local/erpsynch/self_enrol.php'),
                    $msg,
                    null,
                    \core\output\notification::NOTIFY_WARNING
                );
            }
        }
    }

    // 2. Admin Control Panel Node
    if (has_capability('local/erpsynch:manage', $context)) {
        $plugin_name = get_string_manager()->string_exists('pluginname', 'local_erpsynch') ?
            get_string('pluginname', 'local_erpsynch') : 'ERP Synchronization';

        $node = navigation_node::create(
            $plugin_name,
            new moodle_url('/local/erpsynch/index.php'),
            navigation_node::TYPE_SETTING,
            null,
            'local_erpsynch_admin',
            new pix_icon('i/settings', '')
        );
        $navigation->add_node($node);
    }

    // 3. Student Self-Enrolment Portal Node for logged in users
    if (isloggedin() && !isguestuser()) {
        $heading = get_string_manager()->string_exists('self_enrol_heading', 'local_erpsynch') ?
            get_string('self_enrol_heading', 'local_erpsynch') : 'Sync My Registered Units';

        $self_node = navigation_node::create(
            $heading,
            new moodle_url('/local/erpsynch/self_enrol.php'),
            navigation_node::TYPE_CUSTOM,
            null,
            'local_erpsynch_selfenrol',
            new pix_icon('i/courseevent', '')
        );
        $navigation->add_node($self_node);
    }
}

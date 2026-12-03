<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_erpsynch;

defined('MOODLE_INTERNAL') || die();

use core\hook\output\before_footer_html_generation;
use moodle_url;

/**
 * Hook callbacks for local_erpsynch (Moodle 5.1 compatible).
 *
 * @package    local_erpsynch
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {

    /**
     * Render an active session warning banner on Dashboard/Home when session login lock
     * is enabled for the student's institution and they have 0 active synced units.
     *
     * @param before_footer_html_generation $hook
     * @return void
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $PAGE, $USER;

        if (during_initial_install() || !isloggedin() || isguestuser() || is_siteadmin()) {
            return;
        }

        $usercompanyid = !empty($USER->id) ? company_config::get_user_companyid((int)$USER->id) : 0;
        $config = company_config::get_effective_config($usercompanyid);

        if (empty($config->sessionloginlock)) {
            return;
        }

        $currenturl = $PAGE->url->out_as_local_url();
        if (strpos($currenturl, '/my/') === false && strpos($currenturl, '/index.php') === false) {
            return;
        }

        $hasenrolment = sync_manager::has_active_session_enrolment((int)$USER->id);
        if (!$hasenrolment) {
            $selfurl = new moodle_url('/local/erpsynch/self_enrol.php');
            $html = '<div class="container my-3">'
                . '<div class="alert alert-warning shadow-sm d-flex align-items-center justify-content-between" role="alert">'
                . '<div><i class="fa fa-exclamation-triangle fa-lg me-2"></i> '
                . '<strong>Active Session Notice:</strong> You currently have 0 registered units synced for the current academic session.</div>'
                . '<a href="' . $selfurl->out(false) . '" class="btn btn-warning btn-sm text-dark fw-bold ms-3">'
                . '<i class="fa fa-refresh"></i> Sync Registered Units Now</a>'
                . '</div></div>';
            $hook->add_html($html);
        }
    }
}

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

namespace local_erpsynch;

defined('MOODLE_INTERNAL') || die();

use stdClass;

/**
 * Multitenant IOMAD per-institution configuration and scoping manager for local_erpsynch.
 *
 * Resolves the active institution, loads/saves per-institution ERP API endpoints
 * (defaulting to http://localhost:1083/api/), and maps synchronized users, session
 * categories, and courses into the corresponding IOMAD company.
 *
 * @package     local_erpsynch
 * @copyright   2026
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class company_config {

    /** Default ERP API base URL for local/fallback operation. */
    public const DEFAULT_API_URL = 'http://localhost:1083/api/';

    /**
     * Resolve the active IOMAD company ID from explicit argument, query parameter,
     * session editing company, IOMAD context, or logged-in user membership.
     *
     * @param int|null $explicitid Explicit company ID override.
     * @return int Company ID (0 if none / site-wide).
     */
    public static function resolve_active_companyid(?int $explicitid = null): int {
        global $DB, $SESSION, $USER;

        if ($explicitid !== null && $explicitid > 0) {
            return $explicitid;
        }

        // Check query parameter when running via web request.
        if (function_exists('optional_param')) {
            $paramid = optional_param('companyid', 0, PARAM_INT);
            if ($paramid > 0) {
                if (is_object($SESSION)) {
                    $SESSION->erpsynch_companyid = $paramid;
                    $SESSION->currenteditingcompany = $paramid;
                }
                return $paramid;
            }
        }

        if (!empty($SESSION->erpsynch_companyid)) {
            return (int)$SESSION->erpsynch_companyid;
        }

        if (!empty($SESSION->currenteditingcompany)) {
            return (int)$SESSION->currenteditingcompany;
        }

        if (class_exists('\local_iomad\iomad')) {
            try {
                $cid = \local_iomad\iomad::get_my_companyid(\context_system::instance(), false);
                if (!empty($cid)) {
                    return (int)$cid;
                }
            } catch (\Throwable $e) {
                // Fall through to user lookup.
            }
        }

        if (!empty($DB) && !empty($USER->id) && $DB->get_manager()->table_exists('local_iomad_company_users')) {
            $rec = $DB->get_record_sql(
                "SELECT companyid FROM {local_iomad_company_users} WHERE userid = :uid ORDER BY lastused DESC, id ASC",
                ['uid' => (int)$USER->id],
                IGNORE_MULTIPLE
            );
            if ($rec && !empty($rec->companyid)) {
                return (int)$rec->companyid;
            }
        }

        // If site admin has not picked a company yet, default to the first active IOMAD company.
        if (!empty($DB) && $DB->get_manager()->table_exists('local_iomad_companies')) {
            $first = $DB->get_record_sql(
                "SELECT id FROM {local_iomad_companies} WHERE suspended = 0 ORDER BY id ASC",
                [],
                IGNORE_MULTIPLE
            );
            if ($first && !empty($first->id)) {
                return (int)$first->id;
            }
        }

        return 0;
    }

    /**
     * Resolve the IOMAD company ID for a specific Moodle user.
     *
     * @param int $userid
     * @return int
     */
    public static function get_user_companyid(int $userid): int {
        global $DB;
        if (empty($DB) || $userid <= 0 || !$DB->get_manager()->table_exists('local_iomad_company_users')) {
            return 0;
        }
        $rec = $DB->get_record_sql(
            "SELECT companyid FROM {local_iomad_company_users} WHERE userid = :uid ORDER BY lastused DESC, id ASC",
            ['uid' => $userid],
            IGNORE_MULTIPLE
        );
        return $rec ? (int)$rec->companyid : 0;
    }

    /**
     * Return all IOMAD companies indexed by ID.
     *
     * @return array
     */
    public static function get_all_companies(): array {
        global $DB;
        if (empty($DB) || !$DB->get_manager()->table_exists('local_iomad_companies')) {
            return [];
        }
        return $DB->get_records('local_iomad_companies', null, 'name ASC');
    }

    /**
     * Get a single IOMAD company record.
     *
     * @param int $companyid
     * @return stdClass|null
     */
    public static function get_company(int $companyid): ?stdClass {
        global $DB;
        if ($companyid <= 0 || empty($DB) || !$DB->get_manager()->table_exists('local_iomad_companies')) {
            return null;
        }
        $rec = $DB->get_record('local_iomad_companies', ['id' => $companyid]);
        return $rec ?: null;
    }

    /**
     * Get the raw database config record for a specific company (if saved).
     *
     * @param int $companyid
     * @return stdClass|null
     */
    public static function get_company_record(int $companyid): ?stdClass {
        global $DB;
        if ($companyid <= 0 || empty($DB) || !$DB->get_manager()->table_exists('local_erpsynch_company_cfg')) {
            return null;
        }
        $rec = $DB->get_record('local_erpsynch_company_cfg', ['companyid' => $companyid]);
        return $rec ?: null;
    }

    /**
     * Return the effective merged configuration for an institution, falling back to
     * global plugin settings and http://localhost:1083/api/.
     *
     * @param int|null $companyid
     * @return stdClass
     */
    public static function get_effective_config(?int $companyid = null): stdClass {
        $resolvedid = self::resolve_active_companyid($companyid);
        $global = get_config('local_erpsynch');
        if (!is_object($global)) {
            $global = new stdClass();
        }

        $companycfg = self::get_company_record($resolvedid);
        $companyrec = self::get_company($resolvedid);

        $pick = static function(string $field, $default = '') use ($companycfg, $global) {
            if ($companycfg && isset($companycfg->{$field}) && $companycfg->{$field} !== '' && $companycfg->{$field} !== null) {
                return $companycfg->{$field};
            }
            if (isset($global->{$field}) && $global->{$field} !== '' && $global->{$field} !== null) {
                return $global->{$field};
            }
            return $default;
        };

        $effective = clone $global;
        $effective->companyid              = $resolvedid;
        $effective->companyname            = $companyrec ? format_string($companyrec->name, true, ['context' => \context_system::instance()]) : 'Global / Default';
        $effective->companyshortname       = $companyrec ? (string)$companyrec->shortname : '';
        $effective->has_company_override   = (bool)$companycfg;
        $effective->enabled                = $companycfg ? (int)$companycfg->enabled : 1;
        $effective->apiurl                 = rtrim(trim((string)$pick('apiurl', self::DEFAULT_API_URL)), '/') . '/';
        $effective->username               = trim((string)$pick('username', ''));
        $effective->password               = (string)$pick('password', '');
        $effective->apikey                 = trim((string)$pick('apikey', ''));
        $effective->students_endpoint      = ltrim(trim((string)$pick('students_endpoint', 'courses/getstudents')), '/');
        $effective->staff_endpoint         = ltrim(trim((string)$pick('staff_endpoint', 'courses/getstaffs')), '/');
        $effective->session_endpoint       = ltrim(trim((string)$pick('session_endpoint', 'session/current')), '/');
        $effective->courses_endpoint       = ltrim(trim((string)$pick('courses_endpoint', 'courses/getcourses')), '/');
        $effective->enrolments_endpoint    = ltrim(trim((string)$pick('enrolments_endpoint', 'enrolments/registered')), '/');
        $effective->student_units_endpoint = ltrim(trim((string)$pick('student_units_endpoint', 'courses/registeredunitcodes')), '/');
        $effective->timeout                = (int)$pick('timeout', 30);
        $effective->sslverify              = $companycfg ? (int)$companycfg->sslverify : (isset($global->sslverify) ? (int)$global->sslverify : 0);
        $effective->sessionloginlock       = $companycfg ? (int)$companycfg->sessionloginlock : (!empty($global->sessionloginlock) ? 1 : 0);
        $effective->enableresourcereuse    = $companycfg ? (int)$companycfg->enableresourcereuse : (!isset($global->enableresourcereuse) || (int)$global->enableresourcereuse === 1 ? 1 : 0);
        $effective->autosync               = $companycfg ? (int)$companycfg->autosync : (!empty($global->autosync) ? 1 : 0);

        return $effective;
    }

    /**
     * Save or update a company's ERP API configuration.
     *
     * @param int      $companyid
     * @param stdClass $data
     * @return bool
     */
    public static function save_company_config(int $companyid, stdClass $data): bool {
        global $DB;
        if ($companyid <= 0 || !$DB->get_manager()->table_exists('local_erpsynch_company_cfg')) {
            return false;
        }

        $record = new stdClass();
        $record->companyid              = $companyid;
        $record->enabled                = !empty($data->enabled) ? 1 : 0;
        $record->apiurl                 = trim((string)($data->apiurl ?? self::DEFAULT_API_URL));
        $record->username               = trim((string)($data->username ?? ''));
        $record->password               = (string)($data->password ?? '');
        $record->apikey                 = trim((string)($data->apikey ?? ''));
        $record->students_endpoint      = ltrim(trim((string)($data->students_endpoint ?? 'courses/getstudents')), '/');
        $record->staff_endpoint         = ltrim(trim((string)($data->staff_endpoint ?? 'courses/getstaffs')), '/');
        $record->session_endpoint       = ltrim(trim((string)($data->session_endpoint ?? 'session/current')), '/');
        $record->courses_endpoint       = ltrim(trim((string)($data->courses_endpoint ?? 'courses/getcourses')), '/');
        $record->enrolments_endpoint    = ltrim(trim((string)($data->enrolments_endpoint ?? 'enrolments/registered')), '/');
        $record->student_units_endpoint = ltrim(trim((string)($data->student_units_endpoint ?? 'courses/registeredunitcodes')), '/');
        $record->timeout                = max(5, (int)($data->timeout ?? 30));
        $record->sslverify              = !empty($data->sslverify) ? 1 : 0;
        $record->sessionloginlock       = !empty($data->sessionloginlock) ? 1 : 0;
        $record->enableresourcereuse    = !empty($data->enableresourcereuse) ? 1 : 0;
        $record->autosync               = !empty($data->autosync) ? 1 : 0;
        $record->timemodified           = time();

        $existing = $DB->get_record('local_erpsynch_company_cfg', ['companyid' => $companyid]);
        if ($existing) {
            $record->id = $existing->id;
            return (bool)$DB->update_record('local_erpsynch_company_cfg', $record);
        }
        return (bool)$DB->insert_record('local_erpsynch_company_cfg', $record);
    }

    /**
     * Get the root IOMAD course category ID for an institution (0 if none).
     *
     * @param int $companyid
     * @return int
     */
    public static function get_company_root_category(int $companyid): int {
        $company = self::get_company($companyid);
        if ($company && !empty($company->coursecategoryid)) {
            return (int)$company->coursecategoryid;
        }
        return 0;
    }

    /**
     * Assign a synchronized user to the specified IOMAD institution's default department.
     *
     * @param int $userid
     * @param int $companyid
     * @return void
     */
    public static function assign_user_to_company(int $userid, int $companyid): void {
        global $DB;
        if ($userid <= 0 || $companyid <= 0 || empty($DB) || !$DB->get_manager()->table_exists('local_iomad_company_users')) {
            return;
        }

        if ($DB->record_exists('local_iomad_company_users', ['userid' => $userid, 'companyid' => $companyid])) {
            return;
        }

        try {
            if (class_exists('\local_iomad\company')) {
                $company = new \local_iomad\company($companyid);
                $dept = \local_iomad\company::get_company_parentnode($companyid);
                $deptid = $dept ? (int)$dept->id : 0;
                $company->assign_user_to_company($userid, $deptid, 0, false, true);
                return;
            }
        } catch (\Throwable $e) {
            // If IOMAD already inserted the company_users row before throwing, we're done.
            if ($DB->record_exists('local_iomad_company_users', ['userid' => $userid, 'companyid' => $companyid])) {
                return;
            }
        }

        $dept = $DB->get_record('local_iomad_company_departments', ['companyid' => $companyid, 'parentid' => 0]);
        $deptid = $dept ? (int)$dept->id : 0;
        if ($DB->record_exists('local_iomad_company_users', ['userid' => $userid, 'companyid' => $companyid, 'departmentid' => $deptid])) {
            return;
        }

        $cu = new stdClass();
        $cu->userid       = $userid;
        $cu->companyid    = $companyid;
        $cu->managertype  = 0;
        $cu->departmentid = $deptid;
        $cu->suspended    = 0;
        $cu->educator     = 0;
        $cu->lastused     = time();
        try {
            $DB->insert_record('local_iomad_company_users', $cu);
        } catch (\Throwable $e) {
            // Ignore duplicate assignment race if user is already linked to this company.
        }
    }

    /**
     * Attach a synchronized Moodle course to the specified IOMAD institution.
     *
     * @param int $courseid
     * @param int $companyid
     * @return void
     */
    public static function assign_course_to_company(int $courseid, int $companyid): void {
        global $DB;
        if ($courseid <= 0 || $companyid <= 0 || empty($DB) || !$DB->get_manager()->table_exists('local_iomad_company_courses')) {
            return;
        }

        if ($DB->record_exists('local_iomad_company_courses', ['courseid' => $courseid, 'companyid' => $companyid])) {
            return;
        }

        $dept = $DB->get_record('local_iomad_company_departments', ['companyid' => $companyid, 'parentid' => 0]);
        $cc = new stdClass();
        $cc->companyid    = $companyid;
        $cc->courseid     = $courseid;
        $cc->departmentid = $dept ? (int)$dept->id : 0;
        try {
            $DB->insert_record('local_iomad_company_courses', $cc);
        } catch (\Throwable $e) {
            // Ignore duplicate assignment if already linked.
        }
    }

    /**
     * Render a compact institution banner for action sub-pages showing which institution's
     * ERP API endpoint is currently targeted.
     *
     * @param int    $companyid
     * @param string $returnpath
     * @return string HTML
     */
    public static function render_institution_bar(int $companyid, string $returnpath = '/local/erpsynch/index.php'): string {
        $cfg = self::get_effective_config($companyid);
        $companies = self::get_all_companies();
        $configurl = new \moodle_url('/local/erpsynch/company_settings.php', ['companyid' => $cfg->companyid]);
        $homeurl = new \moodle_url('/local/erpsynch/index.php', ['companyid' => $cfg->companyid]);

        $html = '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mb-4 bg-white border rounded-3 shadow-sm">';
        $html .= '<div class="d-flex flex-wrap align-items-center gap-3">';
        $html .= '<a href="' . $homeurl . '" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left"></i> Control Panel</a>';
        $html .= '<div>';
        $html .= '<span class="badge text-bg-warning me-2" style="background:#fff1eb;color:#ea580c;border:1px solid rgba(234,88,12,.3);font-weight:700;">Institution: ' . s($cfg->companyname) . '</span>';
        $html .= '<small class="text-muted">Endpoint: <code>' . s($cfg->apiurl) . '</code></small>';
        $html .= '</div></div>';

        if (!empty($companies)) {
            $html .= '<form method="get" action="' . (new \moodle_url($returnpath))->out(false) . '" class="d-flex align-items-center gap-2 m-0">';
            $html .= '<label for="erpsynch_company_switch" class="mb-0 small fw-semibold text-muted">Institution:</label>';
            $html .= '<select id="erpsynch_company_switch" name="companyid" class="form-select form-select-sm" style="width:auto;min-width:210px;" onchange="this.form.submit()">';
            foreach ($companies as $c) {
                $sel = ((int)$c->id === (int)$cfg->companyid) ? ' selected' : '';
                $html .= '<option value="' . (int)$c->id . '"' . $sel . '>' . s($c->name) . '</option>';
            }
            $html .= '</select>';
            $html .= '<a href="' . $configurl . '" class="btn btn-sm btn-outline-dark"><i class="fa fa-cog"></i> API Settings</a>';
            $html .= '</form>';
        }
        $html .= '</div>';

        return $html;
    }
}

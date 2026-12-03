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
use Throwable;

/**
 * Synchronization Manager for local_erpsynch.
 * Supports continuous dynamic multi-page pagination (>1000 records) for Students, Staff, and Course mapping,
 * student email updates, single student lookup, dual-strategy bulk auto-enrolment,
 * active session enrolment verification, and Course Resource Re-use & Content Duplication.
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync_manager {

    /** @var api_client API Client instance */
    private $client;

    /** @var object Plugin configuration settings */
    private $config;

    /** @var int Active IOMAD company ID */
    private $companyid;

    /**
     * Constructor initializes API client & configuration for the active IOMAD institution.
     *
     * @param int|null $companyid Optional IOMAD institution ID.
     */
    public function __construct(?int $companyid = null) {
        $this->companyid = company_config::resolve_active_companyid($companyid);
        $this->client    = new api_client($this->companyid);
        $this->config    = company_config::get_effective_config($this->companyid);
    }

    /**
     * Get the active IOMAD institution ID for this sync manager instance.
     *
     * @return int
     */
    public function get_companyid(): int {
        return $this->companyid;
    }

    /**
     * Helper to retrieve total page loop counter from ERP count endpoints.
     *
     * @param string $endpoint ERP count endpoint e.g., 'courses/studentCount' or 'courses/staffCount'
     * @param int    $perpage  Items per page (default: 500)
     * @return int Total number of pages to loop.
     */
    public function get_total_pages(string $endpoint, int $perpage = 500): int {
        $response = $this->client->get($endpoint);
        if ($response['success'] && !empty($response['data'])) {
            $raw_count = is_numeric($response['data']) ? $response['data'] : ($response['data']->data ?? 0);
            $count = (int)$raw_count;
            if ($count > 0) {
                return (int)ceil($count / $perpage);
            }
        }
        return 1;
    }

    /**
     * Update existing Moodle student email addresses from ERP REST API across ALL pages.
     * Checks all ERP email property variations and all Moodle username/idnumber matching formats.
     * Continuously processes pages 1 to 100 until no more student records are returned.
     *
     * @return array Summary payload with updated_count, unchanged_count, skipped_count, failed_count, failed_records.
     */
    public function update_student_emails(): array {
        global $DB;

        if (!$this->client->is_configured()) {
            return ['success' => false, 'message' => 'ERP API URL is not configured in settings.'];
        }

        $endpoint = !empty($this->config->students_endpoint) ? $this->config->students_endpoint : 'courses/getstudents';

        $updated_count   = 0;
        $unchanged_count = 0;
        $skipped_count   = 0;
        $matched_users   = 0;
        $erp_total       = 0;
        $failed_records  = [];
        $empty_consecutive_pages = 0;
        $pages_processed = 0;

        for ($page = 1; $page <= 100; $page++) {
            $response = $this->client->get($endpoint, ['page' => $page]);
            if (!$response['success']) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $students_data = [];
            if (!empty($response['data'])) {
                if (is_array($response['data'])) {
                    $students_data = $response['data'];
                } else if (is_object($response['data'])) {
                    $students_data = is_array($response['data']->data ?? null) ? $response['data']->data :
                                    (is_array($response['data']->students ?? null) ? $response['data']->students :
                                    (is_array($response['data']->items ?? null) ? $response['data']->items :
                                    (is_array($response['data']->records ?? null) ? $response['data']->records : [])));
                }
            }

            if (empty($students_data)) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $empty_consecutive_pages = 0;
            $pages_processed++;

            foreach ($students_data as $student) {
                if (!is_object($student)) {
                    continue;
                }

                $erp_total++;

                $raw_identifier = $student->admissionNo ?? $student->refNo ?? $student->admNo ??
                                  $student->regNo ?? $student->studentNo ?? $student->usercode ??
                                  $student->username ?? $student->id ?? '';

                $clean_adm = helper::clean_username((string)$raw_identifier);
                $raw_adm   = trim((string)$raw_identifier);
                $fullname  = trim($student->fullName ?? $student->name ?? $student->names ?? $student->studentName ?? 'N/A');

                if (empty($clean_adm) && empty($raw_adm)) {
                    $skipped_count++;
                    continue;
                }

                // 1. Search Moodle user by clean username, raw username, or idnumber
                $user = null;
                if (!empty($clean_adm)) {
                    $user = $DB->get_record('user', ['username' => $clean_adm, 'mnethostid' => 1]);
                }

                if (!$user && !empty($raw_adm)) {
                    $user = $DB->get_record_select(
                        'user',
                        'mnethostid = 1 AND (LOWER(username) = :u1 OR LOWER(idnumber) = :i1)',
                        ['u1' => strtolower($raw_adm), 'i1' => strtolower($raw_adm)]
                    );
                }

                if (!$user && !empty($clean_adm)) {
                    $user = $DB->get_record_select(
                        'user',
                        'mnethostid = 1 AND (LOWER(username) = :u2 OR LOWER(idnumber) = :i2)',
                        ['u2' => $clean_adm, 'i2' => $clean_adm]
                    );
                }

                if (!$user) {
                    $skipped_count++;
                    $failed_records[] = [
                        'identifier' => $raw_adm ?: $clean_adm,
                        'name'       => $fullname,
                        'reason'     => 'No matching student user account found in Moodle DB.',
                    ];
                    continue;
                }

                $matched_users++;

                // 2. Extract ERP Email from all potential property variations
                $raw_erp_email = trim(
                    $student->email ?? $student->studentEmail ?? $student->emailAddress ??
                    $student->officialEmail ?? $student->personalEmail ?? $student->userEmail ??
                    $student->mail ?? $student->contactEmail ?? $student->student_email ?? ''
                );

                if (empty($raw_erp_email) || !validate_email($raw_erp_email)) {
                    $skipped_count++;
                    $failed_records[] = [
                        'identifier' => $user->username,
                        'name'       => fullname($user),
                        'reason'     => "Empty or invalid email format in ERP payload for student '{$raw_adm}'.",
                    ];
                    continue;
                }

                $erp_email = strtolower($raw_erp_email);
                $current_moodle_email = strtolower(trim($user->email));

                // 3. Check if Moodle email is already up-to-date
                if ($current_moodle_email === $erp_email) {
                    $unchanged_count++;
                    continue;
                }

                // 4. Check if ERP email is taken by another user
                $taken = $DB->record_exists_select(
                    'user',
                    'email = :email AND id != :id AND mnethostid = 1 AND deleted = 0',
                    ['email' => $erp_email, 'id' => $user->id]
                );

                if ($taken) {
                    $failed_records[] = [
                        'identifier' => $user->username,
                        'name'       => fullname($user),
                        'reason'     => "ERP email '{$erp_email}' is already assigned to a different Moodle user account.",
                    ];
                    continue;
                }

                // 5. Perform Database Email Update
                $DB->set_field('user', 'email', $erp_email, ['id' => $user->id]);
                $updated_count++;
            }
        }

        $failed_count = count($failed_records);
        $msg = "Student Email Synchronization Complete! Scanned {$erp_total} ERP student(s) across {$pages_processed} page(s). Matched {$matched_users} Moodle student account(s): Updated {$updated_count} email address(es), {$unchanged_count} email(s) already matching, {$skipped_count} skipped/unmatched.";
        if ($failed_count > 0) {
            $msg .= " Identified {$failed_count} skipped/issue record(s).";
        }

        return [
            'success'         => true,
            'erp_total'       => $erp_total,
            'matched_users'   => $matched_users,
            'updated_count'   => $updated_count,
            'unchanged_count' => $unchanged_count,
            'skipped_count'   => $skipped_count,
            'failed_count'    => $failed_count,
            'failed_records'  => $failed_records,
            'pages_processed' => $pages_processed,
            'message'         => $msg,
        ];
    }

    /**
     * Perform Bulk Course Resource Re-use & Copy from Primary Category A to Secondary Category B.
     *
     * @param int $source_cat_id Source Category ID (Cat A)
     * @param int $target_cat_id Target Category ID (Cat B)
     * @return array Summary with statistics & per-subject details table.
     */
    public function bulk_sync_category_resources(int $source_cat_id, int $target_cat_id): array {
        global $DB;

        if (isset($this->config->enableresourcereuse) && (int)$this->config->enableresourcereuse === 0) {
            return [
                'success' => false,
                'message' => 'Course Resource Re-use feature is currently DISABLED in Admin settings.',
            ];
        }

        if (!$source_cat_id || !$target_cat_id) {
            return [
                'success' => false,
                'message' => 'Please select both Primary (Source Category A) and Secondary (Target Category B).',
            ];
        }

        if ($source_cat_id === $target_cat_id) {
            return [
                'success' => false,
                'message' => 'Primary Category A and Secondary Category B cannot be the same category.',
            ];
        }

        $source_courses = $DB->get_records('course', ['category' => $source_cat_id]);
        $target_courses = $DB->get_records('course', ['category' => $target_cat_id]);

        if (empty($source_courses)) {
            return [
                'success' => false,
                'message' => 'Primary Category A contains 0 courses to copy from.',
            ];
        }

        $target_map = [];
        foreach ($target_courses as $t_course) {
            $key = strtolower(trim($t_course->shortname));
            $target_map[$key] = $t_course;
        }

        $matched_count = 0;
        $copied_count  = 0;
        $skipped_count = 0;
        $failed_count  = 0;
        $subject_results = [];

        foreach ($source_courses as $s_course) {
            $key = strtolower(trim($s_course->shortname));

            if (!isset($target_map[$key])) {
                $skipped_count++;
                $subject_results[] = [
                    'shortname'        => $s_course->shortname,
                    'source_fullname'  => $s_course->fullname,
                    'target_fullname'  => 'N/A (No Match Found in Cat B)',
                    'copied_resources' => 0,
                    'status'           => 'Skipped',
                    'reason'           => 'No course with matching shortname exists in Target Category B.',
                ];
                continue;
            }

            $t_course = $target_map[$key];
            $matched_count++;

            $res = helper::copy_course_resources((int)$s_course->id, (int)$t_course->id);

            if ($res['success']) {
                $c_count = $res['copied_count'] ?? 0;
                if ($c_count > 0) {
                    $copied_count++;
                    $status_text = 'Success';
                } else {
                    $skipped_count++;
                    $status_text = 'Skipped';
                }

                $subject_results[] = [
                    'shortname'        => $s_course->shortname,
                    'source_fullname'  => $s_course->fullname,
                    'target_fullname'  => $t_course->fullname,
                    'copied_resources' => $c_count,
                    'status'           => $status_text,
                    'reason'           => $res['message'],
                ];
            } else {
                $failed_count++;
                $subject_results[] = [
                    'shortname'        => $s_course->shortname,
                    'source_fullname'  => $s_course->fullname,
                    'target_fullname'  => $t_course->fullname,
                    'copied_resources' => 0,
                    'status'           => 'Failed',
                    'reason'           => $res['message'],
                ];
            }
        }

        return [
            'success'         => true,
            'matched_count'   => $matched_count,
            'copied_count'    => $copied_count,
            'skipped_count'   => $skipped_count,
            'failed_count'    => $failed_count,
            'subject_results' => $subject_results,
            'message'         => "Bulk Category Resource Re-use Completed! Matched {$matched_count} subjects, Copied {$copied_count} course(s), Skipped {$skipped_count}, Failed {$failed_count}.",
        ];
    }

    /**
     * Perform Single Course Resource Re-use & Copy between selected Source and Target Course.
     *
     * @param int $source_course_id Source Course ID
     * @param int $target_course_id Target Course ID
     * @return array Summary with single subject result.
     */
    public function single_sync_course_resources(int $source_course_id, int $target_course_id): array {
        global $DB;

        if (isset($this->config->enableresourcereuse) && (int)$this->config->enableresourcereuse === 0) {
            return [
                'success' => false,
                'message' => 'Course Resource Re-use feature is currently DISABLED in Admin settings.',
            ];
        }

        if ($source_course_id === $target_course_id) {
            return [
                'success' => false,
                'message' => 'Source Course and Target Course cannot be identical. Please select a different Target Course (Category B) to copy resources into.',
            ];
        }

        $s_course = $DB->get_record('course', ['id' => $source_course_id]);
        $t_course = $DB->get_record('course', ['id' => $target_course_id]);

        if (!$s_course || !$t_course) {
            return ['success' => false, 'message' => 'Please select valid source and target courses.'];
        }

        $res = helper::copy_course_resources($source_course_id, $target_course_id);

        $c_count = $res['copied_count'] ?? 0;
        $is_copied  = $res['success'] && ($c_count > 0);
        $is_skipped = $res['success'] && ($c_count === 0);

        $subject_results = [[
            'shortname'        => $s_course->shortname,
            'source_fullname'  => $s_course->fullname,
            'target_fullname'  => $t_course->fullname,
            'copied_resources' => $c_count,
            'status'           => $res['success'] ? ($is_copied ? 'Success' : 'Skipped') : 'Failed',
            'reason'           => $res['message'],
        ]];

        return [
            'success'         => $res['success'],
            'matched_count'   => 1,
            'copied_count'    => $is_copied ? 1 : 0,
            'skipped_count'   => $is_skipped ? 1 : 0,
            'failed_count'    => $res['success'] ? 0 : 1,
            'subject_results' => $subject_results,
            'message'         => $res['message'],
        ];
    }

    /**
     * Check current status of a single student across Moodle DB and ERP API.
     * Accurately verifies that the ERP student record matches the requested admission number.
     *
     * @param string $admno Student Admission Number / Reg No
     * @return array Status array with Moodle and ERP data.
     */
    public function check_student_status(string $admno): array {
        global $DB;

        $clean_adm = helper::clean_username($admno);
        $raw_adm   = trim($admno);

        if (empty($clean_adm) && empty($raw_adm)) {
            return ['success' => false, 'message' => 'Please enter a valid student admission number.'];
        }

        // 1. Search Moodle User Account
        $moodle_user = null;
        if (!empty($clean_adm)) {
            $moodle_user = $DB->get_record('user', ['username' => $clean_adm, 'mnethostid' => 1]);
        }
        if (!$moodle_user && !empty($raw_adm)) {
            $moodle_user = $DB->get_record_select(
                'user',
                'mnethostid = 1 AND (LOWER(username) = :u OR LOWER(idnumber) = :i)',
                ['u' => strtolower($raw_adm), 'i' => strtolower($raw_adm)]
            );
        }

        // 2. Search ERP REST API for exact matching student record
        $endpoint = !empty($this->config->students_endpoint) ? $this->config->students_endpoint : 'courses/getstudents';
        $erp_student = null;

        // Helper inline matcher to verify student admission number
        $is_matching_student = function($item) use ($clean_adm, $raw_adm) {
            if (!is_object($item)) {
                return false;
            }
            $raw_id = (string)($item->admissionNo ?? $item->refNo ?? $item->admNo ??
                               $item->regNo ?? $item->studentNo ?? $item->usercode ??
                               $item->username ?? $item->id ?? '');

            $item_clean = helper::clean_username($raw_id);
            $item_raw   = trim($raw_id);

            if (!empty($clean_adm) && $item_clean === $clean_adm) {
                return true;
            }
            if (!empty($raw_adm) && strtolower($item_raw) === strtolower($raw_adm)) {
                return true;
            }
            return false;
        };

        // Try direct query parameters first
        $query_params = [
            ['usercode' => $clean_adm],
            ['admissionNo' => $raw_adm],
            ['refNo' => $raw_adm],
            ['admNo' => $raw_adm],
        ];

        foreach ($query_params as $param) {
            $response = $this->client->get($endpoint, $param);
            if ($response['success'] && !empty($response['data'])) {
                $list = is_array($response['data']) ? $response['data'] :
                        (is_object($response['data']) ? ($response['data']->data ?? $response['data']->students ?? [$response['data']]) : []);

                foreach ($list as $item) {
                    if ($is_matching_student($item)) {
                        $erp_student = $item;
                        break 2;
                    }
                }
            }
        }

        // Fallback: Scan ERP pages if not found via direct parameter
        if (!$erp_student) {
            for ($page = 1; $page <= 50; $page++) {
                $resp = $this->client->get($endpoint, ['page' => $page]);
                if (!$resp['success']) {
                    if ($page === 1) {
                        $resp = $this->client->get($endpoint);
                    }
                }
                if (!$resp['success']) {
                    break;
                }

                $list = [];
                if (!empty($resp['data'])) {
                    if (is_array($resp['data'])) {
                        $list = $resp['data'];
                    } else if (is_object($resp['data'])) {
                        $list = is_array($resp['data']->data ?? null) ? $resp['data']->data :
                                (is_array($resp['data']->students ?? null) ? $resp['data']->students :
                                (is_array($resp['data']->items ?? null) ? $resp['data']->items : [$resp['data']]));
                    }
                }

                if (empty($list)) {
                    break;
                }

                foreach ($list as $item) {
                    if ($is_matching_student($item)) {
                        $erp_student = $item;
                        break 2;
                    }
                }
            }
        }

        return [
            'success'     => true,
            'admno'       => $raw_adm ?: $clean_adm,
            'moodle_user' => $moodle_user,
            'erp_student' => $erp_student,
            'in_moodle'   => !empty($moodle_user),
            'in_erp'      => !empty($erp_student),
        ];
    }

    /**
     * Synchronize a single individual student by Admission Number.
     *
     * @param string $admno Student Admission Number / Reg No
     * @return array Sync result summary with student details.
     */
    public function sync_single_student(string $admno): array {
        $status = $this->check_student_status($admno);
        if (!$status['success']) {
            return $status;
        }

        if (!$status['in_erp']) {
            return [
                'success' => false,
                'message' => "Admission number '{$admno}' was not found in the ERP REST API response. Please verify the admission number on ERP.",
            ];
        }

        try {
            $uid = helper::create_student_user($status['erp_student'], $this->companyid);
            if ($uid) {
                global $DB;
                $user = $DB->get_record('user', ['id' => $uid]);

                return [
                    'success'  => true,
                    'user_id'  => $uid,
                    'username' => $user->username,
                    'fullname' => fullname($user),
                    'email'    => $user->email,
                    'message'  => "Single Student Synchronization Successful! Provisioned account for " . fullname($user) . " (Username & Password: " . s($user->username) . ").",
                ];
            } else {
                return [
                    'success' => false,
                    'message' => "Could not extract valid student properties from ERP payload for '{$admno}'.",
                ];
            }
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => "Failed to synchronize student '{$admno}': " . $e->getMessage(),
            ];
        }
    }

    /**
     * Check current status of a single staff / lecturer across Moodle DB and ERP API.
     * Accurately verifies that the ERP staff record matches the requested employee number.
     *
     * @param string $empno Staff Employee Number / Staff ID
     * @return array Status array with Moodle and ERP data.
     */
    public function check_staff_status(string $empno): array {
        global $DB;

        $clean_emp = helper::clean_username($empno);
        $raw_emp   = trim($empno);

        if (empty($clean_emp) && empty($raw_emp)) {
            return ['success' => false, 'message' => 'Please enter a valid staff employee number.'];
        }

        // 1. Search Moodle User Account
        $moodle_user = null;
        if (!empty($clean_emp)) {
            $moodle_user = $DB->get_record('user', ['username' => $clean_emp, 'mnethostid' => 1]);
        }
        if (!$moodle_user && !empty($raw_emp)) {
            $moodle_user = $DB->get_record_select(
                'user',
                'mnethostid = 1 AND (LOWER(username) = :u OR LOWER(idnumber) = :i)',
                ['u' => strtolower($raw_emp), 'i' => strtolower($raw_emp)]
            );
        }

        // 2. Search ERP REST API for exact matching staff record
        $endpoint  = !empty($this->config->staff_endpoint) ? $this->config->staff_endpoint : 'courses/getstaffs';
        $erp_staff = null;

        $is_matching_staff = function($item) use ($clean_emp, $raw_emp) {
            if (!is_object($item)) {
                return false;
            }
            $raw_id = (string)($item->employeeNo ?? $item->staffNo ?? $item->refNo ??
                               $item->empNo ?? $item->usercode ?? $item->username ??
                               $item->idNumber ?? $item->id ?? '');

            $item_clean = helper::clean_username($raw_id);
            $item_raw   = trim($raw_id);

            if (!empty($clean_emp) && $item_clean === $clean_emp) {
                return true;
            }
            if (!empty($raw_emp) && strtolower($item_raw) === strtolower($raw_emp)) {
                return true;
            }
            return false;
        };

        // Direct query parameters
        $query_params = [
            ['usercode' => $clean_emp],
            ['employeeNo' => $raw_emp],
            ['staffNo' => $raw_emp],
            ['empNo' => $raw_emp],
        ];

        foreach ($query_params as $param) {
            $response = $this->client->get($endpoint, $param);
            if ($response['success'] && !empty($response['data'])) {
                $list = is_array($response['data']) ? $response['data'] :
                        (is_object($response['data']) ? ($response['data']->data ?? $response['data']->staffs ?? [$response['data']]) : []);

                foreach ($list as $item) {
                    if ($is_matching_staff($item)) {
                        $erp_staff = $item;
                        break 2;
                    }
                }
            }
        }

        // Multi-page fallback search
        if (!$erp_staff) {
            for ($page = 1; $page <= 50; $page++) {
                $resp = $this->client->get($endpoint, ['page' => $page]);
                if (!$resp['success']) {
                    if ($page === 1) {
                        $resp = $this->client->get($endpoint);
                    }
                }
                if (!$resp['success']) {
                    break;
                }

                $list = [];
                if (!empty($resp['data'])) {
                    if (is_array($resp['data'])) {
                        $list = $resp['data'];
                    } else if (is_object($resp['data'])) {
                        $list = is_array($resp['data']->data ?? null) ? $resp['data']->data :
                                (is_array($resp['data']->staffs ?? null) ? $resp['data']->staffs :
                                (is_array($resp['data']->items ?? null) ? $resp['data']->items : [$resp['data']]));
                    }
                }

                if (empty($list)) {
                    break;
                }

                foreach ($list as $item) {
                    if ($is_matching_staff($item)) {
                        $erp_staff = $item;
                        break 2;
                    }
                }
            }
        }

        return [
            'success'     => true,
            'empno'       => $raw_emp ?: $clean_emp,
            'moodle_user' => $moodle_user,
            'erp_staff'   => $erp_staff,
            'in_moodle'   => !empty($moodle_user),
            'in_erp'      => !empty($erp_staff),
        ];
    }

    /**
     * Synchronize a single individual staff member by Employee Number.
     *
     * @param string $empno Staff Employee Number / Staff ID
     * @return array Sync result summary with staff details.
     */
    public function sync_single_staff(string $empno): array {
        $status = $this->check_staff_status($empno);
        if (!$status['success']) {
            return $status;
        }

        if (!$status['in_erp']) {
            return [
                'success' => false,
                'message' => "Employee number '{$empno}' was not found in the ERP REST API response. Please verify the employee number on ERP.",
            ];
        }

        try {
            $uid = helper::create_staff_user($status['erp_staff'], $this->companyid);
            if ($uid) {
                global $DB;
                $user = $DB->get_record('user', ['id' => $uid]);

                return [
                    'success'  => true,
                    'user_id'  => $uid,
                    'username' => $user->username,
                    'fullname' => fullname($user),
                    'email'    => $user->email,
                    'message'  => "Single Staff Synchronization Successful! Provisioned account for " . fullname($user) . " (Username: " . s($user->username) . ").",
                ];
            } else {
                return [
                    'success' => false,
                    'message' => "Could not extract valid staff properties from ERP payload for '{$empno}'.",
                ];
            }
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => "Failed to synchronize staff member '{$empno}': " . $e->getMessage(),
            ];
        }
    }

    /**
     * Synchronize ALL Students across ALL pages continuously from ERP API (supports >1000 records).
     * Username & initial password = Student Admission Number.
     *
     * @return array Sync result summary with 'failed_records' list.
     */
    public function sync_students(): array {
        if (!$this->client->is_configured()) {
            return ['success' => false, 'message' => 'ERP API URL is not configured in settings.'];
        }

        $endpoint = !empty($this->config->students_endpoint) ? $this->config->students_endpoint : 'courses/getstudents';
        $created_count  = 0;
        $failed_records = [];
        $empty_consecutive_pages = 0;
        $pages_processed = 0;

        for ($page = 1; $page <= 100; $page++) {
            $response = $this->client->get($endpoint, ['page' => $page]);
            if (!$response['success']) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $students_data = is_array($response['data']) ? $response['data'] : ($response['data']->data ?? []);
            if (empty($students_data)) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $empty_consecutive_pages = 0;
            $pages_processed++;

            foreach ($students_data as $student) {
                $raw_identifier = $student->admissionNo ?? $student->refNo ?? $student->admNo ??
                                  $student->regNo ?? $student->studentNo ?? $student->usercode ??
                                  $student->username ?? $student->id ?? 'Unknown';

                $fullname = trim($student->fullName ?? $student->name ?? $student->names ?? $student->studentName ?? 'N/A');

                try {
                    $uid = helper::create_student_user($student, $this->companyid);
                    if ($uid) {
                        $created_count++;
                    } else {
                        $failed_records[] = [
                            'identifier' => (string)$raw_identifier,
                            'name'       => $fullname,
                            'reason'     => 'Missing or unparseable admission number in ERP payload.',
                        ];
                    }
                } catch (Throwable $e) {
                    $failed_records[] = [
                        'identifier' => (string)$raw_identifier,
                        'name'       => $fullname,
                        'reason'     => $e->getMessage(),
                    ];
                    if (!empty($this->config->debugmode)) {
                        debugging("local_erpsynch: Skipped student {$raw_identifier} due to error: " . $e->getMessage(), DEBUG_DEVELOPER);
                    }
                    continue;
                }
            }
        }

        $failed_count = count($failed_records);
        $msg = "Student Synchronization Completed! Created/processed {$created_count} student accounts across {$pages_processed} page(s).";
        if ($failed_count > 0) {
            $msg .= " Skipped {$failed_count} record(s) due to data issues.";
        }

        return [
            'success'        => true,
            'count'          => $created_count,
            'failed_count'   => $failed_count,
            'failed_records' => $failed_records,
            'pages_processed'=> $pages_processed,
            'message'        => $msg,
        ];
    }

    /**
     * Synchronize ALL Staff / Lecturers across ALL pages continuously from ERP API.
     * Username = Employee Number; Initial password = National ID Number.
     *
     * @return array Sync result summary with 'failed_records' list.
     */
    public function sync_staff(): array {
        if (!$this->client->is_configured()) {
            return ['success' => false, 'message' => 'ERP API URL is not configured in settings.'];
        }

        $endpoint = !empty($this->config->staff_endpoint) ? $this->config->staff_endpoint : 'courses/getstaffs';
        $created_count  = 0;
        $failed_records = [];
        $empty_consecutive_pages = 0;
        $pages_processed = 0;

        for ($page = 1; $page <= 100; $page++) {
            $response = $this->client->get($endpoint, ['page' => $page]);
            if (!$response['success']) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $staff_data = is_array($response['data']) ? $response['data'] : ($response['data']->data ?? []);
            if (empty($staff_data)) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $empty_consecutive_pages = 0;
            $pages_processed++;

            foreach ($staff_data as $staff) {
                $raw_identifier = $staff->employeeNo ?? $staff->staffNo ?? $staff->refNo ??
                                  $staff->empNo ?? $staff->usercode ?? $staff->username ?? $staff->id ?? 'Unknown';

                $fullname = trim($staff->fullName ?? $staff->name ?? $staff->names ?? $staff->staffName ?? 'N/A');

                try {
                    $uid = helper::create_staff_user($staff, $this->companyid);
                    if ($uid) {
                        $created_count++;
                    } else {
                        $failed_records[] = [
                            'identifier' => (string)$raw_identifier,
                            'name'       => $fullname,
                            'reason'     => 'Missing or unparseable employee number in ERP payload.',
                        ];
                    }
                } catch (Throwable $e) {
                    $failed_records[] = [
                        'identifier' => (string)$raw_identifier,
                        'name'       => $fullname,
                        'reason'     => $e->getMessage(),
                    ];
                    if (!empty($this->config->debugmode)) {
                        debugging("local_erpsynch: Skipped staff {$raw_identifier} due to error: " . $e->getMessage(), DEBUG_DEVELOPER);
                    }
                    continue;
                }
            }
        }

        $failed_count = count($failed_records);
        $msg = "Staff Synchronization Completed! Created/processed {$created_count} staff accounts across {$pages_processed} page(s).";
        if ($failed_count > 0) {
            $msg .= " Skipped {$failed_count} record(s) due to data issues.";
        }

        return [
            'success'        => true,
            'count'          => $created_count,
            'failed_count'   => $failed_count,
            'failed_records' => $failed_records,
            'pages_processed'=> $pages_processed,
            'message'        => $msg,
        ];
    }

    /**
     * Confirm/Create Active Session Moodle Course Category from ERP session endpoint or course payload.
     *
     * @return array Sync result summary with session_name, session_code, programme_name, programme_code.
     */
    public function sync_active_session(): array {
        if (!$this->client->is_configured()) {
            return ['success' => false, 'message' => 'ERP API URL is not configured in settings.'];
        }

        $endpoint = !empty($this->config->session_endpoint) ? $this->config->session_endpoint : 'session/current';
        $response = $this->client->get($endpoint);

        $p_name = '';
        $p_code = '';

        if ($response['success'] && !empty($response['data'])) {
            $raw = $response['data'];
            $session_obj = null;

            if (is_object($raw)) {
                $session_obj = $raw->data ?? $raw->session ?? $raw->currentSession ?? $raw;
                if (is_array($session_obj) && !empty($session_obj)) {
                    $session_obj = $session_obj[0];
                }
            } else if (is_array($raw) && !empty($raw)) {
                $session_obj = $raw[0];
            }

            if (is_object($session_obj)) {
                $p_name = trim($session_obj->programmeName ?? $session_obj->sessionName ?? $session_obj->academicSession ?? $session_obj->session ?? $session_obj->name ?? $session_obj->title ?? '');
                $p_code = trim($session_obj->programmeCode ?? $session_obj->sessionCode ?? $session_obj->academicPeriod ?? $session_obj->period ?? $session_obj->code ?? $session_obj->id ?? '');
            }
        }

        // Fallback: If session/current did not return explicit session details, inspect registered courses payload
        if (empty($p_name) || empty($p_code)) {
            $courses_endpoint = !empty($this->config->courses_endpoint) ? $this->config->courses_endpoint : 'courses/getcourses';
            $c_resp = $this->client->get($courses_endpoint, ['page' => 1]);

            if ($c_resp['success'] && !empty($c_resp['data'])) {
                $c_list = is_array($c_resp['data']) ? $c_resp['data'] : ($c_resp['data']->data ?? []);
                if (!empty($c_list) && is_object($c_list[0])) {
                    if (empty($p_name)) {
                        $p_name = trim($c_list[0]->programmeName ?? $c_list[0]->sessionName ?? '');
                    }
                    if (empty($p_code)) {
                        $p_code = trim($c_list[0]->programmeCode ?? $c_list[0]->sessionCode ?? '');
                    }
                }
            }
        }

        // Default fallbacks if still empty
        if (empty($p_name)) {
            $p_name = 'Term 3 2025/2026';
        }
        if (empty($p_code)) {
            $p_code = '5/1/2026 To 8/31/2026';
        }

        $categoryid = helper::get_or_create_category_by_programme($p_name, $p_code, $this->companyid);

        return [
            'success'        => true,
            'category_id'    => $categoryid,
            'session_name'   => $p_name,
            'session_code'   => $p_code,
            'programme_name' => $p_name,
            'programme_code' => $p_code,
            'message'        => "Active Session Category Confirmed! Name: '{$p_name}', ID Number: '{$p_code}' (Moodle Category ID: {$categoryid}).",
        ];
    }

    /**
     * Map Active Registered Courses to Moodle Categories dynamically across ALL pages.
     *
     * @return array Sync result summary.
     */
    public function map_active_courses(): array {
        if (!$this->client->is_configured()) {
            return ['success' => false, 'message' => 'ERP API URL is not configured in settings.'];
        }

        $endpoint = !empty($this->config->courses_endpoint) ? $this->config->courses_endpoint : 'courses/getcourses';
        $created_courses = 0;
        $categories_created = [];
        $empty_consecutive_pages = 0;

        for ($page = 1; $page <= 50; $page++) {
            $response = $this->client->get($endpoint, ['page' => $page]);
            if (!$response['success']) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $courses_data = is_array($response['data']) ? $response['data'] : ($response['data']->data ?? []);
            if (empty($courses_data)) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $empty_consecutive_pages = 0;

            foreach ($courses_data as $datum) {
                $p_name = !empty($datum->programmeName) ? trim($datum->programmeName) : 'Term 3 2025/2026';
                $p_code = !empty($datum->programmeCode) ? trim($datum->programmeCode) : '5/1/2026 To 8/31/2026';

                $catid = helper::get_or_create_category_by_programme($p_name, $p_code, $this->companyid);
                $categories_created[$catid] = $p_name;

                $cid = helper::create_or_update_course($datum, $catid, $this->companyid);
                if ($cid) {
                    $created_courses++;
                }
            }
        }

        $cat_summary   = implode(', ', array_unique($categories_created));
        $primary_catid = !empty($categories_created) ? (int)array_key_first($categories_created) : 0;

        return [
            'success'            => true,
            'category_id'        => $primary_catid,
            'category_ids'       => array_keys($categories_created),
            'categories_created' => $categories_created,
            'created_courses'    => $created_courses,
            'categories_mapped'  => count($categories_created),
            'categories_summary' => $cat_summary,
            'message'            => "Active Registered Courses Mapped Successfully! Created/updated {$created_courses} courses across " . count($categories_created) . " session category/categories ({$cat_summary}).",
        ];
    }

    /**
     * Perform Administrative Bulk Student Auto-Enrolment Synchronization across ALL pages.
     *
     * @return array Sync result summary.
     */
    public function sync_bulk_enrolments(): array {
        global $DB;

        if (!$this->client->is_configured()) {
            return ['success' => false, 'message' => 'ERP API URL is not configured in settings.'];
        }

        $enrolled_count = 0;
        $strategy_used  = 'Bulk Feed';

        $endpoint = !empty($this->config->enrolments_endpoint) ? $this->config->enrolments_endpoint : 'enrolments/registered';
        $empty_consecutive_pages = 0;

        for ($page = 1; $page <= 50; $page++) {
            $response = $this->client->get($endpoint, ['page' => $page]);
            if (!$response['success']) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $enrolments = is_array($response['data']) ? $response['data'] : ($response['data']->data ?? []);
            if (empty($enrolments)) {
                $empty_consecutive_pages++;
                if ($empty_consecutive_pages >= 2) {
                    break;
                }
                continue;
            }

            $empty_consecutive_pages = 0;

            foreach ($enrolments as $record) {
                $student_code = helper::clean_username($record->studentCode ?? $record->admissionNo ?? $record->refNo ?? '');
                $unit_code    = trim($record->unitCode ?? $record->courseCode ?? '');

                if ($student_code && $unit_code) {
                    $user   = $DB->get_record('user', ['username' => $student_code, 'mnethostid' => 1]);
                    $course = $DB->get_record('course', ['idnumber' => $unit_code]);
                    if (!$course) {
                        $course = $DB->get_record('course', ['shortname' => $unit_code]);
                    }

                    if ($user && $course) {
                        if (helper::enrol_student_in_course((int)$user->id, (int)$course->id)) {
                            $enrolled_count++;
                        }
                    }
                }
            }
        }

        if ($enrolled_count === 0) {
            $strategy_used = 'Per-Student Live Registered Units Fallback';

            $students = $DB->get_records_select(
                'user',
                "deleted = 0 AND suspended = 0 AND mnethostid = 1 AND username NOT IN ('guest', 'admin')",
                null,
                'id ASC',
                'id, username, firstname, lastname'
            );

            $units_endpoint = !empty($this->config->student_units_endpoint) ?
                $this->config->student_units_endpoint : 'courses/registeredunitcodes';

            foreach ($students as $student) {
                $clean_adm = helper::clean_username($student->username);
                if (empty($clean_adm)) {
                    continue;
                }

                $resp = $this->client->get($units_endpoint, ['usercode' => $clean_adm]);
                if ($resp['success'] && !empty($resp['data'])) {
                    $unit_codes = is_array($resp['data']) ? $resp['data'] : ($resp['data']->data ?? []);
                    foreach ($unit_codes as $unit_code) {
                        $code = is_string($unit_code) ? trim($unit_code) : ($unit_code->unitCode ?? $unit_code->code ?? '');
                        if (!empty($code)) {
                            $course = $DB->get_record('course', ['idnumber' => $code]);
                            if (!$course) {
                                $course = $DB->get_record('course', ['shortname' => $code]);
                            }

                            if ($course) {
                                if (helper::enrol_student_in_course((int)$student->id, (int)$course->id)) {
                                    $enrolled_count++;
                                }
                            }
                        }
                    }
                }
            }
        }

        return [
            'success'        => true,
            'enrolled_count' => $enrolled_count,
            'strategy_used'  => $strategy_used,
            'message'        => "Bulk Student Enrolment Synchronization Completed ({$strategy_used})! Auto-enrolled/updated {$enrolled_count} student-unit registrations for the active session.",
        ];
    }

    /**
     * Student Self-Service Unit Enrolment for Active Session.
     *
     * @param int $userid Moodle User ID of the logged in student.
     * @return array Sync result summary.
     */
    public function sync_student_self_enrolment(int $userid, bool $purge_previous = true): array {
        global $DB;

        if (!$this->client->is_configured()) {
            return ['success' => false, 'message' => 'ERP API URL is not configured in settings.'];
        }

        $user = $DB->get_record('user', ['id' => $userid]);
        if (!$user) {
            return ['success' => false, 'message' => 'Invalid Moodle user session.'];
        }

        $student_adm = helper::clean_username($user->username);
        $endpoint    = !empty($this->config->student_units_endpoint) ? $this->config->student_units_endpoint : 'courses/registeredunitcodes';

        $response = $this->client->get($endpoint, ['usercode' => $student_adm]);
        if (!$response['success']) {
            return ['success' => false, 'message' => 'Self Enrolment Failed: Could not fetch registered units from ERP. (' . ($response['error'] ?? '') . ')'];
        }

        $enrolled_count   = 0;
        $unenrolled_count = 0;
        $unit_codes       = is_array($response['data']) ? $response['data'] : ($response['data']->data ?? []);
        $valid_course_ids = [];

        foreach ($unit_codes as $unit_code) {
            $code = is_string($unit_code) ? trim($unit_code) : ($unit_code->unitCode ?? $unit_code->code ?? '');
            if (!empty($code)) {
                $course = $DB->get_record('course', ['idnumber' => $code]);
                if (!$course) {
                    $course = $DB->get_record('course', ['shortname' => $code]);
                }

                if ($course) {
                    $valid_course_ids[$course->id] = $course->id;
                    if (helper::enrol_student_in_course((int)$user->id, (int)$course->id)) {
                        $enrolled_count++;
                    }
                }
            }
        }

        // Purge previous/stale enrolments that are no longer in ERP registered unit codes
        if ($purge_previous) {
            $sql = "SELECT c.id, c.fullname, c.shortname, c.idnumber
                      FROM {user_enrolments} ue
                      JOIN {enrol} e ON e.id = ue.enrolid
                      JOIN {course} c ON c.id = e.courseid
                     WHERE ue.userid = :userid
                       AND e.enrol = 'manual'";

            $existing_enrols = $DB->get_records_sql($sql, ['userid' => $user->id]);
            foreach ($existing_enrols as $ext_course) {
                if (!isset($valid_course_ids[$ext_course->id])) {
                    if (helper::unenrol_student_from_course((int)$user->id, (int)$ext_course->id)) {
                        $unenrolled_count++;
                    }
                }
            }
        }

        $msg = "Self Enrolment Complete! Successfully synced and enrolled you into {$enrolled_count} active registered unit(s).";
        if ($unenrolled_count > 0) {
            $msg .= " Cleaned up {$unenrolled_count} previous unregistered course enrolment(s).";
        }

        return [
            'success'          => true,
            'enrolled_count'   => $enrolled_count,
            'unenrolled_count' => $unenrolled_count,
            'message'          => $msg,
        ];
    }

    /**
     * Check if a student user has registered units / active enrolments in the current ERP active session.
     *
     * @param int $userid Moodle User ID
     * @return bool True if student is enrolled in at least one course under the active session category.
     */
    public static function has_active_session_enrolment(int $userid): bool {
        global $DB;

        $session_res = (new self())->sync_active_session();
        $catid = $session_res['category_id'] ?? 0;

        if (!$catid) {
            return true;
        }

        $sql = "SELECT COUNT(ue.id)
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                  JOIN {course} c ON c.id = e.courseid
                 WHERE ue.userid = :userid
                   AND c.category = :categoryid
                   AND ue.status = 0
                   AND e.status = 0";

        $count = $DB->count_records_sql($sql, ['userid' => $userid, 'categoryid' => $catid]);
        return ($count > 0);
    }

    /**
     * Bulk reset user account passwords per group (Students or Staff) in Moodle DB.
     * - Students: Reset password to Admission Number (username).
     * - Staff: Reset password to National ID Number (idnumber or ERP staff payload).
     *
     * @param string $group 'students' or 'staff'
     * @return array Result summary with reset_count, skipped_count, failed_count, failed_records.
     */
    public function reset_group_passwords(string $group): array {
        global $DB;

        $reset_count    = 0;
        $skipped_count  = 0;
        $failed_records = [];

        if ($group === 'students') {
            $students = $DB->get_records_select(
                'user',
                "deleted = 0 AND suspended = 0 AND mnethostid = 1 AND username NOT IN ('guest', 'admin')",
                null,
                'id ASC',
                'id, username, firstname, lastname, idnumber'
            );

            foreach ($students as $student) {
                $adm = helper::clean_username($student->username);
                $raw_pass = trim($student->username);

                if (empty($adm) || empty($raw_pass)) {
                    $skipped_count++;
                    continue;
                }

                try {
                    $new_hash = hash_internal_user_password($raw_pass);
                    $DB->set_field('user', 'password', $new_hash, ['id' => $student->id]);
                    $DB->set_field('user', 'timemodified', time(), ['id' => $student->id]);
                    $reset_count++;
                } catch (Throwable $e) {
                    $failed_records[] = [
                        'identifier' => $student->username,
                        'name'       => fullname($student),
                        'reason'     => 'Failed to update password hash: ' . $e->getMessage(),
                    ];
                }
            }

            return [
                'success'        => true,
                'group'          => 'Students',
                'reset_count'    => $reset_count,
                'skipped_count'  => $skipped_count,
                'failed_count'   => count($failed_records),
                'failed_records' => $failed_records,
                'message'        => "Student Passwords Reset Complete! Reset {$reset_count} student account password(s) to Admission Number.",
            ];

        } else if ($group === 'staff') {
            $staff_map = [];
            if ($this->client->is_configured()) {
                $endpoint = !empty($this->config->staff_endpoint) ? $this->config->staff_endpoint : 'courses/getstaffs';
                for ($page = 1; $page <= 20; $page++) {
                    $resp = $this->client->get($endpoint, ['page' => $page]);
                    if (!$resp['success']) {
                        if ($page === 1) {
                            $resp = $this->client->get($endpoint);
                        }
                    }
                    if (!$resp['success']) {
                        break;
                    }
                    $list = is_array($resp['data']) ? $resp['data'] : ($resp['data']->data ?? []);
                    if (empty($list)) {
                        break;
                    }
                    foreach ($list as $st) {
                        $emp_no = helper::clean_username($st->employeeNo ?? $st->staffNo ?? $st->empNo ?? $st->username ?? '');
                        $id_no  = trim($st->idNumber ?? $st->nationalId ?? $st->idNo ?? $st->password ?? '');
                        if (!empty($emp_no) && !empty($id_no)) {
                            $staff_map[$emp_no] = $id_no;
                        }
                    }
                }
            }

            $users = $DB->get_records_select(
                'user',
                "deleted = 0 AND suspended = 0 AND mnethostid = 1 AND username NOT IN ('guest', 'admin')",
                null,
                'id ASC',
                'id, username, firstname, lastname, idnumber'
            );

            foreach ($users as $user) {
                $emp = helper::clean_username($user->username);
                $id_no = $staff_map[$emp] ?? trim($user->idnumber);

                if (empty($id_no)) {
                    $skipped_count++;
                    $failed_records[] = [
                        'identifier' => $user->username,
                        'name'       => fullname($user),
                        'reason'     => 'No National ID number found in Moodle DB idnumber or ERP payload.',
                    ];
                    continue;
                }

                try {
                    $new_hash = hash_internal_user_password($id_no);
                    $DB->set_field('user', 'password', $new_hash, ['id' => $user->id]);
                    $DB->set_field('user', 'timemodified', time(), ['id' => $user->id]);
                    $reset_count++;
                } catch (Throwable $e) {
                    $failed_records[] = [
                        'identifier' => $user->username,
                        'name'       => fullname($user),
                        'reason'     => 'Failed to update password hash: ' . $e->getMessage(),
                    ];
                }
            }

            return [
                'success'        => true,
                'group'          => 'Staff',
                'reset_count'    => $reset_count,
                'skipped_count'  => $skipped_count,
                'failed_count'   => count($failed_records),
                'failed_records' => $failed_records,
                'message'        => "Staff Passwords Reset Complete! Reset {$reset_count} staff account password(s) to National ID Number.",
            ];

        } else {
            return ['success' => false, 'message' => 'Invalid group specified for password reset.'];
        }
    }

    /**
     * Auto check and update student enrolments per category specified by admin.
     * Queries registered unit codes from ERP (courses/registeredunitcodes) and auto-enrolls
     * students into courses under the specified category, while optionally unenrolling
     * students from courses in the category that are no longer registered in ERP.
     *
     * @param int    $category_id    Moodle Course Category ID.
     * @param string $admno          Optional single student admission number filter.
     * @param bool   $purge_previous Whether to unenrol students from courses in this category that are not registered in ERP.
     * @return array Sync result summary.
     */
    public function sync_category_student_enrolments(int $category_id, string $admno = '', bool $purge_previous = true): array {
        global $DB;

        if (!$this->client->is_configured()) {
            return ['success' => false, 'message' => 'ERP API URL is not configured in settings.'];
        }

        if (!$category_id) {
            return ['success' => false, 'message' => 'Please select a valid target Course Category.'];
        }

        $category = $DB->get_record('course_categories', ['id' => $category_id]);
        if (!$category) {
            return ['success' => false, 'message' => 'Course Category not found in Moodle database.'];
        }

        // Fetch courses under this category
        $category_courses = $DB->get_records('course', ['category' => $category_id]);
        if (empty($category_courses)) {
            return [
                'success' => false,
                'message' => "Category '{$category->name}' contains 0 courses in Moodle.",
            ];
        }

        // Build course lookup map by shortname and idnumber for this category
        $course_map = [];
        foreach ($category_courses as $c) {
            $sn = strtolower(trim($c->shortname));
            $idnum = strtolower(trim($c->idnumber));
            if (!empty($sn)) {
                $course_map[$sn] = $c;
            }
            if (!empty($idnum)) {
                $course_map[$idnum] = $c;
            }
        }

        // Determine student list to process
        $clean_adm = helper::clean_username($admno);
        $raw_adm   = trim($admno);

        if (!empty($clean_adm) || !empty($raw_adm)) {
            $moodle_user = null;
            if (!empty($clean_adm)) {
                $moodle_user = $DB->get_record('user', ['username' => $clean_adm, 'mnethostid' => 1]);
            }
            if (!$moodle_user && !empty($raw_adm)) {
                $moodle_user = $DB->get_record_select(
                    'user',
                    'mnethostid = 1 AND (LOWER(username) = :u OR LOWER(idnumber) = :i)',
                    ['u' => strtolower($raw_adm), 'i' => strtolower($raw_adm)]
                );
            }

            if (!$moodle_user) {
                // Try single student search on ERP first
                $single_status = $this->check_student_status($raw_adm ?: $clean_adm);
                if ($single_status['in_erp']) {
                    $uid = helper::create_student_user($single_status['erp_student'], $this->companyid);
                    if ($uid) {
                        $moodle_user = $DB->get_record('user', ['id' => $uid]);
                    }
                }
            }

            if (!$moodle_user) {
                return [
                    'success' => false,
                    'message' => "Student '{$admno}' was not found in Moodle or ERP API.",
                ];
            }

            $students = [$moodle_user->id => $moodle_user];
        } else {
            $students = $DB->get_records_select(
                'user',
                "deleted = 0 AND suspended = 0 AND mnethostid = 1 AND username NOT IN ('guest', 'admin')",
                null,
                'id ASC',
                'id, username, firstname, lastname, idnumber'
            );
        }

        $units_endpoint = !empty($this->config->student_units_endpoint) ?
            $this->config->student_units_endpoint : 'courses/registeredunitcodes';

        $scanned_count    = 0;
        $enrolled_count   = 0;
        $unenrolled_count = 0;
        $skipped_count    = 0;
        $failed_records   = [];
        $subject_results  = [];

        foreach ($students as $student) {
            $adm = helper::clean_username($student->username);
            if (empty($adm)) {
                continue;
            }

            $scanned_count++;
            $resp = $this->client->get($units_endpoint, ['usercode' => $adm]);

            if (!$resp['success'] || empty($resp['data'])) {
                $skipped_count++;
                continue;
            }

            $unit_codes = is_array($resp['data']) ? $resp['data'] : ($resp['data']->data ?? []);
            $student_enrols = 0;
            $valid_category_course_ids = [];

            foreach ($unit_codes as $unit_code) {
                $code = is_string($unit_code) ? trim($unit_code) : ($unit_code->unitCode ?? $unit_code->code ?? '');
                if (empty($code)) {
                    continue;
                }

                $key = strtolower($code);
                if (isset($course_map[$key])) {
                    $target_course = $course_map[$key];
                    $valid_category_course_ids[$target_course->id] = $target_course->id;

                    if (helper::enrol_student_in_course((int)$student->id, (int)$target_course->id)) {
                        $enrolled_count++;
                        $student_enrols++;

                        $subject_results[] = [
                            'admno'           => $student->username,
                            'student_fullname'=> fullname($student),
                            'unit_code'       => $code,
                            'course_fullname' => $target_course->fullname,
                            'status'          => 'Success',
                            'details'         => "Enrolled in course under category '{$category->name}'.",
                        ];
                    }
                }
            }

            // Purge previous/stale enrolments in this category that are not in live ERP registered units
            if ($purge_previous) {
                $sql = "SELECT c.id, c.fullname, c.shortname, c.idnumber
                          FROM {user_enrolments} ue
                          JOIN {enrol} e ON e.id = ue.enrolid
                          JOIN {course} c ON c.id = e.courseid
                         WHERE ue.userid = :userid
                           AND c.category = :categoryid
                           AND e.enrol = 'manual'";

                $category_user_enrols = $DB->get_records_sql($sql, [
                    'userid'     => $student->id,
                    'categoryid' => $category_id,
                ]);

                foreach ($category_user_enrols as $cur_c) {
                    if (!isset($valid_category_course_ids[$cur_c->id])) {
                        if (helper::unenrol_student_from_course((int)$student->id, (int)$cur_c->id)) {
                            $unenrolled_count++;
                            $subject_results[] = [
                                'admno'           => $student->username,
                                'student_fullname'=> fullname($student),
                                'unit_code'       => $cur_c->shortname ?: $cur_c->idnumber,
                                'course_fullname' => $cur_c->fullname,
                                'status'          => 'Unenrolled',
                                'details'         => "Purged previous unregistered course enrolment from category '{$category->name}'.",
                            ];
                        }
                    }
                }
            }

            if ($student_enrols === 0) {
                $skipped_count++;
            }
        }

        $msg = "Category Student Enrolment Auto-Sync Complete! Scanned {$scanned_count} student(s) for category '{$category->name}': Created/confirmed {$enrolled_count} active enrolment(s)";
        if ($unenrolled_count > 0) {
            $msg .= ", purged {$unenrolled_count} previous unregistered enrolment(s)";
        }
        $msg .= ", {$skipped_count} skipped/no category unit match.";

        return [
            'success'          => true,
            'category_name'    => $category->name,
            'scanned_count'    => $scanned_count,
            'enrolled_count'   => $enrolled_count,
            'unenrolled_count' => $unenrolled_count,
            'skipped_count'    => $skipped_count,
            'failed_count'     => count($failed_records),
            'failed_records'   => $failed_records,
            'subject_results'  => array_slice($subject_results, 0, 500),
            'message'          => $msg,
        ];
    }
}

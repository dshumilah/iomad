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
use context_course;
use context_coursecat;

/**
 * Helper class for Moodle user, category, course, enrolment, course resource copy (with deduplication),
 * resource deletion endpoints, UI theme styling, and failed records table rendering.
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class helper {

    /**
     * Get dynamic CSS styles based on admin theme color settings.
     *
     * @return string CSS markup block to inject into HTML output.
     */
    public static function get_theme_css(): string {
        $config = get_config('local_erpsynch');
        $primary = !empty($config->primarycolor) ? $config->primarycolor : '#1a568c';
        $accent  = !empty($config->accentcolor) ? $config->accentcolor : '#0f6cbf';

        return "
        <style>
            :root {
                --erpsynch-primary: {$primary};
                --erpsynch-accent: {$accent};
            }
            .erpsynch-card-header, .erpsynch-bg-primary {
                background-color: var(--erpsynch-primary) !important;
                color: #ffffff !important;
            }
            .erpsynch-btn-primary {
                background-color: var(--erpsynch-primary) !important;
                border-color: var(--erpsynch-primary) !important;
                color: #ffffff !important;
            }
            .erpsynch-btn-primary:hover {
                background-color: var(--erpsynch-accent) !important;
                border-color: var(--erpsynch-accent) !important;
                color: #ffffff !important;
            }
            .erpsynch-btn-accent {
                background-color: var(--erpsynch-accent) !important;
                border-color: var(--erpsynch-accent) !important;
                color: #ffffff !important;
            }
            .erpsynch-border-primary {
                border-top: 4px solid var(--erpsynch-primary) !important;
            }
            .erpsynch-border-accent {
                border-top: 4px solid var(--erpsynch-accent) !important;
            }
            .erpsynch-text-primary {
                color: var(--erpsynch-primary) !important;
            }
            .erpsynch-badge {
                background-color: var(--erpsynch-accent) !important;
                color: #ffffff !important;
            }
        </style>
        ";
    }

    /**
     * Render an HTML table displaying skipped/failed records during synchronization.
     *
     * @param array $failed_records Array of ['identifier' => ..., 'name' => ..., 'reason' => ...]
     * @return string HTML table markup.
     */
    public static function render_failed_records_table(array $failed_records): string {
        if (empty($failed_records)) {
            return '';
        }

        $html  = '<div class="card border-danger shadow-sm mt-4 mb-4">';
        $html .= '<div class="card-header bg-danger text-white font-weight-bold">';
        $html .= '<i class="fa fa-exclamation-triangle"></i> Skipped / Failed Records List (' . count($failed_records) . ' item(s))';
        $html .= '</div>';
        $html .= '<div class="card-body p-0">';
        $html .= '<div class="table-responsive">';
        $html .= '<table class="table table-striped table-hover mb-0">';
        $html .= '<thead class="thead-dark">';
        $html .= '<tr><th>#</th><th>Identifier (Adm/Emp No)</th><th>Full Name</th><th>Failure / Data Issue Reason</th></tr>';
        $html .= '</thead><tbody>';

        $i = 1;
        foreach ($failed_records as $item) {
            $identifier = s($item['identifier'] ?? 'Unknown');
            $name       = s($item['name'] ?? 'N/A');
            $reason     = s($item['reason'] ?? 'Unspecified data bug');

            $html .= "<tr>";
            $html .= "<td>{$i}</td>";
            $html .= "<td><code>{$identifier}</code></td>";
            $html .= "<td>{$name}</td>";
            $html .= "<td class=\"text-danger\">{$reason}</td>";
            $html .= "</tr>";
            $i++;
        }

        $html .= '</tbody>冲</table></div></div></div>';
        return $html;
    }

    /**
     * Clean and format username according to Moodle standards.
     *
     * @param string $username
     * @return string
     */
    public static function clean_username(string $username): string {
        return clean_param(strtolower(trim($username)), PARAM_USERNAME);
    }

    /**
     * Copy course activities, resources, and sections from a source course to a target course with Deduplication.
     * Checks existing activities in the target course by module name and type before copying to prevent duplicate entries.
     *
     * @param int $source_course_id Source Course ID (Primary Category A)
     * @param int $target_course_id Target Course ID (Secondary Category B)
     * @return array ['success' => bool, 'copied_count' => int, 'message' => string]
     */
    public static function copy_course_resources(int $source_course_id, int $target_course_id): array {
        global $DB, $USER, $CFG;

        if (!$source_course_id || !$target_course_id) {
            return ['success' => false, 'copied_count' => 0, 'message' => 'Invalid source or target course ID.'];
        }

        if ($source_course_id === $target_course_id) {
            return ['success' => false, 'copied_count' => 0, 'message' => 'Source and target course cannot be identical.'];
        }

        $source_course = $DB->get_record('course', ['id' => $source_course_id]);
        $target_course = $DB->get_record('course', ['id' => $target_course_id]);

        if (!$source_course || !$target_course) {
            return ['success' => false, 'copied_count' => 0, 'message' => 'Course record not found.'];
        }

        require_once($CFG->dirroot . '/course/lib.php');

        // Force rebuild target course cache before deduplication lookup
        rebuild_course_cache($target_course_id, true);

        // Fetch source course modules
        $source_cms = $DB->get_records('course_modules', ['course' => $source_course_id, 'deletioninprogress' => 0], 'id ASC');
        if (empty($source_cms)) {
            return ['success' => true, 'copied_count' => 0, 'message' => 'Source course has 0 resources to copy.'];
        }

        // Build target course existing module name lookup table to prevent duplication
        $target_modinfo = get_fast_modinfo($target_course_id);
        $target_existing_keys = [];
        foreach ($target_modinfo->get_cms() as $t_cm) {
            if (!empty($t_cm->deletioninprogress) || $t_cm->deletioninprogress == 1) {
                continue;
            }
            $active_in_db = $DB->record_exists('course_modules', ['id' => $t_cm->id, 'deletioninprogress' => 0]);
            if (!$active_in_db) {
                continue;
            }
            $modname = strtolower(trim($t_cm->modname));
            $name    = strtolower(trim($t_cm->name));
            if (!empty($name)) {
                $target_existing_keys[$modname . '::' . $name] = true;
            }
        }

        $source_modinfo = get_fast_modinfo($source_course_id);
        $copied_count   = 0;
        $skipped_count  = 0;

        foreach ($source_cms as $source_cm) {
            try {
                $s_cm_info = $source_modinfo->get_cm($source_cm->id);
                if (!$s_cm_info || $s_cm_info->deletioninprogress) {
                    continue;
                }

                $modname = strtolower(trim($s_cm_info->modname));
                $name    = strtolower(trim($s_cm_info->name));
                $lookup_key = $modname . '::' . $name;

                // DEDUPLICATION GUARD: Check if module already exists in target course
                if (isset($target_existing_keys[$lookup_key])) {
                    $skipped_count++;
                    continue;
                }

                // Copy module using Moodle core module duplication API
                $newcm = duplicate_module($target_course, $source_cm);
                if ($newcm) {
                    $copied_count++;
                    $target_existing_keys[$lookup_key] = true;
                }
            } catch (Throwable $e) {
                continue;
            }
        }

        rebuild_course_cache($target_course_id, true);

        $msg = "Deduplicated Resource Copy Complete! Copied {$copied_count} new resource(s) from {$source_course->shortname} to {$target_course->shortname}.";
        if ($skipped_count > 0) {
            $msg .= " Skipped {$skipped_count} existing resource(s) to avoid duplicate entries.";
        }

        return [
            'success'      => true,
            'copied_count' => $copied_count,
            'message'      => $msg,
        ];
    }

    /**
     * Delete/Purge all resources and activities for a single course while preserving course shell.
     *
     * @param int $course_id Moodle Course ID
     * @return array ['success' => bool, 'deleted_count' => int, 'message' => string]
     */
    public static function delete_course_resources(int $course_id): array {
        global $DB, $CFG;

        if (!$course_id) {
            return ['success' => false, 'deleted_count' => 0, 'message' => 'Invalid course ID.'];
        }

        $course = $DB->get_record('course', ['id' => $course_id]);
        if (!$course) {
            return ['success' => false, 'deleted_count' => 0, 'message' => 'Course record not found.'];
        }

        require_once($CFG->dirroot . '/course/lib.php');

        $cms = $DB->get_records('course_modules', ['course' => $course_id], 'id DESC');
        $deleted_count = 0;

        foreach ($cms as $cm) {
            try {
                course_delete_module($cm->id);
                $deleted_count++;
            } catch (Throwable $e) {
                continue;
            }
        }

        // Hard cleanup any remaining course_modules DB records for this course
        $DB->delete_records('course_modules', ['course' => $course_id]);

        // Reset and clear all custom course section names, summaries, and module sequences
        try {
            $sections = $DB->get_records('course_sections', ['course' => $course_id]);
            foreach ($sections as $section) {
                $upd = new stdClass();
                $upd->id            = $section->id;
                $upd->name          = null;
                $upd->summary       = '';
                $upd->summaryformat = 1;
                $upd->sequence      = '';
                $DB->update_record('course_sections', $upd);
            }
        } catch (Throwable $sec_ex) {
            // Ignore section update errors
        }

        rebuild_course_cache($course_id, true);

        return [
            'success'       => true,
            'deleted_count' => $deleted_count,
            'message'       => "Successfully purged {$deleted_count} resource(s)/activity(ies) and cleared all custom section names/summaries for subject '{$course->shortname}'.",
        ];
    }

    /**
     * Delete/Purge all resources and activities across ALL courses in a specified Course Category.
     *
     * @param int $category_id Moodle Course Category ID
     * @return array ['success' => bool, 'deleted_count' => int, 'courses_purged' => int, 'message' => string]
     */
    public static function delete_category_resources(int $category_id): array {
        global $DB;

        if (!$category_id) {
            return ['success' => false, 'deleted_count' => 0, 'courses_purged' => 0, 'message' => 'Invalid category ID.'];
        }

        $cat = $DB->get_record('course_categories', ['id' => $category_id]);
        if (!$cat) {
            return ['success' => false, 'deleted_count' => 0, 'courses_purged' => 0, 'message' => 'Category not found.'];
        }

        $courses = $DB->get_records('course', ['category' => $category_id]);
        if (empty($courses)) {
            return ['success' => true, 'deleted_count' => 0, 'courses_purged' => 0, 'message' => "Category '{$cat->name}' contains 0 courses."];
        }

        $total_deleted  = 0;
        $courses_purged = 0;

        foreach ($courses as $c) {
            $res = self::delete_course_resources((int)$c->id);
            if ($res['success']) {
                $total_deleted += $res['deleted_count'];
                $courses_purged++;
            }
        }

        return [
            'success'        => true,
            'deleted_count'  => $total_deleted,
            'courses_purged' => $courses_purged,
            'message'        => "Category Resource Purge Complete! Purged {$total_deleted} resource(s) across {$courses_purged} course(s) in category '{$cat->name}'.",
        ];
    }

    /**
     * Create a new Moodle user account for a student.
     * Checks all possible ERP admission number property variations.
     * Username & initial password = Admission Number.
     *
     * @param object $student Student record object from ERP.
     * @return int|bool Created user ID or false.
     */
    public static function create_student_user(object $student, int $companyid = 0) {
        global $DB;

        $raw_admno = $student->admissionNo ?? $student->refNo ?? $student->admNo ??
                     $student->regNo ?? $student->studentNo ?? $student->usercode ??
                     $student->username ?? $student->id ?? '';

        $admno = self::clean_username((string)$raw_admno);
        if (empty($admno)) {
            return false;
        }

        $existing = $DB->get_record('user', ['username' => $admno, 'mnethostid' => 1]);
        if (!$existing) {
            $existing = $DB->get_record('user', ['idnumber' => (string)$raw_admno, 'mnethostid' => 1]);
        }
        if ($existing) {
            if ($companyid > 0) {
                company_config::assign_user_to_company((int)$existing->id, $companyid);
            }
            return (int)$existing->id;
        }

        $fullname = trim($student->fullName ?? $student->name ?? $student->names ?? $student->studentName ?? '');
        $nameparts = array_values(array_filter(explode(' ', $fullname)));
        $firstname = $nameparts[0] ?? 'Student';
        $lastname  = count($nameparts) > 1 ? implode(' ', array_slice($nameparts, 1)) : (string)$raw_admno;

        $raw_email = trim($student->email ?? $student->studentEmail ?? '');
        $fallback_email = $admno . '@student.institution.ac.ke';

        if (empty($raw_email) || !validate_email($raw_email)) {
            $email = $fallback_email;
        } else {
            if ($DB->record_exists('user', ['email' => strtolower($raw_email), 'mnethostid' => 1])) {
                $email = $fallback_email;
            } else {
                $email = strtolower($raw_email);
            }
        }

        $phone    = trim($student->phoneNumber ?? $student->phone ?? $student->telno ?? $student->mobile ?? '');
        $idnumber = trim($student->idNumber ?? $student->nationalId ?? $student->idNo ?? (string)$raw_admno);

        $user = new stdClass();
        $user->username     = $admno;
        $user->password     = hash_internal_user_password(trim((string)$raw_admno));
        $user->firstname    = $firstname;
        $user->lastname     = $lastname;
        $user->email        = $email;
        $user->phone1       = $phone;
        $user->idnumber     = $idnumber;
        $user->auth         = 'manual';
        $user->confirmed    = 1;
        $user->mnethostid   = 1;
        $user->lang         = 'en';
        $user->timecreated  = time();
        $user->timemodified = time();

        $userid = $DB->insert_record('user', $user);
        if ($userid && $companyid > 0) {
            company_config::assign_user_to_company((int)$userid, $companyid);
        }
        return $userid;
    }

    /**
     * Create a new Moodle user account for a staff / lecturer.
     * Checks all possible ERP employee number property variations.
     * Username = Employee Number; Initial password = ID Number.
     *
     * @param object $staff     Staff record object from ERP.
     * @param int    $companyid Optional IOMAD company ID.
     * @return int|bool Created user ID or false.
     */
    public static function create_staff_user(object $staff, int $companyid = 0) {
        global $DB;

        $raw_empno = $staff->employeeNo ?? $staff->staffNo ?? $staff->refNo ??
                     $staff->empNo ?? $staff->usercode ?? $staff->username ?? $staff->id ?? '';

        $empno = self::clean_username((string)$raw_empno);
        if (empty($empno)) {
            return false;
        }

        $existing = $DB->get_record('user', ['username' => $empno, 'mnethostid' => 1]);
        if (!$existing) {
            $existing = $DB->get_record('user', ['idnumber' => (string)$raw_empno, 'mnethostid' => 1]);
        }
        if ($existing) {
            if ($companyid > 0) {
                company_config::assign_user_to_company((int)$existing->id, $companyid);
            }
            return (int)$existing->id;
        }

        $idnumber = trim($staff->idNumber ?? $staff->nationalId ?? $staff->idNo ?? $staff->password ?? (string)$raw_empno);

        $fullname = trim($staff->fullName ?? $staff->name ?? $staff->names ?? $staff->staffName ?? '');
        $nameparts = array_values(array_filter(explode(' ', $fullname)));
        $firstname = $nameparts[0] ?? 'Staff';
        $lastname  = count($nameparts) > 1 ? implode(' ', array_slice($nameparts, 1)) : (string)$raw_empno;

        $raw_email = trim($staff->email ?? $staff->staffEmail ?? '');
        $fallback_email = $empno . '@staff.institution.ac.ke';

        if (empty($raw_email) || !validate_email($raw_email)) {
            $email = $fallback_email;
        } else {
            if ($DB->record_exists('user', ['email' => strtolower($raw_email), 'mnethostid' => 1])) {
                $email = $fallback_email;
            } else {
                $email = strtolower($raw_email);
            }
        }

        $phone = trim($staff->phoneNumber ?? $staff->phone ?? $staff->telno ?? $staff->mobile ?? '');

        $user = new stdClass();
        $user->username     = $empno;
        $user->password     = hash_internal_user_password($idnumber);
        $user->firstname    = $firstname;
        $user->lastname     = $lastname;
        $user->email        = $email;
        $user->phone1       = $phone;
        $user->idnumber     = $idnumber;
        $user->department   = !empty($staff->department) ? trim($staff->department) : '';
        $user->auth         = 'manual';
        $user->confirmed    = 1;
        $user->mnethostid   = 1;
        $user->lang         = 'en';
        $user->timecreated  = time();
        $user->timemodified = time();

        $userid = $DB->insert_record('user', $user);
        if ($userid && $companyid > 0) {
            company_config::assign_user_to_company((int)$userid, $companyid);
        }
        return $userid;
    }

    /**
     * Get or create Moodle Course Category dynamically using ERP Programme Data,
     * nested under the IOMAD institution's root course category when $companyid > 0.
     *
     * @param string $programmeName E.g. "Term 3 2025/2026"
     * @param string $programmeCode E.g. "5/1/2026 To 8/31/2026"
     * @param int    $companyid     Optional IOMAD company ID.
     * @return int Course category ID.
     */
    public static function get_or_create_category_by_programme(string $programmeName, string $programmeCode, int $companyid = 0): int {
        global $DB;

        $p_name = trim($programmeName);
        $p_code = trim($programmeCode);

        if (empty($p_name) && empty($p_code)) {
            $p_name = 'Term 3 2025/2026';
            $p_code = '5/1/2026 To 8/31/2026';
        } else if (empty($p_name)) {
            $p_name = $p_code;
        } else if (empty($p_code)) {
            $p_code = $p_name;
        }

        $parentcatid = ($companyid > 0) ? company_config::get_company_root_category($companyid) : 0;
        $parentcat = $parentcatid > 0 ? $DB->get_record('course_categories', ['id' => $parentcatid]) : null;
        $scopedcode = ($companyid > 0) ? $companyid . ':' . $p_code : $p_code;

        if ($parentcat) {
            $category = $DB->get_record('course_categories', ['idnumber' => $scopedcode, 'parent' => $parentcat->id]);
            if (!$category) {
                $category = $DB->get_record('course_categories', ['name' => $p_name, 'parent' => $parentcat->id]);
            }
        } else {
            $category = $DB->get_record('course_categories', ['idnumber' => $p_code]);
            if (!$category) {
                $category = $DB->get_record('course_categories', ['name' => $p_name]);
            }
        }

        if ($category) {
            return (int)$category->id;
        }

        $newcat = new stdClass();
        $newcat->name              = $p_name;
        $newcat->idnumber          = $parentcat ? $scopedcode : $p_code;
        $newcat->description       = "<p>Programme/Session: <strong>{$p_name}</strong><br>Period Code: <code>{$p_code}</code><br>Synchronized from ERP REST API.</p>";
        $newcat->descriptionformat = FORMAT_HTML;
        $newcat->parent            = $parentcat ? (int)$parentcat->id : 0;
        $newcat->sortorder         = 10000;
        $newcat->coursecount       = 0;
        $newcat->visible           = 1;
        $newcat->visibleold        = 1;
        $newcat->timemodified      = time();
        $newcat->depth             = $parentcat ? ((int)$parentcat->depth + 1) : 1;
        $newcat->path              = $parentcat ? rtrim($parentcat->path, '/') : '';

        $catid = $DB->insert_record('course_categories', $newcat, true);
        $savedcat = $DB->get_record('course_categories', ['id' => $catid]);
        $savedcat->path = ($parentcat ? rtrim($parentcat->path, '/') : '') . '/' . $catid;
        $DB->update_record('course_categories', $savedcat);

        if (class_exists('\context_coursecat')) {
            \context_coursecat::instance($catid);
        }

        return (int)$catid;
    }

    /**
     * Create or update a Moodle course under the specified category and attach it to the IOMAD company.
     *
     * @param object $course_data Course data object from ERP.
     * @param int    $categoryid  Moodle Course Category ID.
     * @param int    $companyid   Optional IOMAD company ID.
     * @return int Moodle Course ID.
     */
    public static function create_or_update_course(object $course_data, int $categoryid, int $companyid = 0): int {
        global $DB;

        $unitcode = trim($course_data->unitCode ?? $course_data->courseCode ?? $course_data->code ?? '');
        $unitname = trim($course_data->unitName ?? $course_data->courseName ?? $course_data->title ?? $unitcode);

        if (empty($unitcode)) {
            return 0;
        }

        $existing = $DB->get_record('course', ['idnumber' => $unitcode, 'category' => $categoryid]);
        if (!$existing) {
            $existing = $DB->get_record('course', ['shortname' => $unitcode, 'category' => $categoryid]);
        }

        if ($existing) {
            if ($companyid > 0) {
                company_config::assign_course_to_company((int)$existing->id, $companyid);
            }
            return (int)$existing->id;
        }

        // Prevent cross-institution Moodle course shortname collisions.
        $shortname = $unitcode;
        if ($DB->record_exists('course', ['shortname' => $shortname])) {
            $comp = $companyid > 0 ? company_config::get_company($companyid) : null;
            $suffix = $comp && !empty($comp->shortname) ? $comp->shortname : ('C' . $categoryid);
            $shortname = $unitcode . '-' . $suffix;
            $n = 2;
            while ($DB->record_exists('course', ['shortname' => $shortname])) {
                $shortname = $unitcode . '-' . $suffix . '-' . $n;
                $n++;
            }
        }

        $summary = "<p>Unit: <strong>{$unitname}</strong> ({$unitcode})<br>";
        if (!empty($course_data->department)) {
            $summary .= "Department: " . s($course_data->department) . "<br>";
        }
        if (!empty($course_data->stage)) {
            $summary .= "Stage: " . s($course_data->stage) . " | Term: " . s($course_data->term ?? '') . "<br>";
        }
        $summary .= "</p>";

        $newcourse = new stdClass();
        $newcourse->category         = $categoryid;
        $newcourse->fullname         = $unitname;
        $newcourse->shortname        = $shortname;
        $newcourse->idnumber         = $unitcode;
        $newcourse->summary          = $summary;
        $newcourse->summaryformat    = FORMAT_HTML;
        $newcourse->format           = 'topics';
        $newcourse->showgrades       = 1;
        $newcourse->newsitems        = 5;
        $newcourse->startdate        = time();
        $newcourse->enddate          = 0;
        $newcourse->visible          = 1;
        $newcourse->visibleold       = 1;
        $newcourse->enablecompletion = 1;
        $newcourse->timecreated      = time();
        $newcourse->timemodified     = time();

        $courseid = $DB->insert_record('course', $newcourse, true);

        if (class_exists('\context_course')) {
            \context_course::instance($courseid);
        }

        if ($companyid > 0) {
            company_config::assign_course_to_company((int)$courseid, $companyid);
        }

        $count = $DB->count_records('course', ['category' => $categoryid]);
        $DB->set_field('course_categories', 'coursecount', $count, ['id' => $categoryid]);

        return (int)$courseid;
    }

    /**
     * Enroll a student into a Moodle course using manual enrolment plugin.
     *
     * @param int $userid   Moodle User ID
     * @param int $courseid Moodle Course ID
     * @return bool
     */
    public static function enrol_student_in_course(int $userid, int $courseid): bool {
        global $DB;

        if (!$userid || !$courseid) {
            return false;
        }

        $enrol = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual']);
        if (!$enrol) {
            $enrol = new stdClass();
            $enrol->enrol           = 'manual';
            $enrol->status          = 0;
            $enrol->courseid        = $courseid;
            $enrol->sortorder       = 0;
            $enrol->roleid          = 5; // Student role
            $enrol->timecreated     = time();
            $enrol->timemodified    = time();
            $enrolid = $DB->insert_record('enrol', $enrol, true);
        } else {
            $enrolid = $enrol->id;
        }

        $user_enrolment = $DB->get_record('user_enrolments', ['enrolid' => $enrolid, 'userid' => $userid]);
        if (!$user_enrolment) {
            $ue = new stdClass();
            $ue->status       = 0;
            $ue->enrolid      = $enrolid;
            $ue->userid       = $userid;
            $ue->timestart    = time();
            $ue->timeend      = 0;
            $ue->modifierid   = 2; // Admin
            $ue->timecreated  = time();
            $ue->timemodified = time();
            $DB->insert_record('user_enrolments', $ue);
        } else if ((int)$user_enrolment->status !== 0) {
            $DB->set_field('user_enrolments', 'status', 0, ['id' => $user_enrolment->id]);
            $DB->set_field('user_enrolments', 'timemodified', time(), ['id' => $user_enrolment->id]);
        }

        $context = $DB->get_record('context', ['contextlevel' => 50, 'instanceid' => $courseid]);
        if ($context) {
            $role_assign = $DB->get_record('role_assignments', [
                'contextid' => $context->id,
                'roleid'    => 5,
                'userid'    => $userid
            ]);

            if (!$role_assign) {
                $ra = new stdClass();
                $ra->contextid    = $context->id;
                $ra->roleid       = 5;
                $ra->userid       = $userid;
                $ra->modifierid   = 2;
                $ra->component    = '';
                $ra->itemid       = 0;
                $ra->timemodified = time();
                $DB->insert_record('role_assignments', $ra);
            }
        }

        return true;
    }

    /**
     * Remove student enrolment and role assignment from a course.
     * Cleans up user_enrolments, role_assignments, and invalidates enrolment cache.
     *
     * @param int $userid   Moodle User ID
     * @param int $courseid Moodle Course ID
     * @return bool
     */
    public static function unenrol_student_from_course(int $userid, int $courseid): bool {
        global $DB;

        if (!$userid || !$courseid) {
            return false;
        }

        $enrol = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual']);
        if ($enrol) {
            if (function_exists('enrol_get_plugin')) {
                $plugin = enrol_get_plugin('manual');
                if ($plugin) {
                    $plugin->unenrol_user($enrol, $userid);
                } else {
                    $DB->delete_records('user_enrolments', ['enrolid' => $enrol->id, 'userid' => $userid]);
                }
            } else {
                $DB->delete_records('user_enrolments', ['enrolid' => $enrol->id, 'userid' => $userid]);
            }
        }

        $context = $DB->get_record('context', ['contextlevel' => 50, 'instanceid' => $courseid]);
        if ($context) {
            $DB->delete_records('role_assignments', [
                'contextid' => $context->id,
                'roleid'    => 5,
                'userid'    => $userid
            ]);
        }

        return true;
    }
}

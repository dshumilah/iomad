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
 * Category-Based Student Enrolment Auto-Sync Tool.
 * Checks registered unit codes from ERP (courses/registeredunitcodes) and updates student
 * enrolments for courses belonging to a specified category.
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_erpsynch\sync_manager;
use local_erpsynch\helper;

require_login();
$context = context_system::instance();
require_capability('local/erpsynch:manage', $context);

$categoryid     = optional_param('categoryid', 0, PARAM_INT);
$admno          = optional_param('admno', '', PARAM_RAW_TRIMMED);
$action         = optional_param('action', '', PARAM_ALPHA);
$purge_previous = optional_param('purge_previous', 1, PARAM_INT);

if (!empty($action) && !empty($categoryid)) {
    \core_php_time_limit::raise(600);
    if (function_exists('raise_memory_limit')) {
        raise_memory_limit(MEMORY_EXTRA);
    }
}

$PAGE->set_url('/local/erpsynch/sync_category_enrolments.php');
$PAGE->set_context($context);
$PAGE->set_title('Category Student Enrolment Sync - ERP Sync');
$PAGE->set_heading('Category-Based Student Enrolment Auto-Sync Tool');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_category_enrolments.php') . '</div>';

$manager    = new sync_manager();
$categories = $DB->get_records('course_categories', null, 'name ASC', 'id, name, idnumber, coursecount');

?>

<div class="container-fluid my-4">

    <!-- Header Banner -->
    <div class="p-4 mb-4 rounded shadow-sm erpsynch-bg-primary text-white">
        <h3 class="mb-1 text-white font-weight-bold">
            <i class="fa fa-user-check"></i> Category-Based Student Enrolment Auto-Sync Tool
        </h3>
        <p class="mb-0 text-white-50">
            Auto-check live ERP registered unit codes (<code>courses/registeredunitcodes</code>) and update student course enrolments per category specified by admin.
        </p>
    </div>

    <!-- Execution Form Card -->
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-body p-4">
            <h5 class="card-title font-weight-bold erpsynch-text-primary mb-3">
                <i class="fa fa-filter"></i> Select Category & Execution Scope
            </h5>

            <form method="post" action="<?php echo new moodle_url('/local/erpsynch/sync_category_enrolments.php'); ?>">
                <input type="hidden" name="action" value="sync">

                <div class="row">
                    <!-- Step 1: Category Selector -->
                    <div class="col-md-6 mb-3">
                        <label for="categoryid" class="font-weight-bold text-dark">
                            <i class="fa fa-folder-open text-primary"></i> Step 1: Select Target Course Category:
                        </label>
                        <select name="categoryid" id="categoryid" class="form-control form-control-lg" required>
                            <option value="">-- Choose Course Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int)$cat->id; ?>" <?php echo ($categoryid == $cat->id) ? 'selected' : ''; ?>>
                                    <?php echo s($cat->name); ?> [Code: <?php echo s($cat->idnumber); ?>] (<?php echo (int)$cat->coursecount; ?> courses)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Courses mapped under this category will receive student unit enrolments.</small>
                    </div>

                    <!-- Step 2: Student Admission Filter -->
                    <div class="col-md-6 mb-3">
                        <label for="admno" class="font-weight-bold text-dark">
                            <i class="fa fa-user-graduate text-info"></i> Step 2 (Optional): Student Admission Filter:
                        </label>
                        <input type="text" name="admno" id="admno" class="form-control form-control-lg" value="<?php echo s($admno); ?>" placeholder="Enter Student Admission No (or leave empty for ALL students)">
                        <small class="form-text text-muted">Leave empty to auto-check registered units for ALL students, or enter e.g. <code>260413910</code>.</small>
                    </div>
                </div>

                <div class="form-group custom-control custom-checkbox my-2">
                    <input type="checkbox" class="custom-control-input" id="purge_previous" name="purge_previous" value="1" <?php echo !empty($purge_previous) ? 'checked' : ''; ?>>
                    <label class="custom-control-label font-weight-bold text-dark" for="purge_previous">
                        <i class="fa fa-broom text-warning"></i> Purge / Un-enrol Previous Unregistered Unit Enrolments
                    </label>
                    <small class="form-text text-muted">Automatically remove student enrolments for courses in this category that are no longer registered in ERP (clears old records from student dashboard).</small>
                </div>

                <div class="text-right mt-3">
                    <button type="submit" class="btn erpsynch-btn-primary btn-lg font-weight-bold px-5 text-white shadow-sm">
                        <i class="fa fa-sync-alt"></i> Auto Check & Update Category Student Enrolments
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Execution Results -->
    <?php if ($action === 'sync' && $categoryid > 0): ?>
        <?php
        $result = $manager->sync_category_student_enrolments($categoryid, $admno, !empty($purge_previous));
        ?>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header font-weight-bold bg-light">
                <i class="fa fa-chart-bar"></i> Category Synchronization Execution Summary
            </div>
            <div class="card-body p-4">
                <?php if ($result['success']): ?>
                    <div class="alert alert-success shadow-sm mb-4" role="alert">
                        <h5 class="alert-heading font-weight-bold mb-1">
                            <i class="fa fa-check-circle text-success"></i> Category Student Enrolment Synchronization Completed!
                        </h5>
                        <p class="mb-0"><?php echo s($result['message']); ?></p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger shadow-sm mb-4" role="alert">
                        <h5 class="alert-heading font-weight-bold mb-1">
                            <i class="fa fa-times-circle text-danger"></i> Synchronization Failed
                        </h5>
                        <p class="mb-0"><?php echo s($result['message']); ?></p>
                    </div>
                <?php endif; ?>

                <div class="row text-center">
                    <div class="col-md-2 mb-2">
                        <div class="p-3 bg-light rounded border border-primary">
                            <small class="text-muted d-block font-weight-bold">SCANNED</small>
                            <h3 class="mb-0 text-primary font-weight-bold"><?php echo (int)($result['scanned_count'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="p-3 bg-light rounded border border-success">
                            <small class="text-muted d-block font-weight-bold">ACTIVE ENROLMENTS</small>
                            <h3 class="mb-0 text-success font-weight-bold"><?php echo (int)($result['enrolled_count'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="p-3 bg-light rounded border border-info">
                            <small class="text-muted d-block font-weight-bold">PREVIOUS REMOVED</small>
                            <h3 class="mb-0 text-info font-weight-bold"><?php echo (int)($result['unenrolled_count'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <div class="p-3 bg-light rounded border border-warning">
                            <small class="text-muted d-block font-weight-bold">SKIPPED</small>
                            <h3 class="mb-0 text-warning font-weight-bold"><?php echo (int)($result['skipped_count'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <div class="p-3 bg-light rounded border border-danger">
                            <small class="text-muted d-block font-weight-bold">FAILED</small>
                            <h3 class="mb-0 text-danger font-weight-bold"><?php echo (int)($result['failed_count'] ?? 0); ?></h3>
                        </div>
                    </div>
                </div>

                <!-- Per-Unit Breakdown Table -->
                <?php if (!empty($result['subject_results'])): ?>
                    <div class="mt-4">
                        <h6 class="font-weight-bold text-dark mb-3">
                            <i class="fa fa-list-alt"></i> Category Unit Enrolment Report (First <?php echo count($result['subject_results']); ?> items)
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0 border">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Admission No</th>
                                        <th>Student Name</th>
                                        <th>Unit Code</th>
                                        <th>Category Course Name</th>
                                        <th>Status / Outcome Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1; ?>
                                    <?php foreach ($result['subject_results'] as $item): ?>
                                        <tr>
                                            <td><?php echo $i; ?></td>
                                            <td><code><?php echo s($item['admno']); ?></code></td>
                                            <td><?php echo s($item['student_fullname']); ?></td>
                                            <td><code><?php echo s($item['unit_code']); ?></code></td>
                                            <td><?php echo s($item['course_fullname']); ?></td>
                                            <td>
                                                <?php if (($item['status'] ?? '') === 'Unenrolled'): ?>
                                                    <span class="badge badge-info p-2"><i class="fa fa-broom"></i> <?php echo s($item['details']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-success p-2"><i class="fa fa-check"></i> <?php echo s($item['details']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php $i++; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    <?php endif; ?>

    <div class="mt-4">
        <a href="<?php echo new moodle_url('/local/erpsynch/index.php'); ?>" class="btn btn-outline-secondary">
            <i class="fa fa-arrow-left"></i> Return to ERP Control Panel
        </a>
    </div>

</div>

<?php
echo $OUTPUT->footer();

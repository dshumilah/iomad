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
 * Admin Individual User Search & Sync Tool (Students & Staff).
 * Allows administrators to check missing student/staff status and synchronize individual accounts one by one.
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

$user_type = optional_param('user_type', 'student', PARAM_ALPHA);
$admno     = optional_param('admno', '', PARAM_RAW_TRIMMED);
$empno     = optional_param('empno', '', PARAM_RAW_TRIMMED);
$action    = optional_param('action', '', PARAM_ALPHA);

$PAGE->set_url('/local/erpsynch/sync_single_student.php', ['user_type' => $user_type, 'admno' => $admno, 'empno' => $empno]);
$PAGE->set_context($context);
$PAGE->set_title('Individual User Search & Sync - ERP Sync');
$PAGE->set_heading('Individual User Lookup & Sync Tool (Students & Staff)');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_single_student.php') . '</div>';

$manager = new sync_manager();

?>

<div class="container-fluid my-4">

    <!-- Header Banner -->
    <div class="p-4 mb-4 rounded shadow-sm erpsynch-bg-primary text-white">
        <h3 class="mb-1 text-white font-weight-bold">
            <i class="fa fa-search"></i> Individual User Lookup & Sync Tool (Students & Staff)
        </h3>
        <p class="mb-0 text-white-50">
            Check missing student or staff member account status across ERP and Moodle DB, and trigger one-by-one individual synchronization.
        </p>
    </div>

    <!-- Navigation Tabs -->
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-header bg-light">
            <ul class="nav nav-tabs card-header-tabs" id="lookupTabs">
                <li class="nav-item">
                    <a class="nav-link <?php echo ($user_type !== 'staff') ? 'active font-weight-bold text-primary' : ''; ?>" href="<?php echo new moodle_url('/local/erpsynch/sync_single_student.php', ['user_type' => 'student']); ?>">
                        <i class="fa fa-user-graduate"></i> 1. Student Lookup & Sync
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo ($user_type === 'staff') ? 'active font-weight-bold text-success' : ''; ?>" href="<?php echo new moodle_url('/local/erpsynch/sync_single_student.php', ['user_type' => 'staff']); ?>">
                        <i class="fa fa-chalkboard-teacher"></i> 2. Staff / Lecturer Lookup & Sync
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">

            <?php if ($user_type !== 'staff'): ?>
                <!-- 1. STUDENT SEARCH FORM -->
                <form method="get" action="<?php echo new moodle_url('/local/erpsynch/sync_single_student.php'); ?>">
                    <input type="hidden" name="user_type" value="student">
                    <div class="form-row align-items-center">
                        <div class="col-md-7 my-1">
                            <label class="sr-only" for="admno">Student Admission Number</label>
                            <div class="input-group input-group-lg">
                                <div class="input-group-prepend">
                                    <div class="input-group-text"><i class="fa fa-id-card"></i></div>
                                </div>
                                <input type="text" class="form-control" id="admno" name="admno" value="<?php echo s($admno); ?>" placeholder="Enter Student Admission / Reg No (e.g. 260413910)" required>
                            </div>
                        </div>
                        <div class="col-md-5 my-1 d-flex">
                            <button type="submit" name="action" value="check" class="btn btn-secondary btn-lg mr-2 font-weight-bold">
                                <i class="fa fa-search"></i> Check Student Status
                            </button>
                            <button type="submit" name="action" value="sync" class="btn erpsynch-btn-primary btn-lg font-weight-bold text-white">
                                <i class="fa fa-sync-alt"></i> Sync Student Now
                            </button>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <!-- 2. STAFF SEARCH FORM -->
                <form method="get" action="<?php echo new moodle_url('/local/erpsynch/sync_single_student.php'); ?>">
                    <input type="hidden" name="user_type" value="staff">
                    <div class="form-row align-items-center">
                        <div class="col-md-7 my-1">
                            <label class="sr-only" for="empno">Staff Employee Number</label>
                            <div class="input-group input-group-lg">
                                <div class="input-group-prepend">
                                    <div class="input-group-text"><i class="fa fa-id-badge"></i></div>
                                </div>
                                <input type="text" class="form-control" id="empno" name="empno" value="<?php echo s($empno); ?>" placeholder="Enter Staff Employee Number / Staff ID (e.g. EMP1024)" required>
                            </div>
                        </div>
                        <div class="col-md-5 my-1 d-flex">
                            <button type="submit" name="action" value="check" class="btn btn-secondary btn-lg mr-2 font-weight-bold">
                                <i class="fa fa-search"></i> Check Staff Status
                            </button>
                            <button type="submit" name="action" value="sync" class="btn btn-success btn-lg font-weight-bold text-white">
                                <i class="fa fa-sync-alt"></i> Sync Staff Member Now
                            </button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>

        </div>
    </div>

    <!-- STUDENT RESULTS SECTION -->
    <?php if ($user_type !== 'staff' && !empty($admno)): ?>
        <?php if ($action === 'sync'): ?>
            <?php $sync_res = $manager->sync_single_student($admno); ?>

            <?php if ($sync_res['success']): ?>
                <div class="alert alert-success shadow-sm p-4 mb-4" role="alert">
                    <h5 class="alert-heading font-weight-bold">
                        <i class="fa fa-check-circle fa-lg text-success mr-2"></i> Individual Student Synchronization Successful!
                    </h5>
                    <p class="lead mb-1"><?php echo s($sync_res['message']); ?></p>
                    <hr>
                    <div class="row">
                        <div class="col-md-4"><strong>Moodle User ID:</strong> <?php echo (int)$sync_res['user_id']; ?></div>
                        <div class="col-md-4"><strong>Username & Password:</strong> <code><?php echo s($sync_res['username']); ?></code></div>
                        <div class="col-md-4"><strong>Full Name:</strong> <?php echo s($sync_res['fullname']); ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-danger shadow-sm p-4 mb-4" role="alert">
                    <h5 class="alert-heading font-weight-bold">
                        <i class="fa fa-times-circle fa-lg text-danger mr-2"></i> Synchronization Failed
                    </h5>
                    <p class="mb-0"><?php echo s($sync_res['message']); ?></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php $status = $manager->check_student_status($admno); ?>
        <div class="row">
            <!-- ERP Student Record Card -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm h-100 border-top-info">
                    <div class="card-header bg-info text-white font-weight-bold">
                        <i class="fa fa-cloud"></i> ERP REST API Record Status
                    </div>
                    <div class="card-body">
                        <?php if ($status['in_erp']): ?>
                            <?php $erp = $status['erp_student']; ?>
                            <div class="alert alert-success font-weight-bold py-2 px-3">
                                <i class="fa fa-check"></i> Record Found on ERP API
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Admission / Reg No:</strong></span>
                                    <code><?php echo s($erp->admissionNo ?? $erp->refNo ?? $erp->admNo ?? $erp->usercode ?? 'N/A'); ?></code>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Full Name:</strong></span>
                                    <span><?php echo s($erp->fullName ?? $erp->name ?? $erp->names ?? 'N/A'); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Email Address:</strong></span>
                                    <span><?php echo s($erp->email ?? $erp->studentEmail ?? 'N/A'); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>National ID / Passport:</strong></span>
                                    <span><?php echo s($erp->idNumber ?? $erp->nationalId ?? 'N/A'); ?></span>
                                </li>
                            </ul>
                        <?php else: ?>
                            <div class="alert alert-warning font-weight-bold py-2 px-3 mb-0">
                                <i class="fa fa-exclamation-triangle"></i> Not Found on ERP API
                            </div>
                            <p class="text-muted mt-3 mb-0 small">
                                Admission number <code><?php echo s($admno); ?></code> was not returned by the ERP REST API endpoint.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Moodle Student Account Card -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm h-100 border-top-primary">
                    <div class="card-header erpsynch-bg-primary text-white font-weight-bold">
                        <i class="fa fa-database"></i> Moodle Database Account Status
                    </div>
                    <div class="card-body">
                        <?php if ($status['in_moodle']): ?>
                            <?php $muser = $status['moodle_user']; ?>
                            <div class="alert alert-success font-weight-bold py-2 px-3">
                                <i class="fa fa-user-check"></i> Moodle Account Active (ID: <?php echo (int)$muser->id; ?>)
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Username:</strong></span>
                                    <code><?php echo s($muser->username); ?></code>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Full Name:</strong></span>
                                    <span><?php echo s(fullname($muser)); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Email Address:</strong></span>
                                    <span><?php echo s($muser->email); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>ID Number:</strong></span>
                                    <span><?php echo s($muser->idnumber ?: 'N/A'); ?></span>
                                </li>
                            </ul>
                        <?php else: ?>
                            <div class="alert alert-danger font-weight-bold py-2 px-3 mb-3">
                                <i class="fa fa-user-times"></i> Not Found in Moodle Database
                            </div>
                            <p class="text-muted small">
                                Student account <code><?php echo s($admno); ?></code> does not exist in Moodle.
                            </p>
                            <?php if ($status['in_erp']): ?>
                                <a href="<?php echo new moodle_url('/local/erpsynch/sync_single_student.php', ['user_type' => 'student', 'admno' => $admno, 'action' => 'sync']); ?>" class="btn erpsynch-btn-primary btn-block text-white font-weight-bold mt-3">
                                    <i class="fa fa-user-plus"></i> Create & Sync This Student Now
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- STAFF RESULTS SECTION -->
    <?php if ($user_type === 'staff' && !empty($empno)): ?>
        <?php if ($action === 'sync'): ?>
            <?php $sync_res = $manager->sync_single_staff($empno); ?>

            <?php if ($sync_res['success']): ?>
                <div class="alert alert-success shadow-sm p-4 mb-4" role="alert">
                    <h5 class="alert-heading font-weight-bold">
                        <i class="fa fa-check-circle fa-lg text-success mr-2"></i> Individual Staff Synchronization Successful!
                    </h5>
                    <p class="lead mb-1"><?php echo s($sync_res['message']); ?></p>
                    <hr>
                    <div class="row">
                        <div class="col-md-4"><strong>Moodle User ID:</strong> <?php echo (int)$sync_res['user_id']; ?></div>
                        <div class="col-md-4"><strong>Username:</strong> <code><?php echo s($sync_res['username']); ?></code></div>
                        <div class="col-md-4"><strong>Full Name:</strong> <?php echo s($sync_res['fullname']); ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-danger shadow-sm p-4 mb-4" role="alert">
                    <h5 class="alert-heading font-weight-bold">
                        <i class="fa fa-times-circle fa-lg text-danger mr-2"></i> Staff Synchronization Failed
                    </h5>
                    <p class="mb-0"><?php echo s($sync_res['message']); ?></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php $status = $manager->check_staff_status($empno); ?>
        <div class="row">
            <!-- ERP Staff Record Card -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm h-100 border-top-info">
                    <div class="card-header bg-info text-white font-weight-bold">
                        <i class="fa fa-cloud"></i> ERP REST API Staff Record Status
                    </div>
                    <div class="card-body">
                        <?php if ($status['in_erp']): ?>
                            <?php $erp = $status['erp_staff']; ?>
                            <div class="alert alert-success font-weight-bold py-2 px-3">
                                <i class="fa fa-check"></i> Staff Record Found on ERP API
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Employee No / Staff ID:</strong></span>
                                    <code><?php echo s($erp->employeeNo ?? $erp->staffNo ?? $erp->refNo ?? $erp->usercode ?? 'N/A'); ?></code>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Full Name:</strong></span>
                                    <span><?php echo s($erp->fullName ?? $erp->name ?? $erp->names ?? 'N/A'); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Email Address:</strong></span>
                                    <span><?php echo s($erp->email ?? $erp->staffEmail ?? 'N/A'); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>National ID Number:</strong></span>
                                    <span><?php echo s($erp->idNumber ?? $erp->nationalId ?? 'N/A'); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Department:</strong></span>
                                    <span><?php echo s($erp->department ?? 'N/A'); ?></span>
                                </li>
                            </ul>
                        <?php else: ?>
                            <div class="alert alert-warning font-weight-bold py-2 px-3 mb-0">
                                <i class="fa fa-exclamation-triangle"></i> Not Found on ERP API
                            </div>
                            <p class="text-muted mt-3 mb-0 small">
                                Employee number <code><?php echo s($empno); ?></code> was not returned by the ERP REST API endpoint.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Moodle Staff Account Card -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm h-100 border-top-success">
                    <div class="card-header bg-success text-white font-weight-bold">
                        <i class="fa fa-database"></i> Moodle Database Staff Account Status
                    </div>
                    <div class="card-body">
                        <?php if ($status['in_moodle']): ?>
                            <?php $muser = $status['moodle_user']; ?>
                            <div class="alert alert-success font-weight-bold py-2 px-3">
                                <i class="fa fa-user-check"></i> Moodle Staff Account Active (ID: <?php echo (int)$muser->id; ?>)
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Username:</strong></span>
                                    <code><?php echo s($muser->username); ?></code>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Full Name:</strong></span>
                                    <span><?php echo s(fullname($muser)); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>Email Address:</strong></span>
                                    <span><?php echo s($muser->email); ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span><strong>ID Number (National ID):</strong></span>
                                    <span><?php echo s($muser->idnumber ?: 'N/A'); ?></span>
                                </li>
                            </ul>
                        <?php else: ?>
                            <div class="alert alert-danger font-weight-bold py-2 px-3 mb-3">
                                <i class="fa fa-user-times"></i> Not Found in Moodle Database
                            </div>
                            <p class="text-muted small">
                                Staff account <code><?php echo s($empno); ?></code> does not exist in Moodle.
                            </p>
                            <?php if ($status['in_erp']): ?>
                                <a href="<?php echo new moodle_url('/local/erpsynch/sync_single_student.php', ['user_type' => 'staff', 'empno' => $empno, 'action' => 'sync']); ?>" class="btn btn-success btn-block text-white font-weight-bold mt-3">
                                    <i class="fa fa-user-plus"></i> Create & Sync This Staff Member Now
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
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

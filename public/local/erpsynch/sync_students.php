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
 * Student Synchronization Trigger Page.
 * Supports bulk account creation and student email address updates from ERP REST API.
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

$action = optional_param('action', '', PARAM_ALPHANUMEXT);
if (empty($action)) {
    $action = optional_param('action', '', PARAM_RAW);
}

if (!empty($action)) {
    \core_php_time_limit::raise(600);
    if (function_exists('raise_memory_limit')) {
        raise_memory_limit(MEMORY_EXTRA);
    }
}

$PAGE->set_url('/local/erpsynch/sync_students.php', ['action' => $action]);
$PAGE->set_context($context);
$PAGE->set_title('Student Synchronization - ERP Sync');
$PAGE->set_heading('Student Accounts & Email Address Synchronization');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_students.php') . '</div>';

$manager = new sync_manager();

?>

<div class="container-fluid my-4">

    <!-- Header Banner -->
    <div class="p-4 mb-4 rounded shadow-sm erpsynch-bg-primary text-white">
        <h3 class="mb-1 text-white font-weight-bold">
            <i class="fa fa-user-graduate"></i> Student Synchronization Portal
        </h3>
        <p class="mb-0 text-white-50">
            Create student accounts from ERP or update existing student email addresses to match live ERP records.
        </p>
    </div>

    <!-- Action Bar -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h5 class="font-weight-bold text-dark mb-1"><i class="fa fa-cogs"></i> Choose Action</h5>
                <p class="text-muted mb-0 small">Execute full account synchronization or update student email addresses.</p>
            </div>
            <div class="mt-2 mt-md-0">
                <a href="<?php echo new moodle_url('/local/erpsynch/sync_students.php', ['action' => 'sync']); ?>" class="btn erpsynch-btn-primary btn-lg font-weight-bold mr-2 text-white shadow-sm">
                    <i class="fa fa-user-plus"></i> Bulk Sync All Student Accounts
                </a>
                <a href="<?php echo new moodle_url('/local/erpsynch/sync_students.php', ['action' => 'update_emails']); ?>" class="btn btn-info btn-lg font-weight-bold text-white shadow-sm">
                    <i class="fa fa-envelope"></i> Update Student Emails from ERP
                </a>
            </div>
        </div>
    </div>

    <!-- Execution Results -->
    <?php if ($action === 'sync'): ?>
        <?php
        try {
            $result = $manager->sync_students();
        } catch (Throwable $e) {
            $result = [
                'success'        => false,
                'count'          => 0,
                'failed_count'   => 0,
                'failed_records' => [],
                'message'        => 'Student Account Sync Exception: ' . $e->getMessage(),
            ];
        }
        ?>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <?php if ($result['success']): ?>
                    <div class="alert alert-success shadow-sm p-4" role="alert">
                        <h4 class="alert-heading font-weight-bold mb-2">
                            <i class="fa fa-check-circle text-success"></i> Student Synchronization Completed!
                        </h4>
                        <p class="lead mb-2"><?php echo s($result['message']); ?></p>
                        <hr>
                        <div class="row text-center mt-3">
                            <div class="col-md-6 mb-2">
                                <div class="p-3 bg-light rounded border border-success">
                                    <small class="text-muted d-block font-weight-bold">PROCESSED / CREATED ACCOUNTS</small>
                                    <h3 class="mb-0 text-success font-weight-bold"><?php echo (int)$result['count']; ?></h3>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="p-3 bg-light rounded border border-danger">
                                    <small class="text-muted d-block font-weight-bold">SKIPPED / DATA ISSUE RECORDS</small>
                                    <h3 class="mb-0 text-danger font-weight-bold"><?php echo (int)$result['failed_count']; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger shadow-sm p-4" role="alert">
                        <h4 class="alert-heading font-weight-bold mb-2">
                            <i class="fa fa-times-circle text-danger"></i> Synchronization Failure
                        </h4>
                        <p class="mb-0"><?php echo s($result['message']); ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($result['failed_records'])): ?>
                    <?php echo helper::render_failed_records_table($result['failed_records']); ?>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($action === 'update_emails' || $action === 'updateemails'): ?>
        <?php
        try {
            $result = $manager->update_student_emails();
        } catch (Throwable $e) {
            $result = [
                'success'         => false,
                'erp_total'       => 0,
                'matched_users'   => 0,
                'updated_count'   => 0,
                'unchanged_count' => 0,
                'skipped_count'   => 0,
                'failed_count'    => 0,
                'failed_records'  => [],
                'message'         => 'Student Email Update Exception: ' . $e->getMessage(),
            ];
        }
        ?>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <?php if ($result['success']): ?>
                    <div class="alert alert-success shadow-sm p-4" role="alert">
                        <h4 class="alert-heading font-weight-bold mb-2">
                            <i class="fa fa-envelope-open-text text-success"></i> Student Email Update Task Complete!
                        </h4>
                        <p class="lead mb-2"><?php echo s($result['message']); ?></p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger shadow-sm p-4" role="alert">
                        <h4 class="alert-heading font-weight-bold mb-2">
                            <i class="fa fa-times-circle text-danger"></i> Email Update Task Issue
                        </h4>
                        <p class="mb-0"><?php echo s($result['message']); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Diagnostic Stat Badges for Email Update -->
                <div class="row text-center my-3">
                    <div class="col-md-2 mb-2">
                        <div class="p-3 bg-light rounded border border-secondary">
                            <small class="text-muted d-block font-weight-bold">ERP CHECKED</small>
                            <h3 class="mb-0 text-secondary font-weight-bold"><?php echo (int)($result['erp_total'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <div class="p-3 bg-light rounded border border-primary">
                            <small class="text-muted d-block font-weight-bold">MOODLE MATCHED</small>
                            <h3 class="mb-0 text-primary font-weight-bold"><?php echo (int)($result['matched_users'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="p-3 bg-light rounded border border-success">
                            <small class="text-muted d-block font-weight-bold">EMAILS UPDATED</small>
                            <h3 class="mb-0 text-success font-weight-bold"><?php echo (int)($result['updated_count'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3 mb-2">
                        <div class="p-3 bg-light rounded border border-info">
                            <small class="text-muted d-block font-weight-bold">ALREADY MATCHING</small>
                            <h3 class="mb-0 text-info font-weight-bold"><?php echo (int)($result['unchanged_count'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="col-md-2 mb-2">
                        <div class="p-3 bg-light rounded border border-danger">
                            <small class="text-muted d-block font-weight-bold">DATA ISSUES</small>
                            <h3 class="mb-0 text-danger font-weight-bold"><?php echo (int)($result['failed_count'] ?? 0); ?></h3>
                        </div>
                    </div>
                </div>

                <?php if (!empty($result['failed_records'])): ?>
                    <?php echo helper::render_failed_records_table($result['failed_records']); ?>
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

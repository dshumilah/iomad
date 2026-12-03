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
 * Bulk User Password Reset Tool per Group (Students or Staff).
 * Resets existing Moodle accounts to their ERP default credentials:
 * - Students: Password reset to Admission Number
 * - Staff: Password reset to National ID Number
 * Requires Super-Admin defined password verification before execution.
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

$group               = optional_param('group', '', PARAM_ALPHANUMEXT);
$confirm             = optional_param('confirm', 0, PARAM_INT);
$superadmin_pass     = optional_param('superadmin_password', '', PARAM_RAW);

if (!empty($group) && $confirm) {
    \core_php_time_limit::raise(600);
    if (function_exists('raise_memory_limit')) {
        raise_memory_limit(MEMORY_EXTRA);
    }
}

$PAGE->set_url('/local/erpsynch/sync_reset_passwords.php', ['group' => $group]);
$PAGE->set_context($context);
$PAGE->set_title('Group Password Reset - ERP Sync');
$PAGE->set_heading('Bulk Password Reset Tool (Students & Staff)');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_reset_passwords.php') . '</div>';

$config  = get_config('local_erpsynch');
$manager = new sync_manager();

?>

<div class="container-fluid my-4">

    <!-- Header Banner -->
    <div class="p-4 mb-4 rounded shadow-sm erpsynch-bg-primary text-white">
        <h3 class="mb-1 text-white font-weight-bold">
            <i class="fa fa-key"></i> Bulk User Account Password Reset Tool
        </h3>
        <p class="mb-0 text-white-50">
            Reset Moodle user account passwords per group back to default ERP credentials even for existing Moodle users.
            Requires Super-Admin security password authorization.
        </p>
    </div>

    <!-- Group Action Selection Cards -->
    <div class="row mb-4">
        <!-- 1. Reset Students Group -->
        <div class="col-md-6 mb-3">
            <div class="card shadow-sm h-100 border-top-primary">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title font-weight-bold text-primary">
                        <i class="fa fa-user-graduate"></i> 1. Reset Student Account Passwords
                    </h5>
                    <p class="card-text text-muted flex-grow-1">
                        Resets all student passwords in Moodle to their <strong>Admission Number</strong> (e.g. <code>260413910</code>).
                    </p>
                    <?php if ($group === 'students' && !$confirm): ?>
                        <form method="post" action="<?php echo new moodle_url('/local/erpsynch/sync_reset_passwords.php'); ?>" class="alert alert-warning border-warning p-4 mt-3">
                            <input type="hidden" name="group" value="students">
                            <input type="hidden" name="confirm" value="1">

                            <div class="font-weight-bold text-dark mb-2">
                                <i class="fa fa-lock text-danger fa-lg mr-2"></i> SUPER-ADMIN SECURITY VERIFICATION
                            </div>
                            <p class="small text-muted mb-3">
                                Are you sure you want to reset ALL student account passwords to their Admission Number? Enter the Super-Admin security password to confirm execution.
                            </p>

                            <div class="form-group mb-3">
                                <label for="superadmin_password_student" class="font-weight-bold text-dark">
                                    Super-Admin Security Password:
                                </label>
                                <input type="password" name="superadmin_password" id="superadmin_password_student" class="form-control form-control-lg" placeholder="Enter Super-Admin Security Password..." required autocomplete="off">
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <button type="submit" class="btn btn-danger font-weight-bold text-white shadow-sm">
                                    <i class="fa fa-check-circle"></i> Authorize & Reset Student Passwords
                                </button>
                                <a href="<?php echo new moodle_url('/local/erpsynch/sync_reset_passwords.php'); ?>" class="btn btn-secondary font-weight-bold">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    <?php else: ?>
                        <a href="<?php echo new moodle_url('/local/erpsynch/sync_reset_passwords.php', ['group' => 'students']); ?>" class="btn btn-primary btn-block text-white mt-auto font-weight-bold">
                            <i class="fa fa-key"></i> Select Student Password Reset
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2. Reset Staff Group -->
        <div class="col-md-6 mb-3">
            <div class="card shadow-sm h-100 border-top-success">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title font-weight-bold text-success">
                        <i class="fa fa-chalkboard-teacher"></i> 2. Reset Staff Account Passwords
                    </h5>
                    <p class="card-text text-muted flex-grow-1">
                        Resets all staff/lecturer passwords in Moodle to their <strong>National ID Number</strong> (from ERP or Moodle DB).
                    </p>
                    <?php if ($group === 'staff' && !$confirm): ?>
                        <form method="post" action="<?php echo new moodle_url('/local/erpsynch/sync_reset_passwords.php'); ?>" class="alert alert-warning border-warning p-4 mt-3">
                            <input type="hidden" name="group" value="staff">
                            <input type="hidden" name="confirm" value="1">

                            <div class="font-weight-bold text-dark mb-2">
                                <i class="fa fa-lock text-danger fa-lg mr-2"></i> SUPER-ADMIN SECURITY VERIFICATION
                            </div>
                            <p class="small text-muted mb-3">
                                Are you sure you want to reset ALL staff account passwords to their National ID Number? Enter the Super-Admin security password to confirm execution.
                            </p>

                            <div class="form-group mb-3">
                                <label for="superadmin_password_staff" class="font-weight-bold text-dark">
                                    Super-Admin Security Password:
                                </label>
                                <input type="password" name="superadmin_password" id="superadmin_password_staff" class="form-control form-control-lg" placeholder="Enter Super-Admin Security Password..." required autocomplete="off">
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <button type="submit" class="btn btn-danger font-weight-bold text-white shadow-sm">
                                    <i class="fa fa-check-circle"></i> Authorize & Reset Staff Passwords
                                </button>
                                <a href="<?php echo new moodle_url('/local/erpsynch/sync_reset_passwords.php'); ?>" class="btn btn-secondary font-weight-bold">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    <?php else: ?>
                        <a href="<?php echo new moodle_url('/local/erpsynch/sync_reset_passwords.php', ['group' => 'staff']); ?>" class="btn btn-success btn-block text-white mt-auto font-weight-bold">
                            <i class="fa fa-key"></i> Select Staff Password Reset
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Execution Results -->
    <?php if (!empty($group) && $confirm): ?>
        <?php
        // Security Verification Check
        $secret = !empty($config->resetsecretpassword) ? $config->resetsecretpassword : 'ResetSecret@2026';
        $authorized = false;

        if (!empty($superadmin_pass)) {
            if ($superadmin_pass === $secret) {
                $authorized = true;
            } else if (function_exists('validate_internal_user_password') && validate_internal_user_password($USER, $superadmin_pass)) {
                $authorized = true;
            }
        }

        if (!$authorized):
        ?>
            <div class="alert alert-danger shadow-sm p-4 border-danger mb-4" role="alert">
                <h4 class="alert-heading font-weight-bold mb-2">
                    <i class="fa fa-shield-alt text-danger"></i> Security Verification Failed
                </h4>
                <p class="lead mb-0">
                    The Super-Admin security password provided was incorrect. Password reset execution for group <strong><?php echo s(ucfirst($group)); ?></strong> has been <strong>ABORTED</strong>.
                </p>
                <hr>
                <small class="text-muted">
                    To configure or change the Super-Admin security password, navigate to <a href="<?php echo new moodle_url('/admin/settings.php', ['section' => 'local_erpsynch']); ?>" class="alert-link">Site Administration -> ERP Synchronization Settings</a>.
                </small>
            </div>
        <?php else: ?>
            <?php
            try {
                $result = $manager->reset_group_passwords($group);
            } catch (Throwable $e) {
                $result = [
                    'success'        => false,
                    'reset_count'    => 0,
                    'skipped_count'  => 0,
                    'failed_count'   => 0,
                    'failed_records' => [],
                    'message'        => 'Password Reset Error: ' . $e->getMessage(),
                ];
            }
            ?>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <?php if ($result['success']): ?>
                        <div class="alert alert-success shadow-sm p-4" role="alert">
                            <h4 class="alert-heading font-weight-bold mb-2">
                                <i class="fa fa-check-circle text-success"></i> Bulk Password Reset Completed!
                            </h4>
                            <p class="lead mb-2"><?php echo s($result['message']); ?></p>
                            <hr>
                            <div class="row text-center mt-3">
                                <div class="col-md-4 mb-2">
                                    <div class="p-3 bg-light rounded border border-success">
                                        <small class="text-muted d-block font-weight-bold">PASSWORDS RESET</small>
                                        <h3 class="mb-0 text-success font-weight-bold"><?php echo (int)($result['reset_count'] ?? 0); ?></h3>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-2">
                                    <div class="p-3 bg-light rounded border border-warning">
                                        <small class="text-muted d-block font-weight-bold">SKIPPED ACCOUNTS</small>
                                        <h3 class="mb-0 text-warning font-weight-bold"><?php echo (int)($result['skipped_count'] ?? 0); ?></h3>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-2">
                                    <div class="p-3 bg-light rounded border border-danger">
                                        <small class="text-muted d-block font-weight-bold">FAILED RECORDS</small>
                                        <h3 class="mb-0 text-danger font-weight-bold"><?php echo (int)($result['failed_count'] ?? 0); ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger shadow-sm p-4" role="alert">
                            <h4 class="alert-heading font-weight-bold mb-2">
                                <i class="fa fa-times-circle text-danger"></i> Password Reset Failure
                            </h4>
                            <p class="mb-0"><?php echo s($result['message']); ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($result['failed_records'])): ?>
                        <?php echo helper::render_failed_records_table($result['failed_records']); ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="mt-4">
        <a href="<?php echo new moodle_url('/local/erpsynch/index.php'); ?>" class="btn btn-outline-secondary">
            <i class="fa fa-arrow-left"></i> Return to ERP Control Panel
        </a>
    </div>

</div>

<?php
echo $OUTPUT->footer();

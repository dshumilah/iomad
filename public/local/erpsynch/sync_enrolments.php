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
 * Bulk Student Enrolment Synchronization Trigger Page.
 * Features administrative confirmation prompt noting "no policy check applies".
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

$confirm = optional_param('confirm', 0, PARAM_INT);

$PAGE->set_url('/local/erpsynch/sync_enrolments.php', ['confirm' => $confirm]);
$PAGE->set_context($context);
$PAGE->set_title('Bulk Enrolment Synchronization - ERP Sync');
$PAGE->set_heading('Bulk Student Enrolment Synchronization');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_enrolments.php') . '</div>';

$manager = new sync_manager();

?>

<div class="container-fluid my-4">

    <!-- Header Banner -->
    <div class="p-4 mb-4 rounded shadow-sm erpsynch-bg-primary text-white">
        <h3 class="mb-1 text-white font-weight-bold">
            <i class="fa fa-user-check"></i> Bulk Student Enrolment Synchronization
        </h3>
        <p class="mb-0 text-white-50">
            Automatically enrol students into Moodle courses matching their live registered units for the active academic session.
        </p>
    </div>

    <?php if ($confirm !== 1): ?>
        <!-- User Confirmation Prompt Card -->
        <div class="card shadow-lg border-warning mb-4">
            <div class="card-header bg-warning text-dark font-weight-bold py-3">
                <h4 class="mb-0 font-weight-bold">
                    <i class="fa fa-exclamation-triangle"></i> Confirmation Required for Bulk Enrolment Sync
                </h4>
            </div>
            <div class="card-body p-4">
                <p class="lead">
                    You are about to trigger administrative <strong>Bulk Student Enrolment Synchronization</strong> for the active session.
                </p>
                <div class="alert alert-warning shadow-sm border-left-warning" role="alert">
                    <h5 class="alert-heading font-weight-bold"><i class="fa fa-info-circle"></i> Policy Notice</h5>
                    <p class="mb-0">
                        Proceeding with bulk synchronization will automatically enrol all students into their respective course units as per their live registered units on the ERP system for the current academic session.
                        <br>
                        <strong>Note: No policy check or restriction rules apply during administrative bulk synchronization.</strong>
                    </p>
                </div>

                <div class="mt-4 text-center">
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_enrolments.php', ['confirm' => 1]); ?>" class="btn btn-warning btn-lg px-5 py-3 font-weight-bold text-dark shadow mr-3">
                        <i class="fa fa-check-circle"></i> Confirm & Run Bulk Enrolment Sync
                    </a>
                    <a href="<?php echo new moodle_url('/local/erpsynch/index.php'); ?>" class="btn btn-secondary btn-lg px-4 py-3 font-weight-bold">
                        <i class="fa fa-times"></i> Cancel & Return
                    </a>
                </div>
            </div>
        </div>

    <?php else: ?>

        <!-- Execution & Summary Card -->
        <?php
        $result = $manager->sync_bulk_enrolments();
        ?>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <?php if ($result['success']): ?>
                    <div class="alert alert-success shadow-sm p-4" role="alert">
                        <h4 class="alert-heading font-weight-bold mb-2">
                            <i class="fa fa-check-circle text-success"></i> Bulk Enrolment Synchronization Completed!
                        </h4>
                        <p class="lead mb-2"><?php echo s($result['message']); ?></p>
                        <hr>
                        <div class="row text-center mt-3">
                            <div class="col-md-6 mb-2">
                                <div class="p-3 bg-light rounded border">
                                    <small class="text-muted d-block font-weight-bold">Total Student-Unit Enrolments Processed</small>
                                    <h3 class="mb-0 text-success font-weight-bold"><?php echo (int)$result['enrolled_count']; ?></h3>
                                </div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="p-3 bg-light rounded border">
                                    <small class="text-muted d-block font-weight-bold">Sync Method / Strategy</small>
                                    <h5 class="mb-0 text-dark font-weight-bold"><?php echo s($result['strategy_used'] ?? 'Bulk Feed'); ?></h5>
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

                <div class="mt-4">
                    <a href="<?php echo new moodle_url('/local/erpsynch/index.php'); ?>" class="btn erpsynch-btn-primary font-weight-bold px-4">
                        <i class="fa fa-arrow-left"></i> Return to ERP Control Panel
                    </a>
                </div>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php
echo $OUTPUT->footer();

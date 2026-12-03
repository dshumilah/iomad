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
 * Student Self-Service Registered Unit Enrolment Portal.
 * Allows logged-in students to sync their active ERP registered units into Moodle courses.
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_erpsynch\sync_manager;
use local_erpsynch\helper;

require_login();
$context = context_system::instance();

$PAGE->set_url('/local/erpsynch/self_enrol.php');
$PAGE->set_context($context);

$page_title   = get_string_manager()->string_exists('self_enrol_title', 'local_erpsynch') ?
    get_string('self_enrol_title', 'local_erpsynch') : 'Student Self-Service Unit Enrolment';
$page_heading = get_string_manager()->string_exists('self_enrol_heading', 'local_erpsynch') ?
    get_string('self_enrol_heading', 'local_erpsynch') : 'Sync My Registered Units';

$PAGE->set_title($page_title);
$PAGE->set_heading($page_heading);

$action = optional_param('action', '', PARAM_ALPHA);

echo $OUTPUT->header();
echo helper::get_theme_css();

?>

<div class="container my-4">
    <div class="card shadow-sm border-0">
        <div class="card-header erpsynch-bg-primary py-3">
            <h4 class="mb-0 text-white font-weight-bold">
                <i class="fa fa-graduation-cap"></i> Sync My Active Registered Units
            </h4>
        </div>
        <div class="card-body p-4">
            <p class="lead">
                Hello, <strong><?php echo s(fullname($USER)); ?></strong>! (Admission / Reg No: <code><?php echo s($USER->username); ?></code>)
            </p>
            <p class="text-muted">
                Click the button below to fetch your registered course units for the active academic session directly from the ERP system and automatically gain access to your Moodle course spaces.
            </p>

            <?php if ($action === 'sync'): ?>
                <?php
                $manager = new sync_manager();
                $result  = $manager->sync_student_self_enrolment((int)$USER->id);
                ?>

                <?php if ($result['success']): ?>
                    <div class="alert alert-success shadow-sm my-4" role="alert">
                        <h5 class="alert-heading"><i class="fa fa-check-circle"></i> Enrolment Synchronization Successful!</h5>
                        <p class="mb-0"><?php echo s($result['message']); ?></p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger shadow-sm my-4" role="alert">
                        <h5 class="alert-heading"><i class="fa fa-exclamation-circle"></i> Enrolment Sync Issue</h5>
                        <p class="mb-0"><?php echo s($result['message']); ?></p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="mt-4 text-center">
                <a href="<?php echo new moodle_url('/local/erpsynch/self_enrol.php', ['action' => 'sync']); ?>" class="btn erpsynch-btn-primary btn-lg px-5 font-weight-bold shadow-sm">
                    <i class="fa fa-sync-alt"></i> Sync My Registered Units Now
                </a>
            </div>
        </div>
        <div class="card-footer bg-light text-center text-muted py-3">
            <small>Registered units are verified live against your institution's ERP record for the current session.</small>
        </div>
    </div>
</div>

<?php
echo $OUTPUT->footer();

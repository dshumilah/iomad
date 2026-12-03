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
 * Trigger page for Staff / Lecturer Account Synchronization ONLY.
 * Supports fault-tolerant skip-on-error queue processing and renders failed records list.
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

$PAGE->set_url('/local/erpsynch/sync_staff.php');
$PAGE->set_context($context);
$PAGE->set_title('Synchronize Staff - ERP Sync');
$PAGE->set_heading('Staff / Lecturer Account Synchronization');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_staff.php') . '</div>';

echo '<div class="container-fluid my-4">';
echo '<h4><i class="fa fa-chalkboard-teacher text-success"></i> Synchronizing Staff / Lecturer Accounts from ERP REST API...</h4>';

$manager = new sync_manager();
$result  = $manager->sync_staff();

if ($result['success']) {
    $failed_count = (int)($result['failed_count'] ?? 0);

    echo '<div class="alert alert-' . ($failed_count > 0 ? 'warning' : 'success') . ' shadow-sm mt-3" role="alert">';
    echo '<h5 class="alert-heading"><i class="fa fa-' . ($failed_count > 0 ? 'exclamation-triangle' : 'check-circle') . '"></i> Staff Synchronization Completed!</h5>';
    echo '<p>' . s($result['message']) . '</p>';
    echo '<ul>';
    echo '<li><strong>Staff Accounts Successfully Created/Processed:</strong> ' . (int)($result['count'] ?? 0) . '</li>';
    echo '<li><strong>Skipped / Failed Records:</strong> ' . $failed_count . '</li>';
    echo '<li><strong>Credentials Policy:</strong> Username = Employee Number (lowercase), Password = National ID Number</li>';
    echo '</ul>';
    echo '</div>';

    // Render Table of Skipped / Failed Records if any exist
    if (!empty($result['failed_records'])) {
        echo helper::render_failed_records_table($result['failed_records']);
    }
} else {
    echo '<div class="alert alert-danger shadow-sm mt-3" role="alert">';
    echo '<h5 class="alert-heading"><i class="fa fa-times-circle"></i> Staff Synchronization Failed</h5>';
    echo '<p>' . s($result['message']) . '</p>';
    echo '</div>';
}

echo '<div class="mt-4">';
echo '<a href="' . new moodle_url('/local/erpsynch/index.php') . '" class="btn erpsynch-btn-primary"><i class="fa fa-arrow-left"></i> Return to ERP Control Panel</a>';
echo '</div>';
echo '</div>';

echo $OUTPUT->footer();

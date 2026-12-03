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
 * Trigger page for User Synchronization (Students & Staff).
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_erpsynch\sync_manager;

require_login();
$context = context_system::instance();
require_capability('local/erpsynch:manage', $context);

$PAGE->set_url('/local/erpsynch/sync_users.php');
$PAGE->set_context($context);
$PAGE->set_title('Synchronize Users - ERP Sync');
$PAGE->set_heading('User Synchronization (Students & Staff)');

echo $OUTPUT->header();

echo '<div class="container-fluid my-4">';
echo '<h4><i class="fa fa-users"></i> Synchronizing Users from ERP REST API...</h4>';

$manager = new sync_manager();
$result  = $manager->sync_users();

if ($result['success']) {
    echo '<div class="alert alert-success shadow-sm mt-3" role="alert">';
    echo '<h5 class="alert-heading"><i class="fa fa-check-circle"></i> Synchronization Completed Successfully!</h5>';
    echo '<p>' . s($result['message']) . '</p>';
    echo '<ul>';
    echo '<li><strong>Students Processed/Created:</strong> ' . (int)($result['created_students'] ?? 0) . ' (Username & Password = Admission No)</li>';
    echo '<li><strong>Staff Processed/Created:</strong> ' . (int)($result['created_staff'] ?? 0) . ' (Username = Employee No, Password = ID No)</li>';
    echo '</ul>';
    echo '</div>';
} else {
    echo '<div class="alert alert-danger shadow-sm mt-3" role="alert">';
    echo '<h5 class="alert-heading"><i class="fa fa-times-circle"></i> Synchronization Failed</h5>';
    echo '<p>' . s($result['message']) . '</p>';
    echo '</div>';
}

echo '<div class="mt-4">';
echo '<a href="' . new moodle_url('/local/erpsynch/index.php') . '" class="btn btn-primary"><i class="fa fa-arrow-left"></i> Return to ERP Control Panel</a>';
echo '</div>';
echo '</div>';

echo $OUTPUT->footer();

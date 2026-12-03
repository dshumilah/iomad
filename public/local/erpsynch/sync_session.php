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
 * Trigger page for Active Session Category Creation ONLY.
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

$PAGE->set_url('/local/erpsynch/sync_session.php');
$PAGE->set_context($context);
$PAGE->set_title('Create Session Category - ERP Sync');
$PAGE->set_heading('Active Session Category Creation');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_session.php') . '</div>';

echo '<div class="container-fluid my-4">';
echo '<h4><i class="fa fa-calendar-alt text-info"></i> Fetching Active Session & Creating Moodle Course Category...</h4>';

$manager = new sync_manager();
$result  = $manager->sync_active_session();

if ($result['success']) {
    echo '<div class="alert alert-success shadow-sm mt-3" role="alert">';
    echo '<h5 class="alert-heading"><i class="fa fa-check-circle"></i> Active Session Category Confirmed!</h5>';
    echo '<p>' . s($result['message']) . '</p>';
    echo '<ul>';
    $s_name = $result['session_name'] ?? $result['programme_name'] ?? 'N/A';
    $s_code = $result['session_code'] ?? $result['programme_code'] ?? 'N/A';
    echo '<li><strong>Academic Session Name:</strong> ' . s($s_name) . '</li>';
    echo '<li><strong>Session Code / ID:</strong> ' . s($s_code) . '</li>';
    echo '<li><strong>Moodle Course Category ID:</strong> ' . (int)$result['category_id'] . '</li>';
    echo '</ul>';
    echo '</div>';
} else {
    echo '<div class="alert alert-danger shadow-sm mt-3" role="alert">';
    echo '<h5 class="alert-heading"><i class="fa fa-times-circle"></i> Active Session Category Creation Failed</h5>';
    echo '<p>' . s($result['message']) . '</p>';
    echo '</div>';
}

echo '<div class="mt-4">';
echo '<a href="' . new moodle_url('/local/erpsynch/index.php') . '" class="btn erpsynch-btn-primary"><i class="fa fa-arrow-left"></i> Return to ERP Control Panel</a>';
echo '</div>';
echo '</div>';

echo $OUTPUT->footer();

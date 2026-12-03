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
 * Trigger page for Active Registered Course Mapping ONLY.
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

$PAGE->set_url('/local/erpsynch/sync_courses.php');
$PAGE->set_context($context);
$PAGE->set_title('Map Active Courses - ERP Sync');
$PAGE->set_heading('Active Registered Course Mapping');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_courses.php') . '</div>';

echo '<div class="container-fluid my-4">';
echo '<h4><i class="fa fa-book-open text-secondary"></i> Mapping Active Registered Courses under Session Category...</h4>';

$manager = new sync_manager();
$result  = $manager->map_active_courses();

if ($result['success']) {
    echo '<div class="alert alert-success shadow-sm mt-3" role="alert">';
    echo '<h5 class="alert-heading"><i class="fa fa-check-circle"></i> Course Mapping Completed!</h5>';
    echo '<p>' . s($result['message']) . '</p>';
    $cat_ids = !empty($result['category_ids']) ? implode(', ', $result['category_ids']) : ($result['category_id'] ?? 'N/A');
    $cat_names = $result['categories_summary'] ?? 'N/A';
    echo '<li><strong>Target Session Category ID(s):</strong> ' . s($cat_ids) . '</li>';
    echo '<li><strong>Session Category Name(s):</strong> ' . s($cat_names) . '</li>';
    echo '<li><strong>Courses Created/Mapped:</strong> ' . (int)($result['created_courses'] ?? 0) . '</li>';
    echo '</ul>';
    echo '</div>';
} else {
    echo '<div class="alert alert-danger shadow-sm mt-3" role="alert">';
    echo '<h5 class="alert-heading"><i class="fa fa-times-circle"></i> Course Mapping Failed</h5>';
    echo '<p>' . s($result['message']) . '</p>';
    echo '</div>';
}

echo '<div class="mt-4">';
echo '<a href="' . new moodle_url('/local/erpsynch/index.php') . '" class="btn erpsynch-btn-primary"><i class="fa fa-arrow-left"></i> Return to ERP Control Panel</a>';
echo '</div>';
echo '</div>';

echo $OUTPUT->footer();

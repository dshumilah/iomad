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
 * Endpoint tool for purging/deleting course resources and activities
 * for a specific single course / unit OR an entire course category.
 * Requires security password confirmation before execution.
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_erpsynch\helper;

require_login();
$context = context_system::instance();
require_capability('local/erpsynch:manage', $context);

$action            = optional_param('action', '', PARAM_ALPHANUMEXT);
$target_course_id  = optional_param('courseid', 0, PARAM_INT);
$target_category_id= optional_param('categoryid', 0, PARAM_INT);
$deletion_pass     = optional_param('deletion_password', '', PARAM_RAW);

if (!empty($action) && !empty($deletion_pass)) {
    \core_php_time_limit::raise(600);
    if (function_exists('raise_memory_limit')) {
        raise_memory_limit(MEMORY_EXTRA);
    }
}

$PAGE->set_url('/local/erpsynch/sync_delete_resources.php');
$PAGE->set_context($context);
$PAGE->set_title('Delete Course Resources - ERP Sync');
$PAGE->set_heading('Course Resource Deletion & Content Purge Endpoint');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_delete_resources.php') . '</div>';

$config     = get_config('local_erpsynch');
$categories = $DB->get_records('course_categories', null, 'name ASC', 'id, name, idnumber, coursecount');
$courses    = $DB->get_records('course', ['visible' => 1], 'shortname ASC', 'id, fullname, shortname, category', 0, 500);

?>

<div class="container-fluid my-4">

    <!-- Header Banner -->
    <div class="p-4 mb-4 rounded shadow-sm bg-danger text-white">
        <h3 class="mb-1 text-white font-weight-bold">
            <i class="fa fa-trash-alt"></i> Course Content & Resource Deletion Endpoint
        </h3>
        <p class="mb-0 text-white-50">
            Purge course activities, files, assignments, and topics for a single subject unit or an entire course category.
            Requires security password authorization before execution.
        </p>
    </div>

    <!-- Action Selection Grid -->
    <div class="row mb-4">
        <!-- 1. Single Course Resource Deletion -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100 border-top-danger">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title font-weight-bold text-danger">
                        <i class="fa fa-file-excel"></i> 1. Purge Resources for Single Subject / Unit
                    </h5>
                    <p class="card-text text-muted">
                        Select a single course unit to delete all uploaded files, assignments, quizzes, and resources while preserving the main course shell.
                    </p>

                    <form method="post" action="<?php echo new moodle_url('/local/erpsynch/sync_delete_resources.php'); ?>" class="mt-auto">
                        <input type="hidden" name="action" value="delete_course">

                        <div class="form-group mb-3">
                            <label for="single_category_filter" class="font-weight-bold text-dark">Step 1: Select Course Category First:</label>
                            <select id="single_category_filter" class="form-control" required>
                                <option value="">-- Choose Course Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int)$cat->id; ?>">
                                        <?php echo s($cat->name); ?> [Code: <?php echo s($cat->idnumber); ?>] (<?php echo (int)$cat->coursecount; ?> courses)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label for="courseid" class="font-weight-bold text-dark">Step 2: Select Subject / Course Unit to Purge:</label>
                            <select name="courseid" id="courseid" class="form-control" required disabled>
                                <option value="">-- Choose Category First --</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?php echo (int)$c->id; ?>" data-category="<?php echo (int)$c->category; ?>">
                                        <?php echo s($c->shortname); ?> - <?php echo s($c->fullname); ?> (ID: <?php echo (int)$c->id; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label for="del_pass_course" class="font-weight-bold text-dark">
                                <i class="fa fa-lock text-danger"></i> Deletion Confirmation Password:
                            </label>
                            <input type="password" name="deletion_password" id="del_pass_course" class="form-control" placeholder="Enter Deletion Security Password..." required autocomplete="off">
                        </div>

                        <button type="submit" class="btn btn-danger btn-block font-weight-bold shadow-sm" onclick="return confirm('Are you sure you want to purge all resources for this course unit?');">
                            <i class="fa fa-trash"></i> Purge Single Course Resources
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- 2. Category-Wide Resource Deletion -->
        <div class="col-md-6 mb-4">
            <div class="card shadow-sm h-100 border-top-dark">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title font-weight-bold text-dark">
                        <i class="fa fa-folder-minus"></i> 2. Purge Resources Category-Wide
                    </h5>
                    <p class="card-text text-muted">
                        Select a course category (e.g. <code>Term 3 2025/2026</code>) to purge resources across ALL courses under that category.
                    </p>

                    <form method="post" action="<?php echo new moodle_url('/local/erpsynch/sync_delete_resources.php'); ?>" class="mt-auto">
                        <input type="hidden" name="action" value="delete_category">

                        <div class="form-group mb-3">
                            <label for="categoryid" class="font-weight-bold text-dark">Select Target Course Category:</label>
                            <select name="categoryid" id="categoryid" class="form-control select2" required>
                                <option value="">-- Choose Course Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int)$cat->id; ?>">
                                        <?php echo s($cat->name); ?> [Code: <?php echo s($cat->idnumber); ?>] (<?php echo (int)$cat->coursecount; ?> courses)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label for="del_pass_cat" class="font-weight-bold text-dark">
                                <i class="fa fa-lock text-danger"></i> Deletion Confirmation Password:
                            </label>
                            <input type="password" name="deletion_password" id="del_pass_cat" class="form-control" placeholder="Enter Deletion Security Password..." required autocomplete="off">
                        </div>

                        <button type="submit" class="btn btn-dark btn-block font-weight-bold shadow-sm" onclick="return confirm('WARNING: Are you sure you want to purge resources for ALL courses in this category?');">
                            <i class="fa fa-dumpster"></i> Purge All Category Course Resources
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Execution Results -->
    <?php if (!empty($action)): ?>
        <?php
        // Verify Security Password
        $secret = !empty($config->deletionsecretpassword) ? $config->deletionsecretpassword : 'DeleteSecret@2026';
        $authorized = false;

        if (!empty($deletion_pass)) {
            if ($deletion_pass === $secret) {
                $authorized = true;
            } else if (function_exists('validate_internal_user_password') && validate_internal_user_password($USER, $deletion_pass)) {
                $authorized = true;
            }
        }

        if (!$authorized):
        ?>
            <div class="alert alert-danger shadow-sm p-4 border-danger mb-4" role="alert">
                <h4 class="alert-heading font-weight-bold mb-2">
                    <i class="fa fa-shield-alt text-danger"></i> Security Authorization Failed
                </h4>
                <p class="lead mb-0">
                    The deletion security password provided was incorrect. Resource deletion has been <strong>ABORTED</strong>.
                </p>
                <hr>
                <small class="text-muted">
                    To view or change the Deletion Confirmation Security Password, navigate to <a href="<?php echo new moodle_url('/admin/settings.php', ['section' => 'local_erpsynch']); ?>" class="alert-link">Site Administration -> ERP Synchronization Settings</a>.
                </small>
            </div>
        <?php else: ?>
            <?php
            $result = ['success' => false, 'message' => 'Invalid action.'];
            if ($action === 'delete_course' && $target_course_id) {
                $result = helper::delete_course_resources($target_course_id);
            } else if ($action === 'delete_category' && $target_category_id) {
                $result = helper::delete_category_resources($target_category_id);
            }
            ?>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <?php if ($result['success']): ?>
                        <div class="alert alert-success shadow-sm p-4" role="alert">
                            <h4 class="alert-heading font-weight-bold mb-2">
                                <i class="fa fa-check-circle text-success"></i> Resource Purge Completed Successfully!
                            </h4>
                            <p class="lead mb-2"><?php echo s($result['message']); ?></p>
                            <hr>
                            <div class="row text-center mt-3">
                                <div class="col-md-6 mb-2">
                                    <div class="p-3 bg-light rounded border border-success">
                                        <small class="text-muted d-block font-weight-bold">RESOURCES DELETED</small>
                                        <h3 class="mb-0 text-success font-weight-bold"><?php echo (int)($result['deleted_count'] ?? 0); ?></h3>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <div class="p-3 bg-light rounded border border-info">
                                        <small class="text-muted d-block font-weight-bold">COURSES PROCESSED</small>
                                        <h3 class="mb-0 text-info font-weight-bold"><?php echo (int)($result['courses_purged'] ?? 1); ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger shadow-sm p-4" role="alert">
                            <h4 class="alert-heading font-weight-bold mb-2">
                                <i class="fa fa-times-circle text-danger"></i> Resource Purge Failed
                            </h4>
                            <p class="mb-0"><?php echo s($result['message']); ?></p>
                        </div>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    var catSelect = document.getElementById('single_category_filter');
    var courseSelect = document.getElementById('courseid');

    if (catSelect && courseSelect) {
        var allOptions = Array.from(courseSelect.options).filter(function(opt) {
            return opt.value !== '';
        });

        catSelect.addEventListener('change', function() {
            var selectedCat = this.value;
            courseSelect.innerHTML = '';

            if (!selectedCat) {
                var defaultOpt = document.createElement('option');
                defaultOpt.value = '';
                defaultOpt.textContent = '-- Choose Category First --';
                courseSelect.appendChild(defaultOpt);
                courseSelect.disabled = true;
                return;
            }

            var promptOpt = document.createElement('option');
            promptOpt.value = '';
            promptOpt.textContent = '-- Select Subject / Course Unit to Purge --';
            courseSelect.appendChild(promptOpt);

            var count = 0;
            allOptions.forEach(function(opt) {
                if (opt.getAttribute('data-category') === selectedCat) {
                    courseSelect.appendChild(opt.cloneNode(true));
                    count++;
                }
            });

            if (count === 0) {
                var emptyOpt = document.createElement('option');
                emptyOpt.value = '';
                emptyOpt.textContent = 'No course units found in this category';
                courseSelect.appendChild(emptyOpt);
            }

            courseSelect.disabled = false;
        });
    }
});
</script>

<?php
echo $OUTPUT->footer();

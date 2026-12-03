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
 * Course Resource Re-use & Content Duplication (Primary Category A -> Secondary Category B).
 * Features Single Course category-to-course drill-down selectors and Bulk Category auto-mapping,
 * admin ON/OFF feature switch, and per-subject resource count status reporting.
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

$mode = optional_param('mode', '', PARAM_ALPHA);
$tab  = optional_param('tab', '', PARAM_ALPHA);

if (empty($tab)) {
    $tab = !empty($mode) ? $mode : 'single';
}

$source_cat        = optional_param('source_cat', 0, PARAM_INT);
$target_cat        = optional_param('target_cat', 0, PARAM_INT);
$source_cat_single = optional_param('source_cat_single', 0, PARAM_INT);
$target_cat_single = optional_param('target_cat_single', 0, PARAM_INT);
$source_course     = optional_param('source_course', 0, PARAM_INT);
$target_course     = optional_param('target_course', 0, PARAM_INT);

$PAGE->set_url('/local/erpsynch/sync_reuse_courses.php', ['tab' => $tab]);
$PAGE->set_context($context);
$PAGE->set_title('Course Resource Re-use & Copy - ERP Sync');
$PAGE->set_heading('Course Content & Resource Duplication');

echo $OUTPUT->header();
echo helper::get_theme_css();
$erpsynch_cid = \local_erpsynch\company_config::resolve_active_companyid();
echo '<div class="container-fluid mt-3">' . \local_erpsynch\company_config::render_institution_bar($erpsynch_cid, '/local/erpsynch/sync_reuse_courses.php') . '</div>';

$config  = get_config('local_erpsynch');
$enabled = !isset($config->enableresourcereuse) || (int)$config->enableresourcereuse === 1;
$manager = new sync_manager();

$categories  = $DB->get_records('course_categories', null, 'name ASC', 'id, name, idnumber');
$all_courses = $DB->get_records_select('course', 'id > 1', null, 'shortname ASC', 'id, fullname, shortname, category');

?>

<div class="container-fluid my-4">

    <!-- Header Banner -->
    <div class="p-4 mb-4 rounded shadow-sm erpsynch-bg-primary text-white">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h3 class="mb-1 text-white font-weight-bold">
                    <i class="fa fa-copy"></i> Course Resource Re-use & Content Copying Tool
                </h3>
                <p class="mb-0 text-white-50">
                    Drill down by category to copy single course resources, or bulk auto-map all subjects between Primary Category A and Secondary Category B.
                </p>
            </div>
            <div>
                <span class="badge badge-<?php echo $enabled ? 'success' : 'danger'; ?> p-2 font-weight-bold">
                    FEATURE SWITCH: <?php echo $enabled ? 'ENABLED (ON)' : 'DISABLED (OFF)'; ?>
                </span>
            </div>
        </div>
    </div>

    <?php if (!$enabled): ?>
        <div class="alert alert-danger shadow-sm p-4 mb-4" role="alert">
            <h4 class="alert-heading font-weight-bold"><i class="fa fa-ban"></i> Course Resource Re-use Disabled</h4>
            <p class="mb-0">
                The Course Resource Re-use tool is currently <strong>DISABLED</strong> by Site Administration settings.
                <br>To enable this tool, go to <a href="<?php echo new moodle_url('/admin/settings.php', ['section' => 'local_erpsynch']); ?>" class="alert-link">Site Administration -> ERP Synchronization Settings</a> and switch <strong>Enable Course Resource Re-use</strong> to ON.
            </p>
        </div>
    <?php else: ?>

        <!-- Responsive Execution Controls Card -->
        <div class="card shadow-sm mb-4 border-0">
            <div class="card-header bg-light">
                <ul class="nav nav-tabs card-header-tabs" id="syncTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($tab !== 'bulk') ? 'active font-weight-bold text-primary' : ''; ?>" id="tab-btn-single" data-toggle="tab" href="#single" role="tab" aria-controls="single">
                            <i class="fa fa-book"></i> Single Course Re-use (Category Drill-Down)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($tab === 'bulk') ? 'active font-weight-bold text-primary' : ''; ?>" id="tab-btn-bulk" data-toggle="tab" href="#bulk" role="tab" aria-controls="bulk">
                            <i class="fa fa-sitemap"></i> Bulk Category Re-use (Cat A &rarr; Cat B)
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body p-4">
                <div class="tab-content" id="syncTabsContent">

                    <!-- Tab 1: Single Course Re-use with Category Drill-Down -->
                    <div class="tab-pane fade <?php echo ($tab !== 'bulk') ? 'show active' : ''; ?>" id="single" role="tabpanel">
                        <h5 class="font-weight-bold text-primary mb-3">
                            <i class="fa fa-filter"></i> Single Course Re-use: Category-to-Subject Drill-Down
                        </h5>
                        <form method="post" action="<?php echo new moodle_url('/local/erpsynch/sync_reuse_courses.php', ['tab' => 'single']); ?>">
                            <input type="hidden" name="mode" value="single">

                            <!-- Step 1: Source Category & Course Drill-Down -->
                            <div class="card border-primary mb-3">
                                <div class="card-header bg-primary text-white font-weight-bold py-2">
                                    <i class="fa fa-folder-open"></i> STEP 1: Select Primary Source Category A & Source Subject
                                </div>
                                <div class="card-body bg-light">
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label for="source_cat_single" class="font-weight-bold text-dark">
                                                Primary Source Category (Cat A)
                                            </label>
                                            <select name="source_cat_single" id="source_cat_single" class="form-control form-control-lg">
                                                <option value="">-- All Categories (Filter by Category) --</option>
                                                <?php foreach ($categories as $cat): ?>
                                                    <option value="<?php echo (int)$cat->id; ?>" <?php echo ($source_cat_single == $cat->id) ? 'selected' : ''; ?>>
                                                        <?php echo s($cat->name); ?> <?php echo !empty($cat->idnumber) ? ' (' . s($cat->idnumber) . ')' : ''; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="source_course" class="font-weight-bold text-dark">
                                                Source Subject / Course (To Copy From)
                                            </label>
                                            <select name="source_course" id="source_course" class="form-control form-control-lg" required>
                                                <option value="">-- Select Source Subject --</option>
                                                <?php foreach ($all_courses as $c): ?>
                                                    <option value="<?php echo (int)$c->id; ?>" data-category="<?php echo (int)$c->category; ?>" <?php echo ($source_course == $c->id) ? 'selected' : ''; ?>>
                                                        [<?php echo s($c->shortname); ?>] <?php echo s($c->fullname); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 2: Target Category & Course Drill-Down -->
                            <div class="card border-success mb-3">
                                <div class="card-header bg-success text-white font-weight-bold py-2">
                                    <i class="fa fa-folder-plus"></i> STEP 2: Select Secondary Target Category B & Target Subject
                                </div>
                                <div class="card-body bg-light">
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label for="target_cat_single" class="font-weight-bold text-dark">
                                                Secondary Target Category (Cat B)
                                            </label>
                                            <select name="target_cat_single" id="target_cat_single" class="form-control form-control-lg">
                                                <option value="">-- All Categories (Filter by Category) --</option>
                                                <?php foreach ($categories as $cat): ?>
                                                    <option value="<?php echo (int)$cat->id; ?>" <?php echo ($target_cat_single == $cat->id) ? 'selected' : ''; ?>>
                                                        <?php echo s($cat->name); ?> <?php echo !empty($cat->idnumber) ? ' (' . s($cat->idnumber) . ')' : ''; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label for="target_course" class="font-weight-bold text-dark">
                                                Target Subject / Course (To Copy To)
                                            </label>
                                            <select name="target_course" id="target_course" class="form-control form-control-lg" required>
                                                <option value="">-- Select Target Subject --</option>
                                                <?php foreach ($all_courses as $c): ?>
                                                    <option value="<?php echo (int)$c->id; ?>" data-category="<?php echo (int)$c->category; ?>" <?php echo ($target_course == $c->id) ? 'selected' : ''; ?>>
                                                        [<?php echo s($c->shortname); ?>] <?php echo s($c->fullname); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="text-right mt-3">
                                <button type="submit" class="btn btn-success btn-lg font-weight-bold px-5 text-white shadow-sm">
                                    <i class="fa fa-sync-alt"></i> Copy Resources for Selected Course
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab 2: Bulk Category Re-use -->
                    <div class="tab-pane fade <?php echo ($tab === 'bulk') ? 'show active' : ''; ?>" id="bulk" role="tabpanel">
                        <h5 class="font-weight-bold text-primary mb-3">
                            <i class="fa fa-sitemap"></i> Bulk Category Auto-Mapping Resource Copy (Cat A &rarr; Cat B)
                        </h5>
                        <form method="post" action="<?php echo new moodle_url('/local/erpsynch/sync_reuse_courses.php', ['tab' => 'bulk']); ?>">
                            <input type="hidden" name="mode" value="bulk">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="source_cat" class="font-weight-bold text-dark">
                                        <i class="fa fa-folder-open text-primary"></i> Primary Category (Source Category A)
                                    </label>
                                    <select name="source_cat" id="source_cat" class="form-control form-control-lg" required>
                                        <option value="">-- Select Primary Category A --</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo (int)$cat->id; ?>" <?php echo ($source_cat == $cat->id) ? 'selected' : ''; ?>>
                                                <?php echo s($cat->name); ?> <?php echo !empty($cat->idnumber) ? ' (' . s($cat->idnumber) . ')' : ''; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Courses in Category A containing master content & resources.</small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="target_cat" class="font-weight-bold text-dark">
                                        <i class="fa fa-folder-plus text-success"></i> Secondary Category (Target Category B)
                                    </label>
                                    <select name="target_cat" id="target_cat" class="form-control form-control-lg" required>
                                        <option value="">-- Select Secondary Category B --</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo (int)$cat->id; ?>" <?php echo ($target_cat == $cat->id) ? 'selected' : ''; ?>>
                                                <?php echo s($cat->name); ?> <?php echo !empty($cat->idnumber) ? ' (' . s($cat->idnumber) . ')' : ''; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Courses in Category B where resources will be auto-mapped by shortname and copied to.</small>
                                </div>
                            </div>

                            <div class="text-right mt-3">
                                <button type="submit" class="btn erpsynch-btn-primary btn-lg font-weight-bold px-5 text-white shadow-sm">
                                    <i class="fa fa-rocket"></i> Run Bulk Course Resource Re-use
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>

        <!-- Execution Results Section -->
        <?php if (!empty($mode)): ?>
            <?php
            if ($mode === 'bulk') {
                $result = $manager->bulk_sync_category_resources($source_cat, $target_cat);
            } else {
                $result = $manager->single_sync_course_resources($source_course, $target_course);
            }
            ?>

            <!-- Summary Status Badges -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header font-weight-bold bg-light">
                    <i class="fa fa-chart-bar"></i> Resource Synchronization Status Summary
                </div>
                <div class="card-body p-4">
                    <?php if ($result['success']): ?>
                        <div class="alert alert-success shadow-sm mb-4" role="alert">
                            <h5 class="alert-heading font-weight-bold mb-1">
                                <i class="fa fa-check-circle text-success"></i> Resource Copy Task Execution Complete!
                            </h5>
                            <p class="mb-0"><?php echo s($result['message']); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger shadow-sm mb-4" role="alert">
                            <h5 class="alert-heading font-weight-bold mb-1">
                                <i class="fa fa-times-circle text-danger"></i> Task Execution Issue
                            </h5>
                            <p class="mb-0"><?php echo s($result['message']); ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="row text-center">
                        <div class="col-md-3 mb-2">
                            <div class="p-3 bg-light rounded border border-primary">
                                <small class="text-muted d-block font-weight-bold">MATCHED UNITS</small>
                                <h3 class="mb-0 text-primary font-weight-bold"><?php echo (int)($result['matched_count'] ?? 0); ?></h3>
                            </div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <div class="p-3 bg-light rounded border border-success">
                                <small class="text-muted d-block font-weight-bold">COPIED UNITS</small>
                                <h3 class="mb-0 text-success font-weight-bold"><?php echo (int)($result['copied_count'] ?? 0); ?></h3>
                            </div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <div class="p-3 bg-light rounded border border-warning">
                                <small class="text-muted d-block font-weight-bold">SKIPPED UNITS</small>
                                <h3 class="mb-0 text-warning font-weight-bold"><?php echo (int)($result['skipped_count'] ?? 0); ?></h3>
                            </div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <div class="p-3 bg-light rounded border border-danger">
                                <small class="text-muted d-block font-weight-bold">FAILED UNITS</small>
                                <h3 class="mb-0 text-danger font-weight-bold"><?php echo (int)($result['failed_count'] ?? 0); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Per-Subject Resource Breakdown Table -->
            <?php if (!empty($result['subject_results'])): ?>
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-dark text-white font-weight-bold">
                        <i class="fa fa-table"></i> Per-Subject Resource Synchronization Report
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Subject Code (Shortname)</th>
                                        <th>Source Course (Cat A)</th>
                                        <th>Target Course (Cat B)</th>
                                        <th>Resources Copied</th>
                                        <th>Status / Outcome Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1; ?>
                                    <?php foreach ($result['subject_results'] as $item): ?>
                                        <tr>
                                            <td><?php echo $i; ?></td>
                                            <td><code><?php echo s($item['shortname']); ?></code></td>
                                            <td><?php echo s($item['source_fullname']); ?></td>
                                            <td><?php echo s($item['target_fullname']); ?></td>
                                            <td class="font-weight-bold text-center">
                                                <span class="badge badge-info p-2 font-weight-bold">
                                                    <i class="fa fa-cubes"></i> <?php echo (int)$item['copied_resources']; ?> resources
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($item['status'] === 'Success'): ?>
                                                    <span class="badge badge-success p-2 font-weight-bold">SUCCESS</span>
                                                <?php elseif ($item['status'] === 'Skipped'): ?>
                                                    <span class="badge badge-warning p-2 text-dark font-weight-bold">SKIPPED</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger p-2 font-weight-bold">FAILED</span>
                                                <?php endif; ?>
                                                <br><small class="text-muted"><?php echo s($item['reason']); ?></small>
                                            </td>
                                        </tr>
                                        <?php $i++; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    <?php endif; ?>

    <div class="mt-4">
        <a href="<?php echo new moodle_url('/local/erpsynch/index.php'); ?>" class="btn btn-outline-secondary">
            <i class="fa fa-arrow-left"></i> Return to ERP Control Panel
        </a>
    </div>

</div>

<!-- Client-Side Category Drill-Down & Tab Click Switcher JS -->
<script>
document.addEventListener("DOMContentLoaded", function() {

    // 1. Dynamic Course Filtering by Selected Category
    function setupCategoryFilter(categorySelectId, courseSelectId) {
        var catSelect = document.getElementById(categorySelectId);
        var courseSelect = document.getElementById(courseSelectId);
        if (!catSelect || !courseSelect) return;

        function filterCourses() {
            var selectedCat = catSelect.value;
            var options = courseSelect.options;
            for (var i = 0; i < options.length; i++) {
                var opt = options[i];
                if (opt.value === "") {
                    opt.style.display = "";
                    continue;
                }
                var optCat = opt.getAttribute("data-category");
                if (!selectedCat || optCat === selectedCat) {
                    opt.style.display = "";
                } else {
                    opt.style.display = "none";
                }
            }
        }

        catSelect.addEventListener("change", filterCourses);
        // Initial filter run if category is preselected
        if (catSelect.value !== "") {
            filterCourses();
        }
    }

    setupCategoryFilter("source_cat_single", "source_course");
    setupCategoryFilter("target_cat_single", "target_course");

    // 2. Responsive Tab Switcher Script
    function switchTab(tabId) {
        var singleTabBtn = document.getElementById("tab-btn-single");
        var bulkTabBtn = document.getElementById("tab-btn-bulk");
        var singlePane = document.getElementById("single");
        var bulkPane = document.getElementById("bulk");

        if (!singleTabBtn || !bulkTabBtn || !singlePane || !bulkPane) return;

        if (tabId === "bulk") {
            singleTabBtn.classList.remove("active");
            bulkTabBtn.classList.add("active");
            singlePane.classList.remove("show", "active");
            bulkPane.classList.add("show", "active");
        } else {
            bulkTabBtn.classList.remove("active");
            singleTabBtn.classList.add("active");
            bulkPane.classList.remove("show", "active");
            singlePane.classList.add("show", "active");
        }
    }

    var singleTabBtn = document.getElementById("tab-btn-single");
    var bulkTabBtn = document.getElementById("tab-btn-bulk");

    if (singleTabBtn) {
        singleTabBtn.addEventListener("click", function(e) {
            e.preventDefault();
            switchTab("single");
            window.location.hash = "single";
        });
    }

    if (bulkTabBtn) {
        bulkTabBtn.addEventListener("click", function(e) {
            e.preventDefault();
            switchTab("bulk");
            window.location.hash = "bulk";
        });
    }

    // Check hash on load
    if (window.location.hash === "#bulk") {
        switchTab("bulk");
    } else if (window.location.hash === "#single") {
        switchTab("single");
    }
});
</script>

<?php
echo $OUTPUT->footer();

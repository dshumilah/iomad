<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Per-Institution ERP API Endpoint & Sync Configuration page for IOMAD multitenancy.
 *
 * @package     local_erpsynch
 * @copyright   2026
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_erpsynch\api_client;
use local_erpsynch\company_config;

require_login();
$context = context_system::instance();
require_capability('local/erpsynch:manage', $context);

$companyid = company_config::resolve_active_companyid();
$companies = company_config::get_all_companies();

$PAGE->set_url(new moodle_url('/local/erpsynch/company_settings.php', ['companyid' => $companyid]));
$PAGE->set_context($context);
$PAGE->set_title('Institution ERP API Settings');
$PAGE->set_heading('Institution ERP API Settings');

$savednotice = '';
$testresult = null;

// Handle form submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    $targetcompanyid = required_param('companyid', PARAM_INT);
    $action = optional_param('formaction', 'save', PARAM_ALPHA);

    $formdata = new stdClass();
    $formdata->enabled                = optional_param('enabled', 0, PARAM_INT);
    $formdata->apiurl                 = trim(optional_param('apiurl', company_config::DEFAULT_API_URL, PARAM_RAW_TRIMMED));
    $formdata->username               = trim(optional_param('username', '', PARAM_RAW_TRIMMED));
    $formdata->password               = optional_param('password', '', PARAM_RAW);
    $formdata->apikey                 = trim(optional_param('apikey', '', PARAM_RAW_TRIMMED));
    $formdata->students_endpoint      = trim(optional_param('students_endpoint', 'courses/getstudents', PARAM_RAW_TRIMMED));
    $formdata->staff_endpoint         = trim(optional_param('staff_endpoint', 'courses/getstaffs', PARAM_RAW_TRIMMED));
    $formdata->session_endpoint       = trim(optional_param('session_endpoint', 'session/current', PARAM_RAW_TRIMMED));
    $formdata->courses_endpoint       = trim(optional_param('courses_endpoint', 'courses/getcourses', PARAM_RAW_TRIMMED));
    $formdata->enrolments_endpoint    = trim(optional_param('enrolments_endpoint', 'enrolments/registered', PARAM_RAW_TRIMMED));
    $formdata->student_units_endpoint = trim(optional_param('student_units_endpoint', 'courses/registeredunitcodes', PARAM_RAW_TRIMMED));
    $formdata->timeout                = optional_param('timeout', 30, PARAM_INT);
    $formdata->sslverify              = optional_param('sslverify', 0, PARAM_INT);
    $formdata->sessionloginlock       = optional_param('sessionloginlock', 0, PARAM_INT);
    $formdata->enableresourcereuse    = optional_param('enableresourcereuse', 0, PARAM_INT);
    $formdata->autosync               = optional_param('autosync', 0, PARAM_INT);

    company_config::save_company_config($targetcompanyid, $formdata);
    $companyid = $targetcompanyid;
    $SESSION->erpsynch_companyid = $companyid;
    $SESSION->currenteditingcompany = $companyid;
    $savednotice = 'Institution ERP API configuration saved successfully.';

    if ($action === 'savetest') {
        $client = new api_client($companyid);
        $testresult = $client->test_connection();
    }
}

$cfg = company_config::get_effective_config($companyid);

echo $OUTPUT->header();
?>
<style>
.erpcfg-shell { max-width: 1180px; margin: 0 auto; }
.erpcfg-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 16px rgba(15,23,42,.04); overflow: hidden; margin-bottom: 1.5rem; }
.erpcfg-card-hd { background: #334155; color: #fff; padding: 14px 22px; font-weight: 700; font-size: 1rem; position: relative; }
.erpcfg-card-hd::after { content: ""; position: absolute; right: 0; top: 0; bottom: 0; width: 42px; background: var(--edutor-primary, #ea580c); clip-path: polygon(28% 0, 100% 0, 100% 100%, 0 100%); }
.erpcfg-card-bd { padding: 22px; }
.erpcfg-badge-ok { background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 999px; font-size: .78rem; font-weight: 700; }
.erpcfg-badge-def { background: #fff1eb; color: #ea580c; padding: 4px 10px; border-radius: 999px; font-size: .78rem; font-weight: 700; }
</style>

<div class="erpcfg-shell my-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="mb-1 fw-bold" style="color:#0f172a;">
                <i class="fa fa-server me-2" style="color:var(--edutor-primary,#ea580c);"></i>
                Per-Institution ERP API Configuration
            </h2>
            <p class="text-muted mb-0">
                Configure independent REST API base URLs (e.g. <code>http://localhost:1083/api/</code>), credentials, and sync rules for each institution.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?php echo new moodle_url('/local/erpsynch/index.php', ['companyid' => $companyid]); ?>" class="btn btn-outline-dark">
                <i class="fa fa-arrow-left"></i> Back to Control Panel
            </a>
            <a href="<?php echo new moodle_url('/admin/settings.php', ['section' => 'local_erpsynch']); ?>" class="btn btn-outline-secondary">
                <i class="fa fa-palette"></i> Global Defaults &amp; Theme Colors
            </a>
        </div>
    </div>

    <?php if ($savednotice): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle me-2"></i> <?php echo s($savednotice); ?>
        </div>
    <?php endif; ?>

    <?php if ($testresult !== null): ?>
        <div class="alert alert-<?php echo !empty($testresult['success']) ? 'success' : 'danger'; ?>" role="alert">
            <strong><?php echo !empty($testresult['success']) ? 'Connection Successful:' : 'Connection Test Failed:'; ?></strong>
            <?php echo s($testresult['message']); ?>
            <br><small>Tested URL: <code><?php echo s($cfg->apiurl . $cfg->session_endpoint); ?></code></small>
        </div>
    <?php endif; ?>

    <?php if (empty($companies)): ?>
        <div class="alert alert-warning">
            No institutions (IOMAD companies) have been created yet. Create a company first in the Giftech Dashboard, or configure global defaults.
        </div>
    <?php else: ?>

    <!-- Institution Overview Table -->
    <div class="erpcfg-card">
        <div class="erpcfg-card-hd"><i class="fa fa-building me-2"></i> Configured Institutions Overview</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Institution</th>
                        <th>Shortname</th>
                        <th>Configured Base API URL</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($companies as $comp):
                    $ccfg = company_config::get_effective_config((int)$comp->id);
                    $isactive = ((int)$comp->id === (int)$companyid);
                ?>
                    <tr class="<?php echo $isactive ? 'table-warning' : ''; ?>">
                        <td class="fw-bold"><?php echo s($comp->name); ?></td>
                        <td><code><?php echo s($comp->shortname); ?></code></td>
                        <td><code><?php echo s($ccfg->apiurl); ?></code></td>
                        <td>
                            <?php if ($ccfg->has_company_override): ?>
                                <span class="erpcfg-badge-ok">Custom Endpoint</span>
                            <?php else: ?>
                                <span class="erpcfg-badge-def">Default (localhost:1083)</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?php echo new moodle_url('/local/erpsynch/company_settings.php', ['companyid' => $comp->id]); ?>" class="btn btn-sm <?php echo $isactive ? 'btn-dark' : 'btn-outline-dark'; ?>">
                                <i class="fa fa-cog"></i> Configure
                            </a>
                            <a href="<?php echo new moodle_url('/local/erpsynch/index.php', ['companyid' => $comp->id]); ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-external-link"></i> Control Panel
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Active Institution Configuration Form -->
    <div class="erpcfg-card">
        <div class="erpcfg-card-hd">
            <i class="fa fa-sliders me-2"></i> API Settings for: <?php echo s($cfg->companyname); ?>
        </div>
        <div class="erpcfg-card-bd">
            <form method="post" action="<?php echo new moodle_url('/local/erpsynch/company_settings.php', ['companyid' => $companyid]); ?>">
                <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>" />
                <input type="hidden" name="companyid" value="<?php echo (int)$companyid; ?>" />

                <div class="row g-3 mb-4">
                    <div class="col-md-8">
                        <label class="form-label fw-bold" for="id_apiurl">Base API URL</label>
                        <input type="url" class="form-control" id="id_apiurl" name="apiurl" value="<?php echo s($cfg->apiurl); ?>" placeholder="http://localhost:1083/api/" required />
                        <div class="form-text">All sync and mapping actions for <strong><?php echo s($cfg->companyname); ?></strong> will query this base endpoint (default: <code>http://localhost:1083/api/</code>).</div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold" for="id_timeout">Timeout (s)</label>
                        <input type="number" class="form-control" id="id_timeout" name="timeout" min="5" max="300" value="<?php echo (int)$cfg->timeout; ?>" />
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold" for="id_sslverify">SSL Verify</label>
                        <select class="form-select" id="id_sslverify" name="sslverify">
                            <option value="0" <?php echo empty($cfg->sslverify) ? 'selected' : ''; ?>>Disabled (HTTP/Local)</option>
                            <option value="1" <?php echo !empty($cfg->sslverify) ? 'selected' : ''; ?>>Verify SSL</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold" for="id_apikey">API Key / Bearer Token</label>
                        <input type="text" class="form-control" id="id_apikey" name="apikey" value="<?php echo s($cfg->apikey); ?>" placeholder="Optional Bearer / X-API-Key" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold" for="id_username">API Username (Basic Auth)</label>
                        <input type="text" class="form-control" id="id_username" name="username" value="<?php echo s($cfg->username); ?>" placeholder="Optional" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold" for="id_password">API Password (Basic Auth)</label>
                        <input type="password" class="form-control" id="id_password" name="password" value="<?php echo s($cfg->password); ?>" placeholder="Optional" />
                    </div>
                </div>

                <h6 class="fw-bold text-uppercase text-muted mb-3">Relative Endpoint Paths (appended to Base API URL)</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="id_students_ep">Students Endpoint</label>
                        <input type="text" class="form-control" id="id_students_ep" name="students_endpoint" value="<?php echo s($cfg->students_endpoint); ?>" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="id_staff_ep">Staff Endpoint</label>
                        <input type="text" class="form-control" id="id_staff_ep" name="staff_endpoint" value="<?php echo s($cfg->staff_endpoint); ?>" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="id_session_ep">Active Session Endpoint</label>
                        <input type="text" class="form-control" id="id_session_ep" name="session_endpoint" value="<?php echo s($cfg->session_endpoint); ?>" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="id_courses_ep">Courses Endpoint</label>
                        <input type="text" class="form-control" id="id_courses_ep" name="courses_endpoint" value="<?php echo s($cfg->courses_endpoint); ?>" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="id_enrolments_ep">Enrolments Endpoint</label>
                        <input type="text" class="form-control" id="id_enrolments_ep" name="enrolments_endpoint" value="<?php echo s($cfg->enrolments_endpoint); ?>" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="id_units_ep">Student Registered Units Endpoint</label>
                        <input type="text" class="form-control" id="id_units_ep" name="student_units_endpoint" value="<?php echo s($cfg->student_units_endpoint); ?>" />
                    </div>
                </div>

                <h6 class="fw-bold text-uppercase text-muted mb-3">Feature Switches</h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="id_enabled" name="enabled" value="1" <?php echo !empty($cfg->enabled) ? 'checked' : ''; ?> />
                            <label class="form-check-label fw-semibold" for="id_enabled">Integration Enabled</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="id_loginlock" name="sessionloginlock" value="1" <?php echo !empty($cfg->sessionloginlock) ? 'checked' : ''; ?> />
                            <label class="form-check-label fw-semibold" for="id_loginlock">Session Login Lock</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="id_reuse" name="enableresourcereuse" value="1" <?php echo !empty($cfg->enableresourcereuse) ? 'checked' : ''; ?> />
                            <label class="form-check-label fw-semibold" for="id_reuse">Resource Re-use Switch</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="id_autosync" name="autosync" value="1" <?php echo !empty($cfg->autosync) ? 'checked' : ''; ?> />
                            <label class="form-check-label fw-semibold" for="id_autosync">Scheduled Auto-Sync</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="formaction" value="save" class="btn btn-primary fw-bold px-4">
                        <i class="fa fa-save me-1"></i> Save Institution Endpoint
                    </button>
                    <button type="submit" name="formaction" value="savetest" class="btn btn-outline-dark fw-bold px-4">
                        <i class="fa fa-plug me-1"></i> Save &amp; Test Connection
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php
echo $OUTPUT->footer();

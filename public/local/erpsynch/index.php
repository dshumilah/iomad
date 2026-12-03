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
 * ERP Integration Control Panel for IOMAD Multitenancy.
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
$PAGE->set_url(new moodle_url('/local/erpsynch/index.php', ['companyid' => $companyid]));
$PAGE->set_context($context);
$PAGE->set_title('ERP Integration Control Panel');
$PAGE->set_heading('ERP Integration Control Panel');

$companies = company_config::get_all_companies();
$config    = company_config::get_effective_config($companyid);

echo $OUTPUT->header();

$client = new api_client($companyid);
$connectionstatus = $client->test_connection();
$reuseenabled = !empty($config->enableresourcereuse);
$loginlockenabled = !empty($config->sessionloginlock);

$params = ['companyid' => $companyid];
$cfgurl = new moodle_url('/local/erpsynch/company_settings.php', $params);
?>

<style>
.erpcp-wrap {
    max-width: 1220px;
    margin: 0 auto;
    padding: 4px 0 36px;
}
.erpcp-topbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 22px;
}
.erpcp-brand {
    display: flex;
    align-items: center;
    gap: 14px;
}
.erpcp-brand-icon {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: var(--edutor-secondary, #fff1eb);
    color: var(--edutor-primary, #ea580c);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.55rem;
    flex-shrink: 0;
}
.erpcp-title {
    margin: 0 0 2px;
    color: #0f172a;
    font-size: 1.65rem;
    font-weight: 800;
    letter-spacing: -0.02em;
}
.erpcp-subtitle {
    margin: 0;
    color: #475569;
    font-size: 0.92rem;
}
.erpcp-top-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
}
.erpcp-inst-select {
    height: 40px;
    border: 1.25px solid #cbd5e1;
    border-radius: 10px;
    padding: 0 34px 0 12px;
    font-size: 0.88rem;
    font-weight: 700;
    color: #0f172a;
    background-color: #ffffff;
}
.erpcp-config-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 40px;
    padding: 0 16px;
    background: #ffffff;
    color: #0f172a !important;
    border: 1.25px solid #334155;
    border-radius: 10px;
    font-size: 0.88rem;
    font-weight: 700;
    text-decoration: none !important;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    transition: background-color 0.15s ease, border-color 0.15s ease;
}
.erpcp-config-btn:hover {
    background: var(--edutor-secondary, #fff1eb);
    border-color: var(--edutor-primary, #ea580c);
    color: var(--edutor-primary, #ea580c) !important;
}

/* Health Check Card */
.erpcp-health-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 20px 24px;
    margin-bottom: 26px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
}
.erpcp-health-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 14px;
}
.erpcp-health-title {
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #0f172a;
    font-size: 1.08rem;
    font-weight: 800;
}
.erpcp-health-title i {
    color: var(--edutor-primary, #ea580c);
    font-size: 1.2rem;
}
.erpcp-inst-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 999px;
    background: var(--edutor-secondary, #fff1eb);
    color: var(--edutor-primary, #ea580c);
    font-size: 0.8rem;
    font-weight: 700;
}
.erpcp-alert {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 13px 18px;
    border-radius: 10px;
    margin-bottom: 18px;
}
.erpcp-alert-err {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
}
.erpcp-alert-ok {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #166534;
}
.erpcp-alert-icon {
    font-size: 1.55rem;
    flex-shrink: 0;
}
.erpcp-alert-err .erpcp-alert-icon { color: #dc2626; }
.erpcp-alert-ok .erpcp-alert-icon { color: #16a34a; }
.erpcp-alert-sub {
    display: inline-block;
    margin-top: 2px;
    font-size: 0.85rem;
    font-weight: 600;
    color: #334155 !important;
    text-decoration: underline;
}

.erpcp-metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    padding-top: 6px;
}
.erpcp-metric {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 4px 12px;
    border-right: 1px solid #e2e8f0;
}
.erpcp-metric:last-child {
    border-right: 0;
}
.erpcp-metric-icon {
    color: #334155;
    font-size: 1.35rem;
    flex-shrink: 0;
}
.erpcp-metric-label {
    font-size: 0.78rem;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 2px;
}
.erpcp-metric-val {
    font-size: 0.88rem;
    font-weight: 800;
    color: #0f172a;
    word-break: break-all;
}
.erpcp-pill-on {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 7px;
    background: linear-gradient(180deg, #fdba74 0%, #fb923c 100%);
    color: #7c2d12;
    font-size: 0.76rem;
    font-weight: 800;
    letter-spacing: 0.02em;
}
.erpcp-pill-off {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 7px;
    background: #e2e8f0;
    color: #475569;
    font-size: 0.76rem;
    font-weight: 800;
}

/* 6 Action Cards Grid (3x2) */
.erpcp-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 22px;
}
.erpcp-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    display: flex;
    flex-direction: column;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.erpcp-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.08);
}
.erpcp-card-header {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 46px 15px 18px;
    background: #334155;
    color: #ffffff;
    font-size: 1.05rem;
    font-weight: 800;
}
.erpcp-card-header::after {
    content: "";
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    width: 38px;
    background: var(--edutor-primary, #ea580c);
    clip-path: polygon(38% 0, 100% 0, 100% 100%, 0 100%);
}
.erpcp-card-header i {
    font-size: 1.15rem;
    color: #ffffff;
}
.erpcp-card-body {
    padding: 16px 18px 20px;
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
}
.erpcp-card-desc {
    margin: 0 0 14px;
    color: #475569;
    font-size: 0.86rem;
    line-height: 1.4;
}
.erpcp-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: auto;
}
.erpcp-action-btn {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    background: #ffffff;
    border: 1.25px solid #e2e8f0;
    border-radius: 10px;
    color: #0f172a !important;
    font-size: 0.89rem;
    font-weight: 700;
    text-decoration: none !important;
    transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.12s ease;
}
.erpcp-action-btn:hover {
    border-color: var(--edutor-primary, #ea580c);
    background: var(--edutor-secondary, #fff1eb);
    color: var(--edutor-primary, #ea580c) !important;
}
.erpcp-action-btn.is-accent {
    border-color: var(--edutor-primary, #ea580c);
    background: #fffaf7;
}
.erpcp-action-icon {
    width: 22px;
    text-align: center;
    font-size: 1rem;
    color: #334155;
    flex-shrink: 0;
}
.erpcp-action-btn:hover .erpcp-action-icon {
    color: var(--edutor-primary, #ea580c);
}
.erpcp-action-chevron {
    margin-left: auto;
    color: #64748b;
    font-size: 0.9rem;
}
.erpcp-sublinks {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 10px;
    padding-top: 8px;
    border-top: 1px dashed #e2e8f0;
    font-size: 0.79rem;
}
.erpcp-sublinks a {
    color: #475569 !important;
    font-weight: 600;
    text-decoration: none;
}
.erpcp-sublinks a:hover {
    color: var(--edutor-primary, #ea580c) !important;
    text-decoration: underline;
}

@media (max-width: 1024px) {
    .erpcp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .erpcp-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .erpcp-metric { border-right: 0; padding: 6px 4px; }
}
@media (max-width: 640px) {
    .erpcp-grid { grid-template-columns: 1fr; }
    .erpcp-metrics { grid-template-columns: 1fr; }
}
</style>

<div class="erpcp-wrap">
    <!-- Control Panel Top Bar -->
    <div class="erpcp-topbar">
        <div class="erpcp-brand">
            <span class="erpcp-brand-icon" aria-hidden="true"><i class="fa fa-refresh"></i></span>
            <div>
                <h2 class="erpcp-title">ERP Integration Control Panel</h2>
                <p class="erpcp-subtitle">Manage API connections, user synchronization, session categories, enrolments, and resource re-use.</p>
            </div>
        </div>

        <div class="erpcp-top-actions">
            <?php if (!empty($companies)): ?>
                <form method="get" action="<?php echo (new moodle_url('/local/erpsynch/index.php'))->out(false); ?>" class="m-0">
                    <select name="companyid" class="form-select erpcp-inst-select" aria-label="Select Institution" onchange="this.form.submit()">
                        <?php foreach ($companies as $comp): ?>
                            <option value="<?php echo (int)$comp->id; ?>" <?php echo ((int)$comp->id === (int)$companyid) ? 'selected' : ''; ?>>
                                <?php echo s($comp->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
            <a href="<?php echo $cfgurl; ?>" class="erpcp-config-btn">
                <i class="fa fa-cog" aria-hidden="true"></i>
                <span>Configure API &amp; Theme Colors</span>
            </a>
        </div>
    </div>

    <!-- ERP Connection Health Check Card -->
    <div class="erpcp-health-card">
        <div class="erpcp-health-head">
            <h3 class="erpcp-health-title">
                <i class="fa fa-heartbeat" aria-hidden="true"></i>
                <span>ERP Connection Health Check</span>
            </h3>
            <span class="erpcp-inst-chip">
                <i class="fa fa-building" aria-hidden="true"></i>
                <span><?php echo s($config->companyname); ?></span>
            </span>
        </div>

        <?php if (!empty($connectionstatus['success'])): ?>
            <div class="erpcp-alert erpcp-alert-ok" role="status">
                <i class="fa fa-check-circle erpcp-alert-icon" aria-hidden="true"></i>
                <div>
                    <strong>ERP API Connected Successfully!</strong>
                    <br>
                    <small>Target Institution Endpoint: <code><?php echo s($config->apiurl); ?></code></small>
                </div>
            </div>
        <?php else: ?>
            <div class="erpcp-alert erpcp-alert-err" role="alert">
                <i class="fa fa-exclamation-triangle erpcp-alert-icon" aria-hidden="true"></i>
                <div>
                    <strong>Connection Error:</strong> <?php echo s($connectionstatus['message']); ?>
                    <br>
                    <a href="<?php echo $cfgurl; ?>" class="erpcp-alert-sub">Update API URL or Credentials</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="erpcp-metrics">
            <div class="erpcp-metric">
                <i class="fa fa-link erpcp-metric-icon" aria-hidden="true"></i>
                <div>
                    <div class="erpcp-metric-label">Base API URL</div>
                    <div class="erpcp-metric-val"><?php echo s($config->apiurl); ?></div>
                </div>
            </div>
            <div class="erpcp-metric">
                <i class="fa fa-clock-o erpcp-metric-icon" aria-hidden="true"></i>
                <div>
                    <div class="erpcp-metric-label">Timeout / SSL</div>
                    <div class="erpcp-metric-val"><?php echo (int)$config->timeout; ?>s / SSL: <?php echo !empty($config->sslverify) ? 'Verify' : 'Disabled'; ?></div>
                </div>
            </div>
            <div class="erpcp-metric">
                <i class="fa fa-lock erpcp-metric-icon" aria-hidden="true"></i>
                <div>
                    <div class="erpcp-metric-label">Session Login Lock</div>
                    <span class="<?php echo $loginlockenabled ? 'erpcp-pill-on' : 'erpcp-pill-off'; ?>">
                        <?php echo $loginlockenabled ? 'ENABLED (ON)' : 'DISABLED (OFF)'; ?>
                    </span>
                </div>
            </div>
            <div class="erpcp-metric">
                <i class="fa fa-cubes erpcp-metric-icon" aria-hidden="true"></i>
                <div>
                    <div class="erpcp-metric-label">Resource Re-use Switch</div>
                    <span class="<?php echo $reuseenabled ? 'erpcp-pill-on' : 'erpcp-pill-off'; ?>">
                        <?php echo $reuseenabled ? 'ENABLED (ON)' : 'DISABLED (OFF)'; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- 6 Grouped Action Cards -->
    <div class="erpcp-grid">
        <!-- 1. User Sync -->
        <section class="erpcp-card">
            <div class="erpcp-card-header">
                <i class="fa fa-users" aria-hidden="true"></i>
                <span>User Sync</span>
            </div>
            <div class="erpcp-card-body">
                <p class="erpcp-card-desc">Synchronize user records between ERP and Moodle for <?php echo s($config->companyname); ?>.</p>
                <div class="erpcp-actions">
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_single_student.php', $params); ?>" class="erpcp-action-btn">
                        <span class="erpcp-action-icon"><i class="fa fa-search"></i></span>
                        <span>Individual User Lookup &amp; Sync</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_students.php', ['action' => 'sync', 'companyid' => $companyid]); ?>" class="erpcp-action-btn">
                        <span class="erpcp-action-icon"><i class="fa fa-users"></i></span>
                        <span>Bulk Sync All Students</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="erpcp-sublinks">
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_staff.php', $params); ?>"><i class="fa fa-id-badge me-1"></i>Sync Staff / Lecturers</a>
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_students.php', ['action' => 'update_emails', 'companyid' => $companyid]); ?>"><i class="fa fa-envelope me-1"></i>Update Emails</a>
                </div>
            </div>
        </section>

        <!-- 2. Courses & Sessions -->
        <section class="erpcp-card">
            <div class="erpcp-card-header">
                <i class="fa fa-book" aria-hidden="true"></i>
                <span>Courses &amp; Sessions</span>
            </div>
            <div class="erpcp-card-body">
                <p class="erpcp-card-desc">Manage session categories and map active courses.</p>
                <div class="erpcp-actions">
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_session.php', $params); ?>" class="erpcp-action-btn">
                        <span class="erpcp-action-icon"><i class="fa fa-calendar"></i></span>
                        <span>Create / Manage Session Category</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_courses.php', $params); ?>" class="erpcp-action-btn">
                        <span class="erpcp-action-icon"><i class="fa fa-sitemap"></i></span>
                        <span>Map Active Courses</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>

        <!-- 3. Resources -->
        <section class="erpcp-card">
            <div class="erpcp-card-header">
                <i class="fa fa-cubes" aria-hidden="true"></i>
                <span>Resources</span>
            </div>
            <div class="erpcp-card-body">
                <p class="erpcp-card-desc">Manage and reuse course resources efficiently.</p>
                <div class="erpcp-actions">
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_reuse_courses.php', ['tab' => 'single', 'companyid' => $companyid]); ?>" class="erpcp-action-btn">
                        <span class="erpcp-action-icon"><i class="fa fa-refresh"></i></span>
                        <span>Resource Re-use (Cat A &rarr; B)</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_delete_resources.php', $params); ?>" class="erpcp-action-btn">
                        <span class="erpcp-action-icon"><i class="fa fa-trash"></i></span>
                        <span>Resource Deletion Endpoint</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>

        <!-- 4. Enrolment -->
        <section class="erpcp-card">
            <div class="erpcp-card-header">
                <i class="fa fa-graduation-cap" aria-hidden="true"></i>
                <span>Enrolment</span>
            </div>
            <div class="erpcp-card-body">
                <p class="erpcp-card-desc">Handle student enrolment and bulk registration.</p>
                <div class="erpcp-actions">
                    <a href="<?php echo new moodle_url('/local/erpsynch/self_enrol.php', $params); ?>" class="erpcp-action-btn">
                        <span class="erpcp-action-icon"><i class="fa fa-external-link"></i></span>
                        <span>Student Self-Enrolment</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_enrolments.php', $params); ?>" class="erpcp-action-btn">
                        <span class="erpcp-action-icon"><i class="fa fa-user-plus"></i></span>
                        <span>Bulk Enrolment Sync</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>

        <!-- 5. Passwords & Access -->
        <section class="erpcp-card">
            <div class="erpcp-card-header">
                <i class="fa fa-key" aria-hidden="true"></i>
                <span>Passwords &amp; Access</span>
            </div>
            <div class="erpcp-card-body">
                <p class="erpcp-card-desc">Manage user account passwords and access.</p>
                <div class="erpcp-actions">
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_reset_passwords.php', $params); ?>" class="erpcp-action-btn is-accent">
                        <span class="erpcp-action-icon"><i class="fa fa-lock"></i></span>
                        <span>Group Password Reset</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>

        <!-- 6. Utilities -->
        <section class="erpcp-card">
            <div class="erpcp-card-header">
                <i class="fa fa-cog" aria-hidden="true"></i>
                <span>Utilities</span>
            </div>
            <div class="erpcp-card-body">
                <p class="erpcp-card-desc">Additional tools for system management.</p>
                <div class="erpcp-actions">
                    <a href="<?php echo new moodle_url('/local/erpsynch/sync_category_enrolments.php', $params); ?>" class="erpcp-action-btn">
                        <span class="erpcp-action-icon"><i class="fa fa-refresh"></i></span>
                        <span>Student Courses Auto-Sync/Update</span>
                        <i class="fa fa-angle-right erpcp-action-chevron" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>
    </div>
</div>

<?php
echo $OUTPUT->footer();

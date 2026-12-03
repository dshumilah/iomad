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
 * Language strings for local_erpsynch.
 *
 * @package     local_erpsynch
 * @copyright   2026 ABNO Softwares Int <dev@abnosoftwares.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'ERP Synchronization';
$string['settings_heading'] = 'ERP API Configuration & Sync Settings';

// Theme & Color Headings
$string['theme_heading'] = 'User Interface Color Settings';
$string['theme_heading_desc'] = 'Customize the color scheme of the ERP Synchronization control panel and dashboard buttons.';

$string['primarycolor'] = 'Primary UI Color Code';
$string['primarycolor_desc'] = 'Hex color code used for main dashboard headers, primary buttons, and card borders (Default: #1a568c).';

$string['accentcolor'] = 'Accent UI Color Code';
$string['accentcolor_desc'] = 'Hex color code used for highlights, badges, and secondary action buttons (Default: #0f6cbf).';

// Active Session Portal Login Lock Headings
$string['sessionlock_heading'] = 'Active Session Portal Login Restriction';
$string['sessionlock_heading_desc'] = 'Restrict student login access to only students with registered units in the current active session.';

$string['sessionloginlock'] = 'Lock Portal Login to Active Session Enrolled Students (ON/OFF)';
$string['sessionloginlock_desc'] = 'When enabled (ON), students who do NOT have registered units for the active academic session will be restricted from logging into the portal.';

$string['sessionlock_message'] = 'Custom Login Lockout Message';
$string['sessionlock_message_desc'] = 'Notification message displayed to students who are restricted from logging in.';

// Course Resource Re-use Headings
$string['reuse_heading'] = 'Course Resource Re-use & Content Copying Settings';
$string['reuse_heading_desc'] = 'Enable or disable bulk/single course resource re-use from Primary Category to Secondary Category.';

$string['enableresourcereuse'] = 'Enable Course Resource Re-use & Content Duplication (ON/OFF)';
$string['enableresourcereuse_desc'] = 'When enabled (ON), administrators can auto-map courses by shortname from Primary Category A to Secondary Category B and copy resources.';

// Password Reset Security Headings
$string['resetsecurity_heading'] = 'Super-Admin Group Password Reset Security Settings';
$string['resetsecurity_heading_desc'] = 'Configure the Super-Admin defined security password required to authorize bulk password resets for Students or Staff.';

$string['resetsecretpassword'] = 'Super-Admin Security Password for Resets';
$string['resetsecretpassword_desc'] = 'Super-Admin defined password required to authorize bulk user account password resets for Students or Staff (Default: ResetSecret@2026).';

$string['deletionsecretpassword'] = 'Resource Deletion Confirmation Security Password';
$string['deletionsecretpassword_desc'] = 'Super-Admin defined security password required to authorize resource/activity purges for units, subjects, or course categories (Default: DeleteSecret@2026).';

// Endpoints Headings
$string['endpoints_heading'] = 'ERP API Endpoint URIs';
$string['endpoints_heading_desc'] = 'Define relative API endpoints for specific ERP synchronization tasks.';

$string['students_endpoint'] = 'Students Endpoint';
$string['students_endpoint_desc'] = 'Relative endpoint URL to fetch student accounts (Default: courses/getstudents).';

$string['staff_endpoint'] = 'Staff / Lecturers Endpoint';
$string['staff_endpoint_desc'] = 'Relative endpoint URL to fetch staff user accounts (Default: courses/getstaffs).';

$string['session_endpoint'] = 'Active Session Endpoint';
$string['session_endpoint_desc'] = 'Relative endpoint URL to fetch active academic term/session info (Default: session/current).';

$string['courses_endpoint'] = 'Active Registered Courses Endpoint';
$string['courses_endpoint_desc'] = 'Relative endpoint URL to fetch active courses for the session (Default: courses/getcourses).';

$string['enrolments_endpoint'] = 'Bulk Enrolments Endpoint';
$string['enrolments_endpoint_desc'] = 'Relative endpoint URL to fetch bulk student unit registrations (Default: enrolments/registered).';

$string['student_units_endpoint'] = 'Student Registered Units Endpoint';
$string['student_units_endpoint_desc'] = 'Relative endpoint URL for student self-service registered unit lookups (Default: courses/registeredunitcodes).';

// Headings
$string['connection_heading'] = 'ERP API Connection Settings';
$string['connection_heading_desc'] = 'Define the REST API endpoint and authentication credentials for connecting to your external ERP server.';

$string['options_heading'] = 'API Options';
$string['options_heading_desc'] = 'Configure cURL connection timeouts and security options.';

$string['sync_heading'] = 'Synchronization Settings';
$string['sync_heading_desc'] = 'Configure batching and automated synchronization schedules.';

$string['debug_heading'] = 'Debug Settings';
$string['debug_heading_desc'] = 'Enable verbose diagnostic logging for API and sync troubleshooting.';

// Setting Fields
$string['apiurl'] = 'ERP API URL';
$string['apiurl_desc'] = 'Base URL of the ERP REST API (e.g. https://erp.institution.ac.ke/api/v1/).';

$string['username'] = 'Username';
$string['username_desc'] = 'API authentication username for ERP REST requests.';

$string['password'] = 'Password';
$string['password_desc'] = 'API authentication password for ERP REST requests.';

$string['apikey'] = 'API Key / Token';
$string['apikey_desc'] = 'API Key or Bearer Token required by the ERP REST API (if applicable).';

$string['timeout'] = 'Connection Timeout (seconds)';
$string['timeout_desc'] = 'Maximum time in seconds to wait for ERP API network responses. Default is 30 seconds.';

$string['sslverify'] = 'Verify SSL Certificate';
$string['sslverify_desc'] = 'Enforce SSL certificate verification for HTTPS REST API requests. Recommended: Yes.';

$string['batchsize'] = 'Batch Size';
$string['batchsize_desc'] = 'Number of user or course records to process in a single synchronization batch. Default is 100.';

$string['autosync'] = 'Enable Automatic Synchronization';
$string['autosync_desc'] = 'Automatically trigger background user, course, and enrolment sync during Moodle cron executions.';

$string['debugmode'] = 'Enable Debug Mode';
$string['debugmode_desc'] = 'Log detailed API request payloads, headers, and debug messages to the Moodle error log.';

// UI Strings & Dashboard
$string['dashboard_title'] = 'ERP Synchronization Dashboard';
$string['dashboard_heading'] = 'ERP Integration Control Panel';
$string['status_connected'] = 'ERP API Connected Successfully!';
$string['status_disconnected'] = 'ERP API Connection Failed. Check settings.';

// Buttons & Labels
$string['btn_sync_students'] = 'Sync Students Only';
$string['btn_sync_staff'] = 'Sync Staff / Lecturers Only';
$string['btn_sync_session'] = 'Create Active Session Category';
$string['btn_sync_courses'] = 'Map Active Registered Courses';
$string['btn_sync_enrolments'] = 'Bulk Enrolment Sync';
$string['btn_self_enrol'] = 'Self Sync Registered Units';
$string['btn_reuse_courses'] = 'Course Resource Re-use (Cat A -> Cat B)';
$string['btn_test_connection'] = 'Test ERP Connection';
$string['manage_erpsynch'] = 'Manage ERP Synchronization';
$string['crontask'] = 'Scheduled ERP Synchronization Task';
$string['self_enrol_title'] = 'Student Self-Service Unit Enrolment';
$string['self_enrol_heading'] = 'Sync My Registered Units';
$string['reuse_title'] = 'Course Resource Re-use & Content Duplication';
$string['reuse_heading_ui'] = 'Course Resource Re-use Tool (Primary Category -> Secondary Category)';

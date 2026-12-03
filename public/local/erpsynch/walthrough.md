Walkthrough - Moodle ERP Synchronization Local Plugin (local_erpsynch)
The Moodle ERP Synchronization (local_erpsynch) plugin has been fully created under 
local_erpsynch/
.

📁 Key File Structure & Components
Component	File Path	Description
Plugin Version	
local_erpsynch/version.php
Plugin version metadata, maturity, and Moodle compatibility requirements.
Admin Settings	
local_erpsynch/settings.php
Registers all ERP configuration fields under Site Admin -> Plugins -> Local plugins -> ERP Sync.
Language Strings	
local_erpsynch/lang/en/local_erpsynch.php
English localized strings for admin settings, buttons, and status messages.
Capabilities & Access	
local_erpsynch/db/access.php
Defines local/erpsynch:manage capability for administrator permissions.
Scheduled Tasks	
local_erpsynch/db/tasks.php
Registers background cron task for automatic synchronization.
API Client	
local_erpsynch/classes/api_client.php
cURL wrapper supporting Bearer token, Basic Auth, connection timeout, and SSL verification.
Core Sync Logic	
local_erpsynch/classes/sync_manager.php
Orchestrates User creation, Session category mapping, Course sync, and Unit enrolments.
Helper Utilities	
local_erpsynch/classes/helper.php
Student/Staff payload formatting, user creation, session category generation, manual enrolments.
Cron Task Handler	
local_erpsynch/classes/task/cron_sync_task.php
Task runner executed by Moodle cron when autosync is enabled.
Control Panel UI	
local_erpsynch/index.php
Main Dashboard with ERP connection status card, trigger buttons, and setting shortcuts.
User Sync Page	
local_erpsynch/sync_users.php
Interactive script for triggering student and staff account creation.
Course Sync Page	
local_erpsynch/sync_courses.php
Interactive script for active session category creation and course mapping.
Enrolment Sync Page	
local_erpsynch/sync_enrolments.php
Interactive script for registering students into courses per ERP unit registration.
⚙️ Configured Settings (local_erpsynch)
Setting Key	Label	Default Value	Purpose
local_erpsynch | apiurl	ERP API URL	Empty	Base REST API URL of the ERP server.
local_erpsynch | username	Username	Empty	REST API username for Basic Auth.
local_erpsynch | password	Password	Empty	REST API password for Basic Auth.
local_erpsynch | apikey	API Key / Token	Empty	Bearer Token / API Key header.
local_erpsynch | timeout	Connection Timeout	30 seconds	Maximum wait time for cURL requests.
local_erpsynch | sslverify	Verify SSL Certificate	Yes (1)	Enforces SSL certificate check.
local_erpsynch | batchsize	Batch Size	100	Number of records per sync batch.
local_erpsynch | autosync	Enable Automatic Sync	Yes (1)	Enables background execution during cron.
local_erpsynch | debugmode	Enable Debug Mode	No (0)	Toggles verbose diagnostic logging.
🔐 Credentials & Synchronization Logic
Student Account Creation:
Username: Student Admission Number (lowercased, trimmed).
Initial Password: Student Admission Number (hashed with hash_internal_user_password).
Staff / Lecturer Account Creation:
Username: Employee Number (lowercased, trimmed).
Initial Password: National ID Number (hashed with hash_internal_user_password).
Academic Session & Course Category:
Queries ERP active session info (e.g. Term 1 2026, 01/01/2026 to 12/12/2026).
Automatically creates a matching Moodle Course Category if it does not exist.
Syncs courses/units for the session directly under that category.
Student Enrolments:
Compares registered unit codes per student in ERP against Moodle courses.
Enrolls students automatically into matching Moodle courses via manual enrolment.
🚀 Installation & Usage
Deploy Plugin Directory: Copy the 
local_erpsynch
 directory into your Moodle site's local/ folder (your_moodle_root/local/erpsynch).
Upgrade Database: Log into Moodle as Site Admin and visit Site Administration -> Notifications to install the plugin.
Configure API: Navigate to Site Administration -> Plugins -> Local plugins -> ERP Synchronization (/admin/settings.php?section=local_erpsynch) and set your ERP API URL and Credentials.
Access Control Panel: Visit /local/erpsynch/index.php to monitor connecti
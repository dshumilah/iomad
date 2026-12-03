<?php
// Cloud-ready Moodle / IOMAD 5.1 configuration for Vercel Container Images + Neon Postgres.
// Keeps local XAMPP config.php completely untouched.

unset($CFG);
global $CFG;
$CFG = new stdClass();

// Resolve database connection (defaults to Neon Postgres unpooled endpoint for Moodle advisory locks).
$dburl = getenv('DATABASE_URL_UNPOOLED')
    ?: getenv('POSTGRES_URL_NON_POOLING')
    ?: getenv('DATABASE_URL')
    ?: getenv('POSTGRES_URL')
    ?: '';

$dbtype = getenv('MOODLE_DBTYPE') ?: 'pgsql';
$dbhost = getenv('MOODLE_DBHOST') ?: getenv('PGHOST_UNPOOLED') ?: getenv('PGHOST') ?: getenv('POSTGRES_HOST') ?: '';
$dbname = getenv('MOODLE_DBNAME') ?: getenv('PGDATABASE') ?: getenv('POSTGRES_DATABASE') ?: '';
$dbuser = getenv('MOODLE_DBUSER') ?: getenv('PGUSER') ?: getenv('POSTGRES_USER') ?: '';
$dbpass = getenv('MOODLE_DBPASS') ?: getenv('PGPASSWORD') ?: getenv('POSTGRES_PASSWORD') ?: '';
$dbport = getenv('MOODLE_DBPORT') ?: '';

if ($dburl !== '' && ($dbhost === '' || $dbname === '' || $dbuser === '')) {
    $parts = parse_url($dburl);
    if (is_array($parts)) {
        if ($dbhost === '' && !empty($parts['host'])) {
            $dbhost = $parts['host'];
        }
        if ($dbport === '' && !empty($parts['port'])) {
            $dbport = (string) $parts['port'];
        }
        if ($dbname === '' && !empty($parts['path'])) {
            $dbname = ltrim($parts['path'], '/');
        }
        if ($dbuser === '' && !empty($parts['user'])) {
            $dbuser = rawurldecode($parts['user']);
        }
        if ($dbpass === '' && isset($parts['pass'])) {
            $dbpass = rawurldecode($parts['pass']);
        }
    }
}

$CFG->dbtype    = $dbtype;
$CFG->dblibrary = 'native';
$CFG->dbhost    = $dbhost;
$CFG->dbname    = $dbname;
$CFG->dbuser    = $dbuser;
$CFG->dbpass    = $dbpass;
$CFG->prefix    = getenv('MOODLE_DBPREFIX') ?: 'mdl_';

$CFG->dboptions = [
    'dbpersist' => 0,
    'dbport'    => $dbport !== '' ? (int) $dbport : ($dbtype === 'pgsql' ? 5432 : 3306),
    'dbsocket'  => '',
];

if ($dbtype === 'pgsql') {
    // Neon enforces SSL and handles UTF-8 / standard_conforming_strings natively.
    // Setting dbhandlesoptions=true avoids startup options flags rejected by managed Postgres endpoints.
    $CFG->dboptions['dbhandlesoptions'] = true;
    $CFG->dboptions['ssl'] = getenv('MOODLE_DBSSL') ?: 'require';
} else {
    $CFG->dboptions['dbcollation'] = 'utf8mb4_unicode_ci';
}

// Determine public HTTPS URL (supports production, preview URLs, and custom domains cleanly).
$explicitwwwroot = getenv('MOODLE_WWWROOT');
if (!empty($explicitwwwroot)) {
    $CFG->wwwroot = rtrim($explicitwwwroot, '/');
} else if (!empty($_SERVER['HTTP_HOST']) && preg_match('/^[a-z0-9.\-:]+$/i', $_SERVER['HTTP_HOST'])) {
    $scheme = (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'http') ? 'http' : 'https';
    $CFG->wwwroot = $scheme . '://' . $_SERVER['HTTP_HOST'];
} else {
    $vercelhost = getenv('VERCEL_PROJECT_PRODUCTION_URL') ?: getenv('VERCEL_URL') ?: 'localhost';
    $CFG->wwwroot = 'https://' . preg_replace('#^https?://#i', '', $vercelhost);
}

// Vercel terminates TLS at the edge and forwards HTTP to the container.
$CFG->sslproxy = (strpos($CFG->wwwroot, 'https://') === 0);

// Ephemeral dataroot on container /tmp (ensured on every cold start).
$CFG->dataroot = getenv('MOODLE_DATAROOT') ?: '/tmp/moodledata';
if (!is_dir($CFG->dataroot)) {
    @mkdir($CFG->dataroot, 0777, true);
}

$CFG->admin = 'admin';
$CFG->directorypermissions = 02777;

// Stateless container best practices: store sessions and locks in the database instead of local disk.
$CFG->dbsessions = 1;
if ($dbtype === 'pgsql') {
    $CFG->lock_factory = '\core\lock\postgres_lock_factory';
}

// Allow Vercel Schedules to invoke /admin/cron.php when CRON_SECRET is configured.
$cronsecret = getenv('CRON_SECRET');
if (!empty($cronsecret)) {
    $CFG->cronclionly = false;
    $CFG->cronremotepassword = $cronsecret;
}

// Optional debugging toggle via environment variable.
if (getenv('MOODLE_DEBUG') === '1') {
    @error_reporting(E_ALL);
    @ini_set('display_errors', '1');
    $CFG->debug = E_ALL;
    $CFG->debugdisplay = 1;
}

require_once(__DIR__ . '/lib/setup.php');
// There is no php closing tag in this file,
// it is intentional because it prevents trailing whitespace problems!

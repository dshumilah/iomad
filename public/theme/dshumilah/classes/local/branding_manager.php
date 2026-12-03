<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_dshumilah\local;

if (PHP_SAPI === 'cli' && !defined('MOODLE_INTERNAL')) {
    define('MOODLE_INTERNAL', true);
}

defined('MOODLE_INTERNAL') || die();

/**
 * Self-contained Giftech branding manager triggered automatically by theme_dshumilah.
 *
 * When theme_dshumilah is installed or active on any Moodle/IOMAD instance, this class:
 * 1. Scans installed English language files and writes/updates Moodle's official
 *    upgrade-safe local language pack ($CFG->dataroot/lang/en_local/*.php) replacing
 *    "IOMAD" / "Iomad" with "Giftech".
 * 2. Updates installation-time role names and descriptions in {role} to "Giftech".
 * 3. Purges Moodle's string and theme caches when changes are applied.
 *
 * @package    theme_dshumilah
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class branding_manager {

    /** Release stamp for the branding bundle. */
    public const BRANDING_VERSION = '2026120102';

    /**
     * Fast runtime check called on page render; applies branding if not yet applied
     * on the current server or if assets/language overrides were cleared.
     *
     * @return void
     */
    public static function ensure_applied(): void {
        global $CFG, $DB;

        if (empty($DB) || during_initial_install()) {
            return;
        }

        $cssmtime = (int) @filemtime($CFG->dirroot . '/theme/dshumilah/style/dshumilah.css');
        $tplmtime = (int) @filemtime($CFG->dirroot . '/theme/dshumilah/templates/block_iomad_company_admin/adminblock.mustache');
        $stamp = self::BRANDING_VERSION . '_' . $cssmtime . '_' . $tplmtime;

        $enlocalsentinel = $CFG->dataroot . '/lang/en_local/block_iomad_company_admin.php';
        if (get_config('theme_dshumilah', 'branding_stamp') === $stamp && is_readable($enlocalsentinel)) {
            return;
        }

        self::apply_giftech_branding($stamp);
    }

    /**
     * Apply Giftech language overrides into $CFG->dataroot/lang/en_local,
     * update role names in the database, and reset Moodle caches.
     *
     * @param string|null $stamp Optional stamp to persist.
     * @return void
     */
    public static function apply_giftech_branding(?string $stamp = null): void {
        global $CFG, $DB;

        if ($stamp === null) {
            $cssmtime = (int) @filemtime($CFG->dirroot . '/theme/dshumilah/style/dshumilah.css');
            $tplmtime = (int) @filemtime($CFG->dirroot . '/theme/dshumilah/templates/block_iomad_company_admin/adminblock.mustache');
            $stamp = self::BRANDING_VERSION . '_' . $cssmtime . '_' . $tplmtime;
        }

        self::sync_en_local_pack();
        self::sync_database_roles();

        if (!empty($DB)) {
            set_config('branding_stamp', $stamp, 'theme_dshumilah');
            if (($CFG->theme ?? '') === 'edutor') {
                set_config('theme', 'dshumilah');
            }
            if ($DB->get_manager()->table_exists('local_iomad_companies') &&
                $DB->record_exists('local_iomad_companies', ['theme' => 'edutor'])) {
                $DB->set_field('local_iomad_companies', 'theme', 'dshumilah', ['theme' => 'edutor']);
            }
        }

        if (function_exists('get_string_manager')) {
            get_string_manager()->reset_caches();
        }
        if (function_exists('theme_reset_all_caches')) {
            theme_reset_all_caches();
        }
    }

    /**
     * Scan installed English language files and write upgrade-safe overrides into
     * $CFG->dataroot/lang/en_local/ (and also update the local lang files if writable).
     *
     * @return void
     */
    public static function sync_en_local_pack(): void {
        global $CFG;

        $dirroot = str_replace('\\', '/', $CFG->dirroot);
        $dataroot = str_replace('\\', '/', $CFG->dataroot);

        $enlocaldir = $dataroot . '/lang/en_local';
        if (!is_dir($enlocaldir)) {
            @mkdir($enlocaldir, $CFG->directorypermissions ?? 0777, true);
        }

        // First copy any pre-bundled en_local files shipped inside theme/dshumilah/lang/en_local.
        $bundleddir = $dirroot . '/theme/dshumilah/lang/en_local';
        if (is_dir($bundleddir) && is_dir($enlocaldir) && strcasecmp($bundleddir, $enlocaldir) !== 0) {
            foreach (glob($bundleddir . '/*.php') ?: [] as $bundledfile) {
                @copy($bundledfile, $enlocaldir . '/' . basename($bundledfile));
            }
        }

        $patterns = [
            $dirroot . '/admin/tool/iomad*/lang/en/*.php',
            $dirroot . '/blocks/iomad_*/lang/en/*.php',
            $dirroot . '/filter/iomad/lang/en/*.php',
            $dirroot . '/lang/en/role.php',
            $dirroot . '/local/iomad*/lang/en/*.php',
            $dirroot . '/local/report_*/lang/en/*.php',
            $dirroot . '/mod/iomadcertificate/lang/en/*.php',
            $dirroot . '/mod/trainingevent/lang/en/*.php',
            $dirroot . '/theme/dshumilah/lang/en/*.php',
            $dirroot . '/theme/iomad*/lang/en/*.php',
        ];

        $files = [];
        foreach ($patterns as $pattern) {
            $matched = glob($pattern);
            if (is_array($matched)) {
                foreach ($matched as $path) {
                    $files[$path] = $path;
                }
            }
        }

        foreach ($files as $filepath) {
            if (!is_readable($filepath)) {
                continue;
            }

            $string = [];
            include($filepath);
            if (empty($string) || !is_array($string)) {
                continue;
            }

            $overrides = [];
            foreach ($string as $key => $val) {
                if (!is_string($val)) {
                    continue;
                }
                if (preg_match('/\b(IOMAD|Iomad|iomad)\b/', $val)) {
                    $overrides[$key] = preg_replace('/\b(IOMAD|Iomad|iomad)\b/', 'Giftech', $val);
                } else if (strpos($val, 'Giftech') !== false) {
                    $overrides[$key] = $val;
                }
            }

            // Write upgrade-safe override file in $CFG->dataroot/lang/en_local/<filename>.
            if (!empty($overrides) && is_dir($enlocaldir)) {
                $basename = basename($filepath);
                $targetlocal = $enlocaldir . '/' . $basename;
                $php = "<?php\n// Auto-generated by theme_dshumilah Giftech branding manager.\ndefined('MOODLE_INTERNAL') || die();\n\n";
                foreach ($overrides as $k => $v) {
                    $php .= '$string[' . var_export($k, true) . '] = ' . var_export($v, true) . ";\n";
                }
                @file_put_contents($targetlocal, $php);
            }
        }
    }

    /**
     * Replace "IOMAD" / "Iomad" in installation-time database role names and descriptions.
     *
     * @return void
     */
    public static function sync_database_roles(): void {
        global $DB;

        if (empty($DB)) {
            return;
        }

        try {
            $roles = $DB->get_records_select(
                'role',
                "name LIKE '%IOMAD%' OR name LIKE '%Iomad%' OR description LIKE '%IOMAD%' OR description LIKE '%Iomad%'"
            );
            foreach ($roles as $role) {
                $role->name = preg_replace('/\bIOMAD\b/i', 'Giftech', (string) $role->name);
                $role->description = preg_replace('/\bIOMAD\b/i', 'Giftech', (string) $role->description);
                $DB->update_record('role', $role);
            }
        } catch (\Throwable $e) {
            // Ignore DB errors if role table is not yet initialised.
        }
    }
}

if (PHP_SAPI === 'cli' && basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'branding_manager.php') {
    global $CFG;
    $CFG = (object)[
        'dirroot' => dirname(__DIR__, 4),
        'dataroot' => dirname(__DIR__, 2),
        'directorypermissions' => 0777,
    ];
    branding_manager::sync_en_local_pack();
}

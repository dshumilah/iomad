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
 * Theme library functions for Dshumilah.
 *
 * @package    theme_dshumilah
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Serve theme files publicly (including per-company login landing images for logged-out visitors).
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_dshumilah_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_SYSTEM) {
        send_file_not_found();
    }

    if (!array_key_exists('cacheability', $options)) {
        $options['cacheability'] = 'public';
    }

    if ($filearea === 'companyloginbg') {
        $itemid = (int) array_shift($args);
        $filename = array_pop($args);
        $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

        $fs = get_file_storage();
        $file = $fs->get_file($context->id, 'theme_dshumilah', 'companyloginbg', $itemid, $filepath, $filename);
        if (!$file || $file->is_directory()) {
            send_file_not_found();
        }
        send_stored_file($file, 86400, 0, $forcedownload, $options);
        return true;
    }

    if (in_array($filearea, ['logo', 'backgroundimage', 'loginbackgroundimage'], true)) {
        $theme = theme_config::load('dshumilah');
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    }

    send_file_not_found();
}

/**
 * Resolve the login landing background image URL for the active institution (company) or main site.
 *
 * @param int $companyid Active IOMAD company ID (0 for main site).
 * @return string Absolute image URL.
 */
function theme_dshumilah_get_login_landing_image_url(int $companyid = 0): string {
    global $CFG;

    $systemcontext = context_system::instance();

    // 1. Check institution-specific uploaded login landing image.
    if ($companyid > 0) {
        $fs = get_file_storage();
        $files = $fs->get_area_files($systemcontext->id, 'theme_dshumilah', 'companyloginbg', $companyid, 'itemid, filepath, filename', false);
        foreach ($files as $file) {
            if ($file->is_valid_image()) {
                return moodle_url::make_pluginfile_url(
                    $systemcontext->id,
                    'theme_dshumilah',
                    'companyloginbg',
                    $companyid,
                    $file->get_filepath(),
                    $file->get_filename()
                )->out(false);
            }
        }
    }

    // 2. Fallback to theme's default GIFTECH campus hero image.
    $defaultpath = $CFG->dirroot . '/theme/dshumilah/pix/login-bg-default.jpg';
    $ver = is_readable($defaultpath) ? filemtime($defaultpath) : 1;
    return $CFG->wwwroot . '/theme/dshumilah/pix/login-bg-default.jpg?v=' . $ver;
}

/**
 * Normalise a hex colour string (#rgb or #rrggbb) or return empty string if invalid.
 *
 * @param mixed $colour
 * @return string
 */
function theme_dshumilah_normalise_colour($colour): string {
    $colour = trim((string) $colour);
    if (!preg_match('/^#?(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $colour)) {
        return '';
    }
    return '#' . strtolower(ltrim($colour, '#'));
}

/**
 * Get a per-company Dshumilah appearance colour (e.g. 'iconcolor', 'activetabcolor').
 *
 * @param int $companyid
 * @param string $key
 * @return string
 */
function theme_dshumilah_get_company_colour(int $companyid, string $key): string {
    if ($companyid <= 0) {
        return '';
    }
    $value = get_config('theme_dshumilah', 'company_' . $companyid . '_' . $key);
    return theme_dshumilah_normalise_colour($value ?: '');
}

/**
 * Save or clear a per-company Dshumilah appearance colour.
 *
 * @param int $companyid
 * @param string $key
 * @param mixed $colour
 * @return void
 */
function theme_dshumilah_set_company_colour(int $companyid, string $key, $colour): void {
    if ($companyid <= 0) {
        return;
    }
    $configname = 'company_' . $companyid . '_' . $key;
    $normalised = theme_dshumilah_normalise_colour($colour);
    if ($normalised !== '') {
        set_config($configname, $normalised, 'theme_dshumilah');
    } else {
        unset_config($configname, 'theme_dshumilah');
    }
}

<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

/**
 * Post-installation hook for theme_dshumilah.
 * Automatically applies Giftech branding when theme_dshumilah is installed on a Moodle/IOMAD system.
 *
 * @return bool
 */
function xmldb_theme_dshumilah_install(): bool {
    \theme_dshumilah\local\branding_manager::apply_giftech_branding();
    return true;
}

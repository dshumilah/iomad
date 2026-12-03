<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade hook for theme_dshumilah.
 * Re-applies Giftech branding and syncs en_local overrides whenever theme_dshumilah is upgraded.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_theme_dshumilah_upgrade($oldversion): bool {
    \theme_dshumilah\local\branding_manager::apply_giftech_branding();
    return true;
}

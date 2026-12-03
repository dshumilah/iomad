<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * IOMAD / Giftech Dashboard menu items for local_erpsynch.
 *
 * @package   local_erpsynch
 * @copyright 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Register ERP Integration Control Panel and Per-Institution API Settings in the Giftech Dashboard.
 *
 * @return array
 */
function local_erpsynch_menu(): array {
    return [
        'erpsynch_controlpanel' => [
            'category' => 'CompanyAdmin',
            'tab' => 1,
            'name' => get_string('dashboard_title', 'local_erpsynch'),
            'url' => '/local/erpsynch/index.php',
            'cap' => 'local/erpsynch:manage',
            'icondefault' => 'company',
            'style' => 'company',
            'icon' => 'fa-refresh',
            'iconsmall' => 'fa-plug',
        ],
        'erpsynch_companyapi' => [
            'category' => 'CompanyAdmin',
            'tab' => 1,
            'name' => 'Institution ERP API Endpoints',
            'url' => '/local/erpsynch/company_settings.php',
            'cap' => 'local/erpsynch:manage',
            'icondefault' => 'company',
            'style' => 'company',
            'icon' => 'fa-server',
            'iconsmall' => 'fa-cog',
        ],
    ];
}

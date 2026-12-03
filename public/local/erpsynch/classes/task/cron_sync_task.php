<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_erpsynch\task;

defined('MOODLE_INTERNAL') || die();

use core\task\scheduled_task;
use local_erpsynch\company_config;
use local_erpsynch\sync_manager;

/**
 * Multitenant scheduled cron task for local_erpsynch automatic synchronization.
 * Loops through each IOMAD institution and runs sync against that institution's configured API endpoint.
 *
 * @package     local_erpsynch
 * @copyright   2026
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cron_sync_task extends scheduled_task {

    /**
     * Return human-readable task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('crontask', 'local_erpsynch');
    }

    /**
     * Task execution logic per IOMAD institution.
     */
    public function execute() {
        $companies = company_config::get_all_companies();
        $targets = [];

        if (!empty($companies)) {
            foreach ($companies as $comp) {
                $targets[] = (int)$comp->id;
            }
        } else {
            $targets[] = 0;
        }

        foreach ($targets as $companyid) {
            $cfg = company_config::get_effective_config($companyid);
            if (empty($cfg->enabled) || empty($cfg->autosync)) {
                mtrace("local_erpsynch: Skipping {$cfg->companyname} (disabled or autosync off).");
                continue;
            }

            mtrace("local_erpsynch: Starting ERP sync for [{$cfg->companyname}] via {$cfg->apiurl}...");
            $manager = new sync_manager($companyid);

            $studres = $manager->sync_students();
            mtrace("local_erpsynch [{$cfg->companyname}] Students: " . ($studres['message'] ?? 'Done'));

            $staffres = $manager->sync_staff();
            mtrace("local_erpsynch [{$cfg->companyname}] Staff: " . ($staffres['message'] ?? 'Done'));

            $courseres = $manager->map_active_courses();
            mtrace("local_erpsynch [{$cfg->companyname}] Courses: " . ($courseres['message'] ?? 'Done'));

            $enrolres = $manager->sync_bulk_enrolments();
            mtrace("local_erpsynch [{$cfg->companyname}] Enrolments: " . ($enrolres['message'] ?? 'Done'));
        }

        mtrace("local_erpsynch: Multitenant ERP synchronization task finished.");
    }
}

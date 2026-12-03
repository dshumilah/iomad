<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

if (class_exists('\theme_dshumilah\local\branding_manager')) {
    \theme_dshumilah\local\branding_manager::ensure_applied();
}

$THEME->name = 'dshumilah';
// Include Boost explicitly so Moodle can resolve its layout templates. Theme
// layout lookup checks direct parents and does not walk the parent chain.
$THEME->parents = ['iomadboost', 'boost'];
$THEME->sheets = ['dshumilah'];
$THEME->editor_sheets = ['iomad'];
$THEME->usefallback = true;
$THEME->isiomadtheme = true;
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->enable_dock = false;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
$THEME->activityheaderconfig = ['notitle' => true];

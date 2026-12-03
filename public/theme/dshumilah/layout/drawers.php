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
 * Dshumilah drawer layout with fixed left vertical navigation sidebar and dashboard greeting.
 *
 * @package   theme_dshumilah
 * @copyright 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/behat/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

// Add block button in editing mode.
$addblockbutton = $OUTPUT->addblockbutton();

if (isloggedin()) {
    $courseindexopen = (get_user_preferences('drawer-open-index', true) == true);
    $blockdraweropen = (get_user_preferences('drawer-open-block') == true);
} else {
    $courseindexopen = false;
    $blockdraweropen = false;
}

if (defined('BEHAT_SITE_RUNNING') && get_user_preferences('behat_keep_drawer_closed') != 1) {
    $blockdraweropen = true;
}

$extraclasses = ['uses-drawers', 'edutor-app-shell'];
if ($courseindexopen) {
    $extraclasses[] = 'drawer-open-index';
}

$blockshtml = $OUTPUT->blocks('side-pre');
$hasblocks = (strpos($blockshtml, 'data-block=') !== false || !empty($addblockbutton));
if (!$hasblocks) {
    $blockdraweropen = false;
}
$courseindex = core_course_drawer();
if (!$courseindex) {
    $courseindexopen = false;
}

$bodyattributes = $OUTPUT->body_attributes($extraclasses);
$forceblockdraweropen = $OUTPUT->firstview_fakeblocks();

$secondarynavigation = false;
$overflow = '';
if ($PAGE->has_secondary_navigation()) {
    $tablistnav = $PAGE->has_tablist_secondary_navigation();
    $moremenu = new \core\navigation\output\more_menu($PAGE->secondarynav, 'nav-tabs', true, $tablistnav);
    $secondarynavigation = $moremenu->export_for_template($OUTPUT);
    $overflowdata = $PAGE->secondarynav->get_overflow_menu_data();
    if (!is_null($overflowdata)) {
        $overflow = $overflowdata->export_for_template($OUTPUT);
    }
}

$primary = new core\navigation\output\primary($PAGE);
$renderer = $PAGE->get_renderer('core');
$primarymenu = $primary->export_for_template($renderer);
$buildregionmainsettings = !$PAGE->include_region_main_settings_in_header_actions() && !$PAGE->has_secondary_navigation();
$regionmainsettingsmenu = $buildregionmainsettings ? $OUTPUT->region_main_settings_menu() : false;

$header = $PAGE->activityheader;
$headercontent = $header->export_for_template($renderer);

// Build left sidebar navigation items with outline icons and desired ordering.
$rawprimarynav = $primarymenu['mobileprimarynav'] ?? [];
$currentpath = $PAGE->url->get_path();
$isiomaddashboard = strpos($currentpath, '/blocks/iomad_company_admin/') !== false;

$iconmap = [
    'home' => 'fa-home',
    'myhome' => 'fa-tachometer',
    'mycourses' => 'fa-book',
    'courses' => 'fa-book',
    'ioaddashboardnode' => 'fa-university',
    'siteadminnode' => 'fa-cog',
    'calendar' => 'fa-calendar',
];

$sortweight = [
    'home' => 10,
    'myhome' => 20,
    'mycourses' => 30,
    'courses' => 30,
    'ioaddashboardnode' => 40,
    'siteadminnode' => 50,
];

$sidebarnav = [];
$hasHomenode = false;
$idx = 100;
foreach ($rawprimarynav as $item) {
    $itemarr = (array) $item;
    $key = $itemarr['key'] ?? '';
    if ($key === 'home') {
        $hasHomenode = true;
    }
    $itemarr['faicon'] = $iconmap[$key] ?? 'fa-compass';
    $itemarr['sortorder'] = $sortweight[$key] ?? ($idx++);
    if ($isiomaddashboard) {
        $itemarr['isactive'] = ($key === 'ioaddashboardnode');
    }
    if (!empty($itemarr['text'])) {
        $itemarr['text'] = preg_replace('/\bIOMAD\b/i', 'Giftech', (string) $itemarr['text']);
    }
    if (!empty($itemarr['title'])) {
        $itemarr['title'] = preg_replace('/\bIOMAD\b/i', 'Giftech', (string) $itemarr['title']);
    }
    if (!empty($itemarr['url']) && $itemarr['url'] instanceof moodle_url) {
        $itemarr['url'] = $itemarr['url']->out(false);
    }
    $sidebarnav[] = $itemarr;
}

if (!$hasHomenode) {
    $homeurl = new moodle_url('/', ['redirect' => 0]);
    $sidebarnav[] = [
        'key' => 'home',
        'text' => get_string('home'),
        'title' => get_string('home'),
        'url' => $homeurl->out(false),
        'faicon' => 'fa-home',
        'isactive' => ($PAGE->pagelayout === 'frontpage'),
        'sortorder' => 10,
    ];
}

usort($sidebarnav, static function(array $a, array $b): int {
    return ($a['sortorder'] ?? 100) <=> ($b['sortorder'] ?? 100);
});

// Determine greeting banner for dashboard and IOMAD dashboard pages.
$isdashboardpage = in_array($PAGE->pagelayout, ['mydashboard', 'frontpage'], true) || $isiomaddashboard;
$showgreeting = isloggedin() && !isguestuser() && $isdashboardpage;
$greetingname = '';
if ($showgreeting) {
    $greetingname = !empty($USER->firstname) ? format_string($USER->firstname) : fullname($USER);
}

// Resolve brand text for the top-left header when no image logo is uploaded.
global $DB;
\theme_dshumilah\local\branding_manager::ensure_applied();
$sitename = format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), "escape" => false]);
if (!empty($DB) && class_exists('\local_iomad\iomad')) {
    $companyid = \local_iomad\iomad::get_my_companyid(\context_system::instance(), false);
    if (!empty($companyid) && ($companyrec = $DB->get_record('local_iomad_companies', ['id' => $companyid]))) {
        if (!empty($companyrec->name)) {
            $sitename = format_string($companyrec->name);
        }
    }
}

// Build two-tone split wordmark (e.g. GIF + TECH / INNOVATORS).
$cleanbrand = trim(strip_tags($sitename));
if ($cleanbrand === '' || stripos($cleanbrand, 'moodle') !== false || stripos($cleanbrand, 'iomad') !== false || stripos($cleanbrand, 'giftech') !== false) {
    $brandprefix = 'GIF';
    $brandaccent = 'TECH';
    $brandsubtitle = 'INNOVATORS';
    $brandletter = 'G';
} else {
    $words = preg_split('/\s+/', $cleanbrand);
    $firstword = strtoupper($words[0] ?? 'GIFTECH');
    $splitpos = max(2, (int) floor(strlen($firstword) / 2));
    $brandprefix = substr($firstword, 0, $splitpos);
    $brandaccent = substr($firstword, $splitpos);
    $brandsubtitle = count($words) > 1 ? strtoupper(implode(' ', array_slice($words, 1))) : 'INNOVATORS';
    $brandletter = substr($firstword, 0, 1);
}

$templatecontext = [
    'sitename' => $sitename,
    'brandprefix' => $brandprefix,
    'brandaccent' => $brandaccent,
    'brandsubtitle' => $brandsubtitle,
    'brandletter' => $brandletter,
    'output' => $OUTPUT,
    'sidepreblocks' => $blockshtml,
    'hasblocks' => $hasblocks,
    'bodyattributes' => $bodyattributes,
    'courseindexopen' => $courseindexopen,
    'blockdraweropen' => $blockdraweropen,
    'courseindex' => $courseindex,
    'primarymoremenu' => $primarymenu['moremenu'],
    'secondarymoremenu' => $secondarynavigation ?: false,
    'mobileprimarynav' => $primarymenu['mobileprimarynav'],
    'sidebarnav' => $sidebarnav,
    'hassidebarnav' => !empty($sidebarnav),
    'showgreeting' => $showgreeting,
    'greetinglabel' => 'DASHBOARD',
    'greetingname' => $greetingname,
    'usermenu' => $primarymenu['user'],
    'langmenu' => $primarymenu['lang'],
    'forceblockdraweropen' => $forceblockdraweropen,
    'regionmainsettingsmenu' => $regionmainsettingsmenu,
    'hasregionmainsettingsmenu' => !empty($regionmainsettingsmenu),
    'overflow' => $overflow,
    'headercontent' => $headercontent,
    'addblockbutton' => $addblockbutton,
];

echo $OUTPUT->render_from_template('theme_boost/drawers', $templatecontext);

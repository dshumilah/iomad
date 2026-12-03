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
 * Dshumilah login page layout with institution-aware landing image and hero showcase.
 *
 * @package   theme_dshumilah
 * @copyright 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG, $DB, $SESSION, $SITE, $PAGE, $OUTPUT;

require_once($CFG->dirroot . '/theme/dshumilah/lib.php');

if (class_exists('\theme_dshumilah\local\branding_manager')) {
    \theme_dshumilah\local\branding_manager::ensure_applied();
}

// Resolve active IOMAD company on the login page (via URL ?id=&code=, hostname, or session).
$companyid = 0;
$companyrec = null;

if (!empty($DB) && $DB->get_manager()->table_exists('local_iomad_companies')) {
    $wantedid = optional_param('id', 0, PARAM_INT);
    if ($wantedid > 0) {
        $companyrec = $DB->get_record('local_iomad_companies', ['id' => $wantedid]);
    }
    if (!$companyrec && !empty($_SERVER['SERVER_NAME'])) {
        $companyrec = $DB->get_record('local_iomad_companies', ['hostname' => $_SERVER['SERVER_NAME']]);
    }
    if (!$companyrec && !empty($SESSION->company) && !empty($SESSION->company->id)) {
        $companyrec = $DB->get_record('local_iomad_companies', ['id' => (int) $SESSION->company->id]);
    }
    if (!$companyrec && !empty($SESSION->currenteditingcompany)) {
        $companyrec = $DB->get_record('local_iomad_companies', ['id' => (int) $SESSION->currenteditingcompany]);
    }
    if ($companyrec) {
        $companyid = (int) $companyrec->id;
    }
}

$landingimageurl = theme_dshumilah_get_login_landing_image_url($companyid);

// Resolve institution brand name & logo.
$iscompanyportal = ($companyid > 0 && !empty($companyrec));
$institutionname = 'GIFTECH Innovators';
$companylogourl = '';

if ($iscompanyportal) {
    $institutionname = format_string($companyrec->name);
    $logo = $OUTPUT->get_logo_url(null, 120);
    if (!$logo) {
        $logo = $OUTPUT->get_compact_logo_url(160, 120);
    }
    if ($logo) {
        $companylogourl = $logo->out(false);
    }
} else {
    $cleanname = trim(strip_tags(format_string($SITE->fullname, true, ['context' => context_course::instance(SITEID)])));
    if ($cleanname !== '' && stripos($cleanname, 'moodle') === false && stripos($cleanname, 'iomad') === false) {
        $institutionname = $cleanname;
    }
}

// Split brand wordmark for the hero top-left lockup.
$cleanbrand = trim(strip_tags($institutionname));
if ($cleanbrand === '' || stripos($cleanbrand, 'giftech') !== false || stripos($cleanbrand, 'moodle') !== false || stripos($cleanbrand, 'iomad') !== false) {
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
    $brandsubtitle = count($words) > 1 ? strtoupper(implode(' ', array_slice($words, 1))) : 'LEARNING PORTAL';
    $brandletter = substr($firstword, 0, 1);
}

$extraclasses = ['dshumilah-login-page'];
if ($iscompanyportal) {
    $extraclasses[] = 'dshumilah-company-login';
}

$bodyattributes = $OUTPUT->body_attributes($extraclasses);

$templatecontext = [
    'sitename' => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), "escape" => false]),
    'institutionname' => $institutionname,
    'companylogourl' => $companylogourl,
    'hascompanylogo' => !empty($companylogourl),
    'brandprefix' => $brandprefix,
    'brandaccent' => $brandaccent,
    'brandsubtitle' => $brandsubtitle,
    'brandletter' => $brandletter,
    'landingimageurl' => $landingimageurl,
    'output' => $OUTPUT,
    'bodyattributes' => $bodyattributes,
];

echo $OUTPUT->render_from_template('theme_boost/login', $templatecontext);

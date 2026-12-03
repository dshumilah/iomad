<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_dshumilah\output;

use local_iomad\iomad;

defined('MOODLE_INTERNAL') || die();

/**
 * Standalone Dshumilah core renderer for tenant-aware Primary & Secondary colours and Giftech branding.
 *
 * @package    theme_dshumilah
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_iomadboost\output\core_renderer {

    /**
     * Inject tenant Primary/Navbar (--edutor-header), Secondary/Accent (--edutor-primary),
     * and auto-derived soft surface tint (--edutor-secondary) CSS variables.
     *
     * @return string HTML fragment.
     */
    public function standard_head_html() {
        global $PAGE, $DB, $CFG;

        // Ensure Giftech branding and en_local language overrides are active on this server.
        \theme_dshumilah\local\branding_manager::ensure_applied();

        $css = '';
        $normalisecolour = static function($colour): string {
            $colour = trim((string)$colour);
            if (!preg_match('/^#?(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $colour)) {
                return '';
            }
            return '#' . ltrim($colour, '#');
        };
        $colourchannels = static function(string $colour): array {
            $hex = ltrim($colour, '#');
            if (strlen($hex) === 3) {
                $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
            }
            return [
                hexdec(substr($hex, 0, 2)),
                hexdec(substr($hex, 2, 2)),
                hexdec(substr($hex, 4, 2)),
            ];
        };
        $luminanceof = static function(int $r, int $g, int $b): float {
            $lin = static function($c): float {
                $c /= 255;
                return $c <= 0.04045 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
            };
            return 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
        };
        $softtintof = static function(int $r, int $g, int $b, float $alpha = 0.11): string {
            $tr = (int) round(255 * (1 - $alpha) + $r * $alpha);
            $tg = (int) round(255 * (1 - $alpha) + $g * $alpha);
            $tb = (int) round(255 * (1 - $alpha) + $b * $alpha);
            return sprintf('#%02x%02x%02x', $tr, $tg, $tb);
        };

        if (!empty($DB) && !during_initial_install() && class_exists('\local_iomad\iomad') &&
            $DB->get_manager()->table_exists('local_iomad_companies')) {
            $companyid = iomad::get_my_companyid(\context_system::instance(), false);
            if (!empty($companyid) && ($company = $DB->get_record('local_iomad_companies', ['id' => $companyid]))) {
                $headingcolor = $normalisecolour($company->headingcolor ?? '');
                $sidebarcolor = $normalisecolour($company->bgcolor_header ?? '');
                $maincolor = $normalisecolour($company->maincolor ?? '');
                $linkcolor = $normalisecolour($company->linkcolor ?? '');
                $iconcolor = $normalisecolour(get_config('theme_dshumilah', 'company_' . $companyid . '_iconcolor') ?: '');
                $activetabcolor = $normalisecolour(get_config('theme_dshumilah', 'company_' . $companyid . '_activetabcolor') ?: '');

                $vars = [];

                if (!$headingcolor && $maincolor && $linkcolor) {
                    [$mr, $mg, $mb] = $colourchannels($maincolor);
                    if ($luminanceof($mr, $mg, $mb) < 0.35) {
                        $headingcolor = $maincolor;
                        $maincolor = '';
                    }
                }

                if (!$linkcolor && $maincolor) {
                    [$mr, $mg, $mb] = $colourchannels($maincolor);
                    if ($luminanceof($mr, $mg, $mb) < 0.72) {
                        $linkcolor = $maincolor;
                        $maincolor = '';
                    }
                }

                if ($headingcolor) {
                    [$hr, $hg, $hb] = $colourchannels($headingcolor);
                    $islightheader = $luminanceof($hr, $hg, $hb) > 0.36;
                    $headertext = $islightheader ? '#0f172a' : '#ffffff';
                    $headerborder = $islightheader ? '#eef2f6' : 'rgba(255, 255, 255, 0.14)';
                    $headerdivider = $islightheader ? 'rgba(100, 116, 139, 0.22)' : 'rgba(255, 255, 255, 0.28)';
                    $vars[] = '--edutor-header: ' . $headingcolor;
                    $vars[] = '--edutor-navy: ' . $headingcolor;
                    $vars[] = '--edutor-header-text: ' . $headertext;
                    $vars[] = '--edutor-header-border: ' . $headerborder;
                    $vars[] = '--edutor-header-divider: ' . $headerdivider;
                    if (!$islightheader) {
                        $vars[] = '--edutor-header-accent: #ffffff';
                    }
                }

                if ($sidebarcolor) {
                    [$sr, $sg, $sb] = $colourchannels($sidebarcolor);
                    $islightsidebar = $luminanceof($sr, $sg, $sb) > 0.36;
                    $vars[] = '--edutor-sidebar-bg: ' . $sidebarcolor;
                    if ($islightsidebar) {
                        $vars[] = '--edutor-sidebar-text: #0f172a';
                        $vars[] = '--edutor-sidebar-border: rgba(15, 23, 42, 0.08)';
                        $vars[] = '--edutor-sidebar-hover-bg: var(--edutor-active-tab-bg, var(--edutor-secondary))';
                        $vars[] = '--edutor-sidebar-active-bg: var(--edutor-active-tab-bg, var(--edutor-secondary))';
                        $vars[] = '--edutor-sidebar-active-text: var(--edutor-active-tab, var(--edutor-primary))';
                        $vars[] = '--edutor-sidebar-decor-bg: var(--edutor-secondary)';
                    } else {
                        $vars[] = '--edutor-sidebar-text: #f1f5f9';
                        $vars[] = '--edutor-sidebar-border: rgba(255, 255, 255, 0.10)';
                        $vars[] = '--edutor-sidebar-hover-bg: rgba(255, 255, 255, 0.10)';
                        $vars[] = '--edutor-sidebar-active-bg: rgba(255, 255, 255, 0.16)';
                        $vars[] = '--edutor-sidebar-active-text: #ffffff';
                        $vars[] = '--edutor-sidebar-decor-bg: rgba(255, 255, 255, 0.07)';
                    }
                }

                if ($linkcolor) {
                    [$lr, $lg, $lb] = $colourchannels($linkcolor);
                    $autotint = $softtintof($lr, $lg, $lb, 0.11);
                    $vars[] = '--edutor-primary: ' . $linkcolor;
                    $vars[] = '--edutor-primary-rgb: ' . $lr . ', ' . $lg . ', ' . $lb;
                    $vars[] = '--bs-primary: ' . $linkcolor;
                    $vars[] = '--bs-primary-rgb: ' . $lr . ', ' . $lg . ', ' . $lb;
                    $vars[] = '--bs-link-color: ' . $linkcolor;
                    if (!$maincolor) {
                        $vars[] = '--edutor-secondary: ' . $autotint;
                        $vars[] = '--edutor-accent: ' . $autotint;
                    }
                }

                if ($maincolor) {
                    [$mr, $mg, $mb] = $colourchannels($maincolor);
                    $tint = $luminanceof($mr, $mg, $mb) >= 0.72 ? $maincolor : $softtintof($mr, $mg, $mb, 0.12);
                    $vars[] = '--edutor-secondary: ' . $tint;
                    $vars[] = '--edutor-accent: ' . $tint;
                }

                if ($iconcolor) {
                    [$ir, $ig, $ib] = $colourchannels($iconcolor);
                    $icontint = $softtintof($ir, $ig, $ib, 0.11);
                    $vars[] = '--edutor-icon-color: ' . $iconcolor;
                    $vars[] = '--edutor-icon-bg: ' . $icontint;
                }

                if ($activetabcolor) {
                    [$tr, $tg, $tb] = $colourchannels($activetabcolor);
                    $tabtint = $softtintof($tr, $tg, $tb, 0.11);
                    $vars[] = '--edutor-active-tab: ' . $activetabcolor;
                    $vars[] = '--edutor-active-tab-bg: ' . $tabtint;
                }

                if (!empty($vars)) {
                    $css .= ':root {' . implode('; ', $vars) . ';} ';
                }

                if (!empty($company->customcss)) {
                    $css .= $company->customcss . "\n";
                }

                // Ensure explicit company colour-picker settings win over legacy hardcoded rules in customcss.
                if ($headingcolor) {
                    $css .= 'body nav.navbar.edutor-topbar, body nav.navbar.bg-body, body nav.navbar.fixed-top, body .navbar.edutor-topbar.bg-body {'
                        . 'background-color: var(--edutor-header) !important; '
                        . 'background-image: none !important; '
                        . 'color: var(--edutor-header-text) !important; '
                        . 'border-bottom-color: var(--edutor-header-border) !important;'
                        . '} ';
                }

                if ($sidebarcolor) {
                    $css .= 'body aside.edutor-sidebar, body .edutor-sidebar {'
                        . 'background: var(--edutor-sidebar-bg) !important; '
                        . 'background-color: var(--edutor-sidebar-bg) !important; '
                        . 'border-right-color: var(--edutor-sidebar-border) !important;'
                        . '} ';
                }

                if ($linkcolor) {
                    $css .= 'body .iomad_company_admin { --im-brand: var(--edutor-primary); } ';
                }

                if ($iconcolor) {
                    $css .= 'body .iomad_company_admin .iomadlink_container .iomadicon { background: var(--edutor-icon-bg) !important; } '
                        . 'body .iomad_company_admin .iomadlink_container .iomadicon .fa-topic { color: var(--edutor-icon-color) !important; } '
                        . 'body .iomad_company_admin .iomadlink_container .iomadicon .fa-action { border-color: var(--edutor-icon-color) !important; color: var(--edutor-icon-color) !important; background: var(--edutor-icon-bg) !important; } '
                        . 'body .iomad_company_admin .iomadlink_container a:hover .iomadlink, '
                        . 'body .iomad_company_admin .iomadlink_container a:focus-visible .iomadlink, '
                        . 'body .iomad_company_admin .iomadlink_container a:hover .iomadlinkreports, '
                        . 'body .iomad_company_admin .iomadlink_container a:focus-visible .iomadlinkreports { border-color: var(--edutor-icon-color) !important; } ';
                }

                if ($activetabcolor) {
                    $css .= 'body .iomad_company_admin > .nav-tabs .nav-link.active, '
                        . 'body .iomad_company_admin > .nav-tabs .nav-link.active .fa, '
                        . 'body .iomad_company_admin > .nav-tabs .nav-link:hover, '
                        . 'body .iomad_company_admin > .nav-tabs .nav-link:hover .fa, '
                        . 'body .secondary-navigation .nav-tabs .nav-link.active, '
                        . 'body .secondary-navigation .nav-tabs .nav-link:hover, '
                        . 'body .secondary-navigation .nav-tabs .nav-link:focus-visible { color: var(--edutor-active-tab) !important; } '
                        . 'body .iomad_company_admin > .nav-tabs .nav-link.active, '
                        . 'body .secondary-navigation .nav-tabs .nav-link.active { border-bottom-color: var(--edutor-active-tab) !important; } '
                        . 'body .edutor-sidebar-link.active::before { background-color: var(--edutor-active-tab) !important; } ';
                }
            }
        }

        $output = \core_renderer::standard_head_html();

        $csspath = $CFG->dirroot . '/theme/dshumilah/style/dshumilah.css';
        $cssver = is_readable($csspath) ? filemtime($csspath) : time();
        $output .= '<link rel="stylesheet" href="' . $CFG->wwwroot . '/theme/dshumilah/style/dshumilah.css?v=' . $cssver . '" />';

        if ($css) {
            $output .= '<style id="dshumilah-tenant-vars">' . $css . '</style>';
        }

        return $output;
    }
}

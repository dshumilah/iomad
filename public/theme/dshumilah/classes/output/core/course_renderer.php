<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_dshumilah\output\core;

use context_course;
use core_course_category;
use core_course_list_element;
use html_writer;
use moodle_url;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/renderer.php');

/**
 * Custom course renderer for Dshumilah theme — renders the "Available Courses" catalog
 * with live search, category/level filters, progress bars, and Continue/Enroll CTAs.
 *
 * @package    theme_dshumilah
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_renderer extends \core_course_renderer {

    /**
     * Render the site frontpage with the modern Available Courses catalog.
     *
     * @return string
     */
    public function frontpage() {
        return $this->render_edutor_course_catalog();
    }

    /**
     * Render the Available Courses section.
     *
     * @return string
     */
    public function frontpage_available_courses() {
        return $this->render_edutor_course_catalog();
    }

    /**
     * Build the Available Courses catalog matching the Giftech Innovators design.
     *
     * @return string
     */
    protected function render_edutor_course_catalog(): string {
        global $CFG, $USER, $DB;

        $cards = [];
        $categories = [];

        // Fetch real courses visible in Moodle.
        try {
            $rawcourses = core_course_category::top()->get_courses([
                'recursive' => true,
                'summary' => true,
                'customfields' => true,
                'limit' => 50,
            ]);
        } catch (\Throwable $e) {
            $rawcourses = [];
        }

        $defaultthumbs = [
            $this->get_svg_data_uri('ai'),
            $this->get_svg_data_uri('scratch'),
            $this->get_svg_data_uri('robotics'),
        ];
        $defaultbadges = [
            ['icon' => 'fa-microchip', 'label' => 'AI for Kids & Teens', 'level' => 'Beginner', 'mode' => 'Self-paced'],
            ['icon' => 'fa-code', 'label' => 'Scratch & Block Coding', 'level' => 'Beginner', 'mode' => 'Self-paced'],
            ['icon' => 'fa-cogs', 'label' => 'Robotics Engineering', 'level' => 'Intermediate', 'mode' => 'Project-based'],
        ];

        $chelper = new \coursecat_helper();
        $idx = 0;
        foreach ($rawcourses as $course) {
            if ((int)$course->id === SITEID) {
                continue;
            }
            $preset = $defaultbadges[$idx % count($defaultbadges)];
            $catname = $preset['label'];
            if (!empty($course->category) && ($cat = core_course_category::get($course->category, IGNORE_MISSING))) {
                $catname = html_entity_decode(strip_tags(format_string($cat->name)), ENT_QUOTES, 'UTF-8');
            }
            $categories[$catname] = $catname;

            $imgurl = $this->resolve_course_image($course, $defaultthumbs[$idx % count($defaultthumbs)]);
            $summarytext = '';
            if ($course->has_summary()) {
                $summarytext = html_entity_decode(trim(strip_tags($chelper->get_course_formatted_summary($course))), ENT_QUOTES, 'UTF-8');
            }
            if ($summarytext === '') {
                $summarytext = 'Explore interactive lessons, hands-on projects, and guided assessments designed for learners.';
            }

            // Calculate lesson count from sections.
            $lessons = 8;
            if (!empty($DB)) {
                $sectioncount = $DB->count_records_select('course_sections', 'course = :cid AND section > 0 AND visible = 1', ['cid' => $course->id]);
                if ($sectioncount > 0) {
                    $lessons = $sectioncount;
                }
            }

            // Calculate user completion progress percentage.
            $progress = 0;
            $isenrolled = false;
            if (isloggedin() && !isguestuser()) {
                $context = context_course::instance($course->id);
                $isenrolled = is_enrolled($context, $USER->id, '', true);
                if ($isenrolled && class_exists('\core_completion\progress')) {
                    $pct = \core_completion\progress::get_course_progress_percentage(get_course($course->id), $USER->id);
                    if ($pct !== null) {
                        $progress = (int) round($pct);
                    }
                }
            }

            $courseurl = (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
            $coursetitle = html_entity_decode(strip_tags(format_string(get_course_display_name_for_list($course))), ENT_QUOTES, 'UTF-8');
            $cards[] = [
                'title' => $coursetitle,
                'category' => $catname,
                'badgeicon' => $preset['icon'],
                'summary' => $summarytext,
                'level' => $preset['level'],
                'lessons' => $lessons . ' Lessons',
                'mode' => $preset['mode'],
                'progress' => $progress,
                'inprogress' => ($progress > 0 || $isenrolled),
                'image' => $imgurl,
                'url' => $courseurl,
            ];
            $idx++;
        }

        // If the site has fewer than 3 courses, seed the 3 showcase technology courses from the design.
        $showcase = [
            [
                'title' => 'Artificial Intelligence (AI)',
                'category' => 'AI for Kids & Teens',
                'badgeicon' => 'fa-microchip',
                'summary' => 'Understand how intelligent systems recognize patterns, images, and speech, while learning to design ethical, responsible AI solutions.',
                'level' => 'Beginner',
                'lessons' => '8 Lessons',
                'mode' => 'Self-paced',
                'progress' => 62,
                'inprogress' => true,
                'image' => $this->get_svg_data_uri('ai'),
                'url' => (new moodle_url('/course/index.php'))->out(false),
            ],
            [
                'title' => 'Scratch & Block Coding',
                'category' => 'Scratch & Block Coding',
                'badgeicon' => 'fa-code',
                'summary' => 'Start your coding journey with visual block programming in Scratch. Build logic, creativity, interactive stories, and animations.',
                'level' => 'Beginner',
                'lessons' => '6 Lessons',
                'mode' => 'Self-paced',
                'progress' => 28,
                'inprogress' => true,
                'image' => $this->get_svg_data_uri('scratch'),
                'url' => (new moodle_url('/course/index.php'))->out(false),
            ],
            [
                'title' => 'Robotics Engineering',
                'category' => 'Robotics Engineering',
                'badgeicon' => 'fa-cogs',
                'summary' => 'Hands-on robotics engineering where learners assemble robot chassis, wire ultrasonic sensors and servo motors, and program autonomous behaviors.',
                'level' => 'Intermediate',
                'lessons' => '10 Lessons',
                'mode' => 'Project-based',
                'progress' => 0,
                'inprogress' => false,
                'image' => $this->get_svg_data_uri('robotics'),
                'url' => (new moodle_url('/course/index.php'))->out(false),
            ],
        ];

        if (count($cards) < 3) {
            $existingtitles = array_map('strtolower', array_column($cards, 'title'));
            foreach ($showcase as $sample) {
                if (!in_array(strtolower($sample['title']), $existingtitles, true)) {
                    $cards[] = $sample;
                    $categories[$sample['category']] = $sample['category'];
                }
                if (count($cards) >= 3) {
                    break;
                }
            }
        }

        $html = '<section class="edutor-catalog-section" aria-label="Available Courses">';
        $html .= '<div class="edutor-catalog-header">';
        $html .= '<h2 class="edutor-catalog-title">Available <span class="edutor-catalog-title-accent">Courses</span></h2>';
        $html .= '<p class="edutor-catalog-subtitle">Explore and enroll in our technology programs for learners.</p>';
        $html .= '</div>';

        // Filter & Search Toolbar.
        $html .= '<div class="edutor-catalog-toolbar">';
        $html .= '<div class="edutor-catalog-search">';
        $html .= '<i class="fa fa-search edutor-catalog-search-icon" aria-hidden="true"></i>';
        $html .= '<input type="search" class="edutor-catalog-search-input" placeholder="Search courses..." aria-label="Search courses" />';
        $html .= '</div>';

        $html .= '<div class="edutor-catalog-filter">';
        $html .= '<i class="fa fa-th-large edutor-catalog-filter-icon" aria-hidden="true"></i>';
        $html .= '<select class="edutor-catalog-select" data-filter="category" aria-label="Filter by category">';
        $html .= '<option value="">All Categories</option>';
        foreach ($categories as $cat) {
            $html .= '<option value="' . s($cat) . '">' . s($cat) . '</option>';
        }
        $html .= '</select>';
        $html .= '</div>';

        $html .= '<div class="edutor-catalog-filter">';
        $html .= '<i class="fa fa-signal edutor-catalog-filter-icon" aria-hidden="true"></i>';
        $html .= '<select class="edutor-catalog-select" data-filter="level" aria-label="Filter by level">';
        $html .= '<option value="">All Levels</option>';
        $html .= '<option value="Beginner">Beginner</option>';
        $html .= '<option value="Intermediate">Intermediate</option>';
        $html .= '<option value="Advanced">Advanced</option>';
        $html .= '</select>';
        $html .= '</div>';

        $html .= '<div class="edutor-catalog-view-toggle" role="group" aria-label="View mode">';
        $html .= '<button type="button" class="edutor-view-btn active" data-view="list" title="Card view"><i class="fa fa-th-large" aria-hidden="true"></i></button>';
        $html .= '<button type="button" class="edutor-view-btn" data-view="compact" title="Compact list view"><i class="fa fa-list" aria-hidden="true"></i></button>';
        $html .= '</div>';
        $html .= '</div>';

        // Course Cards List.
        $html .= '<div class="edutor-catalog-list" id="edutorCatalogList">';
        foreach ($cards as $card) {
            $pct = max(0, min(100, (int)$card['progress']));
            $html .= '<article class="edutor-course-card" data-title="' . s(strtolower($card['title'] . ' ' . $card['summary'])) . '" data-category="' . s($card['category']) . '" data-level="' . s($card['level']) . '">';

            $html .= '<a href="' . s($card['url']) . '" class="edutor-course-thumb-link" tabindex="-1" aria-hidden="true">';
            $html .= '<img src="' . s($card['image']) . '" alt="" class="edutor-course-thumb" loading="lazy" />';
            $html .= '</a>';

            $html .= '<div class="edutor-course-body">';
            $html .= '<div class="edutor-course-badge"><i class="fa ' . s($card['badgeicon']) . '" aria-hidden="true"></i> <span>' . s($card['category']) . '</span></div>';
            $html .= '<h3 class="edutor-course-name"><a href="' . s($card['url']) . '">' . s($card['title']) . '</a></h3>';
            $html .= '<p class="edutor-course-summary">' . s($card['summary']) . '</p>';
            $html .= '<div class="edutor-course-meta">';
            $html .= '<span class="edutor-course-meta-item"><i class="fa fa-signal edutor-meta-accent" aria-hidden="true"></i> ' . s($card['level']) . '</span>';
            $html .= '<span class="edutor-course-meta-sep" aria-hidden="true">|</span>';
            $html .= '<span class="edutor-course-meta-item"><i class="fa fa-clock-o" aria-hidden="true"></i> ' . s($card['lessons']) . '</span>';
            $html .= '<span class="edutor-course-meta-sep" aria-hidden="true">|</span>';
            $html .= '<span class="edutor-course-meta-item"><i class="fa fa-users" aria-hidden="true"></i> ' . s($card['mode']) . '</span>';
            $html .= '</div>';
            $html .= '</div>';

            $html .= '<div class="edutor-course-aside">';
            $html .= '<div class="edutor-course-progress-wrap">';
            $html .= '<div class="edutor-course-progress-label">' . $pct . '% Complete</div>';
            $html .= '<div class="edutor-course-progress-track" role="progressbar" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100">';
            $html .= '<div class="edutor-course-progress-fill" style="width: ' . $pct . '%;"></div>';
            $html .= '</div>';
            $html .= '</div>';

            if (!empty($card['inprogress'])) {
                $html .= '<a href="' . s($card['url']) . '" class="edutor-course-cta edutor-course-cta-continue"><i class="fa fa-play" aria-hidden="true"></i> <span>Continue</span></a>';
            } else {
                $html .= '<a href="' . s($card['url']) . '" class="edutor-course-cta edutor-course-cta-enroll"><i class="fa fa-play" aria-hidden="true"></i> <span>Enroll</span></a>';
            }
            $html .= '</div>';

            $html .= '</article>';
        }
        $html .= '</div>';
        $html .= '</section>';

        // Interactive client-side filtering script.
        $html .= '<script>
(function() {
    var section = document.querySelector(".edutor-catalog-section");
    if (!section || section.dataset.bound) return;
    section.dataset.bound = "1";
    var searchInput = section.querySelector(".edutor-catalog-search-input");
    var catSelect = section.querySelector("[data-filter=\'category\']");
    var lvlSelect = section.querySelector("[data-filter=\'level\']");
    var list = section.querySelector("#edutorCatalogList");
    var cards = section.querySelectorAll(".edutor-course-card");
    var viewBtns = section.querySelectorAll(".edutor-view-btn");

    function filterCards() {
        var q = (searchInput ? searchInput.value : "").trim().toLowerCase();
        var cat = catSelect ? catSelect.value : "";
        var lvl = lvlSelect ? lvlSelect.value : "";
        cards.forEach(function(card) {
            var matchQ = !q || (card.dataset.title || "").indexOf(q) !== -1;
            var matchC = !cat || card.dataset.category === cat;
            var matchL = !lvl || card.dataset.level === lvl;
            card.style.display = (matchQ && matchC && matchL) ? "" : "none";
        });
    }

    if (searchInput) searchInput.addEventListener("input", filterCards);
    if (catSelect) catSelect.addEventListener("change", filterCards);
    if (lvlSelect) lvlSelect.addEventListener("change", filterCards);

    viewBtns.forEach(function(btn) {
        btn.addEventListener("click", function() {
            viewBtns.forEach(function(b) { b.classList.remove("active"); });
            btn.classList.add("active");
            if (list) {
                list.classList.toggle("is-compact-view", btn.dataset.view === "compact");
            }
        });
    });
})();
</script>';

        return $html;
    }

    /**
     * Extract course overview image or fall back to a default SVG illustration.
     *
     * @param core_course_list_element $course
     * @param string $fallback
     * @return string
     */
    protected function resolve_course_image(core_course_list_element $course, string $fallback): string {
        global $CFG;
        foreach ($course->get_course_overviewfiles() as $file) {
            if ($file->is_valid_image()) {
                return moodle_url::make_pluginfile_url(
                    $file->get_contextid(),
                    $file->get_component(),
                    $file->get_filearea(),
                    null,
                    $file->get_filepath(),
                    $file->get_filename()
                )->out(false);
            }
        }
        return $fallback;
    }

    /**
     * Generate rich SVG course thumbnail data URI for showcase courses.
     *
     * @param string $theme
     * @return string
     */
    protected function get_svg_data_uri(string $theme): string {
        if ($theme === 'ai') {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 248" width="420" height="248">'
                . '<defs><linearGradient id="g1" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0f172a"/><stop offset="55%" stop-color="#1e3a8a"/><stop offset="100%" stop-color="#0284c7"/></linearGradient></defs>'
                . '<rect width="420" height="248" rx="18" fill="url(#g1)"/>'
                . '<circle cx="330" cy="82" r="54" fill="#38bdf8" fill-opacity="0.18"/>'
                . '<circle cx="330" cy="82" r="36" stroke="#38bdf8" stroke-width="2" fill="none" stroke-opacity="0.6"/>'
                . '<text x="330" y="90" text-anchor="middle" fill="#e0f2fe" font-family="Inter,sans-serif" font-weight="800" font-size="24">AI</text>'
                . '<rect x="28" y="138" width="165" height="86" rx="14" fill="#ea580c"/>'
                . '<circle cx="82" cy="96" r="28" fill="#fdba74"/>'
                . '<circle cx="152" cy="104" r="25" fill="#fed7aa"/>'
                . '<rect x="195" y="152" width="120" height="72" rx="10" fill="#e2e8f0"/>'
                . '<circle cx="255" cy="188" r="8" fill="#64748b"/>'
                . '</svg>';
        } else if ($theme === 'scratch') {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 248" width="420" height="248">'
                . '<defs><linearGradient id="g2" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#7c2d12"/><stop offset="50%" stop-color="#ea580c"/><stop offset="100%" stop-color="#fbbf24"/></linearGradient></defs>'
                . '<rect width="420" height="248" rx="18" fill="url(#g2)"/>'
                . '<rect x="255" y="34" width="130" height="34" rx="8" fill="#fde047" fill-opacity="0.9"/>'
                . '<rect x="270" y="78" width="115" height="34" rx="8" fill="#38bdf8" fill-opacity="0.9"/>'
                . '<rect x="255" y="122" width="130" height="34" rx="8" fill="#4ade80" fill-opacity="0.9"/>'
                . '<circle cx="115" cy="96" r="30" fill="#fed7aa"/>'
                . '<rect x="55" y="134" width="130" height="90" rx="16" fill="#c2410c"/>'
                . '<rect x="165" y="148" width="125" height="76" rx="10" fill="#1e293b"/>'
                . '<circle cx="348" cy="192" r="28" fill="#fb923c" stroke="#fff" stroke-width="4"/>'
                . '<text x="348" y="199" text-anchor="middle" fill="#fff" font-family="Inter,sans-serif" font-weight="800" font-size="18">&lt;/&gt;</text>'
                . '</svg>';
        } else {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 420 248" width="420" height="248">'
                . '<defs><linearGradient id="g3" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1e293b"/><stop offset="55%" stop-color="#334155"/><stop offset="100%" stop-color="#475569"/></linearGradient></defs>'
                . '<rect width="420" height="248" rx="18" fill="url(#g3)"/>'
                . '<circle cx="105" cy="92" r="27" fill="#fdba74"/>'
                . '<rect x="48" y="128" width="115" height="86" rx="14" fill="#ea580c"/>'
                . '<circle cx="295" cy="92" r="27" fill="#fed7aa"/>'
                . '<rect x="238" y="128" width="115" height="86" rx="14" fill="#f97316"/>'
                . '<rect x="155" y="162" width="110" height="44" rx="10" fill="#facc15" stroke="#0f172a" stroke-width="3"/>'
                . '<circle cx="176" cy="210" r="16" fill="#0f172a" stroke="#94a3b8" stroke-width="4"/>'
                . '<circle cx="244" cy="210" r="16" fill="#0f172a" stroke="#94a3b8" stroke-width="4"/>'
                . '</svg>';
        }
        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }
}

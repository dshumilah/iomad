<?php
// This file is part of the customcert module for Moodle - http://moodle.org/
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
 * IOMAD Dashboard custom colour picker form class
 *
 * @package   block_iomad_company_admin
 * @copyright 2021 Derick Turner
 * @author    Derick Turner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// This is based on code in mod_customcert
// developed in 2013 by Mark Nelson <markn@moodle.com>.

defined('MOODLE_INTERNAL') || die('Direct access to this script is forbidden.');

require_once($CFG->dirroot . '/lib/form/editor.php');

/**
 * IOMAD Dashboard custom colour picker form class
 *
 * @package   block_iomad_company_admin
 * @copyright 2021 Derick Turner
 * @author    Derick Turner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class moodlequickform_iomad_colourpicker extends moodlequickform_editor {

    /**
     * Sets the value of the form element
     *
     * @param string $value
     */
    public function setvalue($value) {
        $this->updateAttributes(['value' => $value]);
    }

    /**
     * Gets the value of the form element
     */
    public function getvalue() {
        return $this->getAttribute('value');
    }

    /**
     * Returns the html string to display this element.
     *
     * @return string
     */
    public function tohtml() {
        $id = $this->getAttribute('id');
        $name = $this->getName();
        $rawvalue = trim((string) $this->getValue());

        // Normalise 3-digit or 6-digit hex for the native <input type="color"> swatch.
        $swatchvalue = '#ffffff';
        if (preg_match('/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', $rawvalue, $m)) {
            $hex = strtolower($m[1]);
            if (strlen($hex) === 3) {
                $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
            }
            $swatchvalue = '#' . $hex;
            $rawvalue = $swatchvalue;
        } else {
            // Sensible initial swatch fallback per field when empty.
            $defaults = [
                'headingcolor' => '#23275a',
                'bgcolor_header' => '#ffffff',
                'linkcolor' => '#ea580c',
                'maincolor' => '#fff1eb',
                'iconcolor' => '#ea580c',
                'activetabcolor' => '#ea580c',
            ];
            $swatchvalue = $defaults[$name] ?? '#23275a';
        }

        $pickerid = $id . '_swatch';
        $eyedropperid = $id . '_eyedropper';
        $clearid = $id . '_clear';
        $wrapid = $id . '_wrap';

        $presets = [
            '#ffffff' => 'White',
            '#23275a' => 'Deep Navy',
            '#008be6' => 'Sky Blue',
            '#ea580c' => 'Brand Orange',
            '#059669' => 'Emerald',
            '#7c3aed' => 'Purple',
            '#0f172a' => 'Slate Dark',
            '#fff1eb' => 'Soft Peach',
        ];

        $eyedroppersvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . '<path d="M2 22l1-1h3l9-9"/>'
            . '<path d="M3 21v-3l9-9"/>'
            . '<path d="M15 6l3.4-3.4a2.1 2.1 0 1 1 3 3L18 9l.4.4a2.1 2.1 0 1 1-3 3l-3.8-3.8a2.1 2.1 0 1 1 3-3L15 6z"/>'
            . '</svg>';

        $content = html_writer::tag('label', $this->getLabel(), ['class' => 'accesshide', 'for' => $id]);
        $content .= html_writer::start_tag('div', [
            'id' => $wrapid,
            'class' => 'edutor-colourpicker-wrap',
            'data-field' => $name,
        ]);

        // Eyedropper screen colour picker button.
        $content .= html_writer::tag('button', $eyedroppersvg, [
            'type' => 'button',
            'id' => $eyedropperid,
            'class' => 'edutor-colourpicker-eyedropper',
            'title' => 'Pick colour from screen (Eyedropper)',
            'aria-label' => 'Pick colour from screen with eyedropper',
        ]);

        // Circular native visual colour swatch button (<input type="color">).
        $content .= html_writer::empty_tag('input', [
            'type' => 'color',
            'id' => $pickerid,
            'class' => 'edutor-colourpicker-swatch',
            'value' => $swatchvalue,
            'title' => 'Open colour palette',
            'aria-label' => $this->getLabel() . ' colour swatch',
        ]);

        // Hex code text input submitted with the form.
        $content .= html_writer::empty_tag('input', [
            'type' => 'text',
            'id' => $id,
            'name' => $name,
            'value' => $rawvalue,
            'maxlength' => $this->getAttribute('maxlength') ?: '7',
            'size' => '10',
            'placeholder' => '#rrggbb',
            'class' => 'form-control edutor-colourpicker-hex',
        ]);

        // Clear / reset to default button.
        $content .= html_writer::tag('button', '&times;', [
            'type' => 'button',
            'id' => $clearid,
            'class' => 'edutor-colourpicker-clear',
            'title' => 'Reset to theme default',
            'aria-label' => 'Reset to theme default',
        ]);

        // Quick preset colour dots.
        $content .= html_writer::start_tag('div', ['class' => 'edutor-colourpicker-presets', 'role' => 'group', 'aria-label' => 'Preset colours']);
        foreach ($presets as $hex => $label) {
            $content .= html_writer::tag('button', '', [
                'type' => 'button',
                'class' => 'edutor-colourpicker-preset',
                'data-colour' => $hex,
                'style' => 'background-color: ' . $hex . ';',
                'title' => $label . ' (' . $hex . ')',
                'aria-label' => $label,
            ]);
        }
        $content .= html_writer::end_tag('div');
        $content .= html_writer::end_tag('div');

        // Inline synchronisation + live preview script (self-contained, works without YUI).
        $content .= '<script>
(function() {
    var wrap = document.getElementById(' . json_encode($wrapid) . ');
    var hexInput = document.getElementById(' . json_encode($id) . ');
    var swatch = document.getElementById(' . json_encode($pickerid) . ');
    var eyedropperBtn = document.getElementById(' . json_encode($eyedropperid) . ');
    var clearBtn = document.getElementById(' . json_encode($clearid) . ');
    if (!wrap || !hexInput || !swatch || wrap.dataset.bound) return;
    wrap.dataset.bound = "1";
    var fieldName = wrap.dataset.field || "";

    function expandHex(val) {
        var m = (val || "").trim().match(/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i);
        if (!m) return "";
        var h = m[1].toLowerCase();
        if (h.length === 3) h = h[0]+h[0]+h[1]+h[1]+h[2]+h[2];
        return "#" + h;
    }

    function luminance(hex) {
        var r = parseInt(hex.slice(1,3), 16) / 255;
        var g = parseInt(hex.slice(3,5), 16) / 255;
        var b = parseInt(hex.slice(5,7), 16) / 255;
        var lin = function(c) { return c <= 0.04045 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); };
        return 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
    }

    function softTint(hex, alpha) {
        var r = parseInt(hex.slice(1,3), 16);
        var g = parseInt(hex.slice(3,5), 16);
        var b = parseInt(hex.slice(5,7), 16);
        var a = typeof alpha === "number" ? alpha : 0.11;
        var mix = function(c) { return Math.round(255 * (1 - a) + c * a).toString(16).padStart(2, "0"); };
        return "#" + mix(r) + mix(g) + mix(b);
    }

    function livePreview(hex) {
        var root = document.documentElement.style;
        if (!hex) return;
        var isLight = luminance(hex) > 0.36;
        if (fieldName === "headingcolor") {
            var headerText = isLight ? "#0f172a" : "#ffffff";
            var headerBorder = isLight ? "#eef2f6" : "rgba(255, 255, 255, 0.14)";
            var headerDivider = isLight ? "rgba(100, 116, 139, 0.22)" : "rgba(255, 255, 255, 0.28)";
            root.setProperty("--edutor-header", hex);
            root.setProperty("--edutor-header-text", headerText);
            root.setProperty("--edutor-header-border", headerBorder);
            root.setProperty("--edutor-header-divider", headerDivider);
            root.setProperty("--edutor-header-accent", isLight ? "var(--edutor-primary)" : "#ffffff");
            document.querySelectorAll("nav.navbar, .navbar.edutor-topbar").forEach(function(nav) {
                nav.style.setProperty("background-color", hex, "important");
                nav.style.setProperty("background-image", "none", "important");
                nav.style.setProperty("color", headerText, "important");
                nav.style.setProperty("border-bottom-color", headerBorder, "important");
            });
        } else if (fieldName === "bgcolor_header") {
            var sidebarBorder = isLight ? "rgba(15, 23, 42, 0.08)" : "rgba(255, 255, 255, 0.10)";
            root.setProperty("--edutor-sidebar-bg", hex);
            root.setProperty("--edutor-sidebar-text", isLight ? "#0f172a" : "#f1f5f9");
            root.setProperty("--edutor-sidebar-border", sidebarBorder);
            root.setProperty("--edutor-sidebar-hover-bg", isLight ? "var(--edutor-secondary)" : "rgba(255,255,255,0.10)");
            root.setProperty("--edutor-sidebar-active-bg", isLight ? "var(--edutor-secondary)" : "rgba(255,255,255,0.16)");
            root.setProperty("--edutor-sidebar-active-text", isLight ? "var(--edutor-primary)" : "#ffffff");
            root.setProperty("--edutor-sidebar-decor-bg", isLight ? "var(--edutor-secondary)" : "rgba(255,255,255,0.07)");
            document.querySelectorAll("aside.edutor-sidebar, .edutor-sidebar").forEach(function(sb) {
                sb.style.setProperty("background", hex, "important");
                sb.style.setProperty("background-color", hex, "important");
                sb.style.setProperty("border-right-color", sidebarBorder, "important");
            });
        } else if (fieldName === "linkcolor") {
            root.setProperty("--edutor-primary", hex);
            root.setProperty("--bs-primary", hex);
        } else if (fieldName === "maincolor") {
            root.setProperty("--edutor-secondary", hex);
            root.setProperty("--edutor-accent", hex);
        } else if (fieldName === "iconcolor") {
            var iconTint = softTint(hex, 0.11);
            root.setProperty("--edutor-icon-color", hex);
            root.setProperty("--edutor-icon-bg", iconTint);
        } else if (fieldName === "activetabcolor") {
            var tabTint = softTint(hex, 0.11);
            root.setProperty("--edutor-active-tab", hex);
            root.setProperty("--edutor-active-tab-bg", tabTint);
        }
    }

    function clearLivePreview() {
        var root = document.documentElement.style;
        if (fieldName === "headingcolor") {
            ["--edutor-header", "--edutor-header-text", "--edutor-header-border", "--edutor-header-divider", "--edutor-header-accent"].forEach(function(v) {
                root.removeProperty(v);
            });
            document.querySelectorAll("nav.navbar, .navbar.edutor-topbar").forEach(function(nav) {
                nav.style.removeProperty("background-color");
                nav.style.removeProperty("background-image");
                nav.style.removeProperty("color");
                nav.style.removeProperty("border-bottom-color");
            });
        } else if (fieldName === "bgcolor_header") {
            ["--edutor-sidebar-bg", "--edutor-sidebar-text", "--edutor-sidebar-border", "--edutor-sidebar-hover-bg", "--edutor-sidebar-active-bg", "--edutor-sidebar-active-text", "--edutor-sidebar-decor-bg"].forEach(function(v) {
                root.removeProperty(v);
            });
            document.querySelectorAll("aside.edutor-sidebar, .edutor-sidebar").forEach(function(sb) {
                sb.style.removeProperty("background");
                sb.style.removeProperty("background-color");
                sb.style.removeProperty("border-right-color");
            });
        } else if (fieldName === "linkcolor") {
            root.removeProperty("--edutor-primary");
            root.removeProperty("--bs-primary");
        } else if (fieldName === "maincolor") {
            root.removeProperty("--edutor-secondary");
            root.removeProperty("--edutor-accent");
        } else if (fieldName === "iconcolor") {
            root.removeProperty("--edutor-icon-color");
            root.removeProperty("--edutor-icon-bg");
        } else if (fieldName === "activetabcolor") {
            root.removeProperty("--edutor-active-tab");
            root.removeProperty("--edutor-active-tab-bg");
        }
    }

    swatch.addEventListener("input", function() {
        hexInput.value = swatch.value;
        livePreview(swatch.value);
    });

    hexInput.addEventListener("input", function() {
        var norm = expandHex(hexInput.value);
        if (norm) {
            swatch.value = norm;
            livePreview(norm);
        }
    });

    hexInput.addEventListener("blur", function() {
        var norm = expandHex(hexInput.value);
        if (norm) hexInput.value = norm;
    });

    if (eyedropperBtn) {
        eyedropperBtn.addEventListener("click", function() {
            if (typeof window.EyeDropper === "function") {
                var dropper = new window.EyeDropper();
                eyedropperBtn.classList.add("is-sampling");
                dropper.open().then(function(result) {
                    eyedropperBtn.classList.remove("is-sampling");
                    if (result && result.sRGBHex) {
                        var norm = expandHex(result.sRGBHex);
                        if (norm) {
                            swatch.value = norm;
                            hexInput.value = norm;
                            livePreview(norm);
                        }
                    }
                }).catch(function() {
                    eyedropperBtn.classList.remove("is-sampling");
                    swatch.click();
                });
            } else {
                swatch.click();
            }
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener("click", function() {
            hexInput.value = "";
            clearLivePreview();
            hexInput.dispatchEvent(new Event("change", { bubbles: true }));
        });
    }

    wrap.querySelectorAll(".edutor-colourpicker-preset").forEach(function(btn) {
        btn.addEventListener("click", function() {
            var c = btn.dataset.colour;
            if (!c) return;
            swatch.value = c;
            hexInput.value = c;
            livePreview(c);
        });
    });
})();
</script>';

        return $content;
    }

    /**
     * Function to export the renderer data in a format that is suitable for a mustache template.
     *
     * @param \renderer_base $output Used to do a final render of any components that need to be rendered for export.
     * @return \stdClass|array
     */
    public function export_for_template(renderer_base $output) {
        $context = $this->export_for_template_base($output);
        $context['html'] = $this->toHtml();

        return $context;
    }
}

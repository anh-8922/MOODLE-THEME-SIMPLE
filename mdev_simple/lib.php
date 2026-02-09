<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Inject theme JS modules on every page.
 *
 * Called automatically by Moodle before the footer is rendered.
 */
function theme_mdev_simple_before_footer() {
    global $PAGE;

    // Scroll-to-top button (all pages).
    $PAGE->requires->js_call_amd('theme_mdev_simple/scrolltop', 'init', [300]);

    // Active tab highlighting (all pages with secondary nav).
    $PAGE->requires->js_call_amd('theme_mdev_simple/activetab', 'init');

    // Smooth accordion animation (pages with <details class="card">).
    $PAGE->requires->js_call_amd('theme_mdev_simple/accordion', 'init', ['details.card']);

    // Card layout restructuring (course-view pages).
    $PAGE->requires->js_call_amd('theme_mdev_simple/cardlayout', 'init');
}

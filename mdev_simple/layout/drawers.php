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
 * Drawer-based layout for theme_mdev_simple.
 *
 * Based on theme_boost/layout/drawers.php with course tab injection.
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

$extraclasses = ['uses-drawers'];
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

// Detect course-view pages.
$iscourseview = str_starts_with($PAGE->pagetype, 'course-view-');
if ($iscourseview) {
    $extraclasses[] = 'mdev-is-courseview';
}

$bodyattributes = $OUTPUT->body_attributes($extraclasses);
$forceblockdraweropen = $OUTPUT->firstview_fakeblocks();

$secondarynavigation = false;
$overflow = '';
if ($PAGE->has_secondary_navigation()) {
    // Customize secondary navigation on all course pages (course-view + incourse).
    $iscoursepage = ($PAGE->course->id != SITEID);
    if ($iscoursepage) {
        $secondarynav = $PAGE->secondarynav;
        $courseid = $PAGE->course->id;

        // 1. Push ALL existing items into More.
        foreach ($secondarynav->children as $node) {
            $node->set_force_into_more_menu(true);
        }

        // 2. Remove coursehome and participants (we re-add them in the right order).
        $coursehomenode = $secondarynav->find('coursehome', null);
        if ($coursehomenode) {
            $coursehomenode->remove();
        }
        $participantsnode = $secondarynav->find('participants', null);
        if ($participantsnode) {
            $participantsnode->remove();
        }

        // 3. Add visible tabs in desired order: Course, Getting Started, Completion, Participants.
        $secondarynav->add(
            get_string('course'),
            new moodle_url('/course/view.php', ['id' => $courseid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'mdev_course'
        );

        $secondarynav->add(
            get_string('gettingstarted', 'theme_mdev_simple'),
            new moodle_url('/course/view.php', ['id' => $courseid, 'section' => 1]),
            navigation_node::TYPE_CUSTOM,
            null,
            'mdev_gettingstarted'
        );

        $secondarynav->add(
            get_string('completion', 'theme_mdev_simple'),
            new moodle_url('/report/completion/index.php', ['course' => $courseid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'mdev_completion'
        );

        $secondarynav->add(
            get_string('participants'),
            new moodle_url('/user/index.php', ['id' => $courseid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'mdev_participants'
        );

        // 4. Add Checklist (forced into More).
        $checklist = $secondarynav->add(
            get_string('checklist', 'theme_mdev_simple'),
            new moodle_url('/course/view.php', ['id' => $courseid]),
            navigation_node::TYPE_CUSTOM,
            null,
            'mdev_checklist'
        );
        $checklist->set_force_into_more_menu(true);
    }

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
$buildregionmainsettings = !$PAGE->include_region_main_settings_in_header_actions()
    && !$PAGE->has_secondary_navigation();
$regionmainsettingsmenu = $buildregionmainsettings ? $OUTPUT->region_main_settings_menu() : false;

$header = $PAGE->activityheader;
$headercontent = $header->export_for_template($renderer);

// Build course tutor data for course pages.
$coursetutor = false;
if ($iscourseview) {
    $course = $PAGE->course;
    // Get the first enrolled teacher.
    $context = context_course::instance($course->id);
    $teachers = get_enrolled_users($context, 'moodle/course:update', 0, 'u.*', 'u.lastname', 0, 1);
    if (!empty($teachers)) {
        $teacher = reset($teachers);
        $userpicture = new user_picture($teacher);
        $userpicture->size = 100;
        $coursetutor = [
            'fullname' => fullname($teacher),
            'picture' => $userpicture->get_url($PAGE)->out(false),
            'profileurl' => (new moodle_url('/user/profile.php', ['id' => $teacher->id]))->out(false),
            'description' => format_text($teacher->description ?? '', $teacher->descriptionformat ?? FORMAT_HTML),
        ];
    }
}

$templatecontext = [
    'sitename' => format_string(
        $SITE->shortname,
        true,
        ['context' => context_course::instance(SITEID), 'escape' => false]
    ),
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
    'usermenu' => $primarymenu['user'],
    'langmenu' => $primarymenu['lang'],
    'forceblockdraweropen' => $forceblockdraweropen,
    'regionmainsettingsmenu' => $regionmainsettingsmenu,
    'hasregionmainsettingsmenu' => !empty($regionmainsettingsmenu),
    'overflow' => $overflow,
    'headercontent' => $headercontent,
    'addblockbutton' => $addblockbutton,
    'coursetutor' => $coursetutor,
];

echo $OUTPUT->render_from_template('theme_boost/drawers', $templatecontext);

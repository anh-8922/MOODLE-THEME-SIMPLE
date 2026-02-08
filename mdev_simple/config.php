<?php
defined('MOODLE_INTERNAL') || die();

$THEME->name = 'mdev_simple';
$THEME->parents = ['boost'];

// Delegate SCSS to Boost (loads preset/default.scss).
$THEME->scss = function($theme) {
    return theme_boost_get_main_scss_content($theme);
};

// Custom styles via plain CSS.
$THEME->sheets = ['custom'];

// Override layouts that need the custom drawers.php (course tabs injection).
// All other layouts inherit from Boost automatically.
$THEME->layouts = [
    'course' => [
        'file' => 'drawers.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
        'options' => ['langmenu' => true],
    ],
    'incourse' => [
        'file' => 'drawers.php',
        'regions' => ['side-pre'],
        'defaultregion' => 'side-pre',
    ],
];

// Required to inherit Boost's custom renderer (provides firstview_fakeblocks, etc.).
$THEME->rendererfactory = 'theme_overridden_renderer_factory';

$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;

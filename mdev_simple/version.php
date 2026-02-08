<?php
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'theme_mdev_simple';
$plugin->version   = 2026020800;
$plugin->requires  = 2024042200;
$plugin->maturity  = MATURITY_ALPHA;
$plugin->release   = '0.1.0';
$plugin->dependencies = [
    'theme_boost' => 2024042200,
];

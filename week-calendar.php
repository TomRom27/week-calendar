<?php
/**
 * Plugin Name:       Week Calendar
 * Description:       Blok „Kalendarium” – bieżący tydzień z liczbą wydarzeń Pie Calendar na każdy dzień i listą dzisiejszych wydarzeń.
 * Plugin URI:        https://github.com/TomRom27/week-calendar
 * Version:           1.1.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            TomRom27
 * Author URI:        https://github.com/TomRom27
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI:        https://github.com/TomRom27/week-calendar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Another copy of this plugin (e.g. in a differently named folder) is already loaded:
// stop here instead of failing with "Cannot redeclare". The code lives in a separate
// file because functions declared in this file would be registered before this check runs.
if ( defined( 'WKCAL_VERSION' ) ) {
	return;
}

define( 'WKCAL_FILE', __FILE__ );

require __DIR__ . '/includes/core.php';

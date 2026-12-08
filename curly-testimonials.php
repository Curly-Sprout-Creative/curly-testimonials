<?php
/**
 * Plugin Name:       Curly Testimonials
 * Plugin URI:        https://github.com/Curly-Sprout-Creative/curly-testimonials
 * Description:       Custom "testimonials" post type: the post title is the name, the editor holds the quote. Includes a testimonial group taxonomy and a [curly_testimonials] shortcode; display order comes from Post Types Order (menu_order). Built for Oxygen 6 Post Loops, including the loop's Slider layout.
 * Version:           0.4.0
 * Author:            Curly Sprout Creative
 * License:           GPL-2.0-or-later
 * Text Domain:       curly-testimonials
 * Requires PHP:      7.4
 * Requires at least: 6.0
 *
 * @package CurlyTestimonials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CURLY_TESTIMONIALS_VERSION', '0.4.0' );
define( 'CURLY_TESTIMONIALS_FILE', __FILE__ );
define( 'CURLY_TESTIMONIALS_DIR', plugin_dir_path( __FILE__ ) );
define( 'CURLY_TESTIMONIALS_URL', plugin_dir_url( __FILE__ ) );

/*
 * Load order: the CPT + taxonomy must exist before the admin screens and the
 * shortcode (which resolves the post type key) are used.
 */
require_once CURLY_TESTIMONIALS_DIR . 'includes/cpt.php';
require_once CURLY_TESTIMONIALS_DIR . 'includes/taxonomy.php';
require_once CURLY_TESTIMONIALS_DIR . 'includes/settings.php';
require_once CURLY_TESTIMONIALS_DIR . 'includes/frontend.php';
require_once CURLY_TESTIMONIALS_DIR . 'includes/cache.php';
require_once CURLY_TESTIMONIALS_DIR . 'includes/shortcodes.php';

register_activation_hook( __FILE__, 'curly_testimonials_activate' );

/**
 * Register the post type and taxonomy on activation.
 *
 * No rewrite rules are registered by this plugin (the post type has no single
 * pages and the taxonomy has no archives), so there is nothing to flush.
 */
function curly_testimonials_activate() {
	curly_testimonials_register_cpt();
	curly_testimonials_register_taxonomy();
}

/**
 * Plugin update checker (GitHub Releases, public repo — no auth needed).
 */
require_once CURLY_TESTIMONIALS_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
if ( class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) ) {
	$curly_testimonials_updater = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
		'https://github.com/Curly-Sprout-Creative/curly-testimonials/',
		__FILE__,
		'curly-testimonials'
	);
}

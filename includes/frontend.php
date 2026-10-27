<?php
/**
 * Front-end assets: the display settings bridge.
 *
 * The slider itself is a native Oxygen Post Loop in its Slider layout, so the
 * element owns the Swiper instance. This script only adjusts that instance
 * from the plugin's display settings, which keeps the behaviour in one place
 * even when a site has several testimonial sliders.
 *
 * @package CurlyTestimonials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'curly_testimonials_enqueue_frontend' );

/**
 * Enqueue the tiny front-end layer and pass the settings through.
 */
function curly_testimonials_enqueue_frontend() {
	$settings = curly_testimonials_get_display_settings();

	wp_enqueue_style(
		'curly-testimonials',
		CURLY_TESTIMONIALS_URL . 'assets/css/frontend.css',
		array(),
		CURLY_TESTIMONIALS_VERSION
	);

	wp_enqueue_script(
		'curly-testimonials',
		CURLY_TESTIMONIALS_URL . 'assets/js/slider.js',
		array(),
		CURLY_TESTIMONIALS_VERSION,
		true
	);

	$payload = array(
		'autoplay'   => (bool) $settings['autoplay'],
		'transition' => (int) $settings['transition'],
		'dots'       => (bool) $settings['dots'],
		'maxDots'    => (int) $settings['max_dots'],
	);

	wp_add_inline_script(
		'curly-testimonials',
		'window.curlyTestimonialsDisplay = ' . wp_json_encode( $payload ) . ';',
		'before'
	);
}

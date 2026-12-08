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

	if ( $settings['quotes'] ) {
		wp_add_inline_style( 'curly-testimonials', curly_testimonials_quotes_css() );
	}
}

/**
 * CSS that wraps a testimonial quote in typographic quotation marks.
 *
 * The marks are generated content beside the words, never stored in the
 * testimonial, so the editor stays plain text and switching the setting off
 * leaves every quote untouched. They are drawn on the first and last child of
 * the quote element (where wpautop has put the words), falling back to the
 * element itself when it holds bare text.
 *
 * The hook is the plugin's quote class — the shortcode's default quote class,
 * and the class to add to a quote element in an Oxygen loop.
 *
 * @return string
 */
function curly_testimonials_quotes_css() {
	$quote = '.curly-testimonial__quote';

	return $quote . '{quotes:"\\201C" "\\201D" "\\2018" "\\2019"}'
		. $quote . '>:first-child::before{content:open-quote}'
		. $quote . '>:last-child::after{content:close-quote}'
		. $quote . ':not(:has(> *))::before{content:open-quote}'
		. $quote . ':not(:has(> *))::after{content:close-quote}';
}

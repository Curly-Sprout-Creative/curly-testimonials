/**
 * Apply the Curly Testimonials display settings to every testimonial slider.
 *
 * Oxygen builds the Swiper instance for a Post Loop in its Slider layout and
 * exposes it on window.swiperInstances. We only adjust that instance: speed,
 * autoplay state, and whether the pagination dots stay visible.
 */
( function () {
	'use strict';

	var config = window.curlyTestimonialsDisplay;

	if ( ! config || typeof config.maxDots === 'undefined' ) {
		return;
	}

	function realSlides( swiper ) {
		if ( ! swiper.slides ) {
			return 0;
		}

		return swiper.slides.filter( function ( slide ) {
			return ! slide.classList.contains( 'swiper-slide-duplicate' );
		} ).length;
	}

	function isTestimonialSlider( swiper ) {
		var wrapper = swiper.el && swiper.el.closest ? swiper.el.closest( '.breakdance-swiper-wrapper' ) : null;

		return ! ! ( wrapper && wrapper.querySelector( '.testimonial-quote' ) );
	}

	function apply() {
		var instances = window.swiperInstances || {};
		var applied = false;

		Object.keys( instances ).forEach( function ( key ) {
			var swiper = instances[ key ];

			if ( ! swiper || swiper.destroyed || ! swiper.el || ! isTestimonialSlider( swiper ) ) {
				return;
			}

			var wrapper = swiper.el.closest( '.breakdance-swiper-wrapper' );
			var count = realSlides( swiper );
			var showDots = config.dots && ( config.maxDots < 1 || count <= config.maxDots );

			if ( wrapper ) {
				wrapper.classList.toggle( 'ct-no-dots', ! showDots );
			}

			swiper.params.speed = config.transition;

			if ( swiper.autoplay ) {
				if ( config.autoplay ) {
					if ( swiper.params.autoplay ) {
						swiper.params.autoplay.enabled = true;
					}
					swiper.autoplay.start();
				} else {
					swiper.autoplay.stop();
				}
			}

			applied = true;
		} );

		return applied;
	}

	function boot() {
		if ( apply() ) {
			return;
		}

		// The loop's inline init script may land after this file; retry briefly.
		var tries = 0;
		var timer = window.setInterval( function () {
			tries += 1;

			if ( apply() || tries > 20 ) {
				window.clearInterval( timer );
			}
		}, 100 );
	}

	if ( document.readyState === 'complete' ) {
		boot();
	} else {
		window.addEventListener( 'load', boot );
	}
}() );

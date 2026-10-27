<?php
/**
 * Shortcode: [curly_testimonials].
 *
 * Oxygen 6 sites normally render testimonials with a Post Loop (see the
 * README), which keeps the loop editable in the builder. This shortcode is the
 * escape hatch for non-Oxygen templates, page builders that do not know the
 * post type, and quick one-off placements.
 *
 * @package CurlyTestimonials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'curly_testimonials', 'curly_testimonials_shortcode' );

/**
 * Fetch testimonials.
 *
 * @param array $args {
 *     @type string $group   Comma-separated group slugs.
 *     @type int    $limit   Maximum results, 0 for all. Default 0.
 *     @type int    $offset  Number of results to skip. Default 0.
 *     @type string $orderby Field to order by. Default `menu_order`.
 *     @type string $order   `ASC` or `DESC`. Default `ASC`.
 * }
 * @return WP_Post[]
 */
function curly_testimonials_get( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'group'   => '',
			'limit'   => 0,
			'offset'  => 0,
			'orderby' => 'menu_order',
			'order'   => 'ASC',
		)
	);

	$query_args = array(
		'post_type'           => curly_testimonials_post_type_key(),
		'post_status'         => 'publish',
		'posts_per_page'      => $args['limit'] > 0 ? (int) $args['limit'] : -1,
		'offset'              => (int) $args['offset'],
		'orderby'             => $args['orderby'],
		'order'               => 'DESC' === strtoupper( $args['order'] ) ? 'DESC' : 'ASC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);

	if ( '' !== trim( (string) $args['group'] ) ) {
		$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy' => curly_testimonials_group_taxonomy(),
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', array_map( 'trim', explode( ',', (string) $args['group'] ) ) ),
			),
		);
	}

	/**
	 * Filter the testimonial query arguments.
	 *
	 * @param array $query_args WP_Query arguments.
	 * @param array $args       Original shortcode arguments.
	 */
	$query_args = apply_filters( 'curly_testimonials_query_args', $query_args, $args );

	return get_posts( $query_args );
}

/**
 * [curly_testimonials] — render testimonials as a list of figures.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function curly_testimonials_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'group'       => '',
			'limit'       => 0,
			'offset'      => 0,
			'orderby'     => 'menu_order',
			'order'       => 'ASC',
			'class'       => 'curly-testimonials',
			'item_class'  => 'curly-testimonial',
			'quote_class' => 'curly-testimonial__quote',
			'name_class'  => 'curly-testimonial__name',
			'show_name'   => 'yes',
			'name_tag'    => 'figcaption',
		),
		$atts,
		'curly_testimonials'
	);

	$testimonials = curly_testimonials_get( $atts );

	if ( empty( $testimonials ) ) {
		return '';
	}

	$classes = array_filter( array_map( 'sanitize_html_class', explode( ' ', (string) $atts['class'] ) ) );
	$name_tag = in_array( $atts['name_tag'], array( 'figcaption', 'cite', 'p', 'span', 'div' ), true ) ? $atts['name_tag'] : 'figcaption';
	$show_name = 'yes' === strtolower( (string) $atts['show_name'] );

	$html = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';

	foreach ( $testimonials as $testimonial ) {
		$html .= '<figure class="' . esc_attr( $atts['item_class'] ) . '">';

		$quote = wp_kses_post( wpautop( $testimonial->post_content ) );
		$html .= '<blockquote class="' . esc_attr( $atts['quote_class'] ) . '">' . $quote . '</blockquote>';

		if ( $show_name && '' !== trim( $testimonial->post_title ) ) {
			$html .= '<' . $name_tag . ' class="' . esc_attr( $atts['name_class'] ) . '">'
				. esc_html( $testimonial->post_title )
				. '</' . $name_tag . '>';
		}

		$html .= '</figure>';
	}

	$html .= '</div>';

	/**
	 * Filter the rendered shortcode HTML.
	 *
	 * @param string   $html         Rendered markup.
	 * @param WP_Post[] $testimonials Testimonials being rendered.
	 * @param array    $atts         Shortcode attributes.
	 */
	return apply_filters( 'curly_testimonials_shortcode_html', $html, $testimonials, $atts );
}

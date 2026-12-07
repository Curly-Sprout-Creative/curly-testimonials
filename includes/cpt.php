<?php
/**
 * Testimonials custom post type registration.
 *
 * The post title is the person or couple the quote is attributed to
 * ("Jane Kolias", "Arta and Jerry"); the editor holds the quote itself.
 *
 * @package CurlyTestimonials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'curly_testimonials_register_cpt' );

/**
 * The post type key, filterable so a site can rename it if it collides with
 * another plugin's testimonials type.
 *
 * @return string
 */
function curly_testimonials_post_type_key() {
	return apply_filters( 'curly_testimonials_post_type', 'testimonial' );
}

/**
 * Register the testimonial post type.
 *
 * Deliberately not public: testimonials have no single pages, archives or
 * feeds, and must never appear in search results or the sitemap. Loops and
 * WP_Query still find them by post type, and `show_in_rest` keeps them
 * available to Oxygen 6 dynamic data and the MCP agent.
 *
 * Ordering is not this plugin's job: Post Types Order writes `menu_order` from
 * its drag-and-drop list, and loops read that column explicitly. `page-attributes`
 * is deliberately not enabled so the editor shows no second ordering control.
 */
function curly_testimonials_register_cpt() {
	$key = curly_testimonials_post_type_key();

	$labels = array(
		'name'                  => 'Testimonials',
		'singular_name'         => 'Testimonial',
		'menu_name'             => 'Testimonials',
		'add_new'               => 'Add New Testimonial',
		'add_new_item'          => 'Add New Testimonial',
		'edit_item'             => 'Edit Testimonial',
		'new_item'              => 'New Testimonial',
		'view_item'             => 'View Testimonial',
		'view_items'            => 'View Testimonials',
		'search_items'          => 'Search Testimonials',
		'not_found'             => 'No testimonials found',
		'not_found_in_trash'    => 'No testimonials found in Trash',
		'all_items'             => 'All Testimonials',
		'item_published'        => 'Testimonial published.',
		'item_updated'          => 'Testimonial updated.',
		'items_list'            => 'Testimonials list',
		'attributes'            => 'Order',
		'item_attributes'       => 'Testimonial order',
	);

	$args = array(
		'labels'              => $labels,
		'public'              => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_admin_bar'   => false,
		'show_in_rest'        => true,
		'rest_base'           => 'testimonials',
		'has_archive'         => false,
		'rewrite'             => false,
		'query_var'           => false,
		'hierarchical'        => false,
		'menu_icon'           => 'dashicons-format-quote',
		'menu_position'       => 26,
		'supports'            => array( 'title', 'editor', 'excerpt' ),
		'capability_type'     => 'post',
		'map_meta_cap'        => true,
	);

	/**
	 * Filter the post type arguments.
	 *
	 * @param array  $args Post type arguments.
	 * @param string $key  Post type key.
	 */
	$args = apply_filters( 'curly_testimonials_post_type_args', $args, $key );

	register_post_type( $key, $args );
}

add_filter( 'enter_title_here', 'curly_testimonials_title_placeholder', 10, 2 );

/**
 * Tell the editor what the title field is for.
 *
 * @param string  $text Placeholder text.
 * @param WP_Post $post Post object.
 * @return string
 */
function curly_testimonials_title_placeholder( $text, $post ) {
	if ( $post && curly_testimonials_post_type_key() === $post->post_type ) {
		return 'Name (e.g. Jane Kolias)';
	}

	return $text;
}

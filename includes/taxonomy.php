<?php
/**
 * Testimonial groups: an admin-only taxonomy for placing a testimonial.
 *
 * One testimonial can belong to several groups (Home, Qigong, Tuina, About),
 * so a single quote can be looped onto more than one page without being
 * duplicated. Terms have no archives and no rewrite: they exist for tagging
 * and for loop queries (`&testimonial_group=home`).
 *
 * @package CurlyTestimonials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'curly_testimonials_register_taxonomy', 11 );

/**
 * The taxonomy key, filterable alongside the post type key.
 *
 * @return string
 */
function curly_testimonials_group_taxonomy() {
	return apply_filters( 'curly_testimonials_taxonomy', 'testimonial_group' );
}

/**
 * Register the testimonial group taxonomy.
 *
 * Priority 11 so the post type (init 10) exists first.
 */
function curly_testimonials_register_taxonomy() {
	$taxonomy = curly_testimonials_group_taxonomy();
	$key      = curly_testimonials_post_type_key();

	$labels = array(
		'name'                       => 'Groups',
		'singular_name'              => 'Group',
		'search_items'               => 'Search Groups',
		'all_items'                  => 'All Groups',
		'parent_item'                => 'Parent Group',
		'parent_item_colon'          => 'Parent Group:',
		'edit_item'                  => 'Edit Group',
		'update_item'                => 'Update Group',
		'add_new_item'               => 'Add New Group',
		'new_item_name'              => 'New Group Name',
		'separate_items_with_commas' => 'Separate groups with commas',
		'add_or_remove_items'        => 'Add or remove groups',
		'choose_from_most_used'      => 'Choose from the most used groups',
		'menu_name'                  => 'Groups',
		'back_to_items'              => 'Back to Groups',
	);

	$args = array(
		'labels'            => $labels,
		'hierarchical'      => true,
		'public'            => false,
		'publicly_queryable' => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => false,
		'query_var'         => true,
	);

	/**
	 * Filter the taxonomy arguments.
	 *
	 * @param array  $args     Taxonomy arguments.
	 * @param string $taxonomy Taxonomy key.
	 * @param string $key      Post type key.
	 */
	$args = apply_filters( 'curly_testimonials_taxonomy_args', $args, $taxonomy, $key );

	register_taxonomy( $taxonomy, array( $key ), $args );
}

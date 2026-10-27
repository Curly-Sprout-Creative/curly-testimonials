<?php
/**
 * Cache invalidation for testimonial changes.
 *
 * A testimonial is not a public URL: it only ever appears inside loops on other
 * pages. Page caches therefore have nothing to purge when one is edited, and
 * would keep serving the old quote. This purges the whole cache (the site is
 * small) once per request, for the events that change what a loop renders:
 * saving, deleting, and changing group membership. Post Types Order already
 * purges LiteSpeed itself when rows are dragged.
 *
 * @package CurlyTestimonials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'save_post', 'curly_testimonials_maybe_purge_on_save', 20, 3 );
add_action( 'before_delete_post', 'curly_testimonials_maybe_purge_on_delete' );
add_action( 'set_object_terms', 'curly_testimonials_maybe_purge_on_terms', 20, 4 );
add_action( 'update_option_' . CURLY_TESTIMONIALS_DISPLAY_OPTION, 'curly_testimonials_schedule_purge' );

/**
 * Purge after a testimonial is saved.
 *
 * @param int     $post_id Post id.
 * @param WP_Post $post    Post object.
 * @param bool    $update  Whether this is an update.
 */
function curly_testimonials_maybe_purge_on_save( $post_id, $post, $update ) {
	unset( $update );

	if ( ! $post || curly_testimonials_post_type_key() !== $post->post_type ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	curly_testimonials_schedule_purge();
}

/**
 * Purge before a testimonial is deleted.
 *
 * @param int $post_id Post id.
 */
function curly_testimonials_maybe_purge_on_delete( $post_id ) {
	if ( curly_testimonials_post_type_key() === get_post_type( $post_id ) ) {
		curly_testimonials_schedule_purge();
	}
}

/**
 * Purge when a testimonial joins or leaves a group.
 *
 * @param int    $object_id Object id.
 * @param array  $terms     Term ids/slugs.
 * @param array  $tt_ids    Term taxonomy ids.
 * @param string $taxonomy  Taxonomy.
 */
function curly_testimonials_maybe_purge_on_terms( $object_id, $terms, $tt_ids, $taxonomy ) {
	unset( $terms, $tt_ids );

	if ( curly_testimonials_group_taxonomy() !== $taxonomy ) {
		return;
	}

	if ( curly_testimonials_post_type_key() === get_post_type( $object_id ) ) {
		curly_testimonials_schedule_purge();
	}
}

/**
 * Queue a single purge at the end of the request.
 *
 * Bulk actions and drag-reorder hit this hook once per post; purging once per
 * request instead of once per post keeps a bulk edit from firing dozens of
 * full-cache purges.
 */
function curly_testimonials_schedule_purge() {
	static $scheduled = false;

	if ( $scheduled ) {
		return;
	}

	$scheduled = true;

	add_action( 'shutdown', 'curly_testimonials_purge_caches', 99 );
}

/**
 * Purge page caches.
 *
 * @param string $reason Why the purge happened, for logging and filters.
 */
function curly_testimonials_purge_caches( $reason = 'testimonial-change' ) {
	/**
	 * Filter whether caches should be purged for this change.
	 *
	 * @param bool   $purge  Whether to purge. Default true.
	 * @param string $reason Reason for the purge.
	 */
	if ( ! apply_filters( 'curly_testimonials_purge_caches', true, $reason ) ) {
		return;
	}

	if ( class_exists( '\LiteSpeed\Purge' ) && method_exists( '\LiteSpeed\Purge', 'purge_all' ) ) {
		\LiteSpeed\Purge::purge_all();
	} else {
		// No-op when LiteSpeed is not installed.
		do_action( 'litespeed_purge_all' );
	}

	/**
	 * Fires after testimonial caches were purged, for other cache plugins.
	 *
	 * @param string $reason Reason for the purge.
	 */
	do_action( 'curly_testimonials_caches_purged', $reason );
}

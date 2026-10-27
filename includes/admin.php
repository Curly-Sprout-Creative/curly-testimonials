<?php
/**
 * Admin list table: order column, Quick Edit ordering, and list defaults.
 *
 * Reordering testimonials should not require opening each one. The list is
 * sorted by `menu_order`, an Order column makes the current position visible,
 * and Quick Edit exposes the number inline.
 *
 * @package CurlyTestimonials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', 'curly_testimonials_admin_hooks' );

/**
 * Register the list-table hooks for the active post type key.
 */
function curly_testimonials_admin_hooks() {
	$key = curly_testimonials_post_type_key();

	add_filter( "manage_{$key}_posts_columns", 'curly_testimonials_columns' );
	add_action( "manage_{$key}_posts_custom_column", 'curly_testimonials_column_content', 10, 2 );
	add_filter( "manage_edit-{$key}_sortable_columns", 'curly_testimonials_sortable_columns' );
	add_action( 'quick_edit_custom_box', 'curly_testimonials_quick_edit_box', 10, 2 );
	add_action( 'save_post', 'curly_testimonials_quick_edit_save', 10, 2 );
	add_action( 'pre_get_posts', 'curly_testimonials_admin_order' );
	add_filter( 'enter_title_here', 'curly_testimonials_title_placeholder', 10, 2 );
	add_action( 'admin_enqueue_scripts', 'curly_testimonials_admin_assets' );
}

/**
 * Add an Order column after the title.
 *
 * @param array $columns Existing columns.
 * @return array
 */
function curly_testimonials_columns( $columns ) {
	$new = array();

	foreach ( $columns as $name => $label ) {
		$new[ $name ] = $label;

		if ( 'title' === $name ) {
			$new['ct_order'] = 'Order';
		}
	}

	return $new;
}

/**
 * Render the Order column.
 *
 * The value is printed twice: once as visible text, and once in a hidden
 * element that the Quick Edit script copies into the input field.
 *
 * @param string $column  Column name.
 * @param int    $post_id Post id.
 */
function curly_testimonials_column_content( $column, $post_id ) {
	if ( 'ct_order' !== $column ) {
		return;
	}

	$order = (int) get_post_field( 'menu_order', $post_id );

	echo '<span class="ct-order-value">' . esc_html( (string) $order ) . '</span>';
	echo '<span class="hidden" id="ct-order-inline-' . esc_attr( (string) $post_id ) . '">' . esc_html( (string) $order ) . '</span>';
}

/**
 * Make the Order column sortable.
 *
 * @param array $columns Sortable columns.
 * @return array
 */
function curly_testimonials_sortable_columns( $columns ) {
	$columns['ct_order'] = 'menu_order';

	return $columns;
}

/**
 * Output the Order field inside the Quick Edit row.
 *
 * @param string $column    Column name being edited.
 * @param string $post_type Post type of the row.
 */
function curly_testimonials_quick_edit_box( $column, $post_type ) {
	if ( 'ct_order' !== $column || curly_testimonials_post_type_key() !== $post_type ) {
		return;
	}

	wp_nonce_field( 'curly_testimonials_quick_edit', 'curly_testimonials_quick_edit_nonce' );
	?>
	<label class="inline-edit-group">
		<span class="title">Order</span>
		<input type="number" step="1" name="ct_order" class="small-text" value="" />
		<span class="description">Lower numbers display first.</span>
	</label>
	<?php
}

/**
 * Save the Quick Edit Order value.
 *
 * @param int     $post_id Post id.
 * @param WP_Post $post    Post object.
 */
function curly_testimonials_quick_edit_save( $post_id, $post ) {
	static $saving = false;

	if ( $saving ) {
		return;
	}

	if ( ! $post || curly_testimonials_post_type_key() !== $post->post_type ) {
		return;
	}

	if ( ! isset( $_POST['curly_testimonials_quick_edit_nonce'], $_POST['ct_order'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['curly_testimonials_quick_edit_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'curly_testimonials_quick_edit' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	$order = absint( wp_unslash( $_POST['ct_order'] ) );

	if ( $order === (int) $post->menu_order ) {
		return;
	}

	$saving = true;
	wp_update_post(
		array(
			'ID'         => $post_id,
			'menu_order' => $order,
		)
	);
	$saving = false;
}

/**
 * Sort the admin list by menu order unless the user picked another sort.
 *
 * @param WP_Query $query Query being prepared.
 */
function curly_testimonials_admin_order( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( curly_testimonials_post_type_key() !== $query->get( 'post_type' ) ) {
		return;
	}

	if ( $query->get( 'orderby' ) ) {
		return;
	}

	$query->set( 'orderby', 'menu_order title' );
	$query->set( 'order', 'ASC' );
}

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

/**
 * Load the Quick Edit helper on the testimonial list screen only.
 *
 * @param string $hook_suffix Current admin page.
 */
function curly_testimonials_admin_assets( $hook_suffix ) {
	if ( 'edit.php' !== $hook_suffix ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || 'edit-' . curly_testimonials_post_type_key() !== $screen->id ) {
		return;
	}

	wp_enqueue_script(
		'curly-testimonials-admin',
		CURLY_TESTIMONIALS_URL . 'assets/js/quick-edit.js',
		array( 'jquery', 'inline-edit-post' ),
		CURLY_TESTIMONIALS_VERSION,
		true
	);
}

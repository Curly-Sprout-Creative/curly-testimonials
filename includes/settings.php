<?php
/**
 * Display settings: Testimonials → Settings.
 *
 * These are presentation defaults for testimonial sliders, not content. They
 * are applied to every slider on the front end by assets/js/slider.js, so a
 * site can change autoplay, transition speed, dot visibility and the dot limit
 * without touching the Oxygen builder. Quote marks are the one option the
 * server renders (see curly_testimonials_quotes_css()), because they are added
 * as generated CSS content around the quote text.
 *
 * @package CurlyTestimonials
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CURLY_TESTIMONIALS_DISPLAY_OPTION = 'curly_testimonials_display';

add_action( 'admin_menu', 'curly_testimonials_settings_menu' );
add_action( 'admin_init', 'curly_testimonials_register_settings' );

/**
 * Display setting defaults.
 *
 * @return array
 */
function curly_testimonials_display_defaults() {
	return array(
		'autoplay'   => 1,
		'transition' => 500,
		'dots'       => 1,
		'max_dots'   => 16,
		'quotes'     => 0,
	);
}

/**
 * Current display settings, with defaults applied.
 *
 * @return array
 */
function curly_testimonials_get_display_settings() {
	$saved = get_option( CURLY_TESTIMONIALS_DISPLAY_OPTION, array() );

	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	$settings = wp_parse_args( $saved, curly_testimonials_display_defaults() );

	$settings['autoplay']   = $settings['autoplay'] ? 1 : 0;
	$settings['dots']       = $settings['dots'] ? 1 : 0;
	$settings['quotes']     = $settings['quotes'] ? 1 : 0;
	$settings['transition'] = max( 0, (int) $settings['transition'] );
	$settings['max_dots']   = max( 1, (int) $settings['max_dots'] );

	return $settings;
}

/**
 * Add the settings screen under the Testimonials menu.
 *
 * `manage_options` on purpose: these settings change every slider on the site,
 * which is a design decision rather than content editing.
 */
function curly_testimonials_settings_menu() {
	add_submenu_page(
		'edit.php?post_type=' . curly_testimonials_post_type_key(),
		'Testimonial display settings',
		'Settings',
		'manage_options',
		'curly-testimonials-settings',
		'curly_testimonials_settings_page'
	);
}

/**
 * Register the option and its sanitising callback.
 */
function curly_testimonials_register_settings() {
	register_setting(
		'curly_testimonials_display',
		CURLY_TESTIMONIALS_DISPLAY_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'curly_testimonials_sanitize_display_settings',
			'default'           => curly_testimonials_display_defaults(),
		)
	);
}

/**
 * Sanitise the submitted settings.
 *
 * Unchecked checkboxes are absent from the request, so "off" is simply "not
 * submitted" — the defaults are only used when nothing has been saved yet.
 *
 * @param mixed $input Raw submitted value.
 * @return array
 */
function curly_testimonials_sanitize_display_settings( $input ) {
	$input = is_array( $input ) ? $input : array();

	$transition = isset( $input['transition'] ) ? (int) $input['transition'] : 500;
	$max_dots   = isset( $input['max_dots'] ) ? (int) $input['max_dots'] : 16;

	return array(
		'autoplay'   => empty( $input['autoplay'] ) ? 0 : 1,
		'transition' => min( 10000, max( 0, $transition ) ),
		'dots'       => empty( $input['dots'] ) ? 0 : 1,
		'max_dots'   => min( 200, max( 1, $max_dots ) ),
		'quotes'     => empty( $input['quotes'] ) ? 0 : 1,
	);
}

/**
 * Render the settings screen.
 */
function curly_testimonials_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$settings = curly_testimonials_get_display_settings();
	?>
	<div class="wrap">
		<h1>Testimonial display settings</h1>
		<p>These apply to every testimonial slider on the site. Layout, typography and placement stay in the Oxygen builder (the Testimonial Card component and its Post Loop).</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'curly_testimonials_display' ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Autoplay</th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( CURLY_TESTIMONIALS_DISPLAY_OPTION ); ?>[autoplay]" value="1" <?php checked( 1, $settings['autoplay'] ); ?> />
							Advance to the next testimonial automatically
						</label>
						<p class="description">Slides pause on hover and stop when a visitor interacts with the slider.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ct-transition">Transition time</label></th>
					<td>
						<input type="number" id="ct-transition" name="<?php echo esc_attr( CURLY_TESTIMONIALS_DISPLAY_OPTION ); ?>[transition]" value="<?php echo esc_attr( (string) $settings['transition'] ); ?>" min="0" max="10000" step="50" class="small-text" /> milliseconds
						<p class="description">How long the slide animation takes. Default 500 ms.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Dots</th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( CURLY_TESTIMONIALS_DISPLAY_OPTION ); ?>[dots]" value="1" <?php checked( 1, $settings['dots'] ); ?> />
							Show pagination dots
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ct-max-dots">Maximum number of dots</label></th>
					<td>
						<input type="number" id="ct-max-dots" name="<?php echo esc_attr( CURLY_TESTIMONIALS_DISPLAY_OPTION ); ?>[max_dots]" value="<?php echo esc_attr( (string) $settings['max_dots'] ); ?>" min="1" max="200" step="1" class="small-text" />
						<p class="description">When a slider has more testimonials than this, the dots are hidden and only the arrows show. Default 16.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Quote marks</th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( CURLY_TESTIMONIALS_DISPLAY_OPTION ); ?>[quotes]" value="1" <?php checked( 1, $settings['quotes'] ); ?> />
							Wrap each testimonial in quotation marks
						</label>
						<p class="description">Adds typographic “ ” around the quote text on the front end. The marks are never stored in the testimonial, so the editor stays plain text and turning this off leaves every quote untouched. Leave it unticked if your quotes already include their own marks. Applies to anything carrying the <code>curly-testimonial__quote</code> class.</p>
					</td>
				</tr>
			</table>

			<?php submit_button( 'Save settings' ); ?>
		</form>
	</div>
	<?php
}

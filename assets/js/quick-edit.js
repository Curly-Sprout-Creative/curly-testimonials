/**
 * Copy the current menu order into the Quick Edit input.
 *
 * WordPress builds the Quick Edit row from the column templates and shows it
 * asynchronously, so the value is written on the next tick after the row is
 * opened rather than in the click handler itself.
 */
( function ( $ ) {
	'use strict';

	$( document ).on( 'click', '.editinline', function () {
		var $button = $( this );
		var postId = ( $button.closest( 'tr' ).attr( 'id' ) || '' ).replace( 'post-', '' );
		var value = $( '#ct-order-inline-' + postId ).text();

		if ( ! postId || value === '' ) {
			return;
		}

		window.setTimeout( function () {
			var $input = $( '.inline-edit-row input[name="ct_order"]' ).first();
			if ( $input.length ) {
				$input.val( value );
			}
		}, 0 );
	} );
}( jQuery ) );

/**
 * Ganexa WooCommerce Builder — admin scripts.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		// Initialize WP color pickers on the settings page.
		if ( $.fn.wpColorPicker ) {
			$( '.stcwb-color' ).wpColorPicker();
		}
	} );

} )( jQuery );

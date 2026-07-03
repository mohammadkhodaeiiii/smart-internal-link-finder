/**
 * Smart Internal Link Finder - general admin behaviour.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '[data-silf-confirm]' ).forEach( function ( element ) {
			element.addEventListener( 'click', function ( event ) {
				var message = element.getAttribute( 'data-silf-confirm' );
				if ( message && ! window.confirm( message ) ) {
					event.preventDefault();
				}
			} );
		} );
	} );
}() );

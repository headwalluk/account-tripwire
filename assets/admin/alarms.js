/**
 * Account Tripwire: Alarms tab
 *
 * Opens a confirmation dialog in place of following the link to the confirmation page.
 * Without this script, the link still works.
 *
 * @package Account_Tripwire
 * @since   0.6.0
 */
( function() {
	'use strict';

	const openLink = document.querySelector( '.account-tripwire-open-dialog' );
	const dialog   = document.querySelector( '.account-tripwire-dialog' );

	if ( ! openLink || ! dialog || 'function' !== typeof dialog.showModal ) {
		return;
	}

	const cancelLink = dialog.querySelector( '.account-tripwire-cancel' );

	openLink.addEventListener( 'click', function( event ) {
		event.preventDefault();
		dialog.showModal();
		// Otherwise the browser focuses the first button, and Enter would confirm.
		cancelLink.focus();
	} );

	cancelLink.addEventListener( 'click', function( event ) {
		event.preventDefault();
		dialog.close();
	} );
} )();

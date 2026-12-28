/* To-do → Help: copy the site details. */
( function () {
	const box = document.getElementById( 'tdh-help-details' );
	const button = document.getElementById( 'tdh-help-copy' );
	const status = document.getElementById( 'tdh-help-copied' );
	if ( ! box || ! button || ! status ) {
		return;
	}
	button.addEventListener( 'click', async () => {
		try {
			await navigator.clipboard.writeText( box.value );
			status.textContent = window.tdhHelp.copied;
		} catch ( e ) {
			// No clipboard access (such as a site without https): leave it selected to copy by hand.
			box.focus();
			box.select();
			status.textContent = window.tdhHelp.manual;
		}
	} );
}() );

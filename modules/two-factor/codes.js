/**
 * Copies all backup codes, one per line. Listens on the document: the sign-in window adds its screens later.
 */
( () => {
	const doneTime = 2000; // ms.
	const timers = new WeakMap();

	document.documentElement.classList.add( 'portico-can-copy' );

	document.addEventListener( 'click', async ( event ) => {
		const button = event.target.closest?.( '.portico__copy' );
		if ( ! button ) {
			return;
		}

		const box = button.closest( '.portico__codes-box' );
		const list = box.querySelector( '.portico__codes' );
		const status = box.querySelector( '.portico__codes-status' );
		const codes = [ ...list.querySelectorAll( 'code' ) ].map( ( code ) => code.textContent );

		clearTimeout( timers.get( button ) );
		try {
			await navigator.clipboard.writeText( codes.join( '\n' ) );
		} catch {
			getSelection().selectAllChildren( list );
			button.classList.remove( 'is-done' );
			status.textContent = button.dataset.fail;
			return;
		}
		button.classList.add( 'is-done' );
		status.textContent = button.dataset.done;
		timers.set(
			button,
			setTimeout( () => {
				button.classList.remove( 'is-done' );
				status.textContent = '';
			}, doneTime )
		);
	} );
} )();

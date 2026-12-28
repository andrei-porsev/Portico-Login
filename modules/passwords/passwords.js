/**
 * Hints for a new password: length and met requirements. The server makes the decision.
 */
( () => {
	const announceDelay = 900; // ms: a screen reader speaks after a pause in typing, not on every character.

	const init = ( box ) => {
		const input = box.closest( 'form' )?.querySelector( '[name="pass1"]' );
		if ( ! input ) {
			return;
		}

		const min = Number( box.dataset.min );
		const max = Number( box.dataset.max );
		const length = box.querySelector( '.portico-rules__length' );
		const count = box.querySelector( '.portico-rules__count' );
		const status = box.querySelector( '.portico-rules__status' );
		const list = box.querySelector( '.portico-rules__list' );
		const mark = ( rule, done ) => box.querySelector( `[data-rule="${ rule }"]` )?.classList.toggle( 'is-done', done );
		let timer = 0;

		input.closest( '.portico__field' )?.append( box );
		input.setAttribute( 'aria-describedby', [ input.getAttribute( 'aria-describedby' ), list.id ].filter( Boolean ).join( ' ' ) );

		const update = () => {
			// The same end characters that trim() removes in PHP.
			const value = input.value.replace( /^[ \t\n\r\0\v]+|[ \t\n\r\0\v]+$/g, '' );
			const size = [ ...value ].length;
			let state = 'ok';
			if ( size < min ) {
				state = 'short';
			} else if ( size > max ) {
				state = 'long';
			}
			const text = size ? box.dataset[ state ].replace( '%1$d', size ).replace( '%2$d', 'long' === state ? max : min ) : '';

			length.hidden = ! size;
			length.dataset.state = state;
			length.style.setProperty( '--portico-rules-progress', Math.min( 1, size / min ) );
			count.textContent = text;
			mark( 'length', 'ok' === state );
			mark( 'composition', /\p{N}/u.test( value ) && /[^\p{L}\p{M}\p{N}\s]/u.test( value ) );

			clearTimeout( timer );
			timer = setTimeout( () => {
				status.textContent = text;
			}, announceDelay );
		};

		input.addEventListener( 'input', update );
		update();
	};

	document.querySelectorAll( '.portico-rules' ).forEach( init );
} )();

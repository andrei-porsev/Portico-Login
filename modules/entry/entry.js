/**
 * Sign-in over the page. The server returns the form and token on opening; if it does not answer, the link leads to the login page.
 */
( () => {
	const config = window.porticoEntry;
	if ( ! config || typeof HTMLDialogElement !== 'function' ) {
		return;
	}

	const timeout = 15000; // ms.
	const mark = '#portico-';
	const prefix = 'portico-open--';
	const root = document.documentElement;
	let dialog;
	let opener;
	let busy = false;
	let shown = {}; // What is in the window now: mode, screen, back.

	const part = ( name ) => dialog.querySelector( `.portico-window__${ name }` );

	const request = async ( data ) => {
		data.set( 'action', 'portico_entry' );
		const answer = await ( await fetch( config.url, { method: 'POST', body: data, credentials: 'same-origin', signal: AbortSignal.timeout( timeout ) } ) ).json();
		if ( ! answer.success ) {
			throw new Error( 'portico' );
		}
		return answer.data;
	};

	// Styles load in order and before showing, so that the form does not flash unstyled.
	const addStyles = ( styles ) =>
		Promise.all(
			styles.map( ( { id, url, css } ) => {
				if ( document.getElementById( `${ id }-css` ) ) {
					return null;
				}
				const link = document.createElement( 'link' );
				link.id = `${ id }-css`;
				link.rel = 'stylesheet';
				const ready = new Promise( ( resolve ) => {
					link.onload = resolve;
					link.onerror = resolve;
				} );
				link.href = url;
				document.head.append( link );
				if ( css ) {
					const style = document.createElement( 'style' );
					style.textContent = css;
					document.head.append( style );
				}
				return ready;
			} )
		);

	const leave = ( url ) => {
		const target = new URL( url, location.href );
		if ( target.href.split( '#' )[ 0 ] === location.href.split( '#' )[ 0 ] ) {
			location.reload();
		} else {
			location.assign( target );
		}
	};

	const focusScreen = () => {
		const screen = dialog.querySelector( '.portico' );
		// App setup and messages are read from the top, everything else goes straight to the field.
		const field = screen.querySelector( '.portico__codes' ) ? null : screen.querySelector( '[aria-invalid="true"]' ) ?? screen.querySelector( '.portico__input' );
		const title = screen.querySelector( '.portico__title' );
		title.tabIndex = -1;
		( field ?? title ).focus();
	};

	const showScreen = ( answer ) => {
		shown.screen = answer.screen;
		dialog.setAttribute( 'aria-labelledby', dialog.querySelector( '.portico' ).getAttribute( 'aria-labelledby' ) );
	};

	// Changes the screen in the open window.
	const load = async ( data, button ) => {
		if ( busy ) {
			return;
		}
		busy = true;
		const status = part( 'status' );
		status.textContent = status.dataset.wait;
		button?.setAttribute( 'aria-disabled', 'true' );
		try {
			const answer = await request( data );
			if ( answer.redirect ) {
				leave( answer.redirect );
				return; // The window stays busy until the redirect.
			}
			await addStyles( answer.styles );
			dialog.querySelector( '.portico' ).outerHTML = answer.html;
			showScreen( answer );
			status.textContent = '';
			part( 'ask' ).hidden = true;
			part( 'body' ).scrollTop = 0;
			if ( dialog.open ) {
				focusScreen();
			}
		} catch {
			status.textContent = status.dataset.fail;
		}
		button?.removeAttribute( 'aria-disabled' );
		busy = false;
	};

	const show = () => {
		root.style.setProperty( '--portico-window-gutter', `${ innerWidth - root.clientWidth }px` );
		dialog.showModal();
		focusScreen();
	};

	const stay = () => {
		part( 'ask' ).hidden = true;
		focusScreen();
	};

	// A pending step and backup codes cannot be closed by accident.
	const close = () => {
		const ask = part( 'ask' );
		if ( shown.screen !== 'step' ) {
			dialog.close();
		} else if ( ask.hidden ) {
			ask.hidden = false;
			ask.querySelector( 'button' ).focus();
		} else {
			stay();
		}
	};

	const create = () => {
		dialog = document.createElement( 'dialog' );
		let outside = false;
		const isOutside = ( event ) => {
			const box = dialog.getBoundingClientRect();
			return event.target === dialog && ( event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom );
		};

		dialog.addEventListener( 'pointerdown', ( event ) => {
			outside = isOutside( event );
		} );
		dialog.addEventListener( 'click', ( event ) => {
			const action = event.target.closest( '[data-window]' )?.dataset.window;
			const link = event.target.closest( 'a' );
			if ( action === 'leave' ) {
				dialog.close();
			} else if ( action === 'stay' ) {
				stay();
			} else if ( action === 'close' || ( outside && isOutside( event ) ) ) {
				close();
			} else if ( link?.hash.startsWith( mark ) && ! isModified( event ) ) {
				event.preventDefault();
				const data = new FormData();
				data.set( 'screen', link.hash.slice( mark.length ) );
				data.set( 'redirect_to', shown.back );
				load( data );
			}
		} );
		dialog.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			const { target, submitter } = event;
			const data = new FormData( target );
			if ( submitter?.name ) {
				data.set( submitter.name, submitter.value );
			}
			load( data, submitter );
		} );
		dialog.addEventListener( 'keydown', ( event ) => {
			if ( event.key === 'Escape' && ! event.isComposing ) {
				event.preventDefault();
				close();
			}
		} );
		// The back gesture on a phone.
		dialog.addEventListener( 'cancel', ( event ) => {
			event.preventDefault();
			close();
		} );
		dialog.addEventListener( 'close', () => opener?.focus() );
		document.body.append( dialog );
	};

	const open = async ( trigger, mode, url ) => {
		const link = new URL( url );
		const screen = link.searchParams.get( 'screen' ) ?? '';
		const back = link.searchParams.get( 'redirect_to' ) ?? location.href.split( '#' )[ 0 ];
		opener = trigger;

		// Text typed in a closed window is kept; a step and a message are requested again.
		const same = shown.mode === mode && shown.back === back && shown.screen === ( screen || 'login' );
		if ( same ) {
			show();
			return;
		}

		busy = true;
		trigger.setAttribute( 'aria-busy', 'true' );
		root.style.cursor = 'progress';
		try {
			const data = new FormData();
			data.set( 'mode', mode );
			data.set( 'screen', screen );
			data.set( 'redirect_to', back );
			const answer = await request( data );
			if ( answer.redirect ) {
				leave( answer.redirect );
				return;
			}
			await addStyles( answer.styles );
			if ( ! dialog ) {
				create();
			}
			dialog.className = answer.class;
			dialog.innerHTML = answer.html;
			shown = { mode, back };
			showScreen( answer );
			show();
		} catch {
			location.assign( url );
		} finally {
			busy = false;
			trigger.removeAttribute( 'aria-busy' );
			root.style.cursor = '';
		}
	};

	const isModified = ( event ) => event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;

	// Link mode: from the class next to it or from the settings. Null for other links.
	const modeOf = ( trigger ) => {
		const marked = trigger.closest( '.portico-open' );
		if ( marked ) {
			return [ ...marked.classList ].find( ( name ) => name.startsWith( prefix ) )?.slice( prefix.length ) ?? config.mode;
		}
		if ( ! config.page || ! trigger.href ) {
			return null;
		}
		const page = new URL( config.page );
		const path = ( value ) => value.replace( /\/+$/, '' );
		const own = trigger.origin === page.origin && path( trigger.pathname ) === path( page.pathname );
		return own && ! /[?&]screen=(step|reset)\b/.test( trigger.search ) ? config.mode : null;
	};

	document.addEventListener( 'click', ( event ) => {
		const trigger = event.target.closest?.( 'a[href], button' );
		if ( event.defaultPrevented || ! trigger || dialog?.contains( trigger ) || isModified( event ) || ( trigger.target && trigger.target !== '_self' ) ) {
			return;
		}
		const mode = modeOf( trigger );
		const url = trigger.href || config.page;
		if ( ! mode || mode === 'page' || ! url ) {
			return;
		}
		event.preventDefault();
		if ( ! busy ) {
			open( trigger, mode, url );
		}
	} );

	// Return with the Back button after sign-in: the page from the browser cache still shows the window.
	window.addEventListener( 'pageshow', ( event ) => {
		if ( event.persisted && dialog?.open ) {
			location.reload();
		}
	} );
} )();

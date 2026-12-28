/* Look settings: presets, dependent fields, images and live preview. */
( () => {
	const root = document.querySelector( '.portico-look' );
	const config = window.porticoDesign;
	if ( ! root || ! config ) {
		return;
	}

	const form = root.closest( 'form' );
	const sets = JSON.parse( root.dataset.sets );
	const stage = root.querySelector( '.portico-look__stage' );
	const frame = stage.querySelector( 'iframe' );
	const status = root.querySelector( '.portico-look__status' );
	const screen = root.querySelector( '[data-preview-screen]' );
	const mode = root.querySelector( '[data-preview-mode]' );
	const own = [ ...root.querySelectorAll( '[data-set-key]:not([data-set-key=""])' ) ];
	const isColor = ( value ) => /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test( value );
	const long = ( value ) => ( value.length === 4 ? value.replace( /[0-9a-f]/gi, '$&$&' ) : value );

	let timer;
	let request;

	// Matches dependent fields, preset hints and group titles to the chosen values.
	const sync = () => {
		const set = sets[ root.querySelector( '[name$="[preset]"]:checked' ).value ];
		own.forEach( ( input ) => {
			input.placeholder = set[ input.dataset.setKey ];
			const picker = input.previousElementSibling;
			if ( picker?.type === 'color' && ( isColor( input.value ) || ! input.value ) ) {
				picker.value = long( input.value || input.placeholder );
			}
		} );
		root.querySelectorAll( '[data-when]' ).forEach( ( row ) => {
			const [ key, value ] = row.dataset.when.split( '=' );
			row.hidden = root.querySelector( `[data-key="${ key }"]` ).value !== value;
		} );
		root.querySelectorAll( '.portico-look__group' ).forEach( ( group ) => {
			const select = group.querySelector( 'select' );
			group.querySelector( '.portico-look__value' ).textContent = select ? select.selectedOptions[ 0 ].text : '';
		} );
	};

	const say = ( text, error ) => {
		status.textContent = text;
		status.toggleAttribute( 'data-error', error );
	};

	const preview = async () => {
		request?.abort();
		request = new AbortController();
		const { signal } = request;
		const body = new FormData( form );
		body.set( 'action', 'portico_design_preview' );
		body.set( '_ajax_nonce', config.nonce );
		body.set( 'screen', screen.value );
		body.set( 'mode', mode?.value ?? '' );
		try {
			const answer = await ( await fetch( config.url, { method: 'POST', body, signal } ) ).json();
			if ( answer.success ) {
				frame.srcdoc = answer.data.html;
				say( answer.data.status, false );
			} else {
				say( typeof answer.data === 'string' ? answer.data : config.fail, true );
			}
		} catch ( error ) {
			if ( error.name !== 'AbortError' ) {
				say( config.fail, true );
			}
		}
	};

	const update = () => {
		sync();
		clearTimeout( timer );
		timer = setTimeout( preview, 300 );
	};

	const showImage = ( box, id, url ) => {
		box.querySelector( 'input' ).value = id;
		box.querySelector( '[data-image="remove"]' ).hidden = ! id;
		const picture = box.querySelector( '.portico-look__picture' );
		picture.replaceChildren();
		if ( url ) {
			const img = new Image();
			img.alt = '';
			img.src = url;
			picture.append( img );
		}
	};
	const images = [ ...root.querySelectorAll( '.portico-look__image' ) ].map( ( box ) => [ box, box.querySelector( 'input' ).value, box.querySelector( 'img' )?.src ] );

	root.addEventListener( 'input', ( event ) => {
		const { target } = event;
		if ( target.name?.endsWith( '[preset]' ) ) {
			// A preset applies as a whole: custom colors and radii are reset.
			own.forEach( ( input ) => {
				input.value = '';
			} );
			root.querySelector( '[data-key="font"]' ).value = 'preset';
		} else if ( target.type === 'color' ) {
			target.nextElementSibling.value = target.value;
		}
		update();
	} );

	root.addEventListener( 'click', ( event ) => {
		const device = event.target.closest( '[data-preview-device]' );
		if ( device ) {
			stage.dataset.device = device.dataset.previewDevice;
			root.querySelectorAll( '[data-preview-device]' ).forEach( ( button ) => button.setAttribute( 'aria-pressed', String( button === device ) ) );
		}

		const action = event.target.closest( '[data-image]' )?.dataset.image;
		if ( ! action ) {
			return;
		}
		const box = event.target.closest( '.portico-look__image' );
		if ( action === 'remove' ) {
			showImage( box, 0 );
			box.querySelector( '[data-image="choose"]' ).focus();
			update();
			return;
		}
		const picker = window.wp.media( { title: config.title, library: { type: 'image' }, multiple: false } );
		picker.on( 'select', () => {
			const file = picker.state().get( 'selection' ).first().toJSON();
			showImage( box, file.id, file.sizes?.medium?.url ?? file.url );
			update();
		} );
		picker.open();
	} );

	form.addEventListener( 'reset', () => {
		// Fields return to their initial values after the event; the browser does not reset hidden fields.
		setTimeout( () => {
			images.forEach( ( [ box, id, url ] ) => showImage( box, Number( id ), url ) );
			update();
		} );
	} );

	new ResizeObserver( () => stage.style.setProperty( '--portico-stage', stage.clientWidth ) ).observe( stage );
	sync();
	preview();
} )();

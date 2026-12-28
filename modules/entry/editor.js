/**
 * Sign-in block in the editor: the label is edited in place, the rest in the panel.
 */
( ( wp ) => {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, RichText, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const data = window.porticoEntryEditor;
	if ( ! data ) {
		return;
	}

	wp.blocks.registerBlockType( 'portico/entry', {
		edit: ( { attributes, setAttributes } ) => {
			const select = ( key, label, options ) =>
				el( SelectControl, {
					label,
					options,
					value: attributes[ key ],
					onChange: ( value ) => setAttributes( { [ key ]: value } ),
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} );

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: data.panel },
						select( 'mode', data.mode, data.modes ),
						select( 'look', data.look, data.looks ),
						select( 'signedIn', data.signedIn, data.states )
					)
				),
				el(
					'div',
					useBlockProps(),
					el( RichText, {
						tagName: attributes.look === 'link' ? 'a' : 'span',
						className: attributes.look === 'link' ? undefined : 'wp-element-button',
						value: attributes.text,
						placeholder: data.text,
						'aria-label': data.panel,
						allowedFormats: [],
						disableLineBreaks: true,
						onChange: ( text ) => setAttributes( { text } ),
					} )
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );

( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'zettelkork/board', {
		edit: function ( props ) {
			var board = props.attributes.board;
			return el(
				wp.element.Fragment,
				null,
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'Zettelkork', 'zettelkork' ) },
						el( wp.components.TextControl, {
							label: __( 'Board (slug)', 'zettelkork' ),
							value: board || '',
							onChange: function ( value ) {
								props.setAttributes( { board: value } );
							},
						} )
					)
				),
				el( 'div', wp.blockEditor.useBlockProps(),
					board
						? el( wp.serverSideRender, { block: 'zettelkork/board', attributes: props.attributes } )
						: el( 'p', null, __( 'Please enter the board slug in the sidebar.', 'zettelkork' ) )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );

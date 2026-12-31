/**
 * Editor side of the Moto Storie Schedule and Moto Storie Episodes blocks.
 *
 * Plain JavaScript: there is no build step, this is the source.
 */
( function ( blocks, blockEditor, components, element, ServerSideRender ) {
	'use strict';

	var el = element.createElement;
	var text = window.motostoriePlayerLists;

	[ 'moto-storie-player/schedule', 'moto-storie-player/episodes' ].forEach( function ( name ) {
		blocks.registerBlockType( name, {
			edit: function ( props ) {
				return el(
					element.Fragment,
					null,
					el(
						blockEditor.InspectorControls,
						null,
						el(
							components.PanelBody,
							{ title: text.panel },
							el( components.RangeControl, {
								__next40pxDefaultSize: true,
								__nextHasNoMarginBottom: true,
								label: text.count,
								value: props.attributes.count,
								min: 1,
								max: 20,
								onChange: function ( count ) {
									props.setAttributes( { count: count || 5 } );
								},
							} )
						)
					),
					el(
						'div',
						blockEditor.useBlockProps(),
						el(
							components.Disabled,
							null,
							el( ServerSideRender, {
								block: name,
								attributes: { count: props.attributes.count },
							} )
						)
					)
				);
			},
			save: function () {
				return null;
			},
		} );
	} );
} )(
	window.wp.blocks,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.element,
	window.wp.serverSideRender
);

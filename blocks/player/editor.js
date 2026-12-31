/**
 * Editor side of the Moto Storie Player block.
 *
 * Plain JavaScript: there is no build step, this is the source.
 */
( function ( blocks, blockEditor, components, element, ServerSideRender ) {
	'use strict';

	var el = element.createElement;
	var text = window.motostoriePlayerBlock;

	blocks.registerBlockType( 'moto-storie-player/player', {
		edit: function ( props ) {
			var attributes = props.attributes;

			return el(
				element.Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: text.panel },
						el( components.SelectControl, {
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
							label: text.layout,
							value: attributes.layout,
							options: [
								{ value: 'card', label: text.card },
								{ value: 'compact', label: text.compact },
								{ value: 'button', label: text.button },
							],
							onChange: function ( layout ) {
								props.setAttributes( { layout: layout } );
							},
						} ),
						el( components.SelectControl, {
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
							label: text.theme,
							value: attributes.theme,
							options: [
								{ value: '', label: text.themeGlobal },
								{ value: 'dark', label: text.dark },
								{ value: 'light', label: text.light },
								{ value: 'auto', label: text.auto },
							],
							onChange: function ( theme ) {
								props.setAttributes( { theme: theme } );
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
							block: 'moto-storie-player/player',
							attributes: {
								layout: attributes.layout,
								theme: attributes.theme,
							},
						} )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.element,
	window.wp.serverSideRender
);

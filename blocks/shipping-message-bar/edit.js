/* global codemFsbBlock */
// ES5 on purpose. The block editor script has no build step.
( function ( blocks, element, blockEditor, components, serverSideRender, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var ServerSideRender = serverSideRender.default || serverSideRender;

	blocks.registerBlockType( 'codem/shipping-message-bar', {
		edit: function ( props ) {
			var blockProps = blockEditor.useBlockProps();
			var bars = ( window.codemFsbBlock && window.codemFsbBlock.bars ) ? window.codemFsbBlock.bars : [];
			var options = [
				{
					label: __( 'First matching manual bar', 'codem-shipping-message-bar' ),
					value: '0'
				}
			];

			bars.forEach( function ( bar ) {
				options.push( {
					label: bar.name,
					value: String( bar.id )
				} );
			} );

			return el(
				'div',
				blockProps,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{
							title: __( 'Bar', 'codem-shipping-message-bar' ),
							initialOpen: true
						},
						el( components.SelectControl, {
							label: __( 'Shipping message bar', 'codem-shipping-message-bar' ),
							value: String( props.attributes.barId || 0 ),
							options: options,
							help: __( 'Visitors see the bar only when its country, customer, and page rules match. Set the bar position to Manual if it should not also be fixed to the screen.', 'codem-shipping-message-bar' ),
							onChange: function ( value ) {
								props.setAttributes( { barId: parseInt( value, 10 ) || 0 } );
							}
						} )
					)
				),
				el( ServerSideRender, {
					block: 'codem/shipping-message-bar',
					attributes: props.attributes
				} )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender, window.wp.i18n ) );

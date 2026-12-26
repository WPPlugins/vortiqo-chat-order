/* Vortiqo Chat Order – blocks (no build step). */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var TextControl = wp.components.TextControl;
	var ComboboxControl = wp.components.ComboboxControl;
	var ServerSideRender = wp.serverSideRender;
	var D = window.cobwBlocks || { categories: [], products: [], sorts: {} };
	var TD = 'vortiqo-chat-order';

	var icon = el( 'svg', { viewBox: '0 0 24 24', width: 24, height: 24 },
		el( 'path', { fill: 'currentColor', d: 'M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM5.2 4l.6 3H21l-2 8H7.3L4.4 2H1v2h2.6l2.9 13H19v-2H7.9l-.4-2H18.4l2.6-9H6.2L5.8 4H5.2Z' } )
	);

	function preview( name, props, inspector ) {
		return el( 'div', useBlockProps(), inspector || null, el( ServerSideRender, { block: name, attributes: props.attributes } ) );
	}

	function sortOptions() {
		var out = [ { value: '', label: __( 'Use default from settings', TD ) } ];
		Object.keys( D.sorts || {} ).forEach( function ( k ) {
			out.push( { value: k, label: D.sorts[ k ] } );
		} );
		return out;
	}

	registerBlockType( 'cobw/catalog', {
		apiVersion: 2,
		title: __( 'Product Catalog', TD ),
		description: __( 'Grid of products with search, filter and WhatsApp ordering.', TD ),
		category: 'cobw',
		icon: icon,
		keywords: [ 'whatsapp', 'catalog', 'products', 'shop' ],
		supports: { html: false, align: [ 'wide', 'full' ] },
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( v ) {
					var o = {};
					o[ key ] = v;
					props.setAttributes( o );
				};
			};
			return preview( 'cobw/catalog', props, el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: __( 'Products', TD ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Category', TD ),
							value: a.category,
							options: [ { value: '', label: __( 'All categories', TD ) } ].concat( D.categories ),
							onChange: set( 'category' )
						} ),
						el( TextControl, {
							label: __( 'Only these product IDs (optional)', TD ),
							help: __( 'Comma separated, e.g. 12,15,18', TD ),
							value: a.ids,
							onChange: set( 'ids' )
						} ),
						el( ToggleControl, { label: __( 'Featured products only', TD ), checked: a.featured, onChange: set( 'featured' ) } ),
						el( ToggleControl, { label: __( 'Products on sale only', TD ), checked: a.onSale, onChange: set( 'onSale' ) } ),
						el( SelectControl, { label: __( 'Sorting', TD ), value: a.orderby, options: sortOptions(), onChange: set( 'orderby' ) } )
					),
					el( PanelBody, { title: __( 'Layout', TD ), initialOpen: false },
						el( RangeControl, { label: __( 'Columns (0 = default)', TD ), value: a.columns, min: 0, max: 6, onChange: set( 'columns' ) } ),
						el( RangeControl, { label: __( 'Products per page (0 = default)', TD ), value: a.perPage, min: 0, max: 60, onChange: set( 'perPage' ) } ),
						el( RangeControl, { label: __( 'Show only this many, no pages (0 = off)', TD ), value: a.limit, min: 0, max: 60, onChange: set( 'limit' ) } ),
						el( ToggleControl, { label: __( 'Search box', TD ), checked: a.search, onChange: set( 'search' ) } ),
						el( ToggleControl, { label: __( 'Category filter', TD ), checked: a.filter, onChange: set( 'filter' ) } ),
						el( ToggleControl, { label: __( 'Sorting dropdown', TD ), checked: a.sort, onChange: set( 'sort' ) } ),
						el( ToggleControl, { label: __( 'Pagination', TD ), checked: a.pagination, onChange: set( 'pagination' ) } )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	registerBlockType( 'cobw/product', {
		apiVersion: 2,
		title: __( 'Single Product', TD ),
		description: __( 'One product with gallery, options and order buttons.', TD ),
		category: 'cobw',
		icon: icon,
		keywords: [ 'whatsapp', 'product' ],
		supports: { html: false },
		edit: function ( props ) {
			var Picker = ComboboxControl || SelectControl;
			return preview( 'cobw/product', props, el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: __( 'Product', TD ) },
						el( Picker, {
							label: __( 'Choose product', TD ),
							value: props.attributes.id || '',
							options: ( ComboboxControl ? [] : [ { value: 0, label: '—' } ] ).concat( D.products ),
							onChange: function ( v ) {
								props.setAttributes( { id: parseInt( v, 10 ) || 0 } );
							}
						} )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	registerBlockType( 'cobw/basket', {
		apiVersion: 2,
		title: __( 'Basket & Checkout', TD ),
		description: __( 'Show the basket and checkout form inside a page.', TD ),
		category: 'cobw',
		icon: icon,
		supports: { html: false, multiple: false },
		edit: function ( props ) {
			return preview( 'cobw/basket', props );
		},
		save: function () {
			return null;
		}
	} );

	registerBlockType( 'cobw/basket-button', {
		apiVersion: 2,
		title: __( 'Basket Button', TD ),
		description: __( 'A basket icon with item count, for headers and menus.', TD ),
		category: 'cobw',
		icon: icon,
		supports: { html: false },
		edit: function ( props ) {
			return preview( 'cobw/basket-button', props, el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: __( 'Button', TD ) },
						el( TextControl, {
							label: __( 'Text', TD ),
							value: props.attributes.text,
							onChange: function ( v ) {
								props.setAttributes( { text: v } );
							}
						} ),
						el( ToggleControl, {
							label: __( 'Show total', TD ),
							checked: props.attributes.showTotal,
							onChange: function ( v ) {
								props.setAttributes( { showTotal: v } );
							}
						} )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );

	registerBlockType( 'cobw/categories', {
		apiVersion: 2,
		title: __( 'Product Categories', TD ),
		description: __( 'Grid of your product categories with images.', TD ),
		category: 'cobw',
		icon: icon,
		supports: { html: false, align: [ 'wide', 'full' ] },
		edit: function ( props ) {
			return preview( 'cobw/categories', props, el( InspectorControls, { key: 'i' },
					el( PanelBody, { title: __( 'Layout', TD ) },
						el( RangeControl, {
							label: __( 'Columns', TD ),
							value: props.attributes.columns,
							min: 1,
							max: 6,
							onChange: function ( v ) {
								props.setAttributes( { columns: v } );
							}
						} ),
						el( ToggleControl, {
							label: __( 'Show product count', TD ),
							checked: props.attributes.showCount,
							onChange: function ( v ) {
								props.setAttributes( { showCount: v } );
							}
						} )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );

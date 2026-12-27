/**
 * Cornerbell blocks: the saved chat and call buttons, or one custom button, inside content (rendered on the server).
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var ServerSideRender = wp.serverSideRender;

	wp.blocks.registerBlockType( 'cornerbell/buttons', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Buttons', 'cornerbell' ) },
						el( SelectControl, {
							label: __( 'Show', 'cornerbell' ),
							value: a.show,
							options: [
								{ label: __( 'Chat and call', 'cornerbell' ), value: 'both' },
								{ label: __( 'Chat only', 'cornerbell' ), value: 'whatsapp' },
								{ label: __( 'Call only', 'cornerbell' ), value: 'call' },
								{ label: __( 'All buttons', 'cornerbell' ), value: 'all' },
							],
							onChange: function ( v ) {
								props.setAttributes( { show: v } );
							},
						} ),
						el( SelectControl, {
							label: __( 'Alignment', 'cornerbell' ),
							value: a.buttonAlign,
							options: [
								{ label: __( 'Default', 'cornerbell' ), value: '' },
								{ label: __( 'Left', 'cornerbell' ), value: 'left' },
								{ label: __( 'Center', 'cornerbell' ), value: 'center' },
								{ label: __( 'Right', 'cornerbell' ), value: 'right' },
							],
							onChange: function ( v ) {
								props.setAttributes( { buttonAlign: v } );
							},
						} )
					)
				),
				el( ServerSideRender, { block: 'cornerbell/buttons', attributes: a } )
			);
		},
		save: function () {
			return null;
		},
	} );

	/* One custom button: the same options as the [cornerbell_button] shortcode. */
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var ToggleControl = wp.components.ToggleControl;
	var Disabled = wp.components.Disabled;
	var PanelColorSettings = wp.blockEditor.PanelColorSettings;

	wp.blocks.registerBlockType( 'cornerbell/button', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( v ) {
					var o = {};
					o[ key ] = undefined === v || null === v ? '' : v;
					props.setAttributes( o );
				};
			};
			var select = function ( key, label, options, help ) {
				return el( SelectControl, { label: label, value: a[ key ], options: options, onChange: set( key ), help: help } );
			};
			var number = function ( key, label, min, max ) {
				return el( TextControl, { label: label, type: 'number', min: min, max: max, value: a[ key ], onChange: set( key ) } );
			};
			var phone = [ 'whatsapp', 'call', 'sms' ].indexOf( a.type ) > -1;
			var contact = {
				whatsapp: __( 'Number (with + and the country code)', 'cornerbell' ),
				call: __( 'Number (with + and the country code)', 'cornerbell' ),
				sms: __( 'Number (with + and the country code)', 'cornerbell' ),
				email: __( 'Email address', 'cornerbell' ),
				telegram: __( 'Telegram username', 'cornerbell' ),
				messenger: __( 'Messenger username', 'cornerbell' ),
				link: __( 'Web address (https://...)', 'cornerbell' ),
			};
			var asIs = { label: __( 'As set in Settings > Cornerbell', 'cornerbell' ), value: '' };
			var yesNo = [ asIs, { label: __( 'Yes', 'cornerbell' ), value: 'yes' }, { label: __( 'No', 'cornerbell' ), value: 'no' } ];
			var hasMessage = [ 'whatsapp', 'sms', 'email' ].indexOf( a.type ) > -1;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Button', 'cornerbell' ) },
						select( 'type', __( 'Type', 'cornerbell' ), [
							{ label: 'WhatsApp', value: 'whatsapp' },
							{ label: __( 'Call', 'cornerbell' ), value: 'call' },
							{ label: __( 'SMS', 'cornerbell' ), value: 'sms' },
							{ label: __( 'Email', 'cornerbell' ), value: 'email' },
							{ label: 'Telegram', value: 'telegram' },
							{ label: 'Messenger', value: 'messenger' },
							{ label: __( 'Link', 'cornerbell' ), value: 'link' },
						] ),
						el( TextControl, { label: __( 'Text on the button', 'cornerbell' ), value: a.label, onChange: set( 'label' ) } ),
						el( TextControl, {
							label: contact[ a.type ],
							value: a.to,
							onChange: set( 'to' ),
							help: 'link' === a.type ? '' : __( 'Leave empty to use the one saved in Settings > Cornerbell.', 'cornerbell' ),
							type: phone ? 'tel' : 'text',
						} ),
						hasMessage &&
							el( TextareaControl, {
								label: __( 'Ready message', 'cornerbell' ),
								value: a.message,
								onChange: set( 'message' ),
								help: __( 'Leave empty for your saved message. Tags: {page_title}, {page_url}, {site_name}, and on product pages {product_name}, {product_price}, {product_sku}.', 'cornerbell' ),
							} ),
						'email' === a.type && el( TextControl, { label: __( 'Email subject', 'cornerbell' ), value: a.subject, onChange: set( 'subject' ) } ),
						'link' === a.type && select( 'newTab', __( 'Open in a new tab', 'cornerbell' ), [ { label: __( 'Automatic', 'cornerbell' ), value: '' }, yesNo[ 1 ], yesNo[ 2 ] ] ),
						select( 'hours', __( 'Follow office hours', 'cornerbell' ), yesNo )
					),
					el(
						PanelBody,
						{ title: __( 'Look', 'cornerbell' ), initialOpen: false },
						select( 'look', __( 'Style', 'cornerbell' ), [
							asIs,
							{ label: __( 'Match my theme\'s buttons', 'cornerbell' ), value: 'theme' },
							{ label: __( 'Copy of my shop\'s button', 'cornerbell' ), value: 'match' },
							{ label: __( 'Cornerbell pill', 'cornerbell' ), value: 'pill' },
							{ label: __( 'Custom shape and text', 'cornerbell' ), value: 'custom' },
						] ),
						select( 'buttonAlign', __( 'Alignment', 'cornerbell' ), [
							{ label: __( 'Default', 'cornerbell' ), value: '' },
							{ label: __( 'Left', 'cornerbell' ), value: 'left' },
							{ label: __( 'Center', 'cornerbell' ), value: 'center' },
							{ label: __( 'Right', 'cornerbell' ), value: 'right' },
						] ),
						el( ToggleControl, { label: __( 'Full width', 'cornerbell' ), checked: !! a.fullWidth, onChange: set( 'fullWidth' ) } ),
						el( ToggleControl, { label: __( 'Show the icon', 'cornerbell' ), checked: !! a.icon, onChange: set( 'icon' ) } ),
						a.icon &&
							select( 'iconPosition', __( 'Icon', 'cornerbell' ), [
								asIs,
								{ label: __( 'Before the text', 'cornerbell' ), value: 'before' },
								{ label: __( 'After the text', 'cornerbell' ), value: 'after' },
							] ),
						number( 'radius', __( 'Corner radius (px, 0 = square)', 'cornerbell' ), 0, 60 ),
						number( 'border', __( 'Border width (px)', 'cornerbell' ), 0, 6 ),
						number( 'size', __( 'Text size (px)', 'cornerbell' ), 11, 28 ),
						number( 'height', __( 'Height (px)', 'cornerbell' ), 28, 80 ),
						select( 'weight', __( 'Text weight', 'cornerbell' ), [
							asIs,
							{ label: __( 'Normal', 'cornerbell' ), value: '400' },
							{ label: __( 'Medium', 'cornerbell' ), value: '500' },
							{ label: __( 'Semi-bold', 'cornerbell' ), value: '600' },
							{ label: __( 'Bold', 'cornerbell' ), value: '700' },
						] ),
						select( 'uppercase', __( 'CAPITAL LETTERS', 'cornerbell' ), yesNo )
					),
					el( PanelColorSettings, {
						title: __( 'Colours', 'cornerbell' ),
						initialOpen: false,
						colorSettings: [
							{ value: a.bg, onChange: set( 'bg' ), label: __( 'Background', 'cornerbell' ) },
							{ value: a.fg, onChange: set( 'fg' ), label: __( 'Text', 'cornerbell' ) },
							{ value: a.hoverBg, onChange: set( 'hoverBg' ), label: __( 'Background on hover', 'cornerbell' ) },
							{ value: a.hoverFg, onChange: set( 'hoverFg' ), label: __( 'Text on hover', 'cornerbell' ) },
							{ value: a.borderCol, onChange: set( 'borderCol' ), label: __( 'Border colour', 'cornerbell' ) },
						],
					} )
				),
				// The preview is the real button; it does not open while you edit.
				el( Disabled, null, el( ServerSideRender, { block: 'cornerbell/button', attributes: a } ) )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );

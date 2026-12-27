/* Cornerbell: keeps the "Order on WhatsApp" links up to date with the chosen options, quantity, cart and checkout fields. No libraries. */
( function () {
	'use strict';
	var doc = document;

	// Same rules as the plugin's PHP: fill the tags, drop label lines left empty ("SKU:"), tidy spaces.
	function fill( tpl, tags ) {
		var out = [];
		String( tpl ).split( /\r\n|\r|\n/ ).forEach( function ( line ) {
			var found = line.match( /\{[a-z_]+\}/g );
			if ( found && ! found.some( function ( t ) {
				return undefined !== tags[ t ] && null !== tags[ t ] && '' !== String( tags[ t ] ).trim();
			} ) ) {
				return;
			}
			Object.keys( tags ).forEach( function ( k ) {
				line = line.split( k ).join( null === tags[ k ] || undefined === tags[ k ] ? '' : String( tags[ k ] ) );
			} );
			out.push( line.replace( /\(\s*\)/g, '' ).replace( /[ \t]{2,}/g, ' ' ).replace( /\s+$/, '' ) );
		} );
		return out.join( '\n' ).replace( /\n{3,}/g, '\n\n' ).trim();
	}

	function money( amount, c ) {
		var n = Number( amount ) || 0;
		var fixed = n.toFixed( c.dec ).split( '.' );
		var int = fixed[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, c.ts );
		var num = int + ( c.dec > 0 ? c.ds + fixed[ 1 ] : '' );
		switch ( c.pos ) {
			case 'right':
				return num + c.sym;
			case 'left_space':
				return c.sym + ' ' + num;
			case 'right_space':
				return num + ' ' + c.sym;
		}
		return c.sym + num;
	}

	function setLink( a, d, message ) {
		a.href = 'https://wa.me/' + String( d.num ).replace( /\D+/g, '' ) + ( message ? '?text=' + encodeURIComponent( message ) : '' );
	}

	function data( a ) {
		if ( ! a.cnblData ) {
			try {
				a.cnblData = JSON.parse( a.getAttribute( 'data-cnbl-order' ) );
			} catch ( e ) {
				a.cnblData = null;
			}
		}
		return a.cnblData;
	}

	/* ---------- Product page ---------- */

	function optionsText( form ) {
		var parts = [];
		var selects = form.querySelectorAll( 'select[name^="attribute_"]' );
		for ( var i = 0; i < selects.length; i++ ) {
			var s = selects[ i ];
			if ( s.value ) {
				parts.push( s.options[ s.selectedIndex ].text.trim() );
			}
		}
		return parts.join( ', ' );
	}

	function findVariation( form ) {
		var input = form.querySelector( 'input[name="variation_id"], input.variation_id' );
		var id = input ? parseInt( input.value, 10 ) : 0;
		if ( form.cnblVariation && ( ! id || form.cnblVariation.variation_id === id ) ) {
			return form.cnblVariation;
		}
		if ( ! id ) {
			return null;
		}
		var list = [];
		try {
			list = JSON.parse( form.getAttribute( 'data-product_variations' ) ) || [];
		} catch ( e ) {}
		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].variation_id === id ) {
				return list[ i ];
			}
		}
		return null;
	}

	function updateProduct( a ) {
		var d = data( a );
		var form = a.closest( 'form.cart' ) || doc.querySelector( 'form.cart' );
		if ( ! d || ! form ) {
			return;
		}
		var qtyInput = form.querySelector( 'input.qty, input[name="quantity"]' );
		var qty = qtyInput ? parseFloat( qtyInput.value ) || 1 : 1;
		if ( qtyInput ) {
			var min = parseFloat( qtyInput.min );
			var max = parseFloat( qtyInput.max );
			if ( ! isNaN( min ) && qty < min ) {
				qty = min;
			}
			if ( ! isNaN( max ) && max > 0 && qty > max ) {
				qty = max;
			}
		}
		var tags = Object.assign( {}, d.tags );
		var unit = d.unit;
		var hint = a.parentNode.querySelector( '.cnbl-hint' );
		var disabled = false;
		var why = '';
		if ( d.var ) {
			var v = findVariation( form );
			if ( ! v ) {
				disabled = true;
				why = hint ? hint.getAttribute( 'data-cnbl-choose' ) : '';
			} else {
				if ( false === v.is_in_stock || false === v.is_purchasable ) {
					disabled = true;
					why = hint ? hint.getAttribute( 'data-cnbl-oos' ) : '';
				}
				unit = v.display_price;
				if ( v.sku ) {
					tags[ '{sku}' ] = v.sku;
				}
				var opts = optionsText( form );
				tags[ '{variation}' ] = opts ? ' (' + opts + ')' : '';
				if ( v.max_qty && qty > v.max_qty ) {
					qty = v.max_qty;
				}
			}
		}
		tags[ '{qty}' ] = String( qty );
		if ( null !== unit && undefined !== unit && '' !== unit ) {
			tags[ '{unit_price}' ] = money( unit, d.cur );
			tags[ '{line_total}' ] = money( unit * qty, d.cur );
		}
		setLink( a, d, fill( d.tpl, tags ) );
		a.classList.toggle( 'cnbl-disabled', disabled );
		a.setAttribute( 'aria-disabled', disabled ? 'true' : 'false' );
		if ( hint ) {
			hint.textContent = why;
			hint.hidden = ! disabled || ! why;
		}
	}

	function productLinks() {
		return doc.querySelectorAll( '.cnbl-order-wrap a[data-cnbl-order]' );
	}

	function updateAllProducts() {
		var links = productLinks();
		for ( var i = 0; i < links.length; i++ ) {
			updateProduct( links[ i ] );
		}
	}

	doc.addEventListener( 'input', function ( e ) {
		if ( e.target.closest && e.target.closest( 'form.cart' ) ) {
			updateAllProducts();
		}
	} );
	doc.addEventListener( 'change', function ( e ) {
		if ( e.target.closest && e.target.closest( 'form.cart' ) ) {
			setTimeout( updateAllProducts, 0 );
		}
	} );

	// WooCommerce announces the chosen variation with jQuery events; listen when jQuery is already on the page.
	if ( window.jQuery ) {
		window.jQuery( doc ).on( 'found_variation', 'form.variations_form', function ( e, v ) {
			this.cnblVariation = v;
			updateAllProducts();
		} );
		window.jQuery( doc ).on( 'reset_data hide_variation', 'form.variations_form', function () {
			this.cnblVariation = null;
			setTimeout( updateAllProducts, 0 );
		} );
	}

	/* ---------- Cart and checkout ---------- */

	function customerFromForm() {
		var val = function ( id ) {
			var el = doc.getElementById( id );
			return el ? el.value.trim() : '';
		};
		var name = ( val( 'billing_first_name' ) + ' ' + val( 'billing_last_name' ) ).trim() || ( val( 'billing-first_name' ) + ' ' + val( 'billing-last_name' ) ).trim() || ( val( 'shipping-first_name' ) + ' ' + val( 'shipping-last_name' ) ).trim();
		var phone = val( 'billing_phone' ) || val( 'billing-phone' ) || val( 'shipping-phone' );
		var parts = [ val( 'billing_address_1' ) || val( 'shipping-address_1' ) || val( 'billing-address_1' ), val( 'billing_address_2' ) || val( 'shipping-address_2' ), val( 'billing_city' ) || val( 'shipping-city' ) || val( 'billing-city' ), val( 'billing_state' ) || val( 'shipping-state' ), val( 'billing_country' ) || val( 'shipping-country' ) ];
		return { name: name, phone: phone, address: parts.filter( Boolean ).join( ', ' ) };
	}

	function storeCart() {
		try {
			var sel = window.wp && window.wp.data && window.wp.data.select( 'wc/store/cart' );
			return sel && sel.getCartData ? sel : null;
		} catch ( e ) {
			return null;
		}
	}

	// Live cart from the Cart and Checkout blocks (no request: the blocks already hold it).
	function cartFromStore( sel, d ) {
		var cart = sel.getCartData();
		if ( ! cart || ! cart.items || ! cart.items.length ) {
			return null;
		}
		var t = cart.totals || {};
		var unit = Math.pow( 10, t.currency_minor_unit || 0 );
		var cur = {
			sym: t.currency_symbol || d.cur.sym,
			pos: d.cur.pos,
			dec: undefined === t.currency_minor_unit ? d.cur.dec : t.currency_minor_unit,
			ds: t.currency_decimal_separator || d.cur.ds,
			ts: undefined === t.currency_thousand_separator ? d.cur.ts : t.currency_thousand_separator,
		};
		var m = function ( v ) {
			return money( ( parseInt( v, 10 ) || 0 ) / unit, cur );
		};
		var items = cart.items.map( function ( it ) {
			var line = parseInt( it.totals.line_subtotal, 10 ) + ( d.incl ? parseInt( it.totals.line_subtotal_tax || 0, 10 ) : 0 );
			return {
				name: it.name,
				var: ( it.variation || [] ).map( function ( v ) {
					return v.value;
				} ).join( ', ' ),
				qty: it.quantity,
				line: m( line ),
				sku: it.sku || '',
			};
		} );
		var discount = parseInt( t.total_discount, 10 ) + ( d.incl ? parseInt( t.total_discount_tax || 0, 10 ) : 0 );
		var codes = ( cart.coupons || [] ).map( function ( c ) {
			return String( c.code ).toUpperCase();
		} ).join( ', ' );
		var shipping = '';
		( cart.shippingRates || cart.shipping_rates || [] ).forEach( function ( pkg ) {
			( pkg.shipping_rates || [] ).forEach( function ( r ) {
				if ( r.selected ) {
					var cost = parseInt( r.price, 10 ) + ( d.incl ? parseInt( r.taxes || 0, 10 ) : 0 );
					// Same as the PHP: the template has the "Shipping:" label, so the price comes first and the method in brackets.
					shipping = cost > 0 ? m( cost ) + ( r.name ? ' (' + r.name + ')' : '' ) : r.name || '';
				}
			} );
		} );
		return {
			items: items,
			subtotal: m( parseInt( t.total_items, 10 ) + ( d.incl ? parseInt( t.total_items_tax || 0, 10 ) : 0 ) ),
			discount: discount > 0 ? '-' + m( discount ) + ( codes ? ' (' + codes + ')' : '' ) : '',
			shipping: shipping,
			total: m( t.total_price ),
		};
	}

	function customerFromStore( sel ) {
		try {
			var c = sel.getCustomerData();
			var a = c.shippingAddress && c.shippingAddress.address_1 ? c.shippingAddress : c.billingAddress;
			var b = c.billingAddress || {};
			return {
				name: ( ( b.first_name || a.first_name || '' ) + ' ' + ( b.last_name || a.last_name || '' ) ).trim(),
				phone: b.phone || a.phone || '',
				address: [ a.address_1, a.address_2, a.city, a.state, a.country ].filter( Boolean ).join( ', ' ),
			};
		} catch ( e ) {
			return null;
		}
	}

	function cartMessage( d, cart, customer ) {
		var lines = cart.items.map( function ( it ) {
			return fill( d.item, {
				'{item_name}': it.name,
				'{variation}': it.var ? ' (' + it.var + ')' : '',
				'{qty}': it.qty,
				'{line_total}': it.line,
				'{sku}': it.sku,
			} );
		} );
		return fill( d.tpl, {
			'{items}': lines.join( '\n' ),
			'{subtotal}': cart.subtotal,
			'{discount}': cart.discount,
			'{shipping}': cart.shipping,
			'{total}': cart.total,
			'{currency}': d.cur.cur,
			'{site_name}': d.site,
			'{page_url}': d.url,
			'{customer_name}': customer ? customer.name : '',
			'{customer_phone}': customer ? customer.phone : '',
			'{customer_address}': customer ? customer.address : '',
		} );
	}

	function updateCart( a ) {
		var d = data( a );
		if ( ! d ) {
			return;
		}
		var sel = storeCart();
		var cart = ( sel && cartFromStore( sel, d ) ) || d.data;
		var customer = null;
		if ( 'checkout' === d.kind ) {
			customer = ( sel && customerFromStore( sel ) ) || customerFromForm();
			if ( ! customer.name && ! customer.phone ) {
				var f = customerFromForm();
				customer = f.name || f.phone ? f : customer;
			}
		}
		setLink( a, d, cartMessage( d, cart, customer ) );
	}

	function cartLinks() {
		return doc.querySelectorAll( '.cnbl-cart-wrap a[data-cnbl-order]' );
	}

	function updateAllCarts() {
		var links = cartLinks();
		for ( var i = 0; i < links.length; i++ ) {
			updateCart( links[ i ] );
		}
	}

	// Always build the newest message right before the link opens.
	[ 'pointerdown', 'focusin', 'keydown', 'click' ].forEach( function ( type ) {
		doc.addEventListener(
			type,
			function ( e ) {
				var a = e.target.closest && e.target.closest( 'a[data-cnbl-order]' );
				if ( ! a ) {
					return;
				}
				if ( a.closest( '.cnbl-cart-wrap' ) ) {
					updateCart( a );
				} else {
					updateProduct( a );
					if ( 'click' === type && a.classList.contains( 'cnbl-disabled' ) ) {
						e.preventDefault();
						var hint = a.parentNode.querySelector( '.cnbl-hint' );
						if ( hint ) {
							hint.hidden = false;
						}
					}
				}
			},
			true
		);
	} );

	/* ---------- Cart and Checkout blocks: put the button under their main button ---------- */

	var PLACES = {
		cart: '.wp-block-woocommerce-cart .wp-block-woocommerce-proceed-to-checkout-block',
		checkout: '.wp-block-woocommerce-checkout .wc-block-checkout__actions',
	};

	function movers() {
		return doc.querySelectorAll( '.cnbl-cart-wrap[data-cnbl-move]' );
	}

	// Newer WooCommerce (11.x) draws its cart and checkout buttons as theme block buttons: the button has the
	// block button class and sits in a block button wrapper, and themes (Twenty Twenty-Five) take corners and
	// font from that pair. In Match mode, copy both from the block's own button.
	function matchBlockButton( w, target ) {
		var own = target.querySelector( '.wc-block-components-button' );
		var chips = w.querySelectorAll( 'a.cnbl-chip.wc-block-components-button' );
		if ( ! own || ! own.classList.contains( 'wp-block-button__link' ) ) {
			return;
		}
		var inWrapper = own.parentElement && own.parentElement.classList.contains( 'wp-block-button' );
		for ( var i = 0; i < chips.length; i++ ) {
			chips[ i ].classList.add( 'wp-block-button__link' );
			if ( inWrapper && chips[ i ].parentElement ) {
				chips[ i ].parentElement.classList.add( 'wp-block-button' );
			}
		}
	}

	function place() {
		var wraps = movers();
		for ( var i = 0; i < wraps.length; i++ ) {
			var w = wraps[ i ];
			var target = doc.querySelector( PLACES[ w.getAttribute( 'data-cnbl-move' ) ] || '' );
			if ( target && target.nextElementSibling !== w ) {
				target.insertAdjacentElement( 'afterend', w );
			}
			if ( target ) {
				w.classList.add( 'cnbl-placed' );
				w.style.visibility = '';
				matchBlockButton( w, target );
			}
		}
	}

	function watchBlocks() {
		var wraps = movers();
		if ( ! wraps.length ) {
			return;
		}
		for ( var i = 0; i < wraps.length; i++ ) {
			// Hidden until the block has drawn its own button, so it does not jump; shown anyway if that never happens.
			if ( ! wraps[ i ].classList.contains( 'cnbl-placed' ) ) {
				wraps[ i ].style.visibility = 'hidden';
			}
		}
		place();
		var root = doc.querySelector( '.wp-block-woocommerce-cart, .wp-block-woocommerce-checkout' );
		if ( root && window.MutationObserver ) {
			var queued = false;
			new MutationObserver( function () {
				if ( ! queued ) {
					queued = true;
					( window.requestAnimationFrame || setTimeout )( function () {
						queued = false;
						place();
					} );
				}
			} ).observe( root, { childList: true, subtree: true } );
		}
		window.addEventListener( 'load', function () {
			setTimeout( function () {
				for ( var j = 0; j < wraps.length; j++ ) {
					wraps[ j ].style.visibility = '';
				}
			}, 2500 );
		} );
	}
	watchBlocks();

	var subscribed = false;
	function subscribe() {
		if ( subscribed || ! cartLinks().length || ! storeCart() || ! window.wp.data.subscribe ) {
			return;
		}
		subscribed = true;
		var timer = 0;
		window.wp.data.subscribe( function () {
			clearTimeout( timer );
			timer = setTimeout( updateAllCarts, 150 );
		} );
		updateAllCarts();
	}
	subscribe();
	window.addEventListener( 'load', subscribe );
	doc.addEventListener( 'input', function ( e ) {
		if ( e.target.closest && e.target.closest( 'form.checkout, .wc-block-checkout' ) ) {
			updateAllCarts();
		}
	} );

	// Shop grids: "Order on WhatsApp" is longer than "Add to cart" and wraps to two lines in narrow cards. When it
	// does, the button first takes less space at its sides, then leaves out its icon.
	function wrapsLabel( a ) {
		var label = a.querySelector( '.cnbl-label' );
		if ( ! label || ! label.getBoundingClientRect().height ) {
			return false;
		}
		var cs = window.getComputedStyle( label );
		var line = parseFloat( cs.lineHeight ) || parseFloat( cs.fontSize ) * 1.4;
		return label.getBoundingClientRect().height > line * 1.5;
	}
	// Shop grids: line the button up with the card's own Add to cart button (left, centre or right).
	function alignLoop() {
		var wraps = doc.querySelectorAll( '.cnbl-loop' );
		for ( var i = 0; i < wraps.length; i++ ) {
			var w = wraps[ i ];
			var card = w.closest( 'li, .product, .wc-block-product, .wp-block-post' ) || w.parentElement;
			// The first visible one: some themes (Astra) also put a hidden icon-only Add to cart on the card.
			var own = null;
			var list = card ? card.querySelectorAll( '.add_to_cart_button, .wc-block-components-product-button__button, a.button, button.button' ) : [];
			for ( var k = 0; k < list.length && ! own; k++ ) {
				var cs = window.getComputedStyle( list[ k ] );
				if ( ! w.contains( list[ k ] ) && 'hidden' !== cs.visibility && parseFloat( cs.opacity ) > 0 && list[ k ].getBoundingClientRect().width > 30 ) {
					own = list[ k ];
				}
			}
			w.classList.remove( 'cnbl-align-left', 'cnbl-align-center', 'cnbl-align-right' );
			if ( ! own ) {
				// Add to cart hidden (WhatsApp only): follow the card's own text alignment.
				var ta = card ? window.getComputedStyle( card ).textAlign : '';
				if ( 'center' === ta ) {
					w.classList.add( 'cnbl-align-center' );
				} else if ( 'right' === ta || 'end' === ta ) {
					w.classList.add( 'cnbl-align-right' );
				} else if ( 'left' === ta || 'start' === ta ) {
					w.classList.add( 'cnbl-align-left' );
				}
				continue;
			}
			var box = w.getBoundingClientRect();
			var b = own.getBoundingClientRect();
			if ( b.width >= box.width - 4 ) {
				continue;
			}
			var left = b.left - box.left;
			var right = box.right - b.right;
			// The classes are start and end of the line: swapped on right-to-left pages.
			var rtl = 'rtl' === window.getComputedStyle( w ).direction;
			w.classList.add( Math.abs( left - right ) <= 6 ? 'cnbl-align-center' : ( ( left < right ) !== rtl ? 'cnbl-align-left' : 'cnbl-align-right' ) );
		}
	}
	function fitLoop() {
		alignLoop();
		var chips = doc.querySelectorAll( '.cnbl-loop a.cnbl-chip' );
		for ( var i = 0; i < chips.length; i++ ) {
			var a = chips[ i ];
			a.classList.remove( 'cnbl-tight', 'cnbl-noicon' );
			if ( wrapsLabel( a ) ) {
				a.classList.add( 'cnbl-tight' );
				if ( wrapsLabel( a ) && a.querySelector( '.cnbl-svg' ) ) {
					a.classList.add( 'cnbl-noicon' );
				}
			}
		}
	}
	if ( doc.querySelector( '.cnbl-loop a.cnbl-chip' ) ) {
		var fitTimer = 0;
		fitLoop();
		window.addEventListener( 'load', fitLoop );
		window.addEventListener( 'resize', function () {
			clearTimeout( fitTimer );
			fitTimer = setTimeout( fitLoop, 150 );
		} );
	}

	updateAllProducts();
	updateAllCarts();
} )();

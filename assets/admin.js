/* Cornerbell dashboard: tabs, repeaters, pickers, live preview and order message preview. */
( function () {
	'use strict';
	var cfg = window.cornerbellAdmin || { icons: {}, fallback: {}, money: [] };
	var __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : function ( t ) {
		return t;
	};
	var form = document.querySelector( '.cnbl-form' );
	if ( ! form ) {
		return;
	}
	var $ = function ( id ) {
		return document.getElementById( id );
	};
	var q = function ( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	};
	var field = function ( name ) {
		return form.querySelector( '[name="cornerbell_settings[' + name.split( '.' ).join( '][' ) + ']"]' );
	};
	var val = function ( name ) {
		var el = field( name );
		if ( ! el ) {
			return '';
		}
		if ( 'radio' === el.type ) {
			var on = form.querySelector( '[name="' + el.name + '"]:checked' );
			return on ? on.value : '';
		}
		return 'checkbox' === el.type ? el.checked : el.value;
	};

	/* ---------- Tabs ---------- */
	var tabs = q( '.cnbl-tabs .nav-tab' );
	function showTab( key ) {
		if ( ! document.querySelector( '.cnbl-panel-tab[data-panel="' + key + '"]' ) ) {
			key = 'buttons';
		}
		tabs.forEach( function ( t ) {
			var on = t.getAttribute( 'data-tab' ) === key;
			t.classList.toggle( 'nav-tab-active', on );
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
		} );
		q( '.cnbl-panel-tab' ).forEach( function ( p ) {
			p.hidden = p.getAttribute( 'data-panel' ) !== key;
		} );
		document.querySelector( '.cnbl-admin' ).setAttribute( 'data-tab', key );
		var ref = form.querySelector( 'input[name="_wp_http_referer"]' );
		if ( ref ) {
			ref.value = ref.value.split( '#' )[ 0 ] + '#' + key;
		}
	}
	tabs.forEach( function ( t ) {
		t.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			history.replaceState( null, '', '#' + t.getAttribute( 'data-tab' ) );
			showTab( t.getAttribute( 'data-tab' ) );
		} );
	} );
	showTab( ( location.hash || '#buttons' ).slice( 1 ) );
	window.addEventListener( 'hashchange', function () {
		showTab( ( location.hash || '#buttons' ).slice( 1 ) );
	} );

	/* ---------- Show and hide dependent options ---------- */
	function toggles() {
		var team = $( 'cnbl-team-on' );
		q( '.cnbl-members, .cnbl-add', form ).forEach( function ( el ) {
			el.closest( 'p' ) ? ( el.closest( 'p' ).hidden = ! team.checked ) : ( el.hidden = ! team.checked );
		} );
		var layout = val( 'look.layout' );
		q( '.cnbl-launcher-opts' ).forEach( function ( el ) {
			el.hidden = 'stack' === layout;
		} );
		q( '.cnbl-dir-opts' ).forEach( function ( el ) {
			el.hidden = 'launcher' === layout;
		} );
		q( '.cnbl-row-note' ).forEach( function ( el ) {
			el.hidden = 'row' !== val( 'look.dir' );
		} );
		// A live chat button: the selector box is for a chat the plugin does not know.
		q( '.cnbl-channel[data-type="livechat"]' ).forEach( function ( card ) {
			var own = 'custom' === card.querySelector( '.cnbl-service' ).value;
			q( '.cnbl-chat-own', card ).forEach( function ( el ) {
				el.hidden = ! own;
			} );
			q( '.cnbl-chat-known', card ).forEach( function ( el ) {
				el.hidden = own;
			} );
			var note = ( cfg.notes || {} )[ card.querySelector( '.cnbl-service' ).value ] || '';
			q( '.cnbl-chat-note', card ).forEach( function ( el ) {
				el.textContent = note;
				el.hidden = ! note;
			} );
		} );
		q( '.cnbl-greet-opts' ).forEach( function ( el ) {
			el.hidden = ! $( 'cnbl-greet' ).checked;
		} );
		q( '.cnbl-roles' ).forEach( function ( el ) {
			el.hidden = 'members' !== val( 'rules.users' );
		} );
		q( '.cnbl-member' ).forEach( function ( m ) {
			var s = m.querySelector( 'select[name$="[hours]"]' );
			m.querySelector( '.cnbl-own-hours' ).hidden = ! s || 'custom' !== s.value;
		} );
		var out = $( 'cnbl-size-out' );
		if ( out ) {
			out.textContent = $( 'cnbl-size' ).value;
		}
	}

	/* ---------- Repeaters ---------- */
	var channels = form.querySelector( '.cnbl-channels' );
	var members = form.querySelector( '.cnbl-members' );
	var next = 1000;

	function fromTemplate( tpl ) {
		var wrap = document.createElement( 'div' );
		wrap.innerHTML = tpl.innerHTML.replace( /__i__/g, String( next++ ) );
		return wrap.firstElementChild;
	}

	form.addEventListener( 'click', function ( e ) {
		var t = e.target;
		var card = t.closest( '.cnbl-channel' );
		if ( t.closest( '.cnbl-add-channel' ) ) {
			e.preventDefault();
			if ( channels.children.length >= parseInt( channels.getAttribute( 'data-max' ), 10 ) ) {
				return;
			}
			var pick = $( 'cnbl-new-type' ).value.split( ':' );
			var tpl = form.querySelector( '.cnbl-channel-template[data-type="' + pick[ 0 ] + '"]' );
			var el = fromTemplate( tpl );
			if ( pick[ 1 ] ) {
				el.querySelector( '.cnbl-service' ).value = pick[ 1 ];
			}
			channels.appendChild( el );
			var first = el.querySelector( pick[ 1 ] ? '.cnbl-sel' : 'input[type=text], select.cnbl-service' );
			if ( first ) {
				first.focus();
			}
		} else if ( card && t.closest( '.cnbl-del' ) ) {
			e.preventDefault();
			card.remove();
		} else if ( card && t.closest( '.cnbl-up' ) && card.previousElementSibling ) {
			e.preventDefault();
			card.parentNode.insertBefore( card, card.previousElementSibling );
		} else if ( card && t.closest( '.cnbl-down' ) && card.nextElementSibling ) {
			e.preventDefault();
			card.parentNode.insertBefore( card.nextElementSibling, card );
		} else if ( t.closest( '.cnbl-add' ) ) {
			e.preventDefault();
			if ( members.children.length >= parseInt( members.getAttribute( 'data-max' ), 10 ) ) {
				return;
			}
			var row = fromTemplate( $( 'cnbl-member-template' ) );
			members.appendChild( row );
			row.querySelector( 'input[type=text]' ).focus();
		} else if ( t.closest( '.cnbl-remove' ) ) {
			e.preventDefault();
			t.closest( '.cnbl-member' ).remove();
		} else if ( t.closest( '.cnbl-photo-pick' ) ) {
			e.preventDefault();
			pickPhoto( t.closest( '.cnbl-member' ) );
		} else if ( t.closest( '.cnbl-photo-clear' ) ) {
			e.preventDefault();
			var m = t.closest( '.cnbl-member' );
			m.querySelector( '.cnbl-photo-id' ).value = '0';
			m.querySelector( '.cnbl-photo-img' ).innerHTML = '';
		} else if ( t.closest( '.cnbl-untag' ) ) {
			e.preventDefault();
			var picker = t.closest( '.cnbl-picker' );
			t.closest( '.cnbl-tag' ).remove();
			syncIds( picker );
		} else {
			return;
		}
		update();
	} );

	document.addEventListener( 'click', function ( e ) {
		var c = e.target.closest && e.target.closest( '[data-confirm]' );
		if ( c && ! window.confirm( c.getAttribute( 'data-confirm' ) ) ) {
			e.preventDefault();
		}
	} );

	// Field names follow the order on screen when saving.
	form.addEventListener( 'submit', function () {
		q( '.cnbl-channel', channels ).forEach( function ( card, i ) {
			q( '[name]', card ).forEach( function ( el ) {
				el.name = el.name.replace( /\[channels\]\[[^\]]+\]/, '[channels][' + i + ']' );
			} );
		} );
		q( '.cnbl-member', members ).forEach( function ( row, i ) {
			q( '[name]', row ).forEach( function ( el ) {
				el.name = el.name.replace( /\[members\]\[[^\]]+\]/, '[members][' + i + ']' );
			} );
		} );
	} );

	/* ---------- Photo picker ---------- */
	function pickPhoto( row ) {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		var frame = window.wp.media( { title: __( 'Choose a photo', 'cornerbell' ), multiple: false, library: { type: 'image' } } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			row.querySelector( '.cnbl-photo-id' ).value = a.id;
			var src = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
			var img = document.createElement( 'img' );
			img.src = src;
			img.alt = '';
			var box = row.querySelector( '.cnbl-photo-img' );
			box.innerHTML = '';
			box.appendChild( img );
			update();
		} );
		frame.open();
	}

	/* ---------- Page, post and product search ---------- */
	function syncIds( picker ) {
		picker.querySelector( '.cnbl-ids' ).value = q( '.cnbl-tag', picker )
			.map( function ( t ) {
				return t.getAttribute( 'data-id' );
			} )
			.join( ',' );
	}
	function addTag( picker, id, title ) {
		if ( picker.querySelector( '.cnbl-tag[data-id="' + id + '"]' ) ) {
			return;
		}
		var tag = document.createElement( 'span' );
		tag.className = 'cnbl-tag';
		tag.setAttribute( 'data-id', id );
		tag.appendChild( document.createTextNode( title + ' ' ) );
		var x = document.createElement( 'button' );
		x.type = 'button';
		x.className = 'cnbl-untag';
		x.setAttribute( 'aria-label', __( 'Remove', 'cornerbell' ) );
		x.textContent = '×';
		tag.appendChild( x );
		picker.querySelector( '.cnbl-picked' ).appendChild( tag );
		syncIds( picker );
	}
	q( '.cnbl-picker' ).forEach( function ( picker ) {
		var input = picker.querySelector( '.cnbl-search' );
		var list = picker.querySelector( '.cnbl-results' );
		var timer = 0;
		input.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
				var first = list.querySelector( 'button' );
				if ( first ) {
					first.click();
				}
			}
		} );
		input.addEventListener( 'input', function () {
			clearTimeout( timer );
			var term = input.value.trim();
			if ( term.length < 2 ) {
				list.hidden = true;
				return;
			}
			timer = setTimeout( function () {
				fetch( cfg.rest + '?per_page=10&type=post&subtype=any&search=' + encodeURIComponent( term ), { headers: { 'X-WP-Nonce': cfg.nonce }, credentials: 'same-origin' } )
					.then( function ( r ) {
						return r.json();
					} )
					.then( function ( rows ) {
						list.innerHTML = '';
						( Array.isArray( rows ) ? rows : [] ).forEach( function ( row ) {
							var li = document.createElement( 'li' );
							var b = document.createElement( 'button' );
							b.type = 'button';
							var tmp = document.createElement( 'div' );
							tmp.innerHTML = row.title;
							var title = tmp.textContent || '#' + row.id;
							b.textContent = title + ' (' + row.subtype + ')';
							b.addEventListener( 'click', function () {
								addTag( picker, row.id, title );
								list.hidden = true;
								input.value = '';
							} );
							li.appendChild( b );
							list.appendChild( li );
						} );
						list.hidden = ! list.children.length;
					} )
					.catch( function () {
						list.hidden = true;
					} );
			}, 250 );
		} );
	} );

	/* ---------- Live preview ---------- */
	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( undefined !== text ) {
			n.textContent = text;
		}
		return n;
	}
	function icon( name, cls ) {
		var s = el( 'span', cls || 'cnbl-icon' );
		s.innerHTML = cfg.icons[ name ] || cfg.icons.chat;
		return s;
	}
	function colorVars( node, c ) {
		node.style.setProperty( '--cnbl-c', c.bg );
		node.style.setProperty( '--cnbl-f', c.fg );
	}
	function readChannels() {
		return q( '.cnbl-channel', channels ).map( function ( card ) {
			var type = card.querySelector( '.cnbl-type' ).value;
			var num = card.querySelector( '.cnbl-number' );
			var target = card.querySelector( '.cnbl-target' );
			var label = card.querySelector( '.cnbl-label-in' ).value.trim();
			var chip = card.querySelector( '.cnbl-chip-icon' );
			var service = card.querySelector( '.cnbl-service' );
			var contact = ( num || target || { value: '' } ).value.trim();
			var filled = '' !== contact;
			if ( service ) {
				// A chat the plugin knows needs nothing more; another chat needs its own button.
				var own = 'custom' === service.value;
				filled = ! own || '' !== card.querySelector( '.cnbl-sel' ).value.trim();
				contact = own ? '' : ( cfg.services || {} )[ service.value ] || '';
			}
			var c = {
				type: type,
				on: card.querySelector( 'input[name$="[on]"]' ).checked,
				filled: filled,
				sub: contact,
				label: label || cfg.fallback[ type ],
				bg: card.querySelector( '.cnbl-bg' ).value,
				fg: card.querySelector( '.cnbl-fg' ).value,
			};
			colorVars( chip, c );
			return c;
		} );
	}
	function button( c, short ) {
		var a = el( 'a', 'cnbl-btn cnbl-' + short );
		a.href = '#';
		colorVars( a, c );
		a.appendChild( el( 'span', 'cnbl-label', c.label ) );
		a.appendChild( icon( c.type ) );
		return a;
	}
	function row( c, name, sub, initial, photo ) {
		var li = el( 'li', 'cnbl-li' );
		var a = el( 'a', 'cnbl-row' );
		a.href = '#';
		colorVars( a, c );
		var av = el( 'span', 'cnbl-av' );
		if ( photo ) {
			var img = el( 'img' );
			img.src = photo;
			img.alt = '';
			av.appendChild( img );
		} else if ( initial ) {
			av.textContent = initial;
		} else {
			av.innerHTML = cfg.icons[ c.type ] || '';
		}
		var who = el( 'span', 'cnbl-who' );
		who.appendChild( el( 'span', 'cnbl-name', name ) );
		who.appendChild( el( 'span', 'cnbl-sub', sub ) );
		a.appendChild( av );
		a.appendChild( who );
		li.appendChild( a );
		return li;
	}
	// The icon of the one button, with the close mark it shows while open.
	function mainIcon( name ) {
		var s = icon( name );
		var tmp = el( 'span' );
		tmp.innerHTML = cfg.icons.close;
		tmp.firstElementChild.classList.add( 'cnbl-x' );
		s.appendChild( tmp.firstElementChild );
		return s;
	}
	function pop( cls, iconName, label, title, sub, rows, c ) {
		var d = el( 'details', 'cnbl-pop' );
		d.open = true;
		var s = el( 'summary', 'cnbl-btn ' + cls );
		if ( c ) {
			colorVars( s, c );
		}
		s.appendChild( el( 'span', 'cnbl-label', label ) );
		s.appendChild( 'cnbl-main' === cls ? mainIcon( iconName ) : icon( iconName ) );
		d.appendChild( s );
		var panel = el( 'div', 'cnbl-panel' );
		if ( c ) {
			colorVars( panel, c );
		}
		if ( title ) {
			var head = el( 'div', 'cnbl-head' );
			head.appendChild( el( 'strong', '', title ) );
			if ( sub ) {
				head.appendChild( el( 'span', '', sub ) );
			}
			panel.appendChild( head );
		}
		var ul = el( 'ul', 'cnbl-list' );
		rows.forEach( function ( r ) {
			ul.appendChild( r );
		} );
		panel.appendChild( ul );
		d.appendChild( panel );
		return d;
	}
	var SHORT = { whatsapp: 'wa', call: 'call', sms: 'sms', email: 'email', telegram: 'tg', messenger: 'ms', link: 'link', livechat: 'lc' };

	function update() {
		toggles();
		var stage = $( 'cnbl-stage' );
		var out = $( 'cnbl-preview' );
		if ( ! stage ) {
			return;
		}
		var mobile = 'mobile' === stage.getAttribute( 'data-view' );
		var pos = ( val( 'look.position' ) || 'bottom-end' ).split( '-' );
		stage.style.setProperty( '--cnbl-xd', Math.min( 120, parseInt( val( mobile ? 'look.xm' : 'look.x' ), 10 ) || 0 ) + 'px' );
		stage.style.setProperty( '--cnbl-yd', Math.min( 200, parseInt( val( mobile ? 'look.ym' : 'look.y' ), 10 ) || 0 ) + 'px' );
		stage.style.setProperty( '--cnbl-s', ( parseInt( val( 'look.size' ), 10 ) || 56 ) + 'px' );
		stage.style.setProperty( '--cnbl-l', val( 'look.l_bg' ) );
		// A row wraps at the edge of the preview, as it does at the edge of a screen.
		stage.style.setProperty( '--cnbl-w', stage.clientWidth + 'px' );

		var list = readChannels().filter( function ( c ) {
			return c.on;
		} );
		var teamOn = $( 'cnbl-team-on' ).checked;
		var people = [];
		if ( teamOn ) {
			q( '.cnbl-member', members ).forEach( function ( m ) {
				var n = m.querySelector( '.cnbl-m-name' ).value.trim();
				if ( n ) {
					var img = m.querySelector( '.cnbl-photo-img img' );
					people.push( { name: n, role: m.querySelector( '.cnbl-m-role' ).value.trim(), photo: img ? img.src : '' } );
				}
			} );
		}
		var shown = list.filter( function ( c ) {
			return c.filled || ( 'whatsapp' === c.type && people.length );
		} );
		var mode = mobile ? val( 'look.label_m' ) : val( 'look.label_d' );
		var layout = val( 'look.layout' );
		var inRow = 'launcher' !== layout && 'row' === val( 'look.dir' );
		if ( inRow && 'beside' === mode ) {
			// No room for text beside each icon in a row. Phones show none; computers show it on hover.
			mode = mobile ? 'icon' : 'tip';
		}
		var box = el( 'div', 'cnbl cnbl-float cnbl-pos-' + pos[ 0 ] + ' cnbl-' + pos[ 1 ] + ' cnbl-shape-' + val( 'look.shape' ) + ' cnbl-ld-' + mode + ( inRow ? ' cnbl-row' : '' ) );
		if ( val( 'look.shadow' ) ) {
			box.classList.add( 'cnbl-shadow' );
		}
		if ( ! shown.length ) {
			out.replaceChildren( el( 'p', 'cnbl-empty-note', __( 'Add a number to see your buttons here.', 'cornerbell' ) ) );
			return;
		}
		var memberRows = function ( c ) {
			return people.map( function ( p ) {
				return row( c, p.name, p.role, p.name.charAt( 0 ).toUpperCase(), p.photo );
			} );
		};
		if ( 'launcher' === layout ) {
			var rows = [];
			shown.forEach( function ( c ) {
				if ( 'whatsapp' === c.type && people.length ) {
					rows = rows.concat( memberRows( c ) );
				} else {
					rows.push( row( c, c.label, c.sub ) );
				}
			} );
			box.appendChild( pop( 'cnbl-main', val( 'look.l_icon' ), val( 'look.l_label' ) || cfg.fallback.launcher, '', '', rows, null ) );
		} else {
			// Folded behind one button (shown unfolded here), or each button on its own.
			var fold = 'expand' === layout && shown.length > 1;
			var into = box;
			if ( fold ) {
				var exp = el( 'details', 'cnbl-exp' );
				exp.open = true;
				var sum = el( 'summary', 'cnbl-btn cnbl-main' );
				sum.appendChild( el( 'span', 'cnbl-label', val( 'look.l_label' ) || cfg.fallback.launcher ) );
				sum.appendChild( mainIcon( val( 'look.l_icon' ) ) );
				exp.appendChild( sum );
				into = el( 'div', 'cnbl-set' );
				exp.appendChild( into );
				box.appendChild( exp );
			}
			shown.forEach( function ( c ) {
				if ( 'whatsapp' === c.type && people.length ) {
					var team = pop( 'cnbl-wa', 'whatsapp', c.label, val( 'team.title' ) || cfg.fallback.team_title, val( 'team.subtitle' ) || cfg.fallback.team_subtitle, memberRows( c ), c );
					// Unfolded buttons would sit under an open list.
					team.open = ! fold;
					into.appendChild( team );
				} else {
					into.appendChild( button( c, SHORT[ c.type ] ) );
				}
			} );
		}
		if ( $( 'cnbl-greet' ).checked && ! box.querySelector( 'details' ) ) {
			var g = el( 'div', 'cnbl-greet' );
			g.appendChild( el( 'span', 'cnbl-greet-t', val( 'look.greet_txt' ) || cfg.fallback.greeting ) );
			var x = el( 'button', 'cnbl-greet-x' );
			x.type = 'button';
			x.innerHTML = cfg.icons.close;
			g.appendChild( x );
			box.appendChild( g );
		}
		out.replaceChildren( box );
		wooPreview();
	}

	q( '.cnbl-preview-switch button' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			q( '.cnbl-preview-switch button' ).forEach( function ( o ) {
				o.classList.toggle( 'is-pressed', o === b );
				o.setAttribute( 'aria-pressed', o === b ? 'true' : 'false' );
			} );
			$( 'cnbl-stage' ).setAttribute( 'data-view', b.getAttribute( 'data-view' ) );
			update();
		} );
	} );
	$( 'cnbl-preview' ).addEventListener( 'click', function ( e ) {
		if ( e.target.closest( 'a' ) || e.target.closest( 'summary' ) || e.target.closest( 'button' ) ) {
			e.preventDefault();
		}
	} );

	/* ---------- Order message preview ---------- */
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
	function wooPreview() {
		var p = $( 'cnbl-preview-product' );
		if ( ! p ) {
			return;
		}
		var m = cfg.money;
		p.textContent = fill( $( 'cnbl-product-tpl' ).value || cfg.fallback.product_tpl, {
			'{item_name}': __( 'Blue Linen Sofa', 'cornerbell' ),
			'{variation}': ' (' + __( 'Grey, 3-seat', 'cornerbell' ) + ')',
			'{qty}': '2',
			'{unit_price}': m[ 0 ],
			'{line_total}': m[ 1 ],
			'{sku}': 'SOFA-GR-3',
			'{product_url}': location.origin + '/product/blue-linen-sofa/',
			'{site_name}': cfg.site,
			'{currency}': '',
		} );
		var item = $( 'cnbl-item-tpl' ).value || cfg.fallback.item_tpl;
		var items = [
			fill( item, { '{item_name}': __( 'Blue Linen Sofa', 'cornerbell' ), '{variation}': ' (' + __( 'Grey, 3-seat', 'cornerbell' ) + ')', '{qty}': '2', '{line_total}': m[ 1 ], '{sku}': 'SOFA-GR-3' } ),
			fill( item, { '{item_name}': __( 'Cushion set', 'cornerbell' ), '{variation}': '', '{qty}': '1', '{line_total}': m[ 2 ], '{sku}': '' } ),
		];
		$( 'cnbl-preview-cart' ).textContent = fill( $( 'cnbl-cart-tpl' ).value || cfg.fallback.cart_tpl, {
			'{items}': items.join( '\n' ),
			'{subtotal}': m[ 3 ],
			'{discount}': '',
			'{shipping}': m[ 4 ] + ' (' + __( 'Delivery', 'cornerbell' ) + ')',
			'{total}': m[ 5 ],
			'{currency}': '',
			'{site_name}': cfg.site,
			'{page_url}': location.origin + '/cart/',
			'{customer_name}': 'Sara Ahmed',
			'{customer_phone}': '+971 50 123 4567',
			'{customer_address}': '',
		} );
	}

	/* ---------- Order and in-page button style ---------- */
	function btnPreview() {
		var box = $( 'cnbl-btn-preview' );
		if ( ! box ) {
			return;
		}
		var preset = val( 'btn.preset' );
		var colors = val( 'btn.colors' );
		var pill = 'pill' === preset;
		var copy = 'match' === preset;
		if ( pill && 'theme' === colors ) {
			colors = 'own';
		} else if ( copy && 'theme' === colors ) {
			colors = 'custom';
		}
		q( '.cnbl-btn-custom-opts' ).forEach( function ( el ) {
			el.hidden = 'custom' !== preset && ! copy;
		} );
		q( '.cnbl-btn-match-opts, .cnbl-btn-match-note' ).forEach( function ( el ) {
			el.hidden = ! copy;
		} );
		q( '.cnbl-btn-theme-note' ).forEach( function ( el ) {
			el.hidden = copy;
		} );
		q( '.cnbl-btn-color-opts' ).forEach( function ( el ) {
			el.hidden = 'custom' !== colors;
		} );
		q( '.cnbl-btn-pill-note' ).forEach( function ( el ) {
			el.hidden = ! ( pill && 'theme' === val( 'btn.colors' ) );
		} );
		$( 'cnbl-btn-icon-at' ).closest( 'label' ).hidden = ! $( 'cnbl-btn-icon' ).checked;
		box.setAttribute( 'data-preset', preset );
		box.setAttribute( 'data-colors', colors );
		var px = function ( id, min, max, fallback ) {
			var n = parseInt( $( id ).value, 10 );
			return ( isNaN( n ) ? fallback : Math.max( min, Math.min( max, n ) ) ) + 'px';
		};
		var vars = {
			'--cnbl-bb': $( 'cnbl-btn-bg' ).value,
			'--cnbl-bf': $( 'cnbl-btn-fg' ).value,
			'--cnbl-bhb': $( 'cnbl-btn-hbg' ).value,
			'--cnbl-bhf': $( 'cnbl-btn-hfg' ).value,
			'--cnbl-bbc': $( 'cnbl-btn-bc' ).value,
			'--cnbl-br': px( 'cnbl-btn-radius', 0, 60, 4 ),
			'--cnbl-bw': px( 'cnbl-btn-bw', 0, 6, 0 ),
			'--cnbl-bfs': px( 'cnbl-btn-fs', 11, 28, 16 ),
			'--cnbl-bh': px( 'cnbl-btn-h', 28, 80, 44 ),
			'--cnbl-bfw': $( 'cnbl-btn-fw' ).value,
			'--cnbl-btt': $( 'cnbl-btn-upper' ).checked ? 'uppercase' : 'none',
			'--cnbl-bff': $( 'cnbl-btn-ff' ) && safeFont( $( 'cnbl-btn-ff' ).value ) ? safeFont( $( 'cnbl-btn-ff' ).value ) : 'inherit',
			'--cnbl-bls': ( $( 'cnbl-btn-ls' ) ? parseFloat( $( 'cnbl-btn-ls' ).value ) || 0 : 0 ) + 'px',
			'--cnbl-bpx': $( 'cnbl-btn-pad' ) ? px( 'cnbl-btn-pad', 0, 60, 20 ) : '20px',
		};
		Object.keys( vars ).forEach( function ( k ) {
			box.style.setProperty( k, vars[ k ] );
		} );
		q( '.cnbl-bp-row', box ).forEach( function ( row ) {
			var ours = row.querySelector( '.cnbl-bp-ours' );
			var full = $( 'cnbl-btn-full-' + row.getAttribute( 'data-place' ) );
			ours.classList.toggle( 'cnbl-bp-theme', ! pill && ! copy );
			ours.classList.toggle( 'cnbl-bp-full', !! ( full && full.checked ) );
			ours.classList.toggle( 'cnbl-bp-ia', 'after' === val( 'btn.icon_at' ) );
			var icon = ours.querySelector( '.cnbl-svg' );
			if ( icon ) {
				icon.parentNode.removeChild( icon );
			}
			if ( $( 'cnbl-btn-icon' ).checked && cfg.icons.whatsapp ) {
				ours.insertAdjacentHTML( 'afterbegin', cfg.icons.whatsapp );
			}
		} );
	}

	// Same rule as the PHP side: names, quotes in pairs, commas, spaces and hyphens only.
	function safeFont( v ) {
		v = String( v || '' ).trim();
		if ( ! v || v.length > 200 || ! /^[A-Za-z0-9 ,'"_.-]+$/.test( v ) ) {
			return '';
		}
		return ( v.split( '"' ).length - 1 ) % 2 || ( v.split( "'" ).length - 1 ) % 2 ? '' : v;
	}

	form.addEventListener( 'input', btnPreview );
	form.addEventListener( 'change', btnPreview );
	btnPreview();

	/* ---------- Match my store: copy the shop's own Add to cart button ---------- */
	var MATCH_PICK = {
		product: [
			'form.cart .single_add_to_cart_button',
			'.single_add_to_cart_button',
			'.wp-block-add-to-cart-form button[type="submit"]',
			'.wc-block-components-product-button__button',
			'.add_to_cart_button',
			'.elementor-button',
			'.wp-block-button__link',
			'a.button',
			'button.button',
			'.button',
			'button[type="submit"]',
			'input[type="submit"]',
		],
		grid: [
			'.products .add_to_cart_button',
			'.wc-block-components-product-button__button',
			'.add_to_cart_button',
			'.products .button',
		],
	};

	// Any CSS colour a browser reports ("rgb(1, 2, 3)", "rgba(...)", "color(srgb 0.1 0.2 0.3 / 0.5)", "oklch(...)")
	// to { hex, a, rgb }. A canvas reads the forms that are not plain rgb().
	var paint = null;
	function hexOf( c ) {
		return '#' + c.map( function ( n ) {
			return ( '0' + Math.max( 0, Math.min( 255, Math.round( n ) ) ).toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}
	function rgb( v ) {
		v = String( v || '' );
		var m = v.match( /rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:\s*[,/]\s*([\d.]+%?))?/ );
		var c;
		var a = 1;
		if ( m ) {
			c = [ parseFloat( m[ 1 ] ), parseFloat( m[ 2 ] ), parseFloat( m[ 3 ] ) ];
			a = undefined === m[ 4 ] ? 1 : ( /%$/.test( m[ 4 ] ) ? parseFloat( m[ 4 ] ) / 100 : parseFloat( m[ 4 ] ) );
		} else {
			var found = v.match( /(?:color|oklch|oklab|lab|lch|hsla?|hwb)\([^()]*\)/ );
			if ( ! found ) {
				return null;
			}
			if ( ! paint ) {
				paint = document.createElement( 'canvas' ).getContext( '2d', { willReadFrequently: true } );
				paint.canvas.width = 1;
				paint.canvas.height = 1;
			}
			paint.clearRect( 0, 0, 1, 1 );
			paint.fillStyle = 'rgba(0, 0, 0, 0)';
			paint.fillStyle = found[ 0 ];
			paint.fillRect( 0, 0, 1, 1 );
			var d = paint.getImageData( 0, 0, 1, 1 ).data;
			c = [ d[ 0 ], d[ 1 ], d[ 2 ] ];
			a = d[ 3 ] / 255;
		}
		return { hex: hexOf( c ), a: a, rgb: c };
	}

	// A see-through colour as it shows over what is behind it.
	function over( c, behindHex ) {
		if ( ! c || c.a >= 0.99 ) {
			return c ? c.hex : '';
		}
		var n = parseInt( behindHex.slice( 1 ), 16 );
		var bk = [ ( n >> 16 ) & 255, ( n >> 8 ) & 255, n & 255 ];
		return hexOf( c.rgb.map( function ( x, i ) {
			return x * c.a + bk[ i ] * ( 1 - c.a );
		} ) );
	}

	function shadeHex( hex, f ) {
		var n = parseInt( hex.slice( 1 ), 16 );
		var c = [ ( n >> 16 ) & 255, ( n >> 8 ) & 255, n & 255 ].map( function ( x ) {
			return Math.round( f < 0 ? x * ( 1 + f ) : x + ( 255 - x ) * f );
		} );
		return '#' + c.map( function ( x ) {
			return ( '0' + x.toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}

	// The colour behind an element: its own background, a gradient's first colour, or the nearest one behind it.
	function backgroundOf( win, el ) {
		for ( var n = el; n && 1 === n.nodeType; n = n.parentElement ) {
			var cs = win.getComputedStyle( n );
			var c = rgb( cs.backgroundColor );
			if ( c && c.a > 0.1 ) {
				return over( c, c.a < 0.99 && n.parentElement ? backgroundOf( win, n.parentElement ) : '#ffffff' );
			}
			var g = /gradient/.test( cs.backgroundImage ) && rgb( cs.backgroundImage );
			if ( g ) {
				return g.hex;
			}
		}
		return '#ffffff';
	}

	function visible( win, el ) {
		var r = el.getBoundingClientRect();
		var cs = win.getComputedStyle( el );
		return r.width >= 30 && r.height >= 18 && 'hidden' !== cs.visibility && 'none' !== cs.display && parseFloat( cs.opacity ) > 0;
	}

	function findButton( win, doc, kind ) {
		var list = MATCH_PICK[ kind ];
		for ( var i = 0; i < list.length; i++ ) {
			var found = q( list[ i ], doc ).filter( function ( el ) {
				return ! el.closest( '.cnbl, #wpadminbar, .cnbl-float' ) && visible( win, el );
			} );
			// A greyed-out button (a variable product before a choice) only if there is no other.
			var ready = found.filter( function ( el ) {
				return ! el.classList.contains( 'disabled' ) && ! el.disabled;
			} );
			if ( ready.length || found.length ) {
				return ( ready.length ? ready : found )[ 0 ];
			}
		}
		return null;
	}

	// Splits a selector list at its top-level commas.
	function splitSelectors( sel ) {
		var out = [];
		var depth = 0;
		var start = 0;
		for ( var i = 0; i < sel.length; i++ ) {
			var ch = sel.charAt( i );
			if ( '(' === ch ) {
				depth++;
			} else if ( ')' === ch ) {
				depth--;
			} else if ( ',' === ch && 0 === depth ) {
				out.push( sel.slice( start, i ) );
				start = i + 1;
			}
		}
		out.push( sel.slice( start ) );
		return out;
	}

	// The last compound of a selector ("li:hover .button" gives ".button"), so a card's hover is not taken for the button's.
	function lastCompound( sel ) {
		var depth = 0;
		var cut = 0;
		for ( var i = 0; i < sel.length; i++ ) {
			var ch = sel.charAt( i );
			if ( '(' === ch ) {
				depth++;
			} else if ( ')' === ch ) {
				depth--;
			} else if ( 0 === depth && /[\s>+~]/.test( ch ) ) {
				cut = i + 1;
			}
		}
		return sel.slice( cut );
	}

	// How strong a selector is, as one number (ids, then classes, attributes and pseudo-classes, then elements).
	// ":where()" counts for nothing; the inside of ":is()", ":not()" and ":has()" counts as written.
	function specificity( sel ) {
		sel = sel.replace( /:where\((?:[^()]|\([^()]*\))*\)/g, '' ).replace( /::?(before|after|first-line|first-letter|placeholder|marker|selection)\b/g, ' ' );
		var ids = ( sel.match( /#[\w-]+/g ) || [] ).length;
		var cls = ( sel.match( /\.[\w-]+|\[[^\]]*\]|:(?!is\(|not\(|has\(|where\()[\w-]+/g ) || [] ).length;
		var els = ( sel.replace( /\[[^\]]*\]/g, '' ).match( /(^|[\s>+~(,])[a-zA-Z][\w-]*/g ) || [] ).length;
		return ids * 10000 + cls * 100 + els;
	}

	// Colours the shop's style sheets give the button on hover, by the cascade: !important first, then the
	// stronger selector, then the later rule.
	function hoverColors( win, doc, el ) {
		var best = { bg: null, fg: null };
		var take = function ( key, value, important, weight ) {
			if ( ! value ) {
				return;
			}
			var now = best[ key ];
			if ( ! now || ( important && ! now.important ) || ( important === now.important && weight >= now.weight ) ) {
				best[ key ] = { value: value, important: important, weight: weight };
			}
		};
		var walk = function ( rules ) {
			for ( var i = 0; i < rules.length; i++ ) {
				var r = rules[ i ];
				try {
					if ( r.cssRules && ! r.selectorText ) {
						if ( r.media && r.media.mediaText && ! win.matchMedia( r.media.mediaText ).matches ) {
							continue;
						}
						walk( r.cssRules );
						continue;
					}
					if ( ! r.selectorText || r.selectorText.indexOf( ':hover' ) < 0 ) {
						continue;
					}
					var weight = -1;
					splitSelectors( r.selectorText ).forEach( function ( part ) {
						part = part.trim();
						if ( lastCompound( part ).indexOf( ':hover' ) < 0 ) {
							return;
						}
						try {
							if ( el.matches( part.replace( /:hover/g, '' ).trim() ) ) {
								weight = Math.max( weight, specificity( part ) );
							}
						} catch ( err ) {
							// A selector this browser cannot read.
						}
					} );
					if ( weight >= 0 ) {
						take( 'bg', r.style.getPropertyValue( 'background-color' ), 'important' === r.style.getPropertyPriority( 'background-color' ), weight );
						take( 'fg', r.style.getPropertyValue( 'color' ), 'important' === r.style.getPropertyPriority( 'color' ), weight );
					}
				} catch ( err ) {
					// One odd rule must not stop the rest.
				}
			}
		};
		Array.prototype.forEach.call( doc.styleSheets, function ( sheet ) {
			try {
				walk( sheet.cssRules );
			} catch ( err ) {
				// A style sheet from another address cannot be read.
			}
		} );
		// Turn "var(...)", names and "currentColor" into a real colour, next to the button so its variables apply.
		var resolve = function ( value, prop ) {
			if ( ! value ) {
				return '';
			}
			var probe = doc.createElement( 'span' );
			probe.style.setProperty( prop, value );
			el.parentNode.insertBefore( probe, el );
			var c = rgb( win.getComputedStyle( probe ).getPropertyValue( prop ) );
			probe.parentNode.removeChild( probe );
			if ( ! c || c.a <= 0.1 ) {
				return '';
			}
			return 'color' === prop ? c.hex : over( c, backgroundOf( win, el.parentElement || el ) );
		};
		return {
			bg: best.bg ? resolve( best.bg.value, 'background-color' ) : '',
			fg: best.fg ? resolve( best.fg.value, 'color' ) : '',
		};
	}

	function clamp( n, min, max ) {
		return Math.max( min, Math.min( max, Math.round( n ) ) );
	}

	// Everything the settings can hold about one button.
	function readButton( win, doc, el ) {
		var cs = win.getComputedStyle( el );
		var r = el.getBoundingClientRect();
		var bg = backgroundOf( win, el );
		var fg = rgb( cs.color );
		if ( fg && fg.a < 0.99 ) {
			fg = { hex: over( fg, bg ), a: 1 };
		}
		var bw = 'none' === cs.borderTopStyle ? 0 : parseFloat( cs.borderTopWidth ) || 0;
		var bc = rgb( cs.borderTopColor );
		var radius = cs.borderTopLeftRadius;
		radius = /%/.test( radius ) ? parseFloat( radius ) * Math.min( r.width, r.height ) / 100 : parseFloat( radius ) || 0;
		var weight = parseInt( cs.fontWeight, 10 ) || ( 'bold' === cs.fontWeight ? 700 : 400 );
		var font = safeFont( cs.fontFamily );
		if ( font && font === safeFont( win.getComputedStyle( doc.body ).fontFamily ) ) {
			font = '';
		}
		var hover = hoverColors( win, doc, el );
		var h = clamp( r.height, 28, 80 );
		return {
			bg: bg,
			fg: fg ? fg.hex : '#ffffff',
			hbg: hover.bg || shadeHex( bg, -0.1 ),
			hfg: hover.fg || ( fg ? fg.hex : '#ffffff' ),
			bc: bw && bc && bc.a > 0.1 ? bc.hex : bg,
			bw: clamp( bw, 0, 6 ),
			radius: radius >= r.height / 2 - 1 ? 60 : clamp( radius, 0, 60 ),
			fs: clamp( parseFloat( cs.fontSize ) || 16, 11, 28 ),
			fw: String( [ 300, 400, 500, 600, 700, 800 ].reduce( function ( a, b ) {
				return Math.abs( b - weight ) < Math.abs( a - weight ) ? b : a;
			} ) ),
			upper: 'uppercase' === cs.textTransform,
			h: h,
			pad: clamp( parseFloat( cs.paddingLeft ) || 0, 0, 60 ),
			ls: 'normal' === cs.letterSpacing ? 0 : Math.round( ( parseFloat( cs.letterSpacing ) || 0 ) * 10 ) / 10,
			ff: font,
			rawH: r.height,
		};
	}

	// Opens a page of this site in a hidden frame and hands its window and document over.
	function loadPage( url, width ) {
		return new Promise( function ( resolve, reject ) {
			var frame = document.createElement( 'iframe' );
			frame.setAttribute( 'aria-hidden', 'true' );
			frame.setAttribute( 'tabindex', '-1' );
			frame.style.cssText = 'position:fixed;left:-10000px;top:0;width:' + ( width || 1280 ) + 'px;height:1000px;border:0;visibility:hidden';
			var done = false;
			var finish = function ( err ) {
				if ( done ) {
					return;
				}
				done = true;
				clearTimeout( timer );
				if ( err ) {
					frame.remove();
					reject( err );
					return;
				}
				try {
					var doc = frame.contentDocument;
					if ( ! doc || ! doc.body || 'about:blank' === String( frame.contentWindow.location ) ) {
						throw new Error( 'blocked' );
					}
					resolve( { win: frame.contentWindow, doc: doc, frame: frame } );
				} catch ( e ) {
					frame.remove();
					reject( new Error( 'blocked' ) );
				}
			};
			var timer = setTimeout( function () {
				finish( new Error( 'timeout' ) );
			}, 25000 );
			frame.addEventListener( 'load', function () {
				// Give late style sheets and scripts a moment.
				setTimeout( function () {
					finish();
				}, 800 );
			} );
			frame.src = url;
			document.body.appendChild( frame );
		} );
	}

	function setField( id, value ) {
		var n = $( id );
		if ( ! n ) {
			return;
		}
		if ( 'checkbox' === n.type ) {
			n.checked = !! value;
		} else {
			n.value = String( value );
		}
	}

	var matchBtn = $( 'cnbl-match-btn' );
	var matchStatus = $( 'cnbl-match-status' );
	function matchSay( text, kind ) {
		matchStatus.textContent = text;
		matchStatus.className = 'cnbl-match-status' + ( kind ? ' is-' + kind : '' );
	}
	if ( matchBtn ) {
		matchBtn.addEventListener( 'click', function () {
			var pages = cfg.match || {};
			var own = $( 'cnbl-match-url' ) ? $( 'cnbl-match-url' ).value.trim() : '';
			var url = own || pages.product || pages.home;
			var target;
			try {
				target = new URL( url, window.location.href );
			} catch ( e ) {
				matchSay( __( 'That address does not look right.', 'cornerbell' ), 'error' );
				return;
			}
			if ( target.origin !== window.location.origin ) {
				matchSay( __( 'The page must be on this site, at the same address as this dashboard (same http or https, same www or not).', 'cornerbell' ), 'error' );
				return;
			}
			matchBtn.disabled = true;
			matchSay( __( 'Looking at your shop…', 'cornerbell' ) );
			var main;
			var phone = null;
			var gridPhone = null;
			var title = '';
			loadPage( target.href )
				.then( function ( page ) {
					var el = findButton( page.win, page.doc, 'product' );
					title = page.doc.title;
					if ( ! el ) {
						page.frame.remove();
						throw new Error( 'none' );
					}
					main = readButton( page.win, page.doc, el );
					main.label = ( 'INPUT' === el.tagName ? el.value : el.textContent || '' ).trim().replace( /\s+/g, ' ' ).slice( 0, 40 );
					page.frame.remove();
					// On phones the same button often has a smaller text size (themes with fluid type).
					return loadPage( target.href, 390 ).then(
						function ( m ) {
							var mel = findButton( m.win, m.doc, 'product' );
							phone = mel ? readButton( m.win, m.doc, mel ) : null;
							m.frame.remove();
						},
						function () {
							phone = null;
						}
					);
				} )
				.then( function () {
					// The shop grid's buttons are often smaller: copy their size too.
					if ( own || ! pages.grid ) {
						return null;
					}
					var gridAt = function ( width ) {
						return loadPage( pages.grid, width ).then(
							function ( g ) {
								var gel = findButton( g.win, g.doc, 'grid' );
								var out = gel ? readButton( g.win, g.doc, gel ) : null;
								g.frame.remove();
								return out;
							},
							function () {
								return null;
							}
						);
					};
					return gridAt( 1280 ).then( function ( desk ) {
						if ( ! desk ) {
							return null;
						}
						return gridAt( 390 ).then( function ( ph ) {
							gridPhone = ph;
							return desk;
						} );
					} );
				} )
				.then( function ( grid ) {
					[ 'bg', 'fg', 'hbg', 'hfg', 'bc', 'radius', 'bw', 'fs', 'h', 'fw', 'upper', 'ff', 'ls', 'pad' ].forEach( function ( k ) {
						setField( 'cnbl-btn-' + k, main[ k ] );
					} );
					var differs = function ( a, b, tol ) {
						return Math.abs( a - b ) > tol;
					};
					// The grid keeps only what differs from the product page's button.
					var gk = { bg: 'bg', fg: 'fg', hbg: 'hbg', hfg: 'hfg', bc: 'bc', bw: 'bw', r: 'radius', h: 'h', fs: 'fs', fw: 'fw', pad: 'pad' };
					Object.keys( gk ).forEach( function ( k ) {
						var v = grid ? grid[ gk[ k ] ] : '';
						var keep = grid && ( 'h' === k || 'pad' === k ? differs( v, main[ gk[ k ] ], 2 ) : String( v ) !== String( main[ gk[ k ] ] ) );
						setField( 'cnbl-btn-g-' + k, keep ? v : '' );
					} );
					setField( 'cnbl-btn-g-fs-m', grid && gridPhone && differs( gridPhone.fs, grid.fs, 0 ) ? gridPhone.fs : '' );
					setField( 'cnbl-btn-g-h-m', grid && gridPhone && differs( gridPhone.h, grid.h, 2 ) ? gridPhone.h : '' );
					setField( 'cnbl-btn-fs-m', phone && differs( phone.fs, main.fs, 0 ) ? phone.fs : 0 );
					setField( 'cnbl-btn-h-m', phone && differs( phone.h, main.h, 2 ) ? phone.h : 0 );
					setField( 'cnbl-btn-preset', 'match' );
					setField( 'cnbl-btn-colors', 'custom' );
					btnPreview();
					matchSay(
						/* translators: 1: button text, such as "Add to cart", 2: page title. */
						__( 'Copied the "%1$s" button from %2$s. Check the preview, then click Save Changes.', 'cornerbell' )
							.replace( '%1$s', main.label || __( 'Add to cart', 'cornerbell' ) )
							.replace( '%2$s', title || target.href ),
						'ok'
					);
				} )
				.catch( function ( err ) {
					var msg = {
						none: __( 'No button found on that page. Open "Copy from another page" and give the address of a page that shows the button you want to copy.', 'cornerbell' ),
						timeout: __( 'The page took too long to open. Try again, or copy from another page.', 'cornerbell' ),
						blocked: __( 'The page could not be read here. A security setting may stop your pages from opening inside the dashboard.', 'cornerbell' ),
					};
					matchSay( msg[ err && err.message ] || msg.blocked, 'error' );
				} )
				.then( function () {
					matchBtn.disabled = false;
				} );
		} );
	}

	/* ---------- Shortcode builder ---------- */
	var sbCard = $( 'cnbl-sb-card' );
	// A value inside a shortcode: no quote or bracket may end it early, and a message keeps its lines as \n.
	function sbValue( v ) {
		return String( v ).replace( /\r\n|\r|\n/g, '\\n' ).replace( /\[/g, '&#91;' ).replace( /\]/g, '&#93;' ).replace( /"/g, '&quot;' );
	}
	function sbBuild( e ) {
		if ( ! sbCard ) {
			return;
		}
		if ( e && e.target && 'color' === e.target.type && sbCard.contains( e.target ) ) {
			e.target.setAttribute( 'data-touched', '1' );
		}
		var g = function ( id ) {
			var n = $( 'cnbl-sb-' + id );
			return n ? ( 'checkbox' === n.type ? n.checked : n.value.trim() ) : '';
		};
		var kind = g( 'kind' ) || 'button';
		var type = 'button' === kind ? g( 'type' ) || 'whatsapp' : 'whatsapp';
		var isButton = 'button' === kind;
		var show = {
			button: isButton,
			order: 'order' === kind,
			cart: 'cart' === kind,
			message: isButton && [ 'whatsapp', 'sms', 'email' ].indexOf( type ) > -1,
			email: isButton && 'email' === type,
			link: isButton && 'link' === type,
		};
		Object.keys( show ).forEach( function ( k ) {
			q( '.cnbl-sb-for-' + k, sbCard ).forEach( function ( n ) {
				n.hidden = ! show[ k ];
			} );
		} );
		$( 'cnbl-sb-color-opts' ).hidden = ! g( 'colors' );
		// Colours nobody picked yet follow the others: the button's own colour, and hover and border like the background.
		var follow = function ( id, value ) {
			var n = $( 'cnbl-sb-' + id );
			if ( n && ! n.hasAttribute( 'data-touched' ) ) {
				n.value = value;
			}
		};
		follow( 'color', ( cfg.colors && cfg.colors[ type ] ) || '#178041' );
		follow( 'text', '#ffffff' );
		follow( 'hover', g( 'color' ) );
		follow( 'hover-text', g( 'text' ) );
		follow( 'border-color', g( 'color' ) );
		var help = {
			whatsapp: __( 'With + and the country code, such as +971 50 123 4567. Leave empty to use your saved number.', 'cornerbell' ),
			email: __( 'An email address. Leave empty to use your saved one.', 'cornerbell' ),
			telegram: __( 'A username, without @. Leave empty to use your saved one.', 'cornerbell' ),
			link: __( 'A web address that starts with https://', 'cornerbell' ),
		};
		help.call = help.whatsapp;
		help.sms = help.whatsapp;
		help.messenger = help.telegram;
		$( 'cnbl-sb-to-help' ).textContent = help[ type ];

		// The shortcode: only what was filled in.
		var at = [];
		var add = function ( name, v ) {
			if ( '' !== v && false !== v && undefined !== v ) {
				at.push( name + '="' + sbValue( v ) + '"' );
			}
		};
		if ( isButton ) {
			add( 'type', 'whatsapp' === type ? '' : type );
			add( 'label', g( 'label' ) );
			add( 'to', g( 'to' ) );
			if ( show.message ) {
				add( 'message', g( 'message' ) );
			}
			if ( show.email ) {
				add( 'subject', g( 'subject' ) );
			}
			add( 'hours', g( 'hours' ) );
			if ( show.link ) {
				add( 'new_tab', g( 'newtab' ) );
			}
		} else {
			if ( show.cart ) {
				add( 'cart', 'yes' );
			} else {
				add( 'product', g( 'product' ) );
			}
			add( 'label', g( 'label' ) );
		}
		add( 'style', g( 'style' ) );
		var own = g( 'colors' );
		if ( own ) {
			add( 'color', g( 'color' ) );
			add( 'text_color', g( 'text' ) );
			add( 'hover_color', g( 'hover' ) === g( 'color' ) ? '' : g( 'hover' ) );
			add( 'hover_text_color', g( 'hover-text' ) === g( 'text' ) ? '' : g( 'hover-text' ) );
			add( 'border_color', g( 'border-color' ) === g( 'color' ) ? '' : g( 'border-color' ) );
		}
		[ 'border', 'radius', 'size', 'height', 'weight', 'uppercase' ].forEach( function ( k ) {
			add( k, g( k ) );
		} );
		add( 'full_width', g( 'full' ) ? 'yes' : '' );
		var ic = g( 'icon' );
		add( 'icon', 'no' === ic ? 'no' : '' );
		add( 'icon_position', 'before' === ic || 'after' === ic ? ic : '' );
		add( 'align', g( 'align' ) );
		add( 'class', g( 'class' ).replace( /[^A-Za-z0-9_\- ]/g, '' ) );
		var code = $( 'cnbl-sb-code' );
		code.value = '[' + ( isButton ? 'cornerbell_button' : 'cornerbell_order' ) + ( at.length ? ' ' + at.join( ' ' ) : '' ) + ']';
		code.style.height = 'auto';
		if ( code.scrollHeight ) {
			code.style.height = code.scrollHeight + 4 + 'px';
		}

		// The sketch: the Look tab's settings first, then this button's own.
		var box = $( 'cnbl-sb-preview' );
		var ours = box.querySelector( '.cnbl-bp-ours' );
		var preset = g( 'style' ) || val( 'btn.preset' );
		var colors = own ? 'custom' : val( 'btn.colors' );
		if ( 'pill' === preset && 'theme' === colors ) {
			colors = 'own';
		} else if ( 'match' === preset && 'theme' === colors ) {
			colors = 'custom';
		}
		box.setAttribute( 'data-preset', preset );
		box.setAttribute( 'data-colors', colors );
		var look = $( 'cnbl-btn-preview' );
		[ '--cnbl-bb', '--cnbl-bf', '--cnbl-bhb', '--cnbl-bhf', '--cnbl-bbc', '--cnbl-br', '--cnbl-bw', '--cnbl-bfs', '--cnbl-bh', '--cnbl-bfw', '--cnbl-btt', '--cnbl-bff', '--cnbl-bls', '--cnbl-bpx' ].forEach( function ( k ) {
			box.style.setProperty( k, look ? look.style.getPropertyValue( k ) : '' );
		} );
		if ( own ) {
			box.style.setProperty( '--cnbl-bb', g( 'color' ) );
			box.style.setProperty( '--cnbl-bf', g( 'text' ) );
			box.style.setProperty( '--cnbl-bhb', g( 'hover' ) );
			box.style.setProperty( '--cnbl-bhf', g( 'hover-text' ) );
			box.style.setProperty( '--cnbl-bbc', g( 'border-color' ) );
		}
		var num = function ( id, min, max ) {
			var n = parseInt( g( id ), 10 );
			return isNaN( n ) ? '' : Math.max( min, Math.min( max, n ) ) + 'px';
		};
		var st = ours.style;
		st.cssText = '';
		if ( 'own' === colors ) {
			st.background = ( cfg.colors && cfg.colors[ type ] ) || '#178041';
		}
		st.borderRadius = num( 'radius', 0, 60 );
		if ( '' !== num( 'border', 0, 6 ) ) {
			st.borderStyle = 'solid';
			st.borderWidth = num( 'border', 0, 6 );
		}
		st.fontSize = num( 'size', 11, 28 );
		st.minHeight = num( 'height', 28, 80 );
		st.fontWeight = g( 'weight' );
		st.textTransform = 'yes' === g( 'uppercase' ) ? 'uppercase' : 'no' === g( 'uppercase' ) ? 'none' : '';
		ours.classList.toggle( 'cnbl-bp-theme', 'pill' !== preset && 'match' !== preset );
		ours.classList.toggle( 'cnbl-bp-full', !! g( 'full' ) );
		var iconOn = 'no' === ic ? false : '' === ic ? $( 'cnbl-btn-icon' ).checked : true;
		var iconAt = 'before' === ic || 'after' === ic ? ic : val( 'btn.icon_at' );
		ours.classList.toggle( 'cnbl-bp-ia', 'after' === iconAt );
		box.setAttribute( 'data-align', g( 'align' ) );
		var fallback = isButton ? cfg.fallback[ type ] : ( cfg.woo || {} )[ kind ];
		ours.innerHTML = ( iconOn ? cfg.icons[ type ] || '' : '' ) + '<span class="cnbl-bp-label"></span>';
		ours.querySelector( '.cnbl-bp-label' ).textContent = g( 'label' ) || fallback || '';
	}
	if ( sbCard ) {
		sbCard.addEventListener( 'input', sbBuild );
		sbCard.addEventListener( 'change', sbBuild );
		form.addEventListener( 'change', sbBuild );
		$( 'cnbl-sb-copy' ).addEventListener( 'click', function () {
			var code = $( 'cnbl-sb-code' );
			var note = $( 'cnbl-sb-copied' );
			var say = function ( ok ) {
				note.textContent = note.getAttribute( ok ? 'data-done' : 'data-fail' );
				setTimeout( function () {
					note.textContent = '';
				}, 4000 );
			};
			var old = function () {
				code.focus();
				code.select();
				var ok = false;
				try {
					ok = document.execCommand( 'copy' );
				} catch ( e ) {}
				say( ok );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( code.value ).then( function () {
					say( true );
				}, old );
			} else {
				old();
			}
		} );
		$( 'cnbl-sb-clear' ).addEventListener( 'click', function () {
			q( 'input, select, textarea', sbCard ).forEach( function ( n ) {
				if ( 'cnbl-sb-code' === n.id ) {
					return;
				}
				n.removeAttribute( 'data-touched' );
				if ( 'checkbox' === n.type ) {
					n.checked = false;
				} else if ( 'color' === n.type ) {
					n.value = n.defaultValue;
				} else if ( 'SELECT' === n.tagName ) {
					n.selectedIndex = 0;
				} else {
					n.value = '';
				}
			} );
			sbBuild();
		} );
		$( 'cnbl-sb-code' ).addEventListener( 'focus', function () {
			this.select();
		} );
		tabs.forEach( function ( t ) {
			t.addEventListener( 'click', function () {
				setTimeout( sbBuild, 0 );
			} );
		} );
		sbBuild();
	}

	form.addEventListener( 'input', update );
	form.addEventListener( 'change', update );
	update();
} )();

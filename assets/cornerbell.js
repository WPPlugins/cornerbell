/* Cornerbell: office hours, timing, greeting, pop-up lists, click events and small layout helpers. No libraries. */
( function () {
	'use strict';
	var doc = document;
	var DAY = [ 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' ];
	var float = doc.getElementById( 'cornerbell' );

	// Day (0 = Sunday), minutes since midnight and date (YYYY-MM-DD) in the site's timezone.
	function siteNow( tz ) {
		var now = new Date();
		var pad = function ( n ) {
			return ( n < 10 ? '0' : '' ) + n;
		};
		if ( /^-?\d+$/.test( tz ) ) {
			var t = new Date( now.getTime() + parseInt( tz, 10 ) * 60000 );
			return { d: t.getUTCDay(), m: t.getUTCHours() * 60 + t.getUTCMinutes(), date: t.getUTCFullYear() + '-' + pad( t.getUTCMonth() + 1 ) + '-' + pad( t.getUTCDate() ) };
		}
		try {
			var o = {};
			new Intl.DateTimeFormat( 'en-US', { timeZone: tz || 'UTC', weekday: 'short', year: 'numeric', month: '2-digit', day: '2-digit', hour: 'numeric', minute: 'numeric', hourCycle: 'h23' } ).formatToParts( now ).forEach( function ( p ) {
				o[ p.type ] = p.value;
			} );
			return { d: DAY.indexOf( o.weekday ), m: ( parseInt( o.hour, 10 ) % 24 ) * 60 + parseInt( o.minute, 10 ), date: o.year + '-' + o.month + '-' + o.day };
		} catch ( e ) {
			return { d: now.getDay(), m: now.getHours() * 60 + now.getMinutes(), date: now.getFullYear() + '-' + pad( now.getMonth() + 1 ) + '-' + pad( now.getDate() ) };
		}
	}

	// h.d: 7 entries (Sunday first), each [from, to] in minutes or 0. h.hol: closed dates.
	function isOpen( h, n ) {
		var hol = h.hol || [];
		var today = hol.indexOf( n.date ) < 0 ? h.d[ n.d ] : 0;
		var y = h.d[ ( n.d + 6 ) % 7 ];
		if ( today && today[ 0 ] === today[ 1 ] ) {
			return true;
		}
		if ( today && today[ 0 ] < today[ 1 ] && n.m >= today[ 0 ] && n.m < today[ 1 ] ) {
			return true;
		}
		if ( today && today[ 0 ] > today[ 1 ] && n.m >= today[ 0 ] ) {
			return true;
		}
		// Yesterday's hours that run past midnight, such as 20:00 to 02:00.
		return !! ( y && y[ 0 ] > y[ 1 ] && n.m < y[ 1 ] );
	}

	function fmtTime( min, lang ) {
		try {
			return new Intl.DateTimeFormat( lang, { hour: 'numeric', minute: '2-digit', timeZone: 'UTC' } ).format( new Date( Date.UTC( 2020, 0, 1, Math.floor( min / 60 ), min % 60 ) ) );
		} catch ( e ) {
			return Math.floor( min / 60 ) + ':' + ( '0' + ( min % 60 ) ).slice( -2 );
		}
	}

	function backText( h, n ) {
		var lang = doc.documentElement.lang || undefined;
		var hol = h.hol || [];
		for ( var k = 0; k < 8; k++ ) {
			var day = ( n.d + k ) % 7;
			var r = h.d[ day ];
			if ( ! r ) {
				continue;
			}
			if ( k > 0 && hol.length ) {
				var dt = new Date( Date.UTC( +n.date.slice( 0, 4 ), +n.date.slice( 5, 7 ) - 1, +n.date.slice( 8, 10 ) + k ) );
				if ( hol.indexOf( dt.toISOString().slice( 0, 10 ) ) > -1 ) {
					continue;
				}
			}
			if ( 0 === k ) {
				if ( n.m < r[ 0 ] && hol.indexOf( n.date ) < 0 ) {
					return fmtTime( r[ 0 ], lang );
				}
				continue;
			}
			var name;
			try {
				// 5 January 2020 was a Sunday.
				name = new Intl.DateTimeFormat( lang, { weekday: 'short', timeZone: 'UTC' } ).format( new Date( Date.UTC( 2020, 0, 5 + day ) ) );
			} catch ( e ) {
				name = DAY[ day ];
			}
			return name + ' ' + fmtTime( r[ 0 ], lang );
		}
		return '';
	}

	function applyHours() {
		var els = doc.querySelectorAll( '[data-cnbl-h]' );
		for ( var i = 0; i < els.length; i++ ) {
			var el = els[ i ];
			var box = el.closest( '[data-cnbl-tz]' );
			if ( ! box ) {
				continue;
			}
			var h;
			try {
				var raw = el.getAttribute( 'data-cnbl-h' );
				h = JSON.parse( 'bh' === raw ? box.getAttribute( 'data-cnbl-bh' ) : raw );
				if ( 'bh' !== raw ) {
					h.hol = JSON.parse( box.getAttribute( 'data-cnbl-bh' ) ).hol;
				}
			} catch ( e ) {
				continue;
			}
			var mode = box.getAttribute( 'data-cnbl-o' ) || 'hide';
			var n = siteNow( box.getAttribute( 'data-cnbl-tz' ) );
			var open = isOpen( h, n );
			var btn = el.classList.contains( 'cnbl-btn' ) || el.classList.contains( 'cnbl-chip' ) ? el : el.querySelector( ':scope > .cnbl-btn' );
			var label = btn ? btn.querySelector( '.cnbl-label' ) : el.querySelector( '.cnbl-state' );
			el.classList.toggle( 'cnbl-off', ! open && 'hide' === mode );
			el.classList.toggle( 'cnbl-away', ! open && 'hide' !== mode );
			if ( btn ) {
				btn.classList.toggle( 'cnbl-away', ! open && 'hide' !== mode );
			}
			if ( label ) {
				if ( undefined === label.cnblText ) {
					label.cnblText = label.textContent;
				}
				var text = label.cnblText;
				if ( ! open && 'away' === mode ) {
					text = ( box.getAttribute( 'data-cnbl-away' ) || '%s' ).replace( '%s', backText( h, n ) );
				} else if ( ! open && 'message' === mode ) {
					text = box.getAttribute( 'data-cnbl-off' ) || '';
				}
				label.textContent = text;
			}
		}
		// A list with nobody left in it disappears too.
		var pops = doc.querySelectorAll( '.cnbl-pop' );
		for ( var j = 0; j < pops.length; j++ ) {
			var rows = pops[ j ].querySelectorAll( '.cnbl-li' );
			var shown = 0;
			for ( var r = 0; r < rows.length; r++ ) {
				if ( ! rows[ r ].classList.contains( 'cnbl-off' ) ) {
					shown++;
				}
			}
			pops[ j ].classList.toggle( 'cnbl-empty', rows.length > 0 && 0 === shown );
		}
		// The one button that unfolds the others goes when none of them is left.
		var exps = doc.querySelectorAll( '.cnbl-exp' );
		for ( var x = 0; x < exps.length; x++ ) {
			var kids = exps[ x ].querySelector( '.cnbl-set' ).children;
			var left = 0;
			for ( var k = 0; k < kids.length; k++ ) {
				if ( ! kids[ k ].classList.contains( 'cnbl-off' ) && ! kids[ k ].classList.contains( 'cnbl-empty' ) ) {
					left++;
				}
			}
			exps[ x ].classList.toggle( 'cnbl-empty', 0 === left );
		}
	}

	function place( link ) {
		if ( link.hasAttribute( 'data-cnbl-order' ) ) {
			return link.closest( '.cnbl-cart-wrap' ) ? 'cart' : 'order';
		}
		return link.closest( '.cnbl-float' ) ? 'float' : 'inline';
	}

	function track( link ) {
		var box = link.closest( '[data-cnbl-tz]' );
		if ( ! box ) {
			return;
		}
		var ch = link.getAttribute( 'data-cnbl-ch' );
		var where = place( link );
		if ( '1' === box.getAttribute( 'data-cnbl-ev' ) ) {
			var data = {
				cornerbell_channel: ch,
				cornerbell_contact: link.getAttribute( 'data-cnbl-contact' ) || '',
				cornerbell_place: where,
			};
			// One event only: gtag already feeds the dataLayer when both are present.
			if ( 'function' === typeof window.gtag ) {
				window.gtag( 'event', 'cornerbell_click', data );
			} else if ( window.dataLayer && 'function' === typeof window.dataLayer.push ) {
				data.event = 'cornerbell_click';
				window.dataLayer.push( data );
			}
		}
		var url = box.getAttribute( 'data-cnbl-ct' );
		if ( url ) {
			var type = 'order' === where || 'cart' === where ? where : ch;
			url += ( url.indexOf( '?' ) > -1 ? '&' : '?' ) + 'ch=' + encodeURIComponent( type );
			try {
				if ( ! navigator.sendBeacon || ! navigator.sendBeacon( url ) ) {
					fetch( url, { method: 'POST', keepalive: true, credentials: 'omit' } );
				}
			} catch ( e ) {}
		}
	}

	function closePops( except ) {
		var open = doc.querySelectorAll( '.cnbl-pop[open]' );
		for ( var i = 0; i < open.length; i++ ) {
			if ( open[ i ] !== except ) {
				open[ i ].removeAttribute( 'open' );
			}
		}
	}

	doc.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( ! t.closest ) {
			return;
		}
		var link = t.closest( 'a[data-cnbl-ch]' );
		if ( link && ! link.classList.contains( 'cnbl-disabled' ) ) {
			track( link );
		}
		closePops( t.closest( '.cnbl-pop' ) );
	} );

	doc.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		var pop = doc.querySelector( '.cnbl-pop[open]' ) || doc.querySelector( '.cnbl-exp[open]' );
		if ( pop ) {
			pop.removeAttribute( 'open' );
			var s = pop.querySelector( 'summary' );
			if ( s ) {
				s.focus();
			}
		}
	} );

	// Lift the buttons above things pinned to the bottom of the screen that they would cover:
	// Google's reCAPTCHA badge, the Storefront theme's phone toolbar (account, search, cart) and the floating
	// language switchers of TranslatePress, GTranslate and Weglot.
	var pinned = [
		[ '.grecaptcha-badge', 12 ],
		[ '.storefront-handheld-footer-bar', 0 ],
		[ '.trp-floating-switcher', 12 ],
		[ '.gt_float_switcher', 12 ],
		[ '.weglot-container.wg-default', 12 ],
	];
	function lift() {
		if ( ! float || ! float.classList.contains( 'cnbl-pos-bottom' ) ) {
			return;
		}
		var by = 0;
		var f = float.getBoundingClientRect();
		pinned.forEach( function ( pair ) {
			var el = doc.querySelector( pair[ 0 ] );
			if ( ! el || ! el.offsetWidth ) {
				return;
			}
			var b = el.getBoundingClientRect();
			// Only when it sits in the bottom half of the screen, in the buttons' column.
			if ( 'hidden' !== window.getComputedStyle( el ).visibility && b.top > window.innerHeight / 2 && b.right > f.left && b.left < f.right ) {
				by = Math.max( by, Math.round( b.height + pair[ 1 ] ) );
			}
		} );
		float.style.setProperty( '--cnbl-lift', by + 'px' );
	}

	// The one button: open when the pointer is over it, or open at first until the visitor closes it.
	function oneButton() {
		var d = float && float.querySelector( 'details[data-cnbl-open]' );
		if ( ! d ) {
			return;
		}
		if ( 'hover' === d.getAttribute( 'data-cnbl-open' ) ) {
			if ( ! window.matchMedia || ! window.matchMedia( '(hover: hover)' ).matches ) {
				return;
			}
			var timer;
			float.addEventListener( 'mouseenter', function () {
				clearTimeout( timer );
				d.open = true;
			} );
			float.addEventListener( 'mouseleave', function () {
				timer = setTimeout( function () {
					d.open = false;
				}, 400 );
			} );
			// A mouse click on the button must not close what the pointer has just opened (the keyboard still toggles).
			d.querySelector( 'summary' ).addEventListener( 'click', function ( e ) {
				if ( e.detail && d.open ) {
					e.preventDefault();
				}
			} );
			return;
		}
		var key = 'cnbl_closed';
		try {
			if ( window.sessionStorage.getItem( key ) ) {
				return;
			}
		} catch ( e ) {}
		d.open = true;
		d.addEventListener( 'toggle', function () {
			if ( ! d.open ) {
				try {
					window.sessionStorage.setItem( key, '1' );
				} catch ( e ) {}
			}
		} );
	}

	// Greeting bubble.
	function greet() {
		var g = float && float.querySelector( '.cnbl-greet' );
		if ( ! g ) {
			return;
		}
		var key = 'cnbl_greet_closed';
		var once = '1' === g.getAttribute( 'data-cnbl-one' );
		try {
			if ( once && window.sessionStorage.getItem( key ) ) {
				return;
			}
		} catch ( e ) {}
		g.querySelector( '.cnbl-greet-x' ).addEventListener( 'click', function () {
			g.hidden = true;
			try {
				if ( once ) {
					window.sessionStorage.setItem( key, '1' );
				}
			} catch ( e ) {}
		} );
		setTimeout( function () {
			if ( ! float.classList.contains( 'cnbl-wait' ) ) {
				g.hidden = false;
			} else {
				g.cnblLater = true;
			}
		}, 1000 * ( parseInt( g.getAttribute( 'data-cnbl-sec' ), 10 ) || 0 ) );
	}

	// Show after a delay or a scroll depth.
	function reveal() {
		if ( ! float || ! float.classList.contains( 'cnbl-wait' ) ) {
			return;
		}
		var delay = parseInt( float.getAttribute( 'data-cnbl-delay' ), 10 ) || 0;
		var depth = parseInt( float.getAttribute( 'data-cnbl-scroll' ), 10 ) || 0;
		var timeOk = 0 === delay;
		var scrollOk = 0 === depth;
		var show = function () {
			if ( timeOk && scrollOk && float.classList.contains( 'cnbl-wait' ) ) {
				float.classList.remove( 'cnbl-wait' );
				window.removeEventListener( 'scroll', onScroll );
				lift();
				var g = float.querySelector( '.cnbl-greet' );
				if ( g && g.cnblLater ) {
					g.hidden = false;
				}
			}
		};
		var onScroll = function () {
			var max = doc.documentElement.scrollHeight - window.innerHeight;
			if ( max <= 0 || ( window.scrollY / max ) * 100 >= depth ) {
				scrollOk = true;
				show();
			}
		};
		if ( delay ) {
			setTimeout( function () {
				timeOk = true;
				show();
			}, delay * 1000 );
		}
		if ( depth ) {
			window.addEventListener( 'scroll', onScroll, { passive: true } );
			onScroll();
		}
	}

	// On phones, step aside while the keyboard is open.
	if ( float && window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches ) {
		var typing = function ( el ) {
			return el && el.matches && el.matches( 'input:not([type=checkbox]):not([type=radio]):not([type=button]):not([type=submit]),textarea,select,[contenteditable="true"]' );
		};
		doc.addEventListener( 'focusin', function ( e ) {
			if ( typing( e.target ) && ! float.contains( e.target ) ) {
				float.classList.add( 'cnbl-kb' );
			}
		} );
		doc.addEventListener( 'focusout', function () {
			float.classList.remove( 'cnbl-kb' );
		} );
	}

	applyHours();
	setInterval( applyHours, 60000 );
	if ( float ) {
		reveal();
		oneButton();
		greet();
		lift();
		window.addEventListener( 'load', function () {
			setTimeout( lift, 1500 );
			setTimeout( lift, 5000 );
		} );
		// A theme's phone toolbar comes and goes with the width of the window.
		window.addEventListener( 'resize', lift );
	}
} )();

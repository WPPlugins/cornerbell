/* Cornerbell: buttons that open a live chat that is already on the page. Loaded only where such a button shows. No libraries. */
( function () {
	'use strict';
	var W = window;
	var D = document;

	function is( v ) {
		return 'function' === typeof v;
	}
	// Run our callback before a callback the site may have set itself.
	function chain( obj, name, cb ) {
		var prev = obj[ name ];
		obj[ name ] = function () {
			cb();
			return is( prev ) ? prev.apply( this, arguments ) : undefined;
		};
	}
	// Zendesk has two widgets with the same commands under two names.
	function zendesk( name ) {
		return {
			w: 1,
			r: function () {
				return is( W.zE );
			},
			o: function () {
				W.zE( name, 'show' );
				W.zE( name, 'open' );
			},
			h: function () {
				W.zE( name, 'hide' );
			},
			s: function () {
				W.zE( name, 'show' );
			},
			c: function ( cb ) {
				W.zE( name + ':on', 'close', cb );
			},
		};
	}
	var hubspotGone = false;

	/*
	 * One entry per chat service, using the commands each service documents for its own widget:
	 * r: its commands can be used now.  o: open the chat.  h: hide its own bubble.  s: show its bubble again.
	 * w: hiding takes the whole chat away, not only the bubble, so opening brings it back first.
	 * c: call back when the visitor closes the chat (to hide it again).  l: call back when the chat has loaded.
	 */
	var S = {
		tawk: {
			w: 1,
			r: function () {
				return !! W.Tawk_API && is( W.Tawk_API.maximize );
			},
			o: function () {
				W.Tawk_API.showWidget();
				W.Tawk_API.maximize();
			},
			h: function () {
				W.Tawk_API.hideWidget();
			},
			s: function () {
				W.Tawk_API.showWidget();
			},
			c: function ( cb ) {
				chain( W.Tawk_API, 'onChatMinimized', cb );
			},
			l: function ( cb ) {
				W.Tawk_API = W.Tawk_API || {};
				chain( W.Tawk_API, 'onLoad', cb );
			},
		},
		crisp: {
			w: 1,
			r: function () {
				return !! W.$crisp && is( W.$crisp.push );
			},
			o: function () {
				W.$crisp.push( [ 'do', 'chat:show' ] );
				W.$crisp.push( [ 'do', 'chat:open' ] );
			},
			h: function () {
				W.$crisp.push( [ 'do', 'chat:hide' ] );
			},
			s: function () {
				W.$crisp.push( [ 'do', 'chat:show' ] );
			},
			c: function ( cb ) {
				W.$crisp.push( [ 'on', 'chat:closed', cb ] );
			},
		},
		tidio: {
			w: 1,
			r: function () {
				return !! W.tidioChatApi && is( W.tidioChatApi.open );
			},
			o: function () {
				W.tidioChatApi.show();
				W.tidioChatApi.open();
			},
			h: function () {
				W.tidioChatApi.hide();
			},
			s: function () {
				W.tidioChatApi.show();
			},
			c: function ( cb ) {
				W.tidioChatApi.on( 'close', cb );
			},
			l: function ( cb ) {
				D.addEventListener( 'tidioChat-ready', cb );
			},
		},
		livechat: {
			w: 1,
			r: function () {
				return !! W.LiveChatWidget && is( W.LiveChatWidget.call );
			},
			o: function () {
				W.LiveChatWidget.call( 'maximize' );
			},
			h: function () {
				W.LiveChatWidget.call( 'hide' );
			},
			s: function () {
				W.LiveChatWidget.call( 'minimize' );
			},
			c: function ( cb ) {
				W.LiveChatWidget.on( 'visibility_changed', function ( data ) {
					if ( data && 'minimized' === data.visibility ) {
						cb();
					}
				} );
			},
		},
		zendesk: zendesk( 'messenger' ),
		zendeskc: zendesk( 'webWidget' ),
		intercom: {
			r: function () {
				return is( W.Intercom );
			},
			o: function () {
				W.Intercom( 'show' );
			},
			h: function () {
				W.Intercom( 'update', { hide_default_launcher: true } );
			},
			s: function () {
				W.Intercom( 'update', { hide_default_launcher: false } );
			},
		},
		hubspot: {
			// HubSpot has no command for the bubble alone: its widget is removed, and loaded again (open) on a click.
			w: 1,
			r: function () {
				return !! W.HubSpotConversations && !! W.HubSpotConversations.widget;
			},
			o: function () {
				if ( hubspotGone ) {
					hubspotGone = false;
					W.HubSpotConversations.widget.load( { widgetOpen: true } );
				} else {
					W.HubSpotConversations.widget.open();
				}
			},
			h: function () {
				hubspotGone = true;
				W.HubSpotConversations.widget.remove();
			},
			s: function () {
				if ( hubspotGone ) {
					hubspotGone = false;
					W.HubSpotConversations.widget.load();
				}
			},
			c: function ( cb ) {
				W.HubSpotConversations.on( 'widgetClosed', cb );
			},
		},
		brevo: {
			// No "closed" message from this chat: once a visitor has opened it, its bubble stays until the next page.
			w: 1,
			r: function () {
				return is( W.BrevoConversations );
			},
			o: function () {
				W.BrevoConversations( 'show' );
				W.BrevoConversations( 'openChat', true );
			},
			h: function () {
				W.BrevoConversations( 'hide' );
			},
			s: function () {
				W.BrevoConversations( 'show' );
			},
		},
		jivo: {
			// No command to hide its bubble.
			r: function () {
				return !! W.jivo_api && is( W.jivo_api.open );
			},
			o: function () {
				W.jivo_api.open();
			},
		},
		smartsupp: {
			w: 1,
			r: function () {
				return is( W.smartsupp );
			},
			o: function () {
				W.smartsupp( 'chat:show' );
				W.smartsupp( 'chat:open' );
			},
			h: function () {
				W.smartsupp( 'chat:hide' );
			},
			s: function () {
				W.smartsupp( 'chat:show' );
			},
			c: function ( cb ) {
				W.smartsupp( 'on', 'messenger_close', cb );
			},
		},
		chatwoot: {
			r: function () {
				return !! W.$chatwoot && is( W.$chatwoot.toggle );
			},
			o: function () {
				W.$chatwoot.toggle( 'open' );
			},
			h: function () {
				W.$chatwoot.toggleBubbleVisibility( 'hide' );
			},
			s: function () {
				W.$chatwoot.toggleBubbleVisibility( 'show' );
			},
			l: function ( cb ) {
				W.addEventListener( 'chatwoot:ready', cb );
			},
		},
		freshchat: {
			w: 1,
			r: function () {
				return !! W.fcWidget && is( W.fcWidget.open );
			},
			o: function () {
				W.fcWidget.show();
				W.fcWidget.open();
			},
			h: function () {
				W.fcWidget.hide();
			},
			s: function () {
				W.fcWidget.show();
			},
			c: function ( cb ) {
				W.fcWidget.on( 'widget:closed', cb );
			},
		},
		zoho: {
			r: function () {
				return !! W.$zoho && !! W.$zoho.salesiq && !! W.$zoho.salesiq.floatwindow && is( W.$zoho.salesiq.floatwindow.visible );
			},
			o: function () {
				W.$zoho.salesiq.floatwindow.visible( 'show' );
			},
			h: function () {
				W.$zoho.salesiq.floatbutton.visible( 'hide' );
			},
			s: function () {
				W.$zoho.salesiq.floatbutton.visible( 'show' );
			},
		},
		olark: {
			w: 1,
			r: function () {
				return is( W.olark );
			},
			o: function () {
				W.olark( 'api.box.expand' );
			},
			h: function () {
				W.olark( 'api.box.hide' );
			},
			s: function () {
				W.olark( 'api.box.show' );
			},
			c: function ( cb ) {
				W.olark( 'api.box.onShrink', cb );
			},
		},
		chaport: {
			r: function () {
				return !! W.chaport && is( W.chaport.q );
			},
			o: function () {
				W.chaport.q( 'open' );
			},
			h: function () {
				W.chaport.q( 'hideLauncher' );
			},
			s: function () {
				W.chaport.q( 'showLauncher' );
			},
		},
		drift: {
			w: 1,
			r: function () {
				return !! W.drift && !! W.drift.api && is( W.drift.api.openChat );
			},
			o: function () {
				W.drift.api.widget.show();
				W.drift.api.openChat();
			},
			h: function () {
				W.drift.api.widget.hide();
			},
			s: function () {
				W.drift.api.widget.show();
			},
			c: function ( cb ) {
				W.drift.on( 'chatClose', cb );
			},
		},
	};

	// A chat the plugin does not know: our button presses the chat's own button, found by the owner's selector.
	function own( btn ) {
		var sel = btn.getAttribute( 'data-cnbl-sel' ) || '';
		var rule = null;
		var find = function () {
			try {
				return sel ? D.querySelector( sel ) : null;
			} catch ( e ) {
				return null;
			}
		};
		return {
			r: function () {
				return !! find();
			},
			o: function () {
				find().click();
			},
			h: function () {
				if ( ! rule ) {
					rule = D.createElement( 'style' );
					rule.textContent = sel + '{display:none!important}';
					D.head.appendChild( rule );
				}
			},
			s: function () {
				if ( rule ) {
					rule.remove();
					rule = null;
				}
			},
		};
	}

	var chats = [];
	var byKey = {};
	var btns = D.querySelectorAll( '[data-cnbl-chat]' );
	for ( var i = 0; i < btns.length; i++ ) {
		var name = btns[ i ].getAttribute( 'data-cnbl-chat' );
		var key = 'custom' === name ? name + '|' + btns[ i ].getAttribute( 'data-cnbl-sel' ) : name;
		if ( ! byKey[ key ] ) {
			var api = 'custom' === name ? own( btns[ i ] ) : S[ name ];
			if ( ! api ) {
				continue;
			}
			// a: the service. b: our buttons for it. hide: the owner wants its bubble hidden. on: we have hidden it.
			// open: the visitor opened it with our button and has not closed it. bound: close callback set.
			byKey[ key ] = { a: api, b: [], hide: false, on: false, open: false, bound: false };
			chats.push( byKey[ key ] );
		}
		byKey[ key ].b.push( btns[ i ] );
		byKey[ key ].hide = byKey[ key ].hide || btns[ i ].hasAttribute( 'data-cnbl-hide' );
		btns[ i ].cnblChat = byKey[ key ];
	}
	if ( ! chats.length ) {
		return;
	}

	function attempt( f ) {
		try {
			return f();
		} catch ( e ) {
			if ( W.console ) {
				W.console.error( 'Cornerbell:', e );
			}
		}
		return false;
	}

	// Whether one of our buttons is there for this visitor: not switched off by office hours, a device rule or a display rule.
	function showing( btn ) {
		for ( var n = btn; n && n !== D.body; n = n.parentElement ) {
			if ( 'none' === W.getComputedStyle( n ).display && ! n.classList.contains( 'cnbl-wait' ) ) {
				return false;
			}
			if ( n.classList.contains( 'cnbl' ) ) {
				break;
			}
		}
		return true;
	}

	// Hide the chat's own bubble while our button stands in for it, and give it back when our button is gone.
	// again: say it once more (a chat that was still starting up may have missed it).
	function sync( c, again ) {
		if ( ! attempt( c.a.r ) ) {
			return false;
		}
		if ( c.a.c && ! c.bound ) {
			c.bound = true;
			attempt( function () {
				c.a.c( function () {
					c.open = false;
					sync( c );
				} );
			} );
		}
		var want = c.hide && !! c.a.h && ! c.open && c.b.some( showing );
		if ( want && ( ! c.on || true === again ) ) {
			c.on = true;
			attempt( c.a.h );
		} else if ( ! want && c.on ) {
			c.on = false;
			// A chat that is open is showing already.
			if ( ! c.open ) {
				attempt( c.a.s );
			}
		}
		return true;
	}

	// Chats often load late (after the page, or after the first tap): look for a while, then now and then.
	// Once found, repeat the hiding a few times while the chat finishes starting up.
	function watch( c, n, more ) {
		if ( sync( c, true ) ) {
			more--;
		}
		if ( more > 0 && n < 400 ) {
			setTimeout( watch, n < 60 ? 500 : 3000, c, n + 1, more );
		}
	}

	function open( c, tries ) {
		if ( attempt( c.a.r ) ) {
			sync( c );
			// Where hiding takes the whole chat away, it stays in view until the visitor closes it.
			c.open = !! c.a.w;
			if ( c.open ) {
				c.on = false;
			}
			attempt( c.a.o );
		} else if ( tries > 0 ) {
			setTimeout( open, 250, c, tries - 1 );
		} else if ( W.console ) {
			W.console.warn( 'Cornerbell: the chat is not on this page, so the button could not open it.' );
		}
	}

	D.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '[data-cnbl-chat]' );
		if ( ! btn || ! btn.cnblChat ) {
			return;
		}
		e.preventDefault();
		var pop = btn.closest( '.cnbl-pop' );
		if ( pop ) {
			pop.removeAttribute( 'open' );
		}
		open( btn.cnblChat, 60 );
	} );

	// These are buttons, so the space bar presses them too.
	D.addEventListener( 'keydown', function ( e ) {
		if ( ' ' === e.key && e.target.matches && e.target.matches( 'a[data-cnbl-chat]' ) ) {
			e.preventDefault();
			e.target.click();
		}
	} );

	var timer;
	var all = function () {
		chats.forEach( function ( c ) {
			sync( c );
		} );
	};
	chats.forEach( function ( c ) {
		if ( c.a.l ) {
			attempt( function () {
				c.a.l( function () {
					sync( c, true );
				} );
			} );
		}
		watch( c, 0, 6 );
	} );
	W.addEventListener( 'resize', function () {
		clearTimeout( timer );
		timer = setTimeout( all, 300 );
	} );
	// Office hours can switch a button off or on while the page stays open.
	setInterval( all, 60000 );
} )();

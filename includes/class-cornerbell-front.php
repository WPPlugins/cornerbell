<?php
/**
 * The floating buttons on the site, and the inline buttons of the block and shortcode.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * Decides where the buttons show, prints them in the footer and loads the small CSS and JS.
 */
class Cornerbell_Front {

	/**
	 * Short class names per channel type.
	 *
	 * @var string[]
	 */
	const SHORT = array(
		'whatsapp'  => 'wa',
		'call'      => 'call',
		'sms'       => 'sms',
		'email'     => 'email',
		'telegram'  => 'tg',
		'messenger' => 'ms',
		'link'      => 'link',
		'livechat'  => 'lc',
	);

	/**
	 * Short class name of a channel type.
	 *
	 * @param string $type Channel type.
	 * @return string
	 */
	public static function short( $type ) {
		$map = self::SHORT;
		return isset( $map[ $type ] ) ? $map[ $type ] : 'link';
	}

	/**
	 * Whether the shared CSS and JS were enqueued on this page.
	 *
	 * @var bool
	 */
	private static $assets = false;

	/**
	 * What this page shows, worked out once while WordPress's main query still describes the page
	 * (some blocks in a theme's templates replace it before the footer).
	 *
	 * @var array|null
	 */
	private static $ctx = null;

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'wp', array( __CLASS__, 'context' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'render' ), 50 );
	}

	/**
	 * Work out the page context once.
	 *
	 * @return array
	 */
	public static function context() {
		if ( null === self::$ctx && ! is_admin() && did_action( 'wp' ) ) {
			self::$ctx = array(
				'show'     => self::decide(),
				'message'  => Cornerbell_Links::message(),
				'channels' => self::find_channels(),
				'team'     => self::find_team(),
			);
		}
		return is_array( self::$ctx ) ? self::$ctx : array();
	}

	/**
	 * Register the shared assets (the block, shortcode and order buttons use them too).
	 */
	public static function register_assets() {
		if ( wp_style_is( 'cornerbell', 'registered' ) ) {
			return;
		}
		// Minified copies of assets/cornerbell.css and assets/cornerbell.js (sources included), unless SCRIPT_DEBUG is on.
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		wp_register_style( 'cornerbell', CORNERBELL_URL . 'assets/cornerbell' . $min . '.css', array(), CORNERBELL_VERSION );
		wp_register_script(
			'cornerbell',
			CORNERBELL_URL . 'assets/cornerbell' . $min . '.js',
			array(),
			CORNERBELL_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		// Loaded only on pages that show a live chat button.
		wp_register_script(
			'cornerbell-chat',
			CORNERBELL_URL . 'assets/cornerbell-chat' . $min . '.js',
			array(),
			CORNERBELL_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Load the CSS and JS once, with the owner's colours and spacing.
	 */
	public static function load_assets() {
		self::register_assets();
		if ( self::$assets ) {
			return;
		}
		self::$assets = true;
		wp_enqueue_style( 'cornerbell' );
		wp_add_inline_style( 'cornerbell', self::inline_css() );
		wp_enqueue_script( 'cornerbell' );
	}

	/**
	 * The owner's colours, sizes and offsets as CSS variables.
	 *
	 * @return string
	 */
	public static function inline_css() {
		$s    = Cornerbell_Options::get();
		$look = $s['look'];
		$css  = sprintf(
			':root{--cnbl-xd:%1$dpx;--cnbl-yd:%2$dpx;--cnbl-xm:%3$dpx;--cnbl-ym:%4$dpx;--cnbl-s:%5$dpx;--cnbl-z:%6$d;--cnbl-l:%7$s}',
			absint( $look['x'] ),
			absint( $look['y'] ),
			absint( $look['xm'] ),
			absint( $look['ym'] ),
			max( 36, min( 80, absint( $look['size'] ) ) ),
			absint( $look['z'] ),
			self::hex( $look['l_bg'], '#1fa855' )
		);
		$b    = $s['btn'];
		$css .= sprintf(
			'.cnbl-inline{--cnbl-bb:%1$s;--cnbl-bf:%2$s;--cnbl-bhb:%3$s;--cnbl-bhf:%4$s;--cnbl-bbc:%5$s;--cnbl-br:%6$dpx;--cnbl-bw:%7$dpx;--cnbl-bfs:%8$dpx;--cnbl-bfw:%9$d;--cnbl-btt:%10$s;--cnbl-bh:%11$dpx}',
			self::hex( $b['bg'], '#1fa855' ),
			self::hex( $b['fg'], '#ffffff' ),
			self::hex( $b['hbg'], self::hex( $b['bg'], '#1fa855' ) ),
			self::hex( $b['hfg'], self::hex( $b['fg'], '#ffffff' ) ),
			self::hex( $b['bc'], self::hex( $b['bg'], '#1fa855' ) ),
			absint( $b['radius'] ),
			absint( $b['bw'] ),
			absint( $b['fs'] ),
			absint( $b['fw'] ),
			$b['upper'] ? 'uppercase' : 'none',
			absint( $b['h'] )
		);
		if ( 'match' === $b['preset'] ) {
			// Copied from the shop's own button: font, letter spacing, side padding, and the shop grid's own look.
			$ff    = Cornerbell_Options::font_family( $b['ff'] );
			$css  .= '.cnbl-inline{' . ( '' !== $ff ? '--cnbl-bff:' . $ff . ';' : '' ) . sprintf( '--cnbl-bls:%1$spx;--cnbl-bpx:%2$dpx', (string) (float) $b['ls'], absint( $b['pad'] ) );
			$g    = (array) $b['g'];
			$gmap = array(
				'bg'  => '--cnbl-gbb',
				'fg'  => '--cnbl-gbf',
				'hbg' => '--cnbl-gbhb',
				'hfg' => '--cnbl-gbhf',
				'bc'  => '--cnbl-gbbc',
				'bw'  => '--cnbl-gbw',
				'r'   => '--cnbl-gr',
				'h'   => '--cnbl-gh',
				'fs'  => '--cnbl-gfs',
				'pad' => '--cnbl-gpx',
				'fw'  => '--cnbl-gfw',
			);
			foreach ( $gmap as $k => $var ) {
				if ( ! isset( $g[ $k ] ) || '' === (string) $g[ $k ] ) {
					continue;
				}
				if ( in_array( $k, array( 'bg', 'fg', 'hbg', 'hfg', 'bc' ), true ) ) {
					$value = self::hex( $g[ $k ], '' );
				} elseif ( 'fw' === $k ) {
					$value = (string) absint( $g[ $k ] );
				} else {
					$value = absint( $g[ $k ] ) . 'px';
				}
				if ( '' !== $value ) {
					$css .= ';' . $var . ':' . $value;
				}
			}
			$css .= '}';
			// Phones: the shop's own button often has a smaller text size there (themes with fluid type).
			$phone = '';
			if ( absint( $b['fs_m'] ) ) {
				$phone .= '--cnbl-bfs:' . absint( $b['fs_m'] ) . 'px;';
			}
			if ( absint( $b['h_m'] ) ) {
				$phone .= '--cnbl-bh:' . absint( $b['h_m'] ) . 'px;';
			}
			$gphone = '';
			if ( ! empty( $g['fs_m'] ) ) {
				$gphone .= '--cnbl-gfs:' . absint( $g['fs_m'] ) . 'px;';
			}
			if ( ! empty( $g['h_m'] ) ) {
				$gphone .= '--cnbl-gh:' . absint( $g['h_m'] ) . 'px;';
			}
			if ( '' !== $phone || '' !== $gphone ) {
				$css .= '@media (max-width:600px){' . ( '' !== $phone ? '.cnbl-inline.cnbl-st-match{' . rtrim( $phone, ';' ) . '}' : '' ) . ( '' !== $gphone ? '.cnbl-inline.cnbl-st-match.cnbl-loop{' . rtrim( $gphone, ';' ) . '}' : '' ) . '}';
			}
		}
		foreach ( $s['channels'] as $i => $c ) {
			$c    = Cornerbell_Links::channel( $c );
			$css .= sprintf( '.cnbl .cnbl-c%1$d{--cnbl-c:%2$s;--cnbl-f:%3$s%4$s}', (int) $i, self::hex( $c['bg'], '#1fa855' ), self::hex( $c['fg'], '#ffffff' ), '' !== (string) $c['hover'] ? ';--cnbl-h:' . self::hex( $c['hover'], '#000000' ) : '' );
		}
		return $css;
	}

	/**
	 * A safe colour.
	 *
	 * @param string $value    Colour.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	private static function hex( $value, $fallback ) {
		$value = sanitize_hex_color( (string) $value );
		return $value ? $value : $fallback;
	}

	/**
	 * Enqueue on pages that show the floating buttons.
	 */
	public static function enqueue() {
		self::register_assets();
		if ( self::should_show() ) {
			self::load_assets();
			foreach ( self::channels() as $c ) {
				if ( 'livechat' === $c['type'] ) {
					wp_enqueue_script( 'cornerbell-chat' );
				}
			}
		}
	}

	/**
	 * The usable channels with their index (the index picks the colours).
	 *
	 * @return array[] index => channel.
	 */
	public static function channels() {
		$ctx = self::context();
		return isset( $ctx['channels'] ) ? $ctx['channels'] : self::find_channels();
	}

	/**
	 * Find the usable channels.
	 *
	 * @return array[]
	 */
	private static function find_channels() {
		$s   = Cornerbell_Options::get();
		$out = array();
		foreach ( $s['channels'] as $i => $c ) {
			$c = Cornerbell_Links::channel( $c );
			if ( 'whatsapp' === $c['type'] ) {
				$c['number'] = self::chat_number( $c['number'] );
			}
			if ( Cornerbell_Links::usable( $c ) || ( 'whatsapp' === $c['type'] && ! empty( $c['on'] ) && self::find_team() ) ) {
				$out[ $i ] = $c;
			}
		}
		return $out;
	}

	/**
	 * The team contacts that belong on this page.
	 *
	 * @return array[]
	 */
	public static function team() {
		$ctx = self::context();
		return isset( $ctx['team'] ) ? $ctx['team'] : self::find_team();
	}

	/**
	 * Find the team contacts for this page.
	 *
	 * @return array[]
	 */
	private static function find_team() {
		$s = Cornerbell_Options::get();
		if ( empty( $s['team']['on'] ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) $s['team']['members'] as $m ) {
			if ( empty( $m['number'] ) ) {
				continue;
			}
			if ( ! empty( $m['urls'] ) && ! Cornerbell_Rules::url_match( (string) $m['urls'] ) ) {
				continue;
			}
			$out[] = $m;
		}
		return $out;
	}

	/**
	 * The WhatsApp number for this page: the page's own one, or the main one.
	 *
	 * @param string $main The channel's own number.
	 * @return string
	 */
	public static function chat_number( $main ) {
		if ( is_singular() ) {
			$own = (string) get_post_meta( (int) get_queried_object_id(), Cornerbell_Meta_Box::NUMBER_KEY, true );
			if ( '' !== $own && ctype_digit( $own ) ) {
				return $own;
			}
		}
		return (string) $main;
	}

	/**
	 * The first usable WhatsApp channel (for order buttons and the old shortcode).
	 *
	 * @return array|null
	 */
	public static function whatsapp() {
		$s = Cornerbell_Options::get();
		foreach ( $s['channels'] as $i => $c ) {
			$c = Cornerbell_Links::channel( $c );
			if ( 'whatsapp' === $c['type'] && ! empty( $c['on'] ) && '' !== (string) $c['number'] ) {
				$c['index']  = $i;
				$c['number'] = self::chat_number( $c['number'] );
				return $c;
			}
		}
		return null;
	}

	/**
	 * Whether anything can be shown at all.
	 *
	 * @return bool
	 */
	public static function has_buttons() {
		$s = Cornerbell_Options::get();
		foreach ( $s['channels'] as $c ) {
			if ( Cornerbell_Links::usable( Cornerbell_Links::channel( $c ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether the floating buttons belong on this page.
	 *
	 * @return bool
	 */
	public static function should_show() {
		$ctx = self::context();
		return isset( $ctx['show'] ) ? $ctx['show'] : self::decide();
	}

	/**
	 * Decide whether the floating buttons belong on this page.
	 *
	 * @return bool
	 */
	private static function decide() {
		if ( is_admin() || is_feed() || is_embed() || is_robots() || is_trackback() || ! self::has_buttons() ) {
			return false;
		}
		$show = true;
		$id   = Cornerbell_Rules::current_id();
		if ( $id && is_singular() && get_post_meta( $id, Cornerbell_Meta_Box::HIDE_KEY, true ) ) {
			$show = false;
		}
		if ( $show ) {
			$show = Cornerbell_Rules::allowed();
		}
		if ( $show && ! self::find_channels() ) {
			$show = false;
		}

		/**
		 * Filters whether the floating buttons show on the current page.
		 *
		 * @param bool $show Whether to show them.
		 */
		return (bool) apply_filters( 'cornerbell_show', $show );
	}

	/**
	 * Data the script needs, on the wrapper (stays correct behind page caches).
	 *
	 * @return string Attributes.
	 */
	public static function wrapper_data() {
		$s       = Cornerbell_Options::get();
		$offline = '' !== $s['hours']['offline'] ? $s['hours']['offline'] : Cornerbell_Options::fallback_text( 'offline' );
		/* translators: %s: when the team is back, such as "9:00" or "Mon 9:00". */
		$away = __( 'Back %s', 'cornerbell' );
		$attr = sprintf(
			' data-cnbl-tz="%1$s" data-cnbl-ev="%2$s" data-cnbl-away="%3$s" data-cnbl-o="%4$s" data-cnbl-off="%5$s" data-cnbl-bh="%6$s"',
			esc_attr( Cornerbell_Links::timezone() ),
			$s['events'] ? '1' : '0',
			esc_attr( $away ),
			esc_attr( $s['hours']['outside'] ),
			esc_attr( $offline ),
			esc_attr( (string) wp_json_encode( Cornerbell_Links::business_hours() ) )
		);
		if ( $s['counts'] ) {
			$attr .= ' data-cnbl-ct="' . esc_url( rest_url( 'cornerbell/v1/click' ) ) . '"';
		}
		return $attr;
	}

	/**
	 * Hours attribute for an element that follows business hours or its own.
	 *
	 * @param bool       $follow Whether it follows the business hours.
	 * @param array|null $own    Its own hours (team contact), or null.
	 * @return string
	 */
	private static function hours_attr( $follow, $own = null ) {
		$s = Cornerbell_Options::get();
		if ( empty( $s['hours']['on'] ) ) {
			return '';
		}
		if ( null !== $own ) {
			return ' data-cnbl-h="' . esc_attr( (string) wp_json_encode( $own ) ) . '"';
		}
		return $follow ? ' data-cnbl-h="bh"' : '';
	}

	/**
	 * Device classes for an element.
	 *
	 * @param string[] $devices Devices it shows on.
	 * @return string
	 */
	public static function device_class( $devices ) {
		$out = '';
		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $d ) {
			if ( ! in_array( $d, (array) $devices, true ) ) {
				$out .= ' cnbl-no-' . $d;
			}
		}
		return $out;
	}

	/**
	 * Print the floating buttons.
	 */
	public static function render() {
		if ( ! self::should_show() ) {
			return;
		}
		self::load_assets();
		$s        = Cornerbell_Options::get();
		$look     = $s['look'];
		$ctx      = self::context();
		$message  = isset( $ctx['message'] ) ? $ctx['message'] : Cornerbell_Links::message();
		$channels = self::channels();
		$team     = self::team();
		$parts    = explode( '-', $look['position'] );

		// In a row there is no room for text beside each icon: it shows when a visitor points at a button.
		$row     = 'launcher' !== $look['layout'] && 'row' === $look['dir'];
		$label_d = $row && 'beside' === $look['label_d'] ? 'tip' : $look['label_d'];
		$label_m = $row && 'beside' === $look['label_m'] ? 'tip' : $look['label_m'];
		$classes = 'cnbl cnbl-float cnbl-pos-' . $parts[0] . ' cnbl-' . $parts[1] . ' cnbl-shape-' . $look['shape'] . ' cnbl-ld-' . $label_d . ' cnbl-lm-' . $label_m;
		$classes .= $row ? ' cnbl-row' : '';
		$classes .= $look['shadow'] ? ' cnbl-shadow' : '';
		$classes .= 'none' !== $look['enter'] ? ' cnbl-enter-' . $look['enter'] : '';
		$classes .= 'off' !== $look['pulse'] ? ' cnbl-pulse-' . $look['pulse'] : '';
		$classes .= self::device_class( $s['rules']['devices'] );
		$wait     = $s['rules']['delay'] > 0 || $s['rules']['scroll'] > 0;
		$classes .= $wait ? ' cnbl-wait' : '';

		$html = '';
		if ( 'launcher' === $look['layout'] ) {
			$rows = array();
			foreach ( $channels as $i => $c ) {
				if ( 'whatsapp' === $c['type'] && $team ) {
					foreach ( $team as $m ) {
						$rows[] = self::member_row( $i, $m, $message, $c );
					}
					continue;
				}
				$rows[] = self::row( $i, $c, $message );
			}
			$label = '' !== $look['l_label'] ? $look['l_label'] : Cornerbell_Options::fallback_text( 'launcher' );
			$html .= self::pop( 'cnbl-main', $look['l_icon'], $label, '', '', $rows, '', self::open_attr( $look ) );
		} else {
			$items = array();
			foreach ( $channels as $i => $c ) {
				if ( 'whatsapp' === $c['type'] && $team ) {
					$rows = array();
					foreach ( $team as $m ) {
						$rows[] = self::member_row( $i, $m, $message, $c );
					}
					$title    = '' !== $s['team']['title'] ? $s['team']['title'] : Cornerbell_Options::fallback_text( 'team_title' );
					$subtitle = '' !== $s['team']['subtitle'] ? $s['team']['subtitle'] : Cornerbell_Options::fallback_text( 'team_subtitle' );
					$items[]  = self::pop( 'cnbl-wa cnbl-c' . $i, 'whatsapp', Cornerbell_Links::label( $c ), $title, $subtitle, $rows, self::device_class( $c['devices'] ), self::hours_attr( $c['hours'] ) );
					continue;
				}
				$items[] = self::button( $i, $c, $message );
			}
			// One button is not worth folding away.
			if ( 'expand' === $look['layout'] && count( $items ) > 1 ) {
				$label = '' !== $look['l_label'] ? $look['l_label'] : Cornerbell_Options::fallback_text( 'launcher' );
				$html .= sprintf(
					'<details class="cnbl-exp"%1$s><summary class="cnbl-btn cnbl-main"><span class="cnbl-label">%2$s</span><span class="cnbl-icon">%3$s%4$s</span></summary><div class="cnbl-set">%5$s</div></details>',
					self::open_attr( $look ),
					esc_html( $label ),
					Cornerbell_Links::icon( $look['l_icon'] ),
					self::close_icon(),
					implode( '', $items )
				);
			} else {
				$html .= implode( '', $items );
			}
		}

		if ( $look['greet'] ) {
			$text  = '' !== $look['greet_txt'] ? $look['greet_txt'] : Cornerbell_Options::fallback_text( 'greeting' );
			$html .= sprintf(
				'<div class="cnbl-greet" hidden role="status" data-cnbl-sec="%1$d" data-cnbl-one="%2$s"><span class="cnbl-greet-t">%3$s</span><button type="button" class="cnbl-greet-x" aria-label="%4$s">%5$s</button></div>',
				absint( $look['greet_sec'] ),
				$look['greet_one'] ? '1' : '0',
				esc_html( $text ),
				esc_attr__( 'Close', 'cornerbell' ),
				Cornerbell_Links::icon( 'close' )
			);
		}

		$extra = '';
		if ( $wait ) {
			$extra = sprintf( ' data-cnbl-delay="%1$d" data-cnbl-scroll="%2$d"', absint( $s['rules']['delay'] ), absint( $s['rules']['scroll'] ) );
		}
		// Everything inside was escaped as it was built.
		echo '<div id="cornerbell" class="' . esc_attr( $classes ) . '"' . self::wrapper_data() . $extra . '>' . $html . '</div>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * How the one button opens: on hover, or open at first (the script does both; a click always works).
	 *
	 * @param array $look Look settings.
	 * @return string Attribute.
	 */
	private static function open_attr( $look ) {
		return in_array( $look['l_open'], array( 'hover', 'open' ), true ) ? ' data-cnbl-open="' . esc_attr( $look['l_open'] ) . '"' : '';
	}

	/**
	 * The close icon shown on the one button while it is open.
	 *
	 * @return string
	 */
	private static function close_icon() {
		return str_replace( 'class="cnbl-svg"', 'class="cnbl-svg cnbl-x"', Cornerbell_Links::icon( 'close' ) );
	}

	/**
	 * Attributes of a button that opens a live chat, and the small script that does it.
	 *
	 * @param array $c Channel.
	 * @return string
	 */
	private static function chat_attrs( $c ) {
		self::register_assets();
		wp_enqueue_script( 'cornerbell-chat' );
		$attr = ' role="button" data-cnbl-chat="' . esc_attr( $c['service'] ) . '"' . ( ! empty( $c['hide'] ) ? ' data-cnbl-hide="1"' : '' );
		if ( 'custom' === $c['service'] && '' !== (string) $c['sel'] ) {
			$attr .= ' data-cnbl-sel="' . esc_attr( $c['sel'] ) . '"';
		}
		return $attr;
	}

	/**
	 * Link attributes shared by buttons, rows and chips.
	 *
	 * @param array  $c       Channel.
	 * @param string $url     Link.
	 * @param string $contact Contact name for click events.
	 * @return string
	 */
	private static function link_attrs( $c, $url, $contact = '' ) {
		$external = Cornerbell_Links::new_tab( $c ) ? ' target="_blank" rel="noopener noreferrer"' : '';
		if ( 'livechat' === $c['type'] ) {
			$external = self::chat_attrs( $c );
		}
		return sprintf(
			' href="%1$s"%2$s data-cnbl-ch="%3$s"%4$s',
			Cornerbell_Links::href( $url ),
			$external,
			esc_attr( $c['type'] ),
			'' !== $contact ? ' data-cnbl-contact="' . esc_attr( $contact ) . '"' : ''
		);
	}

	/**
	 * One round floating button.
	 *
	 * @param int    $i       Channel index.
	 * @param array  $c       Channel.
	 * @param string $message Ready message.
	 * @return string
	 */
	private static function button( $i, $c, $message ) {
		$cls = 'cnbl-btn cnbl-' . self::short( $c['type'] ) . ' cnbl-c' . $i . ( '' !== (string) $c['hover'] ? ' cnbl-hv' : '' ) . self::device_class( $c['devices'] );
		return sprintf(
			'<a class="%1$s"%2$s%3$s><span class="cnbl-label">%4$s</span><span class="cnbl-icon">%5$s</span></a>',
			esc_attr( $cls ),
			self::link_attrs( $c, Cornerbell_Links::url( $c, $message ) ),
			self::hours_attr( $c['hours'] ),
			esc_html( Cornerbell_Links::label( $c ) ),
			Cornerbell_Links::icon( $c['type'] )
		);
	}

	/**
	 * One row in a pop-up list for a channel.
	 *
	 * @param int    $i       Channel index.
	 * @param array  $c       Channel.
	 * @param string $message Ready message.
	 * @return string
	 */
	private static function row( $i, $c, $message ) {
		$sub = '';
		if ( in_array( $c['type'], array( 'whatsapp', 'call', 'sms' ), true ) ) {
			$sub = Cornerbell_Phone::display( $c['number'] );
		} elseif ( 'email' === $c['type'] ) {
			$sub = $c['target'];
		}
		return sprintf(
			'<li class="cnbl-li%1$s"%2$s><a class="cnbl-row cnbl-%3$s cnbl-c%4$d"%5$s><span class="cnbl-av">%6$s</span><span class="cnbl-who"><span class="cnbl-name">%7$s</span><span class="cnbl-sub">%8$s</span></span><span class="cnbl-state"></span></a></li>',
			esc_attr( self::device_class( $c['devices'] ) ),
			self::hours_attr( $c['hours'] ),
			esc_attr( self::short( $c['type'] ) ),
			(int) $i,
			self::link_attrs( $c, Cornerbell_Links::url( $c, $message ) ),
			Cornerbell_Links::icon( $c['type'] ),
			esc_html( Cornerbell_Links::label( $c ) ),
			esc_html( $sub )
		);
	}

	/**
	 * One team contact row.
	 *
	 * @param int    $i       Index of the WhatsApp channel (colours).
	 * @param array  $m       Member.
	 * @param string $message Ready message.
	 * @param array  $c       The WhatsApp channel.
	 * @return string
	 */
	private static function member_row( $i, $m, $message, $c ) {
		$photo = ! empty( $m['photo'] ) ? wp_get_attachment_image_url( (int) $m['photo'], 'thumbnail' ) : '';
		if ( $photo ) {
			$avatar = '<img src="' . esc_url( $photo ) . '" alt="" width="36" height="36" loading="lazy" decoding="async" />';
		} else {
			$first  = function_exists( 'mb_substr' ) ? mb_substr( $m['name'], 0, 1 ) : substr( $m['name'], 0, 1 );
			$avatar = esc_html( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $first ) : strtoupper( $first ) );
		}
		$mode  = isset( $m['hours'] ) ? $m['hours'] : 'business';
		$hours = 'custom' === $mode ? self::hours_attr( true, Cornerbell_Links::member_hours( $m ) ) : self::hours_attr( 'business' === $mode );
		return sprintf(
			'<li class="cnbl-li"%1$s><a class="cnbl-row cnbl-wa cnbl-c%2$d"%3$s><span class="cnbl-av">%4$s</span><span class="cnbl-who"><span class="cnbl-name">%5$s</span><span class="cnbl-sub">%6$s</span></span><span class="cnbl-state"></span></a></li>',
			$hours,
			(int) $i,
			self::link_attrs( $c, Cornerbell_Links::chat_url( $m['number'], $message ), $m['name'] ),
			$avatar,
			esc_html( $m['name'] ),
			esc_html( $m['role'] )
		);
	}

	/**
	 * A button that opens a list (team or launcher). Uses <details>, so it works without JavaScript.
	 *
	 * @param string   $class    Button classes.
	 * @param string   $icon     Icon name.
	 * @param string   $label    Button label.
	 * @param string   $title    List heading ('' for none).
	 * @param string   $subtitle List subheading.
	 * @param string[] $rows     Rows (already escaped).
	 * @param string   $devices  Device classes.
	 * @param string   $hours    Hours attribute (or, for the one button, how it opens).
	 * @return string
	 */
	private static function pop( $class, $icon, $label, $title, $subtitle, $rows, $devices, $hours ) {
		$head = '';
		if ( '' !== $title ) {
			$head = '<div class="cnbl-head"><strong>' . esc_html( $title ) . '</strong>' . ( '' !== $subtitle ? '<span>' . esc_html( $subtitle ) . '</span>' : '' ) . '</div>';
		}
		return sprintf(
			'<details class="cnbl-pop%1$s"%2$s><summary class="cnbl-btn %3$s"><span class="cnbl-label">%4$s</span><span class="cnbl-icon">%5$s</span></summary><div class="cnbl-panel">%6$s<ul class="cnbl-list">%7$s</ul></div></details>',
			esc_attr( $devices ),
			$hours,
			esc_attr( $class ),
			esc_html( $label ),
			Cornerbell_Links::icon( $icon ) . ( 'cnbl-main' === $class ? self::close_icon() : '' ),
			$head,
			implode( '', $rows )
		);
	}

	/**
	 * Inline buttons for the block and shortcode.
	 *
	 * @param string $show  both, all, or a comma list of channel types.
	 * @param string $align '', left, center or right.
	 * @return string
	 */
	public static function inline( $show = 'both', $align = '' ) {
		if ( ! self::has_buttons() ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<p class="cnbl-note">' . esc_html__( 'Cornerbell: add your WhatsApp or phone number in Settings > Cornerbell to show these buttons.', 'cornerbell' ) . '</p>';
			}
			return '';
		}
		$types = 'both' === $show ? array( 'whatsapp', 'call' ) : ( 'all' === $show ? Cornerbell_Options::CHANNEL_TYPES : array_map( 'trim', explode( ',', $show ) ) );
		self::load_assets();
		$message = Cornerbell_Links::message();
		$out     = '';
		foreach ( self::channels() as $i => $c ) {
			if ( ! in_array( $c['type'], $types, true ) || ! Cornerbell_Links::usable( $c ) ) {
				continue;
			}
			$out .= self::chip( $i, $c, Cornerbell_Links::url( $c, $message ), Cornerbell_Links::label( $c ), self::hours_attr( $c['hours'] ) );
		}
		if ( '' === $out ) {
			return '';
		}
		$class = self::inline_class( in_array( $align, array( 'left', 'center', 'right' ), true ) ? 'cnbl-align-' . $align : '' );
		return '<div class="' . esc_attr( $class ) . '"' . self::wrapper_data() . '>' . $out . '</div>';
	}

	/**
	 * One inline button (buttons in pages, order buttons).
	 *
	 * @param int    $i     Channel index (colours).
	 * @param array  $c     Channel.
	 * @param string $url   Link.
	 * @param string $label Label.
	 * @param string $hours Hours attribute.
	 * @param string $extra Extra classes.
	 * @param string $attrs Extra attributes (already escaped).
	 * @param string $place page, product, ask, grid, grid-block, cart, cart-block, checkout or checkout-block.
	 * @param string $like  Classes of the theme's button next to it, to copy (grid blocks).
	 * @param array  $over  Style settings of this one button that replace the Look tab's (custom buttons).
	 * @return string
	 */
	public static function chip( $i, $c, $url, $label, $hours = '', $extra = '', $attrs = '', $place = 'page', $like = '', $over = array() ) {
		$b     = array_merge( Cornerbell_Options::get()['btn'], $over );
		// A custom button of a type that has no saved button carries its colour on its wrapper instead.
		$class = 'cnbl-chip cnbl-' . self::short( $c['type'] ) . ( $i >= 0 ? ' cnbl-c' . (int) $i : '' );
		if ( 'theme' === $b['preset'] || 'custom' === $b['preset'] ) {
			$class .= ' ' . self::theme_button_class( $place, $like );
		} elseif ( 'pill' === $b['preset'] && 0 === strpos( $place, 'grid' ) ) {
			$class .= ' cnbl-sm';
		}
		$where = strtok( $place, '-' );
		if ( 'ask' === $where ) {
			$where = 'product';
		}
		if ( in_array( $where, (array) $b['full'], true ) ) {
			$class .= ' cnbl-full';
		}
		if ( 'after' === $b['icon_at'] ) {
			$class .= ' cnbl-ia';
		}
		return sprintf(
			'<a class="%1$s"%2$s%3$s%4$s>%5$s<span class="cnbl-label">%6$s</span></a>',
			esc_attr( $class . ( '' !== $extra ? ' ' . $extra : '' ) ),
			self::link_attrs( $c, $url ),
			$hours,
			$attrs,
			$b['icon'] ? Cornerbell_Links::icon( $c['type'] ) : '',
			esc_html( $label )
		);
	}

	/**
	 * Wrapper classes for inline buttons: style preset and colours.
	 *
	 * @param string $more More classes.
	 * @param array  $over Style settings of this one button that replace the Look tab's (custom buttons).
	 * @return string Not escaped.
	 */
	public static function inline_class( $more = '', $over = array() ) {
		$b      = array_merge( Cornerbell_Options::get()['btn'], $over );
		$colors = $b['colors'];
		if ( 'theme' === $colors && 'pill' === $b['preset'] ) {
			$colors = 'own';
		} elseif ( 'theme' === $colors && 'match' === $b['preset'] ) {
			// The copied button has no theme classes: its colours are the copied ones.
			$colors = 'custom';
		}
		return 'cnbl cnbl-inline cnbl-st-' . $b['preset'] . ' cnbl-col-' . $colors . ( '' !== $more ? ' ' . $more : '' );
	}

	/**
	 * The theme's own button classes for a place, so the button looks like its neighbours.
	 *
	 * @param string $place See chip().
	 * @param string $like  Classes of the neighbouring button (grid blocks).
	 * @return string
	 */
	public static function theme_button_class( $place, $like = '' ) {
		// Like WooCommerce: themes with theme.json style buttons through this class.
		$el = function_exists( 'wp_theme_has_theme_json' ) && wp_theme_has_theme_json() ? ' wp-element-button' : '';
		switch ( $place ) {
			case 'grid-block':
				// Copy the Add to cart block's look (size, font size), without its cart behaviour.
				$keep = array();
				foreach ( preg_split( '/\s+/', (string) $like ) as $cls ) {
					if ( preg_match( '/^(wp-block-button__link|wp-element-button|wc-block-components-product-button__button|has-[a-z0-9-]+|is-style-[a-z0-9-]+)$/', $cls ) ) {
						$keep[] = $cls;
					}
				}
				return $keep ? implode( ' ', array_unique( $keep ) ) : 'wp-block-button__link wp-element-button wc-block-components-product-button__button';
			case 'cart-block':
			case 'checkout-block':
				return 'wc-block-components-button wp-element-button contained';
			case 'cart':
				// The classic cart's checkout button size comes from this class (no script uses it).
				return 'checkout-button button alt' . $el;
			case 'product':
			case 'checkout':
				return 'button alt' . $el;
			case 'page':
				return wp_is_block_theme() ? 'wp-block-button__link wp-element-button' : 'button' . $el;
		}
		return 'button' . $el;
	}

	/**
	 * Hours attribute for the WhatsApp channel (used by order buttons).
	 *
	 * @param array $c Channel.
	 * @return string
	 */
	public static function channel_hours_attr( $c ) {
		return self::hours_attr( ! empty( $c['hours'] ) );
	}
}

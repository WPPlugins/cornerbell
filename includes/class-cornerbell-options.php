<?php
/**
 * Settings: defaults, reading and cleaning.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * All settings live in one option, cornerbell_settings. The form, the import and the defaults share one shape.
 */
class Cornerbell_Options {

	const OPTION = 'cornerbell_settings';

	const MAX_TEAM = 10;

	const MAX_CHANNELS = 12;

	const DAYS = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );

	// Buttons that are plain links.
	const TYPES = array( 'whatsapp', 'call', 'sms', 'email', 'telegram', 'messenger', 'link' );
	// Every button type: the links, plus the button that opens a live chat already on the site.
	const CHANNEL_TYPES = array( 'whatsapp', 'call', 'sms', 'email', 'telegram', 'messenger', 'link', 'livechat' );
	// Live chat services the plugin knows how to open ('custom': another chat, opened through its own button).
	const SERVICES = array( 'tawk', 'crisp', 'tidio', 'livechat', 'zendesk', 'zendeskc', 'intercom', 'hubspot', 'brevo', 'jivo', 'smartsupp', 'chatwoot', 'freshchat', 'zoho', 'olark', 'chaport', 'drift', 'custom' );

	const POSITIONS = array( 'bottom-end', 'bottom-start', 'middle-end', 'middle-start', 'top-end', 'top-start' );

	const BTN_PRESETS = array( 'theme', 'pill', 'custom', 'match' );
	// Where order buttons can be full width.
	const BTN_PLACES = array( 'product', 'grid', 'cart', 'checkout' );
	// Special pages for display rules.
	const SPECIAL = array( 'front', 'blog', 'archive', 'search', '404', 'shop', 'product', 'cart', 'checkout', 'account' );

	/**
	 * Errors found while saving, shown on the settings page.
	 *
	 * @var string[]
	 */
	public static $errors = array();

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default colours per channel type: background, icon.
	 *
	 * @param string $type Channel type.
	 * @return string[]
	 */
	public static function type_colors( $type ) {
		$map = array(
			'whatsapp'  => array( '#1fa855', '#ffffff' ),
			'call'      => array( '#2563eb', '#ffffff' ),
			'sms'       => array( '#7c3aed', '#ffffff' ),
			'email'     => array( '#475569', '#ffffff' ),
			'telegram'  => array( '#0284c7', '#ffffff' ),
			'messenger' => array( '#6d28d9', '#ffffff' ),
			'link'      => array( '#111827', '#ffffff' ),
			'livechat'  => array( '#c2410c', '#ffffff' ),
		);
		return isset( $map[ $type ] ) ? $map[ $type ] : $map['link'];
	}

	/**
	 * A new channel of a type.
	 *
	 * @param string $type    Channel type.
	 * @param string $country Default country.
	 * @return array
	 */
	public static function new_channel( $type, $country = '' ) {
		$colors = self::type_colors( $type );
		$c      = array(
			'type'    => $type,
			'on'      => true,
			'label'   => '',
			'number'  => '',
			'country' => '' !== $country ? $country : 'US',
			'target'  => '',
			'bg'      => $colors[0],
			'fg'      => $colors[1],
			'hover'   => '',
			'devices' => array( 'desktop', 'tablet', 'mobile' ),
			'hours'   => true,
		);
		if ( 'livechat' === $type ) {
			$c['service'] = 'tawk';
			// Hide the chat's own bubble, so this button is the only way in.
			$c['hide']    = true;
			// Another chat: the chat's own button (a CSS selector), which this button presses.
			$c['sel']     = '';
		}
		return $c;
	}

	/**
	 * Names of the live chat services.
	 *
	 * @return string[] key => name.
	 */
	public static function services() {
		return array(
			'tawk'      => 'Tawk.to',
			'crisp'     => 'Crisp',
			'tidio'     => 'Tidio',
			'livechat'  => 'LiveChat',
			'zendesk'   => __( 'Zendesk (messaging)', 'cornerbell' ),
			'zendeskc'  => __( 'Zendesk (classic Web Widget)', 'cornerbell' ),
			'intercom'  => 'Intercom',
			'hubspot'   => 'HubSpot',
			'brevo'     => 'Brevo Conversations',
			'jivo'      => 'JivoChat',
			'smartsupp' => 'Smartsupp',
			'chatwoot'  => 'Chatwoot',
			'freshchat' => 'Freshchat',
			'zoho'      => 'Zoho SalesIQ',
			'olark'     => 'Olark',
			'chaport'   => 'Chaport',
			'drift'     => 'Drift',
			'custom'    => __( 'Another chat (not in this list)', 'cornerbell' ),
		);
	}

	/**
	 * Empty page rules.
	 *
	 * @return array
	 */
	public static function empty_rules() {
		return array(
			'ids'     => array(),
			'types'   => array(),
			'terms'   => array(),
			'urls'    => '',
			'special' => array(),
		);
	}

	/**
	 * Every setting with its default.
	 *
	 * @return array
	 */
	public static function defaults() {
		$country = Cornerbell_Phone::guess_country();
		$days    = array();
		foreach ( self::DAYS as $day ) {
			$days[ $day ] = array(
				'on'   => ! in_array( $day, array( 'sat', 'sun' ), true ),
				'from' => '09:00',
				'to'   => '17:00',
			);
		}
		return array(
			'channels' => array( self::new_channel( 'whatsapp', $country ), self::new_channel( 'call', $country ) ),
			'message'  => '',
			'team'     => array(
				'on'       => false,
				'title'    => '',
				'subtitle' => '',
				'members'  => array(),
			),
			'look'     => array(
				'position'  => 'bottom-end',
				'x'         => 20,
				'y'         => 20,
				'xm'        => 16,
				'ym'        => 16,
				'size'      => 56,
				'shape'     => 'circle',
				'label_d'   => 'beside',
				'label_m'   => 'icon',
				'layout'    => 'stack',
				'dir'       => 'column',
				'l_open'    => 'click',
				'l_label'   => '',
				'l_icon'    => 'chat',
				'l_bg'      => '#1fa855',
				'shadow'    => true,
				'z'         => 99990,
				'enter'     => 'none',
				'pulse'     => 'off',
				'greet'     => false,
				'greet_txt' => '',
				'greet_sec' => 5,
				'greet_one' => true,
			),
			'rules'    => array(
				'devices' => array( 'desktop', 'tablet', 'mobile' ),
				'users'   => 'all',
				'roles'   => array(),
				'delay'   => 0,
				'scroll'  => 0,
				'only'    => self::empty_rules(),
				'never'   => self::empty_rules(),
			),
			'hours'    => array(
				'on'       => false,
				'tz'       => '',
				'days'     => $days,
				'holidays' => '',
				'outside'  => 'hide',
				'offline'  => '',
			),
			'woo'      => array(
				'order'        => false,
				'place'        => 'after',
				'order_label'  => '',
				'loop'         => false,
				'loop_label'   => '',
				'cart'         => false,
				'cart_label'   => '',
				'checkout'     => false,
				'co_label'     => '',
				'product_tpl'  => '',
				'cart_tpl'     => '',
				'item_tpl'     => '',
				'ask'          => false,
				'ask_label'    => '',
				// WooCommerce's own buttons to hide where an order button takes over: grid, cart, checkout.
				'hide'         => array(),
			),
			// Order buttons and buttons inside pages (shortcode, block): look.
			'btn'      => array(
				'preset' => 'theme',
				'colors' => 'own',
				'bg'     => '#1fa855',
				'fg'     => '#ffffff',
				'hbg'    => '',
				'hfg'    => '',
				'bc'     => '',
				'radius' => 4,
				'bw'     => 0,
				'fs'     => 16,
				'fw'     => '600',
				'upper'  => false,
				'h'      => 44,
				'full'   => array( 'cart', 'checkout' ),
				'icon'   => true,
				'icon_at' => 'before',
				// Copied from the shop's own Add to cart button ("Match my store"): font, letter spacing, side padding,
				// phones' text size and height (0 = as above), and the shop grid's own look ('g', empty = as above).
				'ff'     => '',
				'ls'     => 0,
				'pad'    => 20,
				'fs_m'   => 0,
				'h_m'    => 0,
				'g'      => array(),
			),
			'events'   => true,
			'counts'   => false,
			'uninstall' => true,
		);
	}

	/**
	 * Settings merged over the defaults.
	 *
	 * @return array
	 */
	public static function get() {
		if ( null !== self::$cache && ! is_admin() ) {
			return self::$cache;
		}
		$saved       = get_option( self::OPTION, array() );
		self::$cache = self::merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		return self::$cache;
	}

	/**
	 * Forget the cached settings (after saving).
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Recursive merge that keeps only known keys (lists are taken as saved).
	 *
	 * @param array $defaults Defaults.
	 * @param array $saved    Saved values.
	 * @return array
	 */
	private static function merge( $defaults, $saved ) {
		$out = $defaults;
		foreach ( $defaults as $key => $value ) {
			if ( ! array_key_exists( $key, $saved ) ) {
				continue;
			}
			if ( is_array( $value ) && ( ! $value || ! isset( $value[0] ) ) && is_array( $saved[ $key ] ) && ! in_array( $key, array( 'members', 'ids', 'types', 'terms', 'special', 'roles', 'devices', 'days_list' ), true ) && self::is_assoc( $value ) ) {
				$out[ $key ] = self::merge( $value, $saved[ $key ] );
			} else {
				$out[ $key ] = $saved[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Whether an array has string keys.
	 *
	 * @param array $a Array.
	 * @return bool
	 */
	private static function is_assoc( $a ) {
		return array() !== $a && array_keys( $a ) !== range( 0, count( $a ) - 1 );
	}

	/**
	 * Text the owner left empty falls back to these.
	 *
	 * @param string $key Which text.
	 * @return string
	 */
	public static function fallback_text( $key ) {
		switch ( $key ) {
			case 'whatsapp':
				return __( 'Chat with us', 'cornerbell' );
			case 'call':
				return __( 'Call us', 'cornerbell' );
			case 'sms':
				return __( 'Send a text', 'cornerbell' );
			case 'email':
				return __( 'Email us', 'cornerbell' );
			case 'telegram':
				return __( 'Telegram', 'cornerbell' );
			case 'messenger':
				return __( 'Messenger', 'cornerbell' );
			case 'link':
				return __( 'Contact us', 'cornerbell' );
			case 'livechat':
				return __( 'Live chat', 'cornerbell' );
			case 'launcher':
				return __( 'Contact us', 'cornerbell' );
			case 'message':
				/* translators: {page_title} and {page_url} are tags that the plugin fills in. Keep them as they are. */
				return __( 'Hi! I have a question about: {page_title} ({page_url})', 'cornerbell' );
			case 'team_title':
				return __( 'Chat with us', 'cornerbell' );
			case 'team_subtitle':
				return __( 'Choose who you want to talk to', 'cornerbell' );
			case 'greeting':
				return __( 'Hi! Questions? We are happy to help.', 'cornerbell' );
			case 'offline':
				return __( 'We are closed now', 'cornerbell' );
			case 'ask_label':
				return __( 'Ask about this product', 'cornerbell' );
			case 'order_label':
				return __( 'Order on WhatsApp', 'cornerbell' );
			case 'loop_label':
				return __( 'Order on WhatsApp', 'cornerbell' );
			case 'cart_label':
				return __( 'Send my order on WhatsApp', 'cornerbell' );
			case 'co_label':
				return __( 'Send this order on WhatsApp', 'cornerbell' );
			case 'product_tpl':
				/* translators: Message template. Keep the {tags} as they are; each one is replaced by the plugin. */
				return __( "Hello! I would like to order:\n{item_name}{variation} x {qty}\nPrice: {unit_price} each, {line_total} in total\nSKU: {sku}\n{product_url}", 'cornerbell' );
			case 'cart_tpl':
				/* translators: Message template. Keep the {tags} as they are; each one is replaced by the plugin. */
				return __( "Hello! I would like to order:\n{items}\n\nSubtotal: {subtotal}\nDiscount: {discount}\nShipping: {shipping}\nTotal: {total}\n\nName: {customer_name}\nPhone: {customer_phone}\nAddress: {customer_address}", 'cornerbell' );
			case 'item_tpl':
				/* translators: One line of an order message. Keep the {tags} as they are. */
				return __( '- {item_name}{variation} x {qty}: {line_total}', 'cornerbell' );
		}
		return '';
	}

	/**
	 * Clean everything that comes from the settings form or an import.
	 *
	 * @param mixed $input Raw values (already unslashed by WordPress).
	 * @return array
	 */
	public static function sanitize( $input ) {
		$old   = self::get();
		$input = is_array( $input ) ? $input : array();
		$d     = self::defaults();
		$out   = $d;

		// Channels.
		$out['channels'] = array();
		$rows            = isset( $input['channels'] ) && is_array( $input['channels'] ) ? array_values( $input['channels'] ) : array();
		foreach ( $rows as $i => $c ) {
			if ( ! is_array( $c ) || count( $out['channels'] ) >= self::MAX_CHANNELS ) {
				continue;
			}
			$type = isset( $c['type'] ) && in_array( $c['type'], self::CHANNEL_TYPES, true ) ? $c['type'] : '';
			if ( '' === $type ) {
				continue;
			}
			$ch            = self::new_channel( $type, $d['channels'][0]['country'] );
			$ch['on']      = ! empty( $c['on'] );
			$ch['label']   = isset( $c['label'] ) ? self::text( $c['label'], 40 ) : '';
			$ch['country'] = isset( $c['country'] ) && Cornerbell_Phone::is_country( $c['country'] ) ? $c['country'] : $ch['country'];
			$ch['devices'] = self::devices( isset( $c['devices'] ) ? $c['devices'] : array() );
			$ch['hours']   = ! empty( $c['hours'] );
			foreach ( array( 'bg', 'fg', 'hover' ) as $k ) {
				$color    = isset( $c[ $k ] ) ? sanitize_hex_color( $c[ $k ] ) : '';
				$ch[ $k ] = $color ? $color : ( 'hover' === $k ? '' : $ch[ $k ] );
			}
			$name = self::channel_name( $type );
			if ( 'livechat' === $type ) {
				$ch = self::live_chat( $ch, $c );
			} elseif ( in_array( $type, array( 'whatsapp', 'call', 'sms' ), true ) ) {
				$number = Cornerbell_Phone::normalize( isset( $c['number'] ) ? $c['number'] : '', $ch['country'] );
				if ( is_wp_error( $number ) ) {
					/* translators: 1: channel name such as "WhatsApp", 2: what is wrong. */
					self::error( sprintf( __( '%1$s number not saved: %2$s', 'cornerbell' ), $name, $number->get_error_message() ) );
					$ch['number'] = self::old_number( $old, $i, $type );
				} else {
					$ch['number'] = $number;
				}
			} else {
				$target = isset( $c['target'] ) ? trim( (string) $c['target'] ) : '';
				$clean  = self::target( $type, $target );
				if ( '' !== $target && '' === $clean ) {
					/* translators: %s: channel name such as "Email". */
					self::error( sprintf( __( '%s address not saved: it does not look right.', 'cornerbell' ), $name ) );
				}
				$ch['target'] = $clean;
			}
			$out['channels'][] = $ch;
		}

		$out['message'] = isset( $input['message'] ) ? self::text( $input['message'], 500, true ) : '';

		// Team.
		$team                    = isset( $input['team'] ) && is_array( $input['team'] ) ? $input['team'] : array();
		$out['team']['on']       = ! empty( $team['on'] );
		$out['team']['title']    = isset( $team['title'] ) ? self::text( $team['title'], 60 ) : '';
		$out['team']['subtitle'] = isset( $team['subtitle'] ) ? self::text( $team['subtitle'], 100 ) : '';
		$out['team']['members']  = array();
		$members                 = isset( $team['members'] ) && is_array( $team['members'] ) ? array_values( $team['members'] ) : array();
		foreach ( $members as $i => $m ) {
			if ( ! is_array( $m ) || count( $out['team']['members'] ) >= self::MAX_TEAM ) {
				continue;
			}
			$name    = isset( $m['name'] ) ? self::text( $m['name'], 40 ) : '';
			$country = isset( $m['country'] ) && Cornerbell_Phone::is_country( $m['country'] ) ? $m['country'] : $d['channels'][0]['country'];
			$raw     = isset( $m['number'] ) ? (string) $m['number'] : '';
			if ( '' === $name && '' === trim( $raw ) ) {
				continue; // An empty row.
			}
			$number = Cornerbell_Phone::normalize( $raw, $country );
			if ( is_wp_error( $number ) || '' === $number ) {
				$msg = is_wp_error( $number ) ? $number->get_error_message() : __( 'The number is missing.', 'cornerbell' );
				/* translators: 1: team member name or row number, 2: what is wrong. */
				self::error( sprintf( __( 'Team contact "%1$s" not saved: %2$s', 'cornerbell' ), '' !== $name ? $name : (string) ( $i + 1 ), $msg ) );
				continue;
			}
			$mode = isset( $m['hours'] ) && in_array( $m['hours'], array( 'always', 'business', 'custom' ), true ) ? $m['hours'] : 'business';
			$days = array();
			if ( isset( $m['days'] ) && is_array( $m['days'] ) ) {
				$days = array_values( array_intersect( self::DAYS, $m['days'] ) );
			}
			$out['team']['members'][] = array(
				'name'    => $name,
				'role'    => isset( $m['role'] ) ? self::text( $m['role'], 40 ) : '',
				'photo'   => isset( $m['photo'] ) ? absint( $m['photo'] ) : 0,
				'number'  => $number,
				'country' => $country,
				'hours'   => $mode,
				'days'    => $days,
				'from'    => self::time( isset( $m['from'] ) ? $m['from'] : '', '09:00' ),
				'to'      => self::time( isset( $m['to'] ) ? $m['to'] : '', '17:00' ),
				'urls'    => isset( $m['urls'] ) ? self::lines( $m['urls'], 20 ) : '',
			);
		}

		// Look.
		$look = isset( $input['look'] ) && is_array( $input['look'] ) ? $input['look'] : array();
		$l    = $d['look'];
		$l['position']  = isset( $look['position'] ) && in_array( $look['position'], self::POSITIONS, true ) ? $look['position'] : 'bottom-end';
		$l['x']         = self::int( $look, 'x', 0, 300, 20 );
		$l['y']         = self::int( $look, 'y', 0, 400, 20 );
		$l['xm']        = self::int( $look, 'xm', 0, 200, 16 );
		$l['ym']        = self::int( $look, 'ym', 0, 400, 16 );
		$l['size']      = self::int( $look, 'size', 36, 80, 56 );
		$l['shape']     = self::pick( $look, 'shape', array( 'circle', 'rounded', 'square' ), 'circle' );
		$l['label_d']   = self::pick( $look, 'label_d', array( 'beside', 'icon', 'pill' ), 'beside' );
		$l['label_m']   = self::pick( $look, 'label_m', array( 'icon', 'beside', 'pill' ), 'icon' );
		$l['layout']    = self::pick( $look, 'layout', array( 'stack', 'expand', 'launcher' ), 'stack' );
		$l['dir']       = self::pick( $look, 'dir', array( 'column', 'row' ), 'column' );
		$l['l_open']    = self::pick( $look, 'l_open', array( 'click', 'hover', 'open' ), 'click' );
		$l['l_label']   = isset( $look['l_label'] ) ? self::text( $look['l_label'], 40 ) : '';
		$l['l_icon']    = self::pick( $look, 'l_icon', array( 'chat', 'bell', 'call', 'whatsapp' ), 'chat' );
		$color          = isset( $look['l_bg'] ) ? sanitize_hex_color( $look['l_bg'] ) : '';
		$l['l_bg']      = $color ? $color : '#1fa855';
		$l['shadow']    = ! empty( $look['shadow'] );
		$l['z']         = self::int( $look, 'z', 1, 2147483000, 99990 );
		$l['enter']     = self::pick( $look, 'enter', array( 'none', 'fade', 'slide', 'pop' ), 'none' );
		$l['pulse']     = self::pick( $look, 'pulse', array( 'off', 'once', 'repeat' ), 'off' );
		$l['greet']     = ! empty( $look['greet'] );
		$l['greet_txt'] = isset( $look['greet_txt'] ) ? self::text( $look['greet_txt'], 140 ) : '';
		$l['greet_sec'] = self::int( $look, 'greet_sec', 0, 300, 5 );
		$l['greet_one'] = ! empty( $look['greet_one'] );
		$out['look']    = $l;

		// Rules.
		$rules                     = isset( $input['rules'] ) && is_array( $input['rules'] ) ? $input['rules'] : array();
		$out['rules']['devices']   = self::devices( isset( $rules['devices'] ) ? $rules['devices'] : array() );
		$out['rules']['users']     = self::pick( $rules, 'users', array( 'all', 'guests', 'members' ), 'all' );
		$out['rules']['roles']     = array();
		if ( isset( $rules['roles'] ) && is_array( $rules['roles'] ) ) {
			$roles                 = function_exists( 'wp_roles' ) ? array_keys( wp_roles()->get_names() ) : array();
			$out['rules']['roles'] = array_values( array_intersect( $roles, array_map( 'strval', $rules['roles'] ) ) );
		}
		$out['rules']['delay']  = self::int( $rules, 'delay', 0, 600, 0 );
		$out['rules']['scroll'] = self::int( $rules, 'scroll', 0, 100, 0 );
		foreach ( array( 'only', 'never' ) as $list ) {
			$out['rules'][ $list ] = self::page_rules( isset( $rules[ $list ] ) ? $rules[ $list ] : array() );
		}

		// Office hours.
		$hours                     = isset( $input['hours'] ) && is_array( $input['hours'] ) ? $input['hours'] : array();
		$out['hours']['on']        = ! empty( $hours['on'] );
		$tz                        = isset( $hours['tz'] ) ? (string) $hours['tz'] : '';
		$out['hours']['tz']        = in_array( $tz, timezone_identifiers_list(), true ) ? $tz : '';
		foreach ( self::DAYS as $day ) {
			$in                            = isset( $hours['days'][ $day ] ) && is_array( $hours['days'][ $day ] ) ? $hours['days'][ $day ] : array();
			$out['hours']['days'][ $day ] = array(
				'on'   => ! empty( $in['on'] ),
				'from' => self::time( isset( $in['from'] ) ? $in['from'] : '', '09:00' ),
				'to'   => self::time( isset( $in['to'] ) ? $in['to'] : '', '17:00' ),
			);
		}
		$holidays = array();
		foreach ( preg_split( '/[\s,]+/', isset( $hours['holidays'] ) ? (string) $hours['holidays'] : '' ) as $date ) {
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
				$holidays[] = $date;
			}
		}
		$out['hours']['holidays'] = implode( "\n", array_slice( array_unique( $holidays ), 0, 100 ) );
		$out['hours']['outside']  = self::pick( $hours, 'outside', array( 'hide', 'away', 'message' ), 'hide' );
		$out['hours']['offline']  = isset( $hours['offline'] ) ? self::text( $hours['offline'], 60 ) : '';

		// WooCommerce.
		$woo = isset( $input['woo'] ) && is_array( $input['woo'] ) ? $input['woo'] : array();
		foreach ( array( 'order', 'loop', 'cart', 'checkout', 'ask' ) as $k ) {
			$out['woo'][ $k ] = ! empty( $woo[ $k ] );
		}
		$out['woo']['place'] = self::pick( $woo, 'place', array( 'after', 'before', 'replace' ), 'after' );
		$hide                = isset( $woo['hide'] ) && is_array( $woo['hide'] ) ? array_map( 'strval', $woo['hide'] ) : array();
		$out['woo']['hide']  = array_values( array_intersect( array( 'grid', 'cart', 'checkout' ), $hide ) );
		foreach ( array( 'order_label', 'loop_label', 'cart_label', 'co_label', 'ask_label' ) as $k ) {
			$out['woo'][ $k ] = isset( $woo[ $k ] ) ? self::text( $woo[ $k ], 40 ) : '';
		}
		foreach ( array( 'product_tpl' => 800, 'cart_tpl' => 1200, 'item_tpl' => 200 ) as $k => $max ) {
			$out['woo'][ $k ] = isset( $woo[ $k ] ) ? self::text( $woo[ $k ], $max, true ) : '';
		}

		// Order and in-page button style.
		$out['btn'] = isset( $input['btn'] ) && is_array( $input['btn'] ) ? self::button_style( $input['btn'] ) : $d['btn'];

		$out['events']    = ! empty( $input['events'] );
		$out['counts']    = ! empty( $input['counts'] );
		$out['uninstall'] = ! empty( $input['uninstall'] );

		self::flush();
		return $out;
	}

	/**
	 * Human name of a channel type.
	 *
	 * @param string $type Type.
	 * @return string
	 */
	public static function channel_name( $type ) {
		$names = array(
			'whatsapp'  => __( 'WhatsApp', 'cornerbell' ),
			'call'      => __( 'Phone call', 'cornerbell' ),
			'sms'       => __( 'Text message (SMS)', 'cornerbell' ),
			'email'     => __( 'Email', 'cornerbell' ),
			'telegram'  => __( 'Telegram', 'cornerbell' ),
			'messenger' => __( 'Messenger', 'cornerbell' ),
			'link'      => __( 'Custom link', 'cornerbell' ),
			'livechat'  => __( 'Live chat', 'cornerbell' ),
		);
		return isset( $names[ $type ] ) ? $names[ $type ] : $type;
	}

	/**
	 * The settings of a live chat button.
	 *
	 * @param array $ch The cleaned channel so far.
	 * @param array $c  Raw values.
	 * @return array
	 */
	private static function live_chat( $ch, $c ) {
		$ch['service'] = self::pick( $c, 'service', self::SERVICES, 'tawk' );
		$ch['hide']    = ! empty( $c['hide'] );
		$ch['sel']     = '';
		if ( 'custom' === $ch['service'] ) {
			$sel = isset( $c['sel'] ) && is_scalar( $c['sel'] ) ? trim( sanitize_text_field( (string) $c['sel'] ) ) : '';
			// A selector only: nothing that could close a style rule or a tag.
			$ch['sel'] = substr( (string) preg_replace( '/[{}<>;\\\\]/', '', $sel ), 0, 200 );
		}
		return $ch;
	}

	/**
	 * The number a channel had before, kept when a new one is refused.
	 *
	 * @param array  $old  Old settings.
	 * @param int    $i    Row.
	 * @param string $type Type.
	 * @return string
	 */
	private static function old_number( $old, $i, $type ) {
		if ( isset( $old['channels'][ $i ] ) && $old['channels'][ $i ]['type'] === $type ) {
			return (string) $old['channels'][ $i ]['number'];
		}
		return '';
	}

	/**
	 * Clean the address of a non-phone channel.
	 *
	 * @param string $type  Type.
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function target( $type, $value ) {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		switch ( $type ) {
			case 'email':
				$email = sanitize_email( $value );
				return is_email( $email ) ? $email : '';
			case 'telegram':
			case 'messenger':
				$value = preg_replace( '#^(https?://)?(www\.)?(t\.me|telegram\.me|m\.me|messenger\.com/t)/#i', '', $value );
				$value = ltrim( $value, '@' );
				$value = preg_replace( '#[/?].*$#', '', $value );
				return preg_match( '/^[A-Za-z0-9_.]{3,64}$/', $value ) ? $value : '';
			case 'link':
				$url = esc_url_raw( $value, array( 'http', 'https', 'mailto', 'tel', 'sms' ) );
				return $url ? $url : '';
		}
		return '';
	}

	/**
	 * Page rules from the form or an import.
	 *
	 * @param mixed $in Raw values.
	 * @return array
	 */
	private static function page_rules( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = self::empty_rules();
		$ids = isset( $in['ids'] ) ? $in['ids'] : array();
		if ( is_string( $ids ) ) {
			$ids = preg_split( '/[\s,]+/', $ids );
		}
		$out['ids'] = array_slice( array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) ), 0, 500 );
		if ( isset( $in['types'] ) && is_array( $in['types'] ) ) {
			$out['types'] = array_values( array_intersect( array_keys( get_post_types( array( 'public' => true ) ) ), array_map( 'strval', $in['types'] ) ) );
		}
		$terms = isset( $in['terms'] ) ? $in['terms'] : array();
		if ( is_string( $terms ) ) {
			$terms = preg_split( '/[\s,]+/', $terms );
		}
		$out['terms']   = array_slice( array_values( array_unique( array_filter( array_map( 'absint', (array) $terms ) ) ) ), 0, 500 );
		$out['urls']    = isset( $in['urls'] ) ? self::lines( $in['urls'], 100 ) : '';
		$out['special'] = isset( $in['special'] ) && is_array( $in['special'] ) ? array_values( array_intersect( self::SPECIAL, $in['special'] ) ) : array();
		return $out;
	}

	/**
	 * Devices list.
	 *
	 * @param mixed $in Raw values.
	 * @return string[]
	 */
	private static function devices( $in ) {
		$in = is_array( $in ) ? array_map( 'strval', $in ) : array();
		return array_values( array_intersect( array( 'desktop', 'tablet', 'mobile' ), $in ) );
	}

	/**
	 * Lines of plain text (one rule per line).
	 *
	 * @param mixed $value Raw value.
	 * @param int   $max   Most lines.
	 * @return string
	 */
	private static function lines( $value, $max ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		$out   = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $value ) as $line ) {
			$line = trim( sanitize_text_field( $line ) );
			if ( '' !== $line ) {
				$out[] = substr( $line, 0, 200 );
			}
		}
		return implode( "\n", array_slice( $out, 0, $max ) );
	}

	/**
	 * An integer in a range.
	 *
	 * @param array  $in       Values.
	 * @param string $key      Key.
	 * @param int    $min      Smallest.
	 * @param int    $max      Largest.
	 * @param int    $fallback Default.
	 * @return int
	 */
	private static function int( $in, $key, $min, $max, $fallback ) {
		if ( ! isset( $in[ $key ] ) || '' === $in[ $key ] || ! is_numeric( $in[ $key ] ) ) {
			return $fallback;
		}
		return max( $min, min( $max, (int) $in[ $key ] ) );
	}

	/**
	 * The order and in-page button style group.
	 *
	 * @param array $in Raw values.
	 * @return array
	 */
	private static function button_style( $in ) {
		$b           = array();
		$b['preset'] = self::pick( $in, 'preset', self::BTN_PRESETS, 'theme' );
		$b['colors'] = self::pick( $in, 'colors', array( 'own', 'theme', 'custom' ), 'own' );
		foreach ( array( 'bg' => '#1fa855', 'fg' => '#ffffff', 'hbg' => '', 'hfg' => '', 'bc' => '' ) as $k => $fallback ) {
			$color    = isset( $in[ $k ] ) ? sanitize_hex_color( (string) $in[ $k ] ) : '';
			$b[ $k ] = $color ? $color : $fallback;
		}
		$b['radius']  = self::int( $in, 'radius', 0, 60, 4 );
		$b['bw']      = self::int( $in, 'bw', 0, 6, 0 );
		$b['fs']      = self::int( $in, 'fs', 11, 28, 16 );
		$b['fw']      = self::pick( $in, 'fw', array( '300', '400', '500', '600', '700', '800' ), '600' );
		$b['upper']   = ! empty( $in['upper'] );
		$b['h']       = self::int( $in, 'h', 28, 80, 44 );
		$full         = isset( $in['full'] ) && is_array( $in['full'] ) ? array_map( 'strval', $in['full'] ) : array();
		$b['full']    = array_values( array_intersect( self::BTN_PLACES, $full ) );
		$b['icon']    = ! empty( $in['icon'] );
		$b['icon_at'] = self::pick( $in, 'icon_at', array( 'before', 'after' ), 'before' );
		$b['ff']      = self::font_family( isset( $in['ff'] ) ? $in['ff'] : '' );
		$b['ls']      = isset( $in['ls'] ) && is_numeric( $in['ls'] ) ? max( -2, min( 10, round( (float) $in['ls'], 1 ) ) ) : 0;
		$b['pad']     = self::int( $in, 'pad', 0, 60, 20 );
		$b['fs_m']    = self::int( $in, 'fs_m', 0, 28, 0 );
		$b['h_m']     = self::int( $in, 'h_m', 0, 80, 0 );
		if ( $b['fs_m'] && $b['fs_m'] < 10 ) {
			$b['fs_m'] = 10;
		}
		if ( $b['h_m'] && $b['h_m'] < 24 ) {
			$b['h_m'] = 24;
		}
		$b['g']       = self::grid_style( isset( $in['g'] ) && is_array( $in['g'] ) ? $in['g'] : array() );
		return $b;
	}

	/**
	 * The shop grid's own look, copied by "Match my store". Only the values that differ are kept.
	 *
	 * @param array $in Raw values.
	 * @return array Colours as hex, sizes as whole pixels, weight as a string.
	 */
	private static function grid_style( $in ) {
		$out = array();
		foreach ( array( 'bg', 'fg', 'hbg', 'hfg', 'bc' ) as $k ) {
			$color = isset( $in[ $k ] ) ? sanitize_hex_color( trim( (string) $in[ $k ] ) ) : '';
			if ( $color ) {
				$out[ $k ] = $color;
			}
		}
		$sizes = array(
			'bw'   => array( 0, 6 ),
			'r'    => array( 0, 60 ),
			'h'    => array( 24, 80 ),
			'fs'   => array( 10, 28 ),
			'pad'  => array( 0, 60 ),
			'fs_m' => array( 10, 28 ),
			'h_m'  => array( 24, 80 ),
		);
		foreach ( $sizes as $k => $range ) {
			if ( isset( $in[ $k ] ) && '' !== $in[ $k ] && is_numeric( $in[ $k ] ) ) {
				$out[ $k ] = max( $range[0], min( $range[1], (int) $in[ $k ] ) );
			}
		}
		if ( isset( $in['fw'] ) && in_array( (string) $in['fw'], array( '300', '400', '500', '600', '700', '800' ), true ) ) {
			$out['fw'] = (string) $in['fw'];
		}
		return $out;
	}

	/**
	 * A CSS font-family list: names, quotes, commas, spaces and hyphens only, so it is safe inside a style sheet.
	 *
	 * @param mixed $value Raw value.
	 * @return string Empty for "use the page's font".
	 */
	public static function font_family( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( '' === $value || strlen( $value ) > 200 || ! preg_match( '/^[A-Za-z0-9 ,\'"_.-]+$/', $value ) ) {
			return '';
		}
		// Quotes must pair up, or the rest of the style sheet would read as part of a name.
		if ( 0 !== substr_count( $value, '"' ) % 2 || 0 !== substr_count( $value, "'" ) % 2 ) {
			return '';
		}
		return $value;
	}

	/**
	 * One of a list of values.
	 *
	 * @param array    $in       Values.
	 * @param string   $key      Key.
	 * @param string[] $allowed  Allowed values.
	 * @param string   $fallback Default.
	 * @return string
	 */
	private static function pick( $in, $key, $allowed, $fallback ) {
		return isset( $in[ $key ] ) && in_array( $in[ $key ], $allowed, true ) ? $in[ $key ] : $fallback;
	}

	/**
	 * A time as HH:MM.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Used when the value is not a time.
	 * @return string
	 */
	private static function time( $value, $fallback ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $value, $m ) ) {
			return sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] );
		}
		return $fallback;
	}

	/**
	 * Plain text, trimmed to a length.
	 *
	 * @param mixed $value     Raw value.
	 * @param int   $max       Most characters.
	 * @param bool  $multiline Keep line breaks.
	 * @return string
	 */
	private static function text( $value, $max, $multiline = false ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		$value = $multiline ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}

	/**
	 * Remember a save error for the settings page.
	 *
	 * @param string $message Message.
	 */
	private static function error( $message ) {
		if ( in_array( $message, self::$errors, true ) ) {
			return;
		}
		self::$errors[] = $message;
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error( self::OPTION, 'cornerbell_' . count( self::$errors ), $message, 'error' );
		}
	}
}

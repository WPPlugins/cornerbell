<?php
/**
 * Builds the links, the ready messages, the icons and the office hours data.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * Link and message helpers shared by the floating buttons, the block, the shortcode and the order buttons.
 */
class Cornerbell_Links {

	/**
	 * A channel with every key present.
	 *
	 * @param array $c Saved channel.
	 * @return array
	 */
	public static function channel( $c ) {
		$c    = is_array( $c ) ? $c : array();
		$type = isset( $c['type'] ) && in_array( $c['type'], Cornerbell_Options::CHANNEL_TYPES, true ) ? $c['type'] : 'link';
		return array_merge( Cornerbell_Options::new_channel( $type ), $c, array( 'type' => $type ) );
	}

	/**
	 * Whether a channel has somewhere to go.
	 *
	 * @param array $c Channel.
	 * @return bool
	 */
	public static function usable( $c ) {
		if ( empty( $c['on'] ) ) {
			return false;
		}
		if ( 'livechat' === $c['type'] ) {
			// A known chat service opens by its own commands; another chat needs its own button.
			return 'custom' !== $c['service'] || '' !== (string) $c['sel'];
		}
		return in_array( $c['type'], array( 'whatsapp', 'call', 'sms' ), true ) ? '' !== (string) $c['number'] : '' !== (string) $c['target'];
	}

	/**
	 * The WhatsApp link for a number and message.
	 *
	 * @param string $number  Digits with the country code first.
	 * @param string $message Ready message ('' for none).
	 * @return string
	 */
	public static function chat_url( $number, $message ) {
		$url = 'https://wa.me/' . preg_replace( '/\D+/', '', $number );
		if ( '' !== $message ) {
			$url .= '?text=' . rawurlencode( $message );
		}
		return $url;
	}

	/**
	 * The phone link for a number.
	 *
	 * @param string $number Digits with the country code first.
	 * @return string
	 */
	public static function call_url( $number ) {
		return 'tel:+' . preg_replace( '/\D+/', '', $number );
	}

	/**
	 * The link of a channel.
	 *
	 * @param array  $c       Channel.
	 * @param string $message Ready message.
	 * @param string $number  Number to use instead of the channel's own ('' for its own).
	 * @param string $subject Email subject ('' for the site's name).
	 * @return string
	 */
	public static function url( $c, $message, $number = '', $subject = '' ) {
		$number = '' !== $number ? $number : (string) $c['number'];
		switch ( $c['type'] ) {
			case 'whatsapp':
				return self::chat_url( $number, $message );
			case 'call':
				return self::call_url( $number );
			case 'sms':
				return 'sms:+' . preg_replace( '/\D+/', '', $number ) . ( '' !== $message ? '?&body=' . rawurlencode( $message ) : '' );
			case 'email':
				return 'mailto:' . $c['target'] . '?subject=' . rawurlencode( '' !== $subject ? $subject : get_bloginfo( 'name' ) ) . ( '' !== $message ? '&body=' . rawurlencode( $message ) : '' );
			case 'telegram':
				return 'https://t.me/' . rawurlencode( $c['target'] );
			case 'messenger':
				return 'https://m.me/' . rawurlencode( $c['target'] );
			case 'livechat':
				// Opened by the chat script, not by a link.
				return '#';
		}
		return (string) $c['target'];
	}

	/**
	 * Whether a channel's link leaves the site in a new tab.
	 *
	 * @param array $c Channel.
	 * @return bool
	 */
	public static function new_tab( $c ) {
		// A custom link button can say for itself.
		if ( isset( $c['new_tab'] ) && 'link' === $c['type'] ) {
			return (bool) $c['new_tab'];
		}
		return in_array( $c['type'], array( 'whatsapp', 'telegram', 'messenger' ), true ) || ( 'link' === $c['type'] && 0 === strpos( (string) $c['target'], 'http' ) );
	}

	/**
	 * Schemes allowed in our links.
	 *
	 * @return string[]
	 */
	public static function schemes() {
		return array( 'https', 'http', 'tel', 'sms', 'mailto' );
	}

	/**
	 * A link escaped for an href attribute.
	 * esc_url() removes encoded line breaks from every link that is not mailto:, which would run the lines
	 * of a chat or text message together, so in the links the plugin builds itself they are put back after escaping.
	 *
	 * @param string $url Link.
	 * @return string
	 */
	public static function href( $url ) {
		$url = (string) $url;
		if ( 0 !== strpos( $url, 'https://wa.me/' ) && 0 !== strpos( $url, 'sms:' ) ) {
			return esc_url( $url, self::schemes() );
		}
		// A mark that no typed message contains and that esc_url() keeps.
		$mark = '%01%01';
		return str_replace( $mark, '%0A', esc_url( str_replace( '%0A', $mark, $url ), self::schemes() ) );
	}

	/**
	 * The label of a channel.
	 *
	 * @param array $c Channel.
	 * @return string
	 */
	public static function label( $c ) {
		return '' !== $c['label'] ? $c['label'] : Cornerbell_Options::fallback_text( $c['type'] );
	}

	/**
	 * The ready message for the current page, with its tags filled in.
	 *
	 * @param WC_Product|null $product  A product to describe instead of the page.
	 * @param string|null     $template A template to fill instead of the saved ready message (custom buttons).
	 * @return string
	 */
	public static function message( $product = null, $template = null ) {
		$s = Cornerbell_Options::get();
		if ( null === $template ) {
			$template = '' !== $s['message'] ? $s['message'] : Cornerbell_Options::fallback_text( 'message' );
		}
		if ( '' === $template ) {
			return '';
		}
		$title    = '';
		$url      = '';
		if ( $product ) {
			$title = $product->get_name();
			$url   = get_permalink( $product->get_id() );
		} elseif ( is_singular() ) {
			$title = single_post_title( '', false );
			$url   = get_permalink();
		} elseif ( is_front_page() || is_home() ) {
			$title = get_bloginfo( 'name' );
			$url   = home_url( '/' );
		} else {
			$title = wp_get_document_title();
			$url   = self::current_url();
		}
		if ( ! $product && function_exists( 'is_product' ) && is_product() && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( get_queried_object_id() );
		}
		$tags = array(
			'{page_title}'    => $title,
			'{page_url}'      => $url ? $url : home_url( '/' ),
			'{site_name}'     => get_bloginfo( 'name' ),
			'{product_name}'  => '',
			'{product_price}' => '',
			'{product_sku}'   => '',
		);
		if ( $product && is_object( $product ) && method_exists( $product, 'get_name' ) ) {
			$tags['{product_name}']  = $product->get_name();
			$tags['{product_sku}']   = (string) $product->get_sku();
			$tags['{product_price}'] = self::price_text( $product );
		}
		return self::fill( $template, $tags );
	}

	/**
	 * The address of the page being viewed (path only, from WordPress's own request).
	 *
	 * @return string
	 */
	public static function current_url() {
		global $wp;
		$path = isset( $wp->request ) ? (string) $wp->request : '';
		return home_url( '' === $path ? '/' : user_trailingslashit( $path ) );
	}

	/**
	 * A product's price as plain text ("AED 2,450.00", or a range).
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function price_text( $product ) {
		if ( ! function_exists( 'wc_price' ) ) {
			return '';
		}
		if ( $product->is_type( 'variable' ) ) {
			$min = $product->get_variation_price( 'min', true );
			$max = $product->get_variation_price( 'max', true );
			if ( '' === (string) $min ) {
				return '';
			}
			return $min === $max ? self::money( $min ) : self::money( $min ) . ' - ' . self::money( $max );
		}
		return '' !== (string) $product->get_price() ? self::money( wc_get_price_to_display( $product ) ) : '';
	}

	/**
	 * A money amount as plain text in the store's format.
	 *
	 * @param float|string $amount Amount.
	 * @return string
	 */
	public static function money( $amount ) {
		if ( ! function_exists( 'wc_price' ) ) {
			return (string) $amount;
		}
		return trim( html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Fill a template's tags and tidy the result.
	 *
	 * @param string $template Template.
	 * @param array  $tags     Tag => value.
	 * @return string
	 */
	public static function fill( $template, $tags ) {
		$lines = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $template ) as $line ) {
			// A line whose tags all came out empty ("SKU: {sku}" with no SKU) is left out.
			if ( preg_match_all( '/\{[a-z_]+\}/', $line, $found ) ) {
				$filled = false;
				foreach ( $found[0] as $tag ) {
					if ( isset( $tags[ $tag ] ) && '' !== trim( (string) $tags[ $tag ] ) ) {
						$filled = true;
					}
				}
				if ( ! $filled ) {
					continue;
				}
			}
			$line    = html_entity_decode( strtr( $line, $tags ), ENT_QUOTES, 'UTF-8' );
			$line    = preg_replace( '/\(\s*\)/', '', $line );
			$lines[] = rtrim( preg_replace( '/[ \t]{2,}/', ' ', $line ) );
		}
		$text = implode( "\n", $lines );
		$text = preg_replace( "/\n{3,}/", "\n\n", $text );
		return trim( (string) $text );
	}

	/**
	 * The icon markup (drawn for this plugin, no images or fonts).
	 *
	 * @param string $which Channel type, or 'bell' / 'chat'.
	 * @return string SVG.
	 */
	public static function icon( $which ) {
		$paths = array(
			'call'      => '<path fill="currentColor" d="M6.9 3.3c.6-.3 1.3-.1 1.6.5l1.6 3.1c.3.6.1 1.2-.4 1.6l-1.3 1c.9 1.9 2.4 3.4 4.3 4.3l1-1.3c.4-.5 1-.7 1.6-.4l3.1 1.6c.6.3.8 1 .5 1.6l-1 2c-.4.8-1.3 1.3-2.2 1.1C9.7 17.2 6.5 14 5.3 8.1c-.2-.9.3-1.8 1.1-2.2z"/>',
			'bell'      => '<path fill="currentColor" d="M12 3a1.5 1.5 0 0 1 1.5 1.5v.4a6 6 0 0 1 4.5 5.8v3.6l1.6 2.2c.4.6 0 1.5-.8 1.5H5.2c-.8 0-1.2-.9-.8-1.5L6 14.3v-3.6a6 6 0 0 1 4.5-5.8v-.4A1.5 1.5 0 0 1 12 3zm-2.2 16h4.4a2.2 2.2 0 0 1-4.4 0z"/>',
			'chat'      => '<path fill="currentColor" d="M12 3c5 0 9 3.4 9 7.7s-4 7.7-9 7.7c-1 0-2-.1-2.9-.4L4.6 20.4c-.5.3-1.1-.2-.9-.7l1-3.2C3.7 15.1 3 13 3 10.7 3 6.4 7 3 12 3zm-4 6.6a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6zm4 0a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6zm4 0a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6z"/>',
			'sms'       => '<path fill="currentColor" d="M5 4h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-4.3 3.4c-.5.4-1.2 0-1.2-.6V6a2 2 0 0 1 1.5-2zm2.5 4.5a1 1 0 1 0 0 2h9a1 1 0 1 0 0-2zm0 3.5a1 1 0 1 0 0 2h6a1 1 0 1 0 0-2z"/>',
			'email'     => '<path fill="currentColor" d="M4.5 5h15A2.5 2.5 0 0 1 22 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-15A2.5 2.5 0 0 1 2 16.5v-9A2.5 2.5 0 0 1 4.5 5zm.4 2.2 6.5 5a1 1 0 0 0 1.2 0l6.5-5z"/>',
			'telegram'  => '<path fill="currentColor" d="M20.6 4.2c.7-.3 1.4.3 1.2 1.1l-3 14.1c-.2.8-1.1 1.1-1.7.6l-4.4-3.3-2.2 2.1c-.3.3-.8.1-.8-.3l.2-3.4 7.3-6.6c.3-.3-.1-.5-.5-.3l-9 5.7-3.8-1.2c-.8-.3-.8-1.4 0-1.7z"/>',
			'messenger' => '<path fill="currentColor" d="M12 2.8c5.2 0 9.2 3.8 9.2 8.8s-4 8.8-9.2 8.8c-.9 0-1.8-.1-2.7-.4L6 21.4c-.5.3-1.1-.1-1.1-.7v-2.9A8.6 8.6 0 0 1 2.8 11.6c0-5 4-8.8 9.2-8.8zm-5 11.3c-.3.4.2.9.6.6l3.1-2.3 2.3 1.8c.4.3 1 .2 1.3-.2l2.8-4.3c.3-.4-.2-.9-.6-.6l-3.1 2.3-2.3-1.8c-.4-.3-1-.2-1.3.2z"/>',
			'link'      => '<path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>',
			'whatsapp'  => '<path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" d="M12 2.6a9.4 9.4 0 0 0-8.1 14.2L2.6 21.4l4.7-1.3A9.4 9.4 0 1 0 12 2.6z"/><path fill="currentColor" d="M9.1 7.4c.3-.1.6 0 .7.3l.8 1.6c.1.3.1.6-.2.8l-.6.5c.5 1 1.3 1.8 2.3 2.3l.5-.6c.2-.3.5-.3.8-.2l1.6.8c.3.1.4.4.3.7l-.4 1c-.2.4-.7.7-1.2.6-2.9-.6-4.6-2.3-5.2-5.2-.1-.5.2-1 .6-1.2z"/>',
			'livechat'  => '<path fill="currentColor" d="M9 3h9a3 3 0 0 1 3 3v5.5a3 3 0 0 1-2.6 3V11a4 4 0 0 0-4-4H6.1A3 3 0 0 1 9 3z"/><path fill="currentColor" d="M5.5 8.6h9a2.5 2.5 0 0 1 2.5 2.5v5a2.5 2.5 0 0 1-2.5 2.5H9.4l-3.3 2.5c-.5.4-1.2 0-1.2-.6v-1.9A2.5 2.5 0 0 1 3 16.1v-5a2.5 2.5 0 0 1 2.5-2.5zm1.8 3a.9.9 0 1 0 0 1.8h5.4a.9.9 0 1 0 0-1.8zm0 3a.9.9 0 1 0 0 1.8h3.4a.9.9 0 1 0 0-1.8z"/>',
			'close'     => '<path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/>',
		);
		$path = isset( $paths[ $which ] ) ? $paths[ $which ] : $paths['chat'];
		return '<svg class="cnbl-svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">' . $path . '</svg>';
	}

	/**
	 * Minutes since midnight for HH:MM.
	 *
	 * @param string $time Time.
	 * @return int
	 */
	public static function minutes( $time ) {
		$parts = explode( ':', (string) $time );
		return ( (int) $parts[0] ) * 60 + ( isset( $parts[1] ) ? (int) $parts[1] : 0 );
	}

	/**
	 * Business hours in the compact form the front-end script reads.
	 * d: seven entries, Sunday first, each [from, to] in minutes or 0 when closed.
	 *
	 * @return array
	 */
	public static function business_hours() {
		$s    = Cornerbell_Options::get();
		$h    = $s['hours'];
		$days = array();
		foreach ( array( 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ) as $day ) {
			$row    = isset( $h['days'][ $day ] ) ? $h['days'][ $day ] : array( 'on' => false );
			$days[] = ! empty( $row['on'] ) ? array( self::minutes( $row['from'] ), self::minutes( $row['to'] ) ) : 0;
		}
		return array(
			'd'   => $days,
			'hol' => array_values( array_filter( preg_split( '/\s+/', (string) $h['holidays'] ) ) ),
		);
	}

	/**
	 * Custom hours of a team member, same form as business hours.
	 *
	 * @param array $m Member.
	 * @return array
	 */
	public static function member_hours( $m ) {
		$days = array();
		foreach ( array( 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ) as $day ) {
			$days[] = in_array( $day, (array) $m['days'], true ) ? array( self::minutes( $m['from'] ), self::minutes( $m['to'] ) ) : 0;
		}
		return array( 'd' => $days );
	}

	/**
	 * The timezone the hours are in: a name such as Asia/Dubai, or minutes east of UTC.
	 *
	 * @return string
	 */
	public static function timezone() {
		$s = Cornerbell_Options::get();
		if ( '' !== $s['hours']['tz'] ) {
			return $s['hours']['tz'];
		}
		$tz = wp_timezone_string();
		if ( false === strpos( $tz, '/' ) && 'UTC' !== $tz ) {
			return (string) (int) round( (float) get_option( 'gmt_offset', 0 ) * 60 );
		}
		return $tz;
	}
}

<?php
/**
 * One custom button anywhere: the [cornerbell_button] and [cornerbell_order] shortcodes and the "Custom Contact Button" block.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds a single button with its own text, contact, message and look.
 * Shortcodes can be typed by any author, so every attribute is treated as untrusted:
 * it is checked here and escaped again where it is printed.
 */
class Cornerbell_Button {

	/**
	 * Look attributes shared by both shortcodes ('' means "not set").
	 *
	 * @var string[]
	 */
	const LOOK = array(
		'style'            => '',
		'color'            => '',
		'text_color'       => '',
		'hover_color'      => '',
		'hover_text_color' => '',
		'border_color'     => '',
		'border'           => '',
		'radius'           => '',
		'size'             => '',
		'height'           => '',
		'weight'           => '',
		'uppercase'        => '',
		'full_width'       => '',
		'icon'             => '',
		'icon_position'    => '',
		'align'            => '',
		'class'            => '',
	);

	/**
	 * Hook in.
	 */
	public static function init() {
		add_shortcode( 'cornerbell_button', array( __CLASS__, 'button_shortcode' ) );
		add_shortcode( 'cornerbell_order', array( __CLASS__, 'order_shortcode' ) );
	}

	/**
	 * [cornerbell_button type="whatsapp" label="Ask about bulk pricing" to="+971 50 123 4567" message="Hi! {page_title}"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function button_shortcode( $atts ) {
		$atts = shortcode_atts(
			array_merge(
				array(
					'type'    => 'whatsapp',
					'label'   => '',
					'to'      => '',
					// Left out: the saved ready message. Empty (message=""): no message.
					'message' => null,
					'subject' => '',
					'new_tab' => '',
					'hours'   => '',
				),
				self::LOOK
			),
			$atts,
			'cornerbell_button'
		);
		return self::render( $atts );
	}

	/**
	 * [cornerbell_order], [cornerbell_order product="123"] or [cornerbell_order cart="yes"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function order_shortcode( $atts ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return '';
		}
		$atts = shortcode_atts(
			array_merge(
				array(
					'product' => '',
					'cart'    => '',
					'label'   => '',
				),
				self::LOOK
			),
			$atts,
			'cornerbell_order'
		);
		$look  = self::look( $atts, Cornerbell_Options::type_colors( 'whatsapp' )[0] );
		$label = self::text( $atts['label'], 80 );
		if ( true === self::flag( $atts['cart'] ) ) {
			return Cornerbell_Woo::custom_cart( $label, $look );
		}
		return Cornerbell_Woo::custom_product( absint( $atts['product'] ), $label, $look );
	}

	/**
	 * One custom button.
	 *
	 * @param array $atts Attributes, as the shortcode takes them.
	 * @return string
	 */
	public static function render( $atts ) {
		$type  = strtolower( trim( (string) $atts['type'] ) );
		$type  = in_array( $type, Cornerbell_Options::CHANNEL_TYPES, true ) ? $type : 'whatsapp';
		$phone = in_array( $type, array( 'whatsapp', 'call', 'sms' ), true );
		$saved = self::saved( $type );
		$c     = $saved ? $saved[1] : array_merge( Cornerbell_Links::channel( array( 'type' => $type ) ), array( 'country' => self::country() ) );
		$to    = trim( wp_strip_all_tags( (string) $atts['to'] ) );

		if ( 'livechat' === $type ) {
			// Opens the chat of the saved Live chat button; there is nothing to type in the shortcode.
			if ( ! $saved || ! Cornerbell_Links::usable( array_merge( $c, array( 'on' => true ) ) ) ) {
				return self::note( __( 'Cornerbell: add a Live chat button in Settings > Cornerbell first. This button opens the same chat.', 'cornerbell' ) );
			}
		} elseif ( '' !== $to ) {
			if ( $phone ) {
				$number = Cornerbell_Phone::normalize( $to, $c['country'] );
				if ( is_wp_error( $number ) || '' === $number ) {
					return self::note( __( 'Cornerbell: the number of this button is not valid. Type it with + and the country code.', 'cornerbell' ) );
				}
				$c['number'] = $number;
			} else {
				// Links go to web addresses only; the plugin builds the mailto:, tel:, sms: and chat links itself.
				$target = 'link' === $type ? esc_url_raw( $to, array( 'http', 'https' ) ) : Cornerbell_Options::target( $type, $to );
				// An email address is used as typed or not at all (never a cleaned-up guess).
				if ( '' === (string) $target || ( 'email' === $type && $target !== $to ) ) {
					return self::note( __( 'Cornerbell: the address of this button is not valid.', 'cornerbell' ) );
				}
				$c['target'] = $target;
			}
		} elseif ( 'whatsapp' === $type ) {
			$c['number'] = Cornerbell_Front::chat_number( $c['number'] );
		}
		if ( 'livechat' !== $type && '' === (string) ( $phone ? $c['number'] : $c['target'] ) ) {
			return self::note( __( 'Cornerbell: this button has nowhere to go yet. Add to="..." to the shortcode, or save a button of this type in Settings > Cornerbell.', 'cornerbell' ) );
		}

		$message = null === $atts['message'] ? Cornerbell_Links::message() : Cornerbell_Links::message( null, self::text( $atts['message'], 1000, true ) );
		$subject = Cornerbell_Links::message( null, self::text( $atts['subject'], 150 ) );
		$label   = self::text( $atts['label'], 80 );
		$label   = '' !== $label ? $label : Cornerbell_Links::label( $c );

		$hours = self::flag( $atts['hours'] );
		if ( null !== $hours ) {
			$c['hours'] = $hours;
		}
		$tab = self::flag( $atts['new_tab'] );
		if ( null !== $tab && 'link' === $type ) {
			$c['new_tab'] = $tab;
		}

		$look  = self::look( $atts, $c['bg'] );
		$style = $look['style'];
		$index = $saved ? (int) $saved[0] : -1;
		if ( $index < 0 ) {
			// No saved button of this type to take the colour from.
			$style = '--cnbl-c:' . Cornerbell_Options::type_colors( $type )[0] . ';' . $style;
		}

		Cornerbell_Front::load_assets();
		$chip = Cornerbell_Front::chip( $index, $c, Cornerbell_Links::url( $c, $message, '', $subject ), $label, Cornerbell_Front::channel_hours_attr( $c ), '', '', 'page', '', $look['btn'] );
		// The chip is escaped as it is built.
		return '<div class="' . esc_attr( Cornerbell_Front::inline_class( trim( 'cnbl-one ' . $look['class'] ), $look['btn'] ) ) . '"' . self::style_attr( $style ) . Cornerbell_Front::wrapper_data() . '>' . $chip . '</div>';
	}

	/**
	 * A style attribute for the wrapper, or nothing.
	 *
	 * @param string $style Declarations built by look().
	 * @return string
	 */
	public static function style_attr( $style ) {
		return '' !== $style ? ' style="' . esc_attr( $style ) . '"' : '';
	}

	/**
	 * The look of one button from its attributes: setting overrides, wrapper classes and CSS variables.
	 * Each attribute changes one thing; whatever is left out follows the Look tab.
	 *
	 * @param array  $atts Attributes.
	 * @param string $base The button's own colour (used when only some colours are given).
	 * @return array { btn: array, class: string, style: string }
	 */
	public static function look( $atts, $base ) {
		$b     = Cornerbell_Options::get()['btn'];
		$atts  = array_merge( self::LOOK, array_intersect_key( (array) $atts, self::LOOK ) );
		$btn   = array();
		$class = array();
		$vars  = array();

		$preset = strtolower( trim( (string) $atts['style'] ) );
		if ( in_array( $preset, Cornerbell_Options::BTN_PRESETS, true ) ) {
			$btn['preset'] = $preset;
		}

		// Shape: variable, smallest, largest, class that switches the property on.
		$sizes = array(
			'radius' => array( '--cnbl-br', 0, 60, 'cnbl-o-r' ),
			'border' => array( '--cnbl-bw', 0, 6, 'cnbl-o-b' ),
			'size'   => array( '--cnbl-bfs', 11, 28, 'cnbl-o-s' ),
			'height' => array( '--cnbl-bh', 28, 80, 'cnbl-o-h' ),
		);
		foreach ( $sizes as $key => $row ) {
			$value = preg_replace( '/px$/i', '', trim( (string) $atts[ $key ] ) );
			if ( '' === $value || ! is_numeric( $value ) ) {
				continue;
			}
			$vars[ $row[0] ] = max( $row[1], min( $row[2], (int) round( (float) $value ) ) ) . 'px';
			$class[]         = $row[3];
		}
		$weight = strtolower( trim( (string) $atts['weight'] ) );
		$names  = array(
			'normal' => '400',
			'medium' => '500',
			'bold'   => '700',
		);
		$weight = isset( $names[ $weight ] ) ? $names[ $weight ] : $weight;
		if ( in_array( $weight, array( '400', '500', '600', '700' ), true ) ) {
			$vars['--cnbl-bfw'] = $weight;
			$class[]            = 'cnbl-o-w';
		}
		$upper = self::flag( $atts['uppercase'] );
		if ( null !== $upper ) {
			$vars['--cnbl-btt'] = $upper ? 'uppercase' : 'none';
			$class[]            = 'cnbl-o-u';
		}

		// Colours: hex only. Any colour gives this button its own set; the ones left out follow "color".
		$hex = array();
		foreach ( array( 'color', 'text_color', 'hover_color', 'hover_text_color', 'border_color' ) as $key ) {
			$hex[ $key ] = (string) sanitize_hex_color( self::hash( $atts[ $key ] ) );
		}
		if ( '' !== implode( '', $hex ) ) {
			$own = 'custom' === $b['colors'];
			$bg  = $hex['color'];
			if ( '' === $bg ) {
				$bg = $own && sanitize_hex_color( $b['bg'] ) ? $b['bg'] : self::shade( $base );
			}
			$fg = $hex['text_color'];
			if ( '' === $fg ) {
				$fg = '' === $hex['color'] && $own && sanitize_hex_color( $b['fg'] ) ? $b['fg'] : self::contrast( $bg );
			}
			$vars['--cnbl-bb']  = $bg;
			$vars['--cnbl-bf']  = $fg;
			$vars['--cnbl-bhb'] = '' !== $hex['hover_color'] ? $hex['hover_color'] : $bg;
			$vars['--cnbl-bhf'] = '' !== $hex['hover_text_color'] ? $hex['hover_text_color'] : $fg;
			$vars['--cnbl-bbc'] = '' !== $hex['border_color'] ? $hex['border_color'] : $bg;
			$btn['colors']      = 'custom';
		}

		// In a page a button is as wide as its text unless asked otherwise.
		$btn['full'] = true === self::flag( $atts['full_width'] ) ? array( 'page' ) : array();
		$icon        = self::flag( $atts['icon'] );
		if ( null !== $icon ) {
			$btn['icon'] = $icon;
		}
		$at = strtolower( trim( (string) $atts['icon_position'] ) );
		if ( in_array( $at, array( 'before', 'after' ), true ) ) {
			$btn['icon_at'] = $at;
		}
		$align = strtolower( trim( (string) $atts['align'] ) );
		if ( in_array( $align, array( 'left', 'center', 'right' ), true ) ) {
			$class[] = 'cnbl-align-' . $align;
		}
		foreach ( array_slice( preg_split( '/\s+/', trim( (string) $atts['class'] ), -1, PREG_SPLIT_NO_EMPTY ), 0, 6 ) as $extra ) {
			$extra = sanitize_html_class( $extra );
			// Our own classes stay ours.
			if ( '' !== $extra && 0 !== strpos( $extra, 'cnbl' ) ) {
				$class[] = $extra;
			}
		}

		$style = '';
		foreach ( $vars as $name => $value ) {
			$style .= $name . ':' . $value . ';';
		}
		return array(
			'btn'   => $btn,
			'class' => implode( ' ', array_unique( $class ) ),
			'style' => $style,
		);
	}

	/**
	 * The first saved button of a type that has a contact (one that is switched on first).
	 *
	 * @param string $type Channel type.
	 * @return array|null [ index, channel ].
	 */
	private static function saved( $type ) {
		$s    = Cornerbell_Options::get();
		$with = null;
		$any  = null;
		foreach ( $s['channels'] as $i => $c ) {
			$c = Cornerbell_Links::channel( $c );
			if ( $type !== $c['type'] ) {
				continue;
			}
			$has = 'livechat' === $type ? Cornerbell_Links::usable( array_merge( $c, array( 'on' => true ) ) ) : '' !== (string) ( in_array( $type, array( 'whatsapp', 'call', 'sms' ), true ) ? $c['number'] : $c['target'] );
			if ( $has && ! empty( $c['on'] ) ) {
				return array( $i, $c );
			}
			if ( $has && null === $with ) {
				$with = array( $i, $c );
			}
			if ( null === $any ) {
				$any = array( $i, $c );
			}
		}
		return $with ? $with : $any;
	}

	/**
	 * The country for numbers typed without a country code: the first saved button's, or the site's.
	 *
	 * @return string ISO code.
	 */
	private static function country() {
		$s = Cornerbell_Options::get();
		foreach ( $s['channels'] as $c ) {
			if ( ! empty( $c['country'] ) && Cornerbell_Phone::is_country( $c['country'] ) ) {
				return $c['country'];
			}
		}
		return Cornerbell_Phone::guess_country();
	}

	/**
	 * yes / no from an attribute.
	 *
	 * @param mixed $value Raw value.
	 * @return bool|null Null when it is not set (or not understood).
	 */
	public static function flag( $value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}
		$value = strtolower( trim( (string) $value ) );
		if ( in_array( $value, array( 'yes', 'true', '1', 'on' ), true ) ) {
			return true;
		}
		if ( in_array( $value, array( 'no', 'false', '0', 'off' ), true ) ) {
			return false;
		}
		return null;
	}

	/**
	 * Plain text from an attribute: no HTML, a set length. "\n" (typed as two characters) starts a new line in messages.
	 *
	 * @param mixed $value     Raw value.
	 * @param int   $max       Most characters.
	 * @param bool  $multiline Keep line breaks.
	 * @return string
	 */
	public static function text( $value, $max, $multiline = false ) {
		$value = is_scalar( $value ) ? (string) $value : '';
		if ( $multiline ) {
			$value = preg_replace( '#<br\s*/?>#i', "\n", $value );
			$value = str_replace( '\n', "\n", $value );
			$value = sanitize_textarea_field( $value );
		} else {
			$value = sanitize_text_field( $value );
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
	}

	/**
	 * A colour typed without its # still counts.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function hash( $value ) {
		$value = trim( (string) $value );
		return ( '' !== $value && '#' !== $value[0] ) ? '#' . $value : $value;
	}

	/**
	 * Red, green and blue of a hex colour.
	 *
	 * @param string $hex Colour.
	 * @return int[]
	 */
	private static function rgb( $hex ) {
		$hex = ltrim( (string) sanitize_hex_color( $hex ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			$hex = '1fa855';
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	/**
	 * A colour a quarter darker, as the in-page buttons show their own colour (so white text reads well).
	 *
	 * @param string $hex Colour.
	 * @return string
	 */
	public static function shade( $hex ) {
		$rgb = self::rgb( $hex );
		return sprintf( '#%02x%02x%02x', (int) round( $rgb[0] * 0.75 ), (int) round( $rgb[1] * 0.75 ), (int) round( $rgb[2] * 0.75 ) );
	}

	/**
	 * White or near-black, whichever reads better on a background.
	 *
	 * @param string $hex Background.
	 * @return string
	 */
	public static function contrast( $hex ) {
		$lum = 0;
		foreach ( self::rgb( $hex ) as $i => $v ) {
			$v    = $v / 255;
			$v    = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
			$lum += $v * array( 0.2126, 0.7152, 0.0722 )[ $i ];
		}
		return $lum > 0.36 ? '#111827' : '#ffffff';
	}

	/**
	 * A note that only people who edit the site see (visitors get nothing).
	 *
	 * @param string $text Note.
	 * @return string
	 */
	private static function note( $text ) {
		return current_user_can( 'edit_posts' ) ? '<p class="cnbl-note">' . esc_html( $text ) . '</p>' : '';
	}
}

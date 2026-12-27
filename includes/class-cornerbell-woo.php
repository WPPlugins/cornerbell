<?php
/**
 * WooCommerce: order on WhatsApp from the product page, the shop grid, the cart and the checkout.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds order messages and prints the order buttons. Nothing is sent anywhere by the plugin:
 * the buttons are links that open WhatsApp with the message typed in.
 */
class Cornerbell_Woo {

	const ORDER_KEY = '_cornerbell_order';

	const LABEL_KEY = '_cornerbell_order_label';

	/**
	 * Whether the order script is needed on this page.
	 *
	 * @var bool
	 */
	private static $script = false;

	/**
	 * Product ID of the last grid button printed, so a product never gets two
	 * (block themes fire the classic loop hook as well as the block filter).
	 *
	 * @var int
	 */
	private static $last_loop = 0;

	/**
	 * Hook in (only when WooCommerce is active).
	 */
	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		$s = Cornerbell_Options::get();
		if ( $s['woo']['order'] ) {
			$hook = 'before' === $s['woo']['place'] ? 'woocommerce_before_add_to_cart_button' : 'woocommerce_after_add_to_cart_button';
			add_action( $hook, array( __CLASS__, 'product_button' ) );
		}
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		if ( $s['woo']['ask'] ) {
			add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'ask_button' ) );
		}
		if ( $s['woo']['loop'] ) {
			add_action( 'woocommerce_after_shop_loop_item', array( __CLASS__, 'loop_button' ), 20 );
			add_filter( 'render_block_woocommerce/product-button', array( __CLASS__, 'loop_block' ), 10, 3 );
		}
		if ( $s['woo']['cart'] ) {
			add_action( 'woocommerce_proceed_to_checkout', array( __CLASS__, 'cart_button' ), 30 );
			add_action( 'woocommerce_widget_shopping_cart_buttons', array( __CLASS__, 'cart_button' ), 30 );
			add_filter( 'render_block_woocommerce/cart', array( __CLASS__, 'cart_block' ) );
		}
		if ( $s['woo']['checkout'] ) {
			add_action( 'woocommerce_review_order_after_submit', array( __CLASS__, 'checkout_button' ) );
			add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'checkout_block' ) );
		}
		add_action( 'wp_footer', array( __CLASS__, 'footer_script' ), 5 );
	}

	/**
	 * The WhatsApp channel to order through, or null.
	 *
	 * @param int $product_id Product (for its own number).
	 * @return array|null
	 */
	private static function channel( $product_id = 0 ) {
		$c = Cornerbell_Front::whatsapp();
		if ( ! $c ) {
			return null;
		}
		if ( $product_id ) {
			$own = (string) get_post_meta( $product_id, Cornerbell_Meta_Box::NUMBER_KEY, true );
			if ( '' !== $own && ctype_digit( $own ) ) {
				$c['number'] = $own;
			}
		}
		return $c;
	}

	/**
	 * Whether a product shows the order button.
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	private static function product_allowed( $product ) {
		if ( ! $product || 'hide' === get_post_meta( $product->get_id(), self::ORDER_KEY, true ) ) {
			return false;
		}
		if ( ! $product->is_in_stock() || ! $product->is_purchasable() ) {
			return false;
		}
		return $product->is_type( array( 'simple', 'variable' ) );
	}

	/**
	 * Hide WooCommerce's own Add to cart button when the order button replaces it.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		$s = Cornerbell_Options::get();
		// Hide WooCommerce's own buttons where the owner chose WhatsApp only: grid Add to cart (only on cards that
		// show an order button), Proceed to checkout (cart and mini cart) and Place order.
		$hide = (array) $s['woo']['hide'];
		if ( $hide && self::channel() ) {
			$map = array(
				'grid'     => array( 'loop', 'cnbl-hide-loop-atc' ),
				'cart'     => array( 'cart', 'cnbl-hide-proceed' ),
				'checkout' => array( 'checkout', 'cnbl-hide-place-order' ),
			);
			foreach ( $map as $k => $row ) {
				if ( in_array( $k, $hide, true ) && $s['woo'][ $row[0] ] ) {
					$classes[] = $row[1];
				}
			}
		}
		if ( $s['woo']['order'] && 'replace' === $s['woo']['place'] && function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product && self::product_allowed( $product ) && self::channel( $product->get_id() ) ) {
				$classes[] = 'cnbl-no-atc';
			}
		}
		return $classes;
	}

	/**
	 * Store money format for the script.
	 *
	 * @return array
	 */
	private static function currency() {
		return array(
			'sym' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'pos' => get_option( 'woocommerce_currency_pos', 'left' ),
			'dec' => wc_get_price_decimals(),
			'ds'  => wc_get_price_decimal_separator(),
			'ts'  => wc_get_price_thousand_separator(),
			'cur' => get_woocommerce_currency(),
		);
	}

	/**
	 * Tags for one product line.
	 *
	 * @param WC_Product $product   Product.
	 * @param int        $qty       Quantity.
	 * @param string     $variation Chosen options, such as "Blue, 3-seat".
	 * @return array
	 */
	public static function product_tags( $product, $qty = 1, $variation = '' ) {
		$unit = $product->is_type( 'variable' ) ? '' : wc_get_price_to_display( $product );
		return array(
			'{item_name}'   => $product->get_name(),
			'{variation}'   => '' !== $variation ? ' (' . $variation . ')' : '',
			'{qty}'         => (string) $qty,
			// Variable products get their price once an option is chosen (the script fills it in).
			'{unit_price}'  => '' !== $unit ? Cornerbell_Links::money( $unit ) : '',
			'{line_total}'  => '' !== $unit ? Cornerbell_Links::money( (float) $unit * $qty ) : '',
			'{sku}'         => (string) $product->get_sku(),
			'{product_url}' => get_permalink( $product->get_id() ),
			'{site_name}'   => get_bloginfo( 'name' ),
			'{currency}'    => get_woocommerce_currency(),
			'{page_url}'    => get_permalink( $product->get_id() ),
		);
	}

	/**
	 * The product order message (one item).
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function product_message( $product ) {
		$s   = Cornerbell_Options::get();
		$tpl = '' !== $s['woo']['product_tpl'] ? $s['woo']['product_tpl'] : Cornerbell_Options::fallback_text( 'product_tpl' );
		return Cornerbell_Links::fill( $tpl, self::product_tags( $product ) );
	}

	/**
	 * "Order on WhatsApp" on the product page.
	 */
	public static function product_button() {
		global $product;
		if ( ! $product || ! is_object( $product ) ) {
			return;
		}
		if ( ! is_product() && ! did_action( 'woocommerce_before_single_product' ) ) {
			return;
		}
		echo self::product_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped as it is built.
	}

	/**
	 * The product order button: the one on the product page, and the [cornerbell_order] shortcode.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $label   Label of this one button ('' for the product's own or the saved one).
	 * @param array|null $look    Look of this one button (see Cornerbell_Button::look), or null for the built-in spot.
	 * @return string
	 */
	private static function product_html( $product, $label = '', $look = null ) {
		if ( ! $product || ! is_object( $product ) || ! self::product_allowed( $product ) ) {
			return '';
		}
		$c = self::channel( $product->get_id() );
		if ( ! $c ) {
			return '';
		}
		Cornerbell_Front::load_assets();
		$s = Cornerbell_Options::get();
		if ( '' === $label ) {
			$own   = (string) get_post_meta( $product->get_id(), self::LABEL_KEY, true );
			$label = '' !== $own ? $own : ( '' !== $s['woo']['order_label'] ? $s['woo']['order_label'] : Cornerbell_Options::fallback_text( 'order_label' ) );
		}
		$over = $look ? $look['btn'] : array();
		// Next to the product's own form the script follows the chosen options and quantity. Anywhere else the button is a plain link, like the shop grid's.
		$live = ! $look || ( is_product() && (int) get_queried_object_id() === $product->get_id() );
		$hint = '';
		if ( $live ) {
			self::$script = true;
			$data         = array(
				'kind' => 'product',
				'tpl'  => '' !== $s['woo']['product_tpl'] ? $s['woo']['product_tpl'] : Cornerbell_Options::fallback_text( 'product_tpl' ),
				'num'  => $c['number'],
				'tags' => self::product_tags( $product ),
				'var'  => $product->is_type( 'variable' ),
				'unit' => $product->is_type( 'variable' ) ? null : (float) wc_get_price_to_display( $product ),
				'cur'  => self::currency(),
			);
			$attrs        = ' data-cnbl-order="' . esc_attr( (string) wp_json_encode( $data ) ) . '"';
			$hint         = $product->is_type( 'variable' ) ? '<span class="cnbl-hint" hidden data-cnbl-choose="' . esc_attr__( 'Choose your options first.', 'cornerbell' ) . '" data-cnbl-oos="' . esc_attr__( 'This option is out of stock.', 'cornerbell' ) . '"></span>' : '';
		} else {
			// Marks the link as an order button for the click counts; there is nothing for the order script to follow.
			$attrs = ' data-cnbl-order="0"';
		}
		$chip  = Cornerbell_Front::chip( $c['index'], $c, Cornerbell_Links::chat_url( $c['number'], self::product_message( $product ) ), $label, '', 'cnbl-order', $attrs, $look ? 'page' : 'product', '', $over );
		$class = Cornerbell_Front::inline_class( trim( ( $live ? 'cnbl-order-wrap' : 'cnbl-one' ) . ( $look ? ' ' . $look['class'] : '' ) ), $over );
		// The chip is escaped as it is built.
		return '<div class="' . esc_attr( $class ) . '"' . ( $look ? Cornerbell_Button::style_attr( $look['style'] ) : '' ) . Cornerbell_Front::wrapper_data() . '>' . $chip . $hint . '</div>';
	}

	/**
	 * [cornerbell_order] and [cornerbell_order product="123"].
	 *
	 * @param int    $product_id Product, or 0 for the product of the page being viewed.
	 * @param string $label      Label ('' for the saved one).
	 * @param array  $look       Look of this button.
	 * @return string
	 */
	public static function custom_product( $product_id, $label, $look ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		if ( ! $product_id ) {
			$product_id = function_exists( 'is_product' ) && is_product() ? (int) get_queried_object_id() : 0;
		}
		$product = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product || 'publish' !== get_post_status( $product->get_id() ) ) {
			return '';
		}
		return self::product_html( $product, $label, $look );
	}

	/**
	 * [cornerbell_order cart="yes"].
	 *
	 * @param string $label Label ('' for the saved one).
	 * @param array  $look  Look of this button.
	 * @return string
	 */
	public static function custom_cart( $label, $look ) {
		return self::cart_html( 'cart', false, $look, $label );
	}

	/**
	 * "Ask about this product" under Add to cart.
	 */
	public static function ask_button() {
		global $product;
		$p = ( $product && is_object( $product ) ) ? $product : wc_get_product( get_the_ID() );
		$c = $p ? self::channel( $p->get_id() ) : null;
		if ( ! $p || ! $c ) {
			return;
		}
		Cornerbell_Front::load_assets();
		$s     = Cornerbell_Options::get();
		$label = '' !== $s['woo']['ask_label'] ? $s['woo']['ask_label'] : Cornerbell_Options::fallback_text( 'ask_label' );
		$url   = Cornerbell_Links::chat_url( $c['number'], Cornerbell_Links::message( $p ) );
		// The chip is escaped as it is built.
		echo '<div class="' . esc_attr( Cornerbell_Front::inline_class( 'cnbl-ask' ) ) . '"' . Cornerbell_Front::wrapper_data() . '>' . Cornerbell_Front::chip( $c['index'], $c, $url, $label, '', '', '', 'ask' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * The small order button for a product in a grid.
	 *
	 * @param WC_Product $product Product.
	 * @param string     $place   grid or grid-block.
	 * @param string     $like    Classes of the Add to cart block's button (grid-block).
	 * @param bool       $wrapped Whether that button sits in a block button wrapper (grid-block).
	 * @return string
	 */
	private static function loop_html( $product, $place = 'grid', $like = '', $wrapped = false ) {
		if ( ! $product || ! self::product_allowed( $product ) ) {
			return '';
		}
		$c = self::channel( $product->get_id() );
		if ( ! $c ) {
			return '';
		}
		Cornerbell_Front::load_assets();
		// The order script keeps a long label on one line in narrow grid cards.
		self::$script = true;
		$s     = Cornerbell_Options::get();
		$label = '' !== $s['woo']['loop_label'] ? $s['woo']['loop_label'] : Cornerbell_Options::fallback_text( 'loop_label' );
		$url   = Cornerbell_Links::chat_url( $c['number'], self::product_message( $product ) );
		$wrap  = 'cnbl-loop';
		// Block themes (Twenty Twenty-Five) style a block button through its wrapper too. In Match mode, use the same wrapper class as the Add to cart block.
		if ( 'grid-block' === $place && $wrapped && in_array( $s['btn']['preset'], array( 'theme', 'custom' ), true ) && false !== strpos( $like, 'wp-block-button__link' ) ) {
			$wrap .= ' wp-block-button';
		}
		return '<div class="' . esc_attr( Cornerbell_Front::inline_class( $wrap ) ) . '"' . Cornerbell_Front::wrapper_data() . '>' . Cornerbell_Front::chip( $c['index'], $c, $url, $label, '', '', '', $place, $like ) . '</div>';
	}

	/**
	 * Grid button in classic shop pages.
	 */
	public static function loop_button() {
		global $product;
		if ( ! $product || ! is_object( $product ) ) {
			return;
		}
		// In block themes WooCommerce runs this hook again after each product block (its compatibility layer, inside the render_block filter).
		// The product's Add to cart block already got the button from loop_block(), so skip it once here.
		if ( doing_filter( 'render_block' ) && self::$last_loop === $product->get_id() ) {
			self::$last_loop = 0;
			return;
		}
		echo self::loop_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped as it is built.
	}

	/**
	 * Grid button after the product block's Add to cart button.
	 *
	 * @param string   $html     Block HTML.
	 * @param array    $block    Parsed block.
	 * @param WP_Block $instance Block instance.
	 * @return string
	 */
	public static function loop_block( $html, $block, $instance = null ) {
		$id = ( $instance && isset( $instance->context['postId'] ) ) ? (int) $instance->context['postId'] : 0;
		if ( ! $id || ! function_exists( 'wc_get_product' ) ) {
			return $html;
		}
		self::$last_loop = $id;
		$like            = preg_match( '/class="([^"]*wc-block-components-product-button__button[^"]*)"/', $html, $m ) ? $m[1] : '';
		$wrapped         = (bool) preg_match( '/class="(?:[^"]*\s)?wp-block-button(?:\s[^"]*)?"/', $html );
		return $html . self::loop_html( wc_get_product( $id ), 'grid-block', $like, $wrapped );
	}

	/**
	 * Everything in the cart, as tags.
	 *
	 * @return array|null
	 */
	public static function cart_data() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return null;
		}
		$cart  = WC()->cart;
		$items = array();
		foreach ( $cart->get_cart() as $item ) {
			$product = $item['data'];
			if ( ! $product ) {
				continue;
			}
			$variation = '';
			if ( ! empty( $item['variation'] ) && is_array( $item['variation'] ) ) {
				$values = array();
				foreach ( $item['variation'] as $key => $value ) {
					$taxonomy = str_replace( 'attribute_', '', $key );
					$term     = taxonomy_exists( $taxonomy ) ? get_term_by( 'slug', $value, $taxonomy ) : null;
					$values[] = $term ? $term->name : $value;
				}
				$variation = implode( ', ', array_filter( $values ) );
			}
			$items[] = array(
				// A variation's own name repeats its options; use the product's title and list the options once.
				'name' => $product->is_type( 'variation' ) ? $product->get_title() : $product->get_name(),
				'var'  => $variation,
				'qty'  => (int) $item['quantity'],
				'line' => trim( html_entity_decode( wp_strip_all_tags( $cart->get_product_subtotal( $product, $item['quantity'] ) ), ENT_QUOTES, 'UTF-8' ) ),
				'sku'  => (string) $product->get_sku(),
			);
		}
		$discount = '';
		if ( $cart->get_discount_total() > 0 ) {
			$codes    = implode( ', ', array_map( 'strtoupper', $cart->get_applied_coupons() ) );
			$discount = '-' . Cornerbell_Links::money( $cart->get_discount_total() + ( $cart->display_prices_including_tax() ? $cart->get_discount_tax() : 0 ) ) . ( '' !== $codes ? ' (' . $codes . ')' : '' );
		}
		$shipping = '';
		if ( $cart->needs_shipping() && $cart->show_shipping() ) {
			$labels = array();
			$chosen = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
			foreach ( WC()->shipping()->get_packages() as $i => $package ) {
				if ( isset( $chosen[ $i ], $package['rates'][ $chosen[ $i ] ] ) ) {
					$labels[] = $package['rates'][ $chosen[ $i ] ]->get_label();
				}
			}
			if ( $labels ) {
				$shipping = self::shipping_text( $cart->get_shipping_total() + ( $cart->display_prices_including_tax() ? $cart->get_shipping_tax() : 0 ), implode( ', ', $labels ) );
			}
		}
		return array(
			'items'    => $items,
			'subtotal' => trim( html_entity_decode( wp_strip_all_tags( $cart->get_cart_subtotal() ), ENT_QUOTES, 'UTF-8' ) ),
			'discount' => $discount,
			'shipping' => $shipping,
			'total'    => trim( html_entity_decode( wp_strip_all_tags( $cart->get_total() ), ENT_QUOTES, 'UTF-8' ) ),
		);
	}

	/**
	 * Shipping as one value: "AED 30.00 (Delivery)", or just the method's name when it costs nothing ("Free shipping").
	 * The template supplies the "Shipping:" label, so the method's name is not put in front of the price.
	 *
	 * @param float  $cost  Shipping cost as shown in the cart.
	 * @param string $label Chosen method names.
	 * @return string
	 */
	public static function shipping_text( $cost, $label ) {
		if ( (float) $cost <= 0 ) {
			return '' !== $label ? $label : __( 'Free', 'cornerbell' );
		}
		return Cornerbell_Links::money( $cost ) . ( '' !== $label ? ' (' . $label . ')' : '' );
	}

	/**
	 * The cart order message.
	 *
	 * @param array $data     Cart data.
	 * @param array $customer Customer tags (name, phone, address).
	 * @return string
	 */
	public static function cart_message( $data, $customer = array() ) {
		$s     = Cornerbell_Options::get();
		$tpl   = '' !== $s['woo']['cart_tpl'] ? $s['woo']['cart_tpl'] : Cornerbell_Options::fallback_text( 'cart_tpl' );
		$itpl  = '' !== $s['woo']['item_tpl'] ? $s['woo']['item_tpl'] : Cornerbell_Options::fallback_text( 'item_tpl' );
		$lines = array();
		foreach ( $data['items'] as $item ) {
			$lines[] = strtr(
				$itpl,
				array(
					'{item_name}'  => $item['name'],
					'{variation}'  => '' !== $item['var'] ? ' (' . $item['var'] . ')' : '',
					'{qty}'        => (string) $item['qty'],
					'{line_total}' => $item['line'],
					'{sku}'        => $item['sku'],
				)
			);
		}
		$tags = array(
			'{items}'            => implode( "\n", $lines ),
			'{subtotal}'         => $data['subtotal'],
			'{discount}'         => $data['discount'],
			'{shipping}'         => $data['shipping'],
			'{total}'            => $data['total'],
			'{currency}'         => get_woocommerce_currency(),
			'{site_name}'        => get_bloginfo( 'name' ),
			'{page_url}'         => Cornerbell_Links::current_url(),
			'{customer_name}'    => isset( $customer['name'] ) ? $customer['name'] : '',
			'{customer_phone}'   => isset( $customer['phone'] ) ? $customer['phone'] : '',
			'{customer_address}' => isset( $customer['address'] ) ? $customer['address'] : '',
		);
		return Cornerbell_Links::fill( $tpl, $tags );
	}

	/**
	 * The cart or checkout order button.
	 *
	 * @param string     $kind  cart or checkout.
	 * @param bool       $move  Whether the order script moves it under the block's main button.
	 * @param array|null $look  Look of this one button (shortcode), or null for the built-in spots.
	 * @param string     $label Label of this one button ('' for the saved one).
	 * @return string
	 */
	private static function cart_html( $kind, $move = false, $look = null, $label = '' ) {
		$data = self::cart_data();
		$c    = self::channel();
		if ( ! $data || ! $c ) {
			return '';
		}
		Cornerbell_Front::load_assets();
		self::$script = true;
		$s            = Cornerbell_Options::get();
		if ( '' === $label ) {
			$key   = 'checkout' === $kind ? 'co_label' : 'cart_label';
			$label = '' !== $s['woo'][ $key ] ? $s['woo'][ $key ] : Cornerbell_Options::fallback_text( $key );
		}
		$js    = array(
			'kind' => $kind,
			'tpl'  => '' !== $s['woo']['cart_tpl'] ? $s['woo']['cart_tpl'] : Cornerbell_Options::fallback_text( 'cart_tpl' ),
			'item' => '' !== $s['woo']['item_tpl'] ? $s['woo']['item_tpl'] : Cornerbell_Options::fallback_text( 'item_tpl' ),
			'num'  => $c['number'],
			'data' => $data,
			'site' => get_bloginfo( 'name' ),
			'url'  => Cornerbell_Links::current_url(),
			'cur'  => self::currency(),
			'incl' => WC()->cart->display_prices_including_tax(),
		);
		$attrs = ' data-cnbl-order="' . esc_attr( (string) wp_json_encode( $js ) ) . '"';
		// Cart and Checkout blocks are drawn by their own script; the order script moves the button under their main button once they are.
		$wrap  = $move ? ' data-cnbl-move="' . esc_attr( $kind ) . '"' : '';
		$place = $look ? 'page' : $kind . ( $move ? '-block' : '' );
		$over  = $look ? $look['btn'] : array();
		$class = Cornerbell_Front::inline_class( trim( 'cnbl-cart-wrap' . ( $look ? ' ' . $look['class'] : '' ) ), $over );
		return '<div class="' . esc_attr( $class ) . '"' . $wrap . ( $look ? Cornerbell_Button::style_attr( $look['style'] ) : '' ) . Cornerbell_Front::wrapper_data() . '>' . Cornerbell_Front::chip( $c['index'], $c, Cornerbell_Links::chat_url( $c['number'], self::cart_message( $data ) ), $label, '', 'cnbl-order', $attrs, $place, '', $over ) . '</div>';
	}

	/**
	 * Classic cart and mini-cart widget.
	 */
	public static function cart_button() {
		echo self::cart_html( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped as it is built.
	}

	/**
	 * After the Cart block (outside it, so the block's own script leaves it alone); the order script then moves it into the totals column, under "Proceed to Checkout".
	 *
	 * @param string $html Block HTML.
	 * @return string
	 */
	public static function cart_block( $html ) {
		return $html . self::cart_html( 'cart', true );
	}

	/**
	 * Classic checkout, under the Place order button.
	 */
	public static function checkout_button() {
		echo self::cart_html( 'checkout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped as it is built.
	}

	/**
	 * After the Checkout block; the order script then moves it under "Place order".
	 *
	 * @param string $html Block HTML.
	 * @return string
	 */
	public static function checkout_block( $html ) {
		return $html . self::cart_html( 'checkout', true );
	}

	/**
	 * Load the order script when an order button was printed.
	 */
	public static function footer_script() {
		if ( ! self::$script ) {
			return;
		}
		$min = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		wp_enqueue_script( 'cornerbell-order', CORNERBELL_URL . 'assets/cornerbell-order' . $min . '.js', array(), CORNERBELL_VERSION, true );
	}
}

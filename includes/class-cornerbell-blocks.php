<?php
/**
 * The "Chat and Call Buttons" and "Custom Contact Button" blocks and the [cornerbell] shortcode.
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

/**
 * Puts normal (not floating) chat and call buttons inside a page.
 */
class Cornerbell_Blocks {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'cornerbell', array( __CLASS__, 'shortcode' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'editor_colors' ) );
	}

	/**
	 * In the editor the previews need the owner's colours and sizes too (on the site they come with the buttons).
	 */
	public static function editor_colors() {
		static $done = false;
		if ( ! $done && is_admin() && wp_style_is( 'cornerbell', 'registered' ) ) {
			$done = true;
			wp_add_inline_style( 'cornerbell', Cornerbell_Front::inline_css() );
		}
	}

	/**
	 * Register the block (rendered on the server, so it always uses the current settings).
	 */
	public static function register() {
		Cornerbell_Front::register_assets();
		wp_register_script(
			'cornerbell-block',
			CORNERBELL_URL . 'assets/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			CORNERBELL_VERSION,
			true
		);
		wp_set_script_translations( 'cornerbell-block', 'cornerbell' );
		register_block_type(
			CORNERBELL_DIR . 'assets/block.json',
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
		register_block_type(
			CORNERBELL_DIR . 'assets/button/block.json',
			array(
				'render_callback' => array( __CLASS__, 'render_button' ),
			)
		);
	}

	/**
	 * Render the "Custom Contact Button" block: the same button as [cornerbell_button].
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_button( $attributes ) {
		// Block attribute => shortcode attribute.
		$map  = array(
			'type'         => 'type',
			'label'        => 'label',
			'to'           => 'to',
			'subject'      => 'subject',
			'look'         => 'style',
			'bg'           => 'color',
			'fg'           => 'text_color',
			'hoverBg'      => 'hover_color',
			'hoverFg'      => 'hover_text_color',
			'borderCol'    => 'border_color',
			'border'       => 'border',
			'radius'       => 'radius',
			'size'         => 'size',
			'height'       => 'height',
			'weight'       => 'weight',
			'uppercase'    => 'uppercase',
			'iconPosition' => 'icon_position',
			'buttonAlign'  => 'align',
			'newTab'       => 'new_tab',
			'hours'        => 'hours',
		);
		$atts = array_merge(
			Cornerbell_Button::LOOK,
			array(
				'type'    => 'whatsapp',
				'label'   => '',
				'to'      => '',
				'message' => null,
				'subject' => '',
				'new_tab' => '',
				'hours'   => '',
			)
		);
		foreach ( $map as $from => $to ) {
			if ( isset( $attributes[ $from ] ) && is_scalar( $attributes[ $from ] ) ) {
				$atts[ $to ] = (string) $attributes[ $from ];
			}
		}
		// An empty message box means the saved ready message.
		if ( isset( $attributes['message'] ) && '' !== trim( (string) $attributes['message'] ) ) {
			$atts['message'] = (string) $attributes['message'];
		}
		$atts['full_width'] = ! empty( $attributes['fullWidth'] ) ? 'yes' : '';
		$atts['icon']       = isset( $attributes['icon'] ) && ! $attributes['icon'] ? 'no' : '';
		$html               = Cornerbell_Button::render( $atts );
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Render the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$show  = isset( $attributes['show'] ) ? (string) $attributes['show'] : 'both';
		$align = isset( $attributes['buttonAlign'] ) ? (string) $attributes['buttonAlign'] : '';
		$html  = Cornerbell_Front::inline( in_array( $show, array( 'both', 'whatsapp', 'call', 'all' ), true ) ? $show : 'both', $align );
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * [cornerbell show="both|all|whatsapp,call,sms,email,telegram,messenger,link" align="left|center|right"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'show'  => 'both',
				'align' => '',
			),
			$atts,
			'cornerbell'
		);
		$show = preg_replace( '/[^a-z,]/', '', strtolower( (string) $atts['show'] ) );
		$show = '' !== $show ? $show : 'both';
		return Cornerbell_Front::inline( $show, (string) $atts['align'] );
	}
}

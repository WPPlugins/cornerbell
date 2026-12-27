<?php
/**
 * Plugin Name:       Cornerbell – Floating Chat and Call Buttons
 * Plugin URI:        https://nadeem.digital/plugins/cornerbell/
 * Description:       Floating WhatsApp chat, call, SMS and email buttons for any site, worldwide, plus Order on WhatsApp for WooCommerce. Tiny and private: no jQuery, no requests to other servers, no cookies. Team list, office hours and display rules included.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Author:            Nadeem Farooqi
 * Author URI:        https://nadeem.digital
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cornerbell
 *
 * @package Cornerbell
 */

defined( 'ABSPATH' ) || exit;

define( 'CORNERBELL_VERSION', '1.0.0' );
define( 'CORNERBELL_FILE', __FILE__ );
define( 'CORNERBELL_DIR', plugin_dir_path( __FILE__ ) );
define( 'CORNERBELL_URL', plugin_dir_url( __FILE__ ) );

require_once CORNERBELL_DIR . 'includes/class-cornerbell-phone.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-options.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-links.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-rules.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-front.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-blocks.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-button.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-admin.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-meta-box.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-woo.php';
require_once CORNERBELL_DIR . 'includes/class-cornerbell-stats.php';

// The plugin touches no orders, but WooCommerce asks every plugin to declare this.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CORNERBELL_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', CORNERBELL_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		Cornerbell_Front::init();
		Cornerbell_Blocks::init();
		Cornerbell_Button::init();
		Cornerbell_Meta_Box::init();
		Cornerbell_Stats::init();
		Cornerbell_Woo::init();
		if ( is_admin() ) {
			Cornerbell_Admin::init();
		}
	}
);

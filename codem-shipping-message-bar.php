<?php
/**
 * Plugin Name: Codem Shipping Message Bar
 * Plugin URI: https://www.codem.com/products/woocommerce/codem-shipping-message-bar/
 * Description: A WooCommerce bar that shows shoppers how close they are to free shipping, including a second reward, country rules, and page rules.
 * Version: 1.0.0
 * Author: Codem
 * Author URI: https://www.codem.com/
 * Text Domain: codem-shipping-message-bar
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.3
 * Tested with WordPress 7.1.5 and WooCommerce 11.3.1.
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CODEM_FSB_VERSION', '1.0.0' );
define( 'CODEM_FSB_FILE', __FILE__ );
define( 'CODEM_FSB_PATH', plugin_dir_path( __FILE__ ) );
define( 'CODEM_FSB_URL', plugin_dir_url( __FILE__ ) );
define( 'CODEM_FSB_POST_TYPE', 'codem_fsb_bar' );

require_once CODEM_FSB_PATH . 'includes/class-codem-fsb-bar.php';
require_once CODEM_FSB_PATH . 'includes/class-codem-fsb-customer.php';
require_once CODEM_FSB_PATH . 'includes/class-codem-fsb-targeting.php';
require_once CODEM_FSB_PATH . 'includes/class-codem-fsb-renderer.php';
require_once CODEM_FSB_PATH . 'includes/class-codem-fsb-post-type.php';
require_once CODEM_FSB_PATH . 'includes/class-codem-fsb-frontend.php';
require_once CODEM_FSB_PATH . 'includes/class-codem-fsb-admin.php';
require_once CODEM_FSB_PATH . 'includes/class-codem-fsb-plugin.php';
require_once CODEM_FSB_PATH . 'includes/class-codem-fsb-privacy.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', CODEM_FSB_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', CODEM_FSB_FILE, true );
		}
	}
);

if ( ! function_exists( 'codem_fsb_render_bar' ) ) {
	/**
	 * Print a manual bar in a theme template.
	 *
	 * Returns an empty string when no published bar matches.
	 *
	 * @since 1.0.0
	 * @param int $bar_id Optional bar ID. Zero uses the first matching manual bar.
	 * @return string
	 */
	function codem_fsb_render_bar( $bar_id = 0 ) {
		if ( ! class_exists( 'Codem_FSB_Renderer' ) || ! class_exists( 'WooCommerce' ) ) {
			return '';
		}

		$html = Codem_FSB_Renderer::manual_markup( absint( $bar_id ), Codem_FSB_Targeting::current_contexts(), false, false );
		if ( class_exists( 'Codem_FSB_Frontend' ) ) {
			Codem_FSB_Frontend::enqueue_frontend_assets();
		}

		return wp_kses( $html, Codem_FSB_Renderer::allowed_html() );
	}
}

add_action( 'plugins_loaded', array( 'Codem_FSB_Plugin', 'boot' ), 20 );

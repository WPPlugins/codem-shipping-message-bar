<?php
/**
 * Plugin bootstrap.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starts the plugin after WooCommerce has loaded.
 *
 * @since 1.0.0
 */
class Codem_FSB_Plugin {

	/**
	 * Registers the boot hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function boot() {
		Codem_FSB_Privacy::init();
		Codem_FSB_Post_Type::init();

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'woocommerce_missing_notice' ) );
			return;
		}

		Codem_FSB_Customer::init();
		Codem_FSB_Frontend::init();

		if ( is_admin() ) {
			Codem_FSB_Admin::init();
		}
	}

	/**
	 * Prints a notice when WooCommerce is inactive.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function woocommerce_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Codem Shipping Message Bar needs WooCommerce to be installed and active.', 'codem-shipping-message-bar' );
		echo '</p></div>';
	}
}

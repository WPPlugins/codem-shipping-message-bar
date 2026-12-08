<?php
/**
 * Registers the personal data tools.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exports and erases the user meta this plugin stores.
 *
 * @since 1.0.0
 */
class Codem_FSB_Privacy {

	/**
	 * Registers the hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @since 1.0.0
	 * @param array<string, array<string, mixed>> $exporters Exporters.
	 * @return array<string, array<string, mixed>>
	 */
	public static function register_exporter( $exporters ) {
		$exporters['codem-shipping-message-bar'] = array(
			'exporter_friendly_name' => __( 'Shipping message bar', 'codem-shipping-message-bar' ),
			'callback'               => array( __CLASS__, 'export_data' ),
		);

		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @since 1.0.0
	 * @param array<string, array<string, mixed>> $erasers Erasers.
	 * @return array<string, array<string, mixed>>
	 */
	public static function register_eraser( $erasers ) {
		$erasers['codem-shipping-message-bar'] = array(
			'eraser_friendly_name' => __( 'Shipping message bar', 'codem-shipping-message-bar' ),
			'callback'             => array( __CLASS__, 'erase_data' ),
		);

		return $erasers;
	}

	/**
	 * Export tags and the shop-manager preview country.
	 *
	 * @since 1.0.0
	 * @param string $email User email.
	 * @param int    $page  Page number.
	 * @return array<string, mixed>
	 */
	public static function export_data( $email, $page = 1 ) {
		$data = array();
		$user = ( 1 === (int) $page ) ? get_user_by( 'email', $email ) : false;

		if ( $user instanceof WP_User ) {
			$tags    = (string) get_user_meta( $user->ID, Codem_FSB_Customer::META_KEY, true );
			$preview = (string) get_user_meta( $user->ID, Codem_FSB_Targeting::PREVIEW_META, true );
			$items   = array();

			if ( '' !== $tags ) {
				$items[] = array(
					'name'  => __( 'Customer tags', 'codem-shipping-message-bar' ),
					'value' => $tags,
				);
			}

			if ( '' !== $preview ) {
				$items[] = array(
					'name'  => __( 'Preview country', 'codem-shipping-message-bar' ),
					'value' => $preview,
				);
			}

			if ( $items ) {
				$data[] = array(
					'group_id'    => 'codem-shipping-message-bar',
					'group_label' => __( 'Shipping message bar', 'codem-shipping-message-bar' ),
					'item_id'     => 'user-' . $user->ID,
					'data'        => $items,
				);
			}
		}

		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Delete tags and the shop-manager preview country.
	 *
	 * @since 1.0.0
	 * @param string $email User email.
	 * @param int    $page  Page number.
	 * @return array<string, mixed>
	 */
	public static function erase_data( $email, $page = 1 ) {
		$removed = false;
		$user    = ( 1 === (int) $page ) ? get_user_by( 'email', $email ) : false;

		if ( $user instanceof WP_User ) {
			$removed = delete_user_meta( $user->ID, Codem_FSB_Customer::META_KEY );
			$removed = delete_user_meta( $user->ID, Codem_FSB_Targeting::PREVIEW_META ) || $removed;
		}

		return array(
			'items_removed'  => (bool) $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}
}

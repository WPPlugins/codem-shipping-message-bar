<?php
/**
 * Matches country, page, and customer rules.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Decides whether a bar applies to the current visitor.
 *
 * @since 1.0.0
 */
class Codem_FSB_Targeting {

	const PREVIEW_META = 'codem_fsb_preview_country';

	/**
	 * Page contexts for the current front-end request.
	 *
	 * @since 1.0.0
	 * @return array<int, string>
	 */
	public static function current_contexts() {
		$contexts = array( 'other' );

		if ( is_front_page() ) {
			$contexts[] = 'home';
		}

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$contexts[] = 'shop';
		}

		if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
			$contexts[] = 'shop';
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			$contexts[] = 'product';
		}

		return array_values( array_unique( $contexts ) );
	}

	/**
	 * Sanitize context keys posted by the storefront script.
	 *
	 * @since 1.0.0
	 * @param string $raw Comma-separated contexts.
	 * @return array<int, string>
	 */
	public static function sanitize_contexts( $raw ) {
		$allowed  = array( 'home', 'shop', 'product', 'other' );
		$contexts = array();
		$parts    = explode( ',', (string) $raw );

		foreach ( $parts as $part ) {
			$part = sanitize_key( $part );
			if ( in_array( $part, $allowed, true ) ) {
				$contexts[] = $part;
			}
		}

		if ( empty( $contexts ) ) {
			$contexts[] = 'other';
		}

		return array_values( array_unique( $contexts ) );
	}

	/**
	 * Visitor country, without calling a geolocation API.
	 *
	 * @since 1.0.0
	 * @return string ISO code or an empty string.
	 */
	public static function visitor_country() {
		$country = '';

		if ( is_user_logged_in() && current_user_can( 'manage_woocommerce' ) ) {
			$preview = strtoupper( (string) get_user_meta( get_current_user_id(), self::PREVIEW_META, true ) );
			$preview = preg_replace( '/[^A-Z]/', '', $preview );
			if ( is_string( $preview ) && 2 === strlen( $preview ) ) {
				$country = $preview;
			}
		}

		if ( '' === $country ) {
			$country = self::detect_country();
		}

		/**
		 * Filters the visitor country used to choose a bar.
		 *
		 * @since 1.0.0
		 *
		 * @param string $country Two-letter country code, or an empty string when the country is unknown.
		 */
		$filtered = apply_filters( 'codem_fsb_visitor_country', $country );
		$filtered = strtoupper( sanitize_text_field( (string) $filtered ) );
		$filtered = preg_replace( '/[^A-Z]/', '', $filtered );

		return is_string( $filtered ) ? $filtered : '';
	}

	/**
	 * Checks whether the bar is shown for this page and visitor.
	 *
	 * These rules only hide or show the bar. They do not change shipping
	 * rates or discounts.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $bar Bar array.
	 * @param array<int, string>   $contexts Page contexts.
	 * @param string               $country Visitor country.
	 * @return bool
	 */
	public static function matches( $bar, $contexts, $country ) {
		$settings = $bar['settings'];
		$country  = strtoupper( (string) $country );

		if ( 'home' === $settings['exclude_page'] && in_array( 'home', $contexts, true ) ) {
			return false;
		}

		if ( 'all' !== $settings['display_on'] && ! in_array( $settings['display_on'], $contexts, true ) ) {
			return false;
		}

		if ( 'specific' === $settings['country_mode'] ) {
			if ( ! preg_match( '/^[A-Z]{2}$/', $country ) || ! in_array( $country, $settings['countries'], true ) ) {
				return false;
			}
		}

		if ( 'tags' === $settings['customer_target'] && ! Codem_FSB_Customer::current_user_matches( $settings['customer_tags'] ) ) {
			return false;
		}

		return true;
	}

	/**
	 * First matching published bar.
	 *
	 * @since 1.0.0
	 * @param array<int, string> $contexts Page contexts.
	 * @param array<int, string> $positions Allowed positions.
	 * @return array<string, mixed>|null
	 */
	public static function select( $contexts, $positions ) {
		$country  = self::visitor_country();
		$selected = null;

		foreach ( Codem_FSB_Bar::published() as $bar ) {
			if ( ! in_array( $bar['settings']['position'], $positions, true ) ) {
				continue;
			}
			if ( ! self::matches( $bar, $contexts, $country ) ) {
				continue;
			}
			$selected = $bar;
			break;
		}

		/**
		 * Filters the bar chosen for this visitor.
		 *
		 * Return null to hide the bar.
		 *
		 * @since 1.0.0
		 *
		 * @param array<string, mixed>|null $selected Matching bar, or null when none matches.
		 * @param array<int, string>        $contexts Page contexts such as home, shop, product, or other.
		 * @param string                    $country  Visitor country.
		 */
		$filtered = apply_filters( 'codem_fsb_selected_bar', $selected, $contexts, $country );

		return is_array( $filtered ) ? $filtered : null;
	}

	/**
	 * Renders the block in the editor.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function is_block_editor_request() {
		if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
			return false;
		}

		if ( empty( $GLOBALS['wp']->query_vars['rest_route'] ) ) {
			return false;
		}

		$route = (string) $GLOBALS['wp']->query_vars['rest_route'];

		return false !== strpos( $route, '/wp/v2/block-renderer/codem/shipping-message-bar' );
	}

	/**
	 * Detect a country from WooCommerce or a host country header.
	 *
	 * Remote geolocation APIs are disabled. The third argument of
	 * WC_Geolocation::geolocate_ip() is the API fallback, and it is false.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private static function detect_country() {
		$supplied = self::supplied_shipping_country();
		if ( '' !== $supplied ) {
			return $supplied;
		}

		$default = get_option( 'woocommerce_default_customer_address', 'base' );

		if ( function_exists( 'WC' ) && WC()->customer && in_array( $default, array( 'geolocation', 'geolocation_ajax' ), true ) ) {
			$shipping = strtoupper( (string) WC()->customer->get_shipping_country() );
			if ( preg_match( '/^[A-Z]{2}$/', $shipping ) ) {
				return $shipping;
			}
		}

		if ( class_exists( 'WC_Geolocation' ) ) {
			$geo = WC_Geolocation::geolocate_ip( '', false, false );
			if ( ! empty( $geo['country'] ) && preg_match( '/^[A-Za-z]{2}$/', (string) $geo['country'] ) ) {
				return strtoupper( (string) $geo['country'] );
			}
		}

		return '';
	}

	/**
	 * Shipping country the shopper actually supplied.
	 *
	 * A store-base default is not used. A calculated shipping address or a saved customer address is used.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private static function supplied_shipping_country() {
		if ( ! function_exists( 'WC' ) || ! WC()->customer ) {
			return '';
		}

		$country = strtoupper( (string) WC()->customer->get_shipping_country() );
		if ( ! preg_match( '/^[A-Z]{2}$/', $country ) ) {
			return '';
		}

		if ( method_exists( WC()->customer, 'has_calculated_shipping' ) && WC()->customer->has_calculated_shipping() ) {
			return $country;
		}

		if ( is_user_logged_in() ) {
			$saved = strtoupper( (string) get_user_meta( get_current_user_id(), 'shipping_country', true ) );
			if ( preg_match( '/^[A-Z]{2}$/', $saved ) ) {
				return $saved;
			}
		}

		return '';
	}
}

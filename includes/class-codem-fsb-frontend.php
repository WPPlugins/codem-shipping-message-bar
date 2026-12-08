<?php
/**
 * Registers the storefront hooks.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the bar and refreshes it when the cart changes.
 *
 * @since 1.0.0
 */
class Codem_FSB_Frontend {

	/**
	 * Registers the hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_assets' ) );
		add_action( 'init', array( __CLASS__, 'register_shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_editor' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_root' ) );
		add_action( 'wc_ajax_codem_fsb_refresh', array( __CLASS__, 'refresh' ) );
		add_filter( 'safecss_filter_attr_allow_css', array( __CLASS__, 'allow_background_url' ), 10, 2 );
		add_filter( 'block_type_metadata', array( __CLASS__, 'block_version' ) );
	}

	/**
	 * Register shared assets.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style(
			'codem-fsb-frontend',
			CODEM_FSB_URL . 'assets/css/frontend.css',
			array(),
			CODEM_FSB_VERSION
		);

		wp_register_script(
			'codem-fsb-frontend',
			CODEM_FSB_URL . 'assets/js/frontend.js',
			array(),
			CODEM_FSB_VERSION,
			true
		);
	}

	/**
	 * Register the shortcode.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register_shortcode() {
		add_shortcode( 'codem_shipping_message_bar', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Register the block.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register_block() {
		$block = CODEM_FSB_PATH . 'blocks/shipping-message-bar';
		if ( ! file_exists( $block . '/block.json' ) ) {
			return;
		}

		register_block_type(
			$block,
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);

		if ( isset( $GLOBALS['wp_scripts'] ) && $GLOBALS['wp_scripts'] instanceof WP_Scripts ) {
			$editor_script = $GLOBALS['wp_scripts']->query( 'codem-shipping-message-bar-editor-script', 'registered' );
			if ( $editor_script ) {
				$editor_script->ver = CODEM_FSB_VERSION;
			}
		}
	}

	/**
	 * Keep the block version equal to the plugin version.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $metadata Block metadata.
	 * @return array<string, mixed>
	 */
	public static function block_version( $metadata ) {
		if ( isset( $metadata['name'] ) && 'codem/shipping-message-bar' === $metadata['name'] ) {
			$metadata['version'] = CODEM_FSB_VERSION;
		}

		return $metadata;
	}

	/**
	 * Allow a quoted background url() through wp_kses().
	 *
	 * @since 1.0.0
	 * @param bool   $allow Whether the CSS declaration is allowed.
	 * @param string $css CSS declaration.
	 * @return bool
	 */
	public static function allow_background_url( $allow, $css ) {
		if ( $allow || ! is_string( $css ) ) {
			return $allow;
		}

		return (bool) preg_match( '/url\(\s*["\']https?:\/\//i', $css );
	}

	/**
	 * Enqueue the storefront assets when this page shows a bar.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function enqueue() {
		if ( is_admin() || ! self::page_shows_bar() ) {
			return;
		}

		self::enqueue_frontend_assets();
	}

	/**
	 * Enqueue assets for a shortcode, block, or template placement.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function enqueue_frontend_assets() {
		if ( is_admin() || wp_script_is( 'codem-fsb-frontend', 'enqueued' ) ) {
			return;
		}

		wp_enqueue_style( 'codem-fsb-frontend' );
		wp_enqueue_script( 'codem-fsb-frontend' );

		/**
		 * Filters the request pattern that schedules a bar refresh.
		 *
		 * The default matches WooCommerce cart requests. A theme can add its own actions with this filter.
		 *
		 * @since 1.0.0
		 *
		 * @param string $pattern Regular expression body, without delimiters.
		 */
		$cart_pattern = (string) apply_filters(
			'codem_fsb_cart_request_pattern',
			'wc-ajax=|update_cart|get_refreshed_fragments|update_order_review|update_shipping_method|apply_coupon|remove_coupon|get_cart_totals|add-to-cart|remove_item'
		);

		wp_localize_script(
			'codem-fsb-frontend',
			'codemFsbFront',
			array(
				'ajaxUrl'        => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'codem_fsb_refresh' ) : '',
				'nonce'          => wp_create_nonce( 'codem_fsb_refresh' ),
				'contexts'       => implode( ',', Codem_FSB_Targeting::current_contexts() ),
				'cartPattern'    => $cart_pattern,
				'offsetSelector' => self::offset_selector(),
			)
		);

		/**
		 * Filters the desktop offset below the WordPress admin bar.
		 *
		 * @since 1.0.0
		 *
		 * @param string $offset CSS length.
		 */
		$desktop = self::offset_length( apply_filters( 'codem_fsb_admin_offset', '32px' ), '32px' );

		/**
		 * Filters the offset below the WordPress admin bar on screens of 600px and under.
		 *
		 * @since 1.0.0
		 *
		 * @param string $offset CSS length.
		 */
		$mobile = self::offset_length( apply_filters( 'codem_fsb_admin_offset_mobile', '46px' ), '46px' );
		wp_add_inline_style(
			'codem-fsb-frontend',
			':root{--codem-fsb-admin-offset:' . $desktop . ';--codem-fsb-admin-offset-mobile:' . $mobile . ';}@media (max-width:600px){body.admin-bar .codem-fsb-bar--top{top:var(--codem-fsb-sticky-offset, var(--codem-fsb-admin-offset-mobile,46px));}}'
		);
	}

	/**
	 * Checks whether the current page renders a bar.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function page_shows_bar() {
		if ( ! Codem_FSB_Bar::has_published() ) {
			return false;
		}

		if ( Codem_FSB_Bar::has_auto_bar() && Codem_FSB_Targeting::select( Codem_FSB_Targeting::current_contexts(), array( 'top', 'bottom' ) ) ) {
			return true;
		}

		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}

		return has_shortcode( $post->post_content, 'codem_shipping_message_bar' ) || has_block( 'codem/shipping-message-bar', $post );
	}

	/**
	 * CSS selector for a sticky header the top bar should sit under.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function offset_selector() {
		/**
		 * Filters the selector of a sticky header that covers the top bar.
		 *
		 * Return a CSS selector such as `.site-header`. An empty string leaves the bar at the top of the page.
		 *
		 * @since 1.0.0
		 *
		 * @param string $selector CSS selector.
		 */
		$selector = apply_filters( 'codem_fsb_offset_selector', '' );
		if ( ! is_string( $selector ) ) {
			return '';
		}

		$selector = trim( $selector );
		if ( '' === $selector || preg_match( '/[<>{};\\\\]/', $selector ) ) {
			return '';
		}

		return $selector;
	}

	/**
	 * Keep an offset value to a CSS length.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Filtered value.
	 * @param string $fallback Fallback length.
	 * @return string
	 */
	private static function offset_length( $value, $fallback ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( preg_match( '/^\d+(?:\.\d+)?(?:px|rem|em)$/', $value ) ) {
			return $value;
		}

		return $fallback;
	}

	/**
	 * Enqueues the editor preview styling.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function enqueue_editor() {
		wp_enqueue_style( 'codem-fsb-frontend' );

		$handles = array(
			'codem-shipping-message-bar-editor-script',
			'codem-fsb-block-editor',
		);

		foreach ( $handles as $handle ) {
			if ( wp_script_is( $handle, 'registered' ) ) {
				wp_localize_script(
					$handle,
					'codemFsbBlock',
					array(
						'bars' => Codem_FSB_Bar::editor_choices(),
					)
				);
			}
		}
	}

	/**
	 * Print the automatic bar.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function print_root() {
		if ( is_admin() || is_feed() || ! Codem_FSB_Bar::has_auto_bar() ) {
			return;
		}

		self::enqueue_frontend_assets();
		$html = Codem_FSB_Renderer::auto_markup( Codem_FSB_Targeting::current_contexts() );
		echo wp_kses( $html, Codem_FSB_Renderer::allowed_html() );
	}

	/**
	 * Renders the shortcode.
	 *
	 * @since 1.0.0
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'codem_shipping_message_bar'
		);

		self::enqueue_frontend_assets();

		$html = Codem_FSB_Renderer::manual_markup(
			absint( $atts['id'] ),
			Codem_FSB_Targeting::current_contexts(),
			false,
			false
		);

		return wp_kses( $html, Codem_FSB_Renderer::allowed_html() );
	}

	/**
	 * Block render callback.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$bar_id = isset( $attributes['barId'] ) ? absint( $attributes['barId'] ) : 0;
		$editor = Codem_FSB_Targeting::is_block_editor_request();
		if ( ! $editor ) {
			self::enqueue_frontend_assets();
		}
		$html = Codem_FSB_Renderer::manual_markup( $bar_id, Codem_FSB_Targeting::current_contexts(), $editor );

		if ( $editor && '' === trim( wp_strip_all_tags( $html ) ) ) {
			$html = '<div class="codem-fsb-editor-placeholder">' . esc_html__( 'Publish a shipping message bar and set its position to Manual, or choose a bar in the block settings.', 'codem-shipping-message-bar' ) . '</div>';
		}

		return wp_kses( $html, Codem_FSB_Renderer::allowed_html() );
	}

	/**
	 * Refresh bar HTML for the current cart.
	 *
	 * Read-only. A valid nonce is accepted. A same-site referrer is also
	 * accepted so a cached page with an expired nonce can still update.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function refresh() {
		// Nonce is checked inside refresh_allowed(). A same-site referrer is the fallback so a cached page with an expired nonce can still update its own cart bar.
		if ( ! self::refresh_allowed() ) {
			wp_send_json_error(
				array(
					'message' => __( 'The shipping message bar could not be refreshed.', 'codem-shipping-message-bar' ),
				),
				403
			);
		}

		self::keep_cart_session();
		Codem_FSB_Bar::calculate_on_this_request( true );

		$contexts = Codem_FSB_Targeting::sanitize_contexts(
			isset( $_POST['contexts'] ) ? sanitize_text_field( wp_unslash( $_POST['contexts'] ) ) : '' // phpcs:ignore WordPress.Security.NonceVerification.Missing -- refresh_allowed() already checked the nonce or the same-site referrer.
		);

		$manual_ids = array();
		$raw_ids    = isset( $_POST['manual_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['manual_ids'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- refresh_allowed() already checked the nonce or the same-site referrer.
		foreach ( explode( ',', $raw_ids ) as $piece ) {
			$id = absint( $piece );
			if ( $id ) {
				$manual_ids[] = $id;
			}
			if ( count( $manual_ids ) >= 10 ) {
				break;
			}
		}

		$manual = array();
		foreach ( $manual_ids as $id ) {
			$manual[ (string) $id ] = wp_kses(
				Codem_FSB_Renderer::manual_markup( $id, $contexts, false, true ),
				Codem_FSB_Renderer::allowed_html()
			);
		}

		$generic = '';
		if ( isset( $_POST['generic'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['generic'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- refresh_allowed() already checked the nonce or the same-site referrer.
			$generic = wp_kses(
				Codem_FSB_Renderer::manual_markup( 0, $contexts, false, true ),
				Codem_FSB_Renderer::allowed_html()
			);
		}

		wp_send_json_success(
			array(
				'auto'    => wp_kses(
					Codem_FSB_Renderer::auto_markup( $contexts ),
					Codem_FSB_Renderer::allowed_html()
				),
				'generic' => $generic,
				'manual'  => $manual,
			)
		);
	}

	/**
	 * Leave the WooCommerce cart session unchanged.
	 *
	 * The cart block saves quantity changes through the Store API. A refresh
	 * that loaded the previous cart must not write that cart back.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function keep_cart_session() {
		if ( function_exists( 'WC' ) && WC()->session ) {
			remove_action( 'shutdown', array( WC()->session, 'save_data' ), 20 );
		}
		remove_all_actions( 'woocommerce_after_calculate_totals', 1000 );
	}

	/**
	 * Checks whether this refresh request may read the cart bar.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function refresh_allowed() {
		$nonce_ok = check_ajax_referer( 'codem_fsb_refresh', 'nonce', false );
		if ( $nonce_ok ) {
			return true;
		}

		$referer = wp_get_raw_referer();
		if ( ! is_string( $referer ) || '' === $referer ) {
			return false;
		}

		$referer_host = wp_parse_url( $referer, PHP_URL_HOST );
		$site_host    = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! is_string( $referer_host ) || ! is_string( $site_host ) ) {
			return false;
		}

		return strtolower( $referer_host ) === strtolower( $site_host );
	}
}

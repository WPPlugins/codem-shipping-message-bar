<?php
/**
 * Adds the WooCommerce admin screen.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the settings screen under WooCommerce.
 *
 * @since 1.0.0
 */
class Codem_FSB_Admin {

	/**
	 * Form values to redisplay after a failed save.
	 *
	 * @since 1.0.0
	 * @var array<string, mixed>|null
	 */
	private static $form_state = null;

	/**
	 * Registers the hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( CODEM_FSB_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Registers the submenu.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Codem Shipping Message Bar', 'codem-shipping-message-bar' ),
			__( 'Codem Shipping Message Bar', 'codem-shipping-message-bar' ),
			'manage_woocommerce',
			'codem-shipping-message-bar',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Plugins screen link.
	 *
	 * @since 1.0.0
	 * @param array<int, string> $links Existing links.
	 * @return array<int, string>
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=codem-shipping-message-bar' );
		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'codem-shipping-message-bar' ) . '</a>'
		);

		return $links;
	}

	/**
	 * Enqueues assets for this screen only.
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix Current screen.
	 * @return void
	 */
	public static function enqueue( $hook_suffix ) {
		if ( 'woocommerce_page_codem-shipping-message-bar' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'codem-fsb-frontend',
			CODEM_FSB_URL . 'assets/css/frontend.css',
			array(),
			CODEM_FSB_VERSION
		);
		wp_enqueue_style(
			'codem-fsb-admin',
			CODEM_FSB_URL . 'assets/css/admin.css',
			array( 'codem-fsb-frontend' ),
			CODEM_FSB_VERSION
		);

		$action                = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$codem_fsb_script_deps = array();
		if ( 'edit' === $action || 'new' === $action ) {
			wp_enqueue_media();
			$codem_fsb_script_deps[] = 'media-editor';
		}

		wp_enqueue_script(
			'codem-fsb-admin',
			CODEM_FSB_URL . 'assets/js/admin.js',
			$codem_fsb_script_deps,
			CODEM_FSB_VERSION,
			true
		);

		if ( 'edit' !== $action && 'new' !== $action ) {
			return;
		}

		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
		$symbol   = $currency;
		if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$decoded = html_entity_decode( (string) get_woocommerce_currency_symbol( $currency ), ENT_QUOTES, 'UTF-8' );
			if ( '' !== $decoded ) {
				$symbol = $decoded;
			}
		}

		$preset_urls = array();
		foreach ( Codem_FSB_Bar::presets() as $key => $preset ) {
			$preset_urls[ $key ] = Codem_FSB_Bar::preset_url( $key );
		}

		wp_localize_script(
			'codem-fsb-admin',
			'codemFsbAdmin',
			array(
				'currency'          => $currency,
				'symbol'            => $symbol,
				'position'          => (string) get_option( 'woocommerce_currency_pos', 'left' ),
				'decimals'          => function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2,
				'decimalSeparator'  => function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.',
				'thousandSeparator' => function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',',
				'presets'           => $preset_urls,
				'mediaTitle'        => __( 'Choose a background image', 'codem-shipping-message-bar' ),
				'mediaButton'       => __( 'Use this image', 'codem-shipping-message-bar' ),
				'fonts'             => array_keys( Codem_FSB_Bar::fonts() ),
			)
		);
	}

	/**
	 * Save, trash, and preview-country requests.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function handle_actions() {
		self::handle_save();
		self::handle_trash();
		self::handle_duplicate();
		self::handle_restore();
		self::handle_status();
		self::handle_preview_country();
	}

	/**
	 * Bar fields from the edit form.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	private static function request_input() {
		$keys  = array(
			'bar_id',
			'bar_name',
			'goal_amount',
			'secondary_enabled',
			'secondary_goal_amount',
			'message_initial',
			'message_progress',
			'message_achieved',
			'message_secondary_progress',
			'message_secondary_achieved',
			'link_url',
			'link_new_tab',
			'position',
			'currency_code',
			'currency_display',
			'currency_position',
			'background_color',
			'text_color',
			'background_type',
			'background_preset',
			'background_image_id',
			'font_family',
			'font_size',
			'country_mode',
			'display_on',
			'exclude_page',
			'customer_target',
			'customer_tags',
			'priority',
			'codem_fsb_publish',
			'codem_fsb_draft',
		);
		$input = array();

		foreach ( $keys as $key ) {
			if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The form nonce is checked before this method runs.
				continue;
			}
			$value = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The form nonce is checked before this method runs, and the value is sanitized on the next line.
			if ( is_array( $value ) ) {
				$input[ $key ] = map_deep( $value, 'sanitize_text_field' );
			} else {
				$input[ $key ] = sanitize_textarea_field( $value );
			}
		}

		if ( isset( $_POST['countries'] ) && is_array( $_POST['countries'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The form nonce is checked before this method runs.
			$countries          = map_deep( wp_unslash( $_POST['countries'] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The form nonce is checked before this method runs, and map_deep sanitizes each country code.
			$input['countries'] = $countries;
		}

		return $input;
	}

	/**
	 * Save a bar.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function handle_save() {
		if ( empty( $_POST['codem_fsb_form'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked below when the form is present.
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		check_admin_referer( 'codem_fsb_save_bar' );

		$input    = self::request_input();
		$prepared = Codem_FSB_Bar::prepare_input( $input );
		$bar_id   = isset( $input['bar_id'] ) ? absint( $input['bar_id'] ) : 0;
		$status   = isset( $input['codem_fsb_publish'] ) ? 'publish' : 'draft';

		if ( ! empty( $prepared['errors'] ) ) {
			self::$form_state = array(
				'id'       => $bar_id,
				'name'     => $prepared['name'],
				'status'   => $status,
				'settings' => $prepared['settings'],
				'errors'   => $prepared['errors'],
			);
			return;
		}

		$result = Codem_FSB_Bar::save( $bar_id, $prepared['name'], $prepared['settings'], $status );
		if ( is_wp_error( $result ) ) {
			self::$form_state = array(
				'id'       => $bar_id,
				'name'     => $prepared['name'],
				'status'   => $status,
				'settings' => $prepared['settings'],
				'errors'   => array( $result->get_error_message() ),
			);
			return;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'codem-shipping-message-bar',
					'action'  => 'edit',
					'bar_id'  => $result,
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Trash a bar.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function handle_trash() {
		if ( empty( $_GET['codem_fsb_trash'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is checked below.
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$bar_id = absint( wp_unslash( $_GET['codem_fsb_trash'] ) );
		check_admin_referer( 'codem_fsb_trash_' . $bar_id );

		$trashed = Codem_FSB_Bar::trash( $bar_id );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'codem-shipping-message-bar',
					'trashed' => $trashed ? '1' : '0',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Copy a bar to a new draft.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function handle_duplicate() {
		if ( empty( $_GET['codem_fsb_duplicate'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is checked below.
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$bar_id = absint( wp_unslash( $_GET['codem_fsb_duplicate'] ) );
		check_admin_referer( 'codem_fsb_duplicate_' . $bar_id );

		$result = Codem_FSB_Bar::duplicate( $bar_id );
		if ( is_wp_error( $result ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'       => 'codem-shipping-message-bar',
						'duplicated' => '0',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'codem-shipping-message-bar',
					'action'  => 'edit',
					'bar_id'  => (int) $result,
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Restore a trashed bar as a draft.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function handle_restore() {
		if ( empty( $_GET['codem_fsb_restore'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is checked below.
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$bar_id = absint( wp_unslash( $_GET['codem_fsb_restore'] ) );
		check_admin_referer( 'codem_fsb_restore_' . $bar_id );
		$restored = Codem_FSB_Bar::restore( $bar_id );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => 'codem-shipping-message-bar',
					'restored' => $restored ? '1' : '0',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Publish a valid bar, or switch a published bar back to draft.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function handle_status() {
		if ( empty( $_GET['codem_fsb_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce is checked below.
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$bar_id = absint( wp_unslash( $_GET['codem_fsb_status'] ) );
		check_admin_referer( 'codem_fsb_status_' . $bar_id );
		$bar = Codem_FSB_Bar::get( $bar_id, true );
		if ( ! $bar ) {
			return;
		}

		$set = isset( $_GET['codem_fsb_set'] ) ? sanitize_key( wp_unslash( $_GET['codem_fsb_set'] ) ) : '';
		if ( 'draft' === $set ) {
			Codem_FSB_Bar::save( $bar_id, $bar['name'], $bar['settings'], 'draft' );
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'   => 'codem-shipping-message-bar',
						'status' => 'draft',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		if ( 'publish' !== $set ) {
			return;
		}

		$input             = $bar['settings'];
		$input['bar_name'] = $bar['name'];
		$prepared          = Codem_FSB_Bar::prepare_input( $input );
		if ( ! empty( $prepared['errors'] ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'         => 'codem-shipping-message-bar',
						'action'       => 'edit',
						'bar_id'       => $bar_id,
						'needs_review' => '1',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		Codem_FSB_Bar::save( $bar_id, $prepared['name'], $prepared['settings'], 'publish' );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'codem-shipping-message-bar',
					'status' => 'publish',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Save the admin-only country preview.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function handle_preview_country() {
		if ( empty( $_POST['codem_fsb_preview_country_form'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is checked below when the form is present.
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		check_admin_referer( 'codem_fsb_preview_country' );

		$country = isset( $_POST['codem_fsb_preview_country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['codem_fsb_preview_country'] ) ) ) : '';
		$known   = ( function_exists( 'WC' ) && WC()->countries ) ? WC()->countries->get_countries() : array();
		if ( '' !== $country && ! isset( $known[ $country ] ) ) {
			$country = '';
		}

		update_user_meta( get_current_user_id(), Codem_FSB_Targeting::PREVIEW_META, $country );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'codem-shipping-message-bar',
					'preview' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Routes the admin screen.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage shipping message bars.', 'codem-shipping-message-bar' ) );
		}

		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'edit' === $action || 'new' === $action ) {
			self::render_edit();
			return;
		}

		self::render_list();
	}

	/**
	 * Renders the bar list.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function render_list() {
		$view            = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'active'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view            = ( 'trash' === $view ) ? 'trash' : 'active';
		$bars            = ( 'trash' === $view ) ? Codem_FSB_Bar::trashed() : Codem_FSB_Bar::admin_list();
		$trashed         = isset( $_GET['trashed'] ) ? sanitize_text_field( wp_unslash( $_GET['trashed'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$restored        = isset( $_GET['restored'] ) ? sanitize_text_field( wp_unslash( $_GET['restored'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$duplicated      = isset( $_GET['duplicated'] ) ? sanitize_text_field( wp_unslash( $_GET['duplicated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$preview         = isset( $_GET['preview'] ) ? sanitize_text_field( wp_unslash( $_GET['preview'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status          = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$new_url         = admin_url( 'admin.php?page=codem-shipping-message-bar&action=new' );
		$countries       = ( function_exists( 'WC' ) && WC()->countries ) ? WC()->countries->get_countries() : array();
		$preview_country = strtoupper( (string) get_user_meta( get_current_user_id(), Codem_FSB_Targeting::PREVIEW_META, true ) );

		require CODEM_FSB_PATH . 'includes/views/list-bars.php';
	}

	/**
	 * Renders the add or edit screen.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function render_edit() {
		$bar_id = isset( $_GET['bar_id'] ) ? absint( wp_unslash( $_GET['bar_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$errors = array();
		$bar    = null;

		if ( self::$form_state ) {
			$bar    = self::$form_state;
			$errors = $bar['errors'];
		} elseif ( $bar_id ) {
			$bar = Codem_FSB_Bar::get( $bar_id, true );
			if ( ! $bar ) {
				echo '<div class="wrap"><div class="notice notice-error"><p>';
				echo esc_html__( 'That bar could not be found.', 'codem-shipping-message-bar' );
				echo '</p></div></div>';
				return;
			}
		} else {
			$bar = array(
				'id'       => 0,
				'name'     => '',
				'status'   => 'draft',
				'settings' => Codem_FSB_Bar::defaults(),
				'errors'   => array(),
			);
		}

		$updated      = isset( $_GET['updated'] ) ? sanitize_text_field( wp_unslash( $_GET['updated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$needs_review = isset( $_GET['needs_review'] ) ? sanitize_text_field( wp_unslash( $_GET['needs_review'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$countries    = ( function_exists( 'WC' ) && WC()->countries ) ? WC()->countries->get_countries() : array();
		$fonts        = Codem_FSB_Bar::fonts();
		$presets      = Codem_FSB_Bar::presets();
		$image_url    = '';
		if ( ! empty( $bar['settings']['background_image_id'] ) ) {
			$image_url = (string) wp_get_attachment_image_url( (int) $bar['settings']['background_image_id'], 'medium' );
		}

		require CODEM_FSB_PATH . 'includes/views/edit-bar.php';
	}
}

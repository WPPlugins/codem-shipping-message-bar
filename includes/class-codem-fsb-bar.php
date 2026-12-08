<?php
/**
 * Stores bar settings and formats amounts.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes one shipping message bar.
 *
 * Function summaries stay short. Public hooks are marked @since 1.0.0.
 */
class Codem_FSB_Bar {

	const META_KEY = '_codem_fsb_settings';

	/**
	 * Checks whether this request may recalculate the cart.
	 *
	 * @since 1.0.0
	 * @var bool
	 */
	private static $calculate_totals = false;

	/**
	 * Returns the default settings.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';

		return array(
			'goal_amount'                => 0.0,
			'secondary_enabled'          => 0,
			'secondary_goal_amount'      => 0.0,
			// translators: {goal} is a placeholder. Do not translate the text inside braces.
			'message_initial'            => __( 'Free shipping for orders above {goal}', 'codem-shipping-message-bar' ),
			// translators: {remaining} is a placeholder. Do not translate the text inside braces.
			'message_progress'           => __( 'Only {remaining} away from free shipping', 'codem-shipping-message-bar' ),
			'message_achieved'           => __( 'Congratulations, you got free shipping', 'codem-shipping-message-bar' ),
			// translators: {remaining} is a placeholder. Do not translate the text inside braces.
			'message_secondary_progress' => __( 'You unlocked the first shipping reward. Only {remaining} away from the next one', 'codem-shipping-message-bar' ),
			'message_secondary_achieved' => __( 'Congratulations, you unlocked both shipping rewards', 'codem-shipping-message-bar' ),
			'link_url'                   => '',
			'link_new_tab'               => 0,
			'position'                   => 'top',
			'currency_code'              => $currency,
			'currency_display'           => 'symbol',
			'currency_position'          => 'before',
			'background_color'           => '#1e3a5f',
			'text_color'                 => '#ffffff',
			'background_type'            => 'none',
			'background_preset'          => 'festive',
			'background_image_id'        => 0,
			'font_family'                => 'system',
			'font_size'                  => 16,
			'country_mode'               => 'all',
			'countries'                  => array(),
			'display_on'                 => 'all',
			'exclude_page'               => 'none',
			'customer_target'            => 'all',
			'customer_tags'              => '',
			'priority'                   => 10,
		);
	}

	/**
	 * Returns the web-safe fonts. No files are loaded from another site.
	 *
	 * The CSS classes hold the font stacks. This list is the admin labels and the allowed keys.
	 *
	 * @since 1.0.0
	 * @return array<string, array{label: string}>
	 */
	public static function fonts() {
		return array(
			'system'    => array(
				'label' => __( 'System UI', 'codem-shipping-message-bar' ),
			),
			'arial'     => array(
				'label' => 'Arial',
			),
			'georgia'   => array(
				'label' => 'Georgia',
			),
			'trebuchet' => array(
				'label' => 'Trebuchet MS',
			),
			'verdana'   => array(
				'label' => 'Verdana',
			),
			'tahoma'    => array(
				'label' => 'Tahoma',
			),
			'palatino'  => array(
				'label' => 'Palatino',
			),
			'courier'   => array(
				'label' => 'Courier New',
			),
		);
	}

	/**
	 * Returns the bundled background patterns.
	 *
	 * @since 1.0.0
	 * @return array<string, array{label: string, file: string}>
	 */
	public static function presets() {
		return array(
			'festive'  => array(
				'label' => __( 'Festive', 'codem-shipping-message-bar' ),
				'file'  => 'festive.svg',
			),
			'snow'     => array(
				'label' => __( 'Snow', 'codem-shipping-message-bar' ),
				'file'  => 'snow.svg',
			),
			'stars'    => array(
				'label' => __( 'Stars', 'codem-shipping-message-bar' ),
				'file'  => 'stars.svg',
			),
			'summer'   => array(
				'label' => __( 'Summer', 'codem-shipping-message-bar' ),
				'file'  => 'summer.svg',
			),
			'confetti' => array(
				'label' => __( 'Confetti', 'codem-shipping-message-bar' ),
				'file'  => 'confetti.svg',
			),
		);
	}

	/**
	 * Returns the preset image URL.
	 *
	 * @since 1.0.0
	 * @param string $key Preset key.
	 * @return string
	 */
	public static function preset_url( $key ) {
		$presets = self::presets();
		if ( ! isset( $presets[ $key ] ) ) {
			return '';
		}

		return CODEM_FSB_URL . 'assets/images/' . $presets[ $key ]['file'];
	}

	/**
	 * Build a bar array from a post.
	 *
	 * @since 1.0.0
	 * @param WP_Post $post Bar post.
	 * @return array<string, mixed>
	 */
	public static function from_post( $post ) {
		$stored = get_post_meta( $post->ID, self::META_KEY, true );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return array(
			'id'       => (int) $post->ID,
			'name'     => $post->post_title,
			'status'   => $post->post_status,
			'settings' => self::normalize( $stored ),
		);
	}

	/**
	 * Returns published bars, lowest priority number first.
	 *
	 * @since 1.0.0
	 * @return array<int, array<string, mixed>>
	 */
	public static function published() {
		return self::query( array( 'publish' ) );
	}

	/**
	 * Returns published and draft bars for the admin list.
	 *
	 * @since 1.0.0
	 * @return array<int, array<string, mixed>>
	 */
	public static function admin_list() {
		return self::query( array( 'publish', 'draft' ) );
	}

	/**
	 * Checks whether any published bar uses automatic placement.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function has_auto_bar() {
		foreach ( self::published() as $bar ) {
			if ( in_array( $bar['settings']['position'], array( 'top', 'bottom' ), true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Checks whether any bar is published.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function has_published() {
		$bars = self::published();

		return ! empty( $bars );
	}

	/**
	 * Returns the choices for the block inspector.
	 *
	 * @since 1.0.0
	 * @return array<int, array{id: int, name: string}>
	 */
	public static function editor_choices() {
		$choices = array();
		// Draft names stay on this screen for shop managers. Other editor users only see published bars.
		$bars = current_user_can( 'manage_woocommerce' ) ? self::admin_list() : self::published();
		foreach ( $bars as $bar ) {
			$choices[] = array(
				'id'   => (int) $bar['id'],
				'name' => $bar['name'] ? $bar['name'] : __( '(no name)', 'codem-shipping-message-bar' ),
			);
		}

		return $choices;
	}

	/**
	 * Load one bar by ID when it belongs to this plugin.
	 *
	 * @since 1.0.0
	 * @param int  $bar_id Bar ID.
	 * @param bool $allow_draft Include drafts.
	 * @return array<string, mixed>|null
	 */
	public static function get( $bar_id, $allow_draft = false ) {
		$post = get_post( absint( $bar_id ) );
		if ( ! $post instanceof WP_Post || CODEM_FSB_POST_TYPE !== $post->post_type ) {
			return null;
		}

		$allowed = $allow_draft ? array( 'publish', 'draft' ) : array( 'publish' );
		if ( ! in_array( $post->post_status, $allowed, true ) ) {
			return null;
		}

		return self::from_post( $post );
	}

	/**
	 * Validate a save request.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $input Raw request values.
	 * @return array{name: string, settings: array<string, mixed>, errors: array<int, string>}
	 */
	public static function prepare_input( $input ) {
		$defaults = self::defaults();
		$settings = self::normalize( self::collect_input( $input ) );
		$errors   = array();
		$name     = isset( $input['bar_name'] ) ? sanitize_text_field( $input['bar_name'] ) : '';
		$name     = self::trim_chars( $name, 120 );

		if ( '' === $name ) {
			$errors[] = __( 'Enter a name for the bar.', 'codem-shipping-message-bar' );
		}

		if ( $settings['secondary_enabled'] && $settings['secondary_goal_amount'] <= $settings['goal_amount'] ) {
			$errors[] = __( 'The secondary goal must be higher than the free shipping goal.', 'codem-shipping-message-bar' );
		}

		if ( 'specific' === $settings['country_mode'] && empty( $settings['countries'] ) ) {
			$errors[] = __( 'Choose at least one country, or show the bar in all countries.', 'codem-shipping-message-bar' );
		}

		if ( 'tags' === $settings['customer_target'] && '' === $settings['customer_tags'] ) {
			$errors[] = __( 'Enter at least one customer tag, or show the bar to all customers.', 'codem-shipping-message-bar' );
		}

		if ( 'home' === $settings['display_on'] && 'home' === $settings['exclude_page'] ) {
			$errors[] = __( 'This bar would never display. It is limited to the home page and also excludes the home page.', 'codem-shipping-message-bar' );
		}

		foreach ( $defaults as $key => $default ) {
			if ( ! isset( $settings[ $key ] ) ) {
				$settings[ $key ] = $default;
			}
		}

		return array(
			'name'     => $name,
			'settings' => $settings,
			'errors'   => $errors,
		);
	}

	/**
	 * Insert or update a bar.
	 *
	 * @since 1.0.0
	 * @param int                  $bar_id Existing ID or zero.
	 * @param string               $name Bar name.
	 * @param array<string, mixed> $settings Sanitized settings.
	 * @param string               $status publish or draft.
	 * @return int|WP_Error
	 */
	public static function save( $bar_id, $name, $settings, $status ) {
		$status   = 'publish' === $status ? 'publish' : 'draft';
		$settings = self::normalize( $settings );
		$postarr  = array(
			'post_type'   => CODEM_FSB_POST_TYPE,
			'post_title'  => $name,
			'post_status' => $status,
			'menu_order'  => (int) $settings['priority'],
		);

		if ( $bar_id > 0 ) {
			$existing = get_post( $bar_id );
			if ( ! $existing instanceof WP_Post || CODEM_FSB_POST_TYPE !== $existing->post_type ) {
				return new WP_Error( 'codem_fsb_missing', __( 'That bar could not be found.', 'codem-shipping-message-bar' ) );
			}
			$postarr['ID'] = $bar_id;
			$result        = wp_update_post( wp_slash( $postarr ), true );
		} else {
			$postarr['post_author'] = get_current_user_id();
			$result                 = wp_insert_post( wp_slash( $postarr ), true );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		update_post_meta( (int) $result, self::META_KEY, $settings );
		self::flush_cache();

		return (int) $result;
	}

	/**
	 * Move a bar to the trash.
	 *
	 * @since 1.0.0
	 * @param int $bar_id Bar ID.
	 * @return bool
	 */
	public static function trash( $bar_id ) {
		$post = get_post( absint( $bar_id ) );
		if ( ! $post instanceof WP_Post || CODEM_FSB_POST_TYPE !== $post->post_type ) {
			return false;
		}

		$trashed = wp_trash_post( $post->ID );
		self::flush_cache();

		return (bool) $trashed;
	}

	/**
	 * Copy a bar into a new draft.
	 *
	 * @since 1.0.0
	 * @param int $bar_id Bar ID.
	 * @return int|WP_Error
	 */
	public static function duplicate( $bar_id ) {
		$bar = self::get( $bar_id, true );
		if ( ! $bar ) {
			return new WP_Error( 'codem_fsb_missing', __( 'That bar could not be found.', 'codem-shipping-message-bar' ) );
		}

		$name = self::trim_chars( $bar['name'] . ' ' . __( '(copy)', 'codem-shipping-message-bar' ), 120 );

		return self::save( 0, $name, $bar['settings'], 'draft' );
	}

	/**
	 * Restore a trashed bar as a draft.
	 *
	 * @since 1.0.0
	 * @param int $bar_id Bar ID.
	 * @return bool
	 */
	public static function restore( $bar_id ) {
		$post = get_post( absint( $bar_id ) );
		if ( ! $post instanceof WP_Post || CODEM_FSB_POST_TYPE !== $post->post_type || 'trash' !== $post->post_status ) {
			return false;
		}

		$restored = wp_untrash_post( $post->ID );
		if ( ! $restored ) {
			return false;
		}

		wp_update_post(
			array(
				'ID'          => $post->ID,
				'post_status' => 'draft',
			)
		);
		self::flush_cache();

		return true;
	}

	/**
	 * Returns the trashed bars.
	 *
	 * @since 1.0.0
	 * @return array<int, array<string, mixed>>
	 */
	public static function trashed() {
		return self::query( array( 'trash' ) );
	}

	/**
	 * Allow the cart refresh to recalculate totals.
	 *
	 * Page views use the totals already stored in the session.
	 *
	 * @since 1.0.0
	 * @param bool $allow True on the cart-refresh request.
	 * @return void
	 */
	public static function calculate_on_this_request( $allow ) {
		self::$calculate_totals = (bool) $allow;
	}

	/**
	 * Cart total used for the goal, aligned with WooCommerce free shipping.
	 *
	 * @since 1.0.0
	 * @return float
	 */
	public static function qualifying_total() {
		$total = 0.0;

		if ( function_exists( 'WC' ) && WC()->cart && ! WC()->cart->is_empty() ) {
			$cart        = WC()->cart;
			$calculating = did_action( 'woocommerce_before_calculate_totals' ) > did_action( 'woocommerce_after_calculate_totals' );
			$displayed   = (float) $cart->get_displayed_subtotal();
			// Recalculate on the cart refresh, or when the session has not stored a subtotal yet. A zero subtotal on the first render is recalculated once. The call is skipped while WooCommerce is already inside calculate_totals().
			if ( ( self::$calculate_totals || $displayed <= 0 ) && ! $calculating && ! did_action( 'woocommerce_after_calculate_totals' ) ) {
				$cart->calculate_totals();
			}

			$total = (float) $cart->get_displayed_subtotal();
			if ( self::subtract_discounts() ) {
				$total = $total - (float) $cart->get_discount_total();
				if ( $cart->display_prices_including_tax() ) {
					$total = $total - (float) $cart->get_discount_tax();
				}
			}
			if ( $total < 0 ) {
				$total = 0.0;
			}

			$decimals = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;
			if ( class_exists( '\Automattic\WooCommerce\Utilities\NumberUtil' ) ) {
				$total = (float) \Automattic\WooCommerce\Utilities\NumberUtil::round( $total, $decimals );
			} else {
				$total = (float) round( $total, $decimals );
			}
		}

		/**
		 * Filters the cart total used to fill the bar message.
		 *
		 * The value follows the matching free-shipping method. Discounts are subtracted only when that method does not ignore discounts. Shipping rates are not changed.
		 *
		 * @since 1.0.0
		 *
		 * @param float $total Qualifying total.
		 */
		$total = apply_filters( 'codem_fsb_cart_total', $total );

		return (float) $total;
	}

	/**
	 * Checks whether the cart has no products.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function cart_is_empty() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return true;
		}

		return WC()->cart->is_empty();
	}

	/**
	 * Format an amount with the bar currency settings.
	 *
	 * @since 1.0.0
	 * @param float                $amount Amount.
	 * @param array<string, mixed> $settings Bar settings.
	 * @return string Plain text, not HTML.
	 */
	public static function format_amount( $amount, $settings ) {
		// The cart total is in the active WooCommerce currency. The same currency, separators, and symbol position are used here so a saved bar currency cannot relabel that amount.
		$decimals     = function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2;
		$decimal_sep  = function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.';
		$thousand_sep = function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',';
		$formatted    = number_format( (float) $amount, $decimals, $decimal_sep, $thousand_sep );

		if ( function_exists( 'get_woocommerce_currency' ) ) {
			$code = get_woocommerce_currency();
		} else {
			$code = isset( $settings['currency_code'] ) ? (string) $settings['currency_code'] : 'USD';
		}

		$symbol = $code;
		if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$decoded = html_entity_decode( (string) get_woocommerce_currency_symbol( $code ), ENT_QUOTES, 'UTF-8' );
			if ( '' !== $decoded ) {
				$symbol = $decoded;
			}
		}

		$position = get_option( 'woocommerce_currency_pos', 'left' );
		$position = is_string( $position ) ? $position : 'left';
		$space    = "\xc2\xa0";

		switch ( $position ) {
			case 'right':
				return $formatted . $symbol;
			case 'left_space':
				return $symbol . $space . $formatted;
			case 'right_space':
				return $formatted . $space . $symbol;
			default:
				return $symbol . $formatted;
		}
	}

	/**
	 * Goal amount, with a filter for currency switchers.
	 *
	 * The default is the amount saved on the bar.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $settings Bar settings.
	 * @param string               $which primary or secondary.
	 * @return float
	 */
	private static function goal_value( $settings, $which ) {
		$amount = ( 'secondary' === $which ) ? (float) $settings['secondary_goal_amount'] : (float) $settings['goal_amount'];

		/**
		 * Filters a goal before the bar compares it with the cart.
		 *
		 * Currency switchers can convert the stored goal. With no callback, the saved amount is used.
		 *
		 * @since 1.0.0
		 *
		 * @param float                $amount Saved goal.
		 * @param string               $which primary or secondary.
		 * @param array<string, mixed> $settings Bar settings.
		 */
		return (float) apply_filters( 'codem_fsb_goal_amount', $amount, $which, $settings );
	}

	/**
	 * Replace message tokens.
	 *
	 * @since 1.0.0
	 * @param string               $template Message template.
	 * @param array<string, mixed> $settings Bar settings.
	 * @param float                $total Qualifying cart total.
	 * @param string               $which primary or secondary.
	 * @return string
	 */
	public static function fill_message( $template, $settings, $total, $which ) {
		$goal                = self::goal_value( $settings, 'primary' );
		$secondary           = self::goal_value( $settings, 'secondary' );
		$primary_remaining   = max( 0, $goal - $total );
		$secondary_remaining = max( 0, $secondary - $total );

		if ( 'secondary' === $which ) {
			$active_goal      = $secondary;
			$active_remaining = $secondary_remaining;
		} else {
			$active_goal      = $goal;
			$active_remaining = $primary_remaining;
		}

		$replace = array(
			'{remaining}'           => self::format_amount( $active_remaining, $settings ),
			'{goal}'                => self::format_amount( $active_goal, $settings ),
			'{cart_total}'          => self::format_amount( $total, $settings ),
			'{primary_goal}'        => self::format_amount( $goal, $settings ),
			'{secondary_goal}'      => self::format_amount( $secondary, $settings ),
			'{primary_remaining}'   => self::format_amount( $primary_remaining, $settings ),
			'{secondary_remaining}' => self::format_amount( $secondary_remaining, $settings ),
		);

		return strtr( (string) $template, $replace );
	}

	/**
	 * Returns the current message stage.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $settings Bar settings.
	 * @param bool                 $is_empty Empty cart.
	 * @param float                $total Qualifying total.
	 * @return string
	 */
	public static function stage( $settings, $is_empty, $total ) {
		$goal      = self::goal_value( $settings, 'primary' );
		$secondary = self::goal_value( $settings, 'secondary' );
		$second_on = ! empty( $settings['secondary_enabled'] ) && $secondary > $goal;

		// A goal of 0 means shipping has no minimum, so the achieved message is used even when the cart is empty.
		if ( $is_empty ) {
			if ( $goal <= 0 ) {
				return $second_on ? 'secondary_achieved' : 'achieved';
			}
			return 'initial';
		}

		if ( self::free_shipping_coupon_applied() ) {
			$total = max( $total, $goal );
		}

		if ( $total < $goal ) {
			return 'progress';
		}

		if ( $second_on && $total < $secondary ) {
			return 'secondary_progress';
		}

		if ( $second_on ) {
			return 'secondary_achieved';
		}

		return 'achieved';
	}

	/**
	 * Returns the message template for a stage.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $settings Bar settings.
	 * @param string               $stage Stage key.
	 * @return string
	 */
	public static function template_for_stage( $settings, $stage ) {
		$map = array(
			'initial'            => 'message_initial',
			'progress'           => 'message_progress',
			'achieved'           => 'message_achieved',
			'secondary_progress' => 'message_secondary_progress',
			'secondary_achieved' => 'message_secondary_achieved',
		);

		$key  = isset( $map[ $stage ] ) ? $map[ $stage ] : 'message_initial';
		$text = isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
		// An empty saved message uses the current-language default. A merchant who keeps the default stores an empty value so the shopper's language is used.
		if ( '' === $text ) {
			$defaults = self::defaults();
			$text     = (string) $defaults[ $key ];
		}

		return $text;
	}

	/**
	 * Returns the progress percent toward the goal the current message is about.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $settings Bar settings.
	 * @param bool                 $is_empty Empty cart.
	 * @param float                $total Qualifying total.
	 * @return int
	 */
	public static function progress_percent( $settings, $is_empty, $total ) {
		$goal      = self::goal_value( $settings, 'primary' );
		$secondary = self::goal_value( $settings, 'secondary' );
		$stage     = self::stage( $settings, $is_empty, $total );
		// The fill uses the goal the current message is about.
		$target = ( 'secondary_progress' === $stage || 'secondary_achieved' === $stage ) ? $secondary : $goal;

		if ( $is_empty && $goal > 0 ) {
			return 0;
		}

		if ( 'achieved' === $stage || 'secondary_achieved' === $stage || $target <= 0 ) {
			return 100;
		}

		$percent = (int) round( ( $total / $target ) * 100 );

		return max( 0, min( 100, $percent ) );
	}

	/**
	 * Returns the inline style from sanitized settings.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $settings Bar settings.
	 * @return string
	 */
	public static function inline_style( $settings ) {
		$css = sprintf(
			'background-color:%1$s;color:%2$s;font-size:%3$dpx;',
			$settings['background_color'],
			$settings['text_color'],
			(int) $settings['font_size']
		);

		$image = self::background_url( $settings );
		if ( $image ) {
			$css .= 'background-image:url("' . esc_url_raw( $image ) . '");';
			if ( 'custom' === $settings['background_type'] ) {
				$css .= 'background-size:cover;background-position:center center;background-repeat:no-repeat;';
			} else {
				$css .= 'background-size:180px auto;background-position:center center;background-repeat:repeat;';
			}
		}

		return $css;
	}

	/**
	 * Returns the background image URL for the current style.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $settings Bar settings.
	 * @return string
	 */
	public static function background_url( $settings ) {
		if ( 'preset' === $settings['background_type'] ) {
			return self::preset_url( $settings['background_preset'] );
		}

		if ( 'custom' === $settings['background_type'] && ! empty( $settings['background_image_id'] ) ) {
			$url = wp_get_attachment_image_url( (int) $settings['background_image_id'], 'large' );
			return $url ? $url : '';
		}

		return '';
	}

	/**
	 * Clear the per-request cache.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function flush_cache() {
		self::query( array( 'publish' ), true );
		self::query( array( 'publish', 'draft' ), true );
		self::query( array( 'trash' ), true );

		/**
		 * Filters whether saving a bar clears the full-page cache.
		 *
		 * The default keeps the current behaviour and clears WP Rocket when it is active.
		 *
		 * @since 1.0.0
		 *
		 * @param bool $purge True to purge the page cache.
		 */
		$purge = apply_filters( 'codem_fsb_purge_page_cache', true );

		if ( $purge && function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( $purge && function_exists( 'rocket_clean_minify' ) ) {
			rocket_clean_minify();
		}

		/**
		 * Fires after a bar is saved or trashed and the request cache is cleared.
		 *
		 * @since 1.0.0
		 */
		do_action( 'codem_fsb_bars_changed' );
	}

	/**
	 * Merge stored values onto the allow-list.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $stored Stored settings.
	 * @return array<string, mixed>
	 */
	public static function normalize( $stored ) {
		$settings = self::defaults();
		$stored   = is_array( $stored ) ? $stored : array();

		$settings['goal_amount']                = self::amount( isset( $stored['goal_amount'] ) ? $stored['goal_amount'] : 0 );
		$settings['secondary_enabled']          = empty( $stored['secondary_enabled'] ) ? 0 : 1;
		$settings['secondary_goal_amount']      = self::amount( isset( $stored['secondary_goal_amount'] ) ? $stored['secondary_goal_amount'] : 0 );
		$settings['message_initial']            = self::stored_message( isset( $stored['message_initial'] ) ? $stored['message_initial'] : $settings['message_initial'], 'message_initial' );
		$settings['message_progress']           = self::stored_message( isset( $stored['message_progress'] ) ? $stored['message_progress'] : $settings['message_progress'], 'message_progress' );
		$settings['message_achieved']           = self::stored_message( isset( $stored['message_achieved'] ) ? $stored['message_achieved'] : $settings['message_achieved'], 'message_achieved' );
		$settings['message_secondary_progress'] = self::stored_message( isset( $stored['message_secondary_progress'] ) ? $stored['message_secondary_progress'] : $settings['message_secondary_progress'], 'message_secondary_progress' );
		$settings['message_secondary_achieved'] = self::stored_message( isset( $stored['message_secondary_achieved'] ) ? $stored['message_secondary_achieved'] : $settings['message_secondary_achieved'], 'message_secondary_achieved' );
		$settings['link_url']                   = isset( $stored['link_url'] ) ? esc_url_raw( (string) $stored['link_url'] ) : '';
		$settings['link_new_tab']               = empty( $stored['link_new_tab'] ) ? 0 : 1;
		$settings['position']                   = self::enum_value( isset( $stored['position'] ) ? $stored['position'] : '', array( 'top', 'bottom', 'manual' ), 'top' );
		$settings['currency_display']           = self::enum_value( isset( $stored['currency_display'] ) ? $stored['currency_display'] : '', array( 'symbol', 'code' ), 'symbol' );
		$settings['currency_position']          = self::enum_value( isset( $stored['currency_position'] ) ? $stored['currency_position'] : '', array( 'before', 'after' ), 'before' );
		$settings['background_color']           = self::color( isset( $stored['background_color'] ) ? $stored['background_color'] : '', '#1e3a5f' );
		$settings['text_color']                 = self::color( isset( $stored['text_color'] ) ? $stored['text_color'] : '', '#ffffff' );
		$settings['background_type']            = self::enum_value( isset( $stored['background_type'] ) ? $stored['background_type'] : '', array( 'none', 'preset', 'custom' ), 'none' );
		$settings['background_preset']          = self::enum_value( isset( $stored['background_preset'] ) ? $stored['background_preset'] : '', array_keys( self::presets() ), 'festive' );
		$settings['background_image_id']        = self::image_id( isset( $stored['background_image_id'] ) ? $stored['background_image_id'] : 0 );
		$settings['font_family']                = self::enum_value( isset( $stored['font_family'] ) ? $stored['font_family'] : '', array_keys( self::fonts() ), 'system' );
		$settings['font_size']                  = self::font_size( isset( $stored['font_size'] ) ? $stored['font_size'] : 16 );
		$settings['country_mode']               = self::enum_value( isset( $stored['country_mode'] ) ? $stored['country_mode'] : '', array( 'all', 'specific' ), 'all' );
		$settings['countries']                  = self::countries( isset( $stored['countries'] ) ? $stored['countries'] : array() );
		$settings['display_on']                 = self::enum_value( isset( $stored['display_on'] ) ? $stored['display_on'] : '', array( 'all', 'home', 'shop', 'product' ), 'all' );
		$settings['exclude_page']               = self::enum_value( isset( $stored['exclude_page'] ) ? $stored['exclude_page'] : '', array( 'none', 'home' ), 'none' );
		$settings['customer_target']            = self::enum_value( isset( $stored['customer_target'] ) ? $stored['customer_target'] : '', array( 'all', 'tags' ), 'all' );
		$settings['customer_tags']              = self::tags_string( isset( $stored['customer_tags'] ) ? $stored['customer_tags'] : '' );
		$settings['priority']                   = min( 9999, absint( isset( $stored['priority'] ) ? $stored['priority'] : 10 ) );
		$settings['currency_code']              = self::currency_code( isset( $stored['currency_code'] ) ? $stored['currency_code'] : '' );

		return $settings;
	}

	/**
	 * Queries the bars.
	 *
	 * @since 1.0.0
	 * @param array<int, string> $statuses Post statuses.
	 * @param bool               $reset Drop the cached result.
	 * @return array<int, array<string, mixed>>
	 */
	private static function query( $statuses, $reset = false ) {
		static $cache = array();
		$key          = implode( ',', $statuses );

		if ( $reset ) {
			unset( $cache[ $key ] );
			return array();
		}

		if ( isset( $cache[ $key ] ) ) {
			return $cache[ $key ];
		}

		$posts = get_posts(
			array(
				'post_type'              => CODEM_FSB_POST_TYPE,
				'post_status'            => $statuses,
				'posts_per_page'         => 100,
				'orderby'                => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		$bars = array();
		foreach ( $posts as $post ) {
			if ( $post instanceof WP_Post ) {
				$bars[] = self::from_post( $post );
			}
		}

		$cache[ $key ] = $bars;

		return $bars;
	}

	/**
	 * Pull known fields out of a request array.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $input Request values.
	 * @return array<string, mixed>
	 */
	private static function collect_input( $input ) {
		$countries = array();
		if ( isset( $input['countries'] ) && is_array( $input['countries'] ) ) {
			$countries = $input['countries'];
		}

		return array(
			'goal_amount'                => isset( $input['goal_amount'] ) ? $input['goal_amount'] : 0,
			'secondary_enabled'          => isset( $input['secondary_enabled'] ) ? $input['secondary_enabled'] : 0,
			'secondary_goal_amount'      => isset( $input['secondary_goal_amount'] ) ? $input['secondary_goal_amount'] : 0,
			'message_initial'            => isset( $input['message_initial'] ) ? $input['message_initial'] : '',
			'message_progress'           => isset( $input['message_progress'] ) ? $input['message_progress'] : '',
			'message_achieved'           => isset( $input['message_achieved'] ) ? $input['message_achieved'] : '',
			'message_secondary_progress' => isset( $input['message_secondary_progress'] ) ? $input['message_secondary_progress'] : '',
			'message_secondary_achieved' => isset( $input['message_secondary_achieved'] ) ? $input['message_secondary_achieved'] : '',
			'link_url'                   => isset( $input['link_url'] ) ? $input['link_url'] : '',
			'link_new_tab'               => isset( $input['link_new_tab'] ) ? $input['link_new_tab'] : 0,
			'position'                   => isset( $input['position'] ) ? $input['position'] : 'top',
			'currency_code'              => isset( $input['currency_code'] ) ? $input['currency_code'] : '',
			'currency_display'           => isset( $input['currency_display'] ) ? $input['currency_display'] : 'symbol',
			'currency_position'          => isset( $input['currency_position'] ) ? $input['currency_position'] : 'before',
			'background_color'           => isset( $input['background_color'] ) ? $input['background_color'] : '',
			'text_color'                 => isset( $input['text_color'] ) ? $input['text_color'] : '',
			'background_type'            => isset( $input['background_type'] ) ? $input['background_type'] : 'none',
			'background_preset'          => isset( $input['background_preset'] ) ? $input['background_preset'] : 'festive',
			'background_image_id'        => isset( $input['background_image_id'] ) ? $input['background_image_id'] : 0,
			'font_family'                => isset( $input['font_family'] ) ? $input['font_family'] : 'system',
			'font_size'                  => isset( $input['font_size'] ) ? $input['font_size'] : 16,
			'country_mode'               => isset( $input['country_mode'] ) ? $input['country_mode'] : 'all',
			'countries'                  => $countries,
			'display_on'                 => isset( $input['display_on'] ) ? $input['display_on'] : 'all',
			'exclude_page'               => isset( $input['exclude_page'] ) ? $input['exclude_page'] : 'none',
			'customer_target'            => isset( $input['customer_target'] ) ? $input['customer_target'] : 'all',
			'customer_tags'              => isset( $input['customer_tags'] ) ? $input['customer_tags'] : '',
			'priority'                   => isset( $input['priority'] ) ? $input['priority'] : 10,
		);
	}

	/**
	 * Returns a non-negative decimal.
	 *
	 * @since 1.0.0
	 * @param mixed $value Raw value.
	 * @return float
	 */
	private static function amount( $value ) {
		if ( function_exists( 'wc_format_decimal' ) ) {
			$value = wc_format_decimal( $value );
		} elseif ( is_string( $value ) ) {
			$value = str_replace( ',', '.', $value );
		}

		$amount = (float) $value;

		return $amount > 0 ? $amount : 0.0;
	}

	/**
	 * Save a default message as empty so it can be translated at render time.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Raw message.
	 * @param string $key Settings key.
	 * @return string
	 */
	private static function stored_message( $value, $key ) {
		$text     = self::message( $value );
		$defaults = self::defaults();
		if ( isset( $defaults[ $key ] ) && $text === (string) $defaults[ $key ] ) {
			return '';
		}

		return $text;
	}

	/**
	 * Checks whether the matching free-shipping method subtracts discounts.
	 *
	 * WooCommerce subtracts discounts only when ignore discounts is off.
	 * Shipping rates are not changed.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function subtract_discounts() {
		$method = self::zone_free_shipping();
		if ( ! $method || ! method_exists( $method, 'get_instance_option' ) ) {
			return true;
		}

		return 'yes' !== (string) $method->get_instance_option( 'ignore_discounts', 'no' );
	}

	/**
	 * Checks whether a free-shipping coupon already grants the first reward.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function free_shipping_coupon_applied() {
		$method   = self::zone_free_shipping();
		$requires = '';
		if ( $method && method_exists( $method, 'get_instance_option' ) ) {
			$requires = (string) $method->get_instance_option( 'requires', '' );
		}
		if ( ! in_array( $requires, array( 'coupon', 'either', 'both' ), true ) ) {
			return false;
		}
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! method_exists( WC()->cart, 'get_applied_coupons' ) ) {
			return false;
		}

		foreach ( WC()->cart->get_applied_coupons() as $code ) {
			$coupon = new WC_Coupon( $code );
			if ( $coupon->get_free_shipping() ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Enabled free-shipping method for the customer's shipping zone.
	 *
	 * @since 1.0.0
	 * @return object|null
	 */
	private static function zone_free_shipping() {
		static $found = null;
		static $done  = false;

		if ( $done ) {
			return $found;
		}
		$done = true;

		if ( ! function_exists( 'WC' ) || ! WC()->customer || ! class_exists( 'WC_Shipping_Zones' ) ) {
			return null;
		}

		$package = array(
			'destination' => array(
				'country'   => (string) WC()->customer->get_shipping_country(),
				'state'     => (string) WC()->customer->get_shipping_state(),
				'postcode'  => (string) WC()->customer->get_shipping_postcode(),
				'city'      => (string) WC()->customer->get_shipping_city(),
				'address'   => method_exists( WC()->customer, 'get_shipping_address_1' ) ? (string) WC()->customer->get_shipping_address_1() : '',
				'address_1' => method_exists( WC()->customer, 'get_shipping_address_1' ) ? (string) WC()->customer->get_shipping_address_1() : '',
				'address_2' => method_exists( WC()->customer, 'get_shipping_address_2' ) ? (string) WC()->customer->get_shipping_address_2() : '',
			),
		);
		$zone    = WC_Shipping_Zones::get_zone_matching_package( $package );
		if ( ! $zone || ! method_exists( $zone, 'get_shipping_methods' ) ) {
			return null;
		}

		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( is_object( $method ) && isset( $method->id ) && 'free_shipping' === $method->id ) {
				$found = $method;
				return $found;
			}
		}

		return null;
	}

	/**
	 * Warning when the chosen colors are hard to read.
	 *
	 * The colors are still saved. This does not block the merchant.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $settings Bar settings.
	 * @return string
	 */
	public static function contrast_notice( $settings ) {
		$ratio = self::contrast_ratio(
			isset( $settings['background_color'] ) ? (string) $settings['background_color'] : '',
			isset( $settings['text_color'] ) ? (string) $settings['text_color'] : ''
		);
		if ( $ratio >= 4.5 ) {
			return '';
		}

		return sprintf(
			/* translators: %s: contrast ratio, such as 2.4 */
			__( 'These colors may be hard to read. The contrast ratio is %s. A ratio of 4.5 or higher is easier to read. The colors are still saved.', 'codem-shipping-message-bar' ),
			number_format_i18n( $ratio, 1 )
		);
	}

	/**
	 * WCAG contrast ratio for two hex colors.
	 *
	 * @since 1.0.0
	 * @param string $background Background hex.
	 * @param string $text Text hex.
	 * @return float
	 */
	private static function contrast_ratio( $background, $text ) {
		$first   = self::relative_luminance( $background );
		$second  = self::relative_luminance( $text );
		$lighter = max( $first, $second );
		$darker  = min( $first, $second );

		return ( $lighter + 0.05 ) / ( $darker + 0.05 );
	}

	/**
	 * Relative luminance for a hex color.
	 *
	 * @since 1.0.0
	 * @param string $hex Hex color.
	 * @return float
	 */
	private static function relative_luminance( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return 0.0;
		}

		$channels = array(
			hexdec( substr( $hex, 0, 2 ) ) / 255,
			hexdec( substr( $hex, 2, 2 ) ) / 255,
			hexdec( substr( $hex, 4, 2 ) ) / 255,
		);
		$values   = array();
		foreach ( $channels as $channel ) {
			$values[] = $channel <= 0.03928 ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
		}

		return ( 0.2126 * $values[0] ) + ( 0.7152 * $values[1] ) + ( 0.0722 * $values[2] );
	}

	/**
	 * Returns a plain-text message.
	 *
	 * @since 1.0.0
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function message( $value ) {
		return self::trim_chars( sanitize_textarea_field( (string) $value ), 500 );
	}

	/**
	 * Trim a string to a character length.
	 *
	 * @since 1.0.0
	 * @param string $value Text.
	 * @param int    $length Maximum characters.
	 * @return string
	 */
	private static function trim_chars( $value, $length ) {
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, $length );
		}

		return substr( $value, 0, $length );
	}

	/**
	 * Returns an allow-list value.
	 *
	 * @since 1.0.0
	 * @param mixed              $value Raw value.
	 * @param array<int, string> $allowed Allowed values.
	 * @param string             $fallback Fallback.
	 * @return string
	 */
	private static function enum_value( $value, $allowed, $fallback ) {
		$value = sanitize_key( (string) $value );
		if ( in_array( $value, $allowed, true ) ) {
			return $value;
		}

		return $fallback;
	}

	/**
	 * Returns a hex color.
	 *
	 * @since 1.0.0
	 * @param mixed  $value Raw value.
	 * @param string $fallback Fallback color.
	 * @return string
	 */
	private static function color( $value, $fallback ) {
		$value = trim( (string) $value );
		if ( preg_match( '/^[0-9a-fA-F]{6}$/', $value ) ) {
			$value = '#' . $value;
		} elseif ( preg_match( '/^#([0-9a-fA-F]{3})$/', $value, $matches ) ) {
			$hex   = $matches[1];
			$value = '#' . $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		$color = sanitize_hex_color( $value );

		return $color ? $color : $fallback;
	}

	/**
	 * Returns an attachment ID when it is an image.
	 *
	 * @since 1.0.0
	 * @param mixed $value Raw value.
	 * @return int
	 */
	private static function image_id( $value ) {
		$id = absint( $value );
		if ( ! $id ) {
			return 0;
		}

		if ( ! wp_attachment_is_image( $id ) ) {
			return 0;
		}

		return $id;
	}

	/**
	 * Returns the font size in pixels.
	 *
	 * @since 1.0.0
	 * @param mixed $value Raw value.
	 * @return int
	 */
	private static function font_size( $value ) {
		$size = absint( $value );
		if ( $size < 12 ) {
			return 12;
		}
		if ( $size > 48 ) {
			return 48;
		}

		return $size;
	}

	/**
	 * Returns valid WooCommerce country codes.
	 *
	 * @since 1.0.0
	 * @param mixed $value Raw value.
	 * @return array<int, string>
	 */
	private static function countries( $value ) {
		if ( ! is_array( $value ) || ! function_exists( 'WC' ) || ! WC()->countries ) {
			return array();
		}

		$known = WC()->countries->get_countries();
		$clean = array();
		foreach ( $value as $code ) {
			$code = strtoupper( sanitize_text_field( (string) $code ) );
			if ( isset( $known[ $code ] ) ) {
				$clean[] = $code;
			}
		}

		return array_slice( array_values( array_unique( $clean ) ), 0, 300 );
	}

	/**
	 * Returns a valid currency code.
	 *
	 * @since 1.0.0
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function currency_code( $value ) {
		$code = strtoupper( sanitize_text_field( (string) $value ) );
		if ( function_exists( 'get_woocommerce_currencies' ) ) {
			$currencies = get_woocommerce_currencies();
			if ( isset( $currencies[ $code ] ) ) {
				return $code;
			}
		}

		return function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
	}

	/**
	 * Returns the comma-separated customer tags.
	 *
	 * @since 1.0.0
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function tags_string( $value ) {
		$tags  = Codem_FSB_Customer::parse_tags( sanitize_text_field( (string) $value ) );
		$tags  = array_slice( $tags, 0, 50 );
		$clean = array();
		foreach ( $tags as $tag ) {
			$clean[] = self::trim_chars( $tag, 40 );
		}

		return implode( ', ', array_filter( $clean ) );
	}
}

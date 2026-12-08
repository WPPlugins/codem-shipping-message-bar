<?php
/**
 * Builds the storefront markup.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the bar HTML. Callers run it through wp_kses().
 *
 * @since 1.0.0
 */
class Codem_FSB_Renderer {

	/**
	 * Returns the tags kept after wp_kses().
	 *
	 * @since 1.0.0
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed_html() {
		return array(
			'div'  => array(
				'class'               => true,
				'style'               => true,
				'role'                => true,
				'hidden'              => true,
				'aria-label'          => true,
				'aria-hidden'         => true,
				'data-bar-id'         => true,
				'data-codem-fsb-slot' => true,
			),
			'a'    => array(
				'id'          => true,
				'class'       => true,
				'href'        => true,
				'style'       => true,
				'target'      => true,
				'rel'         => true,
				'role'        => true,
				'aria-label'  => true,
				'data-bar-id' => true,
			),
			'p'    => array(
				'class'     => true,
				'aria-live' => true,
			),
			'span' => array(
				'class'          => true,
				'style'          => true,
				'role'           => true,
				'aria-hidden'    => true,
				'aria-valuemin'  => true,
				'aria-valuemax'  => true,
				'aria-valuenow'  => true,
				'aria-valuetext' => true,
			),
		);
	}

	/**
	 * Returns the automatic top or bottom bar.
	 *
	 * @since 1.0.0
	 * @param array<int, string> $contexts Page contexts.
	 * @return string
	 */
	public static function auto_markup( $contexts ) {
		$bar = Codem_FSB_Targeting::select( $contexts, array( 'top', 'bottom' ) );

		return self::wrap( 'auto', $bar, $bar ? $bar['settings']['position'] : 'top', 0 );
	}

	/**
	 * Returns the manual placement markup.
	 *
	 * @since 1.0.0
	 * @param int                $bar_id Bar ID, or zero to choose a manual bar.
	 * @param array<int, string> $contexts Page contexts.
	 * @param bool               $editor_preview Block editor preview.
	 * @param bool               $keep_slot Keep an empty element when nothing matches.
	 * @return string
	 */
	public static function manual_markup( $bar_id, $contexts, $editor_preview, $keep_slot = true ) {
		$bar = null;

		if ( $bar_id > 0 ) {
			$allow_draft = $editor_preview && current_user_can( 'manage_woocommerce' );
			$bar         = Codem_FSB_Bar::get( $bar_id, $allow_draft );
			if ( $bar && ! $editor_preview && ! Codem_FSB_Targeting::matches( $bar, $contexts, Codem_FSB_Targeting::visitor_country() ) ) {
				$bar = null;
			}
		} elseif ( $editor_preview ) {
			$candidates = current_user_can( 'manage_woocommerce' ) ? Codem_FSB_Bar::admin_list() : Codem_FSB_Bar::published();
			foreach ( $candidates as $candidate ) {
				if ( 'manual' === $candidate['settings']['position'] ) {
					$bar = $candidate;
					break;
				}
			}
		} else {
			$bar = Codem_FSB_Targeting::select( $contexts, array( 'manual' ) );
		}

		if ( ! $bar && ! $keep_slot ) {
			return '';
		}

		$slot = $bar_id > 0 ? 'manual' : 'generic';

		return self::wrap( $slot, $bar, 'embed', $bar_id );
	}

	/**
	 * Wrap a bar, or return an empty live region.
	 *
	 * @since 1.0.0
	 * @param string                    $slot auto, generic, or manual.
	 * @param array<string, mixed>|null $bar Bar array.
	 * @param string                    $placement top, bottom, or embed.
	 * @param int                       $requested_id Bar ID for a manual slot.
	 * @return string
	 */
	private static function wrap( $slot, $bar, $placement, $requested_id = 0 ) {
		$attributes  = ' class="codem-fsb-root codem-fsb-live" data-codem-fsb-slot="' . esc_attr( $slot ) . '"';
		$attributes .= $requested_id > 0 ? ' data-bar-id="' . esc_attr( (string) $requested_id ) . '"' : '';

		if ( ! $bar ) {
			return '<div' . $attributes . ' hidden></div>';
		}

		$inner = self::bar_html( $bar, $placement );
		$html  = '<div' . $attributes . '>' . $inner . '</div>';
		/**
		 * Filters the bar HTML before it is printed.
		 *
		 * The returned markup is passed through wp_kses() by the caller.
		 *
		 * @since 1.0.0
		 *
		 * @param string                    $html Bar markup.
		 * @param array<string, mixed>|null $bar  Bar array, or null when the slot is empty.
		 */
		$filtered = apply_filters( 'codem_fsb_markup', $html, $bar );

		return is_string( $filtered ) ? $filtered : $html;
	}

	/**
	 * Builds the visible bar.
	 *
	 * @since 1.0.0
	 * @param array<string, mixed> $bar Bar array.
	 * @param string               $placement top, bottom, or embed.
	 * @return string
	 */
	private static function bar_html( $bar, $placement ) {
		$settings = $bar['settings'];
		$is_empty = Codem_FSB_Bar::cart_is_empty();
		$total    = Codem_FSB_Bar::qualifying_total();
		$stage    = Codem_FSB_Bar::stage( $settings, $is_empty, $total );
		$which    = ( 'secondary_progress' === $stage || 'secondary_achieved' === $stage ) ? 'secondary' : 'primary';
		$message  = Codem_FSB_Bar::fill_message( Codem_FSB_Bar::template_for_stage( $settings, $stage ), $settings, $total, $which );
		$percent  = Codem_FSB_Bar::progress_percent( $settings, $is_empty, $total );
		$style    = Codem_FSB_Bar::inline_style( $settings );
		$classes  = array(
			'codem-fsb-bar',
			'codem-fsb-bar--' . $placement,
			'codem-fsb-font-' . $settings['font_family'],
		);

		if ( Codem_FSB_Bar::background_url( $settings ) ) {
			$classes[] = 'codem-fsb-bar--image';
		}

		$class_attr = implode( ' ', $classes );
		$tag        = 'div';
		$extra      = ' role="region" aria-label="' . esc_attr__( 'Free shipping progress', 'codem-shipping-message-bar' ) . '"';
		$url        = esc_url( $settings['link_url'] );

		$new_tab = '';
		if ( $url ) {
			$tag    = 'a';
			$extra .= ' href="' . $url . '"';
			if ( ! empty( $settings['link_new_tab'] ) ) {
				$extra  .= ' target="_blank" rel="noopener noreferrer"';
				$new_tab = '<span class="codem-fsb-screen-reader">' . esc_html__( '(opens in a new tab)', 'codem-shipping-message-bar' ) . '</span>';
			}
		}

		$html  = '<' . $tag . ' class="' . esc_attr( $class_attr ) . '" style="' . esc_attr( $style ) . '" data-bar-id="' . esc_attr( (string) $bar['id'] ) . '"' . $extra . '>';
		$html .= '<p class="codem-fsb-bar__message" aria-live="polite">' . esc_html( $message ) . $new_tab . '</p>';
		$html .= '<span class="codem-fsb-bar__track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) $percent ) . '" aria-valuetext="' . esc_attr( $message ) . '"><span class="codem-fsb-bar__fill" aria-hidden="true" style="width:' . esc_attr( (string) $percent ) . '%"></span></span>';
		$html .= '</' . $tag . '>';

		return $html;
	}
}

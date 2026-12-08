<?php
/**
 * Matches customer tags.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores merchant-assigned tags on the WordPress user.
 *
 * @since 1.0.0
 */
class Codem_FSB_Customer {

	const META_KEY = 'codem_fsb_customer_tags';

	/**
	 * Register profile fields.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'show_user_profile', array( __CLASS__, 'render_field' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'render_field' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_field' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_field' ) );
	}

	/**
	 * Splits a tag string.
	 *
	 * @since 1.0.0
	 * @param string $value Raw tags.
	 * @return array<int, string>
	 */
	public static function parse_tags( $value ) {
		$parts = preg_split( '/\s*,\s*/', strtolower( (string) $value ) );
		if ( ! is_array( $parts ) ) {
			return array();
		}

		$tags = array();
		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( '' !== $part ) {
				$tags[] = $part;
			}
		}

		return array_values( array_unique( $tags ) );
	}

	/**
	 * Checks whether the logged-in customer has any of the bar tags.
	 *
	 * @since 1.0.0
	 * @param string $bar_tags Comma-separated tags.
	 * @return bool
	 */
	public static function current_user_matches( $bar_tags ) {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return false;
		}

		$needed = self::parse_tags( $bar_tags );
		if ( empty( $needed ) ) {
			return false;
		}

		$have = self::parse_tags( (string) get_user_meta( $user_id, self::META_KEY, true ) );

		return (bool) array_intersect( $needed, $have );
	}

	/**
	 * Prints the profile field.
	 *
	 * @since 1.0.0
	 * @param WP_User $user User being edited.
	 * @return void
	 */
	public static function render_field( $user ) {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_user', $user->ID ) ) {
			return;
		}

		$value = (string) get_user_meta( $user->ID, self::META_KEY, true );
		?>
		<h2><?php echo esc_html__( 'Shipping message bar', 'codem-shipping-message-bar' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="codem_fsb_customer_tags"><?php echo esc_html__( 'Customer tags', 'codem-shipping-message-bar' ); ?></label>
				</th>
				<td>
					<input type="text" class="regular-text" name="codem_fsb_customer_tags" id="codem_fsb_customer_tags" value="<?php echo esc_attr( $value ); ?>" />
					<p class="description">
						<?php echo esc_html__( 'Comma-separated tags. A bar that targets customer tags is shown only when a logged-in customer has a matching tag. Guests never match. Tags do not change shipping rates.', 'codem-shipping-message-bar' ); ?>
					</p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save profile field when the profile form includes it.
	 *
	 * @since 1.0.0
	 * @param int $user_id User ID.
	 * @return void
	 */
	public static function save_field( $user_id ) {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		if ( ! isset( $_POST['codem_fsb_customer_tags'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The profile nonce is checked below when this field was submitted.
			return;
		}

		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'update-user_' . $user_id ) ) {
			return;
		}

		$raw   = sanitize_text_field( wp_unslash( $_POST['codem_fsb_customer_tags'] ) );
		$tags  = array_slice( self::parse_tags( $raw ), 0, 50 );
		$clean = array();
		foreach ( $tags as $tag ) {
			$clean[] = function_exists( 'mb_substr' ) ? mb_substr( $tag, 0, 40 ) : substr( $tag, 0, 40 );
		}

		update_user_meta( $user_id, self::META_KEY, implode( ', ', array_filter( $clean ) ) );
	}
}

<?php
/**
 * Renders the bar list.
 *
 * @package CodemFreeShippingBar
 * @since 1.0.0
 *
 * @var string                            $view             active or trash.
 * @var array<int, array<string, mixed>>  $bars             Bars for this view.
 * @var string                            $trashed          1, 0, or empty.
 * @var string                            $restored         1, 0, or empty.
 * @var string                            $duplicated       0 when a copy failed, otherwise empty.
 * @var string                            $preview          1 after the country preview is saved.
 * @var string                            $status           publish or draft after a status change.
 * @var string                            $new_url          Add-bar URL.
 * @var array<string, string>             $countries        WooCommerce country list.
 * @var string                            $preview_country  Shop-manager preview country.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$codem_fsb_positions = array(
	'top'    => __( 'Top', 'codem-shipping-message-bar' ),
	'bottom' => __( 'Bottom', 'codem-shipping-message-bar' ),
	'manual' => __( 'Manual', 'codem-shipping-message-bar' ),
);

$codem_fsb_displays = array(
	'all'     => __( 'All pages', 'codem-shipping-message-bar' ),
	'home'    => __( 'Home page', 'codem-shipping-message-bar' ),
	'shop'    => __( 'Shop and collections', 'codem-shipping-message-bar' ),
	'product' => __( 'Product pages', 'codem-shipping-message-bar' ),
);
?>
<div class="wrap">
	<h1 class="wp-heading-inline"><?php echo esc_html__( 'Codem Shipping Message Bar', 'codem-shipping-message-bar' ); ?></h1>
	<a href="<?php echo esc_url( $new_url ); ?>" class="page-title-action"><?php echo esc_html__( 'Add bar', 'codem-shipping-message-bar' ); ?></a>
	<hr class="wp-header-end" />

	<ul class="subsubsub">
		<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=codem-shipping-message-bar' ) ); ?>" <?php echo ( 'trash' !== $view ) ? 'class="current" aria-current="page"' : ''; ?>><?php echo esc_html__( 'All', 'codem-shipping-message-bar' ); ?></a> |</li>
		<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=codem-shipping-message-bar&view=trash' ) ); ?>" <?php echo ( 'trash' === $view ) ? 'class="current" aria-current="page"' : ''; ?>><?php echo esc_html__( 'Trash', 'codem-shipping-message-bar' ); ?></a></li>
	</ul>
	<br class="clear" />

	<?php if ( '1' === $trashed ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Bar moved to the trash.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php elseif ( '0' === $trashed ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html__( 'The bar could not be moved to the trash.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( '1' === $restored ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Bar restored as a draft.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php elseif ( '0' === $restored ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html__( 'The bar could not be restored.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( '0' === $duplicated ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html__( 'The bar could not be duplicated.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( '1' === $preview ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Country preview updated. It applies only to your account.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( 'publish' === $status ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Bar published.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( 'draft' === $status ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Bar switched to draft.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php endif; ?>

	<p><?php echo esc_html__( 'Create one bar for each country or audience. When more than one bar matches a visitor, the lowest priority number is used.', 'codem-shipping-message-bar' ); ?></p>

	<table class="widefat striped">
		<thead>
			<tr>
				<th scope="col"><?php echo esc_html__( 'Name', 'codem-shipping-message-bar' ); ?></th>
				<th scope="col"><?php echo esc_html__( 'Status', 'codem-shipping-message-bar' ); ?></th>
				<th scope="col"><?php echo esc_html__( 'Goal', 'codem-shipping-message-bar' ); ?></th>
				<th scope="col"><?php echo esc_html__( 'Countries', 'codem-shipping-message-bar' ); ?></th>
				<th scope="col"><?php echo esc_html__( 'Pages', 'codem-shipping-message-bar' ); ?></th>
				<th scope="col"><?php echo esc_html__( 'Position', 'codem-shipping-message-bar' ); ?></th>
				<th scope="col"><?php echo esc_html__( 'Priority', 'codem-shipping-message-bar' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $bars ) ) : ?>
				<tr>
					<td colspan="7"><?php echo esc_html__( 'No bars yet.', 'codem-shipping-message-bar' ); ?></td>
				</tr>
			<?php else : ?>
				<?php foreach ( $bars as $codem_fsb_bar ) : ?>
					<?php
					$codem_fsb_settings      = $codem_fsb_bar['settings'];
					$codem_fsb_edit          = add_query_arg(
						array(
							'page'   => 'codem-shipping-message-bar',
							'action' => 'edit',
							'bar_id' => $codem_fsb_bar['id'],
						),
						admin_url( 'admin.php' )
					);
					$codem_fsb_duplicate     = wp_nonce_url(
						add_query_arg(
							array(
								'page'                => 'codem-shipping-message-bar',
								'codem_fsb_duplicate' => $codem_fsb_bar['id'],
							),
							admin_url( 'admin.php' )
						),
						'codem_fsb_duplicate_' . $codem_fsb_bar['id']
					);
					$codem_fsb_restore       = wp_nonce_url(
						add_query_arg(
							array(
								'page'              => 'codem-shipping-message-bar',
								'codem_fsb_restore' => $codem_fsb_bar['id'],
							),
							admin_url( 'admin.php' )
						),
						'codem_fsb_restore_' . $codem_fsb_bar['id']
					);
					$codem_fsb_trash         = wp_nonce_url(
						add_query_arg(
							array(
								'page'            => 'codem-shipping-message-bar',
								'codem_fsb_trash' => $codem_fsb_bar['id'],
							),
							admin_url( 'admin.php' )
						),
						'codem_fsb_trash_' . $codem_fsb_bar['id']
					);
					$codem_fsb_status        = wp_nonce_url(
						add_query_arg(
							array(
								'page'             => 'codem-shipping-message-bar',
								'codem_fsb_status' => $codem_fsb_bar['id'],
								'codem_fsb_set'    => ( 'publish' === $codem_fsb_bar['status'] ) ? 'draft' : 'publish',
							),
							admin_url( 'admin.php' )
						),
						'codem_fsb_status_' . $codem_fsb_bar['id']
					);
					$codem_fsb_country_label = __( 'All countries', 'codem-shipping-message-bar' );
					if ( 'specific' === $codem_fsb_settings['country_mode'] ) {
						$codem_fsb_names = array();
						foreach ( $codem_fsb_settings['countries'] as $codem_fsb_code ) {
							$codem_fsb_names[] = isset( $countries[ $codem_fsb_code ] ) ? $countries[ $codem_fsb_code ] : $codem_fsb_code;
						}
						$codem_fsb_country_label = $codem_fsb_names ? implode( ', ', $codem_fsb_names ) : __( 'No country selected', 'codem-shipping-message-bar' );
					}
					if ( 'publish' === $codem_fsb_bar['status'] ) {
						$codem_fsb_status_label = __( 'Published', 'codem-shipping-message-bar' );
					} elseif ( 'trash' === $codem_fsb_bar['status'] ) {
						$codem_fsb_status_label = __( 'Trash', 'codem-shipping-message-bar' );
					} else {
						$codem_fsb_status_label = __( 'Draft', 'codem-shipping-message-bar' );
					}
					$codem_fsb_confirm = sprintf(
						/* translators: %s: bar name */
						__( 'Trash the bar "%s"?', 'codem-shipping-message-bar' ),
						$codem_fsb_bar['name']
					);
					?>
					<tr>
						<th scope="row">
							<strong><a href="<?php echo esc_url( $codem_fsb_edit ); ?>"><?php echo esc_html( $codem_fsb_bar['name'] ); ?></a></strong>
							<div class="row-actions">
								<?php if ( 'trash' === $view ) : ?>
									<span class="restore"><a href="<?php echo esc_url( $codem_fsb_restore ); ?>"><?php echo esc_html__( 'Restore', 'codem-shipping-message-bar' ); ?></a></span>
								<?php else : ?>
									<span class="edit"><a href="<?php echo esc_url( $codem_fsb_edit ); ?>"><?php echo esc_html__( 'Edit', 'codem-shipping-message-bar' ); ?></a> | </span>
									<span class="duplicate"><a href="<?php echo esc_url( $codem_fsb_duplicate ); ?>"><?php echo esc_html__( 'Duplicate', 'codem-shipping-message-bar' ); ?></a> | </span>
									<span class="status"><a href="<?php echo esc_url( $codem_fsb_status ); ?>"><?php echo 'publish' === $codem_fsb_bar['status'] ? esc_html__( 'Switch to draft', 'codem-shipping-message-bar' ) : esc_html__( 'Publish', 'codem-shipping-message-bar' ); ?></a> | </span>
									<span class="trash"><a class="codem-fsb-trash" href="<?php echo esc_url( $codem_fsb_trash ); ?>" data-confirm="<?php echo esc_attr( $codem_fsb_confirm ); ?>"><?php echo esc_html__( 'Trash', 'codem-shipping-message-bar' ); ?></a></span>
								<?php endif; ?>
							</div>
						</th>
						<td><?php echo esc_html( $codem_fsb_status_label ); ?></td>
						<td>
							<?php
							echo esc_html( Codem_FSB_Bar::format_amount( $codem_fsb_settings['goal_amount'], $codem_fsb_settings ) );
							if ( $codem_fsb_settings['secondary_enabled'] ) {
								echo '<br />';
								echo esc_html( Codem_FSB_Bar::format_amount( $codem_fsb_settings['secondary_goal_amount'], $codem_fsb_settings ) );
							}
							?>
						</td>
						<td><?php echo esc_html( $codem_fsb_country_label ); ?></td>
						<td><?php echo esc_html( isset( $codem_fsb_displays[ $codem_fsb_settings['display_on'] ] ) ? $codem_fsb_displays[ $codem_fsb_settings['display_on'] ] : $codem_fsb_settings['display_on'] ); ?></td>
						<td><?php echo esc_html( isset( $codem_fsb_positions[ $codem_fsb_settings['position'] ] ) ? $codem_fsb_positions[ $codem_fsb_settings['position'] ] : $codem_fsb_settings['position'] ); ?></td>
						<td><?php echo esc_html( (string) $codem_fsb_settings['priority'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=codem-shipping-message-bar' ) ); ?>" class="codem-fsb-preview-country">
		<?php wp_nonce_field( 'codem_fsb_preview_country' ); ?>
		<input type="hidden" name="codem_fsb_preview_country_form" value="1" />
		<h2><?php echo esc_html__( 'Preview the store as a country', 'codem-shipping-message-bar' ); ?></h2>
		<p class="description">
			<?php echo esc_html__( 'This changes which bar you see while you are logged in as a shop manager. Customers are not affected. Leave it on "Real visitor country" when you are done testing.', 'codem-shipping-message-bar' ); ?>
		</p>
		<label for="codem_fsb_preview_country" class="screen-reader-text"><?php echo esc_html__( 'Preview country', 'codem-shipping-message-bar' ); ?></label>
		<select name="codem_fsb_preview_country" id="codem_fsb_preview_country">
			<option value=""><?php echo esc_html__( 'Real visitor country', 'codem-shipping-message-bar' ); ?></option>
			<?php foreach ( $countries as $codem_fsb_code => $codem_fsb_name ) : ?>
				<option value="<?php echo esc_attr( $codem_fsb_code ); ?>" <?php selected( $preview_country, $codem_fsb_code ); ?>><?php echo esc_html( $codem_fsb_name . ' (' . $codem_fsb_code . ')' ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php submit_button( __( 'Save country preview', 'codem-shipping-message-bar' ), 'secondary', 'submit', false ); ?>
		<p class="description">
			<?php echo esc_html__( 'Country matching uses the country WooCommerce already knows. Set WooCommerce, Settings, General, Default customer location to Geolocate, or use a host that sends a country header. This plugin does not call a geolocation service. If the country cannot be determined, only bars set to all countries match.', 'codem-shipping-message-bar' ); ?>
		</p>
	</form>
</div>

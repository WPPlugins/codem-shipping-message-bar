<?php
/**
 * Renders the add and edit screen.
 *
 * @package CodemFreeShippingBar
 * @since 1.0.0
 *
 * @var array<string, mixed>              $bar          Bar being edited.
 * @var array<int, string>                $errors       Save errors.
 * @var string                            $updated      1 after a successful save.
 * @var string                            $needs_review 1 when publishing needs another look.
 * @var array<string, string>             $countries    WooCommerce country list.
 * @var array<string, array{label:string}> $fonts       Allowed font keys and labels.
 * @var array<string, array{label:string, file:string}> $presets Background patterns.
 * @var string                            $image_url    Chosen background image, or empty.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$codem_fsb_settings = $bar['settings'];
$codem_fsb_defaults = Codem_FSB_Bar::defaults();
$codem_fsb_messages = array();
foreach ( array( 'message_initial', 'message_progress', 'message_achieved', 'message_secondary_progress', 'message_secondary_achieved' ) as $codem_fsb_message_key ) {
	$codem_fsb_saved                              = isset( $codem_fsb_settings[ $codem_fsb_message_key ] ) ? (string) $codem_fsb_settings[ $codem_fsb_message_key ] : '';
	$codem_fsb_messages[ $codem_fsb_message_key ] = '' === $codem_fsb_saved ? (string) $codem_fsb_defaults[ $codem_fsb_message_key ] : $codem_fsb_saved;
}
$codem_fsb_goal                  = (float) $codem_fsb_settings['goal_amount'];
$codem_fsb_secondary             = (float) $codem_fsb_settings['secondary_goal_amount'];
$codem_fsb_progress_total        = $codem_fsb_goal > 0 ? $codem_fsb_goal * 0.75 : 0;
$codem_fsb_second_progress_total = ( $codem_fsb_secondary > $codem_fsb_goal ) ? ( $codem_fsb_goal + $codem_fsb_secondary ) / 2 : $codem_fsb_goal;
$codem_fsb_list_url              = admin_url( 'admin.php?page=codem-shipping-message-bar' );
$codem_fsb_form_url              = admin_url( 'admin.php?page=codem-shipping-message-bar&action=edit' );
if ( ! empty( $bar['id'] ) ) {
	$codem_fsb_form_url = add_query_arg( 'bar_id', (int) $bar['id'], $codem_fsb_form_url );
}
?>
<div class="wrap">
	<h1><?php echo $bar['id'] ? esc_html__( 'Edit shipping message bar', 'codem-shipping-message-bar' ) : esc_html__( 'Add shipping message bar', 'codem-shipping-message-bar' ); ?></h1>
	<p><a href="<?php echo esc_url( $codem_fsb_list_url ); ?>"><?php echo esc_html__( 'Back to all bars', 'codem-shipping-message-bar' ); ?></a></p>

	<?php if ( ! empty( $needs_review ) && '1' === $needs_review ) : ?>
		<div class="notice notice-warning"><p><?php echo esc_html__( 'Publishing was stopped because the goal, countries, or tags need attention. Save the bar from this screen.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php endif; ?>
	<?php if ( '1' === $updated ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Bar saved.', 'codem-shipping-message-bar' ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! empty( $errors ) ) : ?>
		<div class="notice notice-error" id="codem-fsb-errors" tabindex="-1">
			<?php foreach ( $errors as $codem_fsb_error ) : ?>
				<p><?php echo esc_html( $codem_fsb_error ); ?></p>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( $codem_fsb_form_url ); ?>" id="codem-fsb-form">
		<?php wp_nonce_field( 'codem_fsb_save_bar' ); ?>
		<input type="hidden" name="codem_fsb_form" value="1" />
		<input type="hidden" name="bar_id" value="<?php echo esc_attr( (string) $bar['id'] ); ?>" />

		<div class="codem-fsb-editor">
			<div class="codem-fsb-editor__main">
				<fieldset class="codem-fsb-panel">
					<legend><?php echo esc_html__( 'Content configuration', 'codem-shipping-message-bar' ); ?></legend>

					<p>
						<label for="codem-fsb-name"><strong><?php echo esc_html__( 'Name of the bar', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="text" class="regular-text" id="codem-fsb-name" name="bar_name" value="<?php echo esc_attr( $bar['name'] ); ?>" required />
						<span class="description"><?php echo esc_html__( 'Used to identify the bar in this screen. Shoppers do not see it.', 'codem-shipping-message-bar' ); ?></span>
					</p>

					<p>
						<label for="codem-fsb-goal"><strong><?php echo esc_html__( 'Free shipping goal', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="number" min="0" step="any" id="codem-fsb-goal" name="goal_amount" value="<?php echo esc_attr( (string) $codem_fsb_settings['goal_amount'] ); ?>" aria-describedby="codem-fsb-goal-help" />
						<span class="description" id="codem-fsb-goal-help"><?php echo esc_html__( 'Minimum order amount for the first reward. Use 0 when shipping has no minimum. The achieved message is shown.', 'codem-shipping-message-bar' ); ?></span>
					</p>

					<p>
						<label>
							<input type="checkbox" id="codem-fsb-secondary-enabled" name="secondary_enabled" value="1" <?php checked( ! empty( $codem_fsb_settings['secondary_enabled'] ) ); ?> />
							<?php echo esc_html__( 'Secondary goal', 'codem-shipping-message-bar' ); ?>
						</label><br />
						<span class="description"><?php echo esc_html__( 'Use a second amount for a better reward.', 'codem-shipping-message-bar' ); ?></span>
					</p>

					<p class="codem-fsb-secondary-field" data-show-when="secondary_enabled" data-show-value="1">
						<label for="codem-fsb-secondary-goal"><strong><?php echo esc_html__( 'Secondary goal amount', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="number" min="0" step="any" id="codem-fsb-secondary-goal" name="secondary_goal_amount" value="<?php echo esc_attr( (string) $codem_fsb_settings['secondary_goal_amount'] ); ?>" />
					</p>

					<p>
						<label for="codem-fsb-message-initial"><strong><?php echo esc_html__( 'Goal initial state message', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="text" class="large-text" id="codem-fsb-message-initial" name="message_initial" value="<?php echo esc_attr( $codem_fsb_messages['message_initial'] ); ?>" aria-describedby="codem-fsb-message-initial-help" />
						<?php /* translators: {goal} is a placeholder. Do not translate the text inside braces. */ ?>
						<span class="description" id="codem-fsb-message-initial-help"><?php echo esc_html__( 'Shown when the cart is empty. Example: Free shipping for orders above {goal}', 'codem-shipping-message-bar' ); ?></span>
					</p>

					<p>
						<label for="codem-fsb-message-progress"><strong><?php echo esc_html__( 'Goal in progress message', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="text" class="large-text" id="codem-fsb-message-progress" name="message_progress" value="<?php echo esc_attr( $codem_fsb_messages['message_progress'] ); ?>" aria-describedby="codem-fsb-message-progress-help" />
						<?php /* translators: {remaining} and {goal} are placeholders. Do not translate the text inside braces. */ ?>
						<span class="description" id="codem-fsb-message-progress-help"><?php echo esc_html__( 'Shown while the cart is below the goal. {remaining} is the goal minus the cart total. Example: Only {remaining} away from free shipping', 'codem-shipping-message-bar' ); ?></span>
					</p>

					<p>
						<label for="codem-fsb-message-achieved"><strong><?php echo esc_html__( 'Goal achieved message', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="text" class="large-text" id="codem-fsb-message-achieved" name="message_achieved" value="<?php echo esc_attr( $codem_fsb_messages['message_achieved'] ); ?>" />
						<span class="description"><?php echo esc_html__( 'Shown when the cart reaches the free shipping goal. Example: Congratulations, you got free shipping', 'codem-shipping-message-bar' ); ?></span>
					</p>

					<p class="codem-fsb-secondary-field" data-show-when="secondary_enabled" data-show-value="1">
						<label for="codem-fsb-message-secondary-progress"><strong><?php echo esc_html__( 'Secondary goal in progress message', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="text" class="large-text" id="codem-fsb-message-secondary-progress" name="message_secondary_progress" value="<?php echo esc_attr( $codem_fsb_messages['message_secondary_progress'] ); ?>" />
						<?php /* translators: {remaining} and {goal} are placeholders. Do not translate the text inside braces. */ ?>
						<span class="description"><?php echo esc_html__( 'Shown after the first goal is reached and before the second. Here {remaining} and {goal} use the secondary goal.', 'codem-shipping-message-bar' ); ?></span>
					</p>

					<p class="codem-fsb-secondary-field" data-show-when="secondary_enabled" data-show-value="1">
						<label for="codem-fsb-message-secondary-achieved"><strong><?php echo esc_html__( 'Secondary goal achieved message', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="text" class="large-text" id="codem-fsb-message-secondary-achieved" name="message_secondary_achieved" value="<?php echo esc_attr( $codem_fsb_messages['message_secondary_achieved'] ); ?>" />
					</p>

					<p class="description">
						<?php /* translators: The braced words are placeholders. Do not translate the text inside braces. */ ?>
						<?php echo esc_html__( 'You can also use {cart_total}, {primary_goal}, {secondary_goal}, {primary_remaining}, and {secondary_remaining}. Messages are plain text.', 'codem-shipping-message-bar' ); ?>
					</p>

					<p>
						<label for="codem-fsb-link"><strong><?php echo esc_html__( 'Link to the bar', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="url" class="large-text" id="codem-fsb-link" name="link_url" value="<?php echo esc_attr( $codem_fsb_settings['link_url'] ); ?>" placeholder="https://" />
						<span class="description"><?php echo esc_html__( 'Optional. The bar becomes a link. Leave it empty for a bar that is not clickable.', 'codem-shipping-message-bar' ); ?></span>
					</p>

					<p data-show-when="link_url" data-show-value="nonempty">
						<label>
							<input type="checkbox" name="link_new_tab" value="1" <?php checked( ! empty( $codem_fsb_settings['link_new_tab'] ) ); ?> />
							<?php echo esc_html__( 'Open the link in a new tab', 'codem-shipping-message-bar' ); ?>
						</label>
					</p>

					<fieldset>
						<legend><strong><?php echo esc_html__( 'Display position', 'codem-shipping-message-bar' ); ?></strong></legend>
						<label><input type="radio" name="position" value="top" <?php checked( $codem_fsb_settings['position'], 'top' ); ?> /> <?php echo esc_html__( 'Top bar', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="position" value="bottom" <?php checked( $codem_fsb_settings['position'], 'bottom' ); ?> /> <?php echo esc_html__( 'Bottom bar', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="position" value="manual" <?php checked( $codem_fsb_settings['position'], 'manual' ); ?> /> <?php echo esc_html__( 'Manual placement', 'codem-shipping-message-bar' ); ?></label>
						<p class="description codem-fsb-manual-help" data-show-when="position" data-show-value="manual">
							<?php echo esc_html__( 'Manual placement is not added to the page for you. Use the Shipping Message Bar block, the shortcode, or the template function.', 'codem-shipping-message-bar' ); ?>
							<?php if ( $bar['id'] ) : ?>
								<br />
								<code>[codem_shipping_message_bar id="<?php echo esc_html( (string) $bar['id'] ); ?>"]</code>
							<?php else : ?>
								<br />
								<code>[codem_shipping_message_bar]</code>
							<?php endif; ?>
						</p>
					</fieldset>

					<p>
						<label for="codem-fsb-priority"><strong><?php echo esc_html__( 'Priority', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="number" min="0" max="9999" step="1" id="codem-fsb-priority" name="priority" value="<?php echo esc_attr( (string) $codem_fsb_settings['priority'] ); ?>" />
						<span class="description"><?php echo esc_html__( 'When more than one bar matches, the lowest number is shown.', 'codem-shipping-message-bar' ); ?></span>
					</p>
				</fieldset>

				<fieldset class="codem-fsb-panel">
					<legend><?php echo esc_html__( 'Currency', 'codem-shipping-message-bar' ); ?></legend>
					<p class="description"><?php echo esc_html__( 'Amounts use the WooCommerce currency, so the bar matches the cart. Enter each goal in that currency. Change the currency in WooCommerce, Settings, General.', 'codem-shipping-message-bar' ); ?></p>
				</fieldset>

				<fieldset class="codem-fsb-panel">
					<legend><?php echo esc_html__( 'Style configuration', 'codem-shipping-message-bar' ); ?></legend>
					<?php $codem_fsb_contrast = Codem_FSB_Bar::contrast_notice( $codem_fsb_settings ); ?>
					<?php if ( '' !== $codem_fsb_contrast ) : ?>
						<p class="description"><?php echo esc_html( $codem_fsb_contrast ); ?></p>
					<?php endif; ?>
					<p>
						<label for="codem-fsb-bg-color"><strong><?php echo esc_html__( 'Background color', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="color" id="codem-fsb-bg-color" value="<?php echo esc_attr( $codem_fsb_settings['background_color'] ); ?>" />
						<label for="codem-fsb-bg-hex" class="screen-reader-text"><?php echo esc_html__( 'Background color hex', 'codem-shipping-message-bar' ); ?></label>
						<input type="text" class="codem-fsb-hex" id="codem-fsb-bg-hex" name="background_color" value="<?php echo esc_attr( $codem_fsb_settings['background_color'] ); ?>" maxlength="7" />
					</p>
					<p>
						<label for="codem-fsb-text-color"><strong><?php echo esc_html__( 'Text color', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="color" id="codem-fsb-text-color" value="<?php echo esc_attr( $codem_fsb_settings['text_color'] ); ?>" />
						<label for="codem-fsb-text-hex" class="screen-reader-text"><?php echo esc_html__( 'Text color hex', 'codem-shipping-message-bar' ); ?></label>
						<input type="text" class="codem-fsb-hex" id="codem-fsb-text-hex" name="text_color" value="<?php echo esc_attr( $codem_fsb_settings['text_color'] ); ?>" maxlength="7" />
					</p>

					<fieldset>
						<legend><strong><?php echo esc_html__( 'Background images', 'codem-shipping-message-bar' ); ?></strong></legend>
						<label><input type="radio" name="background_type" value="none" <?php checked( $codem_fsb_settings['background_type'], 'none' ); ?> /> <?php echo esc_html__( 'No image', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="background_type" value="preset" <?php checked( $codem_fsb_settings['background_type'], 'preset' ); ?> /> <?php echo esc_html__( 'Pre-defined image', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="background_type" value="custom" <?php checked( $codem_fsb_settings['background_type'], 'custom' ); ?> /> <?php echo esc_html__( 'Image from the media library', 'codem-shipping-message-bar' ); ?></label>
					</fieldset>

					<div class="codem-fsb-presets" data-show-when="background_type" data-show-value="preset">
						<?php foreach ( $presets as $codem_fsb_key => $codem_fsb_preset ) : ?>
							<label class="codem-fsb-preset">
								<input type="radio" name="background_preset" value="<?php echo esc_attr( $codem_fsb_key ); ?>" <?php checked( $codem_fsb_settings['background_preset'], $codem_fsb_key ); ?> />
								<span class="codem-fsb-preset__swatch" style="background-image:url('<?php echo esc_url( Codem_FSB_Bar::preset_url( $codem_fsb_key ) ); ?>')"></span>
								<span><?php echo esc_html( $codem_fsb_preset['label'] ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>

					<div class="codem-fsb-upload" data-show-when="background_type" data-show-value="custom">
						<input type="hidden" id="codem-fsb-image-id" name="background_image_id" value="<?php echo esc_attr( (string) $codem_fsb_settings['background_image_id'] ); ?>" />
						<button type="button" class="button" id="codem-fsb-image-choose"><?php echo esc_html__( 'Choose image', 'codem-shipping-message-bar' ); ?></button>
						<button type="button" class="button-link" id="codem-fsb-image-clear"><?php echo esc_html__( 'Remove image', 'codem-shipping-message-bar' ); ?></button>
						<img id="codem-fsb-image-preview" alt="" <?php echo $image_url ? 'src="' . esc_url( $image_url ) . '"' : 'hidden'; ?> />
					</div>

					<p>
						<label for="codem-fsb-font"><strong><?php echo esc_html__( 'Font', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<select id="codem-fsb-font" name="font_family">
							<?php foreach ( $fonts as $codem_fsb_key => $codem_fsb_font ) : ?>
								<option value="<?php echo esc_attr( $codem_fsb_key ); ?>" <?php selected( $codem_fsb_settings['font_family'], $codem_fsb_key ); ?>><?php echo esc_html( $codem_fsb_font['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<span class="description"><?php echo esc_html__( 'Only these fonts can be used. They are already on the visitor’s device, so the bar does not load a font from another site.', 'codem-shipping-message-bar' ); ?></span>
					</p>

					<p>
						<label for="codem-fsb-font-size"><strong><?php echo esc_html__( 'Font size', 'codem-shipping-message-bar' ); ?></strong></label><br />
						<input type="number" min="12" max="48" step="1" id="codem-fsb-font-size" name="font_size" value="<?php echo esc_attr( (string) $codem_fsb_settings['font_size'] ); ?>" />
						<span class="description"><?php echo esc_html__( 'Pixels. The bar stays readable on desktop, tablet, and mobile.', 'codem-shipping-message-bar' ); ?></span>
					</p>
				</fieldset>

				<fieldset class="codem-fsb-panel">
					<legend><?php echo esc_html__( 'Targeting configuration', 'codem-shipping-message-bar' ); ?></legend>
					<p class="description"><?php echo esc_html__( 'These rules decide where the bar is shown. If a shopper does not match, the bar stays hidden. Shipping rates and discounts are left to WooCommerce.', 'codem-shipping-message-bar' ); ?></p>

					<fieldset>
						<legend><strong><?php echo esc_html__( 'Display on page', 'codem-shipping-message-bar' ); ?></strong></legend>
						<label><input type="radio" name="display_on" value="all" <?php checked( $codem_fsb_settings['display_on'], 'all' ); ?> /> <?php echo esc_html__( 'All pages', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="display_on" value="home" <?php checked( $codem_fsb_settings['display_on'], 'home' ); ?> /> <?php echo esc_html__( 'Only the home page', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="display_on" value="shop" <?php checked( $codem_fsb_settings['display_on'], 'shop' ); ?> /> <?php echo esc_html__( 'Shop and collection pages', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="display_on" value="product" <?php checked( $codem_fsb_settings['display_on'], 'product' ); ?> /> <?php echo esc_html__( 'Product pages', 'codem-shipping-message-bar' ); ?></label>
					</fieldset>

					<fieldset data-show-when="display_on" data-show-value="all">
						<legend><strong><?php echo esc_html__( 'Exclude page', 'codem-shipping-message-bar' ); ?></strong></legend>
						<label><input type="radio" name="exclude_page" value="none" <?php checked( $codem_fsb_settings['exclude_page'], 'none' ); ?> /> <?php echo esc_html__( 'Do not exclude any page', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="exclude_page" value="home" <?php checked( $codem_fsb_settings['exclude_page'], 'home' ); ?> /> <?php echo esc_html__( 'Home page', 'codem-shipping-message-bar' ); ?></label>
					</fieldset>

					<fieldset>
						<legend><strong><?php echo esc_html__( 'Customer targeting', 'codem-shipping-message-bar' ); ?></strong></legend>
						<label><input type="radio" name="customer_target" value="all" <?php checked( $codem_fsb_settings['customer_target'], 'all' ); ?> /> <?php echo esc_html__( 'All customers', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="customer_target" value="tags" <?php checked( $codem_fsb_settings['customer_target'], 'tags' ); ?> /> <?php echo esc_html__( 'Customers with a matching tag', 'codem-shipping-message-bar' ); ?></label>
						<div data-show-when="customer_target" data-show-value="tags">
							<p>
								<label for="codem-fsb-tags" class="screen-reader-text"><?php echo esc_html__( 'Customer tags', 'codem-shipping-message-bar' ); ?></label>
								<input type="text" class="regular-text" id="codem-fsb-tags" name="customer_tags" value="<?php echo esc_attr( $codem_fsb_settings['customer_tags'] ); ?>" />
							</p>
							<p class="description"><?php echo esc_html__( 'Enter tags separated by commas. Add the same tags on a user’s profile, under Shipping message bar. Guests do not match, so they do not see the bar.', 'codem-shipping-message-bar' ); ?></p>
						</div>
					</fieldset>

					<fieldset>
						<legend><strong><?php echo esc_html__( 'Countries', 'codem-shipping-message-bar' ); ?></strong></legend>
						<label><input type="radio" name="country_mode" value="all" <?php checked( $codem_fsb_settings['country_mode'], 'all' ); ?> /> <?php echo esc_html__( 'All countries', 'codem-shipping-message-bar' ); ?></label><br />
						<label><input type="radio" name="country_mode" value="specific" <?php checked( $codem_fsb_settings['country_mode'], 'specific' ); ?> /> <?php echo esc_html__( 'Specific countries', 'codem-shipping-message-bar' ); ?></label>
						<div data-show-when="country_mode" data-show-value="specific">
							<p>
								<label for="codem-fsb-country-filter" class="screen-reader-text"><?php echo esc_html__( 'Filter countries', 'codem-shipping-message-bar' ); ?></label>
								<input type="search" id="codem-fsb-country-filter" placeholder="<?php echo esc_attr__( 'Filter countries', 'codem-shipping-message-bar' ); ?>" />
							</p>
							<label for="codem-fsb-countries" class="screen-reader-text"><?php echo esc_html__( 'Selected countries', 'codem-shipping-message-bar' ); ?></label>
							<select id="codem-fsb-countries" name="countries[]" multiple size="8" aria-describedby="codem-fsb-countries-help">
								<?php foreach ( $countries as $codem_fsb_code => $codem_fsb_name ) : ?>
									<option value="<?php echo esc_attr( $codem_fsb_code ); ?>" <?php selected( in_array( $codem_fsb_code, $codem_fsb_settings['countries'], true ) ); ?>><?php echo esc_html( $codem_fsb_name . ' (' . $codem_fsb_code . ')' ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description" id="codem-fsb-countries-help"><?php echo esc_html__( 'Hold Command or Ctrl to select more than one country. A visitor with an unknown country only matches bars set to all countries.', 'codem-shipping-message-bar' ); ?></p>
						</div>
					</fieldset>
				</fieldset>

				<p class="codem-fsb-actions">
					<?php submit_button( __( 'Save and publish', 'codem-shipping-message-bar' ), 'primary', 'codem_fsb_publish', false ); ?>
					<?php submit_button( __( 'Save as draft', 'codem-shipping-message-bar' ), 'secondary', 'codem_fsb_draft', false ); ?>
				</p>
			</div>

			<aside class="codem-fsb-preview-column">
				<div class="codem-fsb-panel">
					<h2><?php echo esc_html__( 'Preview', 'codem-shipping-message-bar' ); ?></h2>
					<p class="description"><?php echo esc_html__( 'Three stages, using a sample cart. The store uses the real cart total.', 'codem-shipping-message-bar' ); ?></p>

					<p class="codem-fsb-preview-label"><?php echo esc_html__( 'Goal initial state', 'codem-shipping-message-bar' ); ?></p>
					<div class="codem-fsb-bar codem-fsb-bar--preview codem-fsb-font-<?php echo esc_attr( $codem_fsb_settings['font_family'] ); ?>" data-preview="initial" style="<?php echo esc_attr( Codem_FSB_Bar::inline_style( $codem_fsb_settings ) ); ?>">
						<p class="codem-fsb-bar__message"><?php echo esc_html( Codem_FSB_Bar::fill_message( $codem_fsb_settings['message_initial'], $codem_fsb_settings, 0, 'primary' ) ); ?></p>
						<span class="codem-fsb-bar__track" aria-hidden="true"><span class="codem-fsb-bar__fill" style="width:0%"></span></span>
					</div>

					<p class="codem-fsb-preview-label"><?php echo esc_html__( 'Goal in progress', 'codem-shipping-message-bar' ); ?></p>
					<div class="codem-fsb-bar codem-fsb-bar--preview codem-fsb-font-<?php echo esc_attr( $codem_fsb_settings['font_family'] ); ?>" data-preview="progress" style="<?php echo esc_attr( Codem_FSB_Bar::inline_style( $codem_fsb_settings ) ); ?>">
						<p class="codem-fsb-bar__message"><?php echo esc_html( Codem_FSB_Bar::fill_message( $codem_fsb_settings['message_progress'], $codem_fsb_settings, $codem_fsb_progress_total, 'primary' ) ); ?></p>
						<span class="codem-fsb-bar__track" aria-hidden="true"><span class="codem-fsb-bar__fill" style="width:75%"></span></span>
					</div>

					<p class="codem-fsb-preview-label"><?php echo esc_html__( 'Goal achieved', 'codem-shipping-message-bar' ); ?></p>
					<div class="codem-fsb-bar codem-fsb-bar--preview codem-fsb-font-<?php echo esc_attr( $codem_fsb_settings['font_family'] ); ?>" data-preview="achieved" style="<?php echo esc_attr( Codem_FSB_Bar::inline_style( $codem_fsb_settings ) ); ?>">
						<p class="codem-fsb-bar__message"><?php echo esc_html( Codem_FSB_Bar::fill_message( $codem_fsb_settings['message_achieved'], $codem_fsb_settings, $codem_fsb_goal, 'primary' ) ); ?></p>
						<span class="codem-fsb-bar__track" aria-hidden="true"><span class="codem-fsb-bar__fill" style="width:100%"></span></span>
					</div>

					<div id="codem-fsb-secondary-preview" data-show-when="secondary_enabled" data-show-value="1" <?php echo empty( $codem_fsb_settings['secondary_enabled'] ) ? 'hidden' : ''; ?>>
						<p class="codem-fsb-preview-label"><?php echo esc_html__( 'Secondary goal in progress', 'codem-shipping-message-bar' ); ?></p>
						<div class="codem-fsb-bar codem-fsb-bar--preview codem-fsb-font-<?php echo esc_attr( $codem_fsb_settings['font_family'] ); ?>" data-preview="secondary-progress" style="<?php echo esc_attr( Codem_FSB_Bar::inline_style( $codem_fsb_settings ) ); ?>">
							<p class="codem-fsb-bar__message"><?php echo esc_html( Codem_FSB_Bar::fill_message( $codem_fsb_settings['message_secondary_progress'], $codem_fsb_settings, $codem_fsb_second_progress_total, 'secondary' ) ); ?></p>
							<span class="codem-fsb-bar__track" aria-hidden="true"><span class="codem-fsb-bar__fill" style="width:60%"></span></span>
						</div>

						<p class="codem-fsb-preview-label"><?php echo esc_html__( 'Secondary goal achieved', 'codem-shipping-message-bar' ); ?></p>
						<div class="codem-fsb-bar codem-fsb-bar--preview codem-fsb-font-<?php echo esc_attr( $codem_fsb_settings['font_family'] ); ?>" data-preview="secondary-achieved" style="<?php echo esc_attr( Codem_FSB_Bar::inline_style( $codem_fsb_settings ) ); ?>">
							<p class="codem-fsb-bar__message"><?php echo esc_html( Codem_FSB_Bar::fill_message( $codem_fsb_settings['message_secondary_achieved'], $codem_fsb_settings, $codem_fsb_secondary, 'secondary' ) ); ?></p>
							<span class="codem-fsb-bar__track" aria-hidden="true"><span class="codem-fsb-bar__fill" style="width:100%"></span></span>
						</div>
					</div>
				</div>
			</aside>
		</div>
	</form>
</div>

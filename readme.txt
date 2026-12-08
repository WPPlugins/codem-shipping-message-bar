=== Codem Shipping Message Bar ===
Contributors: codemdotcom, akshaykungiri
Tags: woocommerce, shipping, cart, ecommerce, marketing
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show shoppers how close they are to free shipping, with a second reward and country rules.

== Description ==

Codem Shipping Message Bar provides a message bar for a WooCommerce store. The message changes as the cart total grows, so shoppers can see what is left to unlock free shipping.

The bar has three stages:

* **Goal initial state.** Shown when the cart is empty. Example: Free shipping for orders above $100.
* **Goal in progress.** Shown while the cart is below the goal. The amount left is the goal minus the cart total. Example: Only $25 away from free shipping.
* **Goal achieved.** Shown when the cart reaches the goal. Example: Congratulations, you got free shipping.

A secondary goal can offer a second reward. Example: $50 unlocks free 2-day shipping, and $150 unlocks free overnight shipping.

You can publish more than one bar. Page, country, and customer tag rules decide which bar a visitor sees. If a shopper does not match, the bar stays hidden. The lowest priority number wins when more than one bar matches. The bar does not change shipping rates, free shipping, or discounts. Those stay in WooCommerce.

= Content =

* Name, used only in the admin
* Free shipping goal, or 0 when shipping has no minimum
* Optional secondary goal and its own in-progress and achieved messages
* Optional link, so the bar can be clicked
* Position: top of the screen, bottom of the screen, or manual placement

= Currency =

Amounts use the WooCommerce currency, including its symbol, position, and separators, so the bar matches the cart. Enter each goal in that currency. Change the currency in WooCommerce, Settings, General. A currency switcher can convert the saved goal with the `codem_fsb_goal_amount` filter.

= Style =

* Background color and text color, with a color picker or a hex code
* No image, a bundled pattern, or an image from the media library
* A short list of fonts that are already on the device
* Font size

The bundled patterns are Festive, Snow, Stars, Summer, and Confetti. They are original images included in the plugin and released under GPLv2 or later, the same licence as the plugin.

= Targeting =

* All pages, the home page only, shop and collection pages, or product pages
* Optional exclusion of the home page
* All customers, or logged-in customers whose tags match
* All countries, or selected countries

Customer tags are saved on the user profile, under Shipping message bar. Guests do not match a tag rule. A shopper who does not match does not see the bar.

= Preview =

The edit screen shows the initial, in-progress, and achieved bars before you publish. When the secondary goal is on, it also shows those two stages. The preview uses a sample cart. The store uses the real cart.

= Manual placement =

Set the position to Manual, then use any of these:

* Block: Shipping Message Bar
* Shortcode: `[codem_shipping_message_bar]`
* Shortcode for one bar: `[codem_shipping_message_bar id="123"]`
* Theme template: `echo codem_fsb_render_bar();` or `echo codem_fsb_render_bar( 123 );`

Top and bottom bars are added for you. A manual bar is shown only where you place it.

= Message tokens =

* `{remaining}` and `{goal}` follow the message you are editing
* `{cart_total}` is the qualifying cart total
* `{primary_goal}`, `{secondary_goal}`, `{primary_remaining}`, and `{secondary_remaining}` are always available

The qualifying total matches WooCommerce free shipping: the displayed subtotal, minus discounts when the free-shipping method does not ignore discounts. A free-shipping coupon that the method accepts shows the first reward as reached. Amounts are written with the WooCommerce currency. A currency switcher can convert the goal with the `codem_fsb_goal_amount` filter. Shipping rates are not changed.

= External services =

This plugin does not connect to Codem and does not load scripts, styles, fonts, or images from another site.

Country matching uses a shipping country the shopper has entered, or a shipping address saved on their account. Otherwise it reads the country WooCommerce already stored when Default customer location is set to Geolocate. It can also read a country header from the host, such as a CDN country header. The store's base country is not used on its own. Remote geolocation lookups are turned off in this plugin, so it does not request ipinfo.io, ip-api.com, or any other geolocation service.

If the country cannot be determined, only bars set to all countries are shown. Shop managers can preview one country from the bar list. That preview changes which bar they see, and it applies only to their own account.

A full-page cache can show the bar from the visitor who created the cached page. The script refreshes it when the visitor has a WooCommerce cart cookie. That refresh only reads the current visitor's cart. A valid nonce is accepted. When the nonce is missing, a request from this site is still accepted so a cached page can refresh its own bar.

Saving or trashing a bar clears the WP Rocket cache when WP Rocket is active. The `codem_fsb_purge_page_cache` filter can turn that purge off. The `codem_fsb_bars_changed` action fires either way, so another cache plugin can clear its own cache.

A sticky theme header can cover a top bar. Pass a CSS selector to the `codem_fsb_offset_selector` filter and the bar sits under that element. Example: `add_filter( 'codem_fsb_offset_selector', function () { return '.site-header'; } );`

== Installation ==

1. Upload the plugin zip in Plugins, Add New Plugin, Upload Plugin, and activate it. WooCommerce must be active. Tested with WordPress 7.1 and WooCommerce 11.3.
2. Open WooCommerce, Codem Shipping Message Bar, and add a bar.
3. Set the goal, messages, currency, style, and targeting.
4. Use the preview, then click Save and publish.
5. For a manual bar, add the Shipping Message Bar block or the `[codem_shipping_message_bar]` shortcode.

To target countries, set WooCommerce, Settings, General, Default customer location to Geolocate, or use a host that sends a visitor country header.

== Frequently Asked Questions ==

= Does this require WooCommerce? =

Yes. The bar reads the WooCommerce cart.

= Why is the amount different from the cart total I see? =

The bar uses the same figure WooCommerce uses for a free-shipping minimum: the displayed product subtotal. Coupon discounts are subtracted only when the free-shipping method does not ignore discounts. Shipping charges are not included.

= How do I show a different bar in another country? =

Create one bar per country and choose Specific countries. Give the bar you want first a lower priority number. A visitor outside those countries does not see that bar. Amounts follow the WooCommerce currency.

= How do customer tags work? =

Edit the user and enter tags under Shipping message bar. On the bar, choose Customers with a matching tag and enter the same tags, separated by commas. Guests, and customers without a matching tag, do not see that bar.

= Does the bar change the shipping charge? =

No. The bar only shows or hides a message. WooCommerce still decides shipping rates, free shipping, and discounts.

= Can I turn a bar off without deleting it? =

Yes. Save it as a draft. Drafts are not shown in the store.

= What happens to my bars if I delete the plugin? =

Deactivating keeps your bars. Deleting the plugin from the Plugins screen removes the bars and the customer tags added by this plugin.

= What personal data does the plugin store? =

Customer tags and a shop manager’s preview country are saved on the WordPress user. Both appear in Tools, Export Personal Data and Tools, Erase Personal Data. The bar itself does not store shopper orders or cart contents.

= Where is the version number? =

A release updates the plugin header and the `CODEM_FSB_VERSION` constant together, then runs `php bin/sync-version.php` to write that version into `blocks/shipping-message-bar/block.json`. While WordPress is loaded, the block metadata and `edit.asset.php` use `CODEM_FSB_VERSION`.

== Screenshots ==

1. The bar on the cart page, showing how much is left.
2. The bar settings, with a preview of each stage.
3. Colors, background images, and the page rules.

Icon files are icon-128x128.png and icon-256x256.png. Banner files are banner-772x250.jpg and banner-1544x500.jpg. All four sit in the WordPress.org assets directory and are not part of the plugin zip.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.

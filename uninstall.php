<?php
/**
 * Remove bars and customer tags when the plugin is deleted.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete bars and user meta on the current site.
 *
 * @since 1.0.0
 * @return void
 */
function codem_fsb_uninstall_site() {
	$codem_fsb_safety = 0;

	do {
		$codem_fsb_ids = get_posts(
			array(
				'post_type'      => 'codem_fsb_bar',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'trash', 'future', 'auto-draft', 'inherit' ),
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		$codem_fsb_found = count( $codem_fsb_ids );

		foreach ( $codem_fsb_ids as $codem_fsb_id ) {
			wp_delete_post( (int) $codem_fsb_id, true );
		}

		++$codem_fsb_safety;
	} while ( 100 === $codem_fsb_found && $codem_fsb_safety < 50 );

	delete_metadata( 'user', 0, 'codem_fsb_customer_tags', '', true );
	delete_metadata( 'user', 0, 'codem_fsb_preview_country', '', true );
}

if ( is_multisite() ) {
	$codem_fsb_sites = get_sites(
		array(
			'number' => 0,
			'fields' => 'ids',
		)
	);

	foreach ( $codem_fsb_sites as $codem_fsb_site_id ) {
		switch_to_blog( (int) $codem_fsb_site_id );
		codem_fsb_uninstall_site();
		restore_current_blog();
	}
} else {
	codem_fsb_uninstall_site();
}

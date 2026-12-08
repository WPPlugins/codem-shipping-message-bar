<?php
/**
 * Registers a private post type for bars.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the bar post type. It has no public URLs.
 *
 * @since 1.0.0
 */
class Codem_FSB_Post_Type {

	/**
	 * Registers the hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the post type.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function register() {
		register_post_type(
			CODEM_FSB_POST_TYPE,
			array(
				'labels'              => array(
				'name'          => __( 'Shipping Message Bars', 'codem-shipping-message-bar' ),
				'singular_name' => __( 'Shipping Message Bar', 'codem-shipping-message-bar' ),
			),
				'public'              => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => 'manage_woocommerce',
					'read_post'              => 'manage_woocommerce',
					'delete_post'            => 'manage_woocommerce',
					'edit_posts'             => 'manage_woocommerce',
					'edit_others_posts'      => 'manage_woocommerce',
					'delete_posts'           => 'manage_woocommerce',
					'publish_posts'          => 'manage_woocommerce',
					'read_private_posts'     => 'manage_woocommerce',
					'create_posts'           => 'manage_woocommerce',
					'delete_others_posts'    => 'manage_woocommerce',
					'edit_published_posts'   => 'manage_woocommerce',
					'delete_published_posts' => 'manage_woocommerce',
				),
			)
		);
	}
}

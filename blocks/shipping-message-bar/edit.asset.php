<?php
/**
 * Lists the editor script dependencies.
 *
 * @since 1.0.0
 * @package CodemFreeShippingBar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

return array(
	'dependencies' => array(
		'wp-blocks',
		'wp-element',
		'wp-block-editor',
		'wp-components',
		'wp-server-side-render',
		'wp-i18n',
	),
	'version'      => defined( 'CODEM_FSB_VERSION' ) ? CODEM_FSB_VERSION : '1.0.0',
);

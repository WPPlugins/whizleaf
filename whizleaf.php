<?php
/**
 * Plugin Name:       Whizleaf – Promotional Leaflets
 * Plugin URI:        https://www.whizleaf.com/
 * Description:       Turn your WooCommerce products into a printable promotional leaflet, a share page and social images. Pick products, click once, and they arrive in Whizleaf with names, prices, sale prices and photos.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Whiz Art Media Ltd
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       whizleaf
 * WC requires at least: 8.0
 * WC tested up to:   11.4
 *
 * @package Whizleaf
 */

defined( 'ABSPATH' ) || exit;

define( 'WHIZLEAF_VERSION', '1.0.0' );
define( 'WHIZLEAF_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-whizleaf-api.php';
require_once __DIR__ . '/includes/class-whizleaf-products.php';
require_once __DIR__ . '/includes/class-whizleaf-admin.php';

// Declare compatibility with WooCommerce's order tables (the plugin never touches orders).
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WHIZLEAF_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( class_exists( 'WooCommerce' ) ) {
			( new Whizleaf_Admin( new Whizleaf_Api() ) )->register();
		}
	}
);

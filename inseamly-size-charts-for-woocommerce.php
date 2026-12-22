<?php
/**
 * Plugin Name:          Inseamly Size Charts for WooCommerce
 * Description:          Size charts on your product pages, with cm/inch switch, US/UK/EU sizes and ready-made templates.
 * Version:              1.0.0
 * Requires at least:    6.5
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               IGLOMART LLC
 * Author URI:           https://www.iglomart.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          inseamly-size-charts-for-woocommerce
 * WC requires at least: 8.2
 * WC tested up to:      11.3
 *
 * @package Inseamly
 */

defined( 'ABSPATH' ) || exit;

define( 'INSEAMLY_VERSION', '1.0.0' );
define( 'INSEAMLY_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-inseamly-connection.php';
require_once __DIR__ . '/includes/class-inseamly-product.php';
require_once __DIR__ . '/includes/class-inseamly-storefront.php';
require_once __DIR__ . '/includes/class-inseamly-admin.php';

// We don't touch orders, the cart or the checkout, so every WooCommerce storage mode is fine.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', INSEAMLY_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', INSEAMLY_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		Inseamly_Product::init();
		Inseamly_Storefront::init();
		if ( is_admin() ) {
			Inseamly_Admin::init();
		}
	}
);

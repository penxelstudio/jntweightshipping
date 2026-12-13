<?php
/**
 * Plugin Name:          J&T Weight Shipping
 * Plugin URI:           https://penxelstudio.com/downloads/jnt-weight-shipping/
 * Description:          WooCommerce shipping by weight from a courier rate table, with one simple rule for anything heavier (e.g. RM2 per kg above 10kg). Ships with J&T Express Malaysia presets.
 * Version:              1.0.0
 * Requires at least:    6.5
 * Requires PHP:         8.1
 * Requires Plugins:     woocommerce
 * WC requires at least: 9.0
 * WC tested up to:      11.2
 * Author:               Penxel Studio
 * Author URI:           https://penxelstudio.com
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          jnt-weight-shipping
 * Domain Path:          /languages
 * Update URI:           https://penxelstudio.com/downloads/jnt-weight-shipping/
 *
 * Not an official J&T Express product. "J&T Express" is a trademark of its owner
 * and is used here only to describe the rates this plugin can be set up with.
 *
 * @package Penxel\JntWeightShipping
 */

defined( 'ABSPATH' ) || exit;

define( 'JNT_WEIGHT_SHIPPING_VERSION', '1.0.0' );
define( 'JNT_WEIGHT_SHIPPING_FILE', __FILE__ );
define( 'JNT_WEIGHT_SHIPPING_DIR', plugin_dir_path( __FILE__ ) );
define( 'JNT_WEIGHT_SHIPPING_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'JNT_WEIGHT_SHIPPING_UPDATE_URL' ) ) {
	define( 'JNT_WEIGHT_SHIPPING_UPDATE_URL', 'https://penxelstudio.com/downloads/jnt-weight-shipping/update.json' );
}

if ( ! is_readable( JNT_WEIGHT_SHIPPING_DIR . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'J&T Weight Shipping is missing its vendor folder. Please reinstall the plugin from the downloaded zip.', 'jnt-weight-shipping' );
			echo '</p></div>';
		}
	);
	return;
}

require JNT_WEIGHT_SHIPPING_DIR . 'vendor/autoload.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

\Penxel\JntWeightShipping\Plugin::boot();

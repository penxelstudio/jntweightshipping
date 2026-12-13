<?php
/**
 * Plugin wiring.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping;

use Penxel\JntWeightShipping\Admin\Assets;
use Penxel\JntWeightShipping\Admin\MissingWeightNotice;
use Penxel\JntWeightShipping\Admin\ParseEndpoint;

/**
 * Registers every hook in one place.
 */
final class Plugin {

	public const METHOD_ID   = 'jnt_weight_shipping';
	public const TEXT_DOMAIN = 'jnt-weight-shipping';

	/**
	 * Hook everything up. Safe to call once from the main plugin file.
	 */
	public static function boot(): void {
		add_action( 'init', array( self::class, 'loadTextdomain' ) );
		add_filter( 'woocommerce_shipping_methods', array( self::class, 'registerMethod' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( JNT_WEIGHT_SHIPPING_FILE ), array( self::class, 'actionLinks' ) );

		Updater::register( JNT_WEIGHT_SHIPPING_FILE, (string) JNT_WEIGHT_SHIPPING_UPDATE_URL );

		if ( is_admin() ) {
			Assets::register();
			ParseEndpoint::register();
			MissingWeightNotice::register();
		}
	}

	/**
	 * Load bundled translations (ms_MY ships with the plugin).
	 */
	public static function loadTextdomain(): void {
		load_plugin_textdomain( self::TEXT_DOMAIN, false, dirname( plugin_basename( JNT_WEIGHT_SHIPPING_FILE ) ) . '/languages' );
	}

	/**
	 * Add the method to WooCommerce.
	 *
	 * @param array<string, string|object> $methods Registered methods.
	 * @return array<string, string|object>
	 */
	public static function registerMethod( array $methods ): array {
		$methods[ self::METHOD_ID ] = ShippingMethod::class;
		return $methods;
	}

	/**
	 * "Shipping zones" link on the Plugins screen.
	 *
	 * @param array<string, string> $links Existing links.
	 * @return array<string, string>
	 */
	public static function actionLinks( array $links ): array {
		$url = admin_url( 'admin.php?page=wc-settings&tab=shipping' );

		return array_merge(
			array( 'settings' => '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Shipping zones', 'jnt-weight-shipping' ) . '</a>' ),
			$links
		);
	}
}

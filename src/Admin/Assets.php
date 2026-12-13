<?php
/**
 * Admin script and style loading.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Admin;

use Penxel\JntWeightShipping\Plugin;
use WC_Shipping_Zones;

/**
 * Loads the editor only on this method's own settings screen.
 */
final class Assets {

	/**
	 * Register hooks.
	 */
	public static function register(): void {
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Enqueue on WooCommerce → Settings → Shipping → (zone) → J&T Weight Shipping.
	 */
	public static function enqueue(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
		$page        = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$instance_id = isset( $_GET['instance_id'] ) ? absint( $_GET['instance_id'] ) : 0;
		// phpcs:enable

		if ( 'wc-settings' !== $page || 'shipping' !== $tab || 0 === $instance_id ) {
			return;
		}

		$method = WC_Shipping_Zones::get_shipping_method( $instance_id );
		if ( ! $method || Plugin::METHOD_ID !== $method->id ) {
			return;
		}

		$version = JNT_WEIGHT_SHIPPING_VERSION;
		$base    = JNT_WEIGHT_SHIPPING_URL . 'assets/';

		wp_enqueue_style( 'jnt-weight-shipping-admin', $base . 'css/admin.css', array(), $version );
		wp_enqueue_script( 'jnt-weight-shipping-calculator', $base . 'js/calculator.js', array(), $version, true );
		wp_enqueue_script( 'jnt-weight-shipping-editor', $base . 'js/editor.js', array( 'jnt-weight-shipping-calculator' ), $version, true );
	}
}

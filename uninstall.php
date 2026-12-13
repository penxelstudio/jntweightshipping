<?php
/**
 * Remove plugin data on uninstall (not on deactivate).
 *
 * Shipping zone method rows belong to WooCommerce; WooCommerce removes them when
 * the zone method is deleted. Here we remove what this plugin itself stored.
 *
 * @package Penxel\JntWeightShipping
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// Instance settings: woocommerce_jnt_weight_shipping_{instance_id}_settings.
$jnt_ws_options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( 'woocommerce_jnt_weight_shipping_' ) . '%' . $wpdb->esc_like( '_settings' )
	)
);
foreach ( $jnt_ws_options as $jnt_ws_option ) {
	delete_option( $jnt_ws_option );
}

// Zone methods of this type would otherwise point at a class that no longer exists.
$wpdb->delete( $wpdb->prefix . 'woocommerce_shipping_zone_methods', array( 'method_id' => 'jnt_weight_shipping' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

delete_transient( 'jnt_weight_shipping_missing_weight_count' );
delete_metadata( 'user', 0, 'jnt_weight_shipping_dismissed_missing_weight', '', true );

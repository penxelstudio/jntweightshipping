<?php
/**
 * Dev bench setup: five J&T zones, test products, kg weight unit.
 *
 * Idempotent; safe to re-run. Never ships (see .distignore).
 *
 *     wp eval-file bin/dev-setup.php        (run from the WordPress root)
 *
 * @package Penxel\JntWeightShipping
 */

defined( 'ABSPATH' ) || exit;

use Penxel\JntWeightShipping\Admin\Presets;
use Penxel\JntWeightShipping\Plugin;

update_option( 'woocommerce_weight_unit', 'kg' );
WP_CLI::log( 'Weight unit: kg' );

// Test products: the weights from ROADMAP.md Phase 0.
$jnt_ws_products = array(
	'JNT Test 0.3kg' => '0.3',
	'JNT Test 1.2kg' => '1.2',
	'JNT Test 4.8kg' => '4.8',
	'JNT Test 9.9kg' => '9.9',
	'JNT Test 25kg'  => '25',
);
foreach ( $jnt_ws_products as $name => $weight ) {
	$existing = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'any',
			'title'       => $name,
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	$product  = $existing ? wc_get_product( $existing[0] ) : new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_status( 'publish' );
	$product->set_regular_price( '10' );
	$product->set_weight( $weight );
	$product->save();
	WP_CLI::log( sprintf( 'Product #%d %s (%s kg)', $product->get_id(), $name, $weight ) );
}

/**
 * Find or create a zone with the given locations and our method using a preset.
 *
 * @param string                                   $name      Zone name.
 * @param list<array{code: string, type: string}> $locations Zone locations.
 * @param string                                   $preset    Preset ID.
 * @param int                                      $order     Zone order.
 */
$jnt_ws_zone = static function ( string $name, array $locations, string $preset, int $order ): void {
	$zone = null;
	foreach ( WC_Shipping_Zones::get_zones() as $data ) {
		if ( $data['zone_name'] === $name ) {
			$zone = new WC_Shipping_Zone( $data['id'] );
		}
	}
	$zone = $zone ?? new WC_Shipping_Zone();
	$zone->set_zone_name( $name );
	$zone->set_zone_order( $order );
	$zone->set_locations( $locations );
	$zone->save();

	$method = null;
	foreach ( $zone->get_shipping_methods() as $candidate ) {
		if ( Plugin::METHOD_ID === $candidate->id ) {
			$method = $candidate;
		}
	}
	if ( ! $method ) {
		$instance_id = $zone->add_shipping_method( Plugin::METHOD_ID );
		$method      = WC_Shipping_Zones::get_shipping_method( $instance_id );
	}

	$presets = Presets::all();
	update_option(
		$method->get_instance_option_key(),
		array(
			'title'               => 'J&T Express',
			'tax_status'          => 'taxable',
			'rate_table'          => (string) wp_json_encode( $presets[ $preset ]['table'] ),
			'default_item_weight' => '',
			'packaging_weight'    => '',
			'max_weight'          => '',
		)
	);

	WP_CLI::log( sprintf( 'Zone #%d %s → method #%d (%s)', $zone->get_id(), $name, $method->instance_id, $preset ) );
};

// Specific zones first; the country-wide zone last catches the rest of Peninsular Malaysia.
$jnt_ws_klang_valley = array();
foreach ( array( '40000...48300', '50000...60000', '62000...62988', '63000...64000', '68000...68100' ) as $range ) {
	$jnt_ws_klang_valley[] = array(
		'code' => $range,
		'type' => 'postcode',
	);
}
$jnt_ws_klang_valley[] = array(
	'code' => 'MY',
	'type' => 'country',
);

$jnt_ws_zone( 'Klang Valley', $jnt_ws_klang_valley, 'jnt_2025_10_klang_valley', 0 );
$jnt_ws_zone(
	'Langkawi & Pangkor',
	array(
		array(
			'code' => '07000...07999',
			'type' => 'postcode',
		),
		array(
			'code' => '32300',
			'type' => 'postcode',
		),
		array(
			'code' => 'MY',
			'type' => 'country',
		),
	),
	'jnt_2025_10_remote',
	1
);
$jnt_ws_zone(
	'Sabah & Labuan',
	array(
		array(
			'code' => 'MY:SBH',
			'type' => 'state',
		),
		array(
			'code' => 'MY:LBN',
			'type' => 'state',
		),
	),
	'jnt_2025_10_east_malaysia',
	2
);
$jnt_ws_zone(
	'Sarawak',
	array(
		array(
			'code' => 'MY:SWK',
			'type' => 'state',
		),
	),
	'jnt_2025_10_east_malaysia',
	3
);
$jnt_ws_zone(
	'Malaysia',
	array(
		array(
			'code' => 'MY',
			'type' => 'country',
		),
	),
	'jnt_2025_10_peninsular',
	4
);

WC_Cache_Helper::get_transient_version( 'shipping', true );
WP_CLI::success( 'Dev bench ready.' );

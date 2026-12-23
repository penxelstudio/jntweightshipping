<?php
/**
 * Integration tests against a real WordPress + WooCommerce (the wptester bench).
 *
 * Needs bin/dev-setup.php to have run first. From the WordPress root:
 *
 *     wp eval-file <plugin>/bin/dev-setup.php
 *     wp eval-file <plugin>/tests/Integration/run.php
 *
 * Exits non-zero on the first failing group, so it can gate a release.
 *
 * @package Penxel\JntWeightShipping
 */

defined( 'ABSPATH' ) || exit;

use Penxel\JntWeightShipping\Plugin;
use Penxel\JntWeightShipping\ShippingMethod;

$jnt_ws_failures = 0;
$jnt_ws_passes   = 0;

/**
 * Assert equality and log.
 *
 * @param mixed  $expected Expected.
 * @param mixed  $actual   Actual.
 * @param string $label    Description.
 */
$jnt_ws_assert = static function ( $expected, $actual, string $label ) use ( &$jnt_ws_failures, &$jnt_ws_passes ): void {
	if ( $expected === $actual ) {
		++$jnt_ws_passes;
		WP_CLI::log( "  ✓ {$label}" );
		return;
	}
	++$jnt_ws_failures;
	WP_CLI::warning( "✗ {$label}: expected " . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
};

/**
 * Product ID by exact title.
 *
 * @param string $title Title.
 */
$jnt_ws_product = static function ( string $title ): WC_Product {
	$ids = get_posts(
		array(
			'post_type'   => 'product',
			'title'       => $title,
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( ! $ids ) {
		WP_CLI::error( "Missing product '{$title}'. Run bin/dev-setup.php first." );
	}
	return wc_get_product( $ids[0] );
};

/**
 * Build a cart-like package.
 *
 * @param array<string, int> $lines    Product title => quantity.
 * @param string             $state    WooCommerce state code.
 * @param string             $postcode Postcode.
 * @return array<string, mixed>
 */
$jnt_ws_package = static function ( array $lines, string $state, string $postcode ) use ( $jnt_ws_product ): array {
	$contents = array();
	foreach ( $lines as $title => $qty ) {
		$product              = $jnt_ws_product( $title );
		$contents[ uniqid() ] = array(
			'data'       => $product,
			'quantity'   => $qty,
			'line_total' => 10 * $qty,
		);
	}
	return array(
		'contents'        => $contents,
		'contents_cost'   => 0,
		'applied_coupons' => array(),
		'destination'     => array(
			'country'  => 'MY',
			'state'    => $state,
			'postcode' => $postcode,
			'city'     => '',
			'address'  => '',
		),
	);
};

/**
 * Price a package through zone matching, as checkout does.
 *
 * @param array<string, mixed> $package Package.
 * @return array{zone: string, cost: float|null}
 */
$jnt_ws_price = static function ( array $package ): array {
	$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( Plugin::METHOD_ID === $method->id ) {
			$method->rates = array();
			$method->calculate_shipping( $package );
			$rate = reset( $method->rates );
			return array(
				'zone' => $zone->get_zone_name(),
				'cost' => $rate ? (float) $rate->get_cost() : null,
			);
		}
	}
	return array(
		'zone' => $zone->get_zone_name(),
		'cost' => null,
	);
};

WP_CLI::log( 'Method registration' );
$jnt_ws_assert( ShippingMethod::class, WC()->shipping()->get_shipping_method_class_names()[ Plugin::METHOD_ID ] ?? null, 'method is registered with WooCommerce' );

WP_CLI::log( 'Zone matching and pricing (J&T October 2025 presets)' );
$jnt_ws_cases = array(
	// label => [ lines, state, postcode, zone, cost ].
	'KL 50450, 0.3kg'             => array( array( 'JNT Test 0.3kg' => 1 ), 'KUL', '50450', 'Klang Valley', 6.99 ),
	'Shah Alam 40000, 25kg'       => array( array( 'JNT Test 25kg' => 1 ), 'SGR', '40000', 'Klang Valley', 33.92 ),
	'Putrajaya 62000, 9.9kg'      => array( array( 'JNT Test 9.9kg' => 1 ), 'PJY', '62000', 'Klang Valley', 18.02 ),
	'Penang 10000, 1.2kg'         => array( array( 'JNT Test 1.2kg' => 1 ), 'PNG', '10000', 'Malaysia', 6.99 ),
	'Johor 80000, 25kg'           => array( array( 'JNT Test 25kg' => 1 ), 'JHR', '80000', 'Malaysia', 47.7 ),
	'Ipoh 30000, 4.8kg × 2'       => array( array( 'JNT Test 4.8kg' => 2 ), 'PRK', '30000', 'Malaysia', 31.8 ),
	'Kota Kinabalu 88000, 4.8kg'  => array( array( 'JNT Test 4.8kg' => 1 ), 'SBH', '88000', 'Sabah & Labuan', 57.24 ),
	'Kota Kinabalu 88000, 25kg'   => array( array( 'JNT Test 25kg' => 1 ), 'SBH', '88000', 'Sabah & Labuan', 243.8 ),
	'Labuan 87000, 0.3kg'         => array( array( 'JNT Test 0.3kg' => 1 ), 'LBN', '87000', 'Sabah & Labuan', 10.34 ),
	'Kuching 93000, 9.9kg'        => array( array( 'JNT Test 9.9kg' => 1 ), 'SWK', '93000', 'Sarawak', 100.7 ),
	'Langkawi 07000, 4.8kg'       => array( array( 'JNT Test 4.8kg' => 1 ), 'KDH', '07000', 'Langkawi & Pangkor', 23.32 ),
	'Pangkor 32300, 25kg'         => array( array( 'JNT Test 25kg' => 1 ), 'PRK', '32300', 'Langkawi & Pangkor', 49.82 ),
	'Penang 10000, 50kg (> 30kg)' => array( array( 'JNT Test 25kg' => 2 ), 'PNG', '10000', 'Malaysia', 74.2 ),
	'Kuching 93000, 0.3 + 1.2kg'  => array(
		array(
			'JNT Test 0.3kg' => 1,
			'JNT Test 1.2kg' => 1,
		),
		'SWK',
		'93000',
		'Sarawak',
		22.42,
	),
);
foreach ( $jnt_ws_cases as $label => $case ) {
	$result = $jnt_ws_price( $jnt_ws_package( $case[0], $case[1], $case[2] ) );
	$jnt_ws_assert( $case[3], $result['zone'], "{$label} → zone" );
	$jnt_ws_assert( $case[4], $result['cost'], "{$label} → RM{$case[4]}" );
}

WP_CLI::log( 'Weight settings' );
$jnt_ws_zone   = WC_Shipping_Zones::get_zone_matching_package( $jnt_ws_package( array( 'JNT Test 0.3kg' => 1 ), 'PNG', '10000' ) );
$jnt_ws_method = null;
foreach ( $jnt_ws_zone->get_shipping_methods() as $candidate ) {
	if ( Plugin::METHOD_ID === $candidate->id ) {
		$jnt_ws_method = $candidate;
	}
}
$jnt_ws_key      = $jnt_ws_method->get_instance_option_key();
$jnt_ws_original = get_option( $jnt_ws_key );

/**
 * Re-price with temporary settings on the Peninsular method.
 *
 * @param array<string, string> $overrides Settings.
 * @param array<string, int>    $lines     Lines.
 */
$jnt_ws_with = static function ( array $overrides, array $lines ) use ( $jnt_ws_key, $jnt_ws_original, $jnt_ws_package, $jnt_ws_price ): ?float {
	update_option( $jnt_ws_key, array_merge( $jnt_ws_original, $overrides ) );
	$cost = $jnt_ws_price( $jnt_ws_package( $lines, 'PNG', '10000' ) )['cost'];
	update_option( $jnt_ws_key, $jnt_ws_original );
	return $cost;
};

$jnt_ws_unweighed = null;
foreach ( wc_get_products( array( 'limit' => -1, 'type' => 'simple' ) ) as $candidate ) {
	if ( '' === $candidate->get_weight() && ! $candidate->is_virtual() ) {
		$jnt_ws_unweighed = $candidate->get_name();
		break;
	}
}

if ( $jnt_ws_unweighed ) {
	$jnt_ws_assert( 6.99, $jnt_ws_with( array(), array( $jnt_ws_unweighed => 1 ) ), 'product without weight, no default → first row' );
	$jnt_ws_assert( 23.32, $jnt_ws_with( array( 'default_item_weight' => '5.5' ), array( $jnt_ws_unweighed => 1 ) ), 'default weight 5.5kg → RM23.32' );
}
$jnt_ws_assert( 6.99, $jnt_ws_with( array( 'packaging_weight' => '0.2' ), array( 'JNT Test 4.8kg' => 1 ) ), 'packaging 0.2kg: 4.8 + 0.2 = 5kg → RM6.99' );
$jnt_ws_assert( 23.32, $jnt_ws_with( array( 'packaging_weight' => '0.21' ), array( 'JNT Test 4.8kg' => 1 ) ), 'packaging 0.21kg: 5.01kg → RM23.32' );
$jnt_ws_assert( null, $jnt_ws_with( array( 'max_weight' => '20' ), array( 'JNT Test 25kg' => 1 ) ), 'max weight 20kg hides a 25kg package' );
$jnt_ws_assert( 47.7, $jnt_ws_with( array( 'max_weight' => '30' ), array( 'JNT Test 25kg' => 1 ) ), 'max weight 30kg allows a 25kg package' );
$jnt_ws_assert(
	null,
	$jnt_ws_with(
		array( 'rate_table' => '{"rows":[{"upto":10000,"price":"30.00"}],"excess":null}' ),
		array( 'JNT Test 25kg' => 1 )
	),
	'no excess rule hides a package above the table'
);
$jnt_ws_assert(
	60.0,
	$jnt_ws_with(
		array( 'rate_table' => '{"rows":[{"upto":10000,"price":"30.00"}],"excess":{"step":1000,"rate":"2.00","rounding":"ceil"}}' ),
		array( 'JNT Test 25kg' => 1 )
	),
	'excess rule prices 25kg above a 10kg table → RM60'
);
$jnt_ws_assert( null, $jnt_ws_with( array( 'rate_table' => '' ), array( 'JNT Test 0.3kg' => 1 ) ), 'no rate table → method hidden' );

WP_CLI::log( 'Filters' );
$jnt_ws_cost_filter = static fn ( $cost ) => $cost + 1.5;
add_filter( 'jnt_weight_shipping_cost', $jnt_ws_cost_filter );
$jnt_ws_assert( 8.49, $jnt_ws_price( $jnt_ws_package( array( 'JNT Test 1.2kg' => 1 ), 'PNG', '10000' ) )['cost'], 'jnt_weight_shipping_cost adds RM1.50' );
remove_filter( 'jnt_weight_shipping_cost', $jnt_ws_cost_filter );
$jnt_ws_grams_filter = static fn ( $grams ) => $grams * 2;
add_filter( 'jnt_weight_shipping_package_grams', $jnt_ws_grams_filter );
$jnt_ws_assert( 31.8, $jnt_ws_price( $jnt_ws_package( array( 'JNT Test 4.8kg' => 1 ), 'PNG', '10000' ) )['cost'], 'jnt_weight_shipping_package_grams doubles 4.8kg → 9.6kg' );
remove_filter( 'jnt_weight_shipping_package_grams', $jnt_ws_grams_filter );

WP_CLI::log( 'Saving settings' );
$_REQUEST['instance_id'] = $jnt_ws_method->instance_id;
$jnt_ws_field            = $jnt_ws_method->get_field_key( 'rate_table' );
$jnt_ws_post             = static function ( string $json ) use ( $jnt_ws_method, $jnt_ws_field, $jnt_ws_original ): array {
	$method = new ShippingMethod( $jnt_ws_method->instance_id );
	$post   = array();
	foreach ( $jnt_ws_original as $key => $value ) {
		$post[ $method->get_field_key( $key ) ] = $value;
	}
	$post[ $jnt_ws_field ] = wp_slash( $json );
	$method->set_post_data( $post );
	$method->process_admin_options();
	return array(
		'errors' => $method->get_errors(),
		'saved'  => get_option( $method->get_instance_option_key() )['rate_table'],
	);
};

$jnt_ws_result = $jnt_ws_post( '{"rows":[{"upto":"500","price":"RM 8"},{"upto":1000,"price":"9.5"}],"excess":{"step":500,"rate":"6","rounding":"ceil"}}' );
$jnt_ws_assert( array(), $jnt_ws_result['errors'], 'valid table saves without errors' );
$jnt_ws_assert( '{"rows":[{"upto":500,"price":"8.00"},{"upto":1000,"price":"9.50"}],"excess":{"step":500,"rate":"6.00","rounding":"ceil"}}', $jnt_ws_result['saved'], 'saved table is normalised' );

$jnt_ws_before = get_option( $jnt_ws_key )['rate_table'];
$jnt_ws_result = $jnt_ws_post( '{"rows":[{"upto":1000,"price":"9"},{"upto":500,"price":"-1"}],"excess":null}' );
$jnt_ws_assert( 1, count( $jnt_ws_result['errors'] ), 'invalid table reports one error notice' );
$jnt_ws_assert( true, str_contains( $jnt_ws_result['errors'][0] ?? '', 'Row 2' ), 'error names the bad row' );
$jnt_ws_assert( $jnt_ws_before, $jnt_ws_result['saved'], 'invalid table keeps the previous table' );

update_option( $jnt_ws_key, $jnt_ws_original );
unset( $_REQUEST['instance_id'] );

WP_CLI::log( '' );
if ( $jnt_ws_failures > 0 ) {
	WP_CLI::error( "{$jnt_ws_failures} failed, {$jnt_ws_passes} passed." );
}
WP_CLI::success( "{$jnt_ws_passes} passed." );

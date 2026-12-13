<?php
/**
 * Built-in rate presets.
 *
 * Each preset is a rate table in the storage format (grams, decimal strings).
 * Bump `updated` whenever the courier changes its rates.
 *
 * @package Penxel\JntWeightShipping
 */

defined( 'ABSPATH' ) || exit;

$jnt_ws_rows = static function ( array $prices ): array {
	$rows = array();
	foreach ( $prices as $i => $price ) {
		$rows[] = array(
			'upto'  => ( $i + 1 ) * 500,
			'price' => sprintf( '%.2F', $price ),
		);
	}
	return $rows;
};

return array(
	'jnt_2026_klang_valley' => array(
		'courier' => 'J&T Express',
		'zone'    => 'Klang Valley',
		'updated' => '2026-12',
		'table'   => array(
			'rows'   => $jnt_ws_rows( array( 8, 8, 9, 9, 10, 10, 11, 11, 12, 12, 13, 13, 14, 14, 15, 15, 16, 16, 17, 17 ) ),
			'excess' => array(
				'step'     => 1000,
				'rate'     => '1.00',
				'rounding' => 'ceil',
			),
		),
	),
	'jnt_2026_peninsular'   => array(
		'courier' => 'J&T Express',
		'zone'    => 'Semenanjung Malaysia',
		'updated' => '2026-12',
		'table'   => array(
			'rows'   => $jnt_ws_rows( array( 12, 12, 14, 14, 16, 16, 18, 18, 20, 20, 22, 22, 24, 24, 26, 26, 28, 28, 30, 30 ) ),
			'excess' => array(
				'step'     => 1000,
				'rate'     => '2.00',
				'rounding' => 'ceil',
			),
		),
	),
	'jnt_2026_sarawak'      => array(
		'courier' => 'J&T Express',
		'zone'    => 'Sarawak',
		'updated' => '2026-12',
		'table'   => array(
			'rows'   => $jnt_ws_rows( array( 13, 13, 19, 25, 31, 37, 43, 49, 55, 61, 67, 73, 79, 85, 91, 97, 103, 109, 115, 121 ) ),
			'excess' => array(
				'step'     => 500,
				'rate'     => '6.00',
				'rounding' => 'ceil',
			),
		),
	),
	'jnt_2026_sabah'        => array(
		'courier' => 'J&T Express',
		'zone'    => 'Sabah',
		'updated' => '2026-12',
		'table'   => array(
			'rows'   => $jnt_ws_rows( array( 15, 15, 21, 27, 33, 39, 45, 51, 57, 63, 69, 75, 81, 87, 93, 99, 105, 111, 117, 123 ) ),
			'excess' => array(
				'step'     => 500,
				'rate'     => '6.00',
				'rounding' => 'ceil',
			),
		),
	),
);

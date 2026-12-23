<?php
/**
 * Built-in rate presets.
 *
 * Source: J&T Express price list 251008 (parcel, from Selangor, including SST),
 * effective 8 October 2025. The list ends at 30kg. The rate above that is NOT from J&T:
 * it carries on the list's last step (29kg to 30kg) for every extra kg.
 *
 * Each preset is a rate table in the storage format (grams, decimal strings).
 * Change `updated` and tests/Fixtures/jnt-2025-10.json whenever the courier changes its rates.
 *
 * @package Penxel\JntWeightShipping
 */

defined( 'ABSPATH' ) || exit;

/*
 * 35 prices per zone: every 0.5kg up to 5kg, then every 1kg up to 30kg.
 */
$jnt_ws_table = static function ( array $prices, string $excess_rate ): array {
	$rows = array();
	foreach ( $prices as $i => $price ) {
		$rows[] = array(
			'upto'  => $i < 10 ? ( $i + 1 ) * 500 : ( $i - 4 ) * 1000,
			'price' => $price,
		);
	}
	return array(
		'rows'   => $rows,
		'excess' => array(
			'step'     => 1000,
			'rate'     => $excess_rate,
			'rounding' => 'ceil',
		),
	);
};

return array(
	'jnt_2025_10_klang_valley'  => array(
		'courier' => 'J&T Express (from Selangor)',
		'zone'    => 'Klang Valley',
		'updated' => '2025-10',
		'table'   => $jnt_ws_table(
			array(
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'13.78',
				'14.84',
				'15.90',
				'16.96',
				'18.02',
				'19.08',
				'20.14',
				'21.20',
				'22.26',
				'23.32',
				'24.38',
				'25.44',
				'26.50',
				'27.56',
				'28.62',
				'29.68',
				'30.74',
				'31.80',
				'32.86',
				'33.92',
				'34.98',
				'36.04',
				'37.10',
				'38.16',
				'39.22',
			),
			'1.06'
		),
	),
	'jnt_2025_10_peninsular'    => array(
		'courier' => 'J&T Express (from Selangor)',
		'zone'    => 'Semenanjung Malaysia',
		'updated' => '2025-10',
		'table'   => $jnt_ws_table(
			array(
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'6.99',
				'23.32',
				'25.44',
				'27.56',
				'29.68',
				'31.80',
				'32.86',
				'33.92',
				'34.98',
				'36.04',
				'37.10',
				'38.16',
				'39.22',
				'40.28',
				'41.34',
				'42.40',
				'43.46',
				'44.52',
				'45.58',
				'46.64',
				'47.70',
				'48.76',
				'49.82',
				'50.88',
				'51.94',
				'53.00',
			),
			'1.06'
		),
	),
	'jnt_2025_10_east_malaysia' => array(
		'courier' => 'J&T Express (from Selangor)',
		'zone'    => 'Sabah, Sarawak & Labuan',
		'updated' => '2025-10',
		'table'   => $jnt_ws_table(
			array(
				'10.34',
				'13.78',
				'22.42',
				'24.38',
				'34.50',
				'37.10',
				'45.58',
				'45.58',
				'57.24',
				'57.24',
				'66.78',
				'75.26',
				'83.74',
				'92.22',
				'100.70',
				'111.30',
				'120.84',
				'126.14',
				'134.62',
				'143.10',
				'151.58',
				'162.18',
				'172.78',
				'181.26',
				'196.10',
				'204.58',
				'213.06',
				'222.60',
				'233.20',
				'243.80',
				'254.40',
				'265.00',
				'275.60',
				'286.20',
				'296.80',
			),
			'10.60'
		),
	),
	'jnt_2025_10_remote'        => array(
		'courier' => 'J&T Express (from Selangor)',
		'zone'    => 'Langkawi & Pangkor',
		'updated' => '2025-10',
		'table'   => $jnt_ws_table(
			array(
				'10.60',
				'14.84',
				'16.96',
				'16.96',
				'19.08',
				'19.08',
				'21.20',
				'21.20',
				'23.32',
				'23.32',
				'25.44',
				'27.56',
				'29.68',
				'31.80',
				'33.92',
				'34.98',
				'36.04',
				'37.10',
				'38.16',
				'39.22',
				'40.28',
				'41.34',
				'42.40',
				'43.46',
				'44.52',
				'45.58',
				'46.64',
				'47.70',
				'48.76',
				'49.82',
				'50.88',
				'51.94',
				'53.00',
				'54.06',
				'55.12',
			),
			'1.06'
		),
	),
);

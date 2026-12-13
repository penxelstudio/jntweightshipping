<?php
/**
 * Pest configuration and shared helpers.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

use Penxel\JntWeightShipping\Domain\RateTable;

/**
 * The J&T spreadsheet, as the single source of truth for both PHP and JS tests.
 *
 * @return array<string, mixed>
 */
function jntFixture(): array {
	static $data = null;
	$data      ??= json_decode( (string) file_get_contents( __DIR__ . '/Fixtures/jnt-2026.json' ), true );
	return $data;
}

/**
 * Build a RateTable for one fixture zone.
 *
 * @param string $zone Zone key in the fixture.
 */
function jntTable( string $zone ): RateTable {
	$fixture = jntFixture();
	$data    = $fixture['zones'][ $zone ];
	$rows    = array();
	foreach ( $data['prices'] as $i => $price ) {
		$rows[] = array(
			'upto'  => (int) round( $fixture['weights_kg'][ $i ] * 1000 ),
			'price' => (string) $price,
		);
	}
	return RateTable::fromArray(
		array(
			'rows'   => $rows,
			'excess' => array(
				'step'     => (int) round( $data['excess']['step_kg'] * 1000 ),
				'rate'     => (string) $data['excess']['rate'],
				'rounding' => 'ceil',
			),
		)
	);
}

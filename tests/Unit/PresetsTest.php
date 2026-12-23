<?php
/**
 * The built-in presets must match the J&T price list row for row.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

use Penxel\JntWeightShipping\Domain\RateCalculator;
use Penxel\JntWeightShipping\Domain\RateTable;

/**
 * Load data/presets.php outside WordPress.
 *
 * @return array<string, array<string, mixed>>
 */
function jntPresets(): array {
	defined( 'ABSPATH' ) || define( 'ABSPATH', __DIR__ );
	return require dirname( __DIR__, 2 ) . '/data/presets.php';
}

/**
 * The October 2025 price list.
 *
 * @return array{columns: list<string>, rows: list<list<mixed>>}
 */
function jntPriceList(): array {
	return json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/Fixtures/jnt-2025-10.json' ), true );
}

it( 'has one preset per price list column', function () {
	$expected = array_map( static fn ( $zone ) => "jnt_2025_10_{$zone}", array_slice( jntPriceList()['columns'], 1 ) );
	expect( array_keys( jntPresets() ) )->toBe( $expected );
} );

it( 'prices every row of the price list from the preset', function ( string $zone, int $column, int $above_30kg, int $at_50kg ) {
	$list       = jntPriceList();
	$table      = RateTable::fromArray( jntPresets()[ "jnt_2025_10_{$zone}" ]['table'] );
	$calculator = new RateCalculator();
	$cents      = static fn ( string $price ): int => (int) round( (float) $price * 100 );

	expect( $list['rows'] )->toHaveCount( 35 );
	foreach ( $list['rows'] as $i => $row ) {
		$grams = (int) round( $row[0] * 1000 );
		expect( $calculator->quote( $grams, $table )->cost_cents )->toBe( $cents( $row[ $column ] ) );
		if ( isset( $list['rows'][ $i + 1 ] ) ) {
			expect( $calculator->quote( $grams + 1, $table )->cost_cents )->toBe( $cents( $list['rows'][ $i + 1 ][ $column ] ) );
		}
	}
	// Above the list: its last step (29kg to 30kg) repeats for every started kg.
	expect( $calculator->quote( 30001, $table )->cost_cents )->toBe( $above_30kg )
		->and( $calculator->quote( 31000, $table )->cost_cents )->toBe( $above_30kg )
		->and( $calculator->quote( 50000, $table )->cost_cents )->toBe( $at_50kg );
} )->with(
	array(
		'Klang Valley'       => array( 'klang_valley', 1, 4028, 6042 ),
		'West Malaysia'      => array( 'peninsular', 2, 5406, 7420 ),
		'East Malaysia'      => array( 'east_malaysia', 3, 30740, 50880 ),
		'Langkawi & Pangkor' => array( 'remote', 4, 5618, 7632 ),
	)
);

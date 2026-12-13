<?php
/**
 * RateCalculator tests.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

use Penxel\JntWeightShipping\Domain\RateCalculator;
use Penxel\JntWeightShipping\Domain\RateTable;

/**
 * Every row of every zone in the J&T sheet (20 × 4 = 80 cases), priced at its upper bound.
 *
 * @return iterable<string, array{string, int, int}>
 */
function jntRowCases(): iterable {
	$fixture = jntFixture();
	foreach ( $fixture['zones'] as $zone => $data ) {
		foreach ( $data['prices'] as $i => $price ) {
			$grams = (int) round( $fixture['weights_kg'][ $i ] * 1000 );
			yield "{$zone} @ {$grams}g" => array( $zone, $grams, $price * 100 );
		}
	}
}

/**
 * Excess samples from the fixture.
 *
 * @return iterable<string, array{string, int, int}>
 */
function jntExcessCases(): iterable {
	foreach ( jntFixture()['zones'] as $zone => $data ) {
		foreach ( $data['excess_samples'] as $kg => $price ) {
			$grams = (int) round( (float) $kg * 1000 );
			yield "{$zone} @ {$kg}kg" => array( $zone, $grams, $price * 100 );
		}
	}
}

it( 'matches the J&T sheet for every row in every zone', function ( string $zone, int $grams, int $expected ) {
	$quote = ( new RateCalculator() )->quote( $grams, jntTable( $zone ) );

	expect( $quote )->not->toBeNull()
		->and( $quote->cost_cents )->toBe( $expected )
		->and( $quote->usesExcess() )->toBeFalse();
} )->with( jntRowCases() );

it( 'prices the next band one gram above each row boundary', function ( string $zone, int $grams ) {
	$fixture = jntFixture();
	$prices  = $fixture['zones'][ $zone ]['prices'];
	$index   = (int) ( $grams / 500 ) - 1;

	if ( $index >= count( $prices ) - 1 ) {
		expect( true )->toBeTrue(); // Last row: covered by the excess tests.
		return;
	}

	$quote = ( new RateCalculator() )->quote( $grams + 1, jntTable( $zone ) );
	expect( $quote->cost_cents )->toBe( $prices[ $index + 1 ] * 100 );
} )->with( jntRowCases() );

it( 'applies the excess rule above 10kg', function ( string $zone, int $grams, int $expected ) {
	$quote = ( new RateCalculator() )->quote( $grams, jntTable( $zone ) );

	expect( $quote )->not->toBeNull()
		->and( $quote->cost_cents )->toBe( $expected )
		->and( $quote->usesExcess() )->toBeTrue();
} )->with( jntExcessCases() );

it( 'prices the boundaries from the PRD', function ( int $grams, int $expected ) {
	$quote = ( new RateCalculator() )->quote( $grams, jntTable( 'peninsular' ) );
	expect( $quote->cost_cents )->toBe( $expected * 100 );
} )->with(
	array(
		'0g'      => array( 0, 12 ),
		'1g'      => array( 1, 12 ),
		'500g'    => array( 500, 12 ),
		'501g'    => array( 501, 12 ),
		'9999g'   => array( 9999, 30 ),
		'10000g'  => array( 10000, 30 ),
		'10001g'  => array( 10001, 32 ),
		'10500g'  => array( 10500, 32 ),
		'10501g'  => array( 10501, 32 ),
		'12300g'  => array( 12300, 36 ),
		'50000g'  => array( 50000, 110 ),
	)
);

it( 'treats negative weight as zero', function () {
	expect( ( new RateCalculator() )->quote( -50, jntTable( 'sabah' ) )->cost_cents )->toBe( 1500 );
} );

it( 'returns null when weight exceeds the table and there is no excess rule', function () {
	$table = RateTable::fromArray(
		array(
			'rows' => array(
				array(
					'upto'  => 1000,
					'price' => '10',
				),
			),
		)
	);

	expect( ( new RateCalculator() )->quote( 1001, $table ) )->toBeNull();
} );

it( 'rounds partial excess steps according to the rounding mode', function ( string $rounding, int $expected_cents ) {
	$table = RateTable::fromArray(
		array(
			'rows'   => array(
				array(
					'upto'  => 10000,
					'price' => '30',
				),
			),
			'excess' => array(
				'step'     => 1000,
				'rate'     => '2',
				'rounding' => $rounding,
			),
		)
	);

	expect( ( new RateCalculator() )->quote( 10300, $table )->cost_cents )->toBe( $expected_cents );
} )->with(
	array(
		'ceil: 0.3 step → 1 step'  => array( 'ceil', 3200 ),
		'round: 0.3 step → 0 step' => array( 'round', 3000 ),
		'none: 0.3 step pro-rata'  => array( 'none', 3060 ),
	)
);

it( 'rounds half a step up in round mode', function () {
	$table = RateTable::fromArray(
		array(
			'rows'   => array(
				array(
					'upto'  => 10000,
					'price' => '30',
				),
			),
			'excess' => array(
				'step'     => 1000,
				'rate'     => '2',
				'rounding' => 'round',
			),
		)
	);

	expect( ( new RateCalculator() )->quote( 10500, $table )->cost_cents )->toBe( 3200 )
		->and( ( new RateCalculator() )->quote( 10499, $table )->cost_cents )->toBe( 3000 );
} );

it( 'reports the breakdown in the quote', function () {
	$quote = ( new RateCalculator() )->quote( 12300, jntTable( 'sabah' ) );

	expect( $quote->row_index )->toBe( 19 )
		->and( $quote->excess_grams )->toBe( 2300 )
		->and( $quote->excess_units )->toBe( 5.0 )
		->and( $quote->cost() )->toBe( 153.0 );
} );

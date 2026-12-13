<?php
/**
 * RateTable validation and serialisation tests.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

use Penxel\JntWeightShipping\Domain\InvalidRateTable;
use Penxel\JntWeightShipping\Domain\RateTable;
use Penxel\JntWeightShipping\Domain\Rounding;

/**
 * Capture the validation exception for a payload.
 *
 * @param array<mixed> $data Payload.
 */
function rateTableErrors( array $data ): InvalidRateTable {
	try {
		RateTable::fromArray( $data );
	} catch ( InvalidRateTable $e ) {
		return $e;
	}
	throw new RuntimeException( 'Expected InvalidRateTable' );
}

it( 'round-trips through the storage format', function () {
	$data = array(
		'rows'   => array(
			array(
				'upto'  => 500,
				'price' => '12.00',
			),
			array(
				'upto'  => 1000,
				'price' => '12.50',
			),
		),
		'excess' => array(
			'step'     => 500,
			'rate'     => '6.00',
			'rounding' => 'ceil',
		),
	);

	$table = RateTable::fromArray( $data );

	expect( $table->toArray() )->toBe( $data )
		->and( RateTable::fromJson( $table->toJson() )->toArray() )->toBe( $data );
} );

it( 'accepts a table without an excess rule', function () {
	$table = RateTable::fromArray(
		array(
			'rows'   => array(
				array(
					'upto'  => 500,
					'price' => '5',
				),
			),
			'excess' => null,
		)
	);

	expect( $table->excess )->toBeNull()
		->and( $table->toArray()['excess'] )->toBeNull();
} );

it( 'defaults excess rounding to ceil', function () {
	$table = RateTable::fromArray(
		array(
			'rows'   => array(
				array(
					'upto'  => 500,
					'price' => '5',
				),
			),
			'excess' => array(
				'step' => 1000,
				'rate' => '2',
			),
		)
	);

	expect( $table->excess->rounding )->toBe( Rounding::Ceil );
} );

it( 'rejects an empty table', function () {
	expect( rateTableErrors( array( 'rows' => array() ) )->has( InvalidRateTable::NO_ROWS ) )->toBeTrue()
		->and( rateTableErrors( array() )->has( InvalidRateTable::NO_ROWS ) )->toBeTrue();
} );

it( 'rejects malformed JSON', function () {
	RateTable::fromJson( '{not json' );
} )->throws( InvalidRateTable::class );

it( 'reports every bad row with its 1-based number', function () {
	$e = rateTableErrors(
		array(
			'rows' => array(
				array(
					'upto'  => 500,
					'price' => '12',
				),
				array(
					'upto'  => 500,
					'price' => '12',
				),
				array(
					'upto'  => 0,
					'price' => '12',
				),
				array(
					'upto'  => 2000,
					'price' => '-1',
				),
				array(
					'upto'  => 'abc',
					'price' => 'RM',
				),
			),
		)
	);

	expect( $e->has( InvalidRateTable::NOT_ASCENDING, 2 ) )->toBeTrue()
		->and( $e->has( InvalidRateTable::INVALID_WEIGHT, 3 ) )->toBeTrue()
		->and( $e->has( InvalidRateTable::INVALID_PRICE, 4 ) )->toBeTrue()
		->and( $e->has( InvalidRateTable::INVALID_WEIGHT, 5 ) )->toBeTrue()
		->and( $e->has( InvalidRateTable::INVALID_PRICE, 5 ) )->toBeTrue()
		->and( $e->has( InvalidRateTable::NOT_ASCENDING, 1 ) )->toBeFalse();
} );

it( 'rejects an invalid excess rule', function () {
	$e = rateTableErrors(
		array(
			'rows'   => array(
				array(
					'upto'  => 500,
					'price' => '12',
				),
			),
			'excess' => array(
				'step'     => 0,
				'rate'     => 'x',
				'rounding' => 'floor',
			),
		)
	);

	expect( $e->has( InvalidRateTable::INVALID_STEP ) )->toBeTrue()
		->and( $e->has( InvalidRateTable::INVALID_RATE ) )->toBeTrue()
		->and( $e->has( InvalidRateTable::INVALID_ROUNDING ) )->toBeTrue();
} );

it( 'rejects fractional grams', function () {
	expect(
		rateTableErrors(
			array(
				'rows' => array(
					array(
						'upto'  => '500.5',
						'price' => '1',
					),
				),
			)
		)->has( InvalidRateTable::INVALID_WEIGHT, 1 )
	)->toBeTrue();
} );

it( 'accepts numeric strings for grams', function () {
	expect( RateTable::fromArray( array( 'rows' => array( array( 'upto' => '500', 'price' => 'RM12.00' ) ) ) )->lastRow()->price_cents )->toBe( 1200 );
} );

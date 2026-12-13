<?php
/**
 * Money and Weight helper tests.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

use Penxel\JntWeightShipping\Domain\Money;
use Penxel\JntWeightShipping\Domain\Weight;

it( 'parses prices into cents', function ( string|int|float $input, ?int $expected ) {
	expect( Money::toCents( $input ) )->toBe( $expected );
} )->with(
	array(
		array( 'RM12.00', 1200 ),
		array( 'rm 8', 800 ),
		array( 'MYR 1,200.50', 120050 ),
		array( '12.5', 1250 ),
		array( '12.345', 1235 ),
		array( '12.344', 1234 ),
		array( '0', 0 ),
		array( '-1', -100 ),
		array( 12, 1200 ),
		array( 0.1 + 0.2, 30 ),
		array( '', null ),
		array( 'RM', null ),
		array( 'abc', null ),
		array( '1.2.3', null ),
	)
);

it( 'formats cents', function ( int $cents, string $expected ) {
	expect( Money::format( $cents ) )->toBe( $expected );
} )->with(
	array(
		array( 0, '0.00' ),
		array( 5, '0.05' ),
		array( 1250, '12.50' ),
		array( -1250, '-12.50' ),
	)
);

it( 'parses kilograms into grams', function ( string|int|float $input, ?int $expected ) {
	expect( Weight::kgToGrams( $input ) )->toBe( $expected );
} )->with(
	array(
		array( '0.5', 500 ),
		array( '0.50kg', 500 ),
		array( '10.00KG', 10000 ),
		array( '1,5', 1500 ),
		array( '0.0005', 1 ),
		array( 2, 2000 ),
		array( 0.1 + 0.2, 300 ),
		array( '', null ),
		array( 'kg', null ),
	)
);

it( 'formats grams as trimmed kilograms', function ( int $grams, string $expected ) {
	expect( Weight::gramsToKg( $grams ) )->toBe( $expected );
} )->with(
	array(
		array( 500, '0.5' ),
		array( 10000, '10' ),
		array( 1, '0.001' ),
		array( 0, '0' ),
	)
);

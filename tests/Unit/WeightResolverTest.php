<?php
/**
 * WeightResolver tests.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

use Penxel\JntWeightShipping\Support\WeightResolver;

it( 'sums weight times quantity', function () {
	$result = ( new WeightResolver() )->resolve(
		array(
			array(
				'grams' => 300,
				'qty'   => 2,
			),
			array(
				'grams' => 1200,
				'qty'   => 1,
			),
		)
	);

	expect( $result->grams )->toBe( 1800 )
		->and( $result->lines_missing_weight )->toBe( 0 );
} );

it( 'uses the default weight for items without one and counts them', function () {
	$result = ( new WeightResolver( 500 ) )->resolve(
		array(
			array(
				'grams' => null,
				'qty'   => 3,
			),
			array(
				'grams' => 0,
				'qty'   => 1,
			),
			array(
				'grams' => 100,
				'qty'   => 1,
			),
		)
	);

	expect( $result->grams )->toBe( 2100 )
		->and( $result->lines_missing_weight )->toBe( 2 );
} );

it( 'adds packaging once per package', function () {
	$result = ( new WeightResolver( 0, 250 ) )->resolve(
		array(
			array(
				'grams' => 100,
				'qty'   => 4,
			),
			array(
				'grams' => 100,
				'qty'   => 1,
			),
		)
	);

	expect( $result->grams )->toBe( 750 );
} );

it( 'adds no packaging to an empty package and ignores zero quantities', function () {
	$resolver = new WeightResolver( 500, 250 );

	expect( $resolver->resolve( array() )->grams )->toBe( 0 )
		->and(
			$resolver->resolve(
				array(
					array(
						'grams' => 900,
						'qty'   => 0,
					),
				)
			)->grams
		)->toBe( 0 );
} );

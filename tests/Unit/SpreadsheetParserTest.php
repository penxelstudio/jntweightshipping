<?php
/**
 * SpreadsheetParser tests, using text exactly as Google Sheets puts it on the clipboard.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

use Penxel\JntWeightShipping\Domain\RateCalculator;
use Penxel\JntWeightShipping\Domain\RateTable;
use Penxel\JntWeightShipping\Support\SpreadsheetParser;

/**
 * The full J&T sheet (columns A–F) as tab-separated clipboard text.
 */
function jntClipboard(): string {
	$fixture = jntFixture();
	$zones   = array_values( $fixture['zones'] );
	$lines   = array( "\tWEIGHT (KG)\tSAME CITY (KLANG VALLEY)\tPENINSULAR MALAYSIA\tSARAWAK\tSABAH" );

	foreach ( $fixture['weights_kg'] as $i => $kg ) {
		$from    = 0 === $i ? 0.0 : $fixture['weights_kg'][ $i - 1 ] + 0.01;
		$cells   = array( (string) ( $i + 1 ), sprintf( '%.2F-%.2F', $from, $kg ) );
		$cells   = array_merge( $cells, array_map( static fn ( array $z ): string => sprintf( 'RM%.2F', $z['prices'][ $i ] ), $zones ) );
		$lines[] = implode( "\t", $cells );
	}

	$lines[] = "\t10.00KG ABOVE\tRM1.00 per KG\tRM2.00 per KG\tRM6.00 per 0.5KG\tRM6.00 per 0.5KG";

	return implode( "\r\n", $lines );
}

it( 'parses the full J&T sheet into four price columns', function () {
	$parsed = ( new SpreadsheetParser() )->parse( jntClipboard() );

	expect( $parsed['columns'] )->toBe( 4 )
		->and( $parsed['rows'] )->toHaveCount( 20 )
		->and( $parsed['headers'] )->toBe( array( 'SAME CITY (KLANG VALLEY)', 'PENINSULAR MALAYSIA', 'SARAWAK', 'SABAH' ) )
		->and( $parsed['rows'][0] )->toBe(
			array(
				'upto'   => 500,
				'prices' => array( 800, 1200, 1300, 1500 ),
			)
		)
		->and( $parsed['excess'] )->toBe(
			array(
				array(
					'step' => 1000,
					'rate' => 100,
				),
				array(
					'step' => 1000,
					'rate' => 200,
				),
				array(
					'step' => 500,
					'rate' => 600,
				),
				array(
					'step' => 500,
					'rate' => 600,
				),
			)
		);
} );

it( 'builds a table per column that prices exactly like the fixture', function ( int $column, string $zone ) {
	$parser = new SpreadsheetParser();
	$table  = RateTable::fromArray( $parser->toTable( $parser->parse( jntClipboard() ), $column ) );
	$calc   = new RateCalculator();

	foreach ( jntFixture()['zones'][ $zone ]['excess_samples'] as $kg => $price ) {
		expect( $calc->quote( (int) round( (float) $kg * 1000 ), $table )->cost_cents )->toBe( $price * 100 );
	}
	expect( $table->toArray() )->toBe( jntTable( $zone )->toArray() );
} )->with(
	array(
		array( 0, 'klang_valley' ),
		array( 1, 'peninsular' ),
		array( 2, 'sarawak' ),
		array( 3, 'sabah' ),
	)
);

it( 'parses just two copied columns (weight + one price)', function () {
	$parsed = ( new SpreadsheetParser() )->parse( "0.00-0.50\tRM12.00\n0.51-1.00\tRM12.00\n1.01-1.50\tRM14.00" );

	expect( $parsed['columns'] )->toBe( 1 )
		->and( array_column( $parsed['rows'], 'upto' ) )->toBe( array( 500, 1000, 1500 ) )
		->and( $parsed['excess'] )->toBe( array( null ) );
} );

it( 'parses plain numbers typed by hand', function () {
	$parsed = ( new SpreadsheetParser() )->parse( "0.5 12\n1 12\n1.5 14.50" );

	expect( array_column( $parsed['rows'], 'upto' ) )->toBe( array( 500, 1000, 1500 ) )
		->and( array_column( $parsed['rows'], 'prices' ) )->toBe( array( array( 1200 ), array( 1200 ), array( 1450 ) ) );
} );

it( 'parses comma and semicolon separated text', function ( string $text ) {
	$parsed = ( new SpreadsheetParser() )->parse( $text );

	expect( $parsed['rows'] )->toBe(
		array(
			array(
				'upto'   => 500,
				'prices' => array( 800, 1200 ),
			),
		)
	);
} )->with(
	array(
		'csv'       => array( '0.00-0.50,RM8.00,RM12.00' ),
		'semicolon' => array( '0.00-0.50;8;12' ),
	)
);

it( 'parses excess written in grams or with a slash', function () {
	$parsed = ( new SpreadsheetParser() )->parse( "0-1\tRM5\nAbove 1kg\tRM1 / 500g" );

	expect( $parsed['excess'] )->toBe(
		array(
			array(
				'step' => 500,
				'rate' => 100,
			),
		)
	);
} );

it( 'skips blank lines, headers and rows without prices', function () {
	$parsed = ( new SpreadsheetParser() )->parse( "WEIGHT\tPRICE\n\n0-0.5\t-\n0.5-1\tRM3" );

	expect( $parsed['rows'] )->toHaveCount( 1 )
		->and( $parsed['rows'][0]['upto'] )->toBe( 1000 );
} );

it( 'returns an empty result for empty text', function () {
	expect( ( new SpreadsheetParser() )->parse( '' ) )->toBe(
		array(
			'columns' => 0,
			'headers' => array(),
			'rows'    => array(),
			'excess'  => array(),
		)
	);
} );

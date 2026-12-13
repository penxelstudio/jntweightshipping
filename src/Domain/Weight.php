<?php
/**
 * Weight helpers (integer grams).
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Domain;

/**
 * Converts between kilogram strings and integer grams.
 */
final class Weight {

	/**
	 * Parse "0.5", "0.50kg", "10.00KG", "1,5" into grams.
	 *
	 * @param string|int|float $kg Weight in kilograms.
	 * @return int|null Grams, or null when the value is not a weight.
	 */
	public static function kgToGrams( string|int|float $kg ): ?int {
		if ( is_int( $kg ) || is_float( $kg ) ) {
			return (int) round( $kg * 1000 );
		}

		$clean = preg_replace( '/\s*kg\s*$/i', '', trim( $kg ) );
		$clean = str_replace( ',', '.', (string) $clean );

		if ( '' === $clean || ! is_numeric( $clean ) ) {
			return null;
		}

		return (int) round( (float) $clean * 1000 );
	}

	/**
	 * Format grams as a trimmed kilogram string, e.g. 500 → "0.5", 10000 → "10".
	 *
	 * @param int $grams Weight in grams.
	 */
	public static function gramsToKg( int $grams ): string {
		$kg = sprintf( '%.3F', $grams / 1000 );

		return rtrim( rtrim( $kg, '0' ), '.' );
	}
}

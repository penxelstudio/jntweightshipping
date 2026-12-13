<?php
/**
 * Money helpers (integer cents).
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Domain;

/**
 * Converts between human price strings and integer cents.
 *
 * All arithmetic happens in cents so totals never drift (0.1 + 0.2 problem).
 */
final class Money {

	/**
	 * Parse "RM12.00", "12", "12.5", " rm 1,200.50 " into cents.
	 *
	 * @param string|int|float $value Price as typed or pasted.
	 * @return int|null Cents, or null when the value is not a price.
	 */
	public static function toCents( string|int|float $value ): ?int {
		if ( is_int( $value ) ) {
			return $value * 100;
		}

		if ( is_float( $value ) ) {
			return (int) round( $value * 100 );
		}

		$clean = preg_replace( '/^\s*(rm|myr)\s*/i', '', $value );
		$clean = str_replace( array( ',', ' ' ), '', (string) $clean );

		if ( '' === $clean || ! preg_match( '/^-?\d+(\.\d+)?$/', $clean ) ) {
			return null;
		}

		$negative = str_starts_with( $clean, '-' );
		$clean    = ltrim( $clean, '-' );
		$parts    = explode( '.', $clean );
		$whole    = (int) $parts[0];
		$fraction = isset( $parts[1] ) ? $parts[1] : '0';

		// Round half up on the third decimal so "12.345" becomes 1235.
		$fraction = str_pad( $fraction, 3, '0' );
		$cents    = $whole * 100 + (int) substr( $fraction, 0, 2 );
		if ( (int) $fraction[2] >= 5 ) {
			++$cents;
		}

		return $negative ? -$cents : $cents;
	}

	/**
	 * Format cents as a plain decimal string, e.g. 1250 → "12.50".
	 *
	 * @param int $cents Amount in cents.
	 */
	public static function format( int $cents ): string {
		$sign  = $cents < 0 ? '-' : '';
		$cents = abs( $cents );

		return sprintf( '%s%d.%02d', $sign, intdiv( $cents, 100 ), $cents % 100 );
	}
}

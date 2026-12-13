<?php
/**
 * Rounding mode for excess weight units.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Domain;

/**
 * How a partial excess step is charged.
 *
 * Couriers charge every started step in full (Ceil), so that is the default.
 */
enum Rounding: string {

	case Ceil  = 'ceil';
	case Round = 'round';
	case None  = 'none';

	/**
	 * Number of chargeable steps for an excess weight.
	 *
	 * Works on integer grams so that 10.5kg over a 0.5kg step is exactly 1 unit,
	 * never 0.9999999 or 1.0000001.
	 *
	 * @param int $excess_grams Weight above the table limit, in grams (>= 0).
	 * @param int $step_grams   Size of one step, in grams (> 0).
	 */
	public function units( int $excess_grams, int $step_grams ): float {
		if ( $excess_grams <= 0 ) {
			return 0.0;
		}

		return match ( $this ) { // phpcs:ignore PHPCompatibility.Variables.ForbiddenThisUseContexts -- Enum method, $this is the case.
			self::Ceil  => (float) intdiv( $excess_grams + $step_grams - 1, $step_grams ),
			self::Round => (float) intdiv( 2 * $excess_grams + $step_grams, 2 * $step_grams ),
			self::None  => $excess_grams / $step_grams,
		};
	}
}

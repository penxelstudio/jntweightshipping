<?php
/**
 * Weight → price.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Domain;

/**
 * Prices a weight against a rate table.
 *
 * Pure PHP with no WordPress dependency, so every boundary can be unit tested.
 *
 *   weight ≤ last.upto  → price of the first row where weight ≤ upto
 *   weight > last.upto  → last.price + units × excess.rate
 *                          units = rounding((weight − last.upto) / excess.step)
 *   no excess rule      → null (the method is hidden, never priced at RM0)
 */
final class RateCalculator {

	/**
	 * Price a weight.
	 *
	 * @param int       $grams Total package weight in grams. Negative is treated as 0.
	 * @param RateTable $table Validated rate table.
	 * @return Quote|null Null when the weight is beyond the table and no excess rule exists.
	 */
	public function quote( int $grams, RateTable $table ): ?Quote {
		$grams = max( 0, $grams );

		foreach ( $table->rows as $index => $row ) {
			if ( $grams <= $row->upto_grams ) {
				return new Quote( $grams, $row->price_cents, $index );
			}
		}

		if ( null === $table->excess ) {
			return null;
		}

		$last         = $table->lastRow();
		$excess_grams = $grams - $last->upto_grams;
		$units        = $table->excess->rounding->units( $excess_grams, $table->excess->step_grams );
		$cost         = $last->price_cents + (int) round( $units * $table->excess->rate_cents );

		return new Quote( $grams, $cost, count( $table->rows ) - 1, $units, $excess_grams );
	}
}

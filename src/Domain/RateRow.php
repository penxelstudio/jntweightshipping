<?php
/**
 * One row of the rate table.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Domain;

/**
 * "Up to X grams costs Y cents."
 *
 * Only the upper bound is stored, so consecutive rows can never leave a gap
 * (the old 0.00–0.50 / 0.51–1.00 problem) or overlap.
 */
final class RateRow {

	/**
	 * Constructor.
	 *
	 * @param int $upto_grams  Inclusive upper bound, in grams.
	 * @param int $price_cents Price for this band, in cents.
	 */
	public function __construct(
		public readonly int $upto_grams,
		public readonly int $price_cents,
	) {}
}

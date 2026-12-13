<?php
/**
 * Excess rule for weight beyond the last table row.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Domain;

/**
 * "Above the table, add RM {rate} for every {step} kg."
 *
 * The starting point is always the last row's upper bound, so it is not stored.
 */
final class ExcessRule {

	/**
	 * Constructor.
	 *
	 * @param int      $step_grams Size of one chargeable step, in grams.
	 * @param int      $rate_cents Charge per step, in cents.
	 * @param Rounding $rounding   How a partial step is charged.
	 */
	public function __construct(
		public readonly int $step_grams,
		public readonly int $rate_cents,
		public readonly Rounding $rounding = Rounding::Ceil,
	) {}
}

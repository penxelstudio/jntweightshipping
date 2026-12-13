<?php
/**
 * Result of a rate calculation.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Domain;

/**
 * Price plus the breakdown behind it, for the admin preview and debugging.
 */
final class Quote {

	/**
	 * Constructor.
	 *
	 * @param int      $weight_grams  Weight that was priced.
	 * @param int      $cost_cents    Final cost, in cents.
	 * @param int      $row_index     0-based index of the row used (the last row when excess applies).
	 * @param float    $excess_units  Chargeable excess steps (0 when within the table).
	 * @param int|null $excess_grams  Weight above the last row, when excess applies.
	 */
	public function __construct(
		public readonly int $weight_grams,
		public readonly int $cost_cents,
		public readonly int $row_index,
		public readonly float $excess_units = 0.0,
		public readonly ?int $excess_grams = null,
	) {}

	/**
	 * Cost as a float for WooCommerce's add_rate().
	 */
	public function cost(): float {
		return $this->cost_cents / 100;
	}

	/**
	 * Whether the excess rule contributed to the price.
	 */
	public function usesExcess(): bool {
		return null !== $this->excess_grams;
	}
}

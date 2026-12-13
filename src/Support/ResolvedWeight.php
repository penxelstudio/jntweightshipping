<?php
/**
 * Resolved package weight.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Support;

/**
 * Total grams plus how many lines had no weight of their own.
 */
final class ResolvedWeight {

	/**
	 * Constructor.
	 *
	 * @param int $grams              Total weight in grams, packaging included.
	 * @param int $lines_missing_weight Lines that had no weight and used the default.
	 */
	public function __construct(
		public readonly int $grams,
		public readonly int $lines_missing_weight = 0,
	) {}
}

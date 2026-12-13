<?php
/**
 * Package weight resolution.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Support;

/**
 * Sums line weights in grams and applies the default-weight and packaging settings.
 *
 * Kept free of WooCommerce: the shipping method maps cart items to plain arrays first.
 */
final class WeightResolver {

	/**
	 * Constructor.
	 *
	 * @param int $default_item_grams Weight used for items with no weight set (0 = count as weightless).
	 * @param int $packaging_grams    Added once per package.
	 */
	public function __construct(
		private readonly int $default_item_grams = 0,
		private readonly int $packaging_grams = 0,
	) {}

	/**
	 * Resolve the total weight of a package.
	 *
	 * @param iterable<array{grams: int|null, qty: int}> $items Shippable lines; `grams` is per unit, null when unset.
	 */
	public function resolve( iterable $items ): ResolvedWeight {
		$total   = 0;
		$missing = 0;
		$count   = 0;

		foreach ( $items as $item ) {
			$qty = max( 0, $item['qty'] );
			if ( 0 === $qty ) {
				continue;
			}

			++$count;
			$grams = $item['grams'];

			if ( null === $grams || $grams <= 0 ) {
				++$missing;
				$grams = $this->default_item_grams;
			}

			$total += $grams * $qty;
		}

		if ( $count > 0 ) {
			$total += max( 0, $this->packaging_grams );
		}

		return new ResolvedWeight( $total, $missing );
	}
}

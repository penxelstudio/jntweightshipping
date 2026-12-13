<?php
/**
 * Built-in rate presets.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Admin;

/**
 * Reads data/presets.php and shapes it for the editor.
 */
final class Presets {

	/**
	 * All presets, keyed by ID.
	 *
	 * @return array<string, array{courier: string, zone: string, updated: string, table: array<string, mixed>}>
	 */
	public static function all(): array {
		$presets = require JNT_WEIGHT_SHIPPING_DIR . 'data/presets.php';

		/**
		 * Filters the presets offered in the rate table editor.
		 *
		 * @since 1.0.0
		 *
		 * @param array $presets Presets keyed by ID; each has courier, zone, updated and table (storage format).
		 */
		return (array) apply_filters( 'jnt_weight_shipping_presets', $presets );
	}

	/**
	 * Presets as a list for the editor dropdown.
	 *
	 * @return list<array{id: string, label: string, table: array<string, mixed>}>
	 */
	public static function forEditor(): array {
		$list = array();
		foreach ( self::all() as $id => $preset ) {
			$list[] = array(
				'id'    => (string) $id,
				/* translators: 1: courier, 2: zone, 3: year-month the rates were captured */
				'label' => sprintf( __( '%1$s · %2$s (%3$s)', 'jnt-weight-shipping' ), $preset['courier'], $preset['zone'], $preset['updated'] ),
				'table' => $preset['table'],
			);
		}
		return $list;
	}
}

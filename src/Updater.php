<?php
/**
 * Self-hosted updates from the Penxel Studio website.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping;

use YahnisElsts\PluginUpdateChecker\v6\PucFactory;

/**
 * The plugin is not on WordPress.org, so updates come from an update.json
 * published next to the zip on penxelstudio.com.
 *
 * The `Update URI` header in the main file stops WordPress.org from ever
 * offering a same-named plugin as an "update" to this one.
 */
final class Updater {

	/**
	 * Register the update checker.
	 *
	 * @param string $plugin_file Absolute path to the main plugin file.
	 * @param string $metadata_url URL of update.json.
	 */
	public static function register( string $plugin_file, string $metadata_url ): void {
		// Local dev sites have no reason to poll the live feed (and would log 404s before the first release).
		if ( 'local' === wp_get_environment_type() ) {
			$metadata_url = '';
		}

		/**
		 * Filters the update metadata URL (e.g. to point a staging site at a test feed).
		 * Empty by default on `local` environments; return an empty string to switch checks off.
		 *
		 * @since 1.0.0
		 *
		 * @param string $metadata_url URL of update.json.
		 */
		$metadata_url = (string) apply_filters( 'jnt_weight_shipping_update_url', $metadata_url );

		if ( '' === $metadata_url || ! class_exists( PucFactory::class ) ) {
			return;
		}

		PucFactory::buildUpdateChecker( $metadata_url, $plugin_file, 'jnt-weight-shipping' );
	}
}

<?php
/**
 * Updates from the plugin's GitHub Releases.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping;

use YahnisElsts\PluginUpdateChecker\v6\PucFactory;
use YahnisElsts\PluginUpdateChecker\v6p0\Vcs\Api;
use YahnisElsts\PluginUpdateChecker\v6p0\Vcs\GitHubApi;
use YahnisElsts\PluginUpdateChecker\v6p0\Vcs\PluginUpdateChecker;

/**
 * The plugin is not on WordPress.org. penxelstudio.com serves the zip from
 * the GitHub Releases of the public repo, so sites read new versions from the
 * same place: the latest release and its attached zip.
 *
 * Only the attached build zip is accepted. GitHub's auto-generated source
 * archive has no `vendor/` folder and would break the plugin if installed.
 *
 * The `Update URI` header in the main file stops WordPress.org from ever
 * offering a same-named plugin as an "update" to this one.
 */
final class Updater {

	/**
	 * Name of the zip `composer build` makes and each GitHub release carries.
	 */
	private const ASSET_PATTERN = '/^jnt-weight-shipping-[0-9][0-9A-Za-z.\-]*\.zip$/';

	/**
	 * Register the update checker.
	 *
	 * @param string $plugin_file Absolute path to the main plugin file.
	 * @param string $repository_url GitHub repository URL.
	 */
	public static function register( string $plugin_file, string $repository_url ): void {
		// Local dev sites have no reason to poll GitHub (and would use up its API rate limit).
		if ( 'local' === wp_get_environment_type() ) {
			$repository_url = '';
		}

		/**
		 * Filters the GitHub repository updates are read from (e.g. to point a staging site at a fork).
		 * Empty by default on `local` environments; return an empty string to switch checks off.
		 *
		 * @since 1.0.0
		 * @since 1.0.1 A GitHub repository URL instead of an update.json URL.
		 *
		 * @param string $repository_url GitHub repository URL.
		 */
		$repository_url = (string) apply_filters( 'jnt_weight_shipping_update_url', $repository_url );

		if ( '' === $repository_url || ! class_exists( PucFactory::class ) ) {
			return;
		}

		$checker = PucFactory::buildUpdateChecker( $repository_url, $plugin_file, 'jnt-weight-shipping' );

		if ( $checker instanceof PluginUpdateChecker ) {
			$api = $checker->getVcsApi();
			if ( $api instanceof GitHubApi ) {
				$api->enableReleaseAssets( self::ASSET_PATTERN, Api::REQUIRE_RELEASE_ASSETS );
			}
		}
	}
}

<?php
/**
 * Prints update.json (plugin-update-checker format) from the plugin header and CHANGELOG.md.
 *
 *     php bin/make-update-json.php <plugin-root> <version> <download-url>
 *
 * Runs without WordPress, during the build.
 *
 * @package Penxel\JntWeightShipping
 */

if ( PHP_SAPI !== 'cli' || $argc < 4 ) {
	fwrite( STDERR, "Usage: php bin/make-update-json.php <plugin-root> <version> <download-url>\n" );
	exit( 1 );
}

[ , $root, $version, $download_url ] = $argv;

$main = (string) file_get_contents( $root . '/jnt-weight-shipping.php' );

/**
 * Read one header field from the main plugin file.
 *
 * @param string $main  File contents.
 * @param string $field Header name.
 */
function jnt_ws_header( string $main, string $field ): string {
	return preg_match( '/^\s*\*\s*' . preg_quote( $field, '/' ) . ':\s*(.+)$/mi', $main, $m ) ? trim( $m[1] ) : '';
}

$changelog = (string) file_get_contents( $root . '/CHANGELOG.md' );
$sections  = array();
foreach ( preg_split( '/^## /m', $changelog ) as $chunk ) {
	if ( ! preg_match( '/^\[([^\]]+)\][^\n]*\n(.*)$/s', $chunk, $m ) ) {
		continue;
	}
	$items = array();
	foreach ( preg_split( '/\n/', trim( $m[2] ) ) as $line ) {
		if ( preg_match( '/^###\s+(.+)/', $line, $h ) ) {
			$items[] = '<h4>' . htmlspecialchars( $h[1] ) . '</h4>';
		} elseif ( preg_match( '/^[-*]\s+(.+)/', $line, $li ) ) {
			$items[] = '<li>' . htmlspecialchars( $li[1] ) . '</li>';
		}
	}
	$html       = preg_replace( '/(<li>.*?<\/li>)+/s', '<ul>$0</ul>', implode( '', $items ) );
	$sections[] = '<h3>' . htmlspecialchars( $m[1] ) . '</h3>' . $html;
}

$readme      = is_readable( $root . '/README.md' ) ? (string) file_get_contents( $root . '/README.md' ) : '';
// First paragraph after the H1.
$description = preg_match( '/\A#[^\n]*\n+([^\n]+(?:\n[^\n#>-][^\n]*)*)/', $readme, $d ) ? trim( $d[1] ) : jnt_ws_header( $main, 'Description' );

$data = array(
	'name'          => jnt_ws_header( $main, 'Plugin Name' ),
	'slug'          => 'jnt-weight-shipping',
	'version'       => $version,
	'download_url'  => $download_url,
	'homepage'      => jnt_ws_header( $main, 'Plugin URI' ),
	'author'        => jnt_ws_header( $main, 'Author' ),
	'author_homepage' => jnt_ws_header( $main, 'Author URI' ),
	'requires'      => jnt_ws_header( $main, 'Requires at least' ),
	'requires_php'  => jnt_ws_header( $main, 'Requires PHP' ),
	'tested'        => getenv( 'WP_TESTED_UP_TO' ) ? getenv( 'WP_TESTED_UP_TO' ) : '7.1',
	'last_updated'  => gmdate( 'Y-m-d H:i:s' ),
	'sections'      => array(
		'description' => '<p>' . htmlspecialchars( $description ) . '</p>',
		'changelog'   => implode( '', array_slice( $sections, 0, 5 ) ),
	),
);

echo json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n"; // phpcs:ignore

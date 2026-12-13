<?php
/**
 * Writes build/editor-harness.html: the rate table editor outside wp-admin,
 * with the real config (strings, presets) and a canned paste response taken
 * from the real parser. For browser testing without logging in. Never ships.
 *
 *     wp eval-file <plugin>/bin/editor-harness.php
 *
 * @package Penxel\JntWeightShipping
 */

defined( 'ABSPATH' ) || exit;

use Penxel\JntWeightShipping\Admin\EditorStrings;
use Penxel\JntWeightShipping\Admin\Presets;
use Penxel\JntWeightShipping\Domain\RateTable;
use Penxel\JntWeightShipping\Support\SpreadsheetParser;

$dir   = dirname( __DIR__ );
$paste = "\tWEIGHT (KG)\tSAME CITY (KLANG VALLEY)\tPENINSULAR MALAYSIA\tSARAWAK\tSABAH\n"
	. "1\t0.00-0.50\tRM8.00\tRM12.00\tRM13.00\tRM15.00\n"
	. "2\t0.51-1.00\tRM8.00\tRM12.00\tRM13.00\tRM15.00\n"
	. "3\t1.01-1.50\tRM9.00\tRM14.00\tRM19.00\tRM21.00\n"
	. "\t10.00KG ABOVE\tRM1.00 per KG\tRM2.00 per KG\tRM6.00 per 0.5KG\tRM6.00 per 0.5KG";

$parser  = new SpreadsheetParser();
$parsed  = $parser->parse( $paste );
$columns = array();
for ( $i = 0; $i < $parsed['columns']; $i++ ) {
	$columns[] = array(
		'label' => $parsed['headers'][ $i ] ?? '',
		'table' => RateTable::fromArray( $parser->toTable( $parsed, $i ) )->toArray(),
		'valid' => true,
	);
}

$config = array(
	'table'    => null,
	'presets'  => Presets::forEditor(),
	'currency' => 'RM',
	'ajax'     => array(
		'url'    => 'mock://parse',
		'nonce'  => 'mock',
		'action' => 'mock',
	),
	'i18n'     => EditorStrings::all(),
);

$html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Editor harness</title>'
	. '<link rel="stylesheet" href="http://wptester.test/wp-admin/css/common.min.css">'
	. '<link rel="stylesheet" href="http://wptester.test/wp-admin/css/forms.min.css">'
	. '<link rel="stylesheet" href="http://wptester.test/wp-includes/css/buttons.min.css">'
	. '<style>' . file_get_contents( $dir . '/assets/css/admin.css' ) . ' body{background:#f0f0f1;padding:24px;font:13px/1.5 -apple-system,sans-serif}</style>' // phpcs:ignore WordPress.WP.AlternativeFunctions
	. '</head><body class="wp-core-ui"><form id="mainform" onsubmit="event.preventDefault();document.getElementById(\'posted\').textContent=document.getElementById(\'f\').value;">'
	. '<table class="form-table"><tbody><tr><th>Rate table</th><td>'
	. '<input type="hidden" id="f" name="f" value="">'
	. '<div class="jnt-ws-editor" data-input="f" data-config="' . esc_attr( (string) wp_json_encode( $config ) ) . '"></div>'
	. '</td></tr></tbody></table><p><button class="button button-primary">Save changes</button></p><pre id="posted"></pre></form>'
	. '<script>window.__paste=' . wp_json_encode( $paste ) . ';var r=' . wp_json_encode( array( 'success' => true, 'data' => array( 'columns' => $columns ) ) ) . ';window.fetch=function(){return Promise.resolve({json:function(){return r;}});};</script>'
	. '<script>' . file_get_contents( $dir . '/assets/js/calculator.js' ) . '</script>' // phpcs:ignore WordPress.WP.AlternativeFunctions
	. '<script>' . file_get_contents( $dir . '/assets/js/editor.js' ) . '</script>' // phpcs:ignore WordPress.WP.AlternativeFunctions
	. '</body></html>';

wp_mkdir_p( $dir . '/build' );
file_put_contents( $dir . '/build/editor-harness.html', $html ); // phpcs:ignore WordPress.WP.AlternativeFunctions
WP_CLI::success( 'build/editor-harness.html' );

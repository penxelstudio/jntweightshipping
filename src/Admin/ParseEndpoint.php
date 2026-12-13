<?php
/**
 * AJAX endpoint for "Paste from spreadsheet".
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Admin;

use Penxel\JntWeightShipping\Domain\InvalidRateTable;
use Penxel\JntWeightShipping\Domain\RateTable;
use Penxel\JntWeightShipping\Support\SpreadsheetParser;

/**
 * Parses pasted text server-side so PHP and the editor share one tested parser.
 */
final class ParseEndpoint {

	public const ACTION = 'jnt_weight_shipping_parse';

	/**
	 * Register the AJAX handler.
	 */
	public static function register(): void {
		add_action( 'wp_ajax_' . self::ACTION, array( self::class, 'handle' ) );
	}

	/**
	 * Handle the request: returns one ready-to-use table per price column.
	 */
	public static function handle(): void {
		check_ajax_referer( self::ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'jnt-weight-shipping' ) ), 403 );
		}

		// Raw text is only parsed into numbers, never stored or echoed; tabs must survive.
		$text = isset( $_POST['text'] ) ? (string) wp_unslash( $_POST['text'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$text = wp_check_invalid_utf8( substr( $text, 0, 50000 ) );

		$parser  = new SpreadsheetParser();
		$parsed  = $parser->parse( $text );
		$columns = array();

		for ( $i = 0; $i < $parsed['columns']; $i++ ) {
			$table = $parser->toTable( $parsed, $i );
			try {
				$table = RateTable::fromArray( $table )->toArray();
				$valid = true;
			} catch ( InvalidRateTable $e ) {
				$valid = false;
			}

			$columns[] = array(
				'label' => $parsed['headers'][ $i ] ?? '',
				'table' => $table,
				'valid' => $valid,
			);
		}

		wp_send_json_success( array( 'columns' => $columns ) );
	}
}

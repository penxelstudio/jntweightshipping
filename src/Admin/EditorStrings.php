<?php
/**
 * Translated strings for the editor and validation errors.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Admin;

use Penxel\JntWeightShipping\Domain\InvalidRateTable;

/**
 * All user-facing copy for the rate table, in one place so PHP and JS say the same thing.
 */
final class EditorStrings {

	/**
	 * Strings passed to the JS editor.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return array(
			'uptoKg'          => __( 'Up to (kg)', 'jnt-weight-shipping' ),
			/* translators: %s: currency symbol, e.g. RM */
			'price'           => __( 'Price (%s)', 'jnt-weight-shipping' ),
			'addRow'          => __( 'Add row', 'jnt-weight-shipping' ),
			/* translators: %d: row number */
			'removeRow'       => __( 'Remove row %d', 'jnt-weight-shipping' ),
			'clear'           => __( 'Clear table', 'jnt-weight-shipping' ),
			'confirmClear'    => __( 'Remove every row from this table?', 'jnt-weight-shipping' ),
			'emptyTable'      => __( 'No rows yet. Add a row, paste from a spreadsheet, or load a preset.', 'jnt-weight-shipping' ),
			'excessEnable'    => __( 'Charge for weight above the table', 'jnt-weight-shipping' ),
			/* translators: 1: weight in kg, 2: currency symbol */
			'excessAbove'     => __( 'Above %1$s kg, add %2$s', 'jnt-weight-shipping' ),
			'excessEvery'     => __( 'for every', 'jnt-weight-shipping' ),
			'kg'              => __( 'kg', 'jnt-weight-shipping' ),
			'roundingLabel'   => __( 'Partial step', 'jnt-weight-shipping' ),
			'roundCeil'       => __( 'Charge a full step (courier standard)', 'jnt-weight-shipping' ),
			'roundRound'      => __( 'Round to the nearest step', 'jnt-weight-shipping' ),
			'roundNone'       => __( 'Charge pro-rata', 'jnt-weight-shipping' ),
			'excessOff'       => __( 'Without this rule, packages heavier than the last row will not be offered this method.', 'jnt-weight-shipping' ),
			'paste'           => __( 'Paste from spreadsheet', 'jnt-weight-shipping' ),
			'pasteTitle'      => __( 'Paste from a spreadsheet', 'jnt-weight-shipping' ),
			'pasteHelp'       => __( 'Copy the weight column and one or more price columns from Google Sheets or Excel (the "above" row too, if you have one) and paste them here.', 'jnt-weight-shipping' ),
			'pasteRead'       => __( 'Read data', 'jnt-weight-shipping' ),
			'pasteColumn'     => __( 'Price column to import', 'jnt-weight-shipping' ),
			/* translators: %d: column number */
			'pasteColumnN'    => __( 'Column %d', 'jnt-weight-shipping' ),
			/* translators: 1: number of rows, 2: last weight in kg */
			'pasteFound'      => __( '%1$d rows found, up to %2$s kg.', 'jnt-weight-shipping' ),
			'pasteExcess'     => __( 'Excess rule found:', 'jnt-weight-shipping' ),
			'pasteNoExcess'   => __( 'No excess rule found in the pasted text.', 'jnt-weight-shipping' ),
			'pasteNothing'    => __( 'No weight and price rows were found. Check that you copied the weight column next to a price column.', 'jnt-weight-shipping' ),
			'pasteImport'     => __( 'Replace table with this data', 'jnt-weight-shipping' ),
			'pasteError'      => __( 'Could not read the data. Please try again.', 'jnt-weight-shipping' ),
			'cancel'          => __( 'Cancel', 'jnt-weight-shipping' ),
			'preset'          => __( 'Preset', 'jnt-weight-shipping' ),
			'presetChoose'    => __( 'Choose a preset…', 'jnt-weight-shipping' ),
			'presetLoad'      => __( 'Load preset', 'jnt-weight-shipping' ),
			'confirmReplace'  => __( 'Replace the current table? Unsaved rows will be lost.', 'jnt-weight-shipping' ),
			'previewTitle'    => __( 'Try a weight', 'jnt-weight-shipping' ),
			'previewPlace'    => __( 'e.g. 12.3', 'jnt-weight-shipping' ),
			/* translators: 1: row number, 2: weight limit in kg */
			'previewRow'      => __( 'Row %1$d (up to %2$s kg)', 'jnt-weight-shipping' ),
			/* translators: 1: units, 2: price per unit, 3: step in kg */
			'previewExcess'   => __( '%1$s × %2$s per %3$s kg', 'jnt-weight-shipping' ),
			'previewHidden'   => __( 'Not offered: heavier than the table and no excess rule.', 'jnt-weight-shipping' ),
			'previewInvalid'  => __( 'Fix the table to see a price.', 'jnt-weight-shipping' ),
			'errNotAscending' => __( 'Must be heavier than the row above.', 'jnt-weight-shipping' ),
			'errWeight'       => __( 'Enter a weight above 0.', 'jnt-weight-shipping' ),
			'errPrice'        => __( 'Enter a price of 0 or more.', 'jnt-weight-shipping' ),
			'errStep'         => __( 'Step must be above 0.', 'jnt-weight-shipping' ),
			'errRate'         => __( 'Enter a price of 0 or more.', 'jnt-weight-shipping' ),
			/* translators: %d: number of problems */
			'errSummary'      => __( 'Fix %d problem(s) in the rate table before saving.', 'jnt-weight-shipping' ),
		);
	}

	/**
	 * One translated sentence listing every validation problem.
	 *
	 * @param InvalidRateTable $e Validation failure.
	 */
	public static function errorSummary( InvalidRateTable $e ): string {
		$messages = array();

		foreach ( $e->errors as $error ) {
			$row = $error['row'];

			$messages[] = match ( $error['code'] ) {
				/* translators: %d: row number */
				InvalidRateTable::INVALID_WEIGHT   => sprintf( __( 'Row %d: enter a weight above 0.', 'jnt-weight-shipping' ), $row ),
				/* translators: %d: row number */
				InvalidRateTable::NOT_ASCENDING    => sprintf( __( 'Row %d: weight must be heavier than the row above.', 'jnt-weight-shipping' ), $row ),
				/* translators: %d: row number */
				InvalidRateTable::INVALID_PRICE    => sprintf( __( 'Row %d: enter a price of 0 or more.', 'jnt-weight-shipping' ), $row ),
				InvalidRateTable::INVALID_STEP     => __( 'Excess rule: the step must be above 0 kg.', 'jnt-weight-shipping' ),
				InvalidRateTable::INVALID_RATE     => __( 'Excess rule: enter a price of 0 or more.', 'jnt-weight-shipping' ),
				InvalidRateTable::INVALID_ROUNDING => __( 'Excess rule: choose how to charge a partial step.', 'jnt-weight-shipping' ),
				default                            => __( 'The rate table needs at least one row.', 'jnt-weight-shipping' ),
			};
		}

		return __( 'Rate table not saved.', 'jnt-weight-shipping' ) . ' ' . implode( ' ', $messages );
	}
}

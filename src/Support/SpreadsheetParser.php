<?php
/**
 * Paste-from-spreadsheet parser.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Support;

use Penxel\JntWeightShipping\Domain\Money;
use Penxel\JntWeightShipping\Domain\Weight;

/**
 * Turns text copied from Google Sheets / Excel into rate table rows.
 *
 * Understands courier sheets as they are usually written:
 *
 *     WEIGHT (KG)   SAME CITY   PENINSULAR   SARAWAK
 *     0.00-0.50     RM8.00      RM12.00      RM13.00
 *     ...
 *     10.00KG ABOVE RM1.00 per KG   RM2.00 per KG   RM6.00 per 0.5KG
 *
 * Every price column is kept, so the admin can pick which zone to import.
 */
final class SpreadsheetParser {

	private const RANGE  = '/^(\d+(?:[.,]\d+)?)\s*(?:kg)?\s*(?:-|–|—|~|to|hingga)\s*(\d+(?:[.,]\d+)?)\s*(?:kg)?$/iu';
	private const SINGLE = '/^(?:(?:up\s*to|upto|sehingga|<=|≤)\s*)?(\d+(?:[.,]\d+)?)\s*(?:kg)?$/iu';
	private const ABOVE  = '/\b(above|over|lebih|more|>)\b|^>|\+$/iu';
	private const PER    = '/^(?:rm|myr)?\s*(\d[\d,]*(?:\.\d+)?)\s*(?:\/|per|setiap|for\s+every|every)\s*(\d+(?:[.,]\d+)?)?\s*(kg|g)\b/iu';

	/**
	 * Parse pasted text.
	 *
	 * @param string $text Raw pasted text.
	 * @return array{
	 *     columns: int,
	 *     headers: list<string>,
	 *     rows: list<array{upto: int, prices: list<int|null>}>,
	 *     excess: list<array{step: int, rate: int}|null>
	 * }
	 */
	public function parse( string $text ): array {
		$rows    = array();
		$excess  = array();
		$headers = array();
		$columns = 0;

		$lines = preg_split( '/\r\n|\r|\n/', $text );

		foreach ( false === $lines ? array() : $lines as $line ) {
			$cells = $this->cells( $line );
			if ( array() === $cells ) {
				continue;
			}

			$joined = implode( ' ', $cells );

			if ( preg_match( self::ABOVE, $joined ) && preg_match( '/per|setiap|every|\//iu', $joined ) ) {
				$rules = array();
				foreach ( $cells as $cell ) {
					$rule = $this->perRule( $cell );
					if ( null !== $rule ) {
						$rules[] = $rule;
					}
				}
				if ( array() !== $rules ) {
					$excess  = $rules;
					$columns = max( $columns, count( $rules ) );
				}
				continue;
			}

			$weight_at = null;
			$upto      = null;
			foreach ( $cells as $i => $cell ) {
				if ( preg_match( self::RANGE, $cell, $m ) ) {
					$weight_at = $i;
					$upto      = Weight::kgToGrams( $m[2] );
					break;
				}
			}

			// No range cell: the first plain number is the weight, unless it is a lone row index.
			if ( null === $weight_at ) {
				foreach ( $cells as $i => $cell ) {
					if ( preg_match( self::SINGLE, $cell, $m ) && ! preg_match( '/^rm|^myr/i', $cell ) ) {
						$weight_at = $i;
						$upto      = Weight::kgToGrams( $m[1] );
						break;
					}
				}
			}

			if ( null === $weight_at || null === $upto || $upto <= 0 ) {
				if ( array() === $rows ) {
					$headers = $cells;
				}
				continue;
			}

			$prices = array();
			foreach ( array_slice( $cells, $weight_at + 1 ) as $cell ) {
				$prices[] = Money::toCents( $cell );
			}

			if ( array() === array_filter( $prices, static fn ( ?int $p ): bool => null !== $p ) ) {
				continue;
			}

			$rows[]  = array(
				'upto'   => $upto,
				'prices' => $prices,
			);
			$columns = max( $columns, count( $prices ) );
		}

		// Header cells that sit above the price columns, aligned to the right.
		$headers = array_slice( $headers, -$columns );
		if ( count( $headers ) !== $columns ) {
			$headers = array();
		}

		return array(
			'columns' => $columns,
			'headers' => $headers,
			'rows'    => $rows,
			'excess'  => array_pad( $excess, $columns, null ),
		);
	}

	/**
	 * Build a rate table (storage format) for one price column.
	 *
	 * Rows with no price in that column are skipped.
	 *
	 * @param array{rows: list<array{upto: int, prices: list<int|null>}>, excess: list<array{step: int, rate: int}|null>} $parsed Output of parse().
	 * @param int                                                                                                         $column 0-based price column.
	 * @return array{rows: list<array{upto: int, price: string}>, excess: array{step: int, rate: string, rounding: string}|null}
	 */
	public function toTable( array $parsed, int $column ): array {
		$rows = array();
		foreach ( $parsed['rows'] as $row ) {
			$price = $row['prices'][ $column ] ?? null;
			if ( null === $price ) {
				continue;
			}
			$rows[] = array(
				'upto'  => $row['upto'],
				'price' => Money::format( $price ),
			);
		}

		$rule = $parsed['excess'][ $column ] ?? null;

		return array(
			'rows'   => $rows,
			'excess' => null === $rule ? null : array(
				'step'     => $rule['step'],
				'rate'     => Money::format( $rule['rate'] ),
				'rounding' => 'ceil',
			),
		);
	}

	/**
	 * Split a line into trimmed, non-empty cells.
	 *
	 * @param string $line One line of pasted text.
	 * @return list<string>
	 */
	private function cells( string $line ): array {
		if ( str_contains( $line, "\t" ) ) {
			$parts = explode( "\t", $line );
		} elseif ( str_contains( $line, ';' ) ) {
			$parts = explode( ';', $line );
		} elseif ( preg_match( '/,\s*(rm|myr|\d)/i', $line ) && ! preg_match( '/\d,\d{3}\b/', $line ) ) {
			$parts = str_getcsv( $line, ',', '"', '' );
		} else {
			$parts = preg_split( '/\s{2,}/', trim( $line ) );
			if ( false !== $parts && count( $parts ) === 1 ) {
				$parts = preg_split( '/\s+(?=(?:rm|myr)?\s*\d)/i', trim( $line ) );
			}
		}

		$cells = array();
		foreach ( (array) $parts as $part ) {
			$part = trim( (string) $part, " \t\"'\xC2\xA0" );
			if ( '' !== $part ) {
				$cells[] = $part;
			}
		}

		return $cells;
	}

	/**
	 * Parse "RM2.00 per KG", "RM6.00 per 0.5KG", "RM1 / 500g".
	 *
	 * @param string $cell Cell text.
	 * @return array{step: int, rate: int}|null
	 */
	private function perRule( string $cell ): ?array {
		if ( ! preg_match( self::PER, trim( $cell ), $m ) ) {
			return null;
		}

		$rate   = Money::toCents( $m[1] );
		$amount = '' !== $m[2] ? $m[2] : '1';
		$step   = 'g' === strtolower( $m[3] ) ? (int) $amount : Weight::kgToGrams( $amount );

		if ( null === $rate || null === $step || $step <= 0 ) {
			return null;
		}

		return array(
			'step' => $step,
			'rate' => $rate,
		);
	}
}

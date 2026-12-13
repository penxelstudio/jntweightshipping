<?php
/**
 * Rate table: base rows plus an optional excess rule.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Domain;

/**
 * Immutable, always-valid rate table.
 *
 * Storage format (JSON in the shipping instance settings):
 *
 *     {
 *       "rows":   [ { "upto": 500, "price": "12.00" }, ... ],
 *       "excess": { "step": 1000, "rate": "2.00", "rounding": "ceil" } | null
 *     }
 *
 * `upto` and `step` are grams; `price` and `rate` are decimal strings in store currency.
 */
final class RateTable {

	/**
	 * Constructor. Use {@see self::fromArray()} for untrusted input.
	 *
	 * @param RateRow[]       $rows   Rows sorted by strictly ascending upper bound (never empty).
	 * @param ExcessRule|null $excess Rule for weight beyond the last row.
	 *
	 * @phpstan-param non-empty-list<RateRow> $rows
	 */
	private function __construct(
		public readonly array $rows,
		public readonly ?ExcessRule $excess,
	) {}

	/**
	 * Build from the storage format, validating everything.
	 *
	 * @param array<mixed> $data Decoded storage array.
	 * @throws InvalidRateTable When any row or the excess rule is invalid.
	 */
	public static function fromArray( array $data ): self {
		$errors = array();
		$rows   = array();
		$input  = isset( $data['rows'] ) && is_array( $data['rows'] ) ? array_values( $data['rows'] ) : array();

		if ( array() === $input ) {
			$errors[] = array(
				'code' => InvalidRateTable::NO_ROWS,
				'row'  => null,
			);
		}

		$previous = null;
		foreach ( $input as $index => $row ) {
			$number = $index + 1;
			$upto   = is_array( $row ) ? self::toInt( $row['upto'] ?? null ) : null;
			$price  = is_array( $row ) && isset( $row['price'] ) && is_scalar( $row['price'] ) ? Money::toCents( (string) $row['price'] ) : null;

			if ( null === $upto || $upto <= 0 ) {
				$errors[] = array(
					'code' => InvalidRateTable::INVALID_WEIGHT,
					'row'  => $number,
				);
			} elseif ( null !== $previous && $upto <= $previous ) {
				$errors[] = array(
					'code' => InvalidRateTable::NOT_ASCENDING,
					'row'  => $number,
				);
			}

			if ( null === $price || $price < 0 ) {
				$errors[] = array(
					'code' => InvalidRateTable::INVALID_PRICE,
					'row'  => $number,
				);
			}

			if ( null !== $upto && $upto > 0 ) {
				$previous = max( $previous ?? 0, $upto );
			}

			if ( null !== $upto && null !== $price ) {
				$rows[] = new RateRow( $upto, $price );
			}
		}

		$excess = null;
		if ( isset( $data['excess'] ) && is_array( $data['excess'] ) ) {
			$step     = self::toInt( $data['excess']['step'] ?? null );
			$rate_raw = $data['excess']['rate'] ?? null;
			$rate     = is_scalar( $rate_raw ) ? Money::toCents( (string) $rate_raw ) : null;
			$rounding = Rounding::tryFrom( (string) ( $data['excess']['rounding'] ?? Rounding::Ceil->value ) );

			if ( null === $step || $step <= 0 ) {
				$errors[] = array(
					'code' => InvalidRateTable::INVALID_STEP,
					'row'  => null,
				);
			}
			if ( null === $rate || $rate < 0 ) {
				$errors[] = array(
					'code' => InvalidRateTable::INVALID_RATE,
					'row'  => null,
				);
			}
			if ( null === $rounding ) {
				$errors[] = array(
					'code' => InvalidRateTable::INVALID_ROUNDING,
					'row'  => null,
				);
			}

			if ( null !== $step && $step > 0 && null !== $rate && $rate >= 0 && null !== $rounding ) {
				$excess = new ExcessRule( $step, $rate, $rounding );
			}
		}

		if ( array() !== $errors || array() === $rows ) {
			throw new InvalidRateTable( $errors );
		}

		return new self( $rows, $excess );
	}

	/**
	 * Build from a JSON string in the storage format.
	 *
	 * @param string $json JSON document.
	 * @throws InvalidRateTable When the JSON is malformed or invalid.
	 */
	public static function fromJson( string $json ): self {
		$data = json_decode( $json, true );

		if ( ! is_array( $data ) ) {
			throw new InvalidRateTable(
				array(
					array(
						'code' => InvalidRateTable::NO_ROWS,
						'row'  => null,
					),
				)
			);
		}

		return self::fromArray( $data );
	}

	/**
	 * Serialise to the storage format.
	 *
	 * @return array{rows: list<array{upto: int, price: string}>, excess: array{step: int, rate: string, rounding: string}|null}
	 */
	public function toArray(): array {
		return array(
			'rows'   => array_map(
				static fn ( RateRow $row ): array => array(
					'upto'  => $row->upto_grams,
					'price' => Money::format( $row->price_cents ),
				),
				$this->rows
			),
			'excess' => null === $this->excess ? null : array(
				'step'     => $this->excess->step_grams,
				'rate'     => Money::format( $this->excess->rate_cents ),
				'rounding' => $this->excess->rounding->value,
			),
		);
	}

	/**
	 * Serialise to JSON.
	 */
	public function toJson(): string {
		// Plain json_encode keeps the domain layer free of WordPress.
		return (string) json_encode( $this->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
	}

	/**
	 * The last (heaviest) row: the point where the excess rule starts.
	 */
	public function lastRow(): RateRow {
		return $this->rows[ count( $this->rows ) - 1 ];
	}

	/**
	 * Accept ints, numeric strings and whole floats; reject everything else.
	 *
	 * @param mixed $value Raw value.
	 */
	private static function toInt( mixed $value ): ?int {
		if ( is_int( $value ) ) {
			return $value;
		}

		if ( ( is_string( $value ) || is_float( $value ) ) && is_numeric( $value ) && floor( (float) $value ) === (float) $value ) {
			return (int) $value;
		}

		return null;
	}
}

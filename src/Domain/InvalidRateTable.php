<?php
/**
 * Validation failure for a rate table.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Domain;

use InvalidArgumentException;

/**
 * Carries every problem found, not just the first, so the admin can fix them in one go.
 *
 * Errors are codes rather than sentences: the domain stays free of WordPress,
 * and the admin layer turns codes into translated messages.
 */
final class InvalidRateTable extends InvalidArgumentException {

	public const NO_ROWS          = 'no_rows';
	public const INVALID_WEIGHT   = 'invalid_weight';
	public const INVALID_PRICE    = 'invalid_price';
	public const NOT_ASCENDING    = 'not_ascending';
	public const INVALID_STEP     = 'invalid_step';
	public const INVALID_RATE     = 'invalid_rate';
	public const INVALID_ROUNDING = 'invalid_rounding';

	/**
	 * Constructor.
	 *
	 * @param list<array{code: string, row: int|null}> $errors Problems found; `row` is 1-based.
	 */
	public function __construct( public readonly array $errors ) {
		parent::__construct( 'Invalid rate table: ' . implode( ', ', array_column( $errors, 'code' ) ) );
	}

	/**
	 * Whether a given error code is present (handy in tests).
	 *
	 * @param string   $code Error code.
	 * @param int|null $row  Optional 1-based row number to match.
	 */
	public function has( string $code, ?int $row = null ): bool {
		foreach ( $this->errors as $error ) {
			if ( $error['code'] === $code && ( null === $row || $error['row'] === $row ) ) {
				return true;
			}
		}

		return false;
	}
}

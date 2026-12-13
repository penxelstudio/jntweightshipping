/**
 * J&T Weight Shipping — rate calculator for the admin preview.
 *
 * Mirrors src/Domain/RateCalculator.php exactly: integer grams and integer cents,
 * so the preview can never disagree with checkout. tests/js/calculator.test.cjs
 * runs it against the same J&T fixture as the PHP tests.
 */
( function ( root ) {
	'use strict';

	/**
	 * "RM12.00", "12", "12.345" → cents (round half up on the 3rd decimal), or null.
	 *
	 * @param {string|number} value Price.
	 * @return {number|null} Cents.
	 */
	function toCents( value ) {
		if ( typeof value === 'number' ) {
			return Number.isFinite( value ) ? Math.round( value * 100 ) : null;
		}
		var clean = String( value ).replace( /^\s*(rm|myr)\s*/i, '' ).replace( /[,\s]/g, '' );
		if ( clean === '' || ! /^-?\d+(\.\d+)?$/.test( clean ) ) {
			return null;
		}
		var negative = clean.charAt( 0 ) === '-';
		clean = clean.replace( /^-/, '' );
		var parts = clean.split( '.' );
		var fraction = ( ( parts[ 1 ] || '0' ) + '000' ).slice( 0, 3 );
		var cents = parseInt( parts[ 0 ], 10 ) * 100 + parseInt( fraction.slice( 0, 2 ), 10 );
		if ( parseInt( fraction.charAt( 2 ), 10 ) >= 5 ) {
			cents += 1;
		}
		return negative ? -cents : cents;
	}

	/**
	 * Kilograms → grams, or null.
	 *
	 * @param {string|number} kg Weight in kg.
	 * @return {number|null} Grams.
	 */
	function kgToGrams( kg ) {
		var clean = String( kg ).trim().replace( /\s*kg\s*$/i, '' ).replace( ',', '.' );
		if ( clean === '' || isNaN( Number( clean ) ) ) {
			return null;
		}
		return Math.round( Number( clean ) * 1000 );
	}

	/**
	 * Grams → trimmed kg string.
	 *
	 * @param {number} grams Grams.
	 * @return {string} e.g. "0.5".
	 */
	function gramsToKg( grams ) {
		return String( Number( ( grams / 1000 ).toFixed( 3 ) ) );
	}

	/**
	 * Cents → "12.50".
	 *
	 * @param {number} cents Cents.
	 * @return {string} Decimal string.
	 */
	function formatCents( cents ) {
		var sign = cents < 0 ? '-' : '';
		var abs = Math.abs( cents );
		var rest = abs % 100;
		return sign + Math.floor( abs / 100 ) + '.' + ( rest < 10 ? '0' : '' ) + rest;
	}

	/**
	 * Chargeable steps for an excess weight (see Rounding::units()).
	 *
	 * @param {string} rounding    ceil | round | none.
	 * @param {number} excessGrams Weight above the table.
	 * @param {number} stepGrams   Step size.
	 * @return {number} Units.
	 */
	function units( rounding, excessGrams, stepGrams ) {
		if ( excessGrams <= 0 ) {
			return 0;
		}
		if ( rounding === 'round' ) {
			return Math.floor( ( 2 * excessGrams + stepGrams ) / ( 2 * stepGrams ) );
		}
		if ( rounding === 'none' ) {
			return excessGrams / stepGrams;
		}
		return Math.floor( ( excessGrams + stepGrams - 1 ) / stepGrams );
	}

	/**
	 * Price a weight against a table in the storage format.
	 *
	 * @param {number} grams Weight in grams.
	 * @param {{rows: Array<{upto: number, price: string}>, excess: ?{step: number, rate: string, rounding: string}}} table Table.
	 * @return {?{cost: number, rowIndex: number, excessUnits: number, excessGrams: ?number}} Quote (cost in cents), or null.
	 */
	function quote( grams, table ) {
		grams = Math.max( 0, grams );
		var rows = table.rows;

		for ( var i = 0; i < rows.length; i++ ) {
			if ( grams <= rows[ i ].upto ) {
				return { cost: toCents( rows[ i ].price ), rowIndex: i, excessUnits: 0, excessGrams: null };
			}
		}

		if ( ! table.excess ) {
			return null;
		}

		var last = rows[ rows.length - 1 ];
		var excessGrams = grams - last.upto;
		var u = units( table.excess.rounding || 'ceil', excessGrams, table.excess.step );
		var cost = toCents( last.price ) + Math.round( u * toCents( table.excess.rate ) );

		return { cost: cost, rowIndex: rows.length - 1, excessUnits: u, excessGrams: excessGrams };
	}

	var api = {
		toCents: toCents,
		kgToGrams: kgToGrams,
		gramsToKg: gramsToKg,
		formatCents: formatCents,
		units: units,
		quote: quote,
	};

	if ( typeof module !== 'undefined' && module.exports ) {
		module.exports = api;
	} else {
		root.JntWsCalculator = api;
	}
} )( typeof window !== 'undefined' ? window : globalThis );

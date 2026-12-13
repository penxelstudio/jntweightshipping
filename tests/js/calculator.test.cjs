/**
 * Parity test: the admin preview calculator must price every fixture case
 * exactly like the PHP RateCalculator. Run with: node --test tests/js
 */
const test = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const path = require( 'node:path' );
const fixture = require( path.join( __dirname, '..', 'Fixtures', 'jnt-2026.json' ) );
const calc = require( path.join( __dirname, '..', '..', 'assets', 'js', 'calculator.js' ) );

function table( zone ) {
	const data = fixture.zones[ zone ];
	return {
		rows: data.prices.map( ( price, i ) => ( { upto: Math.round( fixture.weights_kg[ i ] * 1000 ), price: String( price ) } ) ),
		excess: { step: Math.round( data.excess.step_kg * 1000 ), rate: String( data.excess.rate ), rounding: 'ceil' },
	};
}

for ( const zone of Object.keys( fixture.zones ) ) {
	test( `${ zone }: every row matches the sheet`, () => {
		const t = table( zone );
		fixture.zones[ zone ].prices.forEach( ( price, i ) => {
			const grams = Math.round( fixture.weights_kg[ i ] * 1000 );
			assert.equal( calc.quote( grams, t ).cost, price * 100, `${ grams }g` );
			if ( i < 19 ) {
				assert.equal( calc.quote( grams + 1, t ).cost, fixture.zones[ zone ].prices[ i + 1 ] * 100, `${ grams + 1 }g` );
			}
		} );
	} );

	test( `${ zone }: excess samples match`, () => {
		const t = table( zone );
		for ( const [ kg, price ] of Object.entries( fixture.zones[ zone ].excess_samples ) ) {
			assert.equal( calc.quote( calc.kgToGrams( kg ), t ).cost, price * 100, `${ kg }kg` );
		}
	} );
}

test( 'rounding modes match PHP', () => {
	const base = { rows: [ { upto: 10000, price: '30' } ] };
	const q = ( rounding, g ) => calc.quote( g, { ...base, excess: { step: 1000, rate: '2', rounding } } ).cost;
	assert.equal( q( 'ceil', 10300 ), 3200 );
	assert.equal( q( 'round', 10300 ), 3000 );
	assert.equal( q( 'none', 10300 ), 3060 );
	assert.equal( q( 'round', 10500 ), 3200 );
	assert.equal( q( 'round', 10499 ), 3000 );
} );

test( 'no excess rule hides the method', () => {
	assert.equal( calc.quote( 1001, { rows: [ { upto: 1000, price: '10' } ], excess: null } ), null );
} );

test( 'money and weight helpers match PHP', () => {
	assert.equal( calc.toCents( 'RM12.00' ), 1200 );
	assert.equal( calc.toCents( 'MYR 1,200.50' ), 120050 );
	assert.equal( calc.toCents( '12.345' ), 1235 );
	assert.equal( calc.toCents( 'abc' ), null );
	assert.equal( calc.formatCents( 5 ), '0.05' );
	assert.equal( calc.kgToGrams( '0.50kg' ), 500 );
	assert.equal( calc.kgToGrams( '1,5' ), 1500 );
	assert.equal( calc.gramsToKg( 10000 ), '10' );
	assert.equal( calc.gramsToKg( 500 ), '0.5' );
} );

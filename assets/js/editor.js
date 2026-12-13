/**
 * J&T Weight Shipping — rate table editor.
 *
 * Builds the editor inside every .jnt-ws-editor element and keeps the hidden
 * input (the only field WooCommerce posts) in sync as JSON in the storage format.
 * PHP re-validates on save; the checks here are for instant feedback only.
 */
( function () {
	'use strict';

	var calc = window.JntWsCalculator;

	/**
	 * Tiny DOM helper.
	 *
	 * @param {string} tag   Tag name.
	 * @param {Object} attrs Attributes / properties.
	 * @param {Array}  kids  Children (nodes or strings).
	 * @return {HTMLElement} Element.
	 */
	function el( tag, attrs, kids ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			var value = attrs[ key ];
			if ( key === 'class' ) {
				node.className = value;
			} else if ( key === 'text' ) {
				node.textContent = value;
			} else if ( key.indexOf( 'on' ) === 0 ) {
				node.addEventListener( key.slice( 2 ), value );
			} else if ( value === true ) {
				node.setAttribute( key, '' );
			} else if ( value !== false && value !== null && value !== undefined ) {
				node.setAttribute( key, value );
			}
		} );
		( kids || [] ).forEach( function ( kid ) {
			node.appendChild( typeof kid === 'string' ? document.createTextNode( kid ) : kid );
		} );
		return node;
	}

	/**
	 * sprintf for %s, %d and %1$s style placeholders.
	 *
	 * @param {string} format Format.
	 * @return {string} Result.
	 */
	function sprintf( format ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return format.replace( /%(?:(\d+)\$)?[sd]/g, function ( match, position ) {
			var value = position ? args[ parseInt( position, 10 ) - 1 ] : args[ i++ ];
			return value === undefined ? '' : String( value );
		} );
	}

	/**
	 * One editor instance.
	 *
	 * @param {HTMLElement} root Container.
	 */
	function Editor( root ) {
		this.root = root;
		this.config = JSON.parse( root.getAttribute( 'data-config' ) || '{}' );
		this.t = this.config.i18n || {};
		this.input = document.getElementById( root.getAttribute( 'data-input' ) );
		this.uid = 'jnt-ws-' + Math.random().toString( 36 ).slice( 2, 8 );
		this.load( this.config.table );
		this.build();
		this.render();
	}

	Editor.prototype.load = function ( table ) {
		table = table || { rows: [], excess: null };
		this.rows = ( table.rows || [] ).map( function ( row ) {
			return { kg: calc.gramsToKg( row.upto ), price: String( row.price ) };
		} );
		this.excess = table.excess
			? { enabled: true, rate: String( table.excess.rate ), stepKg: calc.gramsToKg( table.excess.step ), rounding: table.excess.rounding || 'ceil' }
			: { enabled: ! table.rows || table.rows.length === 0, rate: '', stepKg: '1', rounding: 'ceil' };
	};

	Editor.prototype.build = function () {
		var self = this;
		var t = this.t;
		var currency = this.config.currency || '';

		// Toolbar: paste + presets + clear.
		this.presetSelect = el( 'select', { 'aria-label': t.preset, id: this.uid + '-preset' }, [
			el( 'option', { value: '', text: t.presetChoose } ),
		].concat( ( this.config.presets || [] ).map( function ( p ) {
			return el( 'option', { value: p.id, text: p.label } );
		} ) ) );

		var toolbar = el( 'div', { class: 'jnt-ws-toolbar' }, [
			el( 'button', { type: 'button', class: 'button', text: t.paste, onclick: function () { self.openPaste(); } } ),
			el( 'span', { class: 'jnt-ws-toolbar__group' }, [
				this.presetSelect,
				el( 'button', { type: 'button', class: 'button', text: t.presetLoad, onclick: function () { self.loadPreset(); } } ),
			] ),
			el( 'button', { type: 'button', class: 'button-link jnt-ws-danger', text: t.clear, onclick: function () {
				if ( self.rows.length === 0 || window.confirm( t.confirmClear ) ) {
					self.rows = [];
					self.render();
				}
			} } ),
		] );

		// Rows table.
		this.tbody = el( 'tbody' );
		var table = el( 'table', { class: 'jnt-ws-table widefat' }, [
			el( 'thead', {}, [ el( 'tr', {}, [
				el( 'th', { class: 'jnt-ws-col-num', text: '#' } ),
				el( 'th', { text: t.uptoKg } ),
				el( 'th', { text: sprintf( t.price, currency ) } ),
				el( 'th', { class: 'jnt-ws-col-action' } ),
			] ) ] ),
			this.tbody,
		] );
		this.empty = el( 'p', { class: 'jnt-ws-empty', text: t.emptyTable } );
		var add = el( 'button', { type: 'button', class: 'button', text: '+ ' + t.addRow, onclick: function () { self.addRow(); } } );

		// Excess rule.
		this.excessToggle = el( 'input', { type: 'checkbox', id: this.uid + '-excess' } );
		this.excessToggle.addEventListener( 'change', function () {
			self.excess.enabled = self.excessToggle.checked;
			self.render();
		} );
		this.excessAbove = el( 'span' );
		this.excessRate = el( 'input', { type: 'text', inputmode: 'decimal', class: 'jnt-ws-num', 'aria-label': sprintf( t.price, currency ) } );
		this.excessStep = el( 'input', { type: 'text', inputmode: 'decimal', class: 'jnt-ws-num', 'aria-label': t.excessEvery + ' (' + t.kg + ')' } );
		this.excessRounding = el( 'select', { id: this.uid + '-rounding' }, [
			el( 'option', { value: 'ceil', text: t.roundCeil } ),
			el( 'option', { value: 'round', text: t.roundRound } ),
			el( 'option', { value: 'none', text: t.roundNone } ),
		] );
		[ this.excessRate, this.excessStep ].forEach( function ( input ) {
			input.addEventListener( 'input', function () {
				self.excess.rate = self.excessRate.value;
				self.excess.stepKg = self.excessStep.value;
				self.sync();
			} );
		} );
		this.excessRounding.addEventListener( 'change', function () {
			self.excess.rounding = self.excessRounding.value;
			self.sync();
		} );
		this.excessBody = el( 'div', { class: 'jnt-ws-excess__body' }, [
			el( 'p', { class: 'jnt-ws-excess__sentence' }, [
				this.excessAbove, ' ', this.excessRate, ' ', t.excessEvery, ' ', this.excessStep, ' ' + t.kg,
			] ),
			el( 'p', {}, [
				el( 'label', { for: this.uid + '-rounding', text: t.roundingLabel + ' ' } ),
				this.excessRounding,
			] ),
		] );
		this.excessOff = el( 'p', { class: 'description', text: t.excessOff } );
		var excess = el( 'fieldset', { class: 'jnt-ws-excess' }, [
			el( 'label', { for: this.uid + '-excess', class: 'jnt-ws-excess__toggle' }, [ this.excessToggle, ' ' + t.excessEnable ] ),
			this.excessBody,
			this.excessOff,
		] );

		// Errors + preview.
		this.errors = el( 'div', { class: 'jnt-ws-errors', role: 'alert' } );
		this.previewInput = el( 'input', { type: 'text', inputmode: 'decimal', id: this.uid + '-preview', class: 'jnt-ws-num', placeholder: t.previewPlace } );
		this.previewOut = el( 'output', { for: this.uid + '-preview', class: 'jnt-ws-preview__out', 'aria-live': 'polite' } );
		this.previewInput.addEventListener( 'input', function () { self.preview(); } );
		var preview = el( 'div', { class: 'jnt-ws-preview' }, [
			el( 'label', { for: this.uid + '-preview', text: t.previewTitle } ),
			el( 'span', { class: 'jnt-ws-preview__field' }, [ this.previewInput, ' ' + t.kg ] ),
			this.previewOut,
		] );

		this.root.innerHTML = '';
		[ toolbar, table, this.empty, el( 'p', {}, [ add ] ), excess, this.errors, preview ].forEach( function ( node ) {
			self.root.appendChild( node );
		} );

		this.buildDialog();

		// Validate once more right before WooCommerce submits the form.
		var form = this.root.closest( 'form' );
		if ( form ) {
			form.addEventListener( 'submit', function () { self.sync(); } );
		}
	};

	Editor.prototype.render = function () {
		var self = this;
		var t = this.t;
		this.tbody.innerHTML = '';

		this.rows.forEach( function ( row, index ) {
			var kg = el( 'input', { type: 'text', inputmode: 'decimal', class: 'jnt-ws-num', value: row.kg, 'aria-label': t.uptoKg + ' #' + ( index + 1 ) } );
			var price = el( 'input', { type: 'text', inputmode: 'decimal', class: 'jnt-ws-num', value: row.price, 'aria-label': sprintf( t.price, self.config.currency || '' ) + ' #' + ( index + 1 ) } );
			kg.addEventListener( 'input', function () { row.kg = kg.value; self.sync(); } );
			price.addEventListener( 'input', function () { row.price = price.value; self.sync(); } );
			price.addEventListener( 'keydown', function ( event ) {
				// Enter on the last price adds a row, like a spreadsheet.
				if ( event.key === 'Enter' ) {
					event.preventDefault();
					if ( index === self.rows.length - 1 ) {
						self.addRow();
					}
				}
			} );

			self.tbody.appendChild( el( 'tr', { 'data-row': index }, [
				el( 'td', { class: 'jnt-ws-col-num', text: String( index + 1 ) } ),
				el( 'td', {}, [ kg, el( 'span', { class: 'jnt-ws-field-error', 'data-for': 'kg' } ) ] ),
				el( 'td', {}, [ price, el( 'span', { class: 'jnt-ws-field-error', 'data-for': 'price' } ) ] ),
				el( 'td', { class: 'jnt-ws-col-action' }, [
					el( 'button', { type: 'button', class: 'button-link jnt-ws-remove', 'aria-label': sprintf( t.removeRow, index + 1 ), text: '×', onclick: function () {
						self.rows.splice( index, 1 );
						self.render();
					} } ),
				] ),
			] ) );
		} );

		this.empty.hidden = this.rows.length > 0;
		this.excessToggle.checked = this.excess.enabled;
		this.excessBody.hidden = ! this.excess.enabled;
		this.excessOff.hidden = this.excess.enabled;
		this.excessRate.value = this.excess.rate;
		this.excessStep.value = this.excess.stepKg;
		this.excessRounding.value = this.excess.rounding;
		this.sync();
	};

	Editor.prototype.addRow = function () {
		var last = this.rows[ this.rows.length - 1 ];
		var lastGrams = last ? calc.kgToGrams( last.kg ) || 0 : 0;
		this.rows.push( { kg: calc.gramsToKg( lastGrams + 500 ), price: last ? last.price : '' } );
		this.render();
		var inputs = this.tbody.querySelectorAll( 'tr:last-child input' );
		if ( inputs[ 1 ] ) {
			inputs[ 1 ].focus();
			inputs[ 1 ].select();
		}
	};

	/**
	 * Validate, write the hidden input, refresh the sentence and preview.
	 */
	Editor.prototype.sync = function () {
		var t = this.t;
		var problems = 0;
		var previous = 0;
		var rows = [];
		var self = this;

		this.rows.forEach( function ( row, index ) {
			var tr = self.tbody.querySelector( 'tr[data-row="' + index + '"]' );
			var grams = calc.kgToGrams( row.kg );
			var cents = calc.toCents( row.price );
			var kgError = '';
			var priceError = '';

			if ( grams === null || grams <= 0 ) {
				kgError = t.errWeight;
			} else if ( grams <= previous ) {
				kgError = t.errNotAscending;
			}
			if ( cents === null || cents < 0 ) {
				priceError = t.errPrice;
			}
			if ( grams !== null && grams > previous ) {
				previous = grams;
			}

			problems += ( kgError ? 1 : 0 ) + ( priceError ? 1 : 0 );
			self.markField( tr, 'kg', kgError );
			self.markField( tr, 'price', priceError );
			rows.push( { upto: grams, price: cents === null ? row.price : calc.formatCents( cents ) } );
		} );

		var excess = null;
		if ( this.excess.enabled ) {
			var step = calc.kgToGrams( this.excess.stepKg );
			var rate = calc.toCents( this.excess.rate );
			// An empty table is a fresh start, not a mistake: don't flag the blank rule yet.
			var fresh = this.rows.length === 0;
			var stepBad = ! fresh && ( step === null || step <= 0 );
			var rateBad = ! fresh && ( rate === null || rate < 0 );
			this.excessStep.classList.toggle( 'jnt-ws-invalid', stepBad );
			this.excessRate.classList.toggle( 'jnt-ws-invalid', rateBad );
			this.excessStep.setAttribute( 'aria-invalid', stepBad ? 'true' : 'false' );
			this.excessRate.setAttribute( 'aria-invalid', rateBad ? 'true' : 'false' );
			problems += ( stepBad ? 1 : 0 ) + ( rateBad ? 1 : 0 );
			excess = { step: step, rate: rate === null ? this.excess.rate : calc.formatCents( rate ), rounding: this.excess.rounding };
		}

		var lastRow = this.rows[ this.rows.length - 1 ];
		this.excessAbove.textContent = sprintf( t.excessAbove, lastRow ? lastRow.kg : '…', this.config.currency || '' );

		this.valid = problems === 0 && rows.length > 0;
		this.errors.textContent = problems > 0 ? sprintf( t.errSummary, problems ) : '';
		this.table = { rows: rows, excess: excess };

		if ( this.input ) {
			this.input.value = rows.length > 0 ? JSON.stringify( this.table ) : '';
		}
		this.preview();
	};

	Editor.prototype.markField = function ( tr, name, message ) {
		if ( ! tr ) {
			return;
		}
		var input = tr.querySelector( 'td:nth-child(' + ( name === 'kg' ? 2 : 3 ) + ') input' );
		var note = tr.querySelector( '[data-for="' + name + '"]' );
		input.classList.toggle( 'jnt-ws-invalid', !! message );
		input.setAttribute( 'aria-invalid', message ? 'true' : 'false' );
		note.textContent = message;
	};

	Editor.prototype.preview = function () {
		var t = this.t;
		var raw = this.previewInput.value;
		var currency = this.config.currency || '';
		this.previewOut.textContent = '';
		this.previewOut.className = 'jnt-ws-preview__out';

		if ( raw.trim() === '' ) {
			return;
		}
		if ( ! this.valid ) {
			this.previewOut.textContent = t.previewInvalid;
			return;
		}

		var grams = calc.kgToGrams( raw );
		if ( grams === null ) {
			return;
		}

		var q = calc.quote( grams, this.table );
		if ( ! q ) {
			this.previewOut.textContent = t.previewHidden;
			this.previewOut.className += ' is-hidden';
			return;
		}

		var row = this.table.rows[ q.rowIndex ];
		var parts = [ el( 'strong', { text: currency + calc.formatCents( q.cost ) } ), ' = ' + sprintf( t.previewRow, q.rowIndex + 1, calc.gramsToKg( row.upto ) ) + ' ' + currency + row.price ];
		if ( q.excessGrams !== null ) {
			var units = Number.isInteger( q.excessUnits ) ? String( q.excessUnits ) : q.excessUnits.toFixed( 3 );
			parts.push( ' + ' + sprintf( t.previewExcess, units, currency + this.table.excess.rate, calc.gramsToKg( this.table.excess.step ) ) );
		}
		parts.forEach( function ( part ) {
			this.previewOut.appendChild( typeof part === 'string' ? document.createTextNode( part ) : part );
		}, this );
	};

	Editor.prototype.replaceWith = function ( table ) {
		if ( this.rows.length > 0 && ! window.confirm( this.t.confirmReplace ) ) {
			return false;
		}
		this.load( table );
		if ( ! table.excess ) {
			this.excess.enabled = false;
		}
		this.render();
		return true;
	};

	Editor.prototype.loadPreset = function () {
		var id = this.presetSelect.value;
		var preset = ( this.config.presets || [] ).filter( function ( p ) { return p.id === id; } )[ 0 ];
		if ( preset ) {
			this.replaceWith( preset.table );
		}
	};

	// ---- Paste dialog ---------------------------------------------------

	Editor.prototype.buildDialog = function () {
		var self = this;
		var t = this.t;

		this.pasteText = el( 'textarea', { id: this.uid + '-paste', rows: '10', class: 'jnt-ws-paste__text', spellcheck: 'false' } );
		this.pasteColumn = el( 'select', { id: this.uid + '-column' } );
		this.pasteColumnWrap = el( 'p', { hidden: true }, [ el( 'label', { for: this.uid + '-column', text: t.pasteColumn + ' ' } ), this.pasteColumn ] );
		this.pasteSummary = el( 'div', { class: 'jnt-ws-paste__summary', 'aria-live': 'polite' } );
		this.pasteImport = el( 'button', { type: 'button', class: 'button button-primary', text: t.pasteImport, disabled: true, onclick: function () {
			var column = self.pasteColumns[ parseInt( self.pasteColumn.value, 10 ) ];
			if ( column && self.replaceWith( column.table ) ) {
				self.dialog.close();
			}
		} } );
		this.pasteColumn.addEventListener( 'change', function () { self.showColumn(); } );

		this.dialog = el( 'dialog', { class: 'jnt-ws-dialog', 'aria-labelledby': this.uid + '-paste-title' }, [
			el( 'h2', { id: this.uid + '-paste-title', text: t.pasteTitle } ),
			el( 'p', { class: 'description' }, [ el( 'label', { for: this.uid + '-paste', text: t.pasteHelp } ) ] ),
			this.pasteText,
			el( 'p', {}, [ el( 'button', { type: 'button', class: 'button', text: t.pasteRead, onclick: function () { self.readPaste(); } } ) ] ),
			this.pasteColumnWrap,
			this.pasteSummary,
			el( 'div', { class: 'jnt-ws-dialog__actions' }, [
				el( 'button', { type: 'button', class: 'button', text: t.cancel, onclick: function () { self.dialog.close(); } } ),
				this.pasteImport,
			] ),
		] );
		document.body.appendChild( this.dialog );
	};

	Editor.prototype.openPaste = function () {
		this.pasteColumns = [];
		this.pasteSummary.textContent = '';
		this.pasteColumnWrap.hidden = true;
		this.pasteImport.disabled = true;
		this.dialog.showModal();
		this.pasteText.focus();
	};

	Editor.prototype.readPaste = function () {
		var self = this;
		var ajax = this.config.ajax;
		var body = new FormData();
		body.append( 'action', ajax.action );
		body.append( 'nonce', ajax.nonce );
		body.append( 'text', this.pasteText.value );

		this.pasteSummary.textContent = '…';
		fetch( ajax.url, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( response ) { return response.json(); } )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( 'parse' );
				}
				self.pasteColumns = json.data.columns;
				self.pasteColumn.innerHTML = '';
				self.pasteColumns.forEach( function ( column, i ) {
					self.pasteColumn.appendChild( el( 'option', { value: String( i ), text: column.label || sprintf( self.t.pasteColumnN, i + 1 ) } ) );
				} );
				self.pasteColumnWrap.hidden = self.pasteColumns.length < 2;
				self.showColumn();
			} )
			.catch( function () {
				self.pasteSummary.textContent = self.t.pasteError;
			} );
	};

	Editor.prototype.showColumn = function () {
		var t = this.t;
		var column = this.pasteColumns[ parseInt( this.pasteColumn.value || '0', 10 ) ];
		this.pasteSummary.innerHTML = '';

		if ( ! column || ! column.table.rows.length ) {
			this.pasteSummary.textContent = t.pasteNothing;
			this.pasteImport.disabled = true;
			return;
		}

		var rows = column.table.rows;
		var excess = column.table.excess;
		var currency = this.config.currency || '';
		this.pasteSummary.appendChild( el( 'p', { text: sprintf( t.pasteFound, rows.length, calc.gramsToKg( rows[ rows.length - 1 ].upto ) ) } ) );
		this.pasteSummary.appendChild( el( 'p', { text: excess
			? t.pasteExcess + ' ' + currency + excess.rate + ' / ' + calc.gramsToKg( excess.step ) + ' ' + t.kg
			: t.pasteNoExcess } ) );
		this.pasteImport.disabled = ! column.valid;
	};

	function boot() {
		if ( ! calc ) {
			return;
		}
		Array.prototype.forEach.call( document.querySelectorAll( '.jnt-ws-editor' ), function ( root ) {
			if ( ! root.jntWsEditor ) {
				root.jntWsEditor = new Editor( root );
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();

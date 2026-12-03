/**
 * Quantity stepper for cart and checkout.
 *
 * WooCommerce renders quantity as a bare `<input type="number">`. Browsers hide
 * the native spinners on touch devices and some themes hide them via CSS, so
 * the only way to change a quantity is to select the number and retype it.
 *
 * This injects two real <button> elements around the input.
 *
 * Contract with WooCommerce:
 *   - the +/- buttons dispatch `change` on the input, which is the event the
 *     cart's `update_cart` handler and the checkout order-review refresh
 *     listen for, so totals recompute without a full reload
 *   - existing min / max / step / required attributes are honoured
 *   - the buttons are excluded from form submission (type="button") and carry
 *     aria-label, so screen readers announce "increase quantity" rather than
 *     a bare "+" glyph
 *
 * No dependencies. Event delegation on document, so inputs added later (ajax
 * cart refresh) are upgraded too.
 *
 * @package Petrona
 * @since 1.0.2
 */
( function () {
	'use strict';

	var BTN_CLASS = 'qty-btn';

	/**
	 * Read a numeric attribute, falling back when it is absent or not a number.
	 *
	 * @param {HTMLElement} el  Target input.
	 * @param {string}      attr Attribute name (min, max, step).
	 * @param {number}      fallback Value to use when the attribute is unusable.
	 * @return {number} Resolved value.
	 */
	function numAttr( el, attr, fallback ) {
		var raw = el.getAttribute( attr );
		if ( raw === null || raw === '' ) {
			return fallback;
		}
		var n = parseFloat( raw );
		return isNaN( n ) ? fallback : n;
	}

	/**
	 * Current value as a number, or the minimum when the field is empty.
	 *
	 * @param {HTMLElement} el Target input.
	 * @return {number} Current numeric value.
	 */
	function currentValue( el ) {
		var n = parseFloat( el.value );
		if ( isNaN( n ) ) {
			n = numAttr( el, 'min', 1 );
		}
		return n;
	}

	/**
	 * Lowest value the input allows.
	 *
	 * WooCommerce's cart template prints `<input type="number">` without a min
	 * attribute and enforces the minimum server-side, so an absent min means 1,
	 * not 0 — a quantity of zero is a removal, not a decrease.
	 *
	 * @param {HTMLElement} el Target input.
	 * @return {number} Minimum value.
	 */
	function minValue( el ) {
		return numAttr( el, 'min', 1 );
	}

	/**
	 * Build one stepper button.
	 *
	 * @param {string} dir  'plus' or 'minus'.
	 * @param {string} label Accessible label.
	 * @return {HTMLButtonElement} The button.
	 */
	function makeButton( dir, label ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = BTN_CLASS + ' is-' + dir;
		b.setAttribute( 'aria-label', label );
		b.setAttribute( 'data-dir', dir );
		b.textContent = dir === 'plus' ? '+' : '\u2212';
		return b;
	}

	/**
	 * Enable or disable a button to reflect the input's own limits.
	 *
	 * @param {HTMLElement} input Target input.
	 */
	function syncDisabled( input ) {
		var wrap = input.closest( '.quantity, .qty' );
		if ( ! wrap ) {
			return;
		}
		var val  = currentValue( input );
		var min  = minValue( input );
		var max  = numAttr( input, 'max', Infinity );
		var plus = wrap.querySelector( '.is-plus' );
		var minus = wrap.querySelector( '.is-minus' );
		if ( plus ) {
			plus.disabled = val >= max;
		}
		if ( minus ) {
			minus.disabled = val <= min;
		}
	}

	/**
	 * Add the stepper to one quantity input, once.
	 *
	 * @param {HTMLElement} input Target input.
	 */
	function upgrade( input ) {
		if ( input.dataset.petronaStepper === '1' ) {
			syncDisabled( input );
			return;
		}

		var wrap = input.closest( '.quantity, .qty' );
		if ( ! wrap ) {
			// WooCommerce always wraps the input, but a custom template may not.
			wrap = document.createElement( 'div' );
			wrap.className = 'quantity';
			input.parentNode.insertBefore( wrap, input );
			wrap.appendChild( input );
		}

		if ( wrap.querySelector( '.' + BTN_CLASS ) ) {
			input.dataset.petronaStepper = '1';
			syncDisabled( input );
			return;
		}

		var minus = makeButton( 'minus', 'کاهش تعداد' );
		var plus  = makeButton( 'plus', 'افزایش تعداد' );

		wrap.insertBefore( minus, input );
		wrap.appendChild( plus );

		input.dataset.petronaStepper = '1';
		syncDisabled( input );
	}

	/**
	 * Step the value and let WooCommerce know.
	 *
	 * @param {HTMLElement} input Target input.
	 * @param {number}      direction +1 or -1.
	 */
	function step( input, direction ) {
		var min  = minValue( input );
		var max  = numAttr( input, 'max', Infinity );
		var inc  = numAttr( input, 'step', 1 );
		var next = currentValue( input ) + direction * inc;

		if ( next < min ) {
			next = min;
		}
		if ( next > max ) {
			next = max;
		}

		// Kill floating point drift (0.1 + 0.2 style) for fractional steps.
		next = Math.round( next * 1e6 ) / 1e6;

		if ( String( next ) === String( currentValue( input ) ) ) {
			syncDisabled( input );
			return;
		}

		input.value = next;
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		syncDisabled( input );
	}

	/**
	 * Scan the document for quantity inputs and upgrade them.
	 */
	function scan() {
		document
			.querySelectorAll( 'input.qty, .quantity input[type="number"]' )
			.forEach( upgrade );
	}

	// Clicks are delegated: the buttons are injected after load, and the cart
	// can be refreshed by ajax without re-running scan().
	document.addEventListener( 'click', function ( event ) {
		var btn = event.target.closest( '.' + BTN_CLASS );
		if ( ! btn ) {
			return;
		}
		var wrap = btn.parentNode;
		var input = wrap ? wrap.querySelector( 'input.qty, input[type="number"]' ) : null;
		if ( ! input ) {
			return;
		}
		event.preventDefault();
		step( input, btn.dataset.dir === 'plus' ? 1 : -1 );
	} );

	// Keep the disabled state honest when the user types a value directly.
	document.addEventListener( 'change', function ( event ) {
		if ( event.target.matches && event.target.matches( 'input.qty, .quantity input[type="number"]' ) ) {
			syncDisabled( event.target );
		}
	} );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', scan );
	} else {
		scan();
	}

	// WooCommerce re-renders the cart after "update cart"; pick the new inputs up.
	var observer = new MutationObserver( function ( mutations ) {
		var touched = mutations.some( function ( m ) {
			return m.addedNodes.length > 0;
		} );
		if ( touched ) {
			scan();
		}
	} );

	document.addEventListener( 'DOMContentLoaded', function () {
		var target = document.querySelector( '.woocommerce-cart, .woocommerce-checkout' );
		if ( target ) {
			observer.observe( target, { childList: true, subtree: true } );
		}
	} );
} )();

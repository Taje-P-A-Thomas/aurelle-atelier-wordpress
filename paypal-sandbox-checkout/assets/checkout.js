/**
 * PayPal test checkout (sandbox): turns every [data-paypal-sandbox-kind] box into PayPal
 * buttons. The amount is worked out on the server; this script only sends what to pay for
 * (kind, ref and the page's token) and the PayPal order id to capture.
 * Built by Taje Thomas. GPL-2.0-or-later.
 */
( function () {
	'use strict';

	var cfg = window.paypalSandboxCheckout || {};
	var NOTE = cfg.note || 'Test only: PayPal sandbox, no real money. Pay with a PayPal sandbox buyer account.';
	var FAILED = 'The test payment did not go through. Nothing was marked paid.';
	var sdk = null;

	function loadSdk() {
		if ( sdk ) {
			return sdk;
		}
		sdk = new Promise( function ( resolve, reject ) {
			if ( window.paypal_sandbox_sdk ) {
				resolve( window.paypal_sandbox_sdk );
				return;
			}
			var s = document.createElement( 'script' );
			s.src = cfg.sdk;
			s.async = true;
			s.setAttribute( 'data-namespace', 'paypal_sandbox_sdk' );
			s.onload = function () {
				if ( window.paypal_sandbox_sdk ) {
					resolve( window.paypal_sandbox_sdk );
				} else {
					sdk = null;
					reject( new Error( 'sdk' ) );
				}
			};
			s.onerror = function () {
				sdk = null;
				reject( new Error( 'sdk' ) );
			};
			document.head.appendChild( s );
		} );
		return sdk;
	}

	function post( path, body ) {
		var headers = { 'Content-Type': 'application/json' };
		if ( cfg.nonce ) {
			headers[ 'X-WP-Nonce' ] = cfg.nonce;
		}
		return fetch( cfg.rest + path, { method: 'POST', headers: headers, credentials: 'same-origin', body: JSON.stringify( body ) } ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( j ) {
				return { ok: r.ok, body: j || {} };
			} );
		} );
	}

	function say( box, text, tone ) {
		var s = box.querySelector( '.paypal-sandbox__status' );
		if ( s ) {
			s.textContent = text || '';
			s.className = 'paypal-sandbox__status' + ( tone ? ' is-' + tone : '' );
		}
	}

	function mount( box ) {
		if ( ! box || box.getAttribute( 'data-paypal-sandbox-ready' ) || ! cfg.rest ) {
			return;
		}
		box.setAttribute( 'data-paypal-sandbox-ready', '1' );
		var slot = box.querySelector( '.paypal-sandbox__buttons' );
		var what = {
			kind: box.getAttribute( 'data-paypal-sandbox-kind' ),
			ref: box.getAttribute( 'data-paypal-sandbox-ref' ),
			token: box.getAttribute( 'data-paypal-sandbox-token' ),
		};
		var lastError = '';
		say( box, 'Loading the PayPal test buttons…' );
		loadSdk().then( function ( pp ) {
			say( box, '' );
			return pp.Buttons( {
				style: { layout: 'vertical', shape: 'pill', label: 'pay' },
				createOrder: function () {
					lastError = '';
					say( box, '' );
					return post( 'orders', what ).then( function ( res ) {
						if ( ! res.ok || ! res.body.id ) {
							lastError = res.body.message || 'PayPal could not start the test payment.';
							throw new Error( lastError );
						}
						return res.body.id;
					} );
				},
				onApprove: function ( data, actions ) {
					say( box, 'Confirming your test payment…' );
					return post( 'capture', { id: data.orderID } ).then( function ( res ) {
						if ( res.ok && res.body.ok ) {
							slot.innerHTML = '';
							box.classList.add( 'is-paid' );
							say( box, res.body.message, 'ok' );
							box.dispatchEvent( new CustomEvent( 'paypal-sandbox:paid', { bubbles: true, detail: res.body } ) );
							if ( res.body.redirect ) {
								window.location.href = res.body.redirect;
							}
							return;
						}
						if ( res.body.data && res.body.data.retry && actions && actions.restart ) {
							say( box, res.body.message, 'error' );
							return actions.restart();
						}
						say( box, res.body.message || FAILED, 'error' );
					} );
				},
				onCancel: function () {
					say( box, 'Payment cancelled. Nothing was charged.' );
				},
				onError: function () {
					say( box, lastError || FAILED, 'error' );
				},
			} ).render( slot );
		} ).catch( function () {
			say( box, 'PayPal could not be loaded. Check your connection and reload the page.', 'error' );
		} );
	}

	/** Builds a box from server data (kind, ref, token, title, shown), for pages that add it after a form is sent. */
	function build( d ) {
		var box = document.createElement( 'div' );
		box.className = 'paypal-sandbox';
		box.setAttribute( 'data-paypal-sandbox-kind', d.kind );
		box.setAttribute( 'data-paypal-sandbox-ref', d.ref );
		box.setAttribute( 'data-paypal-sandbox-token', d.token );
		var parts = [
			[ 'p', 'paypal-sandbox__title', d.title ],
			[ 'p', 'paypal-sandbox__amount', 'Amount: ' ],
			[ 'p', 'paypal-sandbox__note', NOTE ],
			[ 'div', 'paypal-sandbox__buttons', '' ],
			[ 'p', 'paypal-sandbox__status', '' ],
		];
		parts.forEach( function ( p ) {
			var el = document.createElement( p[ 0 ] );
			el.className = p[ 1 ];
			el.textContent = p[ 2 ];
			box.appendChild( el );
		} );
		var strong = document.createElement( 'strong' );
		strong.textContent = d.shown;
		box.querySelector( '.paypal-sandbox__amount' ).appendChild( strong );
		box.querySelector( '.paypal-sandbox__note' ).setAttribute( 'role', 'note' );
		var st = box.querySelector( '.paypal-sandbox__status' );
		st.setAttribute( 'role', 'status' );
		st.setAttribute( 'aria-live', 'polite' );
		return box;
	}

	function mountAll() {
		document.querySelectorAll( '[data-paypal-sandbox-kind]' ).forEach( mount );
	}

	// Forms that send through the site's own form script (the cw:sent event) and whose answer
	// carries paypal_sandbox data get the box under their thank-you message.
	document.addEventListener( 'cw:sent', function ( e ) {
		var d = e.detail && e.detail.result && e.detail.result.paypal_sandbox;
		if ( ! d ) {
			return;
		}
		var done = document.activeElement && document.activeElement.classList && document.activeElement.classList.contains( 'cw-form__done' ) ? document.activeElement : null;
		if ( ! done ) {
			var all = document.querySelectorAll( '.cw-form__done' );
			done = all.length ? all[ all.length - 1 ] : null;
		}
		if ( ! done ) {
			return;
		}
		var box = build( d );
		done.appendChild( box );
		mount( box );
	} );

	window.paypalSandboxCheckout = cfg;
	cfg.mount = mount;
	cfg.build = build;

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', mountAll );
	} else {
		mountAll();
	}
}() );

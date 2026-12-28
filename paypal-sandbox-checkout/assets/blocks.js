/**
 * PayPal test checkout (sandbox) in WooCommerce's Checkout block: lists the method with its
 * "Test only" text. Paying happens on the next page (order-pay), where the PayPal test
 * buttons are. Built by Taje Thomas. GPL-2.0-or-later.
 */
( function () {
	'use strict';
	var wc = window.wc || {};
	if ( ! wc.wcBlocksRegistry || ! wc.wcSettings || ! window.wp || ! window.wp.element ) {
		return;
	}
	var el = window.wp.element.createElement;
	var data = wc.wcSettings.getSetting( 'paypal_sandbox_checkout_data', {} );
	var title = data.title || 'PayPal (test sandbox)';
	var text = data.description || 'Test only: PayPal sandbox, no real money. You pay on the next page with a PayPal sandbox buyer account.';
	var Note = function () {
		return el( 'p', { style: { padding: '8px 10px', border: '1px solid #e0a800', borderRadius: '8px', background: '#fff4d6', color: '#5b4300', fontWeight: 600, margin: 0 } }, text );
	};
	wc.wcBlocksRegistry.registerPaymentMethod( {
		name: 'paypal_sandbox_checkout',
		label: el( 'span', null, title ),
		ariaLabel: title,
		content: el( Note ),
		edit: el( Note ),
		canMakePayment: function () {
			return true;
		},
		placeOrderButtonLabel: 'Continue to PayPal (test)',
		supports: { features: data.supports || [ 'products' ] },
	} );
}() );

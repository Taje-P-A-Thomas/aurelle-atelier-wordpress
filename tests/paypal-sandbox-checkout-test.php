<?php
/**
 * The PayPal test checkout plugin's pure helpers: PayPal's money format, the J$ to US$
 * demo conversion, and the check of PayPal's capture answer (COMPLETED, US$, exact amount,
 * same reference), so a wrong or incomplete payment is never marked paid.
 *
 * Run: php tests/paypal-sandbox-checkout-test.php
 */

define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/paypal-sandbox-checkout/includes/helpers.php';

$fails = 0;
function check( $ok, $what ) {
	global $fails;
	echo ( $ok ? 'ok' : 'not ok' ) . " - {$what}\n";
	if ( ! $ok ) {
		++$fails;
	}
}

check( paypal_sandbox_checkout_money( 12.3 ) === '12.30', 'money has two decimals' );
check( paypal_sandbox_checkout_money( '1000' ) === '1000.00', 'money has no thousands separator' );
check( paypal_sandbox_checkout_to_usd( 54.19, 'USD', 155 ) === 54.19, 'US$ stays as it is' );
check( paypal_sandbox_checkout_to_usd( 8400, 'JMD', 155 ) === 54.19, 'J$8,400 is US$54.19 at J$155' );
check( paypal_sandbox_checkout_to_usd( 100, 'EUR', 155 ) === null, 'other currencies are not converted' );
check( paypal_sandbox_checkout_to_usd( 100, 'JMD', 0 ) === null, 'no conversion without a rate' );
check( paypal_sandbox_checkout_label( 84000, 'JMD' ) === 'J$84,000', 'J$ label has no cents' );
check( paypal_sandbox_checkout_label( 541.9, 'USD' ) === 'US$541.90', 'US$ label has cents' );

$expected = array(
	'id'        => 'ORDER123456',
	'value'     => '54.19',
	'custom_id' => 'wc_order:42',
);
$answer   = function ( $status, $cap_status, $currency, $value, $custom ) {
	return array(
		'id'             => 'ORDER123456',
		'status'         => $status,
		'purchase_units' => array(
			array(
				'payments' => array(
					'captures' => array(
						array(
							'id'        => 'CAP1',
							'status'    => $cap_status,
							'amount'    => array(
								'currency_code' => $currency,
								'value'         => $value,
							),
							'custom_id' => $custom,
						),
					),
				),
			),
		),
	);
};
check( paypal_sandbox_checkout_capture_problem( $answer( 'COMPLETED', 'COMPLETED', 'USD', '54.19', 'wc_order:42' ), $expected ) === '', 'a matching capture passes' );
check( paypal_sandbox_checkout_capture_id( $answer( 'COMPLETED', 'COMPLETED', 'USD', '54.19', 'wc_order:42' ) ) === 'CAP1', 'the capture id is read' );
check( paypal_sandbox_checkout_capture_problem( $answer( 'APPROVED', 'COMPLETED', 'USD', '54.19', 'wc_order:42' ), $expected ) === 'not_completed', 'an order that is not COMPLETED is refused' );
check( paypal_sandbox_checkout_capture_problem( $answer( 'COMPLETED', 'PENDING', 'USD', '54.19', 'wc_order:42' ), $expected ) === 'not_completed', 'a pending capture is refused' );
check( paypal_sandbox_checkout_capture_problem( $answer( 'COMPLETED', 'COMPLETED', 'USD', '55.19', 'wc_order:42' ), $expected ) === 'wrong_amount', 'a different amount is refused' );
check( paypal_sandbox_checkout_capture_problem( $answer( 'COMPLETED', 'COMPLETED', 'JMD', '54.19', 'wc_order:42' ), $expected ) === 'wrong_currency', 'a currency other than US$ is refused' );
check( paypal_sandbox_checkout_capture_problem( $answer( 'COMPLETED', 'COMPLETED', 'USD', '54.19', 'wc_order:43' ), $expected ) === 'wrong_reference', 'a different reference is refused' );
check( paypal_sandbox_checkout_capture_problem( array( 'id' => 'OTHER' ), $expected ) === 'wrong_order', 'an answer for another order is refused' );
check( paypal_sandbox_checkout_capture_problem( null, $expected ) === 'wrong_order', 'an empty answer is refused' );

exit( $fails ? 1 : 0 );

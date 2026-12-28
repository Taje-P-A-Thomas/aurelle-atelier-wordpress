<?php
/**
 * Small helpers with no WordPress calls in them (so the repo tests can load them on their
 * own): money formatting, the J$ to US$ demo conversion and the check of PayPal's capture
 * answer against what the site asked for.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** PayPal's money format: a string with exactly two decimals, such as "12.30". */
function paypal_sandbox_checkout_money( $amount ) {
	return number_format( round( (float) $amount, 2 ), 2, '.', '' );
}

/**
 * The US$ amount PayPal is asked for. US$ stays as it is; J$ is divided by the fixed demo
 * rate (J$ per US$1). Any other currency returns null (PayPal is only asked for US$ here).
 */
function paypal_sandbox_checkout_to_usd( $amount, $currency, $jmd_per_usd ) {
	$currency = strtoupper( (string) $currency );
	$amount   = (float) $amount;
	if ( 'USD' === $currency ) {
		return (float) paypal_sandbox_checkout_money( $amount );
	}
	if ( 'JMD' === $currency && (float) $jmd_per_usd > 0 ) {
		return (float) paypal_sandbox_checkout_money( $amount / (float) $jmd_per_usd );
	}
	return null;
}

/** "J$84,000" or "US$541.94" for showing to visitors. */
function paypal_sandbox_checkout_label( $amount, $currency ) {
	if ( 'JMD' === strtoupper( (string) $currency ) ) {
		return 'J$' . number_format( round( (float) $amount ) );
	}
	return 'US$' . number_format( (float) $amount, 2 );
}

/**
 * Checks PayPal's answer to a capture against the pending order the site created.
 * Returns '' when it matches, or a short reason code when it doesn't.
 *
 * @param array $body     The decoded JSON PayPal sent back.
 * @param array $expected array( 'id' => PayPal order id, 'value' => '12.30', 'custom_id' => 'kind:ref' ).
 */
function paypal_sandbox_checkout_capture_problem( $body, $expected ) {
	if ( ! is_array( $body ) || empty( $body['id'] ) || (string) $body['id'] !== (string) $expected['id'] ) {
		return 'wrong_order';
	}
	if ( empty( $body['status'] ) || 'COMPLETED' !== $body['status'] ) {
		return 'not_completed';
	}
	$unit    = isset( $body['purchase_units'][0] ) && is_array( $body['purchase_units'][0] ) ? $body['purchase_units'][0] : array();
	$capture = isset( $unit['payments']['captures'][0] ) && is_array( $unit['payments']['captures'][0] ) ? $unit['payments']['captures'][0] : array();
	if ( empty( $capture['status'] ) || 'COMPLETED' !== $capture['status'] ) {
		return 'not_completed';
	}
	$currency = isset( $capture['amount']['currency_code'] ) ? $capture['amount']['currency_code'] : '';
	if ( 'USD' !== $currency ) {
		return 'wrong_currency';
	}
	$value = isset( $capture['amount']['value'] ) ? $capture['amount']['value'] : '';
	if ( paypal_sandbox_checkout_money( $value ) !== paypal_sandbox_checkout_money( $expected['value'] ) ) {
		return 'wrong_amount';
	}
	$custom = '';
	if ( isset( $capture['custom_id'] ) ) {
		$custom = (string) $capture['custom_id'];
	} elseif ( isset( $unit['custom_id'] ) ) {
		$custom = (string) $unit['custom_id'];
	}
	if ( $custom !== (string) $expected['custom_id'] ) {
		return 'wrong_reference';
	}
	return '';
}

/** The PayPal capture id from a capture answer, or ''. */
function paypal_sandbox_checkout_capture_id( $body ) {
	return isset( $body['purchase_units'][0]['payments']['captures'][0]['id'] ) ? (string) $body['purchase_units'][0]['payments']['captures'][0]['id'] : '';
}

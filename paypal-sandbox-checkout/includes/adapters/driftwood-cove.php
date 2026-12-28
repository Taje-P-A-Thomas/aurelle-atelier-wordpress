<?php
/**
 * Driftwood Cove: after a stay enquiry is sent, the thank-you message offers the 30% deposit
 * with the PayPal test checkout. The deposit comes from the quoted total the theme saved
 * with the enquiry (its own seasonal pricing, worked out on the server when it was sent)
 * and the theme's own deposit rate. A paid deposit holds the dates ("Dates held").
 *
 * Loads only on a site running the Driftwood theme (drift_quote and its enquiry form).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		if ( ! function_exists( 'drift_quote' ) || ! function_exists( 'drift_taken' ) || ! post_type_exists( 'drift_enq' ) ) {
			return;
		}
		add_filter( 'paypal_sandbox_checkout_amount', 'paypal_sandbox_checkout_drift_amount', 10, 3 );
		add_action( 'paypal_sandbox_checkout_paid', 'paypal_sandbox_checkout_drift_paid', 10, 4 );
		add_filter( 'rest_request_after_callbacks', 'paypal_sandbox_checkout_drift_answer', 10, 3 );
		add_filter( 'render_block', 'paypal_sandbox_checkout_drift_assets', 10, 1 );
		add_filter(
			'paypal_sandbox_checkout_offers',
			function ( $offers ) {
				$offers[] = 'Driftwood Cove: the 30% deposit with PayPal (test) after a stay enquiry is sent; a paid deposit holds the dates.';
				return $offers;
			}
		);
	},
	30
);

/** The deposit share (the theme's own, 30%). */
function paypal_sandbox_checkout_drift_rate() {
	return defined( 'DRIFT_DEPOSIT' ) ? (float) DRIFT_DEPOSIT : 0.30;
}

function paypal_sandbox_checkout_drift_amount( $found, $kind, $ref ) {
	if ( 'driftwood_deposit' !== $kind ) {
		return $found;
	}
	$id   = ctype_digit( (string) $ref ) ? (int) $ref : 0;
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'drift_enq' !== $post->post_type || 'publish' !== $post->post_status ) {
		return new WP_Error( 'paypal_sandbox_drift_ref', 'That enquiry wasn\'t found.', array( 'status' => 404 ) );
	}
	if ( get_post_meta( $id, '_paypal_sandbox_order_id', true ) ) {
		return new WP_Error( 'paypal_sandbox_drift_paid', 'The deposit for this stay is already paid (test).', array( 'status' => 409 ) );
	}
	$status = (string) get_post_meta( $id, '_cw_status', true );
	if ( in_array( $status, array( 'declined', 'cancelled', 'confirmed' ), true ) ) {
		return new WP_Error( 'paypal_sandbox_drift_status', 'This enquiry can no longer take a deposit online.', array( 'status' => 409 ) );
	}
	$villa  = (int) get_post_meta( $id, '_cw_room', true );
	$arrive = (string) get_post_meta( $id, '_cw_arrive', true );
	$leave  = (string) get_post_meta( $id, '_cw_leave', true );
	$total  = (float) get_post_meta( $id, '_cw_total', true );
	if ( ! $villa || $total <= 0 || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $arrive ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $leave ) ) {
		return new WP_Error( 'paypal_sandbox_drift_quote', 'This enquiry has no quote to take a deposit for.', array( 'status' => 409 ) );
	}
	// The dates must still be free (another guest may have had theirs held since).
	$taken = drift_taken( $villa, $id );
	for ( $d = $arrive; $d < $leave; $d = drift_add_days( $d, 1 ) ) {
		if ( isset( $taken[ $d ] ) ) {
			return new WP_Error( 'paypal_sandbox_drift_taken', 'These dates were just taken by another stay. We\'ll reply with other options.', array( 'status' => 409 ) );
		}
	}
	return array(
		'amount'      => (int) round( $total * paypal_sandbox_checkout_drift_rate() ),
		'currency'    => 'USD',
		'description' => 'Driftwood Cove deposit, ' . get_post_meta( $id, '_cw_villa', true ) . ', ' . $arrive . ' to ' . $leave,
	);
}

/** Records the deposit and holds the dates. */
function paypal_sandbox_checkout_drift_paid( $kind, $ref, $usd, $paypal_id ) {
	if ( 'driftwood_deposit' !== $kind ) {
		return;
	}
	$id = (int) $ref;
	update_post_meta( $id, '_paypal_sandbox_order_id', $paypal_id );
	update_post_meta( $id, '_paypal_sandbox_usd', $usd );
	if ( 'new' === get_post_meta( $id, '_cw_status', true ) ) {
		update_post_meta( $id, '_cw_status', 'held' );
	}
	$summary = (string) get_post_meta( $id, '_cw_summary', true );
	update_post_meta( $id, '_cw_summary', trim( $summary . "\nPayPal sandbox test deposit paid: US$" . $usd . ' (PayPal order ' . $paypal_id . '). No real money.' ) );
}

/** The enquiry form's answer carries what the thank-you message needs for the PayPal box. */
function paypal_sandbox_checkout_drift_answer( $response, $handler, $request ) {
	if ( ! is_array( $response ) || empty( $response['ok'] ) || empty( $response['id'] ) || ! ( $request instanceof WP_REST_Request ) ) {
		return $response;
	}
	if ( ! preg_match( '#^/[a-z_]+/v1/form/stay$#', $request->get_route() ) ) {
		return $response;
	}
	$data = PayPal_Sandbox_Checkout_Buttons::data( 'driftwood_deposit', (string) (int) $response['id'], 'Pay the ' . (int) round( paypal_sandbox_checkout_drift_rate() * 100 ) . '% deposit now (test)' );
	if ( $data ) {
		$response['paypal_sandbox'] = $data;
	}
	return $response;
}

/** Loads the button script on pages with the booking widget. */
function paypal_sandbox_checkout_drift_assets( $html ) {
	if ( is_string( $html ) && false !== strpos( $html, 'data-drift-book' ) ) {
		PayPal_Sandbox_Checkout_Buttons::enqueue();
	}
	return $html;
}

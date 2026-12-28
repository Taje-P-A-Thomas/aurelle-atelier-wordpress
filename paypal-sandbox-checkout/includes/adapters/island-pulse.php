<?php
/**
 * Island Pulse Events: after a booking request for General or VIP tickets is sent (the
 * [ip_group_form] form), the thank-you message offers "Pay now with PayPal (test)" for the
 * ticket price times how many, worked out from the saved request and the event list.
 * Group bundles, VIP tables and prices not in US$ stay quote-first.
 *
 * Loads only on a site with Island Pulse's code (ip_refresh_events and the form).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		if ( ! function_exists( 'ip_refresh_events' ) || ! shortcode_exists( 'ip_group_form' ) ) {
			return;
		}
		add_filter( 'paypal_sandbox_checkout_amount', 'paypal_sandbox_checkout_ip_amount', 10, 3 );
		add_action( 'paypal_sandbox_checkout_paid', 'paypal_sandbox_checkout_ip_paid', 10, 4 );
		add_filter( 'do_shortcode_tag', 'paypal_sandbox_checkout_ip_form', 10, 2 );
		add_filter(
			'paypal_sandbox_checkout_offers',
			function ( $offers ) {
				$offers[] = 'Island Pulse: "Pay now with PayPal (test)" after a General or VIP ticket request on the Group & VIP form (group bundles and tables stay quote-first).';
				return $offers;
			}
		);
	},
	30
);

/** The saved request with this reference, or null. */
function paypal_sandbox_checkout_ip_request( $ref ) {
	if ( ! preg_match( '/^IP-[A-Z0-9]{6}$/', (string) $ref ) ) {
		return null;
	}
	$all = get_option( 'ip_booking_requests', array() );
	foreach ( is_array( $all ) ? $all : array() as $row ) {
		if ( is_array( $row ) && isset( $row['ref'] ) && $row['ref'] === $ref ) {
			return $row;
		}
	}
	return null;
}

/** "from $120" or "VIP $320" to 120.0 / 320.0; null for free entry or a price not in $. */
function paypal_sandbox_checkout_ip_price( $text ) {
	$text = (string) $text;
	if ( false !== strpos( $text, '£' ) || false !== strpos( $text, '€' ) || ! preg_match( '/\$\s*([0-9]+(?:\.[0-9]{1,2})?)/', $text, $m ) ) {
		return null;
	}
	return (float) $m[1];
}

function paypal_sandbox_checkout_ip_amount( $found, $kind, $ref ) {
	if ( 'island_pulse_tickets' !== $kind ) {
		return $found;
	}
	$row = paypal_sandbox_checkout_ip_request( $ref );
	if ( ! $row ) {
		return new WP_Error( 'paypal_sandbox_ip_ref', 'That booking request wasn\'t found.', array( 'status' => 404 ) );
	}
	if ( ! empty( $row['paypal_sandbox'] ) ) {
		return new WP_Error( 'paypal_sandbox_ip_paid', 'These tickets have already been paid for (test).', array( 'status' => 409 ) );
	}
	$events = ip_refresh_events();
	$tier   = isset( $row['tier'] ) ? $row['tier'] : '';
	if ( ! in_array( $tier, array( 'ga', 'vip' ), true ) || empty( $events[ $row['event'] ] ) ) {
		return new WP_Error( 'paypal_sandbox_ip_quote', 'Group bundles and VIP tables are priced by the team first.', array( 'status' => 409 ) );
	}
	$event = $events[ $row['event'] ];
	$price = paypal_sandbox_checkout_ip_price( isset( $event[ $tier ] ) ? $event[ $tier ] : '' );
	if ( null === $price || $price <= 0 ) {
		return new WP_Error( 'paypal_sandbox_ip_price', 'This ticket has no US$ price to pay online.', array( 'status' => 409 ) );
	}
	$qty = max( 1, min( 60, (int) $row['qty'] ) );
	return array(
		'amount'      => $price * $qty,
		'currency'    => 'USD',
		'description' => 'Island Pulse ' . $qty . ' x ' . ( 'vip' === $tier ? 'VIP' : 'General' ) . ', ' . $event['name'] . ' (' . $ref . ')',
		'qty'         => $qty,
		'price'       => $price,
		'tier'        => $tier,
	);
}

/** Notes the test payment on the saved request. */
function paypal_sandbox_checkout_ip_paid( $kind, $ref, $usd, $paypal_id ) {
	if ( 'island_pulse_tickets' !== $kind ) {
		return;
	}
	$all = get_option( 'ip_booking_requests', array() );
	if ( ! is_array( $all ) ) {
		return;
	}
	foreach ( $all as $i => $row ) {
		if ( is_array( $row ) && isset( $row['ref'] ) && $row['ref'] === $ref ) {
			$all[ $i ]['paypal_sandbox'] = 'Paid US$' . $usd . ' with the PayPal sandbox (test, no real money), PayPal order ' . $paypal_id . ', ' . current_time( 'mysql' );
		}
	}
	update_option( 'ip_booking_requests', $all, false );
}

/** Adds the PayPal test box under "Request received" on the booking form. */
function paypal_sandbox_checkout_ip_form( $output, $tag ) {
	if ( 'ip_group_form' !== $tag || empty( $_GET['booked'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only reference shown back after the form's own redirect.
		return $output;
	}
	$ref = strtoupper( sanitize_text_field( wp_unslash( $_GET['booked'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only reference shown back after the form's own redirect.
	$row = paypal_sandbox_checkout_ip_request( $ref );
	if ( ! $row ) {
		return $output;
	}
	if ( ! empty( $row['paypal_sandbox'] ) ) {
		$box = '<p class="ip-book__ok" role="status">Your tickets for this request are paid (PayPal sandbox test, no real money).</p>';
	} else {
		$box = PayPal_Sandbox_Checkout_Buttons::box( 'island_pulse_tickets', $ref, 'Pay now with PayPal (test)', 'Pay for your tickets now instead of waiting for the team to confirm.' );
	}
	return PayPal_Sandbox_Checkout_Buttons::insert( $output, $box, '<form ' );
}

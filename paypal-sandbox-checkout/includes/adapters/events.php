<?php
/**
 * Events (The Events Calendar): each upcoming paid event shows "Book a place with PayPal
 * (test)" under its price, for one place at the event's own price in J$. Free events that
 * welcome donations get the donation box instead.
 *
 * The price is read on the server from the event: its "Price: J$6,500" line, or the
 * calendar's own cost field when that is a plain number. Events that already sell tickets
 * through Event Tickets, and events that have started, are left as they are.
 *
 * Loads only on a site with The Events Calendar.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		if ( ! post_type_exists( 'tribe_events' ) ) {
			return;
		}
		add_filter( 'paypal_sandbox_checkout_amount', 'paypal_sandbox_checkout_event_amount', 10, 3 );
		add_action( 'paypal_sandbox_checkout_paid', 'paypal_sandbox_checkout_event_paid', 10, 4 );
		add_filter( 'the_content', 'paypal_sandbox_checkout_event_content', 20 );
		add_filter(
			'paypal_sandbox_checkout_offers',
			function ( $offers ) {
				$offers[] = 'Events: "Book a place with PayPal (test)" on each upcoming paid event, at the event\'s own price; free events that welcome donations show the donation box.';
				return $offers;
			}
		);
	},
	30
);

/** The event's price for one place in J$ (0 when free or not shown as a J$ amount). */
function paypal_sandbox_checkout_event_price( $post ) {
	$text = wp_strip_all_tags( (string) $post->post_content );
	if ( preg_match( '/Price:\s*J\$\s*([0-9][0-9,]*)/i', $text, $m ) ) {
		return (int) str_replace( ',', '', $m[1] );
	}
	$cost = trim( (string) get_post_meta( $post->ID, '_EventCost', true ) );
	if ( '' !== $cost && preg_match( '/^[0-9][0-9,]*(\.\d+)?$/', $cost ) ) {
		return (int) round( (float) str_replace( ',', '', $cost ) );
	}
	return 0;
}

/** True when the event has not started yet. */
function paypal_sandbox_checkout_event_upcoming( $post ) {
	$start = (string) get_post_meta( $post->ID, '_EventStartDate', true );
	if ( '' === $start ) {
		return false;
	}
	$ts = strtotime( $start . ' ' . wp_timezone_string() );
	return $ts && $ts > time();
}

/** True when Event Tickets already sells tickets for this event. */
function paypal_sandbox_checkout_event_has_tickets( $id ) {
	return function_exists( 'tribe_events_has_tickets' ) && tribe_events_has_tickets( $id );
}

/** The bookable event for this reference (EV-712), or a WP_Error. */
function paypal_sandbox_checkout_event_for( $ref ) {
	if ( ! preg_match( '/^EV-(\d+)$/', (string) $ref, $m ) ) {
		return new WP_Error( 'paypal_sandbox_event_ref', 'That event wasn\'t found.', array( 'status' => 404 ) );
	}
	$post = get_post( (int) $m[1] );
	if ( ! $post || 'tribe_events' !== $post->post_type || 'publish' !== $post->post_status ) {
		return new WP_Error( 'paypal_sandbox_event_ref', 'That event wasn\'t found.', array( 'status' => 404 ) );
	}
	if ( ! paypal_sandbox_checkout_event_upcoming( $post ) ) {
		return new WP_Error( 'paypal_sandbox_event_past', 'This event has already started, so places can\'t be booked online.', array( 'status' => 409 ) );
	}
	return $post;
}

function paypal_sandbox_checkout_event_amount( $found, $kind, $ref ) {
	if ( 'event_place' !== $kind ) {
		return $found;
	}
	$post = paypal_sandbox_checkout_event_for( $ref );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	$price = paypal_sandbox_checkout_event_price( $post );
	if ( $price <= 0 || paypal_sandbox_checkout_event_has_tickets( $post->ID ) ) {
		return new WP_Error( 'paypal_sandbox_event_free', 'This event has no price to pay online.', array( 'status' => 409 ) );
	}
	return array(
		'amount'      => $price,
		'currency'    => 'JMD',
		'description' => 'One place: ' . wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES ),
	);
}

/** Counts the paid place on the event and keeps PayPal's order id with it. */
function paypal_sandbox_checkout_event_paid( $kind, $ref, $usd, $paypal_id ) {
	if ( 'event_place' !== $kind ) {
		return;
	}
	$post = paypal_sandbox_checkout_event_for( $ref );
	if ( is_wp_error( $post ) ) {
		return;
	}
	update_post_meta( $post->ID, 'paypal_sandbox_places', (int) get_post_meta( $post->ID, 'paypal_sandbox_places', true ) + 1 );
	add_post_meta( $post->ID, 'paypal_sandbox_place_order', (string) $paypal_id );
}

/** Puts the box under the event's price line (or the donation box on a free event). */
function paypal_sandbox_checkout_event_content( $content ) {
	// The Events Calendar renders the event inside its own template and query, so this checks
	// the event itself rather than the main loop, and adds the box once per event.
	static $done = array();
	$post        = get_post();
	if ( is_admin() || is_archive() || is_home() || is_search() || ! $post || 'tribe_events' !== $post->post_type || isset( $done[ $post->ID ] ) ) {
		return $content;
	}
	if ( ! paypal_sandbox_checkout_event_upcoming( $post ) || paypal_sandbox_checkout_event_has_tickets( $post->ID ) ) {
		return $content;
	}
	$done[ $post->ID ] = true;
	$price             = paypal_sandbox_checkout_event_price( $post );
	if ( $price > 0 ) {
		$paid  = (int) get_post_meta( $post->ID, 'paypal_sandbox_places', true );
		$intro = 'Pay for one place now.' . ( $paid > 0 ? ' ' . sprintf( '%d paid online so far (test).', $paid ) : '' );
		$box   = PayPal_Sandbox_Checkout_Buttons::box( 'event_place', 'EV-' . $post->ID, 'Book a place with PayPal (test)', $intro );
	} elseif ( function_exists( 'paypal_sandbox_checkout_donation_box' ) && false !== stripos( wp_strip_all_tags( (string) $post->post_content ), 'donation' ) ) {
		$box = paypal_sandbox_checkout_donation_box( array( 'intro' => 'Entry is free. If you would like to give, choose an amount.' ) );
	} else {
		return $content;
	}
	if ( '' === $box ) {
		return $content;
	}
	$at = stripos( $content, 'Price:' );
	if ( false === $at ) {
		$at = stripos( $content, 'donation' );
	}
	$end = false === $at ? false : strpos( $content, '</p>', $at );
	return false === $end ? $content . $box : substr_replace( $content, $box, $end + 4, 0 );
}

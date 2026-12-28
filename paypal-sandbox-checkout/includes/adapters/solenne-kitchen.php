<?php
/**
 * Solenne's Kitchen: the "Order placed!" card ([sa_menu_order]) offers to pay the order now
 * with the PayPal test checkout instead of on delivery. The total is the one the Solenne
 * Hub plugin worked out on the server from its menu and delivery prices (J$), charged in
 * US$ at the demo rate.
 *
 * Loads only on a site with the Solenne Hub plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		if ( ! class_exists( 'Solenne_Hub' ) || ! post_type_exists( 'sa_order' ) ) {
			return;
		}
		add_filter( 'paypal_sandbox_checkout_amount', 'paypal_sandbox_checkout_sa_amount', 10, 3 );
		add_action( 'paypal_sandbox_checkout_paid', 'paypal_sandbox_checkout_sa_paid', 10, 4 );
		add_filter( 'do_shortcode_tag', 'paypal_sandbox_checkout_sa_form', 10, 2 );
		add_filter(
			'paypal_sandbox_checkout_offers',
			function ( $offers ) {
				$offers[] = 'Solenne\'s Kitchen: "Pay now with PayPal (test)" on the "Order placed!" card, instead of paying on delivery.';
				return $offers;
			}
		);
	},
	30
);

/** The kitchen order with this number (SA-3012), or null. */
function paypal_sandbox_checkout_sa_order( $ref ) {
	if ( ! preg_match( '/^SA-\d{4,}$/', (string) $ref ) ) {
		return null;
	}
	$orders = get_posts(
		array(
			'post_type'   => 'sa_order',
			'post_status' => 'publish',
			'numberposts' => 1,
			'meta_key'    => 'ref', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one order looked up by its number, as the plugin itself does.
			'meta_value'  => $ref, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
		)
	);
	return $orders ? $orders[0] : null;
}

function paypal_sandbox_checkout_sa_amount( $found, $kind, $ref ) {
	if ( 'solenne_kitchen' !== $kind ) {
		return $found;
	}
	$order = paypal_sandbox_checkout_sa_order( $ref );
	if ( ! $order ) {
		return new WP_Error( 'paypal_sandbox_sa_ref', 'That order wasn\'t found.', array( 'status' => 404 ) );
	}
	if ( get_post_meta( $order->ID, 'paypal_sandbox_order_id', true ) ) {
		return new WP_Error( 'paypal_sandbox_sa_paid', 'This order is already paid (test).', array( 'status' => 409 ) );
	}
	if ( in_array( get_post_meta( $order->ID, 'status', true ), array( 'delivered', 'cancelled' ), true ) ) {
		return new WP_Error( 'paypal_sandbox_sa_status', 'This order can no longer be paid online.', array( 'status' => 409 ) );
	}
	$total = (int) get_post_meta( $order->ID, 'total', true );
	if ( $total <= 0 ) {
		return new WP_Error( 'paypal_sandbox_sa_total', 'This order has no total to pay.', array( 'status' => 409 ) );
	}
	return array(
		'amount'      => $total,
		'currency'    => 'JMD',
		'description' => 'Solenne\'s Kitchen order ' . $ref,
	);
}

/** Notes the payment on the order. */
function paypal_sandbox_checkout_sa_paid( $kind, $ref, $usd, $paypal_id ) {
	if ( 'solenne_kitchen' !== $kind ) {
		return;
	}
	$order = paypal_sandbox_checkout_sa_order( $ref );
	if ( ! $order ) {
		return;
	}
	update_post_meta( $order->ID, 'paypal_sandbox_order_id', $paypal_id );
	update_post_meta( $order->ID, 'paypal_sandbox_usd', $usd );
	$notes = (string) get_post_meta( $order->ID, 'notes', true );
	update_post_meta( $order->ID, 'notes', trim( $notes . ' [Paid online: PayPal sandbox test, US$' . $usd . ', order ' . $paypal_id . '. No real money.]' ) );
}

/** Adds the PayPal box to the "Order placed!" card. */
function paypal_sandbox_checkout_sa_form( $output, $tag ) {
	if ( 'sa_menu_order' !== $tag || empty( $_GET['sa_ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only order number shown back after the form's own redirect.
		return $output;
	}
	$ref   = strtoupper( sanitize_text_field( wp_unslash( $_GET['sa_ref'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- as above.
	$order = paypal_sandbox_checkout_sa_order( $ref );
	if ( ! $order || false === strpos( $output, 'sa-confirm' ) ) {
		return $output;
	}
	if ( get_post_meta( $order->ID, 'paypal_sandbox_order_id', true ) ) {
		$box    = '<p><strong>Paid online</strong> with the PayPal sandbox (test, no real money).</p>';
		$output = str_replace( ', paid on delivery or collection.', ', paid online (test).', $output );
	} else {
		$box = PayPal_Sandbox_Checkout_Buttons::box( 'solenne_kitchen', $ref, 'Or pay now with PayPal (test)', 'Skip paying on delivery: pay the order total now.' );
	}
	return PayPal_Sandbox_Checkout_Buttons::insert( $output, $box, '<p><a class="wp-block-button__link"' );
}

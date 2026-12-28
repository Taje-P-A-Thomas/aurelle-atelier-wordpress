<?php
/**
 * Ironridge Trucking & Rentals: after a haulage job is booked ([pw_booking_form]), the "Job
 * booked" card offers a 25% booking deposit with the PayPal test checkout. The price is the
 * Ironridge Haulage plugin's own estimate (truck x distance x crew, in J$), worked out again
 * on the server, and charged in US$ at the demo rate.
 *
 * Vehicle rentals run on VikRentCar (a third-party plugin with its own payment methods), so
 * they are not covered here.
 *
 * Loads only on a site with the Ironridge Haulage plugin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		if ( ! class_exists( 'Ironridge_Haulage' ) || ! post_type_exists( 'ir_job' ) ) {
			return;
		}
		add_filter( 'paypal_sandbox_checkout_amount', 'paypal_sandbox_checkout_ir_amount', 10, 3 );
		add_action( 'paypal_sandbox_checkout_paid', 'paypal_sandbox_checkout_ir_paid', 10, 4 );
		add_filter( 'do_shortcode_tag', 'paypal_sandbox_checkout_ir_form', 10, 2 );
		add_filter(
			'paypal_sandbox_checkout_offers',
			function ( $offers ) {
				$offers[] = 'Ironridge: a 25% booking deposit with PayPal (test) on the "Job booked" card after a haulage booking.';
				return $offers;
			}
		);
	},
	30
);

/** The deposit share. */
function paypal_sandbox_checkout_ir_rate() {
	return (float) apply_filters( 'paypal_sandbox_checkout_ironridge_deposit', 0.25 );
}

/** The job with this reference (IR-20154), or null. */
function paypal_sandbox_checkout_ir_job( $ref ) {
	if ( ! preg_match( '/^IR-\d{5,}$/', (string) $ref ) ) {
		return null;
	}
	$jobs = get_posts(
		array(
			'post_type'   => 'ir_job',
			'post_status' => 'publish',
			'numberposts' => 1,
			'meta_key'    => 'ref', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one job looked up by its reference, as the plugin itself does.
			'meta_value'  => $ref, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
		)
	);
	return $jobs ? $jobs[0] : null;
}

function paypal_sandbox_checkout_ir_amount( $found, $kind, $ref ) {
	if ( 'ironridge_deposit' !== $kind ) {
		return $found;
	}
	$job = paypal_sandbox_checkout_ir_job( $ref );
	if ( ! $job ) {
		return new WP_Error( 'paypal_sandbox_ir_ref', 'That job wasn\'t found.', array( 'status' => 404 ) );
	}
	if ( get_post_meta( $job->ID, 'paypal_sandbox_order_id', true ) ) {
		return new WP_Error( 'paypal_sandbox_ir_paid', 'The deposit for this job is already paid (test).', array( 'status' => 409 ) );
	}
	if ( in_array( get_post_meta( $job->ID, 'status', true ), array( 'delivered', 'cancelled' ), true ) ) {
		return new WP_Error( 'paypal_sandbox_ir_status', 'This job can no longer take a deposit online.', array( 'status' => 409 ) );
	}
	$price = Ironridge_Haulage::quote( get_post_meta( $job->ID, 'size', true ), get_post_meta( $job->ID, 'zone', true ), get_post_meta( $job->ID, 'speed', true ) );
	if ( ! $price ) {
		return new WP_Error( 'paypal_sandbox_ir_quote', 'This job has no price to take a deposit for.', array( 'status' => 409 ) );
	}
	return array(
		'amount'      => (int) round( $price * paypal_sandbox_checkout_ir_rate() ),
		'currency'    => 'JMD',
		'description' => 'Ironridge haulage deposit, job ' . $ref,
	);
}

/** Notes the deposit on the job (shown in its details in the dashboard). */
function paypal_sandbox_checkout_ir_paid( $kind, $ref, $usd, $paypal_id ) {
	if ( 'ironridge_deposit' !== $kind ) {
		return;
	}
	$job = paypal_sandbox_checkout_ir_job( $ref );
	if ( ! $job ) {
		return;
	}
	update_post_meta( $job->ID, 'paypal_sandbox_order_id', $paypal_id );
	update_post_meta( $job->ID, 'paypal_sandbox_usd', $usd );
	$notes = (string) get_post_meta( $job->ID, 'notes', true );
	update_post_meta( $job->ID, 'notes', trim( $notes . "\nPayPal sandbox test deposit paid: US$" . $usd . ' (PayPal order ' . $paypal_id . '). No real money.' ) );
}

/** Adds the deposit box to the "Job booked" card. */
function paypal_sandbox_checkout_ir_form( $output, $tag ) {
	if ( 'pw_booking_form' !== $tag || empty( $_GET['pw_ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only reference shown back after the form's own redirect.
		return $output;
	}
	$ref = strtoupper( sanitize_text_field( wp_unslash( $_GET['pw_ref'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- as above.
	$job = paypal_sandbox_checkout_ir_job( $ref );
	if ( ! $job || false === strpos( $output, 'pw-confirm' ) ) {
		return $output;
	}
	if ( get_post_meta( $job->ID, 'paypal_sandbox_order_id', true ) ) {
		$box = '<p><strong>Deposit paid</strong> with the PayPal sandbox (test, no real money).</p>';
	} else {
		$box = PayPal_Sandbox_Checkout_Buttons::box( 'ironridge_deposit', $ref, 'Pay a ' . (int) round( paypal_sandbox_checkout_ir_rate() * 100 ) . '% booking deposit (test)', 'Optional: the dispatcher confirms the final price either way.' );
	}
	return PayPal_Sandbox_Checkout_Buttons::insert( $output, $box, '<p><a class="wp-block-button__link"' );
}

<?php
/**
 * Willowmere Gardens: after a booking enquiry is sent ([wm_booking]), the thank-you message
 * offers a 25% hire deposit with the PayPal test checkout. The hire is worked out on the
 * server from the enquiry's event type, guests, length and add-ons with the Willowmere Lawn
 * Studio plugin's own price lists (in J$), then charged in US$ at the demo rate.
 *
 * Loads only on a site with the Willowmere Lawn Studio plugin (WM_SERVICES and wm_booking).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		if ( ! defined( 'WM_SERVICES' ) || ! defined( 'WM_SIZES' ) || ! defined( 'WM_FREQ' ) || ! defined( 'WM_ADDONS' ) || ! post_type_exists( 'wm_booking' ) ) {
			return;
		}
		add_action( 'save_post_wm_booking', 'paypal_sandbox_checkout_wm_saved', 10, 3 );
		add_filter( 'wp_redirect', 'paypal_sandbox_checkout_wm_redirect', 10, 1 );
		add_filter( 'paypal_sandbox_checkout_amount', 'paypal_sandbox_checkout_wm_amount', 10, 3 );
		add_action( 'paypal_sandbox_checkout_paid', 'paypal_sandbox_checkout_wm_paid', 10, 4 );
		add_filter( 'do_shortcode_tag', 'paypal_sandbox_checkout_wm_form', 10, 2 );
		add_filter(
			'paypal_sandbox_checkout_offers',
			function ( $offers ) {
				$offers[] = 'Willowmere Gardens: a 25% hire deposit with PayPal (test) after a booking enquiry is sent.';
				return $offers;
			}
		);
	},
	30
);

/** The deposit share. */
function paypal_sandbox_checkout_wm_rate() {
	return (float) apply_filters( 'paypal_sandbox_checkout_willowmere_deposit', 0.25 );
}

/**
 * The hire in J$, from the plugin's own lists: event base x guests x length, plus add-ons,
 * rounded to the nearest J$100 like the price calculator. Null for an unknown choice.
 */
function paypal_sandbox_checkout_wm_hire( $type, $size, $len, $adds ) {
	$services = WM_SERVICES;
	$sizes    = WM_SIZES;
	$freq     = WM_FREQ;
	$addons   = WM_ADDONS;
	if ( ! isset( $services[ $type ], $sizes[ $size ], $freq[ $len ] ) ) {
		return null;
	}
	$total = $services[ $type ][1] * $sizes[ $size ][1] * $freq[ $len ][1];
	foreach ( (array) $adds as $a ) {
		if ( isset( $addons[ $a ] ) ) {
			$total += $addons[ $a ][1];
		}
	}
	return (int) ( round( $total / 100 ) * 100 );
}

/** The id of the enquiry saved in this request (for the redirect). */
function paypal_sandbox_checkout_wm_current( $id = null ) {
	static $current = 0;
	if ( null !== $id ) {
		$current = (int) $id;
	}
	return $current;
}

/** When the plugin saves a new enquiry, keep its choices and hire so the deposit can be priced later. */
function paypal_sandbox_checkout_wm_saved( $post_id, $post, $update ) {
	if ( $update || ! ( doing_action( 'admin_post_wm_booking' ) || doing_action( 'admin_post_nopriv_wm_booking' ) ) ) {
		return;
	}
	if ( ! isset( $_POST['_wmn'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wmn'] ) ), 'wm_booking' ) ) {
		return;
	}
	$type = isset( $_POST['wm_type'] ) ? sanitize_key( wp_unslash( $_POST['wm_type'] ) ) : '';
	$size = isset( $_POST['wm_size'] ) ? sanitize_key( wp_unslash( $_POST['wm_size'] ) ) : '';
	$len  = isset( $_POST['wm_len'] ) ? sanitize_key( wp_unslash( $_POST['wm_len'] ) ) : '';
	$adds = isset( $_POST['wm_add'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['wm_add'] ) ) : array();
	$adds = array_values( array_intersect( $adds, array_keys( WM_ADDONS ) ) );
	$hire = paypal_sandbox_checkout_wm_hire( $type, $size, $len, $adds );
	if ( null === $hire ) {
		return;
	}
	update_post_meta( $post_id, 'wm_type', $type );
	update_post_meta( $post_id, 'wm_size', $size );
	update_post_meta( $post_id, 'wm_len', $len );
	update_post_meta( $post_id, 'wm_adds', $adds );
	update_post_meta( $post_id, 'wm_hire_jmd', $hire );
	paypal_sandbox_checkout_wm_current( $post_id );
}

/** The plugin's "enquiry is in" redirect also names the enquiry, with a token, for the deposit box. */
function paypal_sandbox_checkout_wm_redirect( $location ) {
	$id = paypal_sandbox_checkout_wm_current();
	if ( $id && is_string( $location ) && false !== strpos( $location, 'wm_sent=1' ) ) {
		$hash = '';
		$at   = strpos( $location, '#' );
		$base = $location;
		if ( false !== $at ) {
			$hash = substr( $location, $at );
			$base = substr( $location, 0, $at );
		}
		$location = add_query_arg(
			array(
				'wm_booking' => $id,
				'wm_pt'      => PayPal_Sandbox_Checkout_Payments::token_for( 'willowmere_deposit', (string) $id ),
			),
			$base
		) . $hash;
	}
	return $location;
}

function paypal_sandbox_checkout_wm_amount( $found, $kind, $ref ) {
	if ( 'willowmere_deposit' !== $kind ) {
		return $found;
	}
	$id   = ctype_digit( (string) $ref ) ? (int) $ref : 0;
	$post = $id ? get_post( $id ) : null;
	if ( ! $post || 'wm_booking' !== $post->post_type ) {
		return new WP_Error( 'paypal_sandbox_wm_ref', 'That enquiry wasn\'t found.', array( 'status' => 404 ) );
	}
	if ( get_post_meta( $id, 'wm_paypal_sandbox', true ) ) {
		return new WP_Error( 'paypal_sandbox_wm_paid', 'The deposit for this date is already paid (test).', array( 'status' => 409 ) );
	}
	$hire = paypal_sandbox_checkout_wm_hire( get_post_meta( $id, 'wm_type', true ), get_post_meta( $id, 'wm_size', true ), get_post_meta( $id, 'wm_len', true ), (array) get_post_meta( $id, 'wm_adds', true ) );
	if ( ! $hire ) {
		return new WP_Error( 'paypal_sandbox_wm_quote', 'This enquiry has no hire price to take a deposit for.', array( 'status' => 409 ) );
	}
	$services = WM_SERVICES;
	$type     = get_post_meta( $id, 'wm_type', true );
	return array(
		'amount'      => (int) round( $hire * paypal_sandbox_checkout_wm_rate() ),
		'currency'    => 'JMD',
		'description' => 'Willowmere Gardens deposit, ' . $services[ $type ][0] . ', ' . get_post_meta( $id, 'wm_date', true ),
		'hire'        => $hire,
	);
}

/** Notes the deposit on the enquiry. */
function paypal_sandbox_checkout_wm_paid( $kind, $ref, $usd, $paypal_id ) {
	if ( 'willowmere_deposit' !== $kind ) {
		return;
	}
	$id   = (int) $ref;
	$line = 'PayPal sandbox test deposit paid: US$' . $usd . ' (PayPal order ' . $paypal_id . '). No real money.';
	update_post_meta( $id, 'wm_paypal_sandbox', $line );
	$post = get_post( $id );
	if ( $post ) {
		wp_update_post(
			array(
				'ID'           => $id,
				'post_content' => trim( $post->post_content . "\n\n" . $line ),
			)
		);
	}
}

/** Adds the deposit box under "your enquiry is in". */
function paypal_sandbox_checkout_wm_form( $output, $tag ) {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only values from the form's own redirect; the token is checked below.
	if ( 'wm_booking' !== $tag || empty( $_GET['wm_sent'] ) || empty( $_GET['wm_booking'] ) || empty( $_GET['wm_pt'] ) ) {
		return $output;
	}
	$id    = absint( $_GET['wm_booking'] );
	$token = sanitize_text_field( wp_unslash( $_GET['wm_pt'] ) );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( ! $id || ! hash_equals( PayPal_Sandbox_Checkout_Payments::token_for( 'willowmere_deposit', (string) $id ), $token ) ) {
		return $output;
	}
	if ( get_post_meta( $id, 'wm_paypal_sandbox', true ) ) {
		$box = '<div class="wm-ok">Your deposit is paid (PayPal sandbox test, no real money). We will be in touch to confirm the date.</div>';
	} else {
		$box = PayPal_Sandbox_Checkout_Buttons::box( 'willowmere_deposit', (string) $id, 'Hold your date: pay a ' . (int) round( paypal_sandbox_checkout_wm_rate() * 100 ) . '% deposit (test)', 'Optional. You can also wait for our call; nothing is due until the date is agreed.' );
	}
	return PayPal_Sandbox_Checkout_Buttons::insert( $output, $box, '<form ' );
}

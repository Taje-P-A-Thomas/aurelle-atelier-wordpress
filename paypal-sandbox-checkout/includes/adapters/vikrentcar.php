<?php
/**
 * Car rentals (VikRentCar): the rental order page a customer gets after booking a car shows
 * "Pay for this rental with PayPal (test)" for the order total.
 *
 * The free VikRentCar has no PayPal of its own, so this fills that gap. The total is read on
 * the server from VikRentCar's own order record (in the site's currency, J$ on Ironridge),
 * and the box only shows to whoever has the order's private link (its sid and ts). A paid
 * rental gets the amount paid and an admin note on the order in VikRentCar.
 *
 * Loads only on a site with VikRentCar's tables.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		if ( ! defined( 'VIKRENTCAR_SOFTWARE_VERSION' ) && ! class_exists( 'VikRentCarBuilder' ) && ! is_dir( WP_PLUGIN_DIR . '/vikrentcar' ) ) {
			return;
		}
		add_filter( 'paypal_sandbox_checkout_amount', 'paypal_sandbox_checkout_vrc_amount', 10, 3 );
		add_action( 'paypal_sandbox_checkout_paid', 'paypal_sandbox_checkout_vrc_paid', 10, 4 );
		add_filter( 'the_content', 'paypal_sandbox_checkout_vrc_content', 99 );
		add_filter(
			'paypal_sandbox_checkout_offers',
			function ( $offers ) {
				$offers[] = 'Car rentals (VikRentCar): "Pay for this rental with PayPal (test)" on the rental order page, for the order total.';
				return $offers;
			}
		);
	},
	30
);

/** VikRentCar's orders table and which of its columns this site has (cached). */
function paypal_sandbox_checkout_vrc_table() {
	static $info = null;
	if ( null !== $info ) {
		return $info;
	}
	global $wpdb;
	$table = $wpdb->prefix . 'vikrentcar_orders';
	$info  = array();
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
		$cols = (array) $wpdb->get_col( "SHOW COLUMNS FROM `$table`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table name.
		$info = array(
			'table' => $table,
			'total' => in_array( 'order_total', $cols, true ) ? 'order_total' : ( in_array( 'total', $cols, true ) ? 'total' : '' ),
			'paid'  => in_array( 'totpaid', $cols, true ) ? 'totpaid' : '',
			'notes' => in_array( 'adminnotes', $cols, true ) ? 'adminnotes' : '',
		);
		if ( '' === $info['total'] || ! in_array( 'sid', $cols, true ) || ! in_array( 'ts', $cols, true ) || ! in_array( 'status', $cols, true ) ) {
			$info = array();
		}
	}
	return $info;
}

/** One rental order as an array, by id, or null. */
function paypal_sandbox_checkout_vrc_order( $id ) {
	$t = paypal_sandbox_checkout_vrc_table();
	if ( ! $t || (int) $id <= 0 ) {
		return null;
	}
	global $wpdb;
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery -- fixed table name; the id is prepared.
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$t['table']}` WHERE id = %d", (int) $id ), ARRAY_A );
	return $row ? $row : null;
}

/** The rental's currency: VikRentCar's own setting, J$ or US$. */
function paypal_sandbox_checkout_vrc_currency() {
	global $wpdb;
	$table = $wpdb->prefix . 'vikrentcar_config';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
		return 'JMD';
	}
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery -- fixed table name.
	$code = strtoupper( (string) $wpdb->get_var( "SELECT setting FROM `$table` WHERE param = 'currencyname' LIMIT 1" ) );
	return 'USD' === $code ? 'USD' : 'JMD';
}

function paypal_sandbox_checkout_vrc_amount( $found, $kind, $ref ) {
	if ( 'vikrentcar' !== $kind ) {
		return $found;
	}
	$order = preg_match( '/^VRC-(\d+)$/', (string) $ref, $m ) ? paypal_sandbox_checkout_vrc_order( (int) $m[1] ) : null;
	if ( ! $order ) {
		return new WP_Error( 'paypal_sandbox_vrc_ref', 'That rental wasn\'t found.', array( 'status' => 404 ) );
	}
	if ( get_option( 'paypal_sandbox_checkout_vrc_' . (int) $order['id'] ) ) {
		return new WP_Error( 'paypal_sandbox_vrc_paid', 'This rental is already paid (test).', array( 'status' => 409 ) );
	}
	if ( 'cancelled' === strtolower( (string) $order['status'] ) ) {
		return new WP_Error( 'paypal_sandbox_vrc_cancelled', 'This rental was cancelled.', array( 'status' => 409 ) );
	}
	$t     = paypal_sandbox_checkout_vrc_table();
	$total = (float) $order[ $t['total'] ];
	if ( $total <= 0 ) {
		return new WP_Error( 'paypal_sandbox_vrc_total', 'This rental has no total to pay.', array( 'status' => 409 ) );
	}
	return array(
		'amount'      => $total,
		'currency'    => paypal_sandbox_checkout_vrc_currency(),
		'description' => 'Car rental order ' . (int) $order['id'],
	);
}

/** Marks the rental paid: a flag here, plus the amount paid and an admin note in VikRentCar. */
function paypal_sandbox_checkout_vrc_paid( $kind, $ref, $usd, $paypal_id ) {
	if ( 'vikrentcar' !== $kind || ! preg_match( '/^VRC-(\d+)$/', (string) $ref, $m ) ) {
		return;
	}
	$order = paypal_sandbox_checkout_vrc_order( (int) $m[1] );
	if ( ! $order ) {
		return;
	}
	update_option(
		'paypal_sandbox_checkout_vrc_' . (int) $order['id'],
		array(
			'paypal' => (string) $paypal_id,
			'usd'    => (string) $usd,
			'time'   => time(),
		),
		false
	);
	$t   = paypal_sandbox_checkout_vrc_table();
	$set = array();
	if ( '' !== $t['paid'] ) {
		$set[ $t['paid'] ] = (float) $order[ $t['total'] ];
	}
	if ( '' !== $t['notes'] ) {
		$set[ $t['notes'] ] = trim( (string) $order[ $t['notes'] ] . "\n" . 'Paid online: PayPal sandbox test, US$' . $usd . ', order ' . $paypal_id . '. No real money.' );
	}
	if ( $set ) {
		global $wpdb;
		$wpdb->update( $t['table'], $set, array( 'id' => (int) $order['id'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- VikRentCar's own order row.
	}
}

/** Adds the box to the rental order page, for the order its private link names. */
function paypal_sandbox_checkout_vrc_content( $content ) {
	static $done = false;
	if ( $done || empty( $_GET['sid'] ) || empty( $_GET['ts'] ) || is_admin() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only lookup of the customer's own order link.
		return $content;
	}
	$sid = preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_GET['sid'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- as above.
	$ts  = preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_GET['ts'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- as above.
	$t   = paypal_sandbox_checkout_vrc_table();
	if ( '' === $sid || '' === $ts || ! $t ) {
		return $content;
	}
	global $wpdb;
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery -- fixed table name; values are prepared.
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$t['table']}` WHERE sid = %s AND ts = %s LIMIT 1", $sid, $ts ) );
	if ( $id <= 0 ) {
		return $content;
	}
	$done = true;
	if ( get_option( 'paypal_sandbox_checkout_vrc_' . $id ) ) {
		$box = '<div class="paypal-sandbox is-paid"><p class="paypal-sandbox__title">Paid online with PayPal (test)</p><p class="paypal-sandbox__intro">This rental was paid with the PayPal sandbox. No real money moved.</p></div>';
	} else {
		$box = PayPal_Sandbox_Checkout_Buttons::box( 'vikrentcar', 'VRC-' . $id, 'Pay for this rental with PayPal (test)', 'Pay the rental total now instead of at pickup.' );
	}
	return '' === $box ? $content : $box . $content;
}

<?php
/**
 * WooCommerce: a "PayPal (test sandbox)" payment method for the classic checkout and the
 * Checkout block. The order is placed as pending, the order-pay page shows the PayPal test
 * buttons for the order total (J$ converted to US$ at the demo rate), and a captured
 * payment completes the order with PayPal's order id as the transaction id.
 *
 * Loads only when WooCommerce is active.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const PAYPAL_SANDBOX_CHECKOUT_WC_ID = 'paypal_sandbox_checkout';

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
			return;
		}
		require_once __DIR__ . '/woocommerce-gateway.php';

		add_filter(
			'woocommerce_payment_gateways',
			function ( $gateways ) {
				$gateways[] = 'PayPal_Sandbox_Checkout_WC_Gateway';
				return $gateways;
			}
		);

		// The Checkout block lists the method too (classic checkout needs nothing more).
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			function ( $registry ) {
				if ( ! class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
					return;
				}
				require_once __DIR__ . '/woocommerce-blocks.php';
				$registry->register( new PayPal_Sandbox_Checkout_WC_Blocks() );
			}
		);

		// Declare that the method works with WooCommerce's order tables and the Checkout block.
		add_action(
			'before_woocommerce_init',
			function () {
				if ( class_exists( 'Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
					Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PAYPAL_SANDBOX_CHECKOUT_FILE, true );
					Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', PAYPAL_SANDBOX_CHECKOUT_FILE, true );
				}
			}
		);

		add_filter( 'paypal_sandbox_checkout_amount', 'paypal_sandbox_checkout_wc_amount', 10, 3 );
		add_action( 'paypal_sandbox_checkout_paid', 'paypal_sandbox_checkout_wc_paid', 10, 5 );
		add_filter( 'paypal_sandbox_checkout_capture_response', 'paypal_sandbox_checkout_wc_response', 10, 3 );
		add_filter(
			'paypal_sandbox_checkout_offers',
			function ( $offers ) {
				$offers[] = 'WooCommerce: the payment method "PayPal (test sandbox)". Turn it on under WooCommerce > Settings > Payments.';
				return $offers;
			}
		);
	},
	20
);

/** The order behind ref, when it can still be paid with this method. */
function paypal_sandbox_checkout_wc_order( $ref ) {
	if ( ! function_exists( 'wc_get_order' ) || ! ctype_digit( (string) $ref ) ) {
		return null;
	}
	$order = wc_get_order( (int) $ref );
	return ( $order && is_a( $order, 'WC_Order' ) ) ? $order : null;
}

/** Amount for kind wc_order: the order total, in the order's currency (US$ or J$). */
function paypal_sandbox_checkout_wc_amount( $found, $kind, $ref ) {
	if ( 'wc_order' !== $kind ) {
		return $found;
	}
	$order = paypal_sandbox_checkout_wc_order( $ref );
	if ( ! $order ) {
		return new WP_Error( 'paypal_sandbox_wc_order', 'That order wasn\'t found.', array( 'status' => 404 ) );
	}
	if ( PAYPAL_SANDBOX_CHECKOUT_WC_ID !== $order->get_payment_method() ) {
		return new WP_Error( 'paypal_sandbox_wc_method', 'This order is set to be paid another way.', array( 'status' => 409 ) );
	}
	if ( ! $order->needs_payment() ) {
		return new WP_Error( 'paypal_sandbox_wc_paid', 'This order has already been paid, or can no longer be paid.', array( 'status' => 409 ) );
	}
	return array(
		'amount'      => (float) $order->get_total(),
		'currency'    => $order->get_currency(),
		'description' => get_bloginfo( 'name' ) . ' order #' . $order->get_order_number(),
	);
}

/** A captured test payment completes the order. */
function paypal_sandbox_checkout_wc_paid( $kind, $ref, $usd, $paypal_id, $record ) {
	if ( 'wc_order' !== $kind ) {
		return;
	}
	$order = paypal_sandbox_checkout_wc_order( $ref );
	if ( ! $order ) {
		return;
	}
	$order->add_order_note(
		sprintf(
			'PayPal sandbox test payment, no real money. US$%1$s captured (PayPal order %2$s%3$s) for an order total of %4$s.',
			$usd,
			$paypal_id,
			! empty( $record['capture_id'] ) ? ', capture ' . $record['capture_id'] : '',
			paypal_sandbox_checkout_label( $order->get_total(), $order->get_currency() )
		)
	);
	$order->update_meta_data( '_paypal_sandbox_order_id', $paypal_id );
	$order->update_meta_data( '_paypal_sandbox_usd', $usd );
	$order->save();
	$order->payment_complete( $paypal_id );
}

/** After the test payment, the visitor goes to the order-received page. */
function paypal_sandbox_checkout_wc_response( $response, $kind, $ref ) {
	if ( 'wc_order' === $kind ) {
		$order = paypal_sandbox_checkout_wc_order( $ref );
		if ( $order ) {
			$response['redirect'] = $order->get_checkout_order_received_url();
			$response['message'] .= ' Taking you to your order…';
		}
	}
	return $response;
}

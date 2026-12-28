<?php
/**
 * The PayPal test buttons on the page: an element with data-paypal-sandbox-kind, -ref and
 * -token becomes a box with the amount, the amber "Test only" note and PayPal's buttons.
 * The script and PayPal's SDK load only on pages that show one.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the payment box and loads its script where it is used.
 */
final class PayPal_Sandbox_Checkout_Buttons {

	const NOTE = 'Test only: PayPal sandbox, no real money. Pay with a PayPal sandbox buyer account.';

	/** Loads the button script and styles (once). Does nothing until the keys are saved. */
	public static function enqueue() {
		if ( ! PayPal_Sandbox_Checkout_API::is_ready() ) {
			return false;
		}
		if ( ! wp_script_is( 'paypal-sandbox-checkout', 'enqueued' ) ) {
			wp_enqueue_script( 'paypal-sandbox-checkout', PAYPAL_SANDBOX_CHECKOUT_URL . 'assets/checkout.js', array(), PAYPAL_SANDBOX_CHECKOUT_VERSION, true );
			wp_add_inline_script(
				'paypal-sandbox-checkout',
				'window.paypalSandboxCheckout = ' . wp_json_encode(
					array(
						'rest'  => esc_url_raw( rest_url( PayPal_Sandbox_Checkout_Payments::NS . '/' ) ),
						'nonce' => wp_create_nonce( 'wp_rest' ),
						'sdk'   => PayPal_Sandbox_Checkout_API::sdk_url(),
						'note'  => self::NOTE,
					)
				) . ';',
				'before'
			);
			wp_enqueue_style( 'paypal-sandbox-checkout', PAYPAL_SANDBOX_CHECKOUT_URL . 'assets/checkout.css', array(), PAYPAL_SANDBOX_CHECKOUT_VERSION );
		}
		return true;
	}

	/**
	 * What a box needs, for pages that build it in the browser (after a form is sent).
	 *
	 * @return array|null kind, ref, token, title, shown; null when nothing can be paid.
	 */
	public static function data( $kind, $ref, $title ) {
		if ( ! PayPal_Sandbox_Checkout_API::is_ready() ) {
			return null;
		}
		$what = PayPal_Sandbox_Checkout_Payments::resolve( $kind, $ref );
		if ( is_wp_error( $what ) ) {
			return null;
		}
		return array(
			'kind'  => $kind,
			'ref'   => (string) $ref,
			'token' => PayPal_Sandbox_Checkout_Payments::token_for( $kind, (string) $ref ),
			'title' => $title,
			'shown' => $what['shown'],
		);
	}

	/**
	 * The box's HTML ('' when the keys aren't saved or there is nothing to pay).
	 *
	 * @param string $kind  Adapter kind, such as wc_order.
	 * @param string $ref   The site's own reference for the thing being paid for.
	 * @param string $title Heading, such as "Pay the deposit now (test)".
	 * @param string $intro Optional line under the heading.
	 */
	public static function box( $kind, $ref, $title, $intro = '' ) {
		$d = self::data( $kind, $ref, $title );
		if ( ! $d || ! self::enqueue() ) {
			return '';
		}
		return '<div class="paypal-sandbox" data-paypal-sandbox-kind="' . esc_attr( $d['kind'] ) . '" data-paypal-sandbox-ref="' . esc_attr( $d['ref'] ) . '" data-paypal-sandbox-token="' . esc_attr( $d['token'] ) . '">'
		. '<p class="paypal-sandbox__title">' . esc_html( $title ) . '</p>'
		. ( '' !== $intro ? '<p class="paypal-sandbox__intro">' . esc_html( $intro ) . '</p>' : '' )
		. '<p class="paypal-sandbox__amount">Amount: <strong>' . esc_html( $d['shown'] ) . '</strong></p>'
		. '<p class="paypal-sandbox__note" role="note">' . esc_html( self::NOTE ) . '</p>'
		. '<div class="paypal-sandbox__buttons"></div>'
		. '<p class="paypal-sandbox__status" role="status" aria-live="polite"></p>'
		. '<noscript><p class="paypal-sandbox__status">Turn on JavaScript to see the PayPal test buttons.</p></noscript>'
		. '</div>';
	}

	/** Puts $box into $html just before the first $before (or at the end when it isn't there). */
	public static function insert( $html, $box, $before ) {
		if ( '' === $box ) {
			return $html;
		}
		$at = '' === $before ? false : strpos( $html, $before );
		return false === $at ? $html . $box : substr_replace( $html, $box, $at, 0 );
	}
}

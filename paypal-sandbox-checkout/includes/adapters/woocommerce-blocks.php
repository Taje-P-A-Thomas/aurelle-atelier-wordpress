<?php
/**
 * Lists "PayPal (test sandbox)" in WooCommerce's Checkout block. The block places the order
 * and follows the method's redirect to the order-pay page, where the PayPal test buttons are.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Checkout block integration for the test payment method.
 */
final class PayPal_Sandbox_Checkout_WC_Blocks extends AbstractPaymentMethodType {

	/**
	 * The payment method's id.
	 *
	 * @var string
	 */
	protected $name = PAYPAL_SANDBOX_CHECKOUT_WC_ID;

	public function initialize() {
		$this->settings = get_option( 'woocommerce_' . PAYPAL_SANDBOX_CHECKOUT_WC_ID . '_settings', array() );
	}

	public function is_active() {
		$gateways = function_exists( 'WC' ) && WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		return isset( $gateways[ PAYPAL_SANDBOX_CHECKOUT_WC_ID ] ) && $gateways[ PAYPAL_SANDBOX_CHECKOUT_WC_ID ]->is_available();
	}

	public function get_payment_method_script_handles() {
		wp_register_script(
			'paypal-sandbox-checkout-blocks',
			PAYPAL_SANDBOX_CHECKOUT_URL . 'assets/blocks.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element' ),
			PAYPAL_SANDBOX_CHECKOUT_VERSION,
			true
		);
		return array( 'paypal-sandbox-checkout-blocks' );
	}

	public function get_payment_method_data() {
		return array(
			'title'       => $this->get_setting( 'title', 'PayPal (test sandbox)' ),
			'description' => $this->get_setting( 'description', 'Test only: PayPal sandbox, no real money. You pay on the next page with a PayPal sandbox buyer account.' ),
			'supports'    => array( 'products' ),
		);
	}
}

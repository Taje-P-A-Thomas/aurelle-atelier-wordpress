<?php
/**
 * The WooCommerce payment method "PayPal (test sandbox)". Loaded by woocommerce.php only
 * when WooCommerce is active.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PayPal sandbox test payments for WooCommerce orders.
 */
class PayPal_Sandbox_Checkout_WC_Gateway extends WC_Payment_Gateway {

	/** Sets the method up. */
	public function __construct() {
		$this->id                 = PAYPAL_SANDBOX_CHECKOUT_WC_ID;
		$this->method_title       = 'PayPal (test sandbox)';
		$this->method_description = 'Test payments through PayPal\'s sandbox: no real money. The order is placed as pending, then the buyer pays on the next page with a PayPal sandbox buyer account. J$ totals are charged in US$ at the demo rate. Keys go under Settings > PayPal test checkout.';
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();
		$this->title       = $this->get_option( 'title', 'PayPal (test sandbox)' );
		$this->description = $this->get_option( 'description', '' );
		$this->enabled     = $this->get_option( 'enabled', 'no' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
		add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'thank_you' ) );
	}

	/** The fields under WooCommerce > Settings > Payments > PayPal (test sandbox). */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => 'Turn on',
				'type'    => 'checkbox',
				'label'   => 'Offer PayPal (test sandbox) at checkout',
				'default' => 'no',
			),
			'title'       => array(
				'title'   => 'Name at checkout',
				'type'    => 'text',
				'default' => 'PayPal (test sandbox)',
			),
			'description' => array(
				'title'   => 'Text at checkout',
				'type'    => 'textarea',
				'default' => 'Test only: PayPal sandbox, no real money. You pay on the next page with a PayPal sandbox buyer account.',
			),
		);
	}

	/** Shown only when the keys are saved and the shop's currency can be charged in US$. */
	public function is_available() {
		if ( ! parent::is_available() || ! PayPal_Sandbox_Checkout_API::is_ready() ) {
			return false;
		}
		return in_array( get_woocommerce_currency(), array( 'USD', 'JMD' ), true );
	}

	/** Places the order as pending and sends the buyer to the page with the PayPal buttons. */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return array( 'result' => 'failure' );
		}
		if ( ! $order->has_status( 'pending' ) ) {
			$order->update_status( 'pending', 'Waiting for the PayPal sandbox test payment.' );
		}
		return array(
			'result'   => 'success',
			'redirect' => $order->get_checkout_payment_url( true ),
		);
	}

	/** The order-pay page: the total and the PayPal test buttons. */
	public function receipt_page( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->needs_payment() ) {
			return;
		}
		echo '<p>Your order is placed and waiting for payment. Pay below with the PayPal test checkout.</p>';
		$box = PayPal_Sandbox_Checkout_Buttons::box( 'wc_order', (string) $order->get_id(), 'Pay for order #' . $order->get_order_number() . ' (test)' );
		if ( '' === $box ) {
			echo '<p>The PayPal test checkout is not available right now. Your order is saved as pending.</p>';
			return;
		}
		echo $box; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts in PayPal_Sandbox_Checkout_Buttons::box().
	}

	/** The order-received page says the payment was a test. */
	public function thank_you( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order && $order->get_meta( '_paypal_sandbox_order_id' ) ) {
			echo '<p class="paypal-sandbox-gateway-note" style="padding:8px 10px;border:1px solid #e0a800;border-radius:8px;background:#fff4d6;color:#5b4300;font-weight:600">Paid with the PayPal sandbox: a test payment, no real money.</p>';
		}
	}
}

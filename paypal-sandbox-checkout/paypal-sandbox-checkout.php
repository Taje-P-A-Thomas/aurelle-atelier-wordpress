<?php
/**
 * Plugin Name: PayPal test checkout (sandbox)
 * Description: Adds PayPal SANDBOX test payments to this concept site: a WooCommerce payment method, and "Pay with PayPal (test)" on the site's own booking and order pages, donation pages, paid events and car rentals. No real money moves. Nothing shows until a sandbox Client ID and secret are saved under Settings > PayPal test checkout.
 * Version: 1.1.1
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: Taje Thomas
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * Built by Taje Thomas.
 *
 * The plugin only ever talks to PayPal's sandbox (https://api-m.sandbox.paypal.com); live
 * mode is not offered. Amounts are always worked out on the server from the site's own
 * records (an order, a booking or a request), never taken from the browser.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PAYPAL_SANDBOX_CHECKOUT_VERSION', '1.1.1' );
define( 'PAYPAL_SANDBOX_CHECKOUT_FILE', __FILE__ );
define( 'PAYPAL_SANDBOX_CHECKOUT_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/payments.php';
require_once __DIR__ . '/includes/buttons.php';
require_once __DIR__ . '/includes/settings.php';

/*
 * Each site's copy of this plugin holds only the adapters for that site's own code, so the
 * list below names every adapter and loads the ones present in includes/adapters/.
 * woocommerce-gateway.php and woocommerce-blocks.php are loaded by woocommerce.php.
 */
foreach ( array( 'woocommerce', 'island-pulse', 'driftwood-cove', 'willowmere-gardens', 'ironridge-haulage', 'solenne-kitchen', 'donations', 'events', 'vikrentcar' ) as $paypal_sandbox_checkout_adapter ) {
	if ( is_readable( __DIR__ . '/includes/adapters/' . $paypal_sandbox_checkout_adapter . '.php' ) ) {
		require_once __DIR__ . '/includes/adapters/' . $paypal_sandbox_checkout_adapter . '.php';
	}
}
unset( $paypal_sandbox_checkout_adapter );

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=paypal-sandbox-checkout' ) ) . '">Settings</a>' );
		return $links;
	}
);

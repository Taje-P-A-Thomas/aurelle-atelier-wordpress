<?php
/**
 * The PayPal test checkout plugin loads on its own, with only the adapters this site's copy
 * holds, and registers its routes, settings page and those adapters' hooks without errors.
 *
 * Run: php tests/paypal-sandbox-checkout-load-test.php
 */

define( 'ABSPATH', __DIR__ . '/' );

$plugin = dirname( __DIR__ ) . '/paypal-sandbox-checkout';
if ( ! is_dir( $plugin ) ) {
	$plugin = dirname( __DIR__ ) . '/plugins/paypal-sandbox-checkout';
}

$GLOBALS['hooks'] = array();
function add_action( $hook, $callback ) {
	$GLOBALS['hooks'][] = $hook;
}
function add_filter( $hook, $callback ) {
	$GLOBALS['hooks'][] = $hook;
}
function add_shortcode( $tag, $callback ) {
	$GLOBALS['hooks'][] = 'shortcode:' . $tag;
}
function plugin_dir_url( $file ) {
	return 'https://example.test/wp-content/plugins/paypal-sandbox-checkout/';
}
function plugin_basename( $file ) {
	return 'paypal-sandbox-checkout/paypal-sandbox-checkout.php';
}
function register_activation_hook( $file, $callback ) {
}

$fails = 0;
function check( $ok, $what ) {
	global $fails;
	echo ( $ok ? 'ok' : 'not ok' ) . " - {$what}\n";
	if ( ! $ok ) {
		++$fails;
	}
}

require $plugin . '/paypal-sandbox-checkout.php';

check( defined( 'PAYPAL_SANDBOX_CHECKOUT_VERSION' ), 'the plugin file loads' );
check( class_exists( 'PayPal_Sandbox_Checkout_Payments' ) && class_exists( 'PayPal_Sandbox_Checkout_API' ), 'the payment flow and the PayPal API load' );
check( in_array( 'rest_api_init', $GLOBALS['hooks'], true ), 'the payment routes are registered' );

$adapters = glob( $plugin . '/includes/adapters/*.php' );
$names    = array_map(
	function ( $file ) {
		return basename( $file, '.php' );
	},
	$adapters
);
check( count( $names ) > 0, 'this copy holds at least one adapter (' . implode( ', ', $names ) . ')' );
$loaded = array_map( 'realpath', get_included_files() );
foreach ( $names as $name ) {
	if ( in_array( $name, array( 'woocommerce-gateway', 'woocommerce-blocks' ), true ) ) {
		check( in_array( 'woocommerce', $names, true ), "{$name}.php comes with woocommerce.php, which loads it" );
		continue;
	}
	check( in_array( realpath( $plugin . '/includes/adapters/' . $name . '.php' ), $loaded, true ), "the {$name} adapter is loaded" );
}

exit( $fails ? 1 : 0 );

<?php
/**
 * The PayPal test checkout plugin's payment flow, run without WordPress: small stand-ins
 * replace WordPress's options, transients, filters and REST request, and a fake PayPal API
 * answers instead of the sandbox. It checks that the amount always comes from the site's own
 * records, that a payment link only works with its token, that a capture is marked paid only
 * when PayPal's answer matches exactly and only once, and that visitors are rate limited.
 *
 * Run: php tests/paypal-sandbox-checkout-flow-test.php
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );

$plugin = dirname( __DIR__ ) . '/paypal-sandbox-checkout';
if ( ! is_dir( $plugin ) ) {
	$plugin = dirname( __DIR__ ) . '/plugins/paypal-sandbox-checkout';
}

// ---- Stand-ins for the WordPress functions the flow uses. ----
$GLOBALS['wp_options']    = array();
$GLOBALS['wp_transients'] = array();
$GLOBALS['wp_filters']    = array();
$GLOBALS['wp_actions']    = array();

class WP_Error {
	public $code;
	public $message;
	public $data;
	public function __construct( $code = '', $message = '', $data = null ) {
		$this->code    = $code;
		$this->message = $message;
		$this->data    = $data;
	}
	public function get_error_code() {
		return $this->code;
	}
	public function get_error_message() {
		return $this->message;
	}
	public function get_error_data() {
		return $this->data;
	}
}

class WP_REST_Request implements ArrayAccess {
	private $params;
	public function __construct( $params ) {
		$this->params = $params;
	}
	#[\ReturnTypeWillChange]
	public function offsetExists( $key ) {
		return isset( $this->params[ $key ] );
	}
	#[\ReturnTypeWillChange]
	public function offsetGet( $key ) {
		return isset( $this->params[ $key ] ) ? $this->params[ $key ] : null;
	}
	#[\ReturnTypeWillChange]
	public function offsetSet( $key, $value ) {
		$this->params[ $key ] = $value;
	}
	#[\ReturnTypeWillChange]
	public function offsetUnset( $key ) {
		unset( $this->params[ $key ] );
	}
}

function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}
function add_action( $hook, $callback ) {
	$GLOBALS['wp_filters'][ $hook ][] = $callback;
}
function add_filter( $hook, $callback ) {
	$GLOBALS['wp_filters'][ $hook ][] = $callback;
}
function apply_filters( $hook, $value, ...$args ) {
	foreach ( isset( $GLOBALS['wp_filters'][ $hook ] ) ? $GLOBALS['wp_filters'][ $hook ] : array() as $callback ) {
		$value = $callback( $value, ...$args );
	}
	return $value;
}
function do_action( $hook, ...$args ) {
	$GLOBALS['wp_actions'][] = array( $hook, $args );
}
function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['wp_options'] ) ? $GLOBALS['wp_options'][ $key ] : $default;
}
function add_option( $key, $value ) {
	if ( array_key_exists( $key, $GLOBALS['wp_options'] ) ) {
		return false;
	}
	$GLOBALS['wp_options'][ $key ] = $value;
	return true;
}
function update_option( $key, $value ) {
	$GLOBALS['wp_options'][ $key ] = $value;
	return true;
}
function delete_option( $key ) {
	unset( $GLOBALS['wp_options'][ $key ] );
	return true;
}
function get_transient( $key ) {
	return array_key_exists( $key, $GLOBALS['wp_transients'] ) ? $GLOBALS['wp_transients'][ $key ] : false;
}
function set_transient( $key, $value ) {
	$GLOBALS['wp_transients'][ $key ] = $value;
	return true;
}
function delete_transient( $key ) {
	unset( $GLOBALS['wp_transients'][ $key ] );
	return true;
}
function wp_hash( $data ) {
	return hash_hmac( 'md5', $data, 'test-salt' );
}
function sanitize_text_field( $text ) {
	return trim( (string) $text );
}
function wp_unslash( $text ) {
	return $text;
}

// ---- A fake PayPal sandbox API: records what it was asked, answers what the test sets. ----
final class PayPal_Sandbox_Checkout_API {
	public static $ready    = true;
	public static $created  = array();
	public static $captures = 0;
	public static $answer   = null;
	public static function is_ready() {
		return self::$ready;
	}
	public static function create_order( $value, $custom_id, $description ) {
		self::$created[] = array( $value, $custom_id, $description );
		return array( 'id' => 'ORDER' . str_pad( (string) count( self::$created ), 6, '0', STR_PAD_LEFT ) );
	}
	public static function capture_order( $order_id ) {
		++self::$captures;
		$answer = self::$answer;
		return is_callable( $answer ) ? $answer( $order_id ) : $answer;
	}
}

require $plugin . '/includes/helpers.php';
require $plugin . '/includes/payments.php';

$fails = 0;
function check( $ok, $what ) {
	global $fails;
	echo ( $ok ? 'ok' : 'not ok' ) . " - {$what}\n";
	if ( ! $ok ) {
		++$fails;
	}
}
function status_of( $result ) {
	if ( ! is_wp_error( $result ) ) {
		return 200;
	}
	$data = $result->get_error_data();
	return is_array( $data ) && isset( $data['status'] ) ? $data['status'] : 0;
}
function paid_count() {
	$n = 0;
	foreach ( $GLOBALS['wp_actions'] as $action ) {
		if ( 'paypal_sandbox_checkout_paid' === $action[0] ) {
			++$n;
		}
	}
	return $n;
}
function capture_answer( $id, $value, $custom, $status = 'COMPLETED', $currency = 'USD' ) {
	return array(
		'id'             => $id,
		'status'         => 'COMPLETED',
		'purchase_units' => array(
			array(
				'payments' => array(
					'captures' => array(
						array(
							'id'        => 'CAP-' . $id,
							'status'    => $status,
							'amount'    => array(
								'currency_code' => $currency,
								'value'         => $value,
							),
							'custom_id' => $custom,
						),
					),
				),
			),
		),
	);
}

// The site's own prices, the way an adapter answers: a J$ booking and a US$ order.
$GLOBALS['prices'] = array(
	'booking:7' => array(
		'amount'      => 8400,
		'currency'    => 'JMD',
		'description' => 'Booking 7',
	),
	'order:9'   => array(
		'amount'      => 54.19,
		'currency'    => 'USD',
		'description' => 'Order 9',
	),
	'order:big' => array(
		'amount'   => 20000,
		'currency' => 'USD',
	),
	'order:eur' => array(
		'amount'   => 50,
		'currency' => 'EUR',
	),
);
add_filter(
	'paypal_sandbox_checkout_amount',
	function ( $found, $kind, $ref ) {
		$key = $kind . ':' . $ref;
		return isset( $GLOBALS['prices'][ $key ] ) ? $GLOBALS['prices'][ $key ] : $found;
	}
);
$pay = 'PayPal_Sandbox_Checkout_Payments';

function start( $kind, $ref, $token = null ) {
	$token = null === $token ? PayPal_Sandbox_Checkout_Payments::token_for( $kind, $ref ) : $token;
	return PayPal_Sandbox_Checkout_Payments::create(
		new WP_REST_Request(
			array(
				'kind'   => $kind,
				'ref'    => $ref,
				'token'  => $token,
				// A browser that sends its own amount is ignored.
				'amount' => '0.01',
			)
		)
	);
}
function finish( $id ) {
	return PayPal_Sandbox_Checkout_Payments::capture( new WP_REST_Request( array( 'id' => $id ) ) );
}

// ---- Working out the amount. ----
$r = $pay::resolve( 'booking', '7' );
check( ! is_wp_error( $r ) && '54.19' === $r['usd'], 'J$8,400 is asked for as US$54.19 at the demo rate' );
check( ! is_wp_error( $r ) && false !== strpos( $r['shown'], 'J$8,400' ) && false !== strpos( $r['shown'], 'US$54.19' ), 'both the J$ price and the US$ charge are shown' );
check( 404 === status_of( $pay::resolve( 'booking', 'missing' ) ), 'nothing to pay for gives a not-found error' );
check( 400 === status_of( $pay::resolve( 'order', 'big' ) ), 'amounts over US$10,000 are refused' );
check( 400 === status_of( $pay::resolve( 'order', 'eur' ) ), 'prices not in US$ or J$ are refused' );

// ---- Starting a payment. ----
check( 403 === status_of( start( 'booking', '7', 'wrong-token' ) ), 'a payment link with a wrong token is refused' );
check( 0 === count( PayPal_Sandbox_Checkout_API::$created ), 'PayPal is not asked when the token is wrong' );
PayPal_Sandbox_Checkout_API::$ready = false;
check( 503 === status_of( start( 'booking', '7' ) ), 'nothing starts until the keys are saved' );
PayPal_Sandbox_Checkout_API::$ready = true;
$started = start( 'booking', '7' );
check( ! is_wp_error( $started ) && ! empty( $started['id'] ), 'a valid link starts a PayPal order' );
check( '54.19' === PayPal_Sandbox_Checkout_API::$created[0][0], 'PayPal is asked for the server amount, not the browser one' );
check( 'booking:7' === PayPal_Sandbox_Checkout_API::$created[0][1], 'the order carries the site reference' );
$id = $started['id'];

// ---- Capturing it. ----
check( 400 === status_of( finish( 'not an id!' ) ), 'a malformed order id is refused' );
check( 404 === status_of( finish( 'ORDERNEVERSTARTED' ) ), 'an order this site never started is refused' );

PayPal_Sandbox_Checkout_API::$answer = capture_answer( $id, '54.19', 'booking:7' );
$done                                = finish( $id );
check( ! is_wp_error( $done ) && true === $done['ok'], 'a matching capture completes' );
check( 1 === paid_count(), 'the paid action runs once' );
check( is_array( get_option( 'paypal_sandbox_checkout_used_' . $id ) ), 'the PayPal order id is recorded as used' );
check( 1 === count( $pay::recent() ), 'the payment is in the recent list' );
check( 409 === status_of( finish( $id ) ), 'the same PayPal order cannot be used twice' );
check( 1 === paid_count(), 'a second capture marks nothing paid' );

// A wrong amount from PayPal: refused, nothing paid, and the id cannot be retried.
$second                              = start( 'order', '9' );
PayPal_Sandbox_Checkout_API::$answer = capture_answer( $second['id'], '1.00', 'order:9' );
$wrong                               = finish( $second['id'] );
check( 409 === status_of( $wrong ) && 'paypal_sandbox_mismatch' === $wrong->get_error_code(), 'a capture for a different amount is refused' );
check( 1 === paid_count(), 'a mismatched capture marks nothing paid' );
check( 409 === status_of( finish( $second['id'] ) ), 'a refused PayPal order cannot be tried again' );

// The price changed between starting and paying: refused before PayPal is asked to capture.
$third                                  = start( 'order', '9' );
$GLOBALS['prices']['order:9']['amount'] = 60;
$before                                 = PayPal_Sandbox_Checkout_API::$captures;
$changed                                = finish( $third['id'] );
check( 409 === status_of( $changed ) && 'paypal_sandbox_changed' === $changed->get_error_code(), 'a price that changed since the start is refused' );
check( $before === PayPal_Sandbox_Checkout_API::$captures, 'PayPal is not asked to capture when the price changed' );
$GLOBALS['prices']['order:9']['amount'] = 54.19;

// A declined card: the visitor may try again with the same order.
$fourth                              = start( 'order', '9' );
PayPal_Sandbox_Checkout_API::$answer = new WP_Error( 'paypal_sandbox_refused', 'declined', array( 'status' => 502, 'issue' => 'INSTRUMENT_DECLINED' ) );
check( 402 === status_of( finish( $fourth['id'] ) ), 'a declined test card asks for another payment method' );
check( false === get_option( 'paypal_sandbox_checkout_used_' . $fourth['id'] ), 'a declined order is not marked used, so it can be tried again' );
PayPal_Sandbox_Checkout_API::$answer = capture_answer( $fourth['id'], '54.19', 'order:9' );
check( ! is_wp_error( finish( $fourth['id'] ) ) && 2 === paid_count(), 'the retried order then completes' );

// Already captured at PayPal (for example in another tab): never marked paid here twice.
$fifth                               = start( 'order', '9' );
PayPal_Sandbox_Checkout_API::$answer = new WP_Error( 'paypal_sandbox_refused', 'already', array( 'status' => 502, 'issue' => 'ORDER_ALREADY_CAPTURED' ) );
check( 409 === status_of( finish( $fifth['id'] ) ), 'an order already captured at PayPal is refused' );
check( 2 === paid_count(), 'and nothing more is marked paid' );

// ---- Rate limits: 20 starts and 30 captures per visitor in 10 minutes. ----
$_SERVER['REMOTE_ADDR']   = '203.0.113.9';
$GLOBALS['wp_transients'] = array();
for ( $i = 0; $i < 20; $i++ ) {
	start( 'order', '9' );
}
check( 429 === status_of( start( 'order', '9' ) ), 'the 21st start from one visitor in 10 minutes is slowed down' );
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
check( 200 === status_of( start( 'order', '9' ) ), 'another visitor is not affected' );

exit( $fails ? 1 : 0 );

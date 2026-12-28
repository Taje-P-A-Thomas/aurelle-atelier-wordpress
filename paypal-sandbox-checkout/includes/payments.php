<?php
/**
 * The two public REST routes the buttons call, under /wp-json/paypal-sandbox/v1:
 *
 * - POST orders  {kind, ref, token}  works out the amount on the server (the filter
 *   paypal_sandbox_checkout_amount, answered by the adapters), creates the PayPal order and
 *   returns its id. The browser never sends an amount.
 * - POST capture {id}  captures it, checks that PayPal says COMPLETED for exactly that
 *   US$ amount and reference, uses each PayPal order id once, and then fires
 *   do_action( 'paypal_sandbox_checkout_paid', $kind, $ref, $usd, $paypal_order_id, $record ).
 *
 * If PayPal cannot be reached, the visitor is told so and nothing is marked paid.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server side of the test checkout: amounts, the PayPal order and its capture.
 */
final class PayPal_Sandbox_Checkout_Payments {

	const NS      = 'paypal-sandbox/v1';
	const PENDING = 'paypal_sandbox_checkout_pending_';
	const USED    = 'paypal_sandbox_checkout_used_';
	const LOG     = 'paypal_sandbox_checkout_log';

	/** Hooks the REST routes. */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/** J$ per US$1 for the fixed demo conversion (filter paypal_sandbox_checkout_jmd_per_usd). */
	public static function jmd_per_usd() {
		$rate = (float) apply_filters( 'paypal_sandbox_checkout_jmd_per_usd', 155 );
		return $rate > 0 ? $rate : 155.0;
	}

	/** The token a page gets for one payable thing, so the routes only answer for those. */
	public static function token_for( $kind, $ref ) {
		return substr( wp_hash( 'paypal_sandbox_checkout|' . $kind . '|' . $ref ), 0, 24 );
	}

	/**
	 * What one thing costs, from the site's own records.
	 *
	 * Adapters answer the filter paypal_sandbox_checkout_amount with
	 * array( 'amount' => 84000, 'currency' => 'JMD', 'description' => '...' ) or a WP_Error.
	 *
	 * @return array|WP_Error kind, ref, amount, currency, usd (string), description, shown.
	 */
	public static function resolve( $kind, $ref ) {
		$found = apply_filters( 'paypal_sandbox_checkout_amount', null, $kind, $ref );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		if ( ! is_array( $found ) || ! isset( $found['amount'], $found['currency'] ) ) {
			return new WP_Error( 'paypal_sandbox_unknown', 'There is nothing to pay for here.', array( 'status' => 404 ) );
		}
		$usd = paypal_sandbox_checkout_to_usd( $found['amount'], $found['currency'], self::jmd_per_usd() );
		if ( null === $usd ) {
			return new WP_Error( 'paypal_sandbox_currency', 'This price is not in US$ or J$, so it can\'t be paid with the PayPal test checkout.', array( 'status' => 400 ) );
		}
		if ( $usd < 1 || $usd > 10000 ) {
			return new WP_Error( 'paypal_sandbox_range', 'The PayPal test checkout takes amounts from US$1 to US$10,000.', array( 'status' => 400 ) );
		}
		$out          = array(
			'kind'        => $kind,
			'ref'         => $ref,
			'amount'      => (float) $found['amount'],
			'currency'    => strtoupper( $found['currency'] ),
			'usd'         => paypal_sandbox_checkout_money( $usd ),
			'description' => isset( $found['description'] ) ? (string) $found['description'] : $kind . ' ' . $ref,
		);
		$out['shown'] = self::shown( $out );
		return $out;
	}

	/** "J$84,000 (charged as US$541.94 at the demo rate US$1 = J$155)" or "US$541.94". */
	public static function shown( $resolved ) {
		if ( 'JMD' === $resolved['currency'] ) {
			return paypal_sandbox_checkout_label( $resolved['amount'], 'JMD' ) . ' (charged as US$' . number_format( (float) $resolved['usd'], 2 ) . ' at the demo rate US$1 = J$' . number_format( self::jmd_per_usd(), 0 ) . ')';
		}
		return 'US$' . number_format( (float) $resolved['usd'], 2 );
	}

	/** Registers the routes. */
	public static function routes() {
		register_rest_route(
			self::NS,
			'/orders',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'create' ),
				'args'                => array(
					'kind'  => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',
					),
					'ref'   => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'token' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/capture',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'capture' ),
				'args'                => array(
					'id' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/** POST orders: server amount, PayPal order, its id. */
	public static function create( WP_REST_Request $request ) {
		if ( ! PayPal_Sandbox_Checkout_API::is_ready() ) {
			return new WP_Error( 'paypal_sandbox_not_set_up', 'PayPal test checkout is not set up on this site.', array( 'status' => 503 ) );
		}
		$limited = self::rate_limit( 'create', 20 );
		if ( $limited ) {
			return $limited;
		}
		$kind  = (string) $request['kind'];
		$ref   = (string) $request['ref'];
		$token = (string) $request['token'];
		if ( '' === $kind || '' === $ref || ! hash_equals( self::token_for( $kind, $ref ), $token ) ) {
			return new WP_Error( 'paypal_sandbox_token', 'This payment link isn\'t valid. Please reload the page.', array( 'status' => 403 ) );
		}
		$what = self::resolve( $kind, $ref );
		if ( is_wp_error( $what ) ) {
			return $what;
		}
		$custom = $kind . ':' . $ref;
		$order  = PayPal_Sandbox_Checkout_API::create_order( $what['usd'], $custom, $what['description'] );
		if ( is_wp_error( $order ) ) {
			return $order;
		}
		$id = isset( $order['id'] ) ? (string) $order['id'] : '';
		if ( ! self::valid_id( $id ) ) {
			return new WP_Error( 'paypal_sandbox_create', 'PayPal did not start a payment. Please try again.', array( 'status' => 502 ) );
		}
		set_transient(
			self::PENDING . $id,
			array(
				'kind'      => $kind,
				'ref'       => $ref,
				'value'     => $what['usd'],
				'custom_id' => $custom,
				'created'   => time(),
			),
			6 * HOUR_IN_SECONDS
		);
		return array( 'id' => $id );
	}

	/** POST capture: capture, check, mark paid once. */
	public static function capture( WP_REST_Request $request ) {
		$limited = self::rate_limit( 'capture', 30 );
		if ( $limited ) {
			return $limited;
		}
		$id = strtoupper( (string) $request['id'] );
		if ( ! self::valid_id( $id ) ) {
			return new WP_Error( 'paypal_sandbox_id', 'That is not a PayPal order id.', array( 'status' => 400 ) );
		}
		if ( false !== get_option( self::USED . $id, false ) ) {
			return new WP_Error( 'paypal_sandbox_used', 'This PayPal order has already been used on this site.', array( 'status' => 409 ) );
		}
		$pending = get_transient( self::PENDING . $id );
		if ( ! is_array( $pending ) || empty( $pending['custom_id'] ) ) {
			return new WP_Error( 'paypal_sandbox_unknown_order', 'This PayPal order wasn\'t started on this site, or it has expired. Please start the payment again.', array( 'status' => 404 ) );
		}
		// The thing being paid for must still cost exactly what PayPal was asked for.
		$now = self::resolve( $pending['kind'], $pending['ref'] );
		if ( is_wp_error( $now ) ) {
			return $now;
		}
		if ( $now['usd'] !== $pending['value'] ) {
			delete_transient( self::PENDING . $id );
			return new WP_Error( 'paypal_sandbox_changed', 'The amount changed since the payment started. Please reload the page and pay again.', array( 'status' => 409 ) );
		}
		// Claim the id first, so two captures at once can't both mark it paid.
		if ( ! add_option( self::USED . $id, 'processing', '', false ) ) {
			return new WP_Error( 'paypal_sandbox_used', 'This PayPal order has already been used on this site.', array( 'status' => 409 ) );
		}
		$body = PayPal_Sandbox_Checkout_API::capture_order( $id );
		if ( is_wp_error( $body ) ) {
			$data  = $body->get_error_data();
			$issue = is_array( $data ) && isset( $data['issue'] ) ? $data['issue'] : '';
			if ( 'ORDER_ALREADY_CAPTURED' === $issue ) {
				update_option( self::USED . $id, 'already captured at PayPal', false );
				return new WP_Error( 'paypal_sandbox_used', 'This PayPal order has already been used.', array( 'status' => 409 ) );
			}
			delete_option( self::USED . $id );
			if ( 'INSTRUMENT_DECLINED' === $issue ) {
				return new WP_Error(
					'paypal_sandbox_declined',
					'PayPal declined that test payment method. Please choose another one.',
					array(
						'status' => 402,
						'retry'  => true,
					)
				);
			}
			return $body;
		}
		$problem = paypal_sandbox_checkout_capture_problem(
			$body,
			array(
				'id'        => $id,
				'value'     => $pending['value'],
				'custom_id' => $pending['custom_id'],
			)
		);
		if ( '' !== $problem ) {
			update_option( self::USED . $id, 'refused: ' . $problem, false );
			delete_transient( self::PENDING . $id );
			$why = array(
				'not_completed'   => 'PayPal has not completed this payment',
				'wrong_amount'    => 'PayPal\'s amount does not match',
				'wrong_currency'  => 'PayPal\'s currency is not US$',
				'wrong_reference' => 'PayPal\'s reference does not match',
				'wrong_order'     => 'PayPal answered for a different order',
			);
			return new WP_Error( 'paypal_sandbox_mismatch', ( isset( $why[ $problem ] ) ? $why[ $problem ] : 'PayPal\'s answer does not match' ) . ', so nothing was marked paid.', array( 'status' => 409 ) );
		}
		$record = array(
			'kind'       => $pending['kind'],
			'ref'        => $pending['ref'],
			'usd'        => $pending['value'],
			'order_id'   => $id,
			'capture_id' => paypal_sandbox_checkout_capture_id( $body ),
			'time'       => time(),
		);
		update_option( self::USED . $id, $record, false );
		delete_transient( self::PENDING . $id );
		self::log( $record );
		do_action( 'paypal_sandbox_checkout_paid', $pending['kind'], $pending['ref'], $pending['value'], $id, $record );
		return apply_filters(
			'paypal_sandbox_checkout_capture_response',
			array(
				'ok'      => true,
				'message' => 'Test payment complete: US$' . number_format( (float) $pending['value'], 2 ) . ' in the PayPal sandbox. No real money moved.',
			),
			$pending['kind'],
			$pending['ref'],
			$record
		);
	}

	/** The last 50 test payments, newest first, for the settings page. */
	public static function recent() {
		$log = get_option( self::LOG, array() );
		return is_array( $log ) ? $log : array();
	}

	private static function log( $record ) {
		$log = self::recent();
		array_unshift( $log, $record );
		update_option( self::LOG, array_slice( $log, 0, 50 ), false );
	}

	private static function valid_id( $id ) {
		return (bool) preg_match( '/^[A-Z0-9]{8,40}$/', (string) $id );
	}

	/** At most $max calls of one kind per visitor address in 10 minutes. */
	private static function rate_limit( $what, $max ) {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key = 'paypal_sandbox_checkout_rl_' . $what . '_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= $max ) {
			return new WP_Error( 'paypal_sandbox_slow_down', 'Too many payment attempts from this connection. Please wait a few minutes and try again.', array( 'status' => 429 ) );
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
		return null;
	}
}

PayPal_Sandbox_Checkout_Payments::init();

<?php
/**
 * The calls to PayPal's sandbox REST API: an access token, creating an order and capturing
 * it. Only the sandbox address is ever used; there is no live mode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PayPal sandbox API calls, made from the server with the saved Client ID and secret.
 */
final class PayPal_Sandbox_Checkout_API {

	const BASE   = 'https://api-m.sandbox.paypal.com';
	const SDK    = 'https://www.paypal.com/sdk/js';
	const OPT_ID = 'paypal_sandbox_checkout_client_id';
	const OPT_SE = 'paypal_sandbox_checkout_client_secret';

	/** The saved sandbox Client ID ('' when not set). */
	public static function client_id() {
		return trim( (string) get_option( self::OPT_ID, '' ) );
	}

	/** True when both the Client ID and the secret are saved. */
	public static function is_ready() {
		return '' !== self::client_id() && '' !== trim( (string) get_option( self::OPT_SE, '' ) );
	}

	/** The address of PayPal's JavaScript SDK for this site's Client ID, in US$. */
	public static function sdk_url() {
		return add_query_arg(
			array(
				'client-id'  => rawurlencode( self::client_id() ),
				'currency'   => 'USD',
				'intent'     => 'capture',
				'components' => 'buttons',
			),
			self::SDK
		);
	}

	/**
	 * An OAuth access token, kept for slightly less than PayPal's own expiry.
	 *
	 * @param bool $fresh Ask PayPal for a new one even if one is kept.
	 * @return string|WP_Error
	 */
	public static function token( $fresh = false ) {
		if ( ! self::is_ready() ) {
			return new WP_Error( 'paypal_sandbox_not_set_up', 'PayPal test checkout is not set up on this site yet.' );
		}
		$cache = 'paypal_sandbox_checkout_token_' . md5( self::client_id() );
		if ( ! $fresh ) {
			$kept = get_transient( $cache );
			if ( is_string( $kept ) && '' !== $kept ) {
				return $kept;
			}
		}
		$response = wp_remote_post(
			self::BASE . '/v1/oauth2/token',
			array(
				'timeout' => 20,
				'headers' => array(
					// The secret goes only to PayPal, in the standard Basic header it asks for.
					'Authorization' => 'Basic ' . base64_encode( self::client_id() . ':' . trim( (string) get_option( self::OPT_SE, '' ) ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication, as PayPal's token endpoint requires.
					'Accept'        => 'application/json',
				),
				'body'    => array( 'grant_type' => 'client_credentials' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return self::unreachable( $response );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 401 === $code || 403 === $code ) {
			return new WP_Error( 'paypal_sandbox_keys', 'PayPal did not accept the sandbox Client ID and secret. Check that both come from the same sandbox app.', array( 'status' => 502 ) );
		}
		if ( 200 !== $code || ! is_array( $body ) || empty( $body['access_token'] ) ) {
			return new WP_Error( 'paypal_sandbox_token', 'PayPal answered, but did not give this site an access token (HTTP ' . $code . ').', array( 'status' => 502 ) );
		}
		$life = isset( $body['expires_in'] ) ? (int) $body['expires_in'] : 600;
		set_transient( $cache, (string) $body['access_token'], max( 60, $life - 120 ) );
		return (string) $body['access_token'];
	}

	/**
	 * Creates a PayPal order for a US$ amount the server worked out.
	 *
	 * @param string $value       The amount, for example "12.30".
	 * @param string $custom_id   The site's own reference (kind:ref), checked again at capture.
	 * @param string $description What is being paid for (PayPal keeps up to 127 characters).
	 * @return array|WP_Error The decoded order (with its id) or an error.
	 */
	public static function create_order( $value, $custom_id, $description ) {
		$body = array(
			'intent'         => 'CAPTURE',
			'purchase_units' => array(
				array(
					'reference_id' => substr( sanitize_key( str_replace( ':', '-', $custom_id ) ), 0, 64 ),
					'custom_id'    => substr( $custom_id, 0, 127 ),
					'description'  => substr( 'TEST ONLY (sandbox): ' . $description, 0, 127 ),
					'amount'       => array(
						'currency_code' => 'USD',
						'value'         => $value,
					),
				),
			),
		);
		return self::call( 'POST', '/v2/checkout/orders', $body, 'create-' . md5( $custom_id . '|' . $value . '|' . wp_generate_uuid4() ) );
	}

	/**
	 * Captures an approved order.
	 *
	 * @param string $order_id PayPal's order id.
	 * @return array|WP_Error
	 */
	public static function capture_order( $order_id ) {
		return self::call( 'POST', '/v2/checkout/orders/' . rawurlencode( $order_id ) . '/capture', null, 'capture-' . $order_id . '-' . wp_generate_uuid4() );
	}

	/**
	 * One authorised JSON call to the sandbox API.
	 *
	 * @return array|WP_Error
	 */
	private static function call( $method, $path, $body, $request_id ) {
		$token = self::token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$args     = array(
			'method'  => $method,
			'timeout' => 30,
			'headers' => array(
				'Authorization'     => 'Bearer ' . $token,
				'Content-Type'      => 'application/json',
				'Accept'            => 'application/json',
				'Prefer'            => 'return=representation',
				'PayPal-Request-Id' => substr( $request_id, 0, 100 ),
			),
			'body'    => null === $body ? '{}' : wp_json_encode( $body ),
		);
		$response = wp_remote_request( self::BASE . $path, $args );
		if ( is_wp_error( $response ) ) {
			return self::unreachable( $response );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 401 === $code ) {
			delete_transient( 'paypal_sandbox_checkout_token_' . md5( self::client_id() ) );
		}
		if ( $code < 200 || $code > 299 || ! is_array( $data ) ) {
			$issue = '';
			if ( is_array( $data ) && isset( $data['details'][0]['issue'] ) ) {
				$issue = (string) $data['details'][0]['issue'];
			} elseif ( is_array( $data ) && isset( $data['name'] ) ) {
				$issue = (string) $data['name'];
			}
			return new WP_Error(
				'paypal_sandbox_refused',
				'PayPal could not do that (HTTP ' . $code . ( $issue ? ', ' . $issue : '' ) . ').',
				array(
					'status' => 502,
					'issue'  => $issue,
				)
			);
		}
		return $data;
	}

	/** The error shown when the host cannot reach PayPal at all. */
	private static function unreachable( WP_Error $error ) {
		return new WP_Error(
			'paypal_sandbox_unreachable',
			'PayPal couldn\'t be reached from this host. Nothing was charged and nothing was marked paid.',
			array(
				'status' => 503,
				'detail' => $error->get_error_message(),
			)
		);
	}
}

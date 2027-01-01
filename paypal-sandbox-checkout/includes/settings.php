<?php
/**
 * Settings > PayPal test checkout: the sandbox Client ID and secret (the secret is never
 * shown again once saved), a "Check connection" button, what this site offers and the
 * latest test payments.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings screen.
 */
final class PayPal_Sandbox_Checkout_Settings {

	const PAGE  = 'paypal-sandbox-checkout';
	const GROUP = 'paypal_sandbox_checkout';

	/** Hooks the screen. */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_paypal_sandbox_checkout_check', array( __CLASS__, 'check' ) );
	}

	public static function menu() {
		add_options_page( 'PayPal test checkout', 'PayPal test checkout', 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	public static function register() {
		register_setting(
			self::GROUP,
			PayPal_Sandbox_Checkout_API::OPT_ID,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'clean_id' ),
				'default'           => '',
				'show_in_rest'      => false,
			)
		);
		register_setting(
			self::GROUP,
			PayPal_Sandbox_Checkout_API::OPT_SE,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'clean_secret' ),
				'default'           => '',
				'show_in_rest'      => false,
			)
		);
	}

	/** Client ID: letters, digits, - and _ only; a bad value keeps the saved one. */
	public static function clean_id( $value ) {
		$value = trim( sanitize_text_field( (string) $value ) );
		if ( '' === $value || preg_match( '/^[A-Za-z0-9_-]{10,200}$/', $value ) ) {
			return $value;
		}
		add_settings_error( PayPal_Sandbox_Checkout_API::OPT_ID, 'paypal_sandbox_bad_id', 'That doesn\'t look like a PayPal Client ID, so the saved one was kept.' );
		return (string) get_option( PayPal_Sandbox_Checkout_API::OPT_ID, '' );
	}

	/** Secret: blank keeps the saved one; the "remove" box clears it. */
	public static function clean_secret( $value ) {
		$old = (string) get_option( PayPal_Sandbox_Checkout_API::OPT_SE, '' );
		// The nonce for this form was checked by options.php before this runs.
		if ( ! empty( $_POST['paypal_sandbox_checkout_remove_secret'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- options.php checked the settings nonce.
			return '';
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return $old;
		}
		if ( ! preg_match( '/^[A-Za-z0-9_-]{10,200}$/', $value ) ) {
			add_settings_error( PayPal_Sandbox_Checkout_API::OPT_SE, 'paypal_sandbox_bad_secret', 'That doesn\'t look like a PayPal secret, so the saved one was kept.' );
			return $old;
		}
		return $value;
	}

	/** "Check connection": asks PayPal's sandbox for a fresh access token. */
	public static function check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You are not allowed to do that.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'paypal_sandbox_checkout_check' );
		$token  = PayPal_Sandbox_Checkout_API::token( true );
		$result = is_wp_error( $token )
		? array(
			'ok'      => false,
			'message' => $token->get_error_message(),
		)
		: array(
			'ok'      => true,
			'message' => 'Connected: PayPal\'s sandbox gave this site an access token, so this host can reach PayPal.',
		);
		set_transient( 'paypal_sandbox_checkout_check_' . get_current_user_id(), $result, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE ) );
		exit;
	}

	/** The screen. */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$ready  = PayPal_Sandbox_Checkout_API::is_ready();
		$secret = '' !== (string) get_option( PayPal_Sandbox_Checkout_API::OPT_SE, '' );
		$check  = get_transient( 'paypal_sandbox_checkout_check_' . get_current_user_id() );
		if ( $check ) {
			delete_transient( 'paypal_sandbox_checkout_check_' . get_current_user_id() );
		}
		$offers = apply_filters( 'paypal_sandbox_checkout_offers', array() );
		echo '<div class="wrap"><h1>PayPal test checkout (sandbox)</h1>';
		settings_errors();
		if ( is_array( $check ) ) {
			echo '<div class="notice ' . ( $check['ok'] ? 'notice-success' : 'notice-error' ) . '"><p>' . esc_html( $check['message'] ) . '</p></div>';
		}
		echo '<p><strong style="background:#fff4d6;border:1px solid #e0a800;padding:3px 8px;border-radius:6px">Test only: PayPal sandbox, no real money.</strong> This plugin only ever uses PayPal\'s sandbox (api-m.sandbox.paypal.com). Live payments are not offered.</p>';
		echo '<p>Status: <strong>' . ( $ready ? 'On. Visitors see the PayPal test buttons.' : 'Off. Nothing shows to visitors until both keys are saved.' ) . '</strong></p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( self::GROUP );
		echo '<table class="form-table" role="presentation"><tr><th scope="row"><label for="paypal-sandbox-id">Sandbox Client ID</label></th><td>';
		echo '<input type="text" class="regular-text code" id="paypal-sandbox-id" name="' . esc_attr( PayPal_Sandbox_Checkout_API::OPT_ID ) . '" value="' . esc_attr( PayPal_Sandbox_Checkout_API::client_id() ) . '" autocomplete="off" spellcheck="false">';
		echo '<p class="description">From developer.paypal.com: Apps &amp; Credentials, Sandbox, your app.</p></td></tr>';
		echo '<tr><th scope="row"><label for="paypal-sandbox-secret">Sandbox secret</label></th><td>';
		echo '<input type="password" class="regular-text code" id="paypal-sandbox-secret" name="' . esc_attr( PayPal_Sandbox_Checkout_API::OPT_SE ) . '" value="" autocomplete="new-password" spellcheck="false" placeholder="' . esc_attr( $secret ? 'Saved (hidden). Leave blank to keep it.' : 'Paste the sandbox secret' ) . '">';
		echo '<p class="description">' . ( $secret ? 'A secret is saved. It is never shown again; paste a new one to replace it.' : 'No secret saved yet.' ) . '</p>';
		if ( $secret ) {
			echo '<p><label><input type="checkbox" name="paypal_sandbox_checkout_remove_secret" value="1"> Remove the saved secret (turns the test checkout off)</label></p>';
		}
		echo '</td></tr></table>';
		submit_button( 'Save keys' );
		echo '</form>';

		echo '<h2>Check connection</h2><p>Asks PayPal\'s sandbox for an access token with the saved keys. If it fails with "couldn\'t be reached", this host is blocking calls out to PayPal.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="paypal_sandbox_checkout_check">';
		wp_nonce_field( 'paypal_sandbox_checkout_check' );
		submit_button( 'Check connection', 'secondary', 'submit', false, $ready ? array() : array( 'disabled' => 'disabled' ) );
		echo '</form>';

		echo '<h2>What this site offers</h2>';
		if ( $offers ) {
			echo '<ul style="list-style:disc;padding-left:20px">';
			foreach ( (array) $offers as $line ) {
				echo '<li>' . esc_html( $line ) . '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p>None of the supported shops or booking forms are on this site, so nothing will show.</p>';
		}
		echo '<p>J$ prices are charged in US$ at the fixed demo rate US$1 = J$' . esc_html( number_format( PayPal_Sandbox_Checkout_Payments::jmd_per_usd(), 0 ) ) . '.</p>';

		echo '<h2>Latest test payments</h2>';
		$log = PayPal_Sandbox_Checkout_Payments::recent();
		if ( ! $log ) {
			echo '<p>None yet.</p>';
		} else {
			echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>When</th><th>What</th><th>Reference</th><th>US$</th><th>PayPal order</th></tr></thead><tbody>';
			foreach ( array_slice( $log, 0, 20 ) as $row ) {
				echo '<tr><td>' . esc_html( wp_date( 'j M Y, g:i a', (int) $row['time'] ) ) . '</td><td>' . esc_html( $row['kind'] ) . '</td><td>' . esc_html( $row['ref'] ) . '</td><td>' . esc_html( $row['usd'] ) . '</td><td><code>' . esc_html( $row['order_id'] ) . '</code></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '<p style="margin-top:24px;color:#646970">Designed and Developed by Tajé Pierre André Thomas.</p></div>';
	}
}

PayPal_Sandbox_Checkout_Settings::init();

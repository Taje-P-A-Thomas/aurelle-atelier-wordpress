<?php
/**
 * Donations: a "Give with PayPal (test)" box with a few set amounts in J$, so a visitor
 * picks an amount and pays it with the PayPal test checkout.
 *
 * The box shows on its own on any page whose address starts with "donate" (Solenne's
 * "Donate to Big Hearts Youth" page) and on free events that welcome donations, and
 * anywhere else with the shortcode [paypal_sandbox_donate]. The amounts are the fixed
 * choices below, never a number from the browser.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		add_filter( 'paypal_sandbox_checkout_amount', 'paypal_sandbox_checkout_donation_amount', 10, 3 );
		add_action( 'paypal_sandbox_checkout_paid', 'paypal_sandbox_checkout_donation_paid', 10, 4 );
		add_shortcode( 'paypal_sandbox_donate', 'paypal_sandbox_checkout_donation_box' );
		add_filter( 'the_content', 'paypal_sandbox_checkout_donation_page', 20 );
		add_filter(
			'paypal_sandbox_checkout_offers',
			function ( $offers ) {
				if ( paypal_sandbox_checkout_donation_pages() ) {
					$offers[] = 'Donations: "Give with PayPal (test)" with set amounts on the donate page.';
				}
				return $offers;
			}
		);
	},
	30
);

/** The amounts a visitor can choose, in J$ (filter paypal_sandbox_checkout_donation_amounts). */
function paypal_sandbox_checkout_donation_choices() {
	$list = apply_filters( 'paypal_sandbox_checkout_donation_amounts', array( 1000, 2500, 5000, 10000 ) );
	$list = array_values( array_unique( array_filter( array_map( 'intval', (array) $list ) ) ) );
	sort( $list );
	return $list;
}

/** Published pages whose address starts with "donate" (cached for the request). */
function paypal_sandbox_checkout_donation_pages() {
	static $ids = null;
	if ( null === $ids ) {
		global $wpdb;
		$ids = array_map( 'intval', (array) $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_name LIKE 'donate%' LIMIT 5" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one small read with fixed SQL.
	}
	return $ids;
}

function paypal_sandbox_checkout_donation_amount( $found, $kind, $ref ) {
	if ( 'donation' !== $kind ) {
		return $found;
	}
	if ( ! preg_match( '/^GIFT-(\d{3,7})$/', (string) $ref, $m ) || ! in_array( (int) $m[1], paypal_sandbox_checkout_donation_choices(), true ) ) {
		return new WP_Error( 'paypal_sandbox_gift', 'Please choose one of the donation amounts.', array( 'status' => 400 ) );
	}
	return array(
		'amount'      => (int) $m[1],
		'currency'    => 'JMD',
		'description' => 'Donation to ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
	);
}

/** Keeps a running count and total of test donations. */
function paypal_sandbox_checkout_donation_paid( $kind, $ref, $usd, $paypal_id ) {
	if ( 'donation' !== $kind ) {
		return;
	}
	$sum            = get_option( 'paypal_sandbox_checkout_donations', array() );
	$sum            = is_array( $sum ) ? $sum : array();
	$sum['count']   = isset( $sum['count'] ) ? (int) $sum['count'] + 1 : 1;
	$sum['jmd']     = ( isset( $sum['jmd'] ) ? (int) $sum['jmd'] : 0 ) + (int) substr( (string) $ref, 5 );
	$sum['last_id'] = (string) $paypal_id;
	update_option( 'paypal_sandbox_checkout_donations', $sum, false );
}

/**
 * The donation box: a row of amount choices and the PayPal test buttons for the one chosen.
 *
 * @param array|string $atts Shortcode attributes (title, intro).
 */
function paypal_sandbox_checkout_donation_box( $atts = array() ) {
	$atts    = shortcode_atts(
		array(
			'title' => 'Give with PayPal (test)',
			'intro' => 'Choose an amount, then pay it with a PayPal sandbox account.',
		),
		$atts,
		'paypal_sandbox_donate'
	);
	$options = array();
	foreach ( paypal_sandbox_checkout_donation_choices() as $jmd ) {
		$d = PayPal_Sandbox_Checkout_Buttons::data( 'donation', 'GIFT-' . $jmd, $atts['title'] );
		if ( $d ) {
			$d['label'] = paypal_sandbox_checkout_label( $jmd, 'JMD' );
			$options[]  = $d;
		}
	}
	if ( ! $options || ! PayPal_Sandbox_Checkout_Buttons::enqueue() ) {
		return '';
	}
	static $script = false;
	if ( ! $script ) {
		$script = true;
		wp_add_inline_script( 'paypal-sandbox-checkout', paypal_sandbox_checkout_donation_js(), 'after' );
	}
	$pick = min( 1, count( $options ) - 1 );
	$name = 'paypal-sandbox-gift-' . wp_rand( 1000, 9999 );
	$html = '<div class="paypal-sandbox-donate" data-options="' . esc_attr( wp_json_encode( $options ) ) . '">'
	. '<p class="paypal-sandbox__title">' . esc_html( $atts['title'] ) . '</p>'
	. ( '' !== $atts['intro'] ? '<p class="paypal-sandbox__intro">' . esc_html( $atts['intro'] ) . '</p>' : '' )
	. '<div class="paypal-sandbox-donate__choices" role="radiogroup" aria-label="Donation amount">';
	foreach ( $options as $i => $o ) {
		$html .= '<label class="paypal-sandbox-donate__choice"><input type="radio" name="' . esc_attr( $name ) . '" value="' . (int) $i . '"' . checked( $i, $pick, false ) . '> <span>' . esc_html( $o['label'] ) . '</span></label>';
	}
	$html .= '</div><div class="paypal-sandbox-donate__slot"></div>'
	. '<noscript><p class="paypal-sandbox__status">Turn on JavaScript to see the PayPal test buttons.</p></noscript>'
	. '</div>';
	return $html;
}

/** Builds the chosen amount's box (and rebuilds it when the choice changes). */
function paypal_sandbox_checkout_donation_js() {
	return <<<'JS'
( function () {
	var cfg = window.paypalSandboxCheckout || {};
	function setUp( wrap ) {
		if ( wrap.getAttribute( 'data-ready' ) || ! cfg.build || ! cfg.mount ) {
			return;
		}
		wrap.setAttribute( 'data-ready', '1' );
		var options = [];
		try { options = JSON.parse( wrap.getAttribute( 'data-options' ) || '[]' ); } catch ( e ) {}
		var slot = wrap.querySelector( '.paypal-sandbox-donate__slot' );
		function show( i ) {
			var d = options[ i ];
			if ( ! d || ! slot ) {
				return;
			}
			slot.innerHTML = '';
			var box = cfg.build( d );
			var title = box.querySelector( '.paypal-sandbox__title' );
			if ( title ) {
				title.parentNode.removeChild( title );
			}
			slot.appendChild( box );
			cfg.mount( box );
		}
		wrap.querySelectorAll( 'input[type=radio]' ).forEach( function ( r ) {
			r.addEventListener( 'change', function () {
				if ( r.checked ) {
					show( parseInt( r.value, 10 ) );
				}
			} );
		} );
		var on = wrap.querySelector( 'input[type=radio]:checked' );
		show( on ? parseInt( on.value, 10 ) : 0 );
	}
	function all() {
		document.querySelectorAll( '.paypal-sandbox-donate' ).forEach( setUp );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', all );
	} else {
		all();
	}
}() );
JS;
}

/** Puts the box on the donate page, under its opening paragraph. */
function paypal_sandbox_checkout_donation_page( $content ) {
	if ( ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$id = (int) get_the_ID();
	if ( ! in_array( $id, paypal_sandbox_checkout_donation_pages(), true ) || has_shortcode( (string) get_post_field( 'post_content', $id ), 'paypal_sandbox_donate' ) ) {
		return $content;
	}
	$box = paypal_sandbox_checkout_donation_box();
	if ( '' === $box ) {
		return $content;
	}
	$at = strpos( $content, '</p>' );
	return false === $at ? $box . $content : substr_replace( $content, $box, $at + 4, 0 );
}

<?php
/**
 * Plugin Name: Aurelle Scents enhancements
 * Description: A search description and a concept-site label. Believable J$ prices, a proper product address for Lovely Chérie, star ratings that read correctly, J$ without cents, and the PayPal test checkout as the one PayPal option, picked first. Built by Taje Thomas.
 * Version: 2.1.0
 * Author: Taje Thomas
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
defined( 'TAJE_SITE_DESC' ) || define( 'TAJE_SITE_DESC', 'Aurelle Scents: fine fragrances for every mood, with a scent finder to match you with your signature perfume. A concept shop. Designed and Developed by Tajé Pierre André Thomas.' );
defined( 'TAJE_SITE_IMG' ) || define( 'TAJE_SITE_IMG', '' );

/* ---- Shared portfolio extras: search description + concept label ---- */
if ( ! function_exists( 'taje_polish_meta' ) ) {
	function taje_polish_desc() {
		$d = TAJE_SITE_DESC;
		if ( is_singular() && ! is_front_page() ) {
			$p = get_queried_object();
			$t = '';
			if ( $p && ! empty( $p->post_excerpt ) ) {
				$t = $p->post_excerpt;
			} elseif ( $p && ! empty( $p->post_content ) ) {
				$t = $p->post_content;
			}
			$t = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $t ) ) ) );
			if ( strlen( $t ) > 60 ) {
				$d = wp_html_excerpt( $t, 155, '…' );
			}
		}
		return $d;
	}
	function taje_polish_meta() {
		if ( is_admin() ) {
			return;
		}
		$d     = esc_attr( taje_polish_desc() );
		$title = esc_attr( wp_get_document_title() );
		echo "\n" . '<meta name="description" content="' . esc_attr( $d ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n" . '<meta property="og:description" content="' . esc_attr( $d ) . '">' . "\n";
		echo '<meta property="og:type" content="website">' . "\n" . '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . "\">\n";
		if ( TAJE_SITE_IMG ) {
			echo '<meta property="og:image" content="' . esc_url( home_url( TAJE_SITE_IMG ) ) . "\">\n<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
		}
	}
	add_action( 'wp_head', 'taje_polish_meta', 1 );

	function taje_polish_label() {
		if ( is_admin() ) {
			return;
		}
		echo '<div class="taje-concept-note" role="note"><span>Concept site</span> Designed and Developed by Tajé Pierre André Thomas as a portfolio piece. Names, prices and orders are samples; nothing here is a real business or takes real payments.</div>';
		echo '<style>.taje-concept-note{background:#14141a;color:#ececf1;font:500 13px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;text-align:center;padding:12px 16px;margin:0}.taje-concept-note span{display:inline-block;background:#ececf1;color:#14141a;font-weight:700;letter-spacing:.04em;text-transform:uppercase;font-size:11px;padding:2px 8px;border-radius:999px;margin-right:6px}</style>';
	// Dropdown parents that link to "#": point them at their first sub-page so tapping them goes somewhere.
		echo '<script>document.querySelectorAll(\'li.menu-item-has-children > a[href="#"]\').forEach(function(a){var s=a.parentNode.querySelector(".sub-menu a[href]:not([href=\\"#\\"])");if(s){a.setAttribute("href",s.getAttribute("href"));}});</script>';
	}
	add_action( 'wp_footer', 'taje_polish_label', 99 );

	// Status of the one-time clean-ups (counts only), for checking the changes went through.
	add_action(
		'template_redirect',
		function () {
			if ( ! isset( $_GET['taje_polish_report'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
				return;
			}
			global $wpdb;
			$rows = $wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'taje\\_%\\_v1'", ARRAY_A );
			wp_send_json(
				array(
					'site'   => get_bloginfo( 'name' ),
					'polish' => '1.0.0',
					'runs'   => $rows,
				)
			);
		}
	);
}

/* ---- Shared site helpers (Taje Thomas portfolio) ---- */
if ( ! function_exists( 'taje_site_buffer' ) ) {
	// Page-level text fixes run on the finished HTML, so they reach content, menus and template parts alike.
	function taje_site_buffer( $html ) {
		if ( stripos( $html, '<html' ) === false ) {
			return $html;
		}
	// Footer social links that point at nothing (bare instagram.com, tiktok.com home): drop the list item.
		$html = preg_replace( '#<li\b[^>]*>\s*<a\b[^>]*href="https?://(?:www\.)?(?:instagram\.com/+|tiktok\.com/\?lang=en|facebook\.com/?)"[^>]*>.*?</a>\s*</li>#is', '', $html );
		$map  = apply_filters( 'taje_site_strtr', array() );
		if ( $map ) {
			$html = strtr( $html, $map );
		}
		foreach ( (array) apply_filters( 'taje_site_regex', array() ) as $re => $rep ) {
			$html = preg_replace( $re, $rep, $html );
		}
		return $html;
	}
	add_action(
		'template_redirect',
		function () {
			if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || isset( $_GET['taje_polish_report'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
				return;
			}
			ob_start( 'taje_site_buffer' );
		},
		1
	);
	// Jamaican dollars read as J$ with no cents, the way local shops price.
	function taje_site_jmd() {
		add_filter(
			'woocommerce_currency_symbol',
			function ( $s, $c ) {
				return $c === 'JMD' ? 'J$' : $s;
			},
			20,
			2
		);
		add_filter(
			'wc_get_price_decimals',
			function ( $d ) {
				return function_exists( 'get_woocommerce_currency' ) && get_woocommerce_currency() === 'JMD' ? 0 : $d;
			},
			20
		);
		add_filter(
			'woocommerce_price_format',
			function ( $f ) {
				return function_exists( 'get_woocommerce_currency' ) && get_woocommerce_currency() === 'JMD' ? '%1$s%2$s' : $f;
			},
			20
		);
	}
	// One-time jobs, logged in an option so ?taje_polish_report=1 shows they ran.
	function taje_site_once( $key, $callback ) {
		add_action(
			'init',
			function () use ( $key, $callback ) {
				if ( get_option( $key ) ) {
					return;
				}
				if ( ! add_option( $key, 'running', '', 'no' ) ) {
					return;
				}
				$log = call_user_func( $callback );
				update_option( $key, is_string( $log ) ? $log : wp_json_encode( $log ), false );
			},
			40
		);
	}
}

taje_site_jmd();

/* ---- Star ratings: draw real stars instead of the icon font's letters ("sssss") ---- */
add_action(
	'wp_head',
	function () {
		echo '<style>.star-rating,.star-rating::before,.star-rating span::before{font-family:"Segoe UI Symbol","DejaVu Sans",system-ui,sans-serif!important}.star-rating{width:5.4em!important;letter-spacing:0!important}.star-rating::before{content:"\\2605\\2605\\2605\\2605\\2605"!important;color:#d9cfc0!important}.star-rating span::before{content:"\\2605\\2605\\2605\\2605\\2605"!important;color:#9a6f1e!important}</style>' . "\n";
	},
	99
);

/* ---- Prices: the imported list was about ten times real Kingston shop prices ---- */
taje_site_once(
	'taje_au_prices_v1',
	function () {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return 'no woo';
		}
		$log = array();
		foreach ( wc_get_products(
			array(
				'limit'  => -1,
				'status' => array( 'publish', 'private' ),
			)
		) as $p ) {
			$ids = $p->is_type( 'variable' ) ? $p->get_children() : array( $p->get_id() );
			foreach ( $ids as $vid ) {
				$v = wc_get_product( $vid );
				if ( ! $v ) {
					continue;
				}
				$reg = (float) $v->get_regular_price();
				if ( $reg < 50000 ) {
						// A 40ml bottle at J$26,200 also read high; bring it in line.
					if ( $reg > 10000 && stripos( $v->get_name(), '40ml' ) !== false ) {
						$v->set_regular_price( '6900' );
						$v->save();
						$log[] = $vid . ':' . $reg . '>6900';
					}
					continue;
				}
				$sale = (float) $v->get_sale_price();
				$nreg = round( $reg / 10, -2 );
				$v->set_regular_price( (string) $nreg );
				if ( $sale > 0 ) {
					$nsale = round( $sale / 10, -2 );
					// Keep sale discounts believable (no more than 40% off).
					if ( $nsale < $nreg * 0.6 ) {
						$nsale = round( $nreg * 0.75, -2 );
					}
					$v->set_sale_price( (string) $nsale );
				}
				$v->save();
				$log[] = $vid . ':' . $reg . '>' . $nreg;
			}
			if ( $p->get_slug() === 'zxcvo' ) {
				$p->set_slug( 'lovely-cherie' );
				$p->save();
				$log[] = 'slug lovely-cherie';
			}
		}
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients();
		}
		return implode( ' | ', $log );
	}
);

/*
 * Checkout: the PayPal test checkout is the shop's one PayPal option and comes first, so it is
 * picked by default. WooCommerce's older PayPal options are hidden, and bank transfer moves below it.
 */
add_filter(
	'woocommerce_available_payment_gateways',
	function ( $gateways ) {
		$ours = 'paypal_sandbox_checkout';
		if ( ! is_array( $gateways ) || empty( $gateways[ $ours ] ) ) {
			return $gateways;
		}
		foreach ( array_keys( $gateways ) as $id ) {
			if ( $id !== $ours && ( false !== strpos( $id, 'paypal' ) || false !== strpos( $id, 'ppcp' ) || false !== strpos( $id, 'ppec' ) ) ) {
				unset( $gateways[ $id ] );
			}
		}
		return array( $ours => $gateways[ $ours ] ) + $gateways;
	},
	50
);
add_filter(
	'option_woocommerce_gateway_order',
	function ( $order ) {
		$order                            = is_array( $order ) ? $order : array();
		$min                              = $order ? min( array_map( 'intval', $order ) ) : 0;
		$order['paypal_sandbox_checkout'] = $min - 1;
		return $order;
	}
);

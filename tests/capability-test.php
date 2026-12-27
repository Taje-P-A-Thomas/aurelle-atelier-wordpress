<?php
/**
 * The review rating, scent and town can only be changed by people who may
 * edit that review (for example through the REST API).
 *
 * Loads the plugin with a few stand-in WordPress functions, so no WordPress
 * install is needed. Run: php tests/capability-test.php
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['test_meta']    = array();
$GLOBALS['test_can']     = false;
$GLOBALS['test_checked'] = array();

function add_shortcode( ...$args ) {}
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function register_post_type( ...$args ) {}
function register_post_meta( $type, $key, $args ) {
	$GLOBALS['test_meta'][ $key ] = $args;
}
function current_user_can( $cap, ...$args ) {
	$GLOBALS['test_checked'][] = array( $cap, $args );
	return $GLOBALS['test_can'];
}

require dirname( __DIR__ ) . '/aurelle-atelier/aurelle-atelier.php';

$fails = 0;
function check( $ok, $what ) {
	global $fails;
	echo ( $ok ? 'ok' : 'not ok' ) . " - {$what}\n";
	if ( ! $ok ) {
		++$fails;
	}
}

Aurelle_Atelier::cpt();

foreach ( array( 'rating', 'scent', 'town' ) as $key ) {
	$args = $GLOBALS['test_meta'][ $key ] ?? array();
	check( isset( $args['auth_callback'] ) && is_callable( $args['auth_callback'] ), "{$key} has a permission check" );
	if ( ! isset( $args['auth_callback'] ) ) {
		continue;
	}
	$GLOBALS['test_can']     = false;
	$GLOBALS['test_checked'] = array();
	check( call_user_func( $args['auth_callback'], true, $key, 42 ) === false, "{$key}: a visitor cannot change it" );
	check( $GLOBALS['test_checked'] === array( array( 'edit_post', array( 42 ) ) ), "{$key}: asks whether the user may edit review 42" );
	$GLOBALS['test_can'] = true;
	check( call_user_func( $args['auth_callback'], false, $key, 42 ) === true, "{$key}: an editor can change it" );
}

exit( $fails ? 1 : 0 );

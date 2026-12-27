/* Aurelle Atelier: mobile nav + search toggle */
( function () {
	'use strict';
	document.addEventListener( 'DOMContentLoaded', function () {
		var mt = document.querySelector( '.aur-menu-toggle' );
		var nav = document.getElementById( 'aur-primary-nav' );
		if ( mt && nav ) {
			mt.addEventListener( 'click', function () {
				var open = nav.classList.toggle( 'is-open' );
				mt.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			} );
			nav.addEventListener( 'click', function ( e ) {
				if ( e.target.closest( 'a' ) ) {
					nav.classList.remove( 'is-open' );
					mt.setAttribute( 'aria-expanded', 'false' );
				}
			} );
		}
		var st = document.querySelector( '.aur-search-toggle' );
		var sp = document.getElementById( 'aur-search-panel' );
		if ( st && sp ) {
			st.addEventListener( 'click', function () {
				var hidden = sp.hasAttribute( 'hidden' );
				if ( hidden ) {
					sp.removeAttribute( 'hidden' );
				} else {
					sp.setAttribute( 'hidden', '' );
				}
				st.setAttribute( 'aria-expanded', hidden ? 'true' : 'false' );
				if ( hidden ) {
					var i = sp.querySelector( 'input' );
					if ( i ) {
						i.focus();
					}
				}
			} );
		}
	} );
} )();

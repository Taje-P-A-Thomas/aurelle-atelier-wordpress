<?php
/**
 * Aurelle Atelier functions and definitions.
 *
 * A bespoke theme base for Aurelle Scents. Standards-compliant so every
 * plugin (the Aurelle hub, WooCommerce, GenerateBlocks, etc.)
 * keeps working: it fires wp_head()/wp_footer(), renders the_content(),
 * registers menus and widget areas, and adds WooCommerce support.
 *
 * @package Aurelle_Atelier
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AURELLE_ATELIER_VERSION', '1.0.2' );

if ( ! function_exists( 'aurelle_atelier_setup' ) ) :
	function aurelle_atelier_setup() {
		load_theme_textdomain( 'aurelle-atelier', get_template_directory() . '/languages' );

		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 120,
				'width'       => 360,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
				'navigation-widgets',
			)
		);
		add_theme_support( 'customize-selective-refresh-widgets' );

		add_theme_support( 'align-wide' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'wp-block-styles' );

		// WooCommerce (harmless if the plugin is not active).
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		register_nav_menus(
			array(
				'primary' => __( 'Primary Menu', 'aurelle-atelier' ),
				'footer'  => __( 'Footer Menu', 'aurelle-atelier' ),
			)
		);

		add_editor_style( 'style.css' );
	}
endif;
add_action( 'after_setup_theme', 'aurelle_atelier_setup' );

function aurelle_atelier_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'aurelle_atelier_content_width', 1180 );
}
add_action( 'after_setup_theme', 'aurelle_atelier_content_width', 0 );

/**
 * Widget areas.
 */
function aurelle_atelier_widgets_init() {
	register_sidebar(
		array(
			'name'          => __( 'Sidebar', 'aurelle-atelier' ),
			'id'            => 'sidebar-1',
			'description'   => __( 'Blog sidebar.', 'aurelle-atelier' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h3 class="widget-title">',
			'after_title'   => '</h3>',
		)
	);
	for ( $i = 1; $i <= 3; $i++ ) {
		register_sidebar(
			array(
				/* translators: %d: footer column number. */
				'name'          => sprintf( __( 'Footer %d', 'aurelle-atelier' ), $i ),
				'id'            => 'footer-' . $i,
				'description'   => __( 'Footer widget column.', 'aurelle-atelier' ),
				'before_widget' => '<section id="%1$s" class="widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h3 class="widget-title">',
				'after_title'   => '</h3>',
			)
		);
	}
}
add_action( 'widgets_init', 'aurelle_atelier_widgets_init' );

/**
 * Enqueue styles and scripts.
 */
function aurelle_atelier_assets() {
	// Google Fonts: Playfair Display (serif display) + Inter (body) — matches the brand plugin.
	// phpcs:disable WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts URLs carry no version; adding ?ver would only defeat caching.
	wp_enqueue_style(
		'aurelle-atelier-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap',
		array(),
		null
	);
	// phpcs:enable WordPress.WP.EnqueuedResourceParameters.MissingVersion
	wp_enqueue_style( 'aurelle-atelier-style', get_stylesheet_uri(), array(), AURELLE_ATELIER_VERSION );

	wp_enqueue_script(
		'aurelle-atelier-nav',
		get_template_directory_uri() . '/assets/navigation.js',
		array(),
		AURELLE_ATELIER_VERSION,
		true
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'aurelle_atelier_assets' );

/**
 * Inline SVG favicon (magenta monogram + perfume stopper) — no media upload needed.
 */
function aurelle_atelier_favicon() {
	if ( function_exists( 'get_site_icon_url' ) && get_site_icon_url() ) {
		return;
	} // respect a Site Icon if one is set.
	$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48">'
	. '<rect width="48" height="48" rx="12" fill="#2A0E1C"/>'
	. '<circle cx="24" cy="24" r="14" fill="none" stroke="#9D174D" stroke-width="2.4"/>'
	. '<text x="24" y="30.5" font-family="Georgia,&quot;Times New Roman&quot;,serif" font-size="16" font-weight="700" fill="#F5D9E4" text-anchor="middle">A</text>'
	. '</svg>';
	echo '<link rel="icon" href="data:image/svg+xml,' . rawurlencode( $svg ) . '">' . "\n";
}
add_action( 'wp_head', 'aurelle_atelier_favicon', 2 );

/**
 * WooCommerce: swap the default content wrappers for the theme's container.
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

function aurelle_atelier_wc_wrapper_start() {
	echo '<div class="aur-main"><div class="aur-container"><main id="main" class="site-main aur-woocommerce">';
}
add_action( 'woocommerce_before_main_content', 'aurelle_atelier_wc_wrapper_start', 10 );

function aurelle_atelier_wc_wrapper_end() {
	echo '</main></div></div>';
}
add_action( 'woocommerce_after_main_content', 'aurelle_atelier_wc_wrapper_end', 10 );

/**
 * Fallback menu when no primary menu is assigned.
 */
function aurelle_atelier_primary_menu_fallback() {
	echo '<ul><li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'aurelle-atelier' ) . '</a></li></ul>';
}

/**
 * Body classes keyed to template.
 */
function aurelle_atelier_body_classes( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'aur-front';
	}
	if ( is_page() ) {
		$classes[] = 'aur-page';
	}
	if ( is_singular( 'post' ) ) {
		$classes[] = 'aur-single';
	}
	if ( is_archive() || is_home() || is_search() ) {
		$classes[] = 'aur-archive';
	}
	return $classes;
}
add_filter( 'body_class', 'aurelle_atelier_body_classes' );

<?php
/**
 * Header template.
 *
 * @package Aurelle_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'aurelle-atelier' ); ?></a>

<div id="page">
	<header class="aur-header" role="banner">
		<div class="aur-container aur-header-inner">
			<div class="aur-brand">
				<a class="aur-brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<span class="aur-mark" aria-hidden="true">
						<svg width="42" height="42" viewBox="0 0 48 48" role="img" focusable="false">
							<circle cx="24" cy="24" r="23" fill="#9D174D"></circle>
							<circle cx="24" cy="24" r="17.5" fill="none" stroke="#F5D9E4" stroke-width="1.3" opacity="0.7"></circle>
							<text x="24" y="31.5" font-family="Georgia,'Times New Roman',serif" font-size="21" font-weight="700" fill="#ffffff" text-anchor="middle">A</text>
						</svg>
					</span>
					<span class="site-title"><?php bloginfo( 'name' ); ?></span>
				</a>
			</div>

			<button class="aur-menu-toggle" aria-controls="aur-primary-nav" aria-expanded="false">
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'aurelle-atelier' ); ?></span>
				<span aria-hidden="true"></span>
			</button>

			<nav id="aur-primary-nav" class="aur-nav" role="navigation" aria-label="<?php esc_attr_e( 'Primary', 'aurelle-atelier' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'aur-menu',
						'fallback_cb'    => 'aurelle_atelier_primary_menu_fallback',
						'depth'          => 2,
					)
				);
				?>
			</nav>

			<div class="aur-header-actions">
				<button class="aur-search-toggle" aria-controls="aur-search-panel" aria-expanded="false" aria-label="<?php esc_attr_e( 'Search', 'aurelle-atelier' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"></circle><line x1="16.5" y1="16.5" x2="21" y2="21" stroke="currentColor" stroke-width="2" stroke-linecap="round"></line></svg>
				</button>
				<?php if ( class_exists( 'WooCommerce' ) ) : ?>
					<a class="aur-header-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'aurelle-atelier' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<div id="aur-search-panel" class="aur-search-panel" hidden>
			<div class="aur-container"><?php get_search_form(); ?></div>
		</div>
	</header>

	<div id="content">

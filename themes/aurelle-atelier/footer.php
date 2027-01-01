<?php
/**
 * Footer template.
 *
 * @package Aurelle_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	</div><!-- #content -->

	<footer class="aur-footer" role="contentinfo">
		<div class="aur-container aur-footer-top">
			<div class="aur-footer-about">
				<div class="aur-brand">
					<span class="aur-mark" aria-hidden="true">
						<svg width="36" height="36" viewBox="0 0 48 48" role="img" focusable="false">
							<circle cx="24" cy="24" r="23" fill="#9D174D"></circle>
							<circle cx="24" cy="24" r="17.5" fill="none" stroke="#F5D9E4" stroke-width="1.3" opacity="0.7"></circle>
							<text x="24" y="31.5" font-family="Georgia,'Times New Roman',serif" font-size="21" font-weight="700" fill="#ffffff" text-anchor="middle">A</text>
						</svg>
					</span>
					<span class="site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></span>
				</div>
				<?php $aurelle_atelier_tagline = get_bloginfo( 'description', 'display' ); ?>
				<p class="aur-footer-tagline"><?php echo $aurelle_atelier_tagline ? esc_html( $aurelle_atelier_tagline ) : esc_html__( 'Fragrances made to feel like you. Handcrafted in Jamaica.', 'aurelle-atelier' ); ?></p>
				<?php
				if ( is_active_sidebar( 'footer-1' ) ) {
					dynamic_sidebar( 'footer-1' );
				}
				?>
			</div>

			<div class="aur-footer-col">
				<h3 class="widget-title"><?php esc_html_e( 'Menu', 'aurelle-atelier' ); ?></h3>
				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'aur-footer-menu',
							'depth'          => 1,
						)
					);
				} elseif ( has_nav_menu( 'primary' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'container'      => false,
							'menu_class'     => 'aur-footer-menu',
							'depth'          => 1,
						)
					);
				} elseif ( is_active_sidebar( 'footer-2' ) ) {
					dynamic_sidebar( 'footer-2' );
				}
				?>
			</div>

			<div class="aur-footer-col">
				<?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
					<?php dynamic_sidebar( 'footer-3' ); ?>
				<?php else : ?>
					<h3 class="widget-title"><?php esc_html_e( 'Accepted payments', 'aurelle-atelier' ); ?></h3>
					<ul class="aur-pay">
						<li><?php esc_html_e( 'PayPal (test sandbox)', 'aurelle-atelier' ); ?></li>
						<li><?php esc_html_e( 'Debit or credit card through PayPal (test)', 'aurelle-atelier' ); ?></li>
					</ul>
				<?php endif; ?>
			</div>
		</div>

		<div class="aur-footer-bottom aur-container">
			<span>&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> &middot; <?php esc_html_e( 'Designed and Developed by Tajé Pierre André Thomas', 'aurelle-atelier' ); ?></span>
		</div>
	</footer>
</div><!-- #page -->

<?php wp_footer(); ?>
</body>
</html>

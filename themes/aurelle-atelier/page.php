<?php
/**
 * Page template.
 *
 * @package Aurelle_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="content-main" class="aur-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'aur-page-article' ); ?>>
			<div class="entry-content">
		<?php
		the_content();
		wp_link_pages(
			array(
				'before' => '<div class="aur-container page-links">' . esc_html__( 'Pages:', 'aurelle-atelier' ),
				'after'  => '</div>',
			)
		);
		?>
			</div>
		</article>
		<?php
		if ( comments_open() || get_comments_number() ) {
			echo '<div class="aur-container">';
			comments_template();
			echo '</div>';
		}
	endwhile;
	?>
</main>
<?php
get_footer();

<?php
/**
 * Main index / fallback template (also used for blog and archives).
 *
 * @package Aurelle_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="content-main" class="aur-main">
	<div class="aur-container">
		<?php if ( is_home() && ! is_front_page() ) : ?>
			<header class="aur-archive-head">
				<h1 class="entry-title"><?php single_post_title(); ?></h1>
			</header>
		<?php elseif ( is_search() ) : ?>
			<header class="aur-archive-head">
				<h1 class="entry-title"><?php /* translators: %s: what the visitor searched for. */ printf( esc_html__( 'Search results for: %s', 'aurelle-atelier' ), '<span>' . get_search_query() . '</span>' ); ?></h1>
			</header>
		<?php elseif ( is_archive() ) : ?>
			<header class="aur-archive-head">
			<?php the_archive_title( '<h1 class="entry-title">', '</h1>' ); ?>
			<?php the_archive_description( '<div class="archive-description">', '</div>' ); ?>
			</header>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<div class="aur-posts">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content' );
			endwhile;
			?>
			</div>

			<div class="aur-pagination">
			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => esc_html__( 'Previous', 'aurelle-atelier' ),
					'next_text' => esc_html__( 'Next', 'aurelle-atelier' ),
				)
			);
			?>
			</div>
		<?php else : ?>
			<p><?php esc_html_e( 'Nothing found.', 'aurelle-atelier' ); ?></p>
			<?php get_search_form(); ?>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();

<?php
/**
 * Comments template: the comment list and the comment form.
 *
 * Gives the same markup WordPress's built-in fallback gave, so pages look the
 * same, without the "theme without comments.php" notice in the error log.
 *
 * @package Aurelle_Atelier
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( post_password_required() ) {
	?>
		<p class="nocomments"><?php esc_html_e( 'This post is password protected. Enter the password to view comments.', 'aurelle-atelier' ); ?></p>
	<?php
	return;
}
?>

<?php if ( have_comments() ) : ?>
	<h3 id="comments">
	<?php
	if ( '1' === (string) get_comments_number() ) {
		printf(
			/* translators: %s: Post title. */
			esc_html__( 'One response to %s', 'aurelle-atelier' ),
			'&#8220;' . wp_kses_post( get_the_title() ) . '&#8221;'
		);
	} else {
		printf(
			/* translators: 1: Number of comments, 2: Post title. */
			esc_html( _n( '%1$s response to %2$s', '%1$s responses to %2$s', get_comments_number(), 'aurelle-atelier' ) ),
			esc_html( number_format_i18n( get_comments_number() ) ),
			'&#8220;' . wp_kses_post( get_the_title() ) . '&#8221;'
		);
	}
	?>
	</h3>

	<div class="navigation">
		<div class="alignleft"><?php previous_comments_link(); ?></div>
		<div class="alignright"><?php next_comments_link(); ?></div>
	</div>

	<ol class="commentlist">
	<?php wp_list_comments(); ?>
	</ol>

	<div class="navigation">
		<div class="alignleft"><?php previous_comments_link(); ?></div>
		<div class="alignright"><?php next_comments_link(); ?></div>
	</div>
<?php elseif ( ! comments_open() ) : ?>
		<p class="nocomments"><?php esc_html_e( 'Comments are closed.', 'aurelle-atelier' ); ?></p>
<?php endif; ?>

<?php comment_form(); ?>

<?php
/**
 * Default archive and search template.
 *
 * @package GHIC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main" class="section-pad"><div class="container">
	<?php if ( have_posts() ) : ?>
		<div class="section-heading-simple"><p class="section-label"><?php esc_html_e( 'GHIC', 'ghic' ); ?></p><h1><?php the_archive_title(); ?></h1></div>
		<?php ghic_render_entry_cards( get_post_type() ? get_post_type() : 'post' ); ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<h1><?php esc_html_e( 'Nothing found', 'ghic' ); ?></h1>
		<p><?php esc_html_e( 'There are no published items to show here yet.', 'ghic' ); ?></p>
	<?php endif; ?>
</div></main>
<?php
get_footer();

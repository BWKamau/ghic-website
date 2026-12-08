<?php
/**
 * Standard editable page template.
 *
 * @package GHIC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<?php the_content(); ?>
	<?php endwhile; ?>
	<?php if ( is_front_page() && ghic_has_published_entries( 'ghic_gallery' ) ) : ?>
		<section class="section-pad ghic-home-story"><div class="container">
			<div class="ghic-home-story-heading">
				<div><p class="section-label"><?php esc_html_e( 'From the project archive', 'ghic' ); ?></p><h2><?php esc_html_e( 'The GHIC journey, captured.', 'ghic' ); ?></h2></div>
				<a class="text-link text-link-green" href="<?php echo esc_url( home_url( '/gallery/' ) ); ?>"><?php esc_html_e( 'Explore the gallery', 'ghic' ); ?> <span aria-hidden="true">↗</span></a>
			</div>
			<?php ghic_render_entry_cards( 'ghic_gallery', 'ghic-entry-grid ghic-gallery-grid ghic-home-story-grid', 3 ); ?>
		</div></section>
	<?php endif; ?>
</main>
<?php
get_footer();

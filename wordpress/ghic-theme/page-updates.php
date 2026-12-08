<?php
/**
 * Updates page with editable page content and CMS-managed news cards.
 *
 * @package GHIC
 * Template Name: GHIC Updates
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
	<?php if ( ghic_has_published_entries( 'ghic_update' ) ) : ?>
		<section class="section-pad ghic-listing-section"><div class="container">
			<div class="section-heading-simple"><p class="section-label"><?php esc_html_e( 'Latest', 'ghic' ); ?></p><h2><?php esc_html_e( 'Project updates.', 'ghic' ); ?></h2></div>
			<?php ghic_render_entry_cards( 'ghic_update', 'ghic-entry-grid ghic-update-grid' ); ?>
		</div></section>
	<?php endif; ?>
</main>
<?php
get_footer();

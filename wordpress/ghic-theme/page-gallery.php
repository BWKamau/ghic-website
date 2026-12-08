<?php
/**
 * Gallery page with editable page content and CMS-managed gallery cards.
 *
 * @package GHIC
 * Template Name: GHIC Gallery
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
	<section class="section-pad ghic-listing-section ghic-gallery-listing" id="project-albums"><div class="container">
		<div class="section-heading-simple"><p class="section-label"><?php esc_html_e( 'Project gallery', 'ghic' ); ?></p><h2><?php esc_html_e( 'Every album tells a part of the story.', 'ghic' ); ?></h2><p><?php esc_html_e( 'Explore project milestones, gatherings and the people behind GHIC.', 'ghic' ); ?></p></div>
		<?php if ( ghic_has_published_entries( 'ghic_gallery' ) ) : ?>
			<?php ghic_render_entry_cards( 'ghic_gallery', 'ghic-entry-grid ghic-gallery-grid' ); ?>
		<?php else : ?>
			<article class="ghic-gallery-empty-state"><span class="ghic-gallery-empty-mark" aria-hidden="true">GHIC <span>01</span></span><div><p class="section-label"><?php esc_html_e( 'Event albums', 'ghic' ); ?></p><h3><?php esc_html_e( 'Stories from the project will appear here.', 'ghic' ); ?></h3><p><?php esc_html_e( 'Approved project photographs will be added to the prepared groundbreaking and progress albums before they are published.', 'ghic' ); ?></p><?php if ( current_user_can( 'edit_posts' ) ) : ?><a class="text-link text-link-green" href="<?php echo esc_url( admin_url( 'edit.php?post_type=ghic_gallery' ) ); ?>"><?php esc_html_e( 'Manage event album drafts', 'ghic' ); ?> <span aria-hidden="true">↗</span></a><?php endif; ?></div></article>
		<?php endif; ?>
	</div></section>
</main>
<?php
get_footer();

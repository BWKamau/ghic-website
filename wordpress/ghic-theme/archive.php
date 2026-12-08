<?php
/**
 * Archives for GHIC news and gallery items.
 *
 * @package GHIC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main" class="section-pad"><div class="container">
	<div class="section-heading-simple"><p class="section-label"><?php esc_html_e( 'GHIC', 'ghic' ); ?></p><h1><?php the_archive_title(); ?></h1></div>
	<?php if ( have_posts() ) : ?>
		<div class="ghic-entry-grid">
			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<article <?php post_class( 'ghic-entry-card' ); ?>>
					<a class="ghic-entry-image" href="<?php the_permalink(); ?>">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?>
						<?php else : ?>
							<span><?php esc_html_e( 'GHIC PROJECT', 'ghic' ); ?></span>
						<?php endif; ?>
					</a>
					<div class="ghic-entry-copy"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><p><?php echo esc_html( get_the_excerpt() ); ?></p></div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'There are no published items to show here yet.', 'ghic' ); ?></p>
	<?php endif; ?>
</div></main>
<?php
get_footer();

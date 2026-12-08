<?php
/**
 * Single post template.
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
		<article <?php post_class( 'ghic-single' ); ?>>
			<div class="container ghic-single-inner">
				<p class="eyebrow"><span class="eyebrow-line"></span><?php echo esc_html( get_post_type_object( get_post_type() )->labels->singular_name ); ?></p>
				<h1><?php the_title(); ?></h1>
				<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<?php if ( has_post_thumbnail() && 'ghic_gallery' !== get_post_type() ) : ?><div class="ghic-single-image"><?php the_post_thumbnail( 'large' ); ?></div><?php endif; ?>
				<div class="ghic-single-content"><?php the_content(); ?></div>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();

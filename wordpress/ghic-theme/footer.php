<?php
/**
 * Theme footer.
 *
 * @package GHIC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
if ( function_exists( 'block_template_part' ) && current_theme_supports( 'block-template-parts' ) ) {
	block_template_part( 'footer' );
} else {
	?>
<footer class="site-footer">
	<div class="container footer-main">
		<a class="brand brand-footer" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) . ' — ' . __( 'home', 'ghic' ) ); ?>">
			<?php if ( get_theme_mod( 'custom_logo' ) ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'brand-logo custom-logo', 'loading' => 'lazy' ) ); ?>
			<?php else : ?>
				<img class="brand-logo" src="<?php echo esc_url( get_theme_file_uri( '/assets/images/logo/ghic-logo.png' ) ); ?>" width="256" height="256" loading="lazy" alt="">
			<?php endif; ?>
			<span class="brand-copy"><strong>GHIC</strong><small><?php esc_html_e( 'Green Hydrogen', 'ghic' ); ?><br><?php esc_html_e( 'Innovations Centre', 'ghic' ); ?></small></span>
		</a>
		<p class="footer-description"><?php echo esc_html( get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : __( 'Driving sustainable agriculture, clean energy and healthcare through green hydrogen innovation.', 'ghic' ) ); ?></p>
		<div class="footer-links"><span><?php esc_html_e( 'EXPLORE', 'ghic' ); ?></span>
			<?php
			wp_nav_menu( array(
				'theme_location' => 'footer',
				'container'      => false,
				'menu_class'     => 'footer-menu',
				'fallback_cb'    => 'ghic_footer_menu_fallback',
				'depth'          => 1,
			) );
			?>
		</div>
		<div class="footer-links"><span><?php esc_html_e( 'CONNECT', 'ghic' ); ?></span>
			<?php
			$connect_pages = array(
				'partners' => __( 'Partners', 'ghic' ),
				'updates'  => __( 'Updates', 'ghic' ),
				'gallery'  => __( 'Gallery', 'ghic' ),
				'contact'  => __( 'Contact', 'ghic' ),
			);
			echo '<ul class="footer-menu">';
			foreach ( $connect_pages as $slug => $label ) {
				$page = get_page_by_path( $slug );
				if ( $page ) {
					printf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $page ) ), esc_html( $label ) );
				}
			}
			echo '</ul>';
			?>
		</div>
		<div class="footer-diocese"><span><?php esc_html_e( 'Institutional initiative', 'ghic' ); ?></span><strong><?php esc_html_e( 'THE ARCHDIOCESE', 'ghic' ); ?><br><?php esc_html_e( 'OF NYERI', 'ghic' ); ?></strong><nav class="social-links" aria-label="<?php esc_attr_e( 'Social media', 'ghic' ); ?>"><a href="https://www.linkedin.com/" target="_blank" rel="noopener noreferrer">LinkedIn</a><a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer">Instagram</a><a href="https://www.facebook.com/" target="_blank" rel="noopener noreferrer">Facebook</a><a href="https://x.com/" target="_blank" rel="noopener noreferrer">X</a></nav></div>
	</div>
	<div class="container footer-bottom">
		<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
		<span><?php esc_html_e( 'Nyeri, Kenya', 'ghic' ); ?></span>
		<span class="footer-legal">
			<?php
			$legal_links = array(
				'privacy' => __( 'Privacy', 'ghic' ),
				'cookies' => __( 'Cookies', 'ghic' ),
				'terms'   => __( 'Terms', 'ghic' ),
			);
			?>
			<?php foreach ( $legal_links as $slug => $label ) : ?>
				<?php $legal_page = get_page_by_path( $slug ); ?>
				<?php if ( $legal_page ) : ?><a href="<?php echo esc_url( get_permalink( $legal_page ) ); ?>"><?php echo esc_html( $label ); ?></a><?php endif; ?>
			<?php endforeach; ?>
		</span>
		<a href="#main"><?php esc_html_e( 'Back to top ↑', 'ghic' ); ?></a>
	</div>
</footer>
<?php } ?>
<?php wp_footer(); ?>
</body>
</html>

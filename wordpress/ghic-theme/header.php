<?php
/**
 * Theme header.
 *
 * @package GHIC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#ffffff">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
if ( function_exists( 'block_template_part' ) && current_theme_supports( 'block-template-parts' ) ) {
	block_template_part( 'header' );
} else {
	?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'ghic' ); ?></a>
<div class="topline"><div class="container topline-inner"><span><?php esc_html_e( 'GHIC project website | An initiative of the Archdiocese of Nyeri', 'ghic' ); ?></span></div></div>
<header class="site-header">
	<div class="container nav-wrap">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) . ' — ' . __( 'home', 'ghic' ) ); ?>">
			<?php if ( get_theme_mod( 'custom_logo' ) ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'brand-logo custom-logo', 'loading' => 'eager' ) ); ?>
			<?php else : ?>
				<img class="brand-logo" src="<?php echo esc_url( get_theme_file_uri( '/assets/images/logo/ghic-logo.png' ) ); ?>" width="256" height="256" alt="">
			<?php endif; ?>
			<span class="brand-copy"><strong>GHIC</strong><small><?php esc_html_e( 'Green Hydrogen', 'ghic' ); ?><br><?php esc_html_e( 'Innovations Centre', 'ghic' ); ?></small></span>
		</a>
		<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="<?php esc_attr_e( 'Open navigation', 'ghic' ); ?>"><span></span><span></span></button>
		<nav id="primary-nav" class="primary-nav" aria-label="<?php esc_attr_e( 'Main navigation', 'ghic' ); ?>">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'primary-menu',
				'fallback_cb'    => 'ghic_page_menu_fallback',
				'depth'          => 1,
			) );
			?>
		</nav>
	</div>
</header>
<?php } ?>

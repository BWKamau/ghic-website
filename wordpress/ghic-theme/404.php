<?php
/**
 * Not-found template.
 *
 * @package GHIC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="main" class="not-found"><div class="container">
	<p class="eyebrow"><span class="eyebrow-line"></span><?php esc_html_e( 'Page not found', 'ghic' ); ?></p>
	<h1><?php esc_html_e( 'This page has moved or does not exist.', 'ghic' ); ?></h1>
	<p><?php esc_html_e( 'Explore the GHIC project website or return to the homepage.', 'ghic' ); ?></p>
	<a class="button button-green" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the homepage', 'ghic' ); ?></a>
</div></main>
<?php
get_footer();

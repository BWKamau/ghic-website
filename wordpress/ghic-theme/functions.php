<?php
/**
 * GHIC Institutional theme setup and editable project content.
 *
 * @package GHIC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ghic_setup() {
	load_theme_textdomain( 'ghic', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array(
		'height'      => 256,
		'width'       => 256,
		'flex-height' => true,
		'flex-width'  => true,
	) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'block-template-parts' );
	add_editor_style( 'assets/css/styles.css' );
	add_editor_style( 'assets/css/wordpress.css' );

	register_nav_menus( array(
		'primary' => __( 'Main navigation', 'ghic' ),
		'footer'  => __( 'Footer navigation', 'ghic' ),
		'connect' => __( 'Footer connect links', 'ghic' ),
	) );
}
add_action( 'after_setup_theme', 'ghic_setup' );

function ghic_copyright_shortcode() {
	return sprintf(
		'© %s %s',
		esc_html( wp_date( 'Y' ) ),
		esc_html( get_bloginfo( 'name' ) )
	);
}
add_shortcode( 'ghic_copyright', 'ghic_copyright_shortcode' );

function ghic_legal_links_shortcode() {
	$pages = array(
		'privacy' => __( 'Privacy', 'ghic' ),
		'cookies' => __( 'Cookies', 'ghic' ),
		'terms'   => __( 'Terms', 'ghic' ),
	);
	$links = array();

	foreach ( $pages as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$links[] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( get_permalink( $page ) ),
				esc_html( $label )
			);
		}
	}

	return implode( ' ', $links );
}
add_shortcode( 'ghic_legal_links', 'ghic_legal_links_shortcode' );

function ghic_logo_shortcode() {
	$logo_id = get_theme_mod( 'custom_logo' );
	if ( $logo_id ) {
		$image = wp_get_attachment_image( $logo_id, 'full', false, array(
			'class' => 'brand-logo',
			'alt'   => '',
		) );
	} else {
		$image = '<img class="brand-logo" src="' . esc_url( get_theme_file_uri( '/assets/images/logo/ghic-logo.png' ) ) . '" width="256" height="256" alt="">';
	}

	return '<a class="brand-logo-link" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( get_bloginfo( 'name' ) . ' — ' . __( 'home', 'ghic' ) ) . '">' . $image . '</a>';
}
add_shortcode( 'ghic_logo', 'ghic_logo_shortcode' );

function ghic_theme_menu_shortcode( $attributes ) {
	$attributes = shortcode_atts( array( 'location' => 'primary' ), $attributes, 'ghic_menu' );
	$locations  = array(
		'primary' => array( 'label' => __( 'Main navigation', 'ghic' ), 'class' => 'primary-menu', 'nav_class' => 'primary-nav', 'fallback' => 'ghic_page_menu_fallback' ),
		'footer'  => array( 'label' => __( 'Explore', 'ghic' ), 'class' => 'footer-menu', 'nav_class' => 'footer-menu-wrap', 'fallback' => 'ghic_footer_menu_fallback' ),
		'connect' => array( 'label' => __( 'Connect', 'ghic' ), 'class' => 'footer-menu', 'nav_class' => 'footer-menu-wrap', 'fallback' => 'ghic_connect_menu_fallback' ),
	);
	$location   = sanitize_key( $attributes['location'] );

	if ( ! isset( $locations[ $location ] ) ) {
		return '';
	}

	ob_start();
	$menu = wp_nav_menu( array(
		'theme_location' => $location,
		'container'      => false,
		'menu_class'     => $locations[ $location ]['class'],
		'fallback_cb'    => $locations[ $location ]['fallback'],
		'depth'          => 1,
		'echo'           => false,
	) );
	$fallback_output = ob_get_clean();
	if ( '' !== $fallback_output ) {
		$menu = $fallback_output;
	}

	if ( ! is_string( $menu ) || '' === $menu ) {
		return '';
	}

	$id = 'primary' === $location ? ' id="primary-nav"' : '';
	return '<nav' . $id . ' class="' . esc_attr( $locations[ $location ]['nav_class'] ) . ' ghic-menu ghic-menu-' . esc_attr( $location ) . '" aria-label="' . esc_attr( $locations[ $location ]['label'] ) . '">' . $menu . '</nav>';
}
add_shortcode( 'ghic_menu', 'ghic_theme_menu_shortcode' );

function ghic_render_shortcode_block( $content ) {
	return do_shortcode( $content );
}
add_filter( 'render_block_core/shortcode', 'ghic_render_shortcode_block' );

function ghic_enqueue_assets() {
	$theme = wp_get_theme();
	$version = $theme->get( 'Version' );

	wp_enqueue_style( 'ghic-design', get_theme_file_uri( '/assets/css/styles.css' ), array(), $version );
	wp_enqueue_style( 'ghic-wordpress', get_theme_file_uri( '/assets/css/wordpress.css' ), array( 'ghic-design' ), $version );
	wp_enqueue_script( 'ghic-interactions', get_theme_file_uri( '/assets/js/script.js' ), array(), $version, true );
}
add_action( 'wp_enqueue_scripts', 'ghic_enqueue_assets' );

function ghic_repair_home_project_cards( $content ) {
	if ( ! is_front_page() || false === strpos( $content, 'page-card-grid' ) ) {
		return $content;
	}

	return preg_replace_callback(
		'~<div class="page-card-grid">\s*(.*?)</div>~is',
		static function( $grid_match ) {
			$pattern = '~<a class="page-card" href="([^"]+)">(.*?)</a>\s*<h3>(.*?)</h3>\s*<p>(.*?)</p>\s*<p><b>(.*?)</b></p>\s*(?:<br\s*/?>)?~is';
			preg_match_all( $pattern, $grid_match[1], $cards, PREG_SET_ORDER );

			if ( 3 !== count( $cards ) ) {
				return $grid_match[0];
			}

			$articles = array();
			foreach ( $cards as $card ) {
				$url = esc_url( $card[1] );
				$articles[] = sprintf(
					'<article class="page-card"><span>%1$s</span><h3><a href="%2$s">%3$s</a></h3><p>%4$s</p><b><a href="%2$s">%5$s</a></b></article>',
					esc_html( wp_strip_all_tags( $card[2] ) ),
					$url,
					wp_kses_post( $card[3] ),
					wp_kses_post( $card[4] ),
					wp_kses_post( $card[5] )
				);
			}

			return '<div class="page-card-grid">' . implode( '', $articles ) . '</div>';
		},
		$content,
		1
	);
}
add_filter( 'the_content', 'ghic_repair_home_project_cards', 29 );

function ghic_rebase_content_urls( $content ) {
	$site_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$site_path = is_string( $site_path ) ? untrailingslashit( $site_path ) : '';

	return preg_replace_callback(
		'/(\b(href|src|poster)\s*=\s*)(["\'])([^"\']*)\3/i',
		function( $matches ) use ( $site_path ) {
			$url = $matches[4];

			if ( 0 === strpos( $url, '//' ) ) {
				return $matches[0];
			}

			if ( 'src' === strtolower( $matches[2] ) && 0 === strpos( $url, 'wp-content/' ) ) {
				$url = '/' . $url;
			}

			if ( 0 !== strpos( $url, '/' ) ) {
				return $matches[0];
			}

			if ( $site_path && ( $url === $site_path || 0 === strpos( $url, $site_path . '/' ) ) ) {
				return $matches[0];
			}

			return $matches[1] . $matches[3] . esc_url( home_url( $url ) ) . $matches[3];
		},
		$content
	);
}
add_filter( 'the_content', 'ghic_rebase_content_urls', 30 );

function ghic_correct_in_page_fragment_links( $content ) {
	if ( ! is_singular() ) {
		return $content;
	}

	$page_url = get_permalink();
	$site_url = wp_parse_url( home_url( '/' ) );
	if ( ! $page_url || ! is_array( $site_url ) ) {
		return $content;
	}

	$site_path = isset( $site_url['path'] ) ? trailingslashit( $site_url['path'] ) : '/';
	return preg_replace_callback(
		'/(\bhref\s*=\s*)(["\'])([^"\']*)\2/i',
		function( $matches ) use ( $content, $page_url, $site_url, $site_path ) {
			$target_url = wp_parse_url( $matches[3] );
			if ( ! is_array( $target_url ) || empty( $target_url['fragment'] ) || ! empty( $target_url['query'] ) ) {
				return $matches[0];
			}

			$target_path = isset( $target_url['path'] ) ? trailingslashit( $target_url['path'] ) : '/';
			if ( $site_path !== $target_path ) {
				return $matches[0];
			}

			if (
				! empty( $target_url['host'] ) &&
				(
					empty( $site_url['host'] ) ||
					strtolower( $target_url['host'] ) !== strtolower( $site_url['host'] ) ||
					isset( $target_url['port'] ) !== isset( $site_url['port'] ) ||
					( isset( $target_url['port'] ) && $target_url['port'] !== $site_url['port'] )
				)
			) {
				return $matches[0];
			}

			if (
				isset( $target_url['scheme'], $site_url['scheme'] ) &&
				strtolower( $target_url['scheme'] ) !== strtolower( $site_url['scheme'] )
			) {
				return $matches[0];
			}

			$fragment = rawurldecode( $target_url['fragment'] );
			if (
				! preg_match( '~^[A-Za-z0-9_-]+$~', $fragment ) ||
				! preg_match( '~\bid=["\']' . preg_quote( $fragment, '~' ) . '["\']~i', $content )
			) {
				return $matches[0];
			}

			return $matches[1] . $matches[2] . esc_url( $page_url . '#' . $fragment ) . $matches[2];
		},
		$content
	);
}
add_filter( 'the_content', 'ghic_correct_in_page_fragment_links', 99 );

function ghic_send_security_headers() {
	if ( is_admin() ) {
		return;
	}

	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), geolocation=(), microphone=(), payment=()' );
}
add_action( 'send_headers', 'ghic_send_security_headers' );

add_filter( 'xmlrpc_enabled', '__return_false' );

function ghic_redirect_legacy_static_urls() {
	if ( is_admin() || ! is_404() ) {
		return;
	}

	$path = wp_parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
	if ( ! is_string( $path ) || ! preg_match( '~^/(about|technology|impact|partners|updates|gallery|contact|privacy|cookies|terms)\.html$~i', $path, $matches ) ) {
		return;
	}

	wp_safe_redirect( home_url( '/' . strtolower( $matches[1] ) . '/' ), 301 );
	exit;
}
add_action( 'template_redirect', 'ghic_redirect_legacy_static_urls', 1 );

function ghic_contact_menu_class( $classes, $item ) {
	$contact_page = get_page_by_path( 'contact' );
	if ( $contact_page && (int) $item->object_id === (int) $contact_page->ID ) {
		$classes[] = 'nav-contact-item';
	}

	return $classes;
}
add_filter( 'nav_menu_css_class', 'ghic_contact_menu_class', 10, 2 );

function ghic_primary_navigation_labels() {
	return array(
		'about'      => __( 'About', 'ghic' ),
		'technology' => __( 'Technology', 'ghic' ),
		'impact'     => __( 'Our impact', 'ghic' ),
		'partners'   => __( 'Partners', 'ghic' ),
		'updates'    => __( 'Updates', 'ghic' ),
		'gallery'    => __( 'Gallery', 'ghic' ),
		'contact'    => __( 'Contact', 'ghic' ),
	);
}

function ghic_filter_primary_navigation_title( $title, $item, $args, $depth ) {
	if ( empty( $args->theme_location ) || 'primary' !== $args->theme_location || 'page' !== $item->object ) {
		return $title;
	}

	$page = get_post( (int) $item->object_id );
	$labels = ghic_primary_navigation_labels();

	if ( $page && isset( $labels[ $page->post_name ] ) ) {
		return $labels[ $page->post_name ];
	}

	return $title;
}
add_filter( 'nav_menu_item_title', 'ghic_filter_primary_navigation_title', 10, 4 );

function ghic_add_home_video_meta_box( $post ) {
	if ( (int) get_option( 'page_on_front' ) !== (int) $post->ID ) {
		return;
	}

	add_meta_box(
		'ghic-home-video',
		__( 'Homepage video', 'ghic' ),
		'ghic_render_home_video_meta_box',
		'page',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes_page', 'ghic_add_home_video_meta_box' );

function ghic_is_supported_video_url( $url ) {
	$parts = wp_parse_url( $url );
	$hosts = array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com', 'vimeo.com', 'www.vimeo.com', 'player.vimeo.com' );
	return is_array( $parts ) &&
		! empty( $parts['scheme'] ) &&
		'https' === strtolower( $parts['scheme'] ) &&
		! empty( $parts['host'] ) &&
		in_array( strtolower( $parts['host'] ), $hosts, true );
}

function ghic_render_home_video_meta_box( $post ) {
	wp_nonce_field( 'ghic_save_home_video', 'ghic_home_video_nonce' );
	$url = get_post_meta( $post->ID, '_ghic_home_video_url', true );
	?>
	<p><label for="ghic-home-video-url"><?php esc_html_e( 'Optional YouTube or Vimeo URL. Leave empty to show the video placeholder.', 'ghic' ); ?></label></p>
	<input id="ghic-home-video-url" name="ghic_home_video_url" type="url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://www.youtube.com/watch?v=…" style="width:100%;">
	<?php
}

function ghic_save_home_video_url( $post_id ) {
	if (
		(int) get_option( 'page_on_front' ) !== (int) $post_id ||
		! isset( $_POST['ghic_home_video_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ghic_home_video_nonce'] ) ), 'ghic_save_home_video' ) ||
		( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
		wp_is_post_revision( $post_id ) ||
		! current_user_can( 'edit_page', $post_id ) ||
		! isset( $_POST['ghic_home_video_url'] )
	) {
		return;
	}

	$url = trim( wp_unslash( $_POST['ghic_home_video_url'] ) );
	if ( '' === $url ) {
		delete_post_meta( $post_id, '_ghic_home_video_url' );
		return;
	}

	$url = esc_url_raw( $url, array( 'https' ) );
	if ( ! $url || ! ghic_is_supported_video_url( $url ) ) {
		set_transient( 'ghic_home_video_error_' . get_current_user_id(), true, MINUTE_IN_SECONDS );
		return;
	}

	update_post_meta( $post_id, '_ghic_home_video_url', $url );
}
add_action( 'save_post_page', 'ghic_save_home_video_url' );

function ghic_home_video_admin_notice() {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	if ( ! $post_id || (int) get_option( 'page_on_front' ) !== $post_id ) {
		return;
	}

	$transient_key = 'ghic_home_video_error_' . get_current_user_id();
	if ( ! get_transient( $transient_key ) ) {
		return;
	}

	delete_transient( $transient_key );
	?>
	<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Homepage video was not updated. Use a valid HTTPS YouTube or Vimeo video URL.', 'ghic' ); ?></p></div>
	<?php
}
add_action( 'admin_notices', 'ghic_home_video_admin_notice' );

function ghic_replace_home_video_preview( $content, $class, $inner_html ) {
	return preg_replace_callback(
		'~<div\b(?=[^>]*\bclass=["\'][^"\']*\bhome-video-preview\b[^"\']*["\'])[^>]*>.*?</div>~is',
		static function () use ( $class, $inner_html ) {
			return '<div class="home-video-preview ' . esc_attr( $class ) . '">' . $inner_html . '</div>';
		},
		$content,
		1
	);
}

function ghic_render_home_video_embed( $content ) {
	if ( ! is_singular( 'page' ) || ! is_front_page() || false === strpos( $content, 'home-video-preview' ) ) {
		return $content;
	}

	$url = get_post_meta( get_the_ID(), '_ghic_home_video_url', true );
	if ( ! $url ) {
		return $content;
	}

	if ( ! ghic_is_supported_video_url( $url ) ) {
		return ghic_replace_home_video_preview( $content, 'home-video-error', '<p>' . esc_html__( 'The homepage video URL is not supported. Use an HTTPS YouTube or Vimeo link.', 'ghic' ) . '</p>' );
	}

	$embed = wp_oembed_get( $url, array( 'width' => 1200, 'height' => 675 ) );
	if ( ! $embed ) {
		return ghic_replace_home_video_preview( $content, 'home-video-error', '<p>' . esc_html__( 'The project video is temporarily unavailable.', 'ghic' ) . '</p>' );
	}

	$embed = wp_kses(
		$embed,
		array(
			'iframe' => array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'frameborder'     => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'title'           => true,
				'loading'         => true,
				'referrerpolicy'  => true,
			),
		)
	);

	if ( '' === $embed ) {
		return ghic_replace_home_video_preview( $content, 'home-video-error', '<p>' . esc_html__( 'The video preview could not be displayed. Check the video URL in the homepage settings.', 'ghic' ) . '</p>' );
	}

	return ghic_replace_home_video_preview( $content, 'home-video-is-live', $embed );
}
add_filter( 'the_content', 'ghic_render_home_video_embed', 25 );

function ghic_add_page_description_box() {
	add_meta_box(
		'ghic-page-description',
		__( 'Search description', 'ghic' ),
		'ghic_render_page_description_box',
		'page',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes_page', 'ghic_add_page_description_box' );

function ghic_render_page_description_box( $post ) {
	wp_nonce_field( 'ghic_save_page_description', 'ghic_page_description_nonce' );
	$value = get_post_meta( $post->ID, '_ghic_meta_description', true );
	?>
	<label for="ghic-meta-description"><?php esc_html_e( 'Short summary shown to search engines (optional).', 'ghic' ); ?></label>
	<textarea id="ghic-meta-description" name="ghic_meta_description" rows="4" style="width:100%;margin-top:8px;"><?php echo esc_textarea( $value ); ?></textarea>
	<?php
}

function ghic_save_page_description( $post_id ) {
	if ( ! isset( $_POST['ghic_page_description_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ghic_page_description_nonce'] ) ), 'ghic_save_page_description' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_page', $post_id ) || ! isset( $_POST['ghic_meta_description'] ) ) {
		return;
	}

	$description = sanitize_textarea_field( wp_unslash( $_POST['ghic_meta_description'] ) );
	if ( '' === $description ) {
		delete_post_meta( $post_id, '_ghic_meta_description' );
		return;
	}

	update_post_meta( $post_id, '_ghic_meta_description', $description );
}
add_action( 'save_post_page', 'ghic_save_page_description' );

function ghic_output_page_description() {
	if ( ! is_singular() ) {
		return;
	}

	$post_id = get_queried_object_id();
	if (
		( defined( 'WPSEO_VERSION' ) && get_post_meta( $post_id, '_yoast_wpseo_metadesc', true ) ) ||
		( defined( 'RANK_MATH_VERSION' ) && get_post_meta( $post_id, 'rank_math_description', true ) )
	) {
		return;
	}

	$description = get_post_meta( $post_id, '_ghic_meta_description', true );
	if ( ! $description ) {
		$description = get_the_excerpt( $post_id );
	}
	if ( ! $description ) {
		$description = get_bloginfo( 'description' );
	}

	if ( $description ) {
		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( wp_strip_all_tags( $description ) ) );
	}
}
add_action( 'wp_head', 'ghic_output_page_description', 2 );

function ghic_register_editor_patterns() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern_category( 'ghic', array( 'label' => __( 'GHIC sections', 'ghic' ) ) );

	register_block_pattern( 'ghic/project-introduction', array(
		'title'       => __( 'GHIC project introduction', 'ghic' ),
		'categories'  => array( 'ghic' ),
		'description' => __( 'A clean introduction section with a small project label and a large heading.', 'ghic' ),
		'content'     => '<!-- wp:group {"className":"ghic-editorial-intro","layout":{"type":"constrained"}} --><div class="wp-block-group ghic-editorial-intro"><!-- wp:paragraph {"className":"section-label"} --><p class="section-label">GHIC PROJECT</p><!-- /wp:paragraph --><!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Add a clear section heading.</h2><!-- /wp:heading --><!-- wp:paragraph {"fontSize":"medium"} --><p class="has-medium-font-size">Introduce the project, explain why it matters, and keep the language clear and factual.</p><!-- /wp:paragraph --></div><!-- /wp:group -->',
	) );

	register_block_pattern( 'ghic/feature-cards', array(
		'title'       => __( 'GHIC feature cards', 'ghic' ),
		'categories'  => array( 'ghic' ),
		'description' => __( 'Three editable cards for project themes or outcomes.', 'ghic' ),
		'content'     => '<!-- wp:group {"className":"ghic-feature-grid","layout":{"type":"constrained"}} --><div class="wp-block-group ghic-feature-grid"><!-- wp:group {"className":"ghic-feature-card","layout":{"type":"constrained"}} --><div class="wp-block-group ghic-feature-card"><!-- wp:paragraph {"className":"section-label"} --><p class="section-label">01 / THEME</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">A clear idea</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Describe this part of GHIC’s work in a few direct sentences.</p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:group {"className":"ghic-feature-card","layout":{"type":"constrained"}} --><div class="wp-block-group ghic-feature-card"><!-- wp:paragraph {"className":"section-label"} --><p class="section-label">02 / THEME</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">A practical application</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Explain what the project is demonstrating or learning.</p><!-- /wp:paragraph --></div><!-- /wp:group --><!-- wp:group {"className":"ghic-feature-card","layout":{"type":"constrained"}} --><div class="wp-block-group ghic-feature-card"><!-- wp:paragraph {"className":"section-label"} --><p class="section-label">03 / THEME</p><!-- /wp:paragraph --><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">A wider ambition</h3><!-- /wp:heading --><!-- wp:paragraph --><p>Keep future plans clearly distinguished from funded commitments.</p><!-- /wp:paragraph --></div><!-- /wp:group --></div><!-- /wp:group -->',
	) );
}
add_action( 'init', 'ghic_register_editor_patterns' );

function ghic_page_menu_fallback() {
	$labels = ghic_primary_navigation_labels();
	echo '<ul class="primary-menu">';
	foreach ( $labels as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$class = 'contact' === $slug ? ' class="nav-contact"' : '';
			printf( '<li><a%s href="%s">%s%s</a></li>', $class, esc_url( get_permalink( $page ) ), esc_html( $label ), 'contact' === $slug ? ' ↗' : '' );
		}
	}
	echo '</ul>';
}

function ghic_render_entry_cards( $post_type, $class = 'ghic-entry-grid', $posts_per_page = 6 ) {
	$entries = new WP_Query( array(
		'post_type'           => $post_type,
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, absint( $posts_per_page ) ),
		'ignore_sticky_posts' => true,
	) );

	if ( ! $entries->have_posts() ) {
		return;
	}

	echo '<div class="' . esc_attr( $class ) . '">';
	$entry_index = 0;
	while ( $entries->have_posts() ) {
		$entries->the_post();
		$card_class = 'ghic-entry-card';
		$entry_link_label = 'ghic_gallery' === $post_type ? __( 'View event album', 'ghic' ) : __( 'Read more', 'ghic' );
		if ( 0 === $entry_index ) {
			if ( 'ghic_gallery' === $post_type ) {
				$card_class .= ' ghic-gallery-featured-card';
			} elseif ( 'ghic_update' === $post_type ) {
				$card_class .= ' ghic-update-featured-card';
			}
		}
		?>
		<article <?php post_class( $card_class ); ?>>
			<a class="ghic-entry-image" href="<?php the_permalink(); ?>">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy' ) ); ?>
				<?php else : ?>
					<span><?php esc_html_e( 'GHIC PROJECT', 'ghic' ); ?></span>
				<?php endif; ?>
				<?php if ( 'ghic_gallery' === $post_type ) :
					$gallery_photos = function_exists( 'ghic_cm_get_gallery_photos' ) ? ghic_cm_get_gallery_photos( get_the_ID() ) : array();
					$photo_count = is_array( $gallery_photos ) ? count( $gallery_photos ) : 0;
					if ( $photo_count ) :
						?>
						<span class="ghic-album-count"><?php echo esc_html( sprintf( _n( '%s photo', '%s photos', $photo_count, 'ghic' ), number_format_i18n( $photo_count ) ) ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
			</a>
			<div class="ghic-entry-copy">
				<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<p><?php echo esc_html( get_the_excerpt() ); ?></p>
				<a class="text-link text-link-green" href="<?php the_permalink(); ?>"><?php echo esc_html( $entry_link_label ); ?> <span aria-hidden="true">↗</span></a>
			</div>
		</article>
		<?php
		$entry_index++;
	}
	echo '</div>';
	wp_reset_postdata();
}

function ghic_has_published_entries( $post_type ) {
	$counts = wp_count_posts( $post_type );
	return $counts && isset( $counts->publish ) && (int) $counts->publish > 0;
}

function ghic_footer_menu_fallback() {
	$links = array(
		'about'      => __( 'About GHIC', 'ghic' ),
		'technology' => __( 'Our technology', 'ghic' ),
		'impact'     => __( 'Our impact', 'ghic' ),
	);
	echo '<ul class="footer-menu">';
	foreach ( $links as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $page ) ), esc_html( $label ) );
		}
	}
	echo '</ul>';
}

function ghic_connect_menu_fallback() {
	$links = array(
		'partners' => __( 'Partners', 'ghic' ),
		'updates'  => __( 'Updates', 'ghic' ),
		'gallery'  => __( 'Gallery', 'ghic' ),
		'contact'  => __( 'Contact', 'ghic' ),
	);
	echo '<ul class="footer-menu">';
	foreach ( $links as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $page ) ), esc_html( $label ) );
		}
	}
	echo '</ul>';
}

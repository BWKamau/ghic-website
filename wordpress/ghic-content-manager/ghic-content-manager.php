<?php
/**
 * Plugin Name: GHIC Content Manager
 * Description: Editable milestones, page photos, project updates, and event albums for GHIC.
 * Version: 1.1.5
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author: GHIC
 * Text Domain: ghic-content-manager
 *
 * @package GHICContentManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ghic_cm_register_content_types() {
	register_post_type( 'ghic_update', array(
		'labels' => array(
			'name'                  => __( 'Project updates', 'ghic-content-manager' ),
			'singular_name'         => __( 'Project update', 'ghic-content-manager' ),
			'add_new_item'          => __( 'Add project update', 'ghic-content-manager' ),
			'edit_item'             => __( 'Edit project update', 'ghic-content-manager' ),
			'new_item'              => __( 'New project update', 'ghic-content-manager' ),
			'view_item'             => __( 'View project update', 'ghic-content-manager' ),
			'search_items'          => __( 'Search project updates', 'ghic-content-manager' ),
			'not_found'             => __( 'No project updates found.', 'ghic-content-manager' ),
			'not_found_in_trash'    => __( 'No project updates found in Trash.', 'ghic-content-manager' ),
			'all_items'             => __( 'All project updates', 'ghic-content-manager' ),
			'menu_name'             => __( 'Project updates', 'ghic-content-manager' ),
		),
		'public'       => true,
		'show_in_rest' => true,
		'has_archive'  => 'project-updates',
		'rewrite'      => array( 'slug' => 'project-updates' ),
		'menu_icon'    => 'dashicons-megaphone',
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author' ),
	) );

	register_post_type( 'ghic_gallery', array(
		'labels' => array(
			'name'               => __( 'Event albums', 'ghic-content-manager' ),
			'singular_name'      => __( 'Event album', 'ghic-content-manager' ),
			'add_new_item'       => __( 'Add event album', 'ghic-content-manager' ),
			'edit_item'          => __( 'Edit event album', 'ghic-content-manager' ),
			'new_item'           => __( 'New event album', 'ghic-content-manager' ),
			'view_item'          => __( 'View event album', 'ghic-content-manager' ),
			'search_items'       => __( 'Search event albums', 'ghic-content-manager' ),
			'not_found'          => __( 'No event albums found.', 'ghic-content-manager' ),
			'not_found_in_trash' => __( 'No event albums found in Trash.', 'ghic-content-manager' ),
			'all_items'          => __( 'All event albums', 'ghic-content-manager' ),
			'menu_name'          => __( 'Event albums', 'ghic-content-manager' ),
		),
		'public'       => true,
		'show_in_rest' => true,
		'has_archive'  => 'project-gallery',
		'rewrite'      => array( 'slug' => 'project-gallery' ),
		'menu_icon'    => 'dashicons-format-gallery',
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author', 'custom-fields' ),
	) );

	register_post_type( 'ghic_milestone', array(
		'labels' => array(
			'name'               => __( 'Project milestones', 'ghic-content-manager' ),
			'singular_name'      => __( 'Project milestone', 'ghic-content-manager' ),
			'add_new_item'       => __( 'Add project milestone', 'ghic-content-manager' ),
			'edit_item'          => __( 'Edit project milestone', 'ghic-content-manager' ),
			'new_item'           => __( 'New project milestone', 'ghic-content-manager' ),
			'all_items'          => __( 'All project milestones', 'ghic-content-manager' ),
			'menu_name'          => __( 'Milestones', 'ghic-content-manager' ),
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-calendar-alt',
		'supports'     => array( 'title', 'revisions' ),
	) );
}
add_action( 'init', 'ghic_cm_register_content_types' );

function ghic_cm_milestone_meta_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

function ghic_cm_sanitize_milestone_placement( $placement ) {
	$placement = sanitize_key( $placement );
	return in_array( $placement, array( 'updates', 'about', 'both' ), true ) ? $placement : 'updates';
}

function ghic_cm_register_milestone_meta() {
	register_post_meta( 'ghic_milestone', '_ghic_milestone_date', array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => true,
		'auth_callback'     => 'ghic_cm_milestone_meta_auth',
		'sanitize_callback' => 'sanitize_text_field',
	) );
	register_post_meta( 'ghic_milestone', '_ghic_milestone_summary', array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => true,
		'auth_callback'     => 'ghic_cm_milestone_meta_auth',
		'sanitize_callback' => 'sanitize_textarea_field',
	) );
	register_post_meta( 'ghic_milestone', '_ghic_milestone_placement', array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => array(
			'schema' => array(
				'type' => 'string',
				'enum' => array( 'updates', 'about', 'both' ),
			),
		),
		'auth_callback'     => 'ghic_cm_milestone_meta_auth',
		'sanitize_callback' => 'ghic_cm_sanitize_milestone_placement',
	) );
}
add_action( 'init', 'ghic_cm_register_milestone_meta' );

function ghic_cm_render_milestones() {
	$page_slug = get_post_field( 'post_name', get_the_ID() );
	if ( ! in_array( $page_slug, array( 'about', 'updates' ), true ) ) {
		return '';
	}

	$milestones = get_posts( array(
		'post_type'      => 'ghic_milestone',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'date'       => 'ASC',
		),
	) );
	$items = '';

	foreach ( $milestones as $milestone ) {
		$placement = get_post_meta( $milestone->ID, '_ghic_milestone_placement', true );
		if ( ! in_array( $placement, array( 'both', $page_slug ), true ) ) {
			continue;
		}

		$date    = get_post_meta( $milestone->ID, '_ghic_milestone_date', true );
		$summary = get_post_meta( $milestone->ID, '_ghic_milestone_summary', true );
		$items  .= '<li><time>' . esc_html( $date ) . '</time><h3>' . esc_html( get_the_title( $milestone ) ) . '</h3>';
		if ( '' !== $summary ) {
			$items .= '<p>' . esc_html( $summary ) . '</p>';
		}
		$items .= '</li>';
	}

	return '' === $items ? '' : '<ol class="timeline">' . $items . '</ol>';
}
add_shortcode( 'ghic_milestones', 'ghic_cm_render_milestones' );

function ghic_cm_page_images_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

function ghic_cm_sanitize_page_images( $images ) {
	if ( is_object( $images ) ) {
		$images = (array) $images;
	}

	if ( ! is_array( $images ) ) {
		return array();
	}

	$clean = array();
	foreach ( $images as $key => $image ) {
		if ( ! is_array( $image ) || empty( $image['id'] ) ) {
			continue;
		}

		$image_id = absint( $image['id'] );
		if ( ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
			continue;
		}

		$clean[ sanitize_key( $key ) ] = array(
			'id'      => $image_id,
			'alt'     => isset( $image['alt'] ) ? sanitize_text_field( $image['alt'] ) : '',
			'caption' => isset( $image['caption'] ) ? sanitize_text_field( $image['caption'] ) : '',
		);
	}

	return $clean;
}

function ghic_cm_register_page_image_meta() {
	register_post_meta( 'page', '_ghic_page_images', array(
		'type'              => 'object',
		'single'            => true,
		'show_in_rest'      => array(
			'schema' => array(
				'type'                 => 'object',
				'additionalProperties' => array(
					'type'                 => 'object',
					'properties'           => array(
						'id'      => array( 'type' => 'integer' ),
						'alt'     => array( 'type' => 'string' ),
						'caption' => array( 'type' => 'string' ),
					),
					'additionalProperties' => false,
				),
			),
		),
		'auth_callback'     => 'ghic_cm_page_images_auth',
		'sanitize_callback' => 'ghic_cm_sanitize_page_images',
	) );
}
add_action( 'init', 'ghic_cm_register_page_image_meta' );

function ghic_cm_sanitize_gallery_photos( $photos ) {
	if ( is_object( $photos ) ) {
		$photos = (array) $photos;
	}
	if ( ! is_array( $photos ) ) {
		return array();
	}

	$clean = array();
	foreach ( $photos as $photo ) {
		if ( is_object( $photo ) ) {
			$photo = (array) $photo;
		}
		if ( ! is_array( $photo ) || empty( $photo['id'] ) ) {
			continue;
		}

		$image_id = absint( $photo['id'] );
		if ( ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
			continue;
		}

		$alt = isset( $photo['alt'] ) ? sanitize_text_field( $photo['alt'] ) : '';
		if ( '' === $alt ) {
			$alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
		}
		$clean[] = array(
			'id'      => $image_id,
			'alt'     => $alt,
			'caption' => isset( $photo['caption'] ) ? sanitize_text_field( $photo['caption'] ) : '',
		);
	}

	return $clean;
}

function ghic_cm_get_gallery_photos( $post_id ) {
	$photos = get_post_meta( $post_id, '_ghic_gallery_photos', true );
	if ( is_array( $photos ) && $photos ) {
		return $photos;
	}

	$featured_image = get_post_thumbnail_id( $post_id );
	if ( $featured_image && wp_attachment_is_image( $featured_image ) ) {
		return array(
			array(
				'id'      => $featured_image,
				'alt'     => get_post_meta( $featured_image, '_wp_attachment_image_alt', true ),
				'caption' => wp_get_attachment_caption( $featured_image ),
			),
		);
	}

	return array();
}

function ghic_cm_gallery_photos_auth( $allowed, $meta_key, $post_id ) {
	return current_user_can( 'edit_post', $post_id );
}

function ghic_cm_register_gallery_photos_meta() {
	register_post_meta( 'ghic_gallery', '_ghic_gallery_photos', array(
		'type'              => 'array',
		'single'            => true,
		'show_in_rest'      => array(
			'schema' => array(
				'type'  => 'array',
				'items' => array(
					'type'                 => 'object',
					'properties'           => array(
						'id'      => array( 'type' => 'integer' ),
						'alt'     => array( 'type' => 'string' ),
						'caption' => array( 'type' => 'string' ),
					),
					'additionalProperties' => false,
				),
			),
		),
		'auth_callback'     => 'ghic_cm_gallery_photos_auth',
		'sanitize_callback' => 'ghic_cm_sanitize_gallery_photos',
	) );
}
add_action( 'init', 'ghic_cm_register_gallery_photos_meta' );

function ghic_cm_activate() {
	ghic_cm_register_content_types();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ghic_cm_activate' );

function ghic_cm_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'ghic_cm_deactivate' );

function ghic_cm_image_slots( $content ) {
	if ( ! is_string( $content ) || false === strpos( $content, 'image-placeholder' ) ) {
		return array();
	}

	preg_match_all(
		'~<div\b[^>]*class=["\'][^"\']*\bimage-placeholder\b[^"\']*["\'][^>]*>(.*?)</div>~is',
		$content,
		$matches,
		PREG_SET_ORDER
	);

	$slots = array();
	$seen  = array();

	foreach ( $matches as $match ) {
		if ( ! preg_match( '~<span\b[^>]*>(.*?)</span>~is', $match[1], $label_match ) ) {
			continue;
		}

		$label = trim( html_entity_decode( wp_strip_all_tags( $label_match[1] ), ENT_QUOTES, get_bloginfo( 'charset' ) ) );
		if ( '' === $label || false !== stripos( $label, 'video' ) ) {
			continue;
		}

		$base_key = sanitize_title( $label );
		if ( '' === $base_key ) {
			continue;
		}

		$seen[ $base_key ] = isset( $seen[ $base_key ] ) ? $seen[ $base_key ] + 1 : 1;
		$key               = 1 === $seen[ $base_key ] ? $base_key : $base_key . '-' . $seen[ $base_key ];
		$instruction       = '';
		if ( preg_match( '~<small\b[^>]*>(.*?)</small>~is', $match[1], $instruction_match ) ) {
			$instruction = trim( html_entity_decode( wp_strip_all_tags( $instruction_match[1] ), ENT_QUOTES, get_bloginfo( 'charset' ) ) );
		}

		$slots[ $key ] = array(
			'key'         => $key,
			'label'       => $label,
			'instruction' => $instruction,
			'markup'      => $match[0],
		);
	}

	return $slots;
}

function ghic_cm_replace_page_photo_placeholders( $content ) {
	if ( ! is_singular( 'page' ) || false === strpos( $content, 'image-placeholder' ) ) {
		return $content;
	}

	$post_id = get_the_ID();
	if ( ! $post_id ) {
		return $content;
	}

	$images = get_post_meta( $post_id, '_ghic_page_images', true );
	if ( ! is_array( $images ) || ! $images ) {
		return $content;
	}

	$slots = ghic_cm_image_slots( $content );
	foreach ( $slots as $key => $slot ) {
		if ( empty( $images[ $key ]['id'] ) || ! wp_attachment_is_image( absint( $images[ $key ]['id'] ) ) ) {
			continue;
		}

		$original_classes = '';
		if ( preg_match( '~class=["\']([^"\']*)["\']~i', $slot['markup'], $class_match ) ) {
			$original_classes = $class_match[1];
		}

		$alt = isset( $images[ $key ]['alt'] ) ? trim( $images[ $key ]['alt'] ) : '';
		if ( '' === $alt ) {
			$alt = get_post_meta( absint( $images[ $key ]['id'] ), '_wp_attachment_image_alt', true );
		}
		if ( '' === $alt ) {
			$alt = $slot['label'];
		}
		$image_attributes = array(
			'alt'     => $alt,
			'loading' => 'lazy',
		);
		if ( false !== strpos( $original_classes, 'gallery-feature-image' ) || false !== strpos( $original_classes, 'image-placeholder-hero' ) ) {
			$image_attributes['loading']       = 'eager';
			$image_attributes['fetchpriority'] = 'high';
		}
		$image = wp_get_attachment_image(
			absint( $images[ $key ]['id'] ),
			'large',
			false,
			$image_attributes
		);
		if ( ! $image ) {
			continue;
		}

		$caption = isset( $images[ $key ]['caption'] ) ? trim( $images[ $key ]['caption'] ) : '';
		$replacement = '<div class="ghic-managed-image-slot ' . esc_attr( trim( $original_classes ) ) . '">' . $image;
		if ( '' !== $caption ) {
			$replacement .= '<span class="ghic-managed-image-caption">' . esc_html( $caption ) . '</span>';
		}
		$replacement .= '</div>';
		$content = str_replace( $slot['markup'], $replacement, $content );
	}

	return $content;
}
add_filter( 'the_content', 'ghic_cm_replace_page_photo_placeholders', 20 );

function ghic_cm_render_gallery_album( $content ) {
	if ( ! is_singular( 'ghic_gallery' ) ) {
		return $content;
	}

	$photos = ghic_cm_get_gallery_photos( get_the_ID() );
	if ( ! is_array( $photos ) || ! $photos ) {
		ob_start();
		?>
		<section class="ghic-gallery-empty-state ghic-album-empty-state" aria-label="<?php esc_attr_e( 'Event album photos', 'ghic-content-manager' ); ?>">
			<div><p class="section-label"><?php esc_html_e( 'Event album', 'ghic-content-manager' ); ?></p><h2><?php esc_html_e( 'Photos are being prepared.', 'ghic-content-manager' ); ?></h2><p><?php esc_html_e( 'Approved photographs for this event will be added to the album soon.', 'ghic-content-manager' ); ?></p></div>
		</section>
		<?php
		return $content . ob_get_clean();
	}

	ob_start();
	?>
	<section class="ghic-album" aria-label="<?php esc_attr_e( 'Photos in this gallery album', 'ghic-content-manager' ); ?>">
		<div class="ghic-album-heading">
			<p class="section-label"><?php esc_html_e( 'Event gallery', 'ghic-content-manager' ); ?></p>
			<h2><?php esc_html_e( 'Moments from the day.', 'ghic-content-manager' ); ?></h2>
			<p><?php esc_html_e( 'Select a photo to view it larger.', 'ghic-content-manager' ); ?></p>
		</div>
		<div class="ghic-album-grid">
			<?php foreach ( $photos as $index => $photo ) :
				$image_id = isset( $photo['id'] ) ? absint( $photo['id'] ) : 0;
				if ( ! $image_id || ! wp_attachment_is_image( $image_id ) ) {
					continue;
				}
				$alt = isset( $photo['alt'] ) ? trim( $photo['alt'] ) : '';
				if ( '' === $alt ) {
					$alt = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
				}
				if ( '' === $alt ) {
					$alt = get_the_title();
				}
				$caption = isset( $photo['caption'] ) ? trim( $photo['caption'] ) : '';
				$image = wp_get_attachment_image(
					$image_id,
					'large',
					false,
					array(
						'alt'     => $alt,
						'loading' => 'lazy',
						'data-gallery-full' => wp_get_attachment_image_url( $image_id, 'full' ),
					)
				);
				if ( ! $image ) {
					continue;
				}
				?>
				<figure class="ghic-album-photo" data-gallery-photo>
					<button class="ghic-gallery-photo-button" type="button" aria-label="<?php echo esc_attr( $caption ? sprintf( __( 'View photo: %s', 'ghic-content-manager' ), $caption ) : sprintf( __( 'View photo %d', 'ghic-content-manager' ), $index + 1 ) ); ?>">
						<?php echo $image; ?>
						<span class="ghic-gallery-zoom" aria-hidden="true">↗</span>
					</button>
					<?php if ( $caption ) : ?><figcaption><?php echo esc_html( $caption ); ?></figcaption><?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	return $content . ob_get_clean();
}
add_filter( 'the_content', 'ghic_cm_render_gallery_album', 30 );

function ghic_cm_admin_assets( $hook ) {
	$screen = get_current_screen();
	if (
		! $screen ||
		( 'post.php' !== $hook && 'post-new.php' !== $hook ) ||
		! in_array( $screen->post_type, array( 'page', 'ghic_update', 'ghic_gallery', 'ghic_milestone' ), true )
	) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script(
		'ghic-cm-editor-panel',
		plugins_url( 'assets/editor-panel.js', __FILE__ ),
		array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-data', 'wp-components' ),
		'1.1.5',
		true
	);
	wp_enqueue_style(
		'ghic-cm-editor-panel',
		plugins_url( 'assets/admin.css', __FILE__ ),
		array(),
		'1.1.5'
	);
}
add_action( 'admin_enqueue_scripts', 'ghic_cm_admin_assets' );

function ghic_cm_entry_columns( $columns ) {
	$updated = array();
	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$updated['ghic_featured_image'] = __( 'Photo', 'ghic-content-manager' );
		}
		$updated[ $key ] = $label;
	}
	return $updated;
}
add_filter( 'manage_ghic_update_posts_columns', 'ghic_cm_entry_columns' );
add_filter( 'manage_ghic_gallery_posts_columns', 'ghic_cm_entry_columns' );

function ghic_cm_render_entry_column( $column, $post_id ) {
	if ( 'ghic_featured_image' !== $column ) {
		return;
	}

	if ( has_post_thumbnail( $post_id ) ) {
		echo get_the_post_thumbnail( $post_id, array( 72, 54 ), array( 'class' => 'ghic-cm-list-thumbnail' ) );
		if ( 'ghic_gallery' === get_post_type( $post_id ) ) {
			$photos = ghic_cm_get_gallery_photos( $post_id );
			if ( $photos ) {
				echo '<span class="ghic-cm-photo-total">' . esc_html( sprintf( _n( '%s photo', '%s photos', count( $photos ), 'ghic-content-manager' ), number_format_i18n( count( $photos ) ) ) ) . '</span>';
			}
		}
	} else {
		echo '<span class="ghic-cm-missing-photo">' . esc_html__( 'Add a featured image', 'ghic-content-manager' ) . '</span>';
	}
}
add_action( 'manage_ghic_update_posts_custom_column', 'ghic_cm_render_entry_column', 10, 2 );
add_action( 'manage_ghic_gallery_posts_custom_column', 'ghic_cm_render_entry_column', 10, 2 );

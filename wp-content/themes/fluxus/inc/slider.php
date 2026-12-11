<?php

/**
 * Full Page Slider
 *
 * @since 1.0
 */

require_once FLUXUS_ADMIN_DIR . '/slider-meta-box/class-slider-meta-box.php';
require_once FLUXUS_ADMIN_DIR . '/slider-options-meta-box/class-slider-options-meta-box.php';

/**
 * Initializes slider, sets page's meta data, returns slides and options.
 *
 * @since 1.5
 * @return array
 */
function fluxus_slider( $post_id ) {
	$slides = fluxus_slider_slides( $post_id );
	$options = fluxus_slider_options( $post_id );

	// Set website meta information using data in first slide.
	global $fluxus_theme;
	$page_image_defined = is_front_page() || $fluxus_theme->get_image();

	if ( ! $page_image_defined ) {
		$first_slide = reset( $slides );
		if ( $first_slide ) {
			if ( ! is_front_page() && ! empty( $data['description'] ) ) {
				$fluxus_theme->set_description( $data['description'] );
			}
			if ( ! empty( $data['imageUrl'] ) ) {
				$fluxus_theme->set_image( $data['imageUrl'] );
			}
		}
	}

	return array( $slides, $options );
}

/**
 * Returns slider slides for page. Ready to be consumed by template.
 *
 * @since 1.5
 * @return array
 */
function fluxus_slider_slides( $post_id ) {
	$slider_meta_box = new SliderMetaBox( $post_id );
	$slides = $slider_meta_box->slides();

	return apply_filters( 'fluxus_slider_slides', $slides, $slider_meta_box, $post_id );
}

/**
 * Returns slider options ready to be consumed by template.
 *
 * @since 1.5
 * @return array
 */
function fluxus_slider_options( $post_id ) {
	$slider_options = new SliderOptionsMetaBox( $post_id );
	$options = $slider_options->data();

	// Convenience
	$autoplay = $options[ 'fluxus_slider_slideshow' ] ? $options[ 'fluxus_slider_slideshow_interval' ] : '';
	if ( is_numeric( $autoplay ) ) {
		$options[ 'autoplay' ] = (int) $autoplay * 1000;
	} else {
		$options[ 'autoplay' ] = '';
	}

	$options[ 'effect' ] = $options[ 'fluxus_slider_slideshow_animation' ];
	$options[ 'content_effect' ] = $options[ 'fluxus_slider_content_animation' ];
	$options[ 'pagination' ] = $options[ 'fluxus_slider_pagination' ];
	$options[ 'navigation_arrows' ] = $options[ 'fluxus_navigation_arrows' ];

	return apply_filters( 'fluxus_slider_options', $options, $slider_options, $post_id );
}

/**
 * Registers scripts and styles.
 *
 * @since 1.0
 */
function fluxus_slider_register_scripts_and_styles() {
  // Swiper Slider plugin.
  wp_register_script( 'swiper', FLUXUS_JS_LIBS_URI . '/swiper/swiper.js', array(), FLUXUS_VERSION, true );
  wp_register_style( 'swiper', FLUXUS_JS_LIBS_URI . '/swiper/swiper.css', array( 'fluxus-global' ), FLUXUS_VERSION );

  wp_register_script( 'full-page-slider', FLUXUS_JS_URI . '/full-page-slider.js', array( 'plyr', 'swiper', 'fluxus', 'fluxus-utils' ), FLUXUS_VERSION );
}

function fluxus_slider_enqueue_scripts_and_styles() {
	wp_enqueue_script( 'full-page-slider' );
	wp_enqueue_style( 'plyr' );
	wp_enqueue_style( 'swiper' );
}

/**
 * Add unpublished slide filter on initialization.
 *
 * @since 1.0
 */
function fluxus_slider_init() {
	add_filter( 'fluxus_slider_slides', 'fluxus_slider_filter_slides', 1, 3 );
	fluxus_slider_register_scripts_and_styles();
}
add_action( 'init', 'fluxus_slider_init' );

/**
 * Setups Full Page Slider admin UI.
 *
 * @since 1.0
 */
function fluxus_slider_admin_init() {
	// Image size to be used in admin area.
	$post_id = it_get_post_id();

	if ( 'template-full-page-slider.php' === get_page_template_slug( $post_id ) ) {
		$slider_options = new SliderOptionsMetaBox( $post_id );
		$slider_options->initialize_admin();

		$slider = new SliderMetaBox( $post_id, 'slider' );
		$slider->initialize_admin();
	}
}
add_action( 'admin_init', 'fluxus_slider_admin_init' );

/**
 * Adds default attributes to slide's content box DOM element.
 *
 * @since 1.5
 */
function fluxus_slider_slide_content_default_attributes( $attrs, $slide, $slider_options ) {
	if ( $slider_options[ 'content_effect' ] ) {
		$attrs[ 'class' ][] = "content-box--effect-{$slider_options[ 'content_effect' ]}";
	}

	$attrs[ 'class' ][] = "content-box--text-{$slide[ 'textColor' ]}";

	if ( isset( $slide['contentStyle'] ) && ! empty( $slide['contentStyle'] ) ) {
		$attrs['class'][] = "content-box--style-{$slide['contentStyle']}";
	}

	if ( ! isset( $attrs[ 'style' ] ) || ! is_array( $attrs[ 'style' ] ) ) {
		$attrs[ 'style' ] = array();
	}

	if ( ! empty( $slide[ 'width' ] ) ) {
		$attrs[ 'style' ][] = "width: {$slide[ 'width' ]}px";
	}

	if ( isset( $slide['contentPosition'] ) && $slide['contentPosition'] == 'custom' ) {
		$attrs[ 'data-position' ] = 'custom';
		$horizontal = strpos( $slide[ 'anchor' ], 'left' ) === false ? 'right' : 'left';
		$vertical = strpos( $slide[ 'anchor' ], 'top' ) === false ? 'bottom' : 'top';
		$attrs[ 'style' ][] = "{$horizontal}: {$slide[ $horizontal ]}";
		$attrs[ 'style' ][] = "{$vertical}: {$slide[ $vertical ]}";
	} else {
		$attrs[ 'class' ][] = 'content-box--center';
	}

	return $attrs;
}
add_filter( 'fluxus_slider_slide_content_attributes', 'fluxus_slider_slide_content_default_attributes', 3, 10 );

/**
 * Adds default attributes to slide's DOM element.
 *
 * @since 1.5
 */
function fluxus_slider_slide_default_attributes( $attrs, $slide, $slides ) {
	if ( ! is_array( $slide ) ) {
		return array();
	}

	$attrs[ 'data-type' ] = $slide[ 'type' ];
	$attrs[ 'class' ][] = "swiper-slide--{$slide[ 'type' ]}"; // image / video / embed / raw-embed

	// Need to slice first since we don't know first index.
	$first_slide = array_slice( $slides, 0, 1, false);
	if ( $first_slide ) {
		$first_slide = $first_slide[ 0 ];
		// Different animation for initial slide.
		if ( $first_slide[ 'id' ] == $slide[ 'id' ] ) {
			$attrs[ 'class' ][] = 'swiper-slide--current';
			$attrs[ 'class' ][] = 'swiper-slide--initial';
		}
	}

	if ( ! empty( $slide[ 'title' ] ) ) {
		$attrs[ 'data-title' ] = $slide[ 'title' ];	// Used by Bullet Pagination
	}

	if ( ! empty( $slide[ 'overlay' ] ) ) {
		$attrs[ 'data-overlay' ] = $slide[ 'overlay' ];
	}

	if ( ! empty( $slide[ 'aspect' ] ) ) {
		$attrs[ 'data-aspect' ] = $slide[ 'aspect' ];
	}

	if ( $slide[ 'cropping' ] != 'center center' ) {
		$attrs[ 'data-cropping' ] = str_replace( ' ', '-', $slide[ 'cropping' ] );

		if ( $attrs[ 'data-cropping' ] == 'fit' && $slide[ 'padding_color' ] ) {
			if ( ! isset( $attrs[ 'style' ] ) ) {
				$attrs[ 'style' ] = array();
			}
			if ( ! empty( $slide[ 'padding_color' ] ) ){
				$attrs[ 'style' ][] = "background-color: {$slide[ 'padding_color' ]}";
			}
		}
	}

	if ( $slide[ 'type' ] === 'raw-embed' ) {
		$padding_color = empty( $slide[ 'padding_color' ] ) ? '#000' : $slide[ 'padding_color' ];
		$attrs[ 'style' ][] = "background-color: {$padding_color}";
	}

	return $attrs;
}
add_filter( 'fluxus_slider_slide_attributes', 'fluxus_slider_slide_default_attributes', 3, 10 );

/**
 * Removes unpublished slides. Modifies Full Page Slider to allow setting content box position.
 *
 * @since 1.0
 */
function fluxus_slider_filter_slides( $slides ) {
	$is_infobox_setting = isset( $_GET[ 'set-infobox-position' ] ) &&
		!empty( $_GET[ 'slide' ] ) &&
		current_user_can( 'edit_pages' );

	if ( $is_infobox_setting ) {
		foreach ( $slides as $key => $slide ) {
			if ( empty( $slide[ 'id' ] ) || ( $slide[ 'id' ] != $_GET[ 'slide' ] ) ) {
				unset( $slides[$key] );
			}
		}
		$slide = reset( $slides );

		wp_enqueue_script( 'fluxus-wp-admin-slider',
			get_template_directory_uri() . '/js/wp-admin/slider.js',
			array( 'jquery-ui-resizable', 'jquery-ui-draggable', 'fluxus' )
		);
		wp_enqueue_style( 'fluxus-wp-admin-slider-set-position',
			get_template_directory_uri() . '/css/wp-admin/slider-set-position.css'
		);

		add_filter( 'fluxus_slider_slide_content_attributes', 'fluxus_slider_set_content_position', 3, 10 );

		?>
		<div class="content-box-position">
			<p>
				<?php _e( 'Drag the box to place it anywhere on the page. Then click save.', 'fluxus'); ?>
			</p>
			<button data-slide-id="<?php echo esc_attr( $slide[ "id" ] ); ?>" class="js-save-content-box-position button button-yellow context-box-position__save"><?php _e( 'Save & Close', 'fluxus'); ?></button>
		</div><?php

		return $slides;
	}

	// Remove unpublished slides.
	foreach ( $slides as $key => $slide ) {
		if ( $slide[ 'published' ] != '1' ) {
			unset( $slides[$key] );
		}
	}

	return $slides;
}

function fluxus_slider_set_content_position( $attrs, $slide, $slider_options ) {
	$attrs[ 'data-anchor' ] = $slide[ 'anchor' ];
	$attrs[ 'data-auto-anchor' ] = isset( $slide[ 'positionAutoAnchor' ] ) &&
		$slide[ 'positionAutoAnchor' ];

	return $attrs;
}

/**
 * Returns image url from random slide.
 *
 * @since 1.0
 * @return (null|string)
 */
function fluxus_random_slide_with_image() {
	$random_slide = null;
	$slider_pages = it_find_page_by_template( 'template-full-page-slider.php', 'post_status=publish' );

	foreach ( $slider_pages as $slider_page ) {
		list( $slides, $options ) = fluxus_slider( $slider_page->ID );
		shuffle( $slides );

		foreach ( $slides as $slide ) {
			if ( ! empty( $slide[ 'imageUrl' ] ) ) {
				$random_slide = $slide;
				break;
			}
		}

		if ( $random_slide ) {
			break;
		}
	}

	return $random_slide;
}

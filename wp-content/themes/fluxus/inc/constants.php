<?php

/**
 * Define common constants.
 */
define( 'FLUXUS_URI',         get_template_directory_uri() );
define( 'FLUXUS_CSS_URI',     FLUXUS_URI . '/css' );
define( 'FLUXUS_JS_URI',      FLUXUS_URI . '/js' );
define( 'FLUXUS_JS_LIBS_URI', FLUXUS_JS_URI . '/libs' );
define( 'FLUXUS_IMAGES_URI',  FLUXUS_URI . '/images' );
define( 'FLUXUS_ADMIN_DIR',   FLUXUS_DIR . '/admin' );
define( 'FLUXUS_LIB_DIR',     FLUXUS_DIR . '/lib' );
define( 'FLUXUS_CSS_DIR',     FLUXUS_DIR . '/css' );
define( 'FLUXUS_JS_DIR',      FLUXUS_DIR . '/js' );
define( 'FLUXUS_WIDGETS_DIR', FLUXUS_INC_DIR . '/widgets' );
define( 'WP_PRE_4',           (int) get_bloginfo('version') < 4 );

/**
 * Holds current Fluxus version. If child theme is used, returns parent's version.
 */
define( 'FLUXUS_VERSION',     wp_get_theme( get_template() )->get( 'Version' ) );

/**
 * Specify the maximum content width.
 * This is based on CSS, when screen becomes big enough the content
 * area becomes fixed, so there is no need to have bigger images.
 */
define( 'FLUXUS_MAX_CONTENT_WIDTH', 1021 );

/**
 * Set maximum image size. As of WP 5.3+ here is how it works:
 *   When a new image is uploaded, WordPress will detect
 *   if it is a “big” image by checking if its height or
 *   its width is above a big_image threshold.
 *   The default threshold value is 2560px,
 *   filterable with the new big_image_size_threshold filter.
 *
 * Fluxus uses 2560px as the highest image resolution shown on
 * the website.
 */
define(
  'FLUXUS_MAX_IMAGE_WIDTH',
  apply_filters( 'fluxus_max_image_width', 2560 )
);

global $_wp_additional_image_sizes;
if ( isset( $_wp_additional_image_sizes[ '2048x2048' ] ) ) {
  define(
    'FLUXUS_HD_IMAGE_SIZE',
    apply_filters( 'fluxus_hd_image_size', '2048x2048' )
  );
} else {
  define(
    'FLUXUS_HD_IMAGE_SIZE',
    apply_filters( 'fluxus_hd_image_size', 'fluxus-max' )
  );
}

/**
 * $wp_customize->add_setting and get_theme_mod() do not share default value.
 * Therefore we have a central place where all default values are held.
 */
function fluxus_default_options( $key = null ) {
  $defaults = array(
    'show_tagline_under_logo' => true,
  );

  if ( $key ) {
    return $defaults[ $key ];
  } else {
    return $defaults;
  }
}

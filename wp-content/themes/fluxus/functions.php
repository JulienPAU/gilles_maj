<?php
/**
 * Fluxus functions and definitions.
 *
 * @package fluxus
 * @since fluxus 1.0
 */

// We are where we are, not where get_template_directory() says.
define( 'FLUXUS_DIR', dirname( __FILE__ ) );
define( 'FLUXUS_INC_DIR',     FLUXUS_DIR . '/inc' );

require_once FLUXUS_INC_DIR . '/constants.php';                           // Contstants & theme default settings
require_once FLUXUS_INC_DIR . '/compatibility.php';                       // Functions that make Fluxus comatible with older Wordpress versions
require_once FLUXUS_LIB_DIR . '/intheme-utils.php';                       // File contains a bunch of useful utilities.
require_once FLUXUS_LIB_DIR . '/class-transient-caching.php';             // Class implementing caching using WP Transients API.
require_once FLUXUS_LIB_DIR . '/intheme-menu-walker.php';                 // Custom menu walker.
require_once FLUXUS_LIB_DIR . '/appreciate.php';                          // Appreciate Post functionality.
require_once FLUXUS_INC_DIR . '/fluxus-theme.php';
require_once FLUXUS_INC_DIR . '/slider.php';                              // Full page slider functionality.
require_once FLUXUS_INC_DIR . '/portfolio/portfolio.php';                 // Portfolio functionality.
require_once FLUXUS_INC_DIR . '/contacts.php';                            // Contacts page functionality.
require_once FLUXUS_INC_DIR . '/tweaks.php';                              // Various functionality tweaks.
require_once FLUXUS_INC_DIR . '/shortcodes.php';                          // Shortcodes.
require_once FLUXUS_INC_DIR . '/post-formats.php';                        // Post formats.
require_once FLUXUS_INC_DIR . '/widgets.php';                             // Widgets.
require_once FLUXUS_INC_DIR . '/plugin-support.php';                      // 3rd party plugin support.
require_once FLUXUS_INC_DIR . '/customize/class-fluxus-customize.php';    // Customize.
require_once FLUXUS_INC_DIR . '/options-framework.php';                   // Theme Options.
require_once FLUXUS_INC_DIR . '/upgrade.php';                             // All things regarding theme version update.
require_once FLUXUS_INC_DIR . '/template-tags.php';                       // Custom template tags for this theme.

if ( is_admin() ) {
  require_once FLUXUS_LIB_DIR . '/class-tgm-plugin-activation.php';
}


/**
 * Initialize.
 */
function fluxus_init() {
  Fluxus_Customize::init();

  /**
   * Note, if you are changing the existing size dimensions,
   * then Wordpress will not automatically regenerate all the images.
   *
   * To do so, you could try using it_regenerate_wp_images() function.
   * Put it inside your admin_init hook, and visit admin section.
   * After waiting for usually a long time, all the images will be
   * available in a newly specified size.
   *
   * Custom image sizes:
   */
  add_image_size( 'fluxus-thumbnail-2x', 1166, 656, true );
  if ( FLUXUS_HD_IMAGE_SIZE === 'fluxus-max' ) {
    add_image_size( 'fluxus-max', 1920, 1920, false );
  }
  $max_width = apply_filters( 'fluxus_max_image_width', FLUXUS_MAX_IMAGE_WIDTH );

  if ( is_admin_bar_showing() ) {
    fluxus_add_html_class( 'admin-bar-showing' );
  }
}
add_action( 'init', 'fluxus_init', 1 );


/**
 * Initialize Admin.
 */
function fluxus_admin_init() {
  /**
   * General scripts and styles for admin area.
   */
  wp_enqueue_script( 'fluxus-uuid',     FLUXUS_JS_URI . '/wp-admin/uuid.js', array(), FLUXUS_VERSION );
  wp_enqueue_script( 'fluxus-wp-admin', FLUXUS_JS_URI . '/wp-admin/admin.js', array( 'jquery', 'fluxus-uuid' ), FLUXUS_VERSION );
  wp_enqueue_script( 'fluxus-gutenberg-wp-admin', FLUXUS_JS_URI . '/wp-admin/gutenberg-admin.js', array( 'fluxus-wp-admin' ), FLUXUS_VERSION );
  wp_enqueue_style( 'fluxus-wp-admin',  FLUXUS_CSS_URI . '/wp-admin/admin.css', array(), FLUXUS_VERSION );

  add_editor_style( 'css/wp-admin/editor-styles.css' );

  global $wp_file_descriptions;
  $wp_file_descriptions['user.php'] = __( 'Your custom PHP code', 'fluxus' );
  $wp_file_descriptions['user.css'] = __( 'Your custom CSS code', 'fluxus' );
  $wp_file_descriptions['user.js'] = __( 'Your custom JS code', 'fluxus' );
}
add_action( 'admin_init', 'fluxus_admin_init', 1 );


/**
 * Setup plugins.
 */
function fluxus_required_plugins() {
    $plugins = array(
      array(
        'name'      => 'Contact Form 7',
        'slug'      => 'contact-form-7',
        'required'  => false,
      ),
    );

    $config = array(
      'id'           => 'fluxus',                 // Unique ID for hashing notices for multiple instances of TGMPA.
      'default_path' => '',                      // Default absolute path to bundled plugins.
      'menu'         => 'tgmpa-install-plugins', // Menu slug.
      'parent_slug'  => 'themes.php',            // Parent menu slug.
      'capability'   => 'edit_theme_options',    // Capability needed to view plugin install page, should be a capability associated with the parent menu used.
      'has_notices'  => true,                    // Show admin notices or not.
      'dismissable'  => true,                    // If false, a user cannot dismiss the nag message.
      'dismiss_msg'  => '',                      // If 'dismissable' is false, this message will be output at top of nag.
      'is_automatic' => false,                   // Automatically activate plugins after installation or not.
      'message'      => '',                      // Message to output right before the plugins table.
      'strings'      => array(
        'page_title'                      => __( 'Install Required Plugins', 'fluxus' ),
        'menu_title'                      => __( 'Install Fluxus Compatible Plugins', 'fluxus' ),
        'nag_type'                        => 'updated', // Determines admin notice type - can only be 'updated', 'update-nag' or 'error'.
      )
    );

    tgmpa( $plugins, $config );
}
add_action( 'tgmpa_register', 'fluxus_required_plugins' );


/**
 * Since WP 2.6, themes need to specify the $content_width
 * variable in the functions.php file.
 * This variable is also used when displaying a pop-up
 * selection in the Media Editor.
 */
if ( ! isset( $content_width ) ) {
  $content_width = FLUXUS_MAX_CONTENT_WIDTH;
}


/**
 * Sets up theme defaults and registers support for various WordPress features.
 *
 * Note that this function is hooked into the after_setup_theme hook, which runs
 * before the init hook. The init hook is too late for some features, such as indicating
 * support post thumbnails.
 *
 * @since fluxus 1.0
 */
function fluxus_setup() {
  /**
   * Make theme available for translation
   * Translations can be filed in the /languages/ directory
   */
  load_theme_textdomain( 'fluxus', FLUXUS_DIR . '/languages' );

  // Adds support for featured images
  add_theme_support( 'post-thumbnails' );

  // Adds default posts and comments RSS feed links to head
  add_theme_support( 'automatic-feed-links' );

  // WordPress outputs document title for us
  add_theme_support( 'title-tag' );

  /*
	 * Switch default core markup for search form, comment form, and comments
	 * to output valid HTML5.
	 */
  add_theme_support(
    'html5',
    array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' )
  );

  add_theme_support( 'editor-styles' );

  /**
   * Do not include 'type="text/javascript"' in script tags.
   */
  add_theme_support( 'html5', array( 'script', 'style' ) );

  // Style visual editor with css/editor.css to match the theme style
  add_editor_style( 'css/editor.css' );

  // Register menus.
  register_nav_menus( array(
    'header_primary'  => __( 'Header Primary Menu', 'fluxus' ),
    'header_secondary'  => __( 'Header Secondary Menu', 'fluxus' ),
    'footer_primary'  => __( 'Footer Primary Menu', 'fluxus' )
  ) );

  // Enable shortcodes for widgets.
  add_filter( 'widget_text', 'do_shortcode' );
}
add_action( 'after_setup_theme', 'fluxus_setup' );


/**
 * Enqueue Fluxus CSS styles.
 */
function fluxus_styles() {
  // Global CSS contains basic styling
  wp_enqueue_style( 'fluxus-normalize', FLUXUS_CSS_URI . '/normalize.css', array(), FLUXUS_VERSION );

  // Global CSS contains basic styling
  wp_enqueue_style( 'fluxus-global', FLUXUS_CSS_URI . '/global.css', array( 'fluxus-normalize' ), FLUXUS_VERSION );

  // Enqueue main style.css
  wp_enqueue_style( 'fluxus-style', get_template_directory_uri() . '/style.css', array(
    'fluxus-fonts', 'fluxus-normalize', 'fluxus-global', 'fluxus-icons'
  ), FLUXUS_VERSION );

  // Responsive CSS
  wp_enqueue_style( 'fluxus-responsive', FLUXUS_CSS_URI . '/responsive.css', array(
    'fluxus-style'
  ), FLUXUS_VERSION );

  // HTML5, YouTube and Vimeo player. Not auto-enqueued.
  wp_register_style( 'plyr', FLUXUS_JS_LIBS_URI . '/plyr/plyr.css', array( 'fluxus-global' ), FLUXUS_VERSION );

  // Enqueue selected skin CSS
  $theme_skin = get_theme_mod( 'skin' );
  if ( $theme_skin ) {
    wp_enqueue_style( 'fluxus-skin', FLUXUS_CSS_URI . '/skins/' . $theme_skin, array(
      'fluxus-responsive'
    ), FLUXUS_VERSION );
  }

  // Enqueue CSS generated by Fluxus Customizer.
  $user_css_deps = array();
  if ( file_exists( Fluxus_Customize::$css_file_path ) ) {
    array_push( $user_css_deps, 'fluxus-customizer' );
    wp_enqueue_style( 'fluxus-customizer', Fluxus_Customize::$css_file_relative_path,
      array( 'fluxus-responsive' ), Fluxus_Customize::version() );
  }

  if ( get_post_type() == 'fluxus_portfolio' ) {
    wp_enqueue_style( 'plyr' );
  }

  // User CSS is loaded last to override any settings
  wp_enqueue_style(
    'fluxus-user',
    FLUXUS_URI . '/user.css',
    $user_css_deps,
    wp_get_theme()->get( 'Version' )
    // Not using FLUXUS_VERSION because we want child theme version here
  );
}
add_action( 'wp_enqueue_scripts', 'fluxus_styles' );


/**
 * Enqueue Fluxus JS files.
 */
function fluxus_scripts() {
  // HTML5, YouTube and Vimeo player. Not auto-enqueued.
  wp_register_script( 'plyr', FLUXUS_JS_LIBS_URI . '/plyr/plyr.min.js', array(), FLUXUS_VERSION, true );

  // API for working with touch gestures.
  wp_enqueue_script( 'hammer-js',       FLUXUS_JS_LIBS_URI . '/hammer.min.js', array(), FLUXUS_VERSION, true );

  // Provides custom scrollbar to content in the Sidebar (eg. on Horizontal Portfolio)
  wp_enqueue_script( 'tinyscrollbar',   FLUXUS_JS_URI . '/jquery.tinyscrollbar.js', array(), FLUXUS_VERSION, true );

  // Used to display social share counts
  wp_enqueue_script( 'sharrre',         FLUXUS_JS_URI . '/jquery.sharrre.js', array(), FLUXUS_VERSION, true );

  // Misc custom JS helper functions via window.helpers
  wp_enqueue_script( 'fluxus-helpers',  FLUXUS_JS_URI . '/helpers.js', array( 'jquery', 'underscore' ), FLUXUS_VERSION, true );

  // Normalizes mouse wheel data between browsers
  wp_enqueue_script( 'normalize-wheel', FLUXUS_JS_URI . '/normalize-wheel.js', array(), FLUXUS_VERSION, true );

  // Bundle of small JS plugins / utilities
  wp_enqueue_script( 'fluxus-utils',    FLUXUS_JS_URI . '/utils.js', array( 'underscore' ), FLUXUS_VERSION, true );

  // Grid script that powers Grid Portfolio
  wp_enqueue_script( 'fluxus-grid',     FLUXUS_JS_URI . '/jquery.fluxus-grid.js', array(), FLUXUS_VERSION, true );

  // Modal box plugin
  wp_enqueue_script( 'fluxus-reveal',   FLUXUS_JS_URI . '/jquery.reveal.js', array(), FLUXUS_VERSION, true );

  // Used to display images / videos in fullscreen lightbox.
  wp_enqueue_script( 'fluxus-lightbox', FLUXUS_JS_URI . '/jquery.fluxus-lightbox.js', array(), FLUXUS_VERSION, true );

  // Used on mobile devices to create scrollbars
  wp_enqueue_script( 'iscroll',         FLUXUS_JS_LIBS_URI . '/iscroll.js', array(), FLUXUS_VERSION, true );

  // Powers Mobile Menu
  wp_enqueue_script( 'burger-menu',     FLUXUS_JS_URI . '/burger-menu.js', array(), FLUXUS_VERSION, true );

  // Removes 300ms delay on click events on touch devices
  wp_enqueue_script( 'fastclick',       FLUXUS_JS_URI . '/fastclick.js', array(), FLUXUS_VERSION, true );

  /**
   * Main script \m/
   */
  wp_enqueue_script( 'fluxus',          FLUXUS_JS_URI . '/main.js', array( 'fluxus-helpers', 'jquery', 'underscore' ), FLUXUS_VERSION, true );

  /**
   * Powers quick lazy loading. Depends on main.js because it contains
   * some configuration options that would not work otherwise.
   */
  wp_enqueue_script( 'lazysizes',        FLUXUS_JS_LIBS_URI . '/lazysizes/lazysizes.min.js', array( 'fluxus' ), FLUXUS_VERSION, true );

  // Polyfill that adds support of srcset
  wp_enqueue_script( 'lazysizes-srcset', FLUXUS_JS_LIBS_URI . '/lazysizes/ls.respimg.min.js', array( 'lazysizes' ), FLUXUS_VERSION, true );

  // Empty file, should be used to store JS customizations.
  wp_enqueue_script( 'fluxus-user',     FLUXUS_URI . '/user.js', array( 'fluxus' ), wp_get_theme()->get( 'Version' ), true );

  // WP standard comment reply script
  if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
    wp_enqueue_script( 'comment-reply' );
  }

  if ( get_post_type() == 'fluxus_portfolio' ) {
    wp_enqueue_script( 'plyr' );
  }
}
add_action( 'wp_enqueue_scripts', 'fluxus_scripts' );


/**
 * Enqueue webfonts from Google
 */
function fluxus_fonts() {

	wp_enqueue_style(
		'fluxus-fonts',
		'//fonts.googleapis.com/css?family=Lato:300,400,700|Merriweather',
		'',
		null,
		'screen'
  );

  /**
   * Font icon generated by Icomoon. To add more icons go to https://icomoon.io
   * and load fonts/selection.json project file.
   */
  wp_enqueue_style(
    'fluxus-icons',
    FLUXUS_CSS_URI . '/icomoon.css',
    array( 'fluxus-global' ),
    FLUXUS_VERSION
  );

}
add_action( 'wp_enqueue_scripts', 'fluxus_fonts', 10 );
// Make fonts available in Block Editor
add_action( 'enqueue_block_editor_assets', 'fluxus_fonts', 10 );


include_once FLUXUS_DIR . '/user.php'; // Empty file for user PHP customizations.

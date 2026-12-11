<?php

/**
 * Contains methods for theme customization screen.
 *
 * @link http://codex.wordpress.org/Theme_Customization_API
 * @since Fluxus 1.3
 */
class Fluxus_Customize {
  const CSS_FILENAME = 'fluxus-customize.css';
  static public $css_file_path = '';
  static public $css_file_relative_path = ''; // Used in wp_enqueue_style to generate correct protocol.


  static public function init() {
    $uploads = wp_upload_dir();
    self::$css_file_path = $uploads['basedir'] . '/' . self::CSS_FILENAME;
    self::$css_file_relative_path = '/' . str_replace( ABSPATH, '', self::$css_file_path );

    add_action( 'customize_register', array( 'Fluxus_Customize' , 'register' ) );
    add_action( 'customize_save_after', array( 'Fluxus_Customize', 'after_save' ) );
    add_action( 'customize_controls_print_footer_scripts', array( 'Fluxus_Customize', 'footer_scripts' ) );
  }


  /**
   * Checks if destination CSS file is writable.
   */
  public static function check_permissions() {
    $uploads = wp_upload_dir();
    return ( file_exists( self::$css_file_path ) && is_writable( self::$css_file_path ) ) ||
           ( ! file_exists( self::$css_file_path ) && is_writable( $uploads['basedir'] ) );
  }


  /**
   * Used to output error message, when destination CSS file is not writable.
   */
  public static function footer_scripts() {
    if ( ! self::check_permissions() ) {
      $error_messages = array(
        'badPermissions' => "Warning! File '" . self::$css_file_path . "' is not writable. Color customization settings will have no effect.",
        "fluxus"
      );
      wp_enqueue_script( 'customizer-permission-error', FLUXUS_JS_URI . '/wp-admin/customizer-permission-error.js' );
      wp_localize_script( 'customizer-permission-error', 'errors', $error_messages );
    }
  }

  /**
   * This hooks into 'customize_register' (available as of WP 3.4) and allows
   * you to add new sections and controls to the Theme Customize screen.
   *
   * Note: To enable instant preview, we have to actually write a bit of custom
   * javascript. See live_preview() for more.
   *
   * @see add_action('customize_register',$func)
   * @param \WP_Customize_Manager $wp_customize
   * @since Fluxus 1.3
   */
  public static function register( $wp_customize ) {
    // Enqueue live preview javascript in Theme Customizer admin screen
    add_action( 'customize_preview_init' , array( 'Fluxus_Customize' , 'live_preview' ) );


    /**
     * ----------------------------------------------------
     * 'Logos' section.
     * ----------------------------------------------------
     */

    $wp_customize->add_section( 'logos',
      array(
        'title'       => __( 'Logos', 'fluxus' ),
        'capability'  => 'edit_theme_options',
        'priority'    => 30
      )
    );

    /**
     * 'Logos' section's settings.
     */

    $wp_customize->add_setting( 'logo_retina',
      array(
        'default' => '',
        'type' => 'theme_mod',
        'transport' => 'refresh',
        'sanitize_callback' => 'esc_url_raw',
      )
    );

    $wp_customize->add_setting( 'show_tagline_under_logo',
      array(
        'default' => fluxus_default_options( 'show_tagline_under_logo' ),
        'type' => 'theme_mod',
        'transport' => 'refresh',
        'sanitize_callback' => 'esc_attr',
      )
    );

    $wp_customize->add_setting( 'mobile_menu_background',
      array(
        'default' => '',
        'type' => 'theme_mod',
        'transport' => 'refresh',
        'sanitize_callback' => 'esc_url_raw',
      )
    );

    $wp_customize->add_setting( 'facebook_icon',
      array(
        'default' => '',
        'type' => 'theme_mod',
        'transport' => 'postMessage',
        'sanitize_callback' => 'esc_url_raw',
      )
    );


    /**
     * 'Logos' section's controls.
     */
    $wp_customize->add_control(
      new WP_Customize_Image_Control(
        $wp_customize,
       'fluxus_control_logo_retina',
        array(
          'label'       => __( 'Site logo', 'fluxus' ),
          'description' => __( 'Your logo displayed in top left corner of every page. Logo will be displayed at half size to ensure high quality. Logo width should not be larger than 336px.', 'fluxus' ),
          'section'     => 'logos',
          'settings'    => 'logo_retina',
          'priority'    => 6
        )
      )
    );

    $wp_customize->add_control(
      new WP_Customize_Control(
        $wp_customize,
       'show_tagline_under_logo',
        array(
          'label'       => __( 'Show tagline below logo', 'fluxus' ),
          'section'     => 'logos',
          'settings'    => 'show_tagline_under_logo',
          'type'        => 'checkbox',
          'priority'    => 6
        )
      )
    );

    $wp_customize->add_control(
      new WP_Customize_Image_Control(
        $wp_customize,
       'fluxus_control_mobile_menu_background',
        array(
          'label'       => __( 'Mobile Menu Image', 'fluxus' ),
          'description' => __( 'Upload a 640x427 sized image that will be used as background in the mobile menu.', 'fluxus' ),
          'section'     => 'logos',
          'settings'    => 'mobile_menu_background',
          'priority'    => 7
        )
      )
    );

    $wp_customize->add_control(
      new WP_Customize_Image_Control(
        $wp_customize,
       'fluxus_control_facebook',
        array(
          'label'       => __( 'Facebook Image', 'fluxus' ),
          'description' => __( 'Image used on Facebook timeline when someone likes your website. When the visitor likes a content page (eg. blog post or a project) then this image will be ignored and images in content will be used. Recommended size 1500x1500 (minimum 200x200)', 'fluxus' ),
          'section'     => 'logos',
          'settings'    => 'facebook_icon',
          'priority'    => 8
        )
      )
    );


    /**
     * ----------------------------------------------------
     * 'Colors' section.
     * ----------------------------------------------------
     */

    $wp_customize->add_section( 'colors',
      array(
        'title'       => __( 'Colors', 'fluxus' ),
        'capability'  => 'edit_theme_options',
        'priority'    => 35,
        'description' => __( 'Choose a predefined skin or tune each color one by one.', 'fluxus' )
      )
    );

    /**
     * 'Colors' section's settings.
     */

    $wp_customize->add_setting( 'skin',
      array(
        'default' => 'light.css',
        'type' => 'theme_mod',
        'transport' => 'postMessage',
        'sanitize_callback' => 'wp_filter_nohtml_kses',
      )
    );

    $wp_customize->add_setting( 'css_background_color',
      array(
        'default'   => '#ffffff',
        'type'      => 'theme_mod',
        'transport' => 'postMessage',
        'sanitize_callback' => 'wp_filter_nohtml_kses',
       )
    );

    $wp_customize->add_setting( 'css_accent_color',
      array(
        'default'   => '#FFF200',
        'type'      => 'theme_mod',   // Is this an 'option' or a 'theme_mod'?
        'transport' => 'postMessage', // What triggers a refresh of the setting? 'refresh' or 'postMessage'?
        'sanitize_callback' => 'wp_filter_nohtml_kses',
       )
    );

    $wp_customize->add_setting( 'css_accent_alt_color',
      array(
        'default'   => '#111111',
        'type'      => 'theme_mod',   // Is this an 'option' or a 'theme_mod'?
        'transport' => 'postMessage', // What triggers a refresh of the setting? 'refresh' or 'postMessage'?
        'sanitize_callback' => 'wp_filter_nohtml_kses',
       )
    );

    /**
     * 'Colors' section's controls.
     */

    // Select Skin
    $wp_customize->add_control( new WP_Customize_Control(
      $wp_customize,          // Pass the $wp_customize object (required)
      'fluxus_control_skin',  // Set a unique ID for the control
      array(
        'label' => __( 'Skin', 'fluxus' ), // Admin-visible name of the control
        'type' => 'select',
        'choices' => array(
          'light.css' => 'Light (default)',
          'dark.css'  => 'Dark'
        ),
        'section' => 'colors',         // ID of the section this control should render in (can be one of yours, or a WordPress default section)
        'settings' => 'skin',          // Which setting to load and manipulate (serialized is okay)
        'priority' => 5
      )
    ));

    // Accent Color
    $wp_customize->add_control( new WP_Customize_Color_Control(
      $wp_customize,
      'fluxus_control_css_accent_color',
      array(
        'label' => __( 'Accent Color', 'fluxus' ),
        'section' => 'colors',
        'settings' => 'css_accent_color'
      )
    ));

    // Alt Accent Color
    $wp_customize->add_control( new WP_Customize_Color_Control(
      $wp_customize,
      'fluxus_control_css_accent_alt_color',
      array(
        'label' => __( 'Alternative Accent Color (contrasting)', 'fluxus' ),
        'section' => 'colors',
        'settings' => 'css_accent_alt_color'
      )
    ));


    /**
     * Modify built-in settings.
     */
    $wp_customize->get_setting( 'blogdescription' )->transport = 'postMessage';

  }


  /**
   * Compiles customize.less file into CSS output using theme's CSS related customizations.
   */
  public static function theme_mods_to_css() {
    require_once( FLUXUS_LIB_DIR . '/lessc.inc.php' );

    $less = new lessc;
    $less_vars = array();
    $mods = get_theme_mods();

    foreach ( $mods as $id => $value ) {
      if ( 'css_' === substr( $id, 0, 4) ) {
        $less_vars[$id] = $value;
      }
    }

    // Define default variables in case they were not returned
    // by get_theme_mods().
    $less_vars = array_merge(
      array(
        'css_accent_color' => '#FFF200',
        'css_accent_alt_color' => '#111111'
      ),
      $less_vars
    );

    $less->setVariables( $less_vars );

    return $less->compileFile( FLUXUS_CSS_DIR . '/less/customize.less' );
  }


  /**
   * Enqueues a script responsible for live change previewing.
   *
   * @see add_action('customize_preview_init',$func)
   * @since Fluxus 1.3
   */
  public static function live_preview() {
    wp_enqueue_script( 'css-parser', FLUXUS_JS_URI . '/wp-admin/cssParser.js' );

    wp_enqueue_script(
      'fluxus-customizer-preview',
      FLUXUS_JS_URI . '/wp-admin/customizer-live-preview.js',
      array( 'jquery', 'customize-preview' ),
      '',
      true
    );

    $wp_vars = array(
      'templateUrl' => FLUXUS_CSS_URI . '/skins',
      'cssTemplate' => file_get_contents( FLUXUS_CSS_DIR . '/less/customize.less' )
    );
    wp_localize_script( 'fluxus-customizer-preview', 'customizerVars', $wp_vars );
  }


  /**
   * Actions to execute, when customizations settings were saved.
   */
  public static function after_save() {
    // Generate a CSS file.
    if ( self::check_permissions() ) {
      file_put_contents(
        self::$css_file_path,
        self::theme_mods_to_css()
      );

      update_option( 'fluxus_customize_css_version', date('YmdHis') );
    }
  }

  public static function version() {
    return get_option( 'fluxus_customize_css_version' );
  }
}

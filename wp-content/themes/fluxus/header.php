<?php
/**
 * The Header for our theme.
 *
 * Displays all of the <head> section and everything up till <div id="main">
 *
 * @package fluxus
 * @since fluxus 1.0
 */
?><!DOCTYPE html>
<html <?php language_attributes(); fluxus_html_classes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover" />
<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
<link rel="profile" href="http://gmpg.org/xfn/11" />
<link rel="pingback" href="<?php bloginfo( 'pingback_url' ); ?>" />
<!-- <link href="https://fonts.googleapis.com/css?family=Lato:300,400,700|Merriweather" rel="stylesheet"> -->
<!--[if lt IE 9]>
<script src="<?php echo get_template_directory_uri(); ?>/js/html5.js" type="text/javascript"></script>
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/css/ie.css" type="text/css" media="all" />
<script type="text/javascript">window.oldie = true;</script>
<![endif]-->
<?php

  global $fluxus_theme;
  global $post;

  if ( ( !is_front_page() && !$fluxus_theme->get_image() ) && have_posts() ) {
    the_post();
    if ( has_post_thumbnail() ) {
      global $fluxus_theme;
      $image = it_get_post_thumbnail( get_the_ID(), FLUXUS_HD_IMAGE_SIZE );
      $fluxus_theme->set_image( $image );
    }
    rewind_posts();
  }

  wp_head();
?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="page-wrapper">
  <header class="site-header js-site-header">
    <div class="site-header__inner">
      <?php
        $tagline = fluxus_logo_tagline();
        list( $logo_url, $logo_height ) = fluxus_logo();
      ?>
      <div class="logo-container col-auto">
        <a class="site-logo js-site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" title="<?php echo esc_attr( get_bloginfo( 'name', 'display' ) ); ?>" rel="home">
          <img src="<?php echo esc_url( $logo_url ); ?>" height="<?php echo esc_attr( $logo_height ) ?>" alt="<?php echo esc_attr( get_option( 'blogname', 'display' ) ); ?>" />
        </a>
        <?php
          if ( ! empty( $tagline ) ) : ?>
            <h2 class="site-description"><?php echo esc_html( $tagline ); ?></h2><?php
          endif;
        ?>
      </div>
      <div class="col site-navigation" data-image="<?php echo esc_attr( get_theme_mod( 'mobile_menu_background' ) ); ?>">
        <?php

          /**
           * Main Menu.
           */
          if ( has_nav_menu( 'header_primary' ) ) {
            wp_nav_menu( array(
              'container' => 'nav',
              'container_class' => 'primary-navigation clearfix col',
              'theme_location' => 'header_primary',
              'walker' => new Intheme_Menu_Walker()
            ) );
          }

          /**
           * Secondary Menu.
           */
          if ( has_nav_menu( 'header_secondary' ) ) {
            wp_nav_menu( array(
              'container' => 'nav',
              'container_class' => 'secondary-navigation clearfix col-auto',
              'theme_location' => 'header_secondary',
              'walker' => new Intheme_Menu_Walker() )
            );
          }

        ?>
      </div>
    </div>
  </header>
  <?php

    do_action( 'before' );


<?php

require_once FLUXUS_ADMIN_DIR . '/options-meta-box/class-options-meta-box.php';

class SliderOptionsMetaBox extends OptionsMetaBox {
  function __construct( $post_id ) {
    parent::__construct( $post_id, 'slider-options' );
  }

  function meta_box_options() {
    return array_merge( parent::meta_box_options(), array( 'priority' => 'high' ) );
  }

  function inputs() {
    $inputs = array();

    $inputs[] = new OptionsMetaBoxInput( $this->post_id, 'fluxus_slider_slideshow', array(
      'label'   => $this->translation( 'autoplay' ),
      'hint'    => $this->translation( 'autoplay_hint' ),
      'type'    => 'checkbox',
      'default' => false,
    ) );

    $inputs[] = new OptionsMetaBoxInput( $this->post_id, 'fluxus_slider_slideshow_interval', array(
      'label'   => $this->translation( 'autoplay_interval' ),
      'hint'    => $this->translation( 'autoplay_interval_hint' ),
      'default' => 3,
    ) );

    $inputs[] = new OptionsMetaBoxInput( $this->post_id, 'fluxus_slider_slideshow_animation', array(
      'label'   => $this->translation( 'animation' ),
      'type'    => 'select',
      'options' => array(
        'slide'     => __( 'Slide', 'fluxus' ),
        'fade'      => __( 'Fade', 'fluxus' ),
        'cube'      => __( 'Cube', 'fluxus' ),
        'coverflow' => __( 'Coverflow', 'fluxus' ),
        'flip'      => __( 'Flip', 'fluxus' )
      ),
      'default' => 'slide',
    ) );

    $inputs[] = new OptionsMetaBoxInput( $this->post_id, 'fluxus_slider_content_animation', array(
      'label'   => $this->translation( 'content_animation' ),
      'type'    => 'select',
      'options' => array(
        'slide'     => __( 'Slide', 'fluxus' ),
        'fade'      => __( 'Fade', 'fluxus' ),
        'none'      => __( 'None', 'fluxus' ),
      ),
      'default' => 'slide',
    ) );

    $inputs[] = new OptionsMetaBoxInput( $this->post_id, 'fluxus_slider_pagination', array(
      'label'   => $this->translation( 'show_pagination' ),
      'type'    => 'checkbox',
      'default' => true,
    ) );

    $inputs[] = new OptionsMetaBoxInput( $this->post_id, 'fluxus_navigation_arrows', array(
      'label'   => $this->translation( 'show_navigation_arrows' ),
      'type'    => 'checkbox',
      'default' => true,
    ) );

    return $inputs;
  }

  protected function translations() {
    return array(
      'autoplay'               => __( 'Autoplay', 'fluxus' ),
      'autoplay_hint'          => __( 'If enabled slider will automatically change slides. It will stop if user interacts with slider.', 'fluxus' ),
      'autoplay_interval'      => __( 'Slide change interval', 'fluxus' ),
      'autoplay_interval_hint' => __( 'Delay in seconds between slides when autoplay is on.', 'fluxus' ),
      'animation'              => __( 'Animation', 'fluxus' ),
      'content_animation'      => __( 'Content animation', 'fluxus' ),
      'show_pagination'        => __( 'Show pagination', 'fluxus' ),
      'show_navigation_arrows' => __( 'Show navigation arrows', 'fluxus' ),
    );
  }
}

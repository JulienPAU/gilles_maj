<?php

$is_content_present = $slide[ 'title' ] || $slide[ 'subtitle' ] ||
  $slide[ 'description' ] || $slide[ 'buttonProjectId' ] || $slide[ 'buttonCustomUrl' ];

if ( $is_content_present ) :
  $content_attrs = array( 'class' => array( 'content-box' ) );
  $content_attrs = apply_filters( 'fluxus_slider_slide_content_attributes', $content_attrs, $slide, $slider_options );

  ?>
  <div<?php echo it_array_to_attributes( $content_attrs ); ?>>
    <div class="content-box__contents">
      <?php
      if ( $slide[ 'subtitle' ] ) : ?>
        <p class="content-box__subtitle"><?php echo esc_html( $slide[ 'subtitle' ] ); ?></p><?php
      endif;

      if ( $slide[ 'title' ] ) : ?>
        <h2 class="content-box__title project-title__heading"><?php echo esc_html( $slide[ 'title' ] ); ?></h2><?php
      endif;

      if ( $slide[ 'description' ] || $slide[ 'url' ] ) : ?>
        <span class="content-box__decoration decoration"></span>
        <div class="content-box__content project-title__excerpt">
          <?php

          if ( $slide[ 'description' ] ) :
            echo do_shortcode( $slide[ 'description' ] );
          endif;

          if ( ! empty( $slide[ 'url' ] ) ) :
            $buttonLabel = empty( $slide[ 'buttonLabel' ] ) ? __( 'View', 'fluxus' ) : $slide[ 'buttonLabel' ];
            ?>
            <div class="content-box__buttons">
              <a href="<?php echo esc_url( $slide[ 'url' ] ); ?>" class="button"><?php echo esc_html( $buttonLabel ); ?></a>
            </div><?php
          endif;

          ?>
        </div><?php
      endif;

      ?>
    </div>
  </div><?php
endif;

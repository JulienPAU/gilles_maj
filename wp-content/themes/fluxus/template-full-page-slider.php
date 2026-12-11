<?php
/*
Template Name: Full Page Slider
*/

fluxus_add_html_class( 'horizontal-page no-scroll' );
fluxus_slider_enqueue_scripts_and_styles();

list( $slides, $options ) = fluxus_slider( get_the_ID() );

get_header();

if ( $slides ) :
  $attrs = array(
    'data-autoplay' => $options[ 'autoplay' ],
    'data-effect'   => $options[ 'effect' ],
  );
  if ( $options[ 'pagination' ] ) {
    $attrs[ 'data-pagination' ] = null;
  }
  if ( $options[ 'navigation_arrows' ] ) {
    $attrs[ 'data-navigation-arrows' ] = null;
  }
  ?>
  <div id="main" class="site">
    <div class="swiper-container js-slider"<?php it_attributes( $attrs ); ?>>
      <div class="swiper-wrapper"><?php

        foreach ( $slides as $slide ) :
          $slide_attrs = array( 'class' => array( 'swiper-slide js-global-nav-item' ) );
          $slide_attrs = apply_filters( 'fluxus_slider_slide_attributes', $slide_attrs, $slide, $slides );

          ?>
          <article<?php echo it_array_to_attributes( $slide_attrs ); ?>><?php
            if ( $slide[ 'type' ] != 'image' ) : ?>
              <div class="swiper-slide__media">
                <img class="swiper-slide__aspect-image" src="<?php echo esc_url( FLUXUS_IMAGES_URI . '/16-9.png' ); ?>">
                <?php

                if ( $slide[ 'type' ] === 'raw-embed' ) :
                  echo wp_kses_post( $slide[ 'embed' ] );

                else : ?>
                  <div class="swiper-slide__player"><?php
                    if ( $slide[ 'type' ] === 'video' ) : ?>
                      <video class="js-player" loop muted autoplay playsinline>
                        <source src="<?php echo esc_url( $slide[ 'videoUrl' ] ); ?>" type="<?php echo esc_attr( $slide[ 'mime' ] ); ?>">
                      </video><?php
                    else : ?>
                      <div class="js-player" data-plyr-provider="<?php echo esc_attr( $slide[ 'embedType' ] ); ?>" data-plyr-embed-id="<?php echo esc_attr( $slide[ 'embedId' ] ); ?>"></div><?php
                    endif; ?>
                  </div><?php

                endif; ?>
              </div><?php
            endif;

            if ( ! empty( $slide[ 'imageUrl' ] ) ) : ?>
              <div class="swiper-lazy" data-background="<?php echo esc_attr( $slide[ 'imageUrl' ] ); ?>"></div>
              <div class="fluxus-loading"><div class="fluxus-loading__indicator"></div></div>
              <img class="hide" src="<?php echo esc_url( $slide[ 'imageUrl' ] ); ?>" alt="<?php echo esc_attr( $slide[ 'title' ] ); ?>" /><?php
            endif;

            if ( $slide[ 'type' ] !== 'raw-embed' ) : ?>
              <div class="swiper-slide__overlay"></div><?php
              set_query_var( 'slide', $slide );
              set_query_var( 'slider_options', $options );
              get_template_part( 'content', 'box' );
            endif;

            ?>
          </article><?php
        endforeach;

        ?>
      </div>

      <button class="slider-button-prev" type="button"><?php _e( 'Previous', 'fluxus' ); ?></button>
      <button class="slider-button-next" type="button"><?php _e( 'Next', 'fluxus' ); ?></button>
      <ul class="swiper-pagination-bullets"></ul>
    </div>
  </div><?php
endif;

get_footer();

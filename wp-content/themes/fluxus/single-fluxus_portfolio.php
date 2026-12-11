<?php
/**
 * Portfolio single project template.
 */

fluxus_add_html_class( 'horizontal-page' );

the_post();

$project = new PortfolioProject( get_the_ID() );
$project_media_items = fluxus_portfolio_media_items( get_the_ID() );

$featured_media = $project->get_featured_media();
if ( $featured_media ) {
    // Use featured image as page thumbnail.
    $image = wp_get_attachment_image_src( $featured_media[ 'attachmentId' ], FLUXUS_HD_IMAGE_SIZE );
    fluxus_set_og_image( $image[ 0 ] );
}

// Use project excerpt as page description.
fluxus_set_meta_description( get_the_excerpt() );

get_header();

?>
<div id="main" class="site site--has-sidebar"><?php

    if ( ! post_password_required() ) :
        $on_click_action = of_get_option( 'fluxus_project_image_click', 'disabled' );
        $project_classnames = array(
            'js-portfolio-single', "portfolio-single--onclick-{$on_click_action}", 'horizontal-content',
        );

        ?>
        <div id="content" class="site-content">
            <article class="<?php echo it_classnames( $project_classnames ); ?>"><?php

                $project_has_images_with_description = false;
                foreach ( $project_media_items as $media_item ) :
                    $media_has_caption = ! empty( trim( $media_item['description'] ) );
                    if ( $media_has_caption ) {
                        $project_has_images_with_description = true;
                        break;
                    }
                endforeach;

                $index = 0;
                foreach ( $project_media_items as $media_item ) :
                    if ( ! in_array( $media_item['type'], array( 'image', 'video', 'embed' ) ) ) {
                        continue;
                    }
                    $index++;

                    $classnames = array(
                        'horizontal-content__item js-horizontal-content__item js-global-nav-item',
                        'captioned-media' => $project_has_images_with_description,
                    );
                    $tag = $media_item['type'] == 'image' ? 'figure' : 'div';

                    it_echo_tag( $tag, array( 'class' => $classnames ) );

                    ?>
                    <div class="horizontal-media js-horizontal-media aspect aspect--<?php echo esc_attr( $media_item['type'] ) ?>" data-type="<?php echo esc_attr( $media_item['type'] ) ?>" data-src="<?php echo esc_url( $media_item['imageUrl'] ); ?>">
                        <div class="aspect__media">
                            <?php

                            if ( $media_item['type'] === 'image' ) :
                                ?>
                                <img data-src="<?php echo esc_url( $media_item['imageUrl'] ); ?>" data-srcset="<?php echo esc_attr( $media_item['srcset'] ) ?>" data-sizes="auto" class="js-lightbox-media lazyload" alt="<?php echo esc_attr( $media_item['attachmentAlt'] ) ?>" data-width="<?php echo esc_attr( $media_item['width'] ); ?>" data-height="<?php echo esc_attr( $media_item['height'] ); ?>" />
                                <?php

                            elseif ( $media_item['type'] === 'video' ) :
                                ?>
                                <video class="js-plyr" poster="<?php echo esc_url( $media_item['imageUrl'] ); ?>"<?php echo esc_attr( $media_item['autoplay'] ? ' playsinline' : '' ); echo esc_attr( $media_item['hideControls'] ? ' data-plyr-repeat-mode' : '' ); ?>>
                                    <source src="<?php echo esc_url( $media_item['videoUrl'] ); ?>" type="video/mp4">
                                </video>
                            <?php

                            elseif ( $media_item['type'] === 'embed' ) :
                                echo wp_kses( $media_item['embed'], it_kses_allow_embed_tags() );

                            endif;

                            ?>
                        </div>
                        <img src="<?php echo esc_url( FLUXUS_IMAGES_URI . '/16-9.png' ); ?>" width="<?php echo esc_attr( $media_item['width'] ) ?>" height="<?php echo esc_attr( $media_item['height'] ); ?>" class="aspect__placeholder js-aspect__placeholder" />
                        <?php

                        if ( ! empty( $media_item['description'] ) ) :
                            ?>
                            <figcaption class="captioned-media__caption js-captioned-media__caption media-caption">
                                <?php echo nl2br( $media_item['description'] ); ?>
                            </figcaption>
                            <?php
                        endif;

                        ?>
                    </div><?php

                    it_echo_tag_close( $tag );

                endforeach;


                /**
                 * Portfolio navigation & sharing.
                 */
                $sharing_enabled = ! of_get_option( 'fluxus_disable_like_this_project' );
                $other_projects_enabled = ! of_get_option( 'fluxus_disable_other_projects' );

                if ( $sharing_enabled || $other_projects_enabled ) :

                    $classnames = array(
                        'horizontal-content__item',
                        'horizontal-content__item--nav',
                        'horizontal-content__item--caption' => $project_has_images_with_description,
                    )

                    ?>
                    <nav class="<?php echo it_classnames( $classnames ); ?>">
                        <div class="horizontal-navigation horizontal-navigation--portfolio">
                            <?php

                            if ( $sharing_enabled ) : ?>
                                <header class="col-auto col-md d-flex flex-column justify-content-center">
                                    <h3 class="widget-title mt-3 mb-1"><?php _e( 'Like this project?', 'fluxus' ); ?></h3>
                                    <div class="mb-3"><?php
                                        fluxus_appreciate( $post->ID, array(
                                            'class' => 'btn-appreciate icon-heart js-btn-appreciate',
                                            'title' => __( 'Appreciate', 'fluxus' ),
                                            'title_after' => __( 'Appreciated', 'fluxus' )
                                        ) );

                                        fluxus_social_share_widget(
                                            array(
                                                'id' => 'sharrre-project',
                                                'class' => 'js-share-project share-widget share-widget--project sharrre icon-share',
                                                'data-buttons-title' => array(
                                                    __( 'Share this project', 'fluxus' )
                                                )
                                            )
                                        );
                                        ?>
                                    </div>
                                </header><?php
                            endif; // end of Like this project?

                            if ( $other_projects_enabled ) : ?>
                                <div class="col-auto">
                                    <h3 class="widget-title mb-1"><?php _e( 'Other projects', 'fluxus' ); ?></h3>
                                    <div class="other-projects">
                                        <?php

                                        $previous_project = false;
                                        $next_project = false;
                                        $related_projects = $project->get_other_projects();

                                        $index = 0;

                                        foreach ( $related_projects as $key => $related_project ) :
                                            $index++;
                                            $current = $project->post->ID == $related_project->post->ID;

                                            if ( $current ) {
                                                if ( $key && isset( $related_projects[ $key - 1 ] ) ) {
                                                    $previous_project = $related_projects[ $key - 1 ];
                                                }

                                                if ( isset( $related_projects[ $key + 1 ] ) ) {
                                                    $next_project = $related_projects[ $key + 1 ];
                                                }
                                            }

                                            $featured_media = $related_project->get_featured_media();
                                            if ( $featured_media ) {
                                                list( $image, $width, $height ) = wp_get_attachment_image_src( $featured_media[ 'attachmentId' ], 'medium' );
                                            } else {
                                                $image = get_template_directory_uri() . '/images/no-portfolio-thumbnail.png';
                                            }

                                            $attr = array(
                                                'href' => get_permalink( $related_project->post->ID ),
                                                'class' => it_classnames( array(
                                                    'other-projects__item',
                                                    'other-projects__item--active' => $current,
                                                ) ),
                                                'style' => array( "background-image: url({$image})" ),
                                            );

                                            ?>
                                            <div class="other-projects__item-col">
                                                <a<?php echo it_array_to_attributes( $attr ); ?> title="<?php echo esc_attr( $related_project->post->post_title ); ?>">
                                                    <span class="other-projects__item-overlay">
                                                        <span class="translate-into-middle">
                                                            <?php

                                                            if ( $current ) :
                                                                echo __( 'Current', 'fluxus' );
                                                            else:
                                                                echo __( 'View', 'fluxus' );
                                                            endif;

                                                            ?>
                                                        </span>
                                                    </span>
                                                </a>
                                            </div><?php
                                        endforeach;

                                        ?>
                                        <div class="other-projects__item-row">
                                            <?php
                                            /**
                                             * Next / Previous / Back to portfolio buttons.
                                             */

                                            if ( $previous_project ) : ?>
                                                <div class="col-6 col-sm-auto" style="padding-right: 4px">
                                                    <a href="<?php echo esc_url( get_permalink( $previous_project->post->ID ) ); ?>" class="page-numbers page-numbers--label mb-mini w-100 w-sm-auto">
                                                        <span class="icon-chevron-thin-left"></span>
                                                        <?php _e( 'Previous', 'fluxus' ); ?>
                                                    </a>
                                                </div><?php
                                            endif;

                                            if ( $next_project ) : ?>
                                                <div class="col-6 col-sm-auto"<?php echo esc_attr( $previous_project ? ' style="padding-left: 4px"' : '' ); ?>>
                                                    <a href="<?php echo esc_url( get_permalink( $next_project->post->ID ) ); ?>" class="page-numbers page-numbers--label mb-mini w-100 w-sm-auto">
                                                        <?php _e( 'Next', 'fluxus' ); ?>
                                                        <span class="icon-chevron-thin-right"></span>
                                                    </a>
                                                </div><?php
                                            endif;

                                            ?>
                                            <div class="col-12 col-sm text-center text-sm-right">
                                                <a href="<?php echo esc_url( $project->get_back_link() ); ?>" class="page-numbers page-numbers--label w-100 w-sm-auto">
                                                    <?php
                                                    if ( $project->meta_back_to_link ) :
                                                        echo __( 'Back to projects', 'fluxus' );
                                                    else:
                                                        echo __( 'Back to portfolio', 'fluxus' );
                                                    endif;
                                                    ?>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div><?php

                            endif; // end of Other Proejcts

                            ?>
                        </div>
                    </nav><?php

                endif;

                ?>
            </article>

        </div><?php

    endif; // end of !post_password_required()

    get_sidebar( 'portfolio-single' );

    ?>
</div><?php // end of #main

get_footer();

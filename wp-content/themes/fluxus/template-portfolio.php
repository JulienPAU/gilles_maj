<?php
/*
Template Name: Horizontal Portfolio
*/

fluxus_add_html_class( 'horizontal-page' );

$hide_project_types = of_get_option( 'fluxus_hide_project_types_under_titles' );
$enable_view_work = of_get_option( 'fluxus_enable_view_work' );

get_header();

?>
<div id="main" class="site site--has-sidebar">
    <div id="content" class="site-content">
        <div class="horizontal-content">
            <?php
            if ( is_page() ) {
                /**
                 * We are on index page.
                 * Let's modify main loop to fluxus_portfolio post type.
                 *
                 * If is_page() is false, then we are on taxonomy-fluxus-project-type.php
                 * template, so our loop is already correct.
                 */

                fluxus_query_portfolio();
            }

            if ( have_posts() ) :
                while ( have_posts() ) : the_post();
                    $project = new PortfolioProject( get_the_ID() );
                    $project_media = new ProjectMediaMetaBox( get_the_ID() );
                    $featured = $project_media->get_featured_item();

                    if ( ! $featured ) continue; // We have no media on this project, nothing to show.

                    // ><article <- prevents whitespace in between horizontal items
                    ?><article class="horizontal-content__item captioned-media js-global-nav-item project<?php echo esc_attr( $hide_project_types ? '' : ' captioned-media--project-types' ); ?>">
                        <?php if ( $enable_view_work ) : ?>
                            <div class="horizontal-media aspect aspect--image">
                        <?php else : ?>
                            <a class="horizontal-media aspect aspect--image" href="<?php echo esc_url( get_permalink( get_the_ID() ) ); ?>">
                        <?php endif; ?>
                            <div class="aspect__media">
                                <img class="lazyload" data-src="<?php echo esc_url( $featured[ 'imageUrl' ] ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" />
                            </div>
                            <img src="<?php echo esc_url( FLUXUS_IMAGES_URI . '/16-9.png' ); ?>" width="<?php echo esc_attr( $featured[ 'width' ] ) ?>" height="<?php echo esc_attr( $featured[ 'height' ] ); ?>" class="aspect__placeholder js-aspect__placeholder" />
                            <div class="radial-overlay hover-box">
                                <div class="hover-box-contents"><?php
                                    $is_accessible = ! post_password_required() && $post->post_status !== 'private';
                                    if ( $project->meta_subtitle && $is_accessible ) : ?>
                                        <h3 class="project-title__prefix" style="margin-bottom: 6px">
                                            <?php echo wp_kses_post( $project->meta_subtitle ); ?>
                                        </h3><?php
                                    endif; ?>

                                    <h1 class="project-title__heading"><?php the_title(); ?></h1>

                                    <?php if ( post_password_required() ) : ?>
                                        <div class="password-required">
                                            <?php _e( 'Password required to view', 'fluxus' ); ?>
                                        </div>
                                    <?php elseif ( $post->post_status == 'private' ) : ?>
                                        <div class="private-post">
                                            <?php _e( 'Private project', 'fluxus' ); ?>
                                        </div><?php
                                    endif;

                                    if ( $enable_view_work || $post->post_excerpt ) : ?>
                                        <div class="decoration-block"></div>
                                    <?php endif; ?>

                                    <?php if ( $post->post_excerpt ) : ?>
                                        <div class="project-title__excerpt mb-mini"><?php the_excerpt(); ?></div>
                                    <?php endif; ?>

                                    <?php if ( $enable_view_work ) : ?>
                                        <a class="button button--accent mt-mini" href="<?php echo esc_url( get_permalink( get_the_ID() ) ); ?>">
                                            <?php _e( 'View Work', 'fluxus' ); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php if ( $enable_view_work ) : ?>
                            </div>
                        <?php else : ?>
                            </a>
                        <?php endif; ?>
                        <section class="captioned-media__caption">
                            <h2 class="entry-title">
                                <a href="<?php echo esc_url( get_permalink( get_the_ID() ) ); ?>">
                                    <?php the_title(); ?>
                                </a>
                            </h2>
                            <?php

                            if ( ! $hide_project_types ) :
                                if ( $tags = $project->get_tags() ) : ?>
                                    <div class="entry-tags">
                                        <?php

                                        foreach ( $tags as $tag ) : ?>
                                            <a href="<?php echo esc_url( get_term_link( $tag ) ); ?>">
                                                <b class="hash">#</b><?php echo esc_html( $tag->name ); ?>
                                            </a><?php
                                        endforeach;

                                        ?>
                                    </div>
                                    <?php
                                endif;
                            endif;

                            ?>
                        </section>
                    </article><?php
                    /**
                     * ^ Horizontal elements are positioned as inline-blocks.
                     * It is important not to leave any whitespace between then.
                     */
                endwhile;
            endif;

            ?>
        </div>
    </div><?php

    wp_reset_query();
    get_sidebar( 'portfolio' );

    ?>
</div>
<?php

get_footer();

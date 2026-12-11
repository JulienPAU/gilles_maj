<?php
/**
 * Template Name: Horizontal Blog
 *
 * @package fluxus
 * @since fluxus 1.2
 */

fluxus_add_html_class( 'horizontal-page horizontal-posts' );

get_header();

if ( is_page() ) {
    $paged = get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1;
    query_posts( 'post_type=post&paged=' . $paged );
}

?>
<div id="main" class="site site--has-sidebar">
    <div class="site-content"><?php

        if ( have_posts() ) : ?>

            <div class="horizontal-content"><?php
                while ( have_posts() ) :
                    the_post();
                    /**
                     * Include the Post-Format-specific template for the content.
                     *
                     * ><div <- prevents whitespace between items
                     */
                    ?><div class="horizontal-content__item js-global-nav-item">
                        <?php get_template_part( 'content', get_post_format() ); ?>
                    </div><?php
                endwhile;

                if ( $wp_query->max_num_pages > 1 ) : ?>
                    <div class="horizontal-content__item horizontal-content__item--nav">
                        <?php fluxus_content_paging(); ?>
                    </div>
                    <?php
                endif;
                ?>
            </div><?php

        else :

            get_template_part( 'no-results', 'index' );

        endif; ?>
    </div>

    <?php get_sidebar( 'blog' ); ?>
</div>
<?php

get_footer();

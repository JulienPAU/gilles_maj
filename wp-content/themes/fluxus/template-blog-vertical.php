<?php
/**
 * Template Name: Vertical Blog
 *
 * @package fluxus
 * @since fluxus 1.2
 */

fluxus_add_html_class( 'vertical-blog' );

// Use increased excerpt length
add_filter( 'excerpt_length', 'fluxus_increased_excerpt_lenght', 1002 );

get_header();

if ( is_page() ) {
    $paged = get_query_var( 'paged' ) ? get_query_var( 'paged' ) : 1;
    query_posts( 'post_type=post&paged=' . $paged );
}

?>
<div id="main" class="site site--has-sidebar">
    <div id="content" class="site-content">
        <div class="fixed-width-container"><?php

            global $featured_image_size;
            $featured_image_size = 'large';

            if ( have_posts() ) :

                while ( have_posts() ) :
                    the_post();
                    ?>
                    <div class="vertical__post">
                        <?php
                        /**
                         * Include the Post-Format-specific template for the content.
                         */
                        get_template_part( 'content', get_post_format() );
                        ?>
                    </div>
                    <?php

                endwhile;

                if ( $wp_query->max_num_pages > 1 ) :
                    ?>
                    <div class="vertical__post vertical__post--navigation">
                        <?php
                        fluxus_content_paging( 'horizontal-navigation--vertical-blog' );
                        ?>
                    </div>
                    <?php
                endif;

            else :

                get_template_part( 'no-results', 'index' );

            endif; ?>
        </div>
    </div>
    <?php

    get_sidebar( 'blog' );

    ?>
</div>
<?php

wp_reset_query();

get_footer();

<?php
/**
 * The template for displaying all pages.
 *
 * @package fluxus
 * @since fluxus 1.0
 */

get_header();

$with_sidebar = get_page_template_slug( get_the_id() ) !== 'template-full-width.php';

$classnames = it_classnames(
    array(
        'site',
        'site--has-sidebar' => $with_sidebar,
    )
);

?>
<div id="main" class="<?php echo esc_attr( $classnames ); ?>">
    <div id="content" class="site-content">
        <div class="fluid-width-container">
            <?php

            while ( have_posts() ) : the_post();
                get_template_part( 'content', 'page' );
            endwhile;

            ?>
        </div>
    </div>
    <?php

    if ( $with_sidebar ) {
        get_sidebar();
    }

    ?>
</div>
<?php

get_footer();

<?php
/**
 * The template used for displaying page content in page.php
 *
 * @package fluxus
 * @since fluxus 1.0
 */


$is_full_width = get_page_template_slug( get_the_ID() ) === 'template-full-width.php';
$is_full_width = $is_full_width ? 'full-width' : '';

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $is_full_width ); ?>>
    <header class="entry-header">
        <?php

        if ( has_post_thumbnail() ) :
            $image_info = wp_get_attachment_image_src( get_post_thumbnail_id( get_the_ID() ), FLUXUS_HD_IMAGE_SIZE );
            $image = $image_info[0];

            ?>
            <div class="featured-media">
                <div class="post-image">
                    <img src="<?php echo esc_url( $image ); ?>" width="<?php echo esc_attr( $image_info[ 1 ] ); ?>" height="<?php echo esc_attr( $image_info[ 2 ] ); ?>" alt="<?php echo __('Cover image', 'fluxus') ?>" />
                    <?php

                    if ( ! empty( trim( get_the_title() ) ) ) : ?>
                        <div class="post-image__cover">
                            <h1><?php the_title(); ?></h1>
                        </div>
                    <?php

                    endif;
                    ?>
                </div>
            </div>
            <?php

        else:

            ?>
            <h1 class="page-title"><?php the_title(); ?></h1>
            <?php

        endif;

    ?>
	</header>
	<div class="entry-content">
    <?php

        the_content();
        wp_link_pages( array(
            'before' => '<div class="page-links">' . __( 'Pages:', 'fluxus' ),
            'after' => '</div>'
        ) );
        edit_post_link( __( 'Edit', 'fluxus' ), '<span class="edit-link">', '</span>' );

    ?>
	</div>
    <?php

        // If comments are open or we have at least one comment, load up the comment template
        if ( comments_open() || '0' != get_comments_number() ) {
            comments_template( '', true );
        }

    ?>
</article>

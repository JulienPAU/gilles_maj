<?php
/**
 * The template for displaying the footer.
 *
 * Contains the closing of the id=main div and all content after
 *
 * @package fluxus
 * @since fluxus 1.0
 */
?>
    <div class="site-footer-push"></div>
</div><?php /* #page-wrapper */ ?>

<footer class="site-footer js-site-footer">
    <?php

    do_action( 'footer_social' );

    ?>
    <div class="footer-links">
        <?php

        do_action( 'footer_links_right' );

        // Show menu, if it has been assigned.
        if ( has_nav_menu( 'footer_primary' ) ):
            wp_nav_menu( array(
                'container'       => 'nav',
                'container_class' => 'footer-navigation',
                'theme_location'  => 'footer_primary',
                'walker'          => new Intheme_Menu_Walker()
            ) );
        endif;

        $copyright = of_get_option( 'fluxus_copyright_text' );
        if ( ! empty( $copyright ) ) : ?>
            <div class="credits"><?php echo wp_kses_post( $copyright ); ?></div><?php
        endif;

        ?>
    </div>
    <div class="nav-tip js-nav-tip">
        <?php

        $buttons = '<button type="button" class="nav-tip__button nav-tip__button--prev button icon-chevron-small-left js-nav-tip__prev"></button>' .
                   '<button type="button" class="nav-tip__button nav-tip__button--next button icon-chevron-small-right js-nav-tip__next"></button>';
        printf( __( 'Use arrows %s for navigation', 'fluxus' ), $buttons );

        ?>
    </div>
    <?php

    do_action( 'footer_links' );

    ?>
</footer>
<?php

wp_footer();

?>
</body>
</html>

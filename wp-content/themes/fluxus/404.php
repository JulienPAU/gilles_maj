<?php
/**
 * The template for displaying 404 pages (Not Found).
 *
 * @package fluxus
 * @since fluxus 1.0
 */

fluxus_add_html_class( 'horizontal-page no-scroll' );
get_header();

$attr = array( 'class' => 'page-with-background' );

// Find random slide and use it's image for background.
$style = '';
$background_slide = fluxus_random_slide_with_image();

if ( $background_slide ) {
	$style = 'background-image: url(' . esc_url( $background_slide[ 'imageUrl' ] ) . ')';
}

?>
<div id="main" class="site">
	<div class="page-with-background" style="<?php echo esc_attr( $style ); ?>">
		<div class="radial-overlay" style="opacity: 0.5"></div>
		<div class="vertical-middle vertical-middle--contained">
			<article class="post text-light pos-rel">
				<div class="entry-header">
					<h1 class="page-title"><?php _e( 'Page Not found', 'fluxus' ); ?></h1>
				</div>
				<div class="entry-content text-light">
					<p class="mb-2"><?php _e( 'Page you are trying to access could not be found. Maybe try searching?', 'fluxus' ); ?></p>
					<?php get_search_form(); ?>
				</div>
			</article>
		</div>
	</div>
</div>
<?php

get_footer();

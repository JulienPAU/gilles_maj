<?php
/**
 * @package fluxus
 * @since fluxus 1.0
 */

global $post;
global $featured_image_size;

$featured_image_size = $featured_image_size ? $featured_image_size : 'fluxus-thumbnail-2x';

?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<section class="featured-media"><?php

	$is_post_aside_video_link = in_array( get_post_format(), array( 'aside', 'video', 'link' ) );
	if ( has_post_thumbnail() && ! $is_post_aside_video_link ) :

		// Show post thumbnail
		$post_thumbnail_id = get_post_thumbnail_id( get_the_ID() );
		$image = wp_get_attachment_image_src( $post_thumbnail_id, $featured_image_size );
		$alt = it_get_attachment_alt( $post_thumbnail_id );

		?>
		<a href="<?php the_permalink(); ?>" title="<?php echo esc_attr( sprintf( __( 'Read more about %s', 'fluxus' ), the_title_attribute( 'echo=0' ) ) ); ?>">
			<img class="featured-media__img" src="<?php echo esc_url( $image[0] ); ?>" width="<?php echo esc_attr( $image[1] ); ?>" height="<?php echo esc_attr( $image[2] ); ?>" alt="<?php echo esc_attr( $alt ); ?>" />
		</a>
		<?php

	endif;

	$is_post_quote_without_thumbnail = ! has_post_thumbnail() && get_post_format() === 'quote';
	$is_post_link = get_post_format() === 'link';

	if ( $is_post_link || $is_post_quote_without_thumbnail ) :
		?>
		<img class="featured-media__img" src="<?php echo esc_url( FLUXUS_IMAGES_URI . '/16-9.png' ); ?>" alt="Placeholder" width="1920" height="1080" />
		<?php
	endif;

	if ( get_post_format() == 'video' ) :

		fluxus_video();

	elseif ( get_post_format() == 'quote' ) :

		fluxus_quote( get_the_ID() );

	elseif ( get_post_format() == 'link' ) :

		fluxus_link();

	endif;

	/**
	 * it is important not to leave whitespace since we
	 * are using :empty selector to remove margin in CSS.
	 */
	?></section>
	<div class="text-contents"><?php

		if ( get_post_format() != 'aside' ) :
			$header_with_meta = ( 'post' == get_post_type() ) || is_sticky();

			?>
			<header class="entry-header entry-header--with-meta">
				<h1 class="entry-header__title entry-title">
					<a href="<?php the_permalink(); ?>" title="<?php echo esc_attr( sprintf( __( 'Permalink to %s', 'fluxus' ), the_title_attribute( 'echo=0' ) ) ); ?>">
						<?php

						the_title();

						if ( is_sticky() ) :

							?>
							<div class="sticky-indicator" title="<?php echo esc_attr( __( 'Sticky post', 'fluxus' ) ); ?>"></div>
							<?php

						endif;

						?>
					</a>
				</h1>
				<?php

					if ( 'post' == get_post_type() ) {

						?>
						<div class="entry-header__slash slash-text">
							<div class="slash mr-mini"></div>
							<?php fluxus_posted_on(); ?>
						</div>
						<?php

					}
				?>
			</header><?php

		endif;

		?>
		<div class="entry-summary">
			<?php

			if ( ! fluxus_post_has_media() ) {

				// Post has no media, so there is additional space. Let's increase the excerpt length.
				add_filter( 'excerpt_length', 'fluxus_increased_excerpt_lenght', 1001 );

			}

			the_excerpt();

			remove_filter( 'excerpt_length', 'fluxus_increased_excerpt_lenght', 1001 );

			?>
		</div>
	</div>
</article>

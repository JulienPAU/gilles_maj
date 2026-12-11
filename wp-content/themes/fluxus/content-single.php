<?php
/**
 * @package fluxus
 * @since fluxus 1.0
 */

$post_categories = get_the_category();
$posted_in = false;

if ( $post_categories && fluxus_categorized_blog() ) {

	if ( count( $post_categories ) > 1 ) {
		foreach ( $post_categories as $post_cat ) {
			if ( $post_cat->term_id != 1 ) {
				$posted_in = $post_cat;
				break;
			}
		}
	} elseif ( !in_category( 1 ) ) {
		$posted_in = $post_categories[ 0 ];
	}

}

?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<div class="fluid-width-container">
		<?php if ( get_post_format() !== 'aside' ) : ?>
			<header class="entry-header">
				<div class="featured-media"><?php

					$post_data = fluxus_standard_post_get_data( get_the_ID() );

					/**
					 * If a standard post has a featured image and user wish to shows it OR
					 * if link or quote post has a featured image.
					 */
					if ( has_post_thumbnail() && $post_data['show_featured_image'] ) :

						$post_thumbnail_id = get_post_thumbnail_id( get_the_ID() );
						$image = wp_get_attachment_image_src( $post_thumbnail_id, FLUXUS_HD_IMAGE_SIZE );
						$alt = it_get_attachment_alt( $post_thumbnail_id );

						?>
						<div class="post-image">
							<img src="<?php echo esc_url( $image[ 0 ] ); ?>" width="<?php echo esc_attr( $image[ 1 ] ); ?>" height="<?php echo esc_attr( $image[ 2 ] ); ?>" alt="<?php echo esc_attr( $alt ); ?>" />
							<?php

							// Standard post
							if ( ! get_post_format() && $post_data[ 'show_text_over_featured_image' ] ) : ?>
								<div class="post-image__cover">
									<h1><?php the_title(); ?></h1>
									<?php

										if ( $posted_in ) {
											printf( '<p>' . __( 'posted in %s', 'fluxus' ) . '</p> ', '<a href="' . esc_url( get_category_link( $posted_in->term_id ) ) . '">' . $posted_in->name . '</a>' );
										}

									?>
								</div>
								<?php

							endif;

							?>
						</div><?php

					endif;
					if ( get_post_format() == 'quote' ) :
						/**
						 * Post without a thumbnail. Show Quote on top of solid color.
						 */
						fluxus_quote();


					elseif ( get_post_format() == 'video' ) :

						/**
						 * Post type is video, show video in place of the thumbnail image.
						 */
						fluxus_video();


					elseif ( get_post_format() == 'link' ) :

						/**
						 * Show big link.
						 */
						fluxus_link();


					endif;

					/** ?></div>
						* it is important not to leave whitespace since we
						* are using :empty selector to remove margin in CSS.
						*/
					?></div>
				<h1 class="entry-title">
					<?php the_title(); ?>
				</h1>
				<div class="entry-meta mb-1 mb-sm-2">
					<?php fluxus_posted_by(); ?>
					<div class="slash mx-mini"></div>
					<?php fluxus_posted_on(); ?>
					<?php if (get_comments_number()) : ?>
						<div class="slash mx-mini"></div>
						<?php fluxus_comment_count(); ?>
					<?php endif; ?>
				</div>

			</header>
		<?php

		endif;

		?>
		<div class="entry-content">
			<?php

			the_content();
			edit_post_link( __( 'Edit', 'fluxus' ), '<span class="edit-link">', '</span>' );

			?>
		</div>
		<div class="entry-navigation">
			<?php

			fluxus_post_nav();
			the_fluxus_tags( __( 'tagged with', 'fluxus' ) );

			?>
		</div>
	</div>
</article>

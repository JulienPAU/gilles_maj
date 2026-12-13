<?php
/**
 * Affichage d'une galerie privée : pleine largeur, centrée.
 * Tant que le mot de passe n'est pas saisi : un titre générique et le formulaire,
 * aucune photo ni le vrai titre (souvent le nom du client).
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div id="main" class="site">
	<div id="content" class="site-content">
		<?php while ( have_posts() ) : the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'gbgp-page gbgp-galerie' ); ?>>
				<?php if ( post_password_required() ) : ?>
					<div class="gbgp-card">
						<h1 class="gbgp-title">Galerie privée</h1>
						<?php echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput -- formulaire généré par WordPress (filtre the_password_form). ?>
					</div>
				<?php else :
					$photos   = gbgp_photo_ids( get_the_ID() );
					$cover_id = $photos ? $photos[0] : get_post_thumbnail_id(); // La première photo sert de couverture.
					$cover    = $cover_id ? wp_get_attachment_image_src( $cover_id, defined( 'FLUXUS_HD_IMAGE_SIZE' ) ? FLUXUS_HD_IMAGE_SIZE : 'large' ) : null;
					?>
					<header class="entry-header gbgp-header">
						<?php if ( $cover ) : ?>
							<div class="featured-media">
								<div class="post-image">
									<img src="<?php echo esc_url( $cover[0] ); ?>" width="<?php echo esc_attr( $cover[1] ); ?>" height="<?php echo esc_attr( $cover[2] ); ?>" alt="">
									<div class="post-image__cover">
										<h1><?php the_title(); ?></h1>
									</div>
								</div>
							</div>
						<?php else : ?>
							<h1 class="gbgp-title"><?php the_title(); ?></h1>
						<?php endif; ?>
					</header>

					<?php if ( $photos ) : ?>
						<ul class="gbgp-grid">
							<?php foreach ( $photos as $id ) : ?>
								<li>
									<a href="<?php echo esc_url( wp_get_attachment_image_url( $id, 'full' ) ); ?>" target="_blank" rel="noopener">
										<?php echo wp_get_attachment_image( $id, 'large', false, array( 'loading' => 'lazy', 'sizes' => '(max-width: 600px) 100vw, 33vw' ) ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<div class="gbgp-legacy"><?php the_content(); ?></div>
					<?php endif; ?>

					<?php echo gbgp_download_box( get_post() ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction. ?>

					<?php edit_post_link( 'Modifier la galerie', '<p class="gbgp-edit">', '</p>' ); ?>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
	</div>
</div>
<?php
get_footer();

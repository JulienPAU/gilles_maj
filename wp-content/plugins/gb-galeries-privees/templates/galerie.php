<?php
/**
 * Affichage d'une galerie privée, sur le modèle des pages Fluxus en pleine largeur.
 * Tant que le mot de passe n'est pas saisi : le titre et le formulaire seulement,
 * sans la photo de couverture.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div id="main" class="site">
	<div id="content" class="site-content">
		<div class="fluid-width-container">
			<?php while ( have_posts() ) : the_post(); ?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'full-width gbgp-galerie' ); ?>>
					<header class="entry-header">
						<?php
						$locked = post_password_required();
						$cover  = ! $locked && has_post_thumbnail() ? wp_get_attachment_image_src( get_post_thumbnail_id(), defined( 'FLUXUS_HD_IMAGE_SIZE' ) ? FLUXUS_HD_IMAGE_SIZE : 'large' ) : null;

						if ( $cover ) :
							?>
							<div class="featured-media">
								<div class="post-image">
									<img src="<?php echo esc_url( $cover[0] ); ?>" width="<?php echo esc_attr( $cover[1] ); ?>" height="<?php echo esc_attr( $cover[2] ); ?>" alt="">
									<div class="post-image__cover">
										<h1><?php the_title(); ?></h1>
									</div>
								</div>
							</div>
						<?php else : ?>
							<h1 class="page-title"><?php echo $locked ? 'Galerie privée' : esc_html( get_the_title() ); ?></h1>
						<?php endif; ?>
					</header>
					<div class="entry-content">
						<?php
						// Protégée : the_content() affiche le formulaire de mot de passe.
						the_content();
						edit_post_link( 'Modifier', '<span class="edit-link">', '</span>' );
						?>
					</div>
				</article>
			<?php endwhile; ?>
		</div>
	</div>
</div>
<?php
get_footer();

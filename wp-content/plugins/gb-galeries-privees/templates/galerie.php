<?php
/**
 * Affichage d'une galerie privée.
 * Tant que le mot de passe n'est pas saisi : un titre générique et le formulaire,
 * aucune photo ni le vrai titre (souvent le nom du client).
 * Ensuite : titre + bouton ZIP, puis la photo en grand à gauche et les miniatures à droite,
 * sur toute la largeur et sans défilement de la page.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div id="main" class="site">
	<div id="content" class="site-content">
		<?php while ( have_posts() ) : the_post(); ?>
			<?php if ( post_password_required() ) : ?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'gbgp-page gbgp-galerie' ); ?>>
					<div class="gbgp-card">
						<h1 class="gbgp-title">Galerie privée</h1>
						<?php echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput -- formulaire généré par WordPress (filtre the_password_form). ?>
					</div>
				</article>
			<?php else :
				$photos = gbgp_photo_ids( get_the_ID() );
				$big    = has_image_size( 'fluxus-max' ) ? 'fluxus-max' : 'large';
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'gbgp-galerie gbgp-galerie--open' ); ?>>
					<header class="gbgp-bar">
						<div class="gbgp-bar__text">
							<p class="gbgp-bar__kicker">Galerie privée</p>
							<h1 class="gbgp-bar__title"><?php the_title(); ?></h1>
							<p class="gbgp-bar__meta">
								<?php if ( $photos ) : ?>
									<?php echo count( $photos ); ?> photo<?php echo count( $photos ) > 1 ? 's' : ''; ?> ·
								<?php endif; ?>
								disponible jusqu’au <?php echo esc_html( date_i18n( 'j F Y', strtotime( gbgp_expire_date( get_the_ID() ) ) ) ); ?>
							</p>
						</div>
						<?php echo gbgp_download_box( get_post() ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction. ?>
					</header>

					<?php if ( $photos ) :
						$first = wp_get_attachment_image_src( $photos[0], $big );
						?>
						<div class="gbgp-viewer" data-gbgp-viewer>
							<figure class="gbgp-stage">
								<img class="gbgp-stage__img" src="<?php echo esc_url( $first[0] ); ?>" width="<?php echo (int) $first[1]; ?>" height="<?php echo (int) $first[2]; ?>" alt="">
								<?php if ( count( $photos ) > 1 ) : ?>
									<button type="button" class="gbgp-nav gbgp-nav--prev" aria-label="Photo précédente">‹</button>
									<button type="button" class="gbgp-nav gbgp-nav--next" aria-label="Photo suivante">›</button>
								<?php endif; ?>
								<figcaption class="gbgp-stage__count"><span>1</span> / <?php echo count( $photos ); ?></figcaption>
							</figure>
							<ul class="gbgp-thumbs">
								<?php foreach ( $photos as $i => $id ) :
									$src = wp_get_attachment_image_src( $id, $big );
									?>
									<li>
										<a href="<?php echo esc_url( $src[0] ); ?>" data-w="<?php echo (int) $src[1]; ?>" data-h="<?php echo (int) $src[2]; ?>"<?php echo 0 === $i ? ' class="is-active" aria-current="true"' : ''; ?> target="_blank" rel="noopener">
											<?php echo wp_get_attachment_image( $id, 'medium', false, array( 'loading' => $i < 12 ? 'eager' : 'lazy', 'alt' => 'Photo ' . ( $i + 1 ) ) ); ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php else : ?>
						<div class="gbgp-legacy"><?php the_content(); ?></div>
					<?php endif; ?>

					<?php edit_post_link( 'Modifier la galerie', '<p class="gbgp-edit">', '</p>' ); ?>
				</article>
			<?php endif; ?>
		<?php endwhile; ?>
	</div>
</div>
<?php
get_footer();

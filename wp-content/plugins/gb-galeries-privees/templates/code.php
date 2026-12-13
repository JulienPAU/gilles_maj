<?php
/**
 * Page « Galerie privée » : le client saisit son code. Pleine largeur, formulaire centré.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div id="main" class="site">
	<div id="content" class="site-content">
		<?php while ( have_posts() ) : the_post(); ?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'gbgp-page' ); ?>>
				<div class="gbgp-card">
					<h1 class="gbgp-title"><?php the_title(); ?></h1>
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	</div>
</div>
<?php
get_footer();

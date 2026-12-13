<?php
/**
 * Plugin Name: Habillage Gilles Brayé
 * Description: Retouches de l'accueil et du menu : accroche permanente sur le diaporama, étiquette des diapositives en haut à gauche avec un badge de thème (Photographie, Graphisme, Illustration), menu plus visible (Galerie privée et Contact en boutons).
 * Version: 1.1.0
 * Requires PHP: 7.4
 * Author: Julien Paulus
 */

defined( 'ABSPATH' ) || exit;

/** Textes de l'accroche (repris de la page « Qui suis-je ? »). */
function gbh_pitch() {
	return apply_filters( 'gbh_pitch', array(
		'title' => 'Photographe, graphiste et illustrateur',
		'text'  => 'Spécialisé dans la création de visuels destinés à la promotion.',
	) );
}

/** « photographie », « graphisme » ou « illustration » d'après l'adresse vers laquelle pointe une diapositive. */
function gbh_slide_kind( $url ) {
	$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
	if ( preg_match( '#/portfolios/(graphisme|illustration)(/|$)#i', $path, $m ) ) {
		return strtolower( $m[1] );
	}
	if ( false !== strpos( $path, '/portfolios/' ) ) {
		return 'photographie';
	}
	return '';
}

/** Badge du thème au-dessus de l'étiquette de chaque diapositive, en haut à gauche (le texte du badge est ajouté en CSS). */
add_filter( 'fluxus_slider_slide_content_attributes', function ( $attrs, $slide ) {
	$kind = gbh_slide_kind( isset( $slide['url'] ) ? $slide['url'] : '' );
	if ( $kind ) {
		$attrs['class'][] = 'gbh-kind gbh-kind--' . $kind;
	}
	return $attrs;
}, 10, 2 );

/** Menu : « Galerie privée » et « Contact » repérés par leur page, pas par un identifiant propre à la base. */
add_filter( 'nav_menu_css_class', function ( $classes, $item ) {
	if ( 'page' === $item->object ) {
		$slug = get_post_field( 'post_name', (int) $item->object_id );
		if ( 'galerie-privee' === $slug ) {
			$classes[] = 'gbh-nav-private';
		} elseif ( 'contact' === $slug ) {
			$classes[] = 'gbh-nav-contact';
		}
	}
	return $classes;
}, 10, 2 );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'gb-habillage', plugins_url( 'assets/habillage.css', __FILE__ ), array(), '1.1.3' );
}, 20 );

/** Accroche : sur la page d'accueil (diaporama Fluxus), placée dans le diaporama par un court script. */
add_action( 'wp_footer', function () {
	if ( ! is_front_page() || 'template-full-page-slider.php' !== get_page_template_slug( get_queried_object_id() ) ) {
		return;
	}
	$pitch = gbh_pitch();
	$photo = get_term_by( 'slug', 'photographie', 'fluxus-project-type' );
	$graph = get_term_by( 'slug', 'graphisme', 'fluxus-project-type' );
	?>
	<div class="gbh-pitch" hidden>
		<p class="gbh-pitch__title"><?php echo esc_html( $pitch['title'] ); ?></p>
		<p class="gbh-pitch__text"><?php echo esc_html( $pitch['text'] ); ?></p>
		<p class="gbh-pitch__tags">
			<?php if ( $photo ) : ?><a href="<?php echo esc_url( get_term_link( $photo ) ); ?>">Photographie</a><?php endif; ?>
			<?php if ( $graph ) : ?><a href="<?php echo esc_url( get_term_link( $graph ) ); ?>">Graphisme</a><?php endif; ?>
		</p>
	</div>
	<script>
	( function () {
		var pitch = document.querySelector( '.gbh-pitch' );
		var slider = document.querySelector( '.js-slider' );
		if ( pitch && slider ) {
			slider.appendChild( pitch );
			pitch.hidden = false;
		}
	}() );
	</script>
	<?php
} );

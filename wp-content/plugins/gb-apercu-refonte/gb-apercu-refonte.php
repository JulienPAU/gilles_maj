<?php
/**
 * Plugin Name: Aperçu de la refonte
 * Description: Montre la maquette de la future version du site, depuis le menu de l'administration. Réservé aux administrateurs ; n'applique rien au site (thème, réglages et contenus inchangés).
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Author: Julien Paulus
 */

defined( 'ABSPATH' ) || exit;

const GBAR_ADRESSE = 'apercu-refonte';  // gillesbraye.fr/apercu-refonte/
const GBAR_DROIT   = 'manage_options';  // administrateurs seulement

/** Fichiers de la démo qui peuvent être servis, et leur type. */
function gbar_fichiers() {
	return array(
		'accueil.html'     => 'text/html',
		'categorie.html'   => 'text/html',
		'projet.html'      => 'text/html',
		'apropos.html'     => 'text/html',
		'contact.html'     => 'text/html',
		'assets/base.css'  => 'text/css',
		'assets/proto.js'  => 'application/javascript',
		'assets/data.js'   => 'application/javascript',
	);
}

/**
 * Sert la démo sous /apercu-refonte/ à un administrateur connecté.
 * Pour tout autre visiteur, on ne fait rien : WordPress répond par sa page introuvable.
 */
add_action( 'init', 'gbar_servir', 1 );
function gbar_servir() {
	$chemin = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	$base   = wp_parse_url( home_url( '/' . GBAR_ADRESSE . '/' ), PHP_URL_PATH );
	if ( ! is_string( $chemin ) || 0 !== strpos( $chemin, $base ) || ! current_user_can( GBAR_DROIT ) ) {
		return;
	}

	$fichier  = substr( $chemin, strlen( $base ) );
	$fichier  = '' === $fichier ? 'accueil.html' : $fichier;
	$fichiers = gbar_fichiers();
	if ( ! isset( $fichiers[ $fichier ] ) ) {
		return; // inconnu : page introuvable de WordPress
	}

	nocache_headers();
	header( 'Content-Type: ' . $fichiers[ $fichier ] . '; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	readfile( __DIR__ . '/demo/' . $fichier );
	exit;
}

/** Entrée « Aperçu refonte » dans le menu de l'administration. */
add_action( 'admin_menu', 'gbar_menu' );
function gbar_menu() {
	add_menu_page( 'Aperçu de la refonte', 'Aperçu refonte', GBAR_DROIT, 'gb-apercu-refonte', 'gbar_page', 'dashicons-visibility', 3 );
}

function gbar_page() {
	$url = home_url( '/' . GBAR_ADRESSE . '/' );
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline">Aperçu de la refonte</h1>
		<a class="page-title-action" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener">Ouvrir en plein écran</a>
		<p>Maquette de la future version du site, à parcourir comme un visiteur. C'est un aperçu : votre site actuel n'est pas modifié et le formulaire n'envoie rien.</p>
		<iframe src="<?php echo esc_url( $url ); ?>" title="Aperçu de la refonte" style="display:block;width:100%;height:calc(100vh - 220px);min-height:480px;border:1px solid #c3c4c7;border-radius:4px;background:#fff"></iframe>
	</div>
	<?php
}

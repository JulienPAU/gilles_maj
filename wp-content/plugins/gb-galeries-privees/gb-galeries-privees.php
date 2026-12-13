<?php
/**
 * Plugin Name: Galeries privées
 * Description: Galeries clients protégées par code et mot de passe, avec lien de téléchargement du ZIP HD (HiDrive) et date d'expiration.
 * Version: 1.2.0
 * Requires PHP: 7.4
 * Author: Julien Paulus
 * Text Domain: gb-galeries-privees
 */

defined( 'ABSPATH' ) || exit;

const GBGP_TYPE        = 'galerie_privee';
const GBGP_CODE_CHARS  = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // Sans 0/O, 1/I/L : lisible au téléphone.
const GBGP_CODE_LENGTH = 8;
const GBGP_MAX_FAILS   = 5;                // Tentatives ratées (mot de passe ou code) avant blocage...
const GBGP_LOCK_TIME   = 15 * MINUTE_IN_SECONDS; // ...pendant 15 minutes après le dernier échec.
const GBGP_META_ZIP    = '_gbgp_zip_url';
const GBGP_META_EXPIRE = '_gbgp_expire';   // Date Y-m-d, dernier jour de disponibilité.
const GBGP_META_PHOTOS = '_gbgp_photos';   // Identifiants des photos, dans l'ordre d'affichage.
const GBGP_META_EMAILS = '_gbgp_emails';   // Adresse(s) du client, séparées par des virgules.
const GBGP_META_SENT   = '_gbgp_sent';     // Envois de l'e-mail : liste de array( 'time' => …, 'to' => … ).
const GBGP_PASS_CHARS  = 'abcdefghjkmnpqrstuvwxyz23456789'; // Sans o/0, i/l/1.

/* -------------------------------------------------------------------------
 * Type de contenu
 * ---------------------------------------------------------------------- */

add_action( 'init', 'gbgp_register_type' );
function gbgp_register_type() {
	register_post_type( GBGP_TYPE, array(
		'labels'              => array(
			'name'               => 'Galeries privées',
			'singular_name'      => 'Galerie privée',
			'add_new'            => 'Ajouter',
			'add_new_item'       => 'Ajouter une galerie privée',
			'edit_item'          => 'Modifier la galerie privée',
			'new_item'           => 'Nouvelle galerie privée',
			'view_item'          => 'Voir la galerie',
			'search_items'       => 'Rechercher une galerie',
			'not_found'          => 'Aucune galerie privée',
			'not_found_in_trash' => 'Aucune galerie privée dans la corbeille',
			'all_items'          => 'Toutes les galeries',
		),
		'public'              => true,  // Nécessaire pour afficher la galerie à son adresse...
		'exclude_from_search' => true,  // ...mais jamais dans la recherche,
		'has_archive'         => false, // ni dans une liste,
		'show_in_nav_menus'   => false, // ni proposée dans les menus.
		'show_in_rest'        => false, // Pas d'API publique ni d'éditeur de blocs : un titre et des photos suffisent.
		'menu_icon'           => 'dashicons-lock',
		'menu_position'       => 21,
		'supports'            => array( 'title' ),
		'rewrite'             => array( 'slug' => 'galerie', 'with_front' => false ),
	) );
}

/* -------------------------------------------------------------------------
 * Code d'accès (= identifiant de l'adresse) et mot de passe obligatoires
 * ---------------------------------------------------------------------- */

function gbgp_random_string( $length, $chars ) {
	$out = '';
	for ( $i = 0; $i < $length; $i++ ) {
		$out .= $chars[ random_int( 0, strlen( $chars ) - 1 ) ];
	}
	return $out;
}

/** Un mot de passe propre à chaque galerie : 10 caractères tirés au hasard (générateur cryptographique). */
function gbgp_new_password() {
	return gbgp_random_string( 10, GBGP_PASS_CHARS );
}

/** Le code tapé par le client : sans espaces ni tirets, en majuscules. */
function gbgp_normalize_code( $code ) {
	return strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $code ) );
}

/** Affichage lisible : K7M2-XQ9P. */
function gbgp_format_code( $slug ) {
	$code = strtoupper( $slug );
	return substr( $code, 0, 4 ) . '-' . substr( $code, 4 );
}

function gbgp_is_code_slug( $slug ) {
	return (bool) preg_match( '/^[a-z0-9]{' . GBGP_CODE_LENGTH . '}$/', (string) $slug );
}

/**
 * À chaque enregistrement : l'adresse de la galerie est toujours son code aléatoire
 * (jamais dérivée du titre, donc impossible à deviner), et une galerie publiée a
 * toujours un mot de passe (généré s'il est vide).
 */
add_filter( 'wp_insert_post_data', 'gbgp_enforce_code_and_password', 10, 2 );
function gbgp_enforce_code_and_password( $data, $postarr ) {
	if ( GBGP_TYPE !== $data['post_type'] || 'auto-draft' === $data['post_status'] ) {
		return $data;
	}

	$current = empty( $postarr['ID'] ) ? '' : get_post_field( 'post_name', $postarr['ID'] );
	if ( gbgp_is_code_slug( $current ) ) {
		$data['post_name'] = $current; // Le code ne change jamais une fois attribué.
	} else {
		do {
			$code = strtolower( gbgp_random_string( GBGP_CODE_LENGTH, GBGP_CODE_CHARS ) );
		} while ( get_page_by_path( $code, OBJECT, GBGP_TYPE ) );
		$data['post_name'] = $code;
	}

	// Le champ « Mot de passe » de la boîte Livraison fait foi.
	if ( isset( $postarr['gbgp_password'], $postarr['gbgp_nonce'] ) && wp_verify_nonce( sanitize_key( $postarr['gbgp_nonce'] ), 'gbgp_save' ) ) {
		$data['post_password'] = substr( sanitize_text_field( wp_unslash( $postarr['gbgp_password'] ) ), 0, 255 );
	}
	if ( in_array( $data['post_status'], array( 'publish', 'future' ), true ) && '' === trim( $data['post_password'] ) ) {
		$data['post_password'] = gbgp_new_password();
	}

	return $data;
}

/* -------------------------------------------------------------------------
 * Champs « Livraison » dans l'administration
 * ---------------------------------------------------------------------- */

/** Écran d'édition classique : un titre, des photos, la boîte Livraison. Rien d'autre à remplir. */
add_filter( 'use_block_editor_for_post_type', function ( $use, $type ) {
	return GBGP_TYPE === $type ? false : $use;
}, 10, 2 );

add_action( 'add_meta_boxes_' . GBGP_TYPE, function () {
	add_meta_box( 'gbgp_photos', 'Photos', 'gbgp_render_photos_box', GBGP_TYPE, 'normal', 'high' );
	add_meta_box( 'gbgp_livraison', 'Livraison', 'gbgp_render_meta_box', GBGP_TYPE, 'normal', 'high' );
} );

/** Identifiants des photos de la galerie, dans l'ordre choisi (la première sert de couverture). */
function gbgp_photo_ids( $post_id ) {
	$ids = get_post_meta( $post_id, GBGP_META_PHOTOS, true );
	return is_array( $ids ) ? array_values( array_filter( array_map( 'intval', $ids ), 'wp_attachment_is_image' ) ) : array();
}

function gbgp_expire_date( $post_id ) {
	$date = get_post_meta( $post_id, GBGP_META_EXPIRE, true );
	return $date ? $date : wp_date( 'Y-m-d', strtotime( '+6 months' ) );
}

function gbgp_email_template( $post ) {
	$expire = date_i18n( 'j F Y', strtotime( gbgp_expire_date( $post->ID ) ) );
	return "Bonjour,\n\n"
		. "Vos photos sont prêtes ! Vous pouvez les voir et les télécharger ici :\n"
		. get_permalink( $post ) . "\n\n"
		. 'Mot de passe : ' . $post->post_password . "\n"
		. '(Vous pouvez aussi passer par le menu « Galerie privée » du site avec le code ' . gbgp_format_code( $post->post_name ) . ".)\n\n"
		. "Le bouton « Télécharger toutes les photos (ZIP) » permet de les récupérer en haute définition.\n"
		. 'La galerie reste disponible jusqu’au ' . $expire . " : pensez à télécharger vos photos d’ici là.\n\n"
		. "À bientôt,\nGilles Brayé";
}

function gbgp_render_photos_box( $post ) {
	$ids = gbgp_photo_ids( $post->ID );
	?>
	<p class="description">Cliquez sur « Ajouter des photos », puis glissez vos fichiers dans la fenêtre (ou choisissez-les dans la médiathèque) et validez. Faites glisser les vignettes pour changer l’ordre : la première s’affiche en premier. Conseillé : une sélection d’environ 40 photos au maximum en taille web (le ZIP contient tout).</p>
	<ul id="gbgp-photos-list" class="gbgp-admin-photos">
		<?php foreach ( $ids as $id ) : ?>
			<li data-id="<?php echo (int) $id; ?>"><?php echo wp_get_attachment_image( $id, 'thumbnail' ); ?><button type="button" class="gbgp-remove" aria-label="Retirer cette photo">×</button></li>
		<?php endforeach; ?>
	</ul>
	<input type="hidden" id="gbgp-photos" name="gbgp_photos" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
	<p>
		<button type="button" class="button button-primary button-large" id="gbgp-add-photos">Ajouter des photos</button>
		<span id="gbgp-photos-count" class="description"></span>
	</p>
	<?php
}

function gbgp_render_meta_box( $post ) {
	wp_nonce_field( 'gbgp_save', 'gbgp_nonce' );
	echo '<input type="hidden" id="gbgp-send-now" name="gbgp_send_now" value="">';
	$zip      = get_post_meta( $post->ID, GBGP_META_ZIP, true );
	$expire   = gbgp_expire_date( $post->ID );
	$password = '' !== $post->post_password ? $post->post_password : gbgp_new_password();
	$has_code = gbgp_is_code_slug( $post->post_name );
	?>
	<p>
		<label for="gbgp_zip"><strong>Lien du ZIP HiDrive</strong></label><br>
		<input type="url" id="gbgp_zip" name="gbgp_zip" value="<?php echo esc_attr( $zip ); ?>" class="widefat" placeholder="https://my.hidrive.com/share/…">
		<span class="description">Dans HiDrive : clic droit sur le ZIP → « Partager » → copier le lien de partage, puis le coller ici. Il devient le bouton « Télécharger toutes les photos (ZIP) » de la galerie.</span>
	</p>
	<p>
		<label for="gbgp_emails"><strong>E-mail du client</strong></label><br>
		<input type="text" id="gbgp_emails" name="gbgp_emails" value="<?php echo esc_attr( get_post_meta( $post->ID, GBGP_META_EMAILS, true ) ); ?>" class="widefat" placeholder="client@exemple.fr" autocomplete="off" spellcheck="false">
		<span class="description">Plusieurs adresses possibles, séparées par des virgules. Chacun reçoit son propre e-mail.</span>
	</p>
	<p>
		<label for="gbgp_password"><strong>Mot de passe du client</strong></label><br>
		<input type="text" id="gbgp_password" name="gbgp_password" value="<?php echo esc_attr( $password ); ?>" autocomplete="off" spellcheck="false" style="font-family:monospace;width:16em">
		<button type="button" class="button" id="gbgp-new-password">Générer un autre</button><br>
		<span class="description">Généré automatiquement, différent pour chaque galerie. Vous pouvez le remplacer par le vôtre.</span>
	</p>
	<p>
		<label for="gbgp_expire"><strong>Disponible jusqu’au</strong></label><br>
		<input type="date" id="gbgp_expire" name="gbgp_expire" value="<?php echo esc_attr( $expire ); ?>">
		<span class="description">Après cette date, la galerie n’est plus accessible et repasse en brouillon.</span>
	</p>
	<?php if ( $has_code && 'publish' === $post->post_status ) : ?>
		<hr>
		<p>
			<strong>Code :</strong> <code style="font-size:1.2em"><?php echo esc_html( gbgp_format_code( $post->post_name ) ); ?></code><br>
			<strong>Adresse :</strong> <a href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_permalink( $post ) ); ?></a>
		</p>
		<p>
			<label for="gbgp_email"><strong>E-mail envoyé au client</strong></label>
			<textarea id="gbgp_email" class="widefat" rows="14" readonly><?php echo esc_textarea( gbgp_email_template( $post ) ); ?></textarea>
		</p>
		<p class="gbgp-send">
			<button type="submit" name="gbgp_send" value="1" class="button button-primary" id="gbgp-send">Envoyer l’e-mail au client</button>
			<button type="button" class="button" onclick="navigator.clipboard.writeText(document.getElementById('gbgp_email').value).then(()=>{this.textContent='Copié !'})">Copier l’e-mail</button>
		</p>
		<?php
		$sent = get_post_meta( $post->ID, GBGP_META_SENT, true );
		if ( is_array( $sent ) && $sent ) :
			$last = end( $sent );
			?>
			<p class="description">Dernier envoi : le <?php echo esc_html( wp_date( 'j F Y à H\hi', $last['time'] ) ); ?> à <?php echo esc_html( $last['to'] ); ?><?php echo count( $sent ) > 1 ? ' (' . (int) count( $sent ) . ' envois au total)' : ''; ?>.</p>
		<?php else : ?>
			<p class="description">L’e-mail n’a pas encore été envoyé.</p>
		<?php endif; ?>
	<?php else : ?>
		<p class="description">En cliquant sur « Publier », vous pourrez envoyer tout de suite l’e-mail au client. Ensuite, le code de la galerie, l’e-mail et un bouton pour l’envoyer (ou le renvoyer) apparaissent ici.</p>
	<?php endif;
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || GBGP_TYPE !== $screen->post_type ) {
		return;
	}
	wp_enqueue_media( array( 'post' => get_the_ID() ) ); // Les photos téléversées ici sont rattachées à la galerie.
	wp_enqueue_script( 'gb-galeries-privees-admin', plugins_url( 'assets/admin.js', __FILE__ ), array( 'jquery', 'jquery-ui-sortable' ), '1.2.0', true );
	wp_enqueue_style( 'gb-galeries-privees-admin', plugins_url( 'assets/admin.css', __FILE__ ), array(), '1.2.0' );
} );

add_action( 'save_post_' . GBGP_TYPE, 'gbgp_save_meta_box' );
function gbgp_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['gbgp_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['gbgp_nonce'] ), 'gbgp_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$zip = isset( $_POST['gbgp_zip'] ) ? esc_url_raw( wp_unslash( $_POST['gbgp_zip'] ), array( 'https' ) ) : '';
	update_post_meta( $post_id, GBGP_META_ZIP, $zip );

	$expire = isset( $_POST['gbgp_expire'] ) ? sanitize_text_field( wp_unslash( $_POST['gbgp_expire'] ) ) : '';
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $expire ) ) {
		update_post_meta( $post_id, GBGP_META_EXPIRE, $expire );
	}

	$emails = isset( $_POST['gbgp_emails'] ) ? gbgp_clean_emails( wp_unslash( $_POST['gbgp_emails'] ) ) : array();
	update_post_meta( $post_id, GBGP_META_EMAILS, implode( ', ', $emails ) );

	$raw = isset( $_POST['gbgp_photos'] ) ? sanitize_text_field( wp_unslash( $_POST['gbgp_photos'] ) ) : '';
	$ids = array_values( array_unique( array_filter( array_map( 'intval', explode( ',', $raw ) ), 'wp_attachment_is_image' ) ) );
	update_post_meta( $post_id, GBGP_META_PHOTOS, $ids );

	// Une photo choisie dans la médiathèque sans être rattachée à un contenu est rattachée
	// à la galerie : elle profite alors des protections (API, page de pièce jointe).
	foreach ( $ids as $id ) {
		if ( 0 === (int) get_post_field( 'post_parent', $id ) ) {
			wp_update_post( array( 'ID' => $id, 'post_parent' => $post_id ) );
		}
	}

	if ( ! empty( $_POST['gbgp_send'] ) || ! empty( $_POST['gbgp_send_now'] ) ) {
		$GLOBALS['gbgp_mail_result'] = gbgp_send_email( $post_id );
	}
}

/** Garde les adresses valides d'une liste tapée à la main (virgules, points-virgules ou espaces). */
function gbgp_clean_emails( $raw ) {
	$out = array();
	foreach ( preg_split( '/[\s,;]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY ) as $email ) {
		$email = sanitize_email( $email );
		if ( is_email( $email ) ) {
			$out[] = strtolower( $email );
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * Envoie l'e-mail de livraison à chaque adresse du client (un e-mail chacun).
 * Expéditeur : « Gilles Brayé » avec l'adresse d'envoi du site (wordpress@domaine, comme le
 * formulaire de contact) ; les réponses vont à l'e-mail d'administration du site.
 *
 * @return string sent | failed | noemail | notpublished
 */
function gbgp_send_email( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'publish' !== $post->post_status || ! gbgp_is_code_slug( $post->post_name ) ) {
		return 'notpublished';
	}
	$emails = gbgp_clean_emails( get_post_meta( $post_id, GBGP_META_EMAILS, true ) );
	if ( ! $emails ) {
		return 'noemail';
	}

	$host    = preg_replace( '/^www\./', '', (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
	$headers = array(
		'From: Gilles Brayé <wordpress@' . $host . '>',
		'Reply-To: Gilles Brayé <' . get_option( 'admin_email' ) . '>',
	);
	$subject = 'Vos photos : ' . wp_specialchars_decode( get_the_title( $post ), ENT_QUOTES );
	$body    = gbgp_email_template( $post );

	$sent = array();
	foreach ( $emails as $email ) {
		if ( wp_mail( $email, $subject, $body, $headers ) ) {
			$sent[] = $email;
		}
	}
	if ( ! $sent ) {
		return 'failed';
	}

	$log   = get_post_meta( $post_id, GBGP_META_SENT, true );
	$log   = is_array( $log ) ? $log : array();
	$log[] = array( 'time' => time(), 'to' => implode( ', ', $sent ) );
	update_post_meta( $post_id, GBGP_META_SENT, $log );
	return count( $sent ) === count( $emails ) ? 'sent' : 'partial';
}

/** Après l'enregistrement : message « e-mail envoyé » (ou l'erreur) en haut de l'écran. */
add_filter( 'redirect_post_location', function ( $location ) {
	return empty( $GLOBALS['gbgp_mail_result'] ) ? $location : add_query_arg( 'gbgp_mail', $GLOBALS['gbgp_mail_result'], $location );
} );

add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! $screen || GBGP_TYPE !== $screen->post_type || empty( $_GET['gbgp_mail'] ) ) {
		return;
	}
	$messages = array(
		'sent'         => array( 'success', 'L’e-mail a été envoyé au client.' ),
		'partial'      => array( 'warning', 'L’e-mail n’a pas pu être envoyé à toutes les adresses : voir « Dernier envoi » dans la boîte Livraison.' ),
		'failed'       => array( 'error', 'L’e-mail n’a pas pu être envoyé. Réessayez plus tard, ou copiez-le et envoyez-le depuis votre messagerie.' ),
		'noemail'      => array( 'warning', 'Aucun e-mail envoyé : renseignez l’e-mail du client dans la boîte Livraison.' ),
		'notpublished' => array( 'warning', 'Aucun e-mail envoyé : la galerie doit d’abord être publiée.' ),
	);
	$key = sanitize_key( $_GET['gbgp_mail'] );
	if ( isset( $messages[ $key ] ) ) {
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $messages[ $key ][0] ), esc_html( $messages[ $key ][1] ) );
	}
} );

/** Colonnes Code et Expiration dans la liste des galeries. */
add_filter( 'manage_' . GBGP_TYPE . '_posts_columns', function ( $cols ) {
	$cols['gbgp_code']   = 'Code';
	$cols['gbgp_expire'] = 'Disponible jusqu’au';
	return $cols;
} );
add_action( 'manage_' . GBGP_TYPE . '_posts_custom_column', function ( $col, $post_id ) {
	if ( 'gbgp_code' === $col ) {
		$slug = get_post_field( 'post_name', $post_id );
		echo gbgp_is_code_slug( $slug ) ? '<code>' . esc_html( gbgp_format_code( $slug ) ) . '</code>' : '—';
	} elseif ( 'gbgp_expire' === $col ) {
		echo esc_html( date_i18n( 'j F Y', strtotime( gbgp_expire_date( $post_id ) ) ) );
	}
}, 10, 2 );

/* -------------------------------------------------------------------------
 * Expiration
 * ---------------------------------------------------------------------- */

function gbgp_is_expired( $post_id ) {
	return gbgp_expire_date( $post_id ) < wp_date( 'Y-m-d' );
}

/** Tous les jours : les galeries expirées repassent en brouillon. */
add_action( 'gbgp_daily_expire', 'gbgp_expire_galleries' );
function gbgp_expire_galleries() {
	$ids = get_posts( array(
		'post_type'      => GBGP_TYPE,
		'post_status'    => 'publish',
		'fields'         => 'ids',
		'posts_per_page' => -1,
		'meta_query'     => array(
			array( 'key' => GBGP_META_EXPIRE, 'value' => wp_date( 'Y-m-d' ), 'compare' => '<', 'type' => 'DATE' ),
		),
	) );
	foreach ( $ids as $id ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
	}
}

/* -------------------------------------------------------------------------
 * Limite de tentatives (mot de passe et code), par adresse IP
 * ---------------------------------------------------------------------- */

function gbgp_fail_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'inconnue';
	return 'gbgp_fail_' . md5( $ip );
}

function gbgp_fails() {
	$f = get_transient( gbgp_fail_key() );
	return is_array( $f ) ? $f : array( 'n' => 0, 'seen' => array() );
}

function gbgp_is_locked() {
	return gbgp_fails()['n'] >= GBGP_MAX_FAILS;
}

/** $attempt identifie la tentative, pour ne pas compter deux fois un simple rechargement de page. */
function gbgp_record_fail( $attempt ) {
	$f    = gbgp_fails();
	$hash = md5( (string) $attempt );
	if ( in_array( $hash, $f['seen'], true ) ) {
		return;
	}
	$f['n']++;
	$f['seen'] = array_slice( array_merge( $f['seen'], array( $hash ) ), -20 );
	set_transient( gbgp_fail_key(), $f, GBGP_LOCK_TIME );
}

function gbgp_locked_message() {
	return 'Trop de tentatives incorrectes. Pour votre sécurité, l’accès est bloqué pendant 15 minutes.';
}

/* -------------------------------------------------------------------------
 * Affichage de la galerie
 * ---------------------------------------------------------------------- */

add_action( 'template_redirect', 'gbgp_guard_gallery' );
function gbgp_guard_gallery() {
	// Les pages de pièce jointe des photos d'une galerie ne sont jamais publiques.
	if ( is_attachment() ) {
		$parent = get_post_parent( get_queried_object_id() );
		if ( $parent && GBGP_TYPE === $parent->post_type && ! current_user_can( 'edit_post', $parent->ID ) ) {
			gbgp_send_404();
		}
		return;
	}

	if ( ! is_singular( GBGP_TYPE ) ) {
		return;
	}

	$post = get_queried_object();
	nocache_headers();

	// Fluxus met la photo de couverture dans og:image (aperçu des liens partagés) :
	// aucune photo d'une galerie ne doit sortir sans le mot de passe.
	global $fluxus_theme;
	if ( isset( $fluxus_theme->options ) ) {
		$fluxus_theme->options['enable_meta_image']       = false;
		$fluxus_theme->options['enable_meta_description'] = false;
	}

	if ( gbgp_is_expired( $post->ID ) && ! current_user_can( 'edit_post', $post->ID ) ) {
		gbgp_send_404();
	}

	if ( ! post_password_required( $post ) ) {
		return;
	}

	if ( gbgp_is_locked() ) {
		wp_die( esc_html( gbgp_locked_message() ), 'Accès bloqué', array( 'response' => 429 ) );
	}

	// Un cookie de mot de passe présent mais faux = une tentative ratée (y compris
	// une tentative forgée sans passer par le formulaire).
	$cookie = 'wp-postpass_' . COOKIEHASH;
	if ( ! empty( $_COOKIE[ $cookie ] ) ) {
		gbgp_record_fail( $post->ID . '|' . sanitize_text_field( wp_unslash( $_COOKIE[ $cookie ] ) ) );
		if ( gbgp_is_locked() ) {
			wp_die( esc_html( gbgp_locked_message() ), 'Accès bloqué', array( 'response' => 429 ) );
		}
	}
}

function gbgp_send_404() {
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	include get_query_template( '404' );
	exit;
}

/** Le titre de la galerie (souvent le nom du client) n'apparaît qu'après le mot de passe. */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( is_singular( GBGP_TYPE ) && post_password_required( get_queried_object() ) ) {
		$parts['title'] = 'Galerie privée';
	}
	return $parts;
} );

/** Pas de « Protégé : » devant le titre : toutes les galeries le sont. */
add_filter( 'protected_title_format', function ( $format, $post ) {
	return GBGP_TYPE === get_post_type( $post ) ? '%s' : $format;
}, 10, 2 );

/** Modèles d'affichage : pleine largeur, centrés, sans barre latérale, date, auteur ni commentaires. */
add_filter( 'template_include', function ( $template ) {
	if ( is_singular( GBGP_TYPE ) ) {
		return __DIR__ . '/templates/galerie.php';
	}
	return gbgp_is_code_page() ? __DIR__ . '/templates/code.php' : $template;
} );

add_filter( 'the_password_form', 'gbgp_password_form', 10, 2 );
function gbgp_password_form( $output, $post = null ) {
	$post = get_post( $post );
	if ( ! $post || GBGP_TYPE !== $post->post_type ) {
		return $output;
	}
	$wrong = ! empty( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] );
	ob_start();
	?>
	<form action="<?php echo esc_url( site_url( 'wp-login.php?action=postpass', 'login_post' ) ); ?>" method="post" class="gbgp-form post-password-form">
		<p>Saisissez le mot de passe reçu par e-mail avec vos photos.</p>
		<?php if ( $wrong ) : ?>
			<p class="gbgp-error" role="alert">Mot de passe incorrect.</p>
		<?php endif; ?>
		<p class="gbgp-field">
			<label for="gbgp-pass-<?php echo (int) $post->ID; ?>" class="screen-reader-text">Mot de passe</label>
			<input name="post_password" id="gbgp-pass-<?php echo (int) $post->ID; ?>" type="password" placeholder="Mot de passe" autocomplete="off" required>
			<input type="submit" value="Ouvrir la galerie">
		</p>
	</form>
	<?php
	return ob_get_clean();
}

/** Bouton de téléchargement du ZIP, en haut de la galerie. */
function gbgp_download_box( $post ) {
	$zip    = get_post_meta( $post->ID, GBGP_META_ZIP, true );
	$expire = date_i18n( 'j F Y', strtotime( gbgp_expire_date( $post->ID ) ) );
	$box    = '<div class="gbgp-download">';
	if ( $zip ) {
		$box .= '<a class="gbgp-button gbgp-button--big" href="' . esc_url( $zip ) . '" target="_blank" rel="noopener nofollow"><svg class="gbgp-button__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M12 3v12m0 0-5-5m5 5 5-5M4 19h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Télécharger toutes les photos</span></a>';
		$box .= '<p>Fichier ZIP · haute définition</p>';
	} else {
		$box .= '<p>Le téléchargement des photos en haute définition sera bientôt disponible.</p>';
	}
	return $box . '</div>';
}

/** La page qui contient le champ « code » (créée à l'activation). */
function gbgp_is_code_page() {
	if ( ! is_page() ) {
		return false;
	}
	$page = get_queried_object();
	return $page && has_shortcode( $page->post_content, 'gb_code_galerie' );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular( GBGP_TYPE ) || gbgp_is_code_page() ) {
		wp_enqueue_style( 'gb-galeries-privees', plugins_url( 'assets/galeries-privees.css', __FILE__ ), array(), '1.3.0' );
	}
	if ( is_singular( GBGP_TYPE ) && ! post_password_required( get_queried_object() ) ) {
		wp_enqueue_script( 'gb-galeries-privees', plugins_url( 'assets/galerie.js', __FILE__ ), array(), '1.2.0', true );
	}
} );

/* -------------------------------------------------------------------------
 * Page « Galerie privée » : champ code → redirection vers la galerie
 * ---------------------------------------------------------------------- */

add_shortcode( 'gb_code_galerie', 'gbgp_code_form' );
function gbgp_code_form() {
	$error = isset( $_GET['gbgp'] ) ? sanitize_key( $_GET['gbgp'] ) : '';
	ob_start();
	?>
	<form method="post" class="gbgp-form">
		<?php wp_nonce_field( 'gbgp_code', 'gbgp_code_nonce' ); ?>
		<p>Saisissez le code reçu par e-mail avec vos photos.</p>
		<?php if ( 'locked' === $error ) : ?>
			<p class="gbgp-error" role="alert"><?php echo esc_html( gbgp_locked_message() ); ?></p>
		<?php elseif ( 'invalid' === $error ) : ?>
			<p class="gbgp-error" role="alert">Ce code ne correspond à aucune galerie disponible.</p>
		<?php endif; ?>
		<p class="gbgp-field">
			<label for="gbgp-code" class="screen-reader-text">Code de galerie</label>
			<input type="text" name="gbgp_code" id="gbgp-code" placeholder="K7M2-XQ9P" autocomplete="off" autocapitalize="characters" spellcheck="false" required>
			<input type="submit" value="Voir mes photos">
		</p>
	</form>
	<?php
	return ob_get_clean();
}

add_action( 'template_redirect', 'gbgp_handle_code_form' );
function gbgp_handle_code_form() {
	if ( empty( $_POST['gbgp_code'] ) || ! gbgp_is_code_page() ) {
		return;
	}
	$back = get_permalink( get_queried_object_id() );
	if ( ! isset( $_POST['gbgp_code_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['gbgp_code_nonce'] ), 'gbgp_code' ) ) {
		wp_safe_redirect( $back );
		exit;
	}
	if ( gbgp_is_locked() ) {
		wp_safe_redirect( add_query_arg( 'gbgp', 'locked', $back ) );
		exit;
	}

	$code = gbgp_normalize_code( wp_unslash( $_POST['gbgp_code'] ) );
	$post = strlen( $code ) === GBGP_CODE_LENGTH ? get_page_by_path( strtolower( $code ), OBJECT, GBGP_TYPE ) : null;

	if ( $post && 'publish' === $post->post_status && ! gbgp_is_expired( $post->ID ) ) {
		wp_safe_redirect( get_permalink( $post ) );
		exit;
	}

	gbgp_record_fail( 'code|' . $code . '|' . microtime() );
	wp_safe_redirect( add_query_arg( 'gbgp', gbgp_is_locked() ? 'locked' : 'invalid', $back ) );
	exit;
}

/* -------------------------------------------------------------------------
 * Discrétion : ni moteurs de recherche, ni sitemap, ni API publique
 * ---------------------------------------------------------------------- */

add_filter( 'wp_robots', function ( $robots ) {
	if ( is_singular( GBGP_TYPE ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
} );

add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	unset( $types[ GBGP_TYPE ] );
	return $types;
} );

/**
 * L'API REST listerait les titres et les codes des galeries, ainsi que leurs photos :
 * réservée aux personnes qui peuvent modifier le site.
 */
add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	if ( current_user_can( 'edit_posts' ) ) {
		return $result;
	}
	$route = $request->get_route();
	if ( 0 === strpos( $route, '/wp/v2/' . GBGP_TYPE ) ) {
		return new WP_Error( 'rest_forbidden', 'Accès refusé.', array( 'status' => 401 ) );
	}
	if ( preg_match( '#^/wp/v2/media/(\d+)#', $route, $m ) ) {
		$parent = get_post_parent( (int) $m[1] );
		if ( $parent && GBGP_TYPE === $parent->post_type ) {
			return new WP_Error( 'rest_post_invalid_id', 'Identifiant non valide.', array( 'status' => 404 ) );
		}
	}
	return $result;
}, 10, 3 );

add_filter( 'rest_attachment_query', function ( $args ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		$galleries = get_posts( array( 'post_type' => GBGP_TYPE, 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => -1 ) );
		if ( $galleries ) {
			$args['post_parent__not_in'] = $galleries;
			// WP_Query ignore post_parent__not_in quand un parent est demandé (?parent=…).
			if ( ! empty( $args['post_parent__in'] ) ) {
				$args['post_parent__in'] = array_values( array_diff( array_map( 'intval', (array) $args['post_parent__in'] ), $galleries ) );
				if ( ! $args['post_parent__in'] ) {
					$args['post__in'] = array( 0 ); // Ne rien renvoyer.
				}
			}
		}
	}
	return $args;
} );

/* -------------------------------------------------------------------------
 * Activation / désactivation
 * ---------------------------------------------------------------------- */

register_activation_hook( __FILE__, function () {
	gbgp_register_type();
	flush_rewrite_rules();

	if ( ! wp_next_scheduled( 'gbgp_daily_expire' ) ) {
		wp_schedule_event( strtotime( 'tomorrow 03:00' ), 'daily', 'gbgp_daily_expire' );
	}

	if ( ! get_page_by_path( 'galerie-privee' ) ) {
		wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Galerie privée',
			'post_name'    => 'galerie-privee',
			'post_content' => "<!-- wp:shortcode -->\n[gb_code_galerie]\n<!-- /wp:shortcode -->",
		) );
	}
} );

register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'gbgp_daily_expire' );
	flush_rewrite_rules();
} );

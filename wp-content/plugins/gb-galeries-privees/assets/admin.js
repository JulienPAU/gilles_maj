/* Galeries privées : choix des photos (médiathèque WordPress) et mot de passe. */
jQuery( function ( $ ) {
	var $list  = $( '#gbgp-photos-list' );
	var $input = $( '#gbgp-photos' );
	var frame;

	function sync() {
		var ids = $list.children().map( function () { return $( this ).data( 'id' ); } ).get();
		$input.val( ids.join( ',' ) );
		var text = ids.length ? ids.length + ' photo' + ( ids.length > 1 ? 's' : '' ) : 'Aucune photo pour l’instant.';
		if ( ids.length > 40 ) {
			text += ' : c’est beaucoup pour une sélection, le chargement sera plus long pour le client.';
		}
		$( '#gbgp-photos-count' ).text( text ).toggleClass( 'gbgp-warning', ids.length > 40 );
	}

	$list.sortable( { update: sync } );

	$list.on( 'click', '.gbgp-remove', function () {
		$( this ).parent().remove();
		sync();
	} );

	$( '#gbgp-add-photos' ).on( 'click', function () {
		if ( ! frame ) {
			frame = wp.media( {
				title: 'Ajouter des photos à la galerie',
				button: { text: 'Ajouter à la galerie' },
				library: { type: 'image' },
				multiple: 'add'
			} );
			frame.on( 'select', function () {
				var present = $input.val().split( ',' );
				frame.state().get( 'selection' ).each( function ( photo ) {
					var id = String( photo.id );
					if ( present.indexOf( id ) !== -1 ) {
						return;
					}
					var sizes = photo.get( 'sizes' ) || {};
					var thumb = ( sizes.thumbnail || sizes.medium || sizes.full || {} ).url || photo.get( 'url' );
					$( '<li>' ).attr( 'data-id', id ).data( 'id', id )
						.append( $( '<img>' ).attr( { src: thumb, alt: '' } ) )
						.append( '<button type="button" class="gbgp-remove" aria-label="Retirer cette photo">×</button>' )
						.appendTo( $list );
				} );
				frame.state().get( 'selection' ).reset();
				sync();
			} );
		}
		frame.open();
	} );

	$( '#gbgp-new-password' ).on( 'click', function () {
		var chars = 'abcdefghjkmnpqrstuvwxyz23456789', out = '', bytes = new Uint32Array( 10 );
		crypto.getRandomValues( bytes );
		for ( var i = 0; i < bytes.length; i++ ) {
			out += chars[ bytes[ i ] % chars.length ];
		}
		$( '#gbgp_password' ).val( out );
	} );

	// À la première publication : proposer d'envoyer tout de suite l'e-mail au client.
	$( '#publish' ).on( 'click', function () {
		var emails = $.trim( $( '#gbgp_emails' ).val() || '' );
		if ( 'publish' === $( '#original_post_status' ).val() || ! emails ) {
			return;
		}
		$( '#gbgp-send-now' ).val( window.confirm( 'Envoyer maintenant l’e-mail avec le lien et le mot de passe à :\n' + emails + ' ?\n\n« Annuler » publie la galerie sans envoyer l’e-mail (vous pourrez l’envoyer plus tard depuis la boîte Livraison).' ) ? '1' : '' );
	} );

	// Renvoi : demander confirmation, l'e-mail part tout de suite.
	$( '#gbgp-send' ).on( 'click', function ( e ) {
		var emails = $.trim( $( '#gbgp_emails' ).val() || '' );
		if ( ! emails ) {
			e.preventDefault();
			window.alert( 'Renseignez d’abord l’e-mail du client.' );
			$( '#gbgp_emails' ).trigger( 'focus' );
			return;
		}
		if ( ! window.confirm( 'Envoyer l’e-mail à :\n' + emails + ' ?' ) ) {
			e.preventDefault();
		}
	} );

	sync();
} );

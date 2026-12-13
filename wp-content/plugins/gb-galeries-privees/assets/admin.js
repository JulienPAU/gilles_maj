/* Galeries privées : choix des photos (médiathèque WordPress) et mot de passe. */
jQuery( function ( $ ) {
	var $list  = $( '#gbgp-photos-list' );
	var $input = $( '#gbgp-photos' );
	var frame;

	function sync() {
		var ids = $list.children().map( function () { return $( this ).data( 'id' ); } ).get();
		$input.val( ids.join( ',' ) );
		$( '#gbgp-photos-count' ).text( ids.length ? ids.length + ' photo' + ( ids.length > 1 ? 's' : '' ) : 'Aucune photo pour l’instant.' );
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

	sync();
} );

/* Galeries privées : visionneuse (miniatures, flèches, clavier, glisser du doigt). */
( function () {
	var viewer = document.querySelector( '[data-gbgp-viewer]' );
	if ( ! viewer ) {
		return;
	}
	var img    = viewer.querySelector( '.gbgp-stage__img' );
	var count  = viewer.querySelector( '.gbgp-stage__count span' );
	var links  = Array.prototype.slice.call( viewer.querySelectorAll( '.gbgp-thumbs a' ) );
	var thumbs = viewer.querySelector( '.gbgp-thumbs' );
	var current = 0;

	function preload( i ) {
		var link = links[ ( i + links.length ) % links.length ];
		if ( link && ! link.dataset.loaded ) {
			new Image().src = link.href;
			link.dataset.loaded = '1';
		}
	}

	function show( i ) {
		current = ( i + links.length ) % links.length;
		var link = links[ current ];
		img.src = link.href;
		img.width = link.dataset.w;
		img.height = link.dataset.h;
		count.textContent = current + 1;
		links.forEach( function ( l, n ) {
			l.classList.toggle( 'is-active', n === current );
			if ( n === current ) {
				l.setAttribute( 'aria-current', 'true' );
			} else {
				l.removeAttribute( 'aria-current' );
			}
		} );
		// Garder la miniature visible dans sa colonne, sans faire défiler la page.
		var li = link.parentNode;
		if ( li.offsetTop < thumbs.scrollTop || li.offsetTop + li.offsetHeight > thumbs.scrollTop + thumbs.clientHeight ) {
			thumbs.scrollTo( { top: li.offsetTop - thumbs.clientHeight / 2 + li.offsetHeight / 2, behavior: 'smooth' } );
		}
		if ( li.offsetLeft < thumbs.scrollLeft || li.offsetLeft + li.offsetWidth > thumbs.scrollLeft + thumbs.clientWidth ) {
			thumbs.scrollTo( { left: li.offsetLeft - thumbs.clientWidth / 2 + li.offsetWidth / 2, behavior: 'smooth' } );
		}
		preload( current + 1 );
		preload( current - 1 );
	}

	links.forEach( function ( link, i ) {
		link.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			show( i );
		} );
	} );

	var prev = viewer.querySelector( '.gbgp-nav--prev' );
	var next = viewer.querySelector( '.gbgp-nav--next' );
	if ( prev ) {
		prev.addEventListener( 'click', function () { show( current - 1 ); } );
		next.addEventListener( 'click', function () { show( current + 1 ); } );
	}

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.target.closest && e.target.closest( 'input, textarea' ) ) {
			return;
		}
		if ( 'ArrowLeft' === e.key ) {
			show( current - 1 );
		} else if ( 'ArrowRight' === e.key ) {
			show( current + 1 );
		}
	} );

	var startX = null;
	img.parentNode.addEventListener( 'touchstart', function ( e ) {
		startX = e.touches[ 0 ].clientX;
	}, { passive: true } );
	img.parentNode.addEventListener( 'touchend', function ( e ) {
		if ( null === startX ) {
			return;
		}
		var dx = e.changedTouches[ 0 ].clientX - startX;
		if ( Math.abs( dx ) > 40 ) {
			show( dx < 0 ? current + 1 : current - 1 );
		}
		startX = null;
	} );

	// La visionneuse occupe la hauteur restante de l'écran (ordinateur) : pas de défilement de la page.
	function fit() {
		if ( window.innerWidth > 800 ) {
			var top = viewer.getBoundingClientRect().top + window.scrollY;
			var h   = window.innerHeight - top - 16;
			viewer.style.setProperty( '--gbgp-h', Math.max( 420, h ) + 'px' );
			// Retirer ce qui dépasse encore (pied de page du thème).
			var extra = document.documentElement.scrollHeight - window.innerHeight;
			if ( extra > 0 ) {
				viewer.style.setProperty( '--gbgp-h', Math.max( 420, h - extra ) + 'px' );
			}
		} else {
			viewer.style.removeProperty( '--gbgp-h' );
		}
	}
	fit();
	window.addEventListener( 'resize', fit );

	preload( 1 );
}() );

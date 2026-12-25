/* SazM Ad Spots: pick one banner per spot by weight, in the browser. */
( function () {
	'use strict';

	function pick( spot ) {
		var templates = [];
		var total = 0;
		var i;
		for ( i = 0; i < spot.children.length; i++ ) {
			if ( spot.children[ i ].tagName === 'TEMPLATE' ) {
				templates.push( spot.children[ i ] );
				total += Math.max( 1, parseInt( spot.children[ i ].getAttribute( 'data-w' ), 10 ) || 1 );
			}
		}
		if ( ! templates.length ) {
			return;
		}
		var roll = Math.random() * total;
		var chosen = templates[ templates.length - 1 ];
		for ( i = 0; i < templates.length; i++ ) {
			roll -= Math.max( 1, parseInt( templates[ i ].getAttribute( 'data-w' ), 10 ) || 1 );
			if ( roll < 0 ) {
				chosen = templates[ i ];
				break;
			}
		}

		var content = document.importNode( chosen.content, true );
		// Lazy-load plugins swap src for a placeholder; their script may already have run, so load the real image here.
		var lazy = content.querySelectorAll( 'img[data-src]' );
		for ( i = 0; i < lazy.length; i++ ) {
			lazy[ i ].src = lazy[ i ].getAttribute( 'data-src' );
			if ( lazy[ i ].getAttribute( 'data-srcset' ) ) {
				lazy[ i ].srcset = lazy[ i ].getAttribute( 'data-srcset' );
			}
			lazy[ i ].classList.remove( 'lazy' );
		}
		spot.appendChild( content );
		spot.style.aspectRatio = '';
		spot.removeAttribute( 'data-sazm-rotate' );
	}

	function run() {
		var spots = document.querySelectorAll( '[data-sazm-rotate]' );
		for ( var i = 0; i < spots.length; i++ ) {
			pick( spots[ i ] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
}() );

/* SazM Ad Spots admin: show the fields for the chosen banner type; spot preview picker. */
( function () {
	'use strict';

	var form = document.querySelector( '.sazm-ad-form' );
	var type = document.getElementById( 'sazm_ad_type' );
	if ( form && type ) {
		var sync = function () {
			form.setAttribute( 'data-type', type.value );
		};
		type.addEventListener( 'change', sync );
		sync();
	}

	document.addEventListener( 'click', function ( e ) {
		var pick = e.target.closest( '.sazm-pick-preview' );
		var clear = e.target.closest( '.sazm-clear-preview' );
		if ( ! pick && ! clear ) {
			return;
		}
		e.preventDefault();
		var cell = ( pick || clear ).parentNode;
		var input = cell.querySelector( 'input[name="sazm_spot[preview_id]"]' );
		var holder = cell.querySelector( '.sazm-spot-preview' );
		if ( clear ) {
			input.value = '';
			holder.innerHTML = '';
			return;
		}
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		var frame = window.wp.media( { library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var att = frame.state().get( 'selection' ).first().toJSON();
			input.value = att.id;
			var src = att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url;
			holder.innerHTML = '';
			var img = document.createElement( 'img' );
			img.src = src;
			img.style.maxWidth = '96px';
			holder.appendChild( img );
		} );
		frame.open();
	} );
}() );

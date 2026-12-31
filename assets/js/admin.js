/**
 * Updates the preview of the settings page while the options change.
 */
( function () {
	'use strict';

	var form = document.querySelector( '.motostorie-admin__form' );
	var player = document.querySelector( '[data-motostorie-preview] .motostorie-player' );
	if ( ! form || ! player ) {
		return;
	}

	function onColor( hex ) {
		var channels = [ 1, 3, 5 ].map( function ( start ) {
			var value = parseInt( hex.substr( start, 2 ), 16 ) / 255;
			return value <= 0.03928 ? value / 12.92 : Math.pow( ( value + 0.055 ) / 1.055, 2.4 );
		} );
		var luminance = 0.2126 * channels[ 0 ] + 0.7152 * channels[ 1 ] + 0.0722 * channels[ 2 ];
		return luminance > 0.179 ? '#000000' : '#ffffff';
	}

	form.addEventListener( 'input', function ( event ) {
		var match = /\[(\w+)\]$/.exec( event.target.name );
		if ( ! match ) {
			return;
		}
		if ( match[ 1 ] === 'theme' ) {
			[ 'dark', 'light', 'auto' ].forEach( function ( theme ) {
				player.classList.toggle( 'motostorie-player--' + theme, theme === event.target.value );
			} );
		}
		if ( match[ 1 ] === 'color' ) {
			player.style.setProperty( '--motostorie-color', event.target.value );
			player.style.setProperty( '--motostorie-on-color', onColor( event.target.value ) );
		}
		if ( match[ 1 ] === 'show_art' ) {
			var art = player.querySelector( '.motostorie-player__art' );
			if ( art ) {
				art.hidden = ! event.target.checked;
			}
		}
	} );
} )();

/**
 * Keeps the schedule up to date while the page is open, or when it comes from a cache.
 *
 * Everything is already in the page: no server is contacted.
 */
( function () {
	'use strict';

	function update() {
		var now = Date.now() / 1000;
		document.querySelectorAll( '[data-motostorie-schedule]' ).forEach( function ( list ) {
			var left = Number( list.dataset.motostorieSchedule );
			list.querySelectorAll( 'li' ).forEach( function ( row ) {
				var over = Number( row.dataset.motostorieEnd ) <= now;
				row.hidden = over || left <= 0;
				if ( ! row.hidden ) {
					left--;
				}
				row.querySelector( '.motostorie-list__now' ).hidden =
					over || Number( row.dataset.motostorieStart ) > now;
			} );
		} );
	}

	update();
	setInterval( update, 60000 );
} )();

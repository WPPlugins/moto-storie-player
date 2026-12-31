/**
 * Moto Storie Player.
 *
 * One audio element is shared by all the players of the page.
 * No server is contacted before the visitor presses Play.
 */
( function () {
	'use strict';

	var config = window.motostoriePlayer;
	if ( ! config || ! config.streams.length ) {
		return;
	}

	var TIMEOUT = 12000;
	var REFRESH = 20000;
	var SCHEDULE_REFRESH = 900000;

	// Chrome, Edge and the other Chromium browsers may wait about one minute before they play a live MP3.
	// There the HLS version is used first, and the MP3, if needed, gets more time.
	var isChromium = /Chrom(e|ium)\//.test( navigator.userAgent );
	var useHls =
		isChromium &&
		!! config.hls &&
		!! window.MediaSource &&
		window.MediaSource.isTypeSupported( 'audio/mp4; codecs="mp4a.40.2"' );
	var sources = config.streams.map( function ( url ) {
		return { url: url, timeout: isChromium ? 75000 : TIMEOUT };
	} );
	if ( useHls ) {
		sources.unshift( { url: config.hls, timeout: TIMEOUT, hls: true } );
	}
	var MAX_ATTEMPTS = 4;

	var i18n = config.i18n;
	var players = [];
	var audio = null;
	var state = 'idle'; // idle, loading, playing, error.
	var attempts = 0;
	var connection = 0;
	var patience = TIMEOUT;
	var watchdog = null;
	var refresh = null;
	var song = null;
	var volume = 1;
	var hls = null;
	var hlsLibrary = null;
	var programs = [];
	var programsTime = 0;

	function store( type, key, value ) {
		try {
			if ( value === undefined ) {
				return window[ type ].getItem( key );
			}
			window[ type ].setItem( key, value );
		} catch ( e ) {}
		return null;
	}

	function each( attribute, callback ) {
		players.forEach( function ( player ) {
			player
				.querySelectorAll( '[data-motostorie-' + attribute + ']' )
				.forEach( callback );
		} );
	}

	function setText( node, value ) {
		if ( node.textContent !== value ) {
			node.textContent = value;
		}
	}

	function draw() {
		var active = state === 'loading' || state === 'playing';
		var label = active ? i18n.stop : i18n.play;
		var second = i18n.listen;
		var status = '';

		if ( state === 'loading' ) {
			second = i18n.connecting;
			status = i18n.connecting;
		} else if ( state === 'playing' ) {
			second = song ? song.artist : i18n.playing;
			status = i18n.playing;
		} else if ( state === 'error' ) {
			status = i18n.error;
		}

		players.forEach( function ( player ) {
			player.classList.toggle( 'is-active', active );
			player.classList.toggle( 'is-loading', state === 'loading' );
			player.classList.toggle( 'is-error', state === 'error' );
		} );
		each( 'toggle', function ( node ) {
			node.setAttribute( 'aria-label', label );
		} );
		each( 'button-text', function ( node ) {
			setText( node, label );
		} );
		each( 'title', function ( node ) {
			setText( node, song ? song.title : config.name );
		} );
		each( 'artist', function ( node ) {
			setText( node, second );
		} );
		each( 'show', function ( node ) {
			var show = state === 'playing' ? currentProgram() : '';
			node.hidden = ! show;
			setText( node, show ? i18n.onair.replace( '%s', function () {
				return show;
			} ) : '' );
		} );
		each( 'status', function ( node ) {
			setText( node, status );
		} );
		each( 'art', function ( node ) {
			var src = song && song.art ? song.art : node.dataset.motostorieDefault;
			if ( node.src !== src ) {
				node.src = src;
			}
		} );

		drawMediaSession();
	}

	function drawMediaSession() {
		if ( ! ( 'mediaSession' in navigator ) || ! window.MediaMetadata ) {
			return;
		}
		if ( state !== 'playing' ) {
			navigator.mediaSession.playbackState = 'none';
			return;
		}
		navigator.mediaSession.metadata = new window.MediaMetadata( {
			title: song ? song.title : config.name,
			artist: song ? song.artist : '',
			album: config.name,
			artwork: song && song.art ? [ { src: song.art } ] : [],
		} );
		navigator.mediaSession.playbackState = 'playing';
	}

	function connect() {
		clearTimeout( watchdog );
		if ( attempts >= MAX_ATTEMPTS ) {
			stop( 'error' );
			return;
		}
		state = 'loading';
		var source = sources[ attempts % sources.length ];
		attempts++;
		connection++;
		patience = source.timeout;
		watchdog = setTimeout( connect, patience );
		closeHls();
		if ( source.hls ) {
			openHls( source.url, connection );
		} else {
			audio.src = source.url;
			start( connection );
		}
		draw();
	}

	function start( current ) {
		var promise = audio.play();
		if ( promise ) {
			promise.catch( function ( error ) {
				// The browser refused to play: trying another address would not help.
				if ( current === connection && error.name === 'NotAllowedError' ) {
					stop( 'idle' );
				}
			} );
		}
	}

	// hls.js comes with the plugin and is loaded only here, after Play, and only where it is needed.
	function loadHlsLibrary() {
		if ( ! hlsLibrary ) {
			hlsLibrary = new Promise( function ( resolve, reject ) {
				var script = document.createElement( 'script' );
				script.src = config.hlsLibrary;
				script.onload = function () {
					if ( window.Hls ) {
						resolve( window.Hls );
					} else {
						reject();
					}
				};
				script.onerror = reject;
				document.head.appendChild( script );
			} );
		}
		return hlsLibrary;
	}

	function openHls( url, current ) {
		loadHlsLibrary().then(
			function ( Hls ) {
				if ( current !== connection ) {
					return;
				}
				hls = new Hls( { enableWorker: false, backBufferLength: 30 } );
				hls.on( Hls.Events.ERROR, function ( event, data ) {
					if ( data.fatal && current === connection ) {
						retry();
					}
				} );
				hls.loadSource( url );
				hls.attachMedia( audio );
				start( current );
			},
			function () {
				if ( current === connection ) {
					retry();
				}
			}
		);
	}

	function closeHls() {
		if ( hls ) {
			hls.destroy();
			hls = null;
		}
	}

	function retry() {
		if ( state === 'loading' || state === 'playing' ) {
			clearTimeout( watchdog );
			state = 'loading';
			watchdog = setTimeout( connect, attempts > 1 ? 2000 : 0 );
			draw();
		}
	}

	function createAudio() {
		audio = new window.Audio();
		audio.preload = 'none';
		audio.volume = volume;

		audio.addEventListener( 'playing', function () {
			if ( state !== 'loading' && state !== 'playing' ) {
				return;
			}
			clearTimeout( watchdog );
			attempts = 0;
			state = 'playing';
			draw();
			if ( ! refresh ) {
				tick();
			}
		} );
		audio.addEventListener( 'waiting', function () {
			if ( state === 'playing' ) {
				clearTimeout( watchdog );
				watchdog = setTimeout( connect, patience );
			}
		} );
		audio.addEventListener( 'error', function () {
			// With HLS the library reports the errors that matter.
			if ( ! hls ) {
				retry();
			}
		} );
		audio.addEventListener( 'ended', function () {
			if ( state === 'playing' ) {
				connect();
			}
		} );
		// Paused from outside the page: headphones, a phone call, the keyboard.
		audio.addEventListener( 'pause', function () {
			if ( state === 'playing' && ! audio.ended ) {
				stop( 'idle' );
			}
		} );

		if ( 'mediaSession' in navigator ) {
			[
				[ 'play', play ],
				[
					'pause',
					function () {
						stop( 'idle' );
					},
				],
				[
					'stop',
					function () {
						stop( 'idle' );
					},
				],
			].forEach( function ( item ) {
				try {
					navigator.mediaSession.setActionHandler( item[ 0 ], item[ 1 ] );
				} catch ( e ) {}
			} );
		}
	}

	function play() {
		if ( ! audio ) {
			createAudio();
		}
		attempts = 0;
		connect();
	}

	// It is a live stream: stopping closes the connection, so that Play always goes back live.
	function stop( nextState ) {
		state = nextState;
		song = null;
		attempts = 0;
		connection++;
		clearTimeout( watchdog );
		clearTimeout( refresh );
		refresh = null;
		closeHls();
		audio.pause();
		audio.removeAttribute( 'src' );
		audio.load();
		draw();
	}

	// Runs only while the audio plays.
	function tick() {
		if ( ! window.fetch ) {
			return;
		}
		clearTimeout( refresh );
		refresh = setTimeout( tick, REFRESH );
		loadSong();
		loadPrograms();
		draw();
	}

	// The program on air, from the public API of Moto Storie. A live show wins over a playlist.
	function currentProgram() {
		var now = Date.now();
		var best = null;
		programs.forEach( function ( program ) {
			if ( program.start > now || program.end <= now ) {
				return;
			}
			if (
				! best ||
				( program.live && ! best.live ) ||
				( program.live === best.live && program.start >= best.start )
			) {
				best = program;
			}
		} );
		return best ? best.name : '';
	}

	function loadPrograms() {
		if (
			! config.schedule ||
			! document.querySelector( '[data-motostorie-show]' ) ||
			Date.now() - programsTime < SCHEDULE_REFRESH
		) {
			return;
		}
		programsTime = Date.now();
		window
			.fetch( config.schedule, { credentials: 'omit' } )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( data ) {
				if ( ! data || ! Array.isArray( data.programmi ) ) {
					return;
				}
				programs = data.programmi.map( function ( item ) {
					return {
						name: String( item.nome || '' ),
						live: !! item.diretta,
						start: Date.parse( item.inizio ),
						end: Date.parse( item.fine ),
					};
				} );
				draw();
			} )
			.catch( function () {
				// Optional, like the title: the next try is in fifteen minutes.
			} );
	}

	function loadSong() {
		if ( ! config.nowplaying ) {
			return;
		}
		window
			.fetch( config.nowplaying, { credentials: 'omit' } )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( data ) {
				var current = data && data.now_playing && data.now_playing.song;
				if ( state !== 'playing' || ! current ) {
					return;
				}
				var title = String( current.title || current.text || '' );
				song = title
					? {
							title: title,
							artist: String( current.artist || '' ),
							art: /^https:\/\//.test( current.art ) ? current.art : '',
					  }
					: null;
				draw();
			} )
			.catch( function () {
				// The title is optional: the audio goes on and the next refresh tries again.
			} );
	}

	function setVolume( value ) {
		volume = Math.min( 1, Math.max( 0, value ) );
		if ( audio ) {
			audio.volume = volume;
		}
		each( 'volume', function ( node ) {
			node.querySelector( 'input' ).value = Math.round( volume * 100 );
		} );
	}

	// iPhone and iPad ignore the volume set by a page: there the slider would do nothing.
	function canSetVolume() {
		var probe = new window.Audio();
		probe.volume = 0.5;
		return probe.volume === 0.5;
	}

	function setUpBar( bar ) {
		if ( store( 'sessionStorage', 'motostoriePlayerClosed' ) === '1' ) {
			return;
		}
		// Fixed inside the body, whatever the theme does to the elements of the footer.
		document.body.appendChild( bar );
		bar.hidden = false;
		document.documentElement.classList.add( 'motostorie-has-bar' );

		var close = bar.querySelector( '[data-motostorie-close]' );
		if ( close ) {
			close.addEventListener( 'click', function () {
				if ( state === 'loading' || state === 'playing' ) {
					stop( 'idle' );
				}
				bar.hidden = true;
				document.documentElement.classList.remove( 'motostorie-has-bar' );
				store( 'sessionStorage', 'motostoriePlayerClosed', '1' );
			} );
		}
	}

	function init() {
		players = Array.prototype.slice.call(
			document.querySelectorAll( '[data-motostorie-player]' )
		);

		each( 'art', function ( node ) {
			node.dataset.motostorieDefault = node.src;
			node.addEventListener( 'error', function () {
				if ( node.src !== node.dataset.motostorieDefault ) {
					node.src = node.dataset.motostorieDefault;
					if ( song ) {
						song.art = '';
					}
				}
			} );
		} );
		each( 'toggle', function ( node ) {
			node.addEventListener( 'click', function () {
				if ( state === 'loading' || state === 'playing' ) {
					stop( 'idle' );
				} else {
					play();
				}
			} );
		} );

		var volumeWorks = canSetVolume();
		each( 'volume', function ( node ) {
			if ( ! volumeWorks ) {
				node.hidden = true;
				return;
			}
			node.querySelector( 'input' ).addEventListener( 'input', function ( event ) {
				setVolume( event.target.value / 100 );
				store( 'localStorage', 'motostoriePlayerVolume', String( volume ) );
			} );
		} );
		var saved = parseFloat( store( 'localStorage', 'motostoriePlayerVolume' ) );
		if ( volumeWorks && ! isNaN( saved ) ) {
			setVolume( saved );
		}

		document.querySelectorAll( '.motostorie-player--bar' ).forEach( setUpBar );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();

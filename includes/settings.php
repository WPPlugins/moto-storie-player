<?php
/**
 * Settings and station data.
 *
 * @package MotoStoriePlayer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default settings.
 *
 * @return array
 */
function motostorie_player_default_settings() {
	return array(
		'bar'       => false,
		'closable'  => true,
		'theme'     => 'dark',
		'color'     => '#cd192d',
		'show_art'  => true,
		'show_link' => false,
	);
}

/**
 * Current settings, always complete.
 *
 * @return array
 */
function motostorie_player_get_settings() {
	$saved = get_option( 'motostorie_player_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), motostorie_player_default_settings() );
}

/**
 * Cleans the settings before they are saved.
 *
 * @param mixed $input Submitted values.
 * @return array
 */
function motostorie_player_sanitize_settings( $input ) {
	$defaults = motostorie_player_default_settings();
	$input    = is_array( $input ) ? $input : array();
	$color    = isset( $input['color'] ) ? sanitize_hex_color( $input['color'] ) : '';

	return array(
		'bar'       => ! empty( $input['bar'] ),
		'closable'  => ! empty( $input['closable'] ),
		'theme'     => motostorie_player_sanitize_theme( isset( $input['theme'] ) ? $input['theme'] : '', $defaults['theme'] ),
		'color'     => $color ? $color : $defaults['color'],
		'show_art'  => ! empty( $input['show_art'] ),
		'show_link' => ! empty( $input['show_link'] ),
	);
}

/**
 * Accepts only known themes.
 *
 * @param mixed  $theme    Requested theme.
 * @param string $fallback Theme used when the requested one is unknown.
 * @return string
 */
function motostorie_player_sanitize_theme( $theme, $fallback ) {
	return in_array( $theme, array( 'dark', 'light', 'auto' ), true ) ? $theme : $fallback;
}

/**
 * Registers the option.
 */
function motostorie_player_register_settings() {
	register_setting(
		'motostorie_player',
		'motostorie_player_settings',
		array(
			'type'              => 'object',
			'sanitize_callback' => 'motostorie_player_sanitize_settings',
			'default'           => motostorie_player_default_settings(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'motostorie_player_register_settings' );

/**
 * Addresses of the station.
 *
 * The browser of a visitor contacts nothing here before Play is pressed. The schedule and the
 * episodes are read by the server of the site, only when their blocks are used (includes/lists.php).
 *
 * @return array
 */
function motostorie_player_get_station() {
	$station = array(
		'name'       => 'Moto Storie',
		'website'    => 'https://radiomotostorie.it/',
		'streams'    => array(
			'https://it.radio.motostorie.blog/listen/motostorie/radio.mp3',
			'https://radio.motostorie.blog/listen/motostorie/radio.mp3',
		),
		'hls'        => 'https://radiomotostorie.it/radio/live-web.m3u8',
		'nowplaying' => 'https://radio.motostorie.blog/api/nowplaying/motostorie',
		'schedule'   => 'https://radiomotostorie.it/api/v1/palinsesto',
		'episodes'   => 'https://radiomotostorie.it/api/v1/puntate',
	);

	/**
	 * Filters the station data, for example to play another AzuraCast station.
	 *
	 * @param array $station Keys: name, website, streams (array of URLs), hls (HLS playlist, used by Chrome and Edge),
	 *                       nowplaying (AzuraCast "now playing" URL), schedule and episodes (Moto Storie API URLs).
	 */
	$filtered = wp_parse_args( apply_filters( 'motostorie_player_station', $station ), $station );

	// Another station: whatever was not replaced still belongs to Moto Storie and must not be mixed in.
	if ( $filtered['streams'] !== $station['streams'] ) {
		foreach ( array( 'hls', 'nowplaying', 'schedule', 'episodes' ) as $key ) {
			if ( $filtered[ $key ] === $station[ $key ] ) {
				$filtered[ $key ] = '';
			}
		}
	}
	return $filtered;
}

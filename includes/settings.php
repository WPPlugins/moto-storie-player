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
 * Nothing here is contacted until a visitor presses Play.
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
		'nowplaying' => 'https://radio.motostorie.blog/api/nowplaying/motostorie',
	);

	/**
	 * Filters the station data, for example to play another AzuraCast station.
	 *
	 * @param array $station Keys: name, website, streams (array of URLs), nowplaying (AzuraCast "now playing" URL).
	 */
	return wp_parse_args( apply_filters( 'motostorie_player_station', $station ), $station );
}

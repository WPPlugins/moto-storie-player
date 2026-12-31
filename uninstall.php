<?php
/**
 * Removes the plugin settings when the plugin is deleted.
 *
 * @package MotoStoriePlayer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$motostorie_player_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $motostorie_player_sites as $motostorie_player_site ) {
		delete_blog_option( $motostorie_player_site, 'motostorie_player_settings' );
	}
} else {
	delete_option( 'motostorie_player_settings' );
}

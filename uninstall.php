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
		switch_to_blog( $motostorie_player_site );
		delete_option( 'motostorie_player_settings' );
		delete_transient( 'motostorie_player_schedule' );
		delete_transient( 'motostorie_player_episodes' );
		restore_current_blog();
	}
} else {
	delete_option( 'motostorie_player_settings' );
	delete_transient( 'motostorie_player_schedule' );
	delete_transient( 'motostorie_player_episodes' );
}

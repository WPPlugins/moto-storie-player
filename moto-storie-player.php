<?php
/**
 * Plugin Name:       Moto Storie Player
 * Plugin URI:        https://radiomotostorie.it/per-il-tuo-sito.html
 * Description:       Let your visitors listen to Moto Storie, the Italian live stream dedicated to motorcyclists: player, schedule and podcast episodes.
 * Version:           1.1.0
 * Requires at least: 6.8
 * Requires PHP:      7.4
 * Author:            Moto Storie
 * Author URI:        https://radiomotostorie.it/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       moto-storie-player
 * Domain Path:       /languages
 *
 * @package MotoStoriePlayer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MOTOSTORIE_PLAYER_VERSION', '1.1.0' );
define( 'MOTOSTORIE_PLAYER_FILE', __FILE__ );
define( 'MOTOSTORIE_PLAYER_DIR', plugin_dir_path( __FILE__ ) );
define( 'MOTOSTORIE_PLAYER_URL', plugin_dir_url( __FILE__ ) );

require_once MOTOSTORIE_PLAYER_DIR . 'includes/settings.php';
require_once MOTOSTORIE_PLAYER_DIR . 'includes/render.php';
require_once MOTOSTORIE_PLAYER_DIR . 'includes/lists.php';

if ( is_admin() ) {
	require_once MOTOSTORIE_PLAYER_DIR . 'includes/admin.php';
}

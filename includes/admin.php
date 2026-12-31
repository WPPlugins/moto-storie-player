<?php
/**
 * Settings page.
 *
 * @package MotoStoriePlayer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the settings page to the menu.
 */
function motostorie_player_add_menu() {
	add_menu_page(
		__( 'Moto Storie Player', 'moto-storie-player' ),
		'Moto Storie',
		'manage_options',
		'moto-storie-player',
		'motostorie_player_settings_page',
		'dashicons-format-audio',
		81
	);
}
add_action( 'admin_menu', 'motostorie_player_add_menu' );

/**
 * Adds a "Settings" link in the list of plugins.
 *
 * @param array $links Existing links.
 * @return array
 */
function motostorie_player_action_links( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'admin.php?page=moto-storie-player' ) ),
			esc_html__( 'Settings', 'moto-storie-player' )
		)
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( MOTOSTORIE_PLAYER_FILE ), 'motostorie_player_action_links' );

/**
 * Loads the assets of the settings page, only there.
 *
 * @param string $hook Current admin page.
 */
function motostorie_player_admin_assets( $hook ) {
	if ( 'toplevel_page_moto-storie-player' !== $hook ) {
		return;
	}
	wp_enqueue_style( 'motostorie-player' );
	wp_enqueue_style(
		'motostorie-player-admin',
		MOTOSTORIE_PLAYER_URL . 'assets/css/admin.css',
		array( 'motostorie-player' ),
		MOTOSTORIE_PLAYER_VERSION
	);
	wp_enqueue_script(
		'motostorie-player-admin',
		MOTOSTORIE_PLAYER_URL . 'assets/js/admin.js',
		array(),
		MOTOSTORIE_PLAYER_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'motostorie_player_admin_assets' );

/**
 * Suggests a text for the privacy policy of the site.
 */
function motostorie_player_privacy_policy() {
	$text = sprintf(
		'<p>%1$s</p><p><a href="https://radiomotostorie.it/privacy.html">%2$s</a></p>',
		esc_html__( 'This site offers a player for the Moto Storie live stream. When you press Play, your browser connects to the servers of Moto Storie (radiomotostorie.it, radio.motostorie.blog and it.radio.motostorie.blog) to receive the audio, the title and the cover of the track and the name of the program. These servers receive your IP address, your browser type and the address of this site. Nothing is sent before you press Play.', 'moto-storie-player' ),
		esc_html__( 'Moto Storie privacy policy', 'moto-storie-player' )
	);
	wp_add_privacy_policy_content( 'Moto Storie Player', wp_kses_post( $text ) );
}
add_action( 'admin_init', 'motostorie_player_privacy_policy' );

/**
 * Prints one checkbox.
 *
 * @param string $key      Setting name.
 * @param string $label    Label.
 * @param array  $settings Current settings.
 */
function motostorie_player_checkbox( $key, $label, $settings ) {
	printf(
		'<label class="motostorie-admin__option"><input type="checkbox" name="motostorie_player_settings[%1$s]" value="1" %2$s> %3$s</label>',
		esc_attr( $key ),
		checked( $settings[ $key ], true, false ),
		esc_html( $label )
	);
}

/**
 * Prints the settings page.
 */
function motostorie_player_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = motostorie_player_get_settings();
	$themes   = array(
		'dark'  => __( 'Dark', 'moto-storie-player' ),
		'light' => __( 'Light', 'moto-storie-player' ),
		'auto'  => __( 'Same as the device', 'moto-storie-player' ),
	);
	?>
	<div class="wrap motostorie-admin">
		<h1><?php esc_html_e( 'Moto Storie Player', 'moto-storie-player' ); ?></h1>
		<?php settings_errors(); ?>
		<div class="motostorie-admin__columns">
			<form class="motostorie-admin__form" method="post" action="options.php">
				<?php settings_fields( 'motostorie_player' ); ?>
				<fieldset>
					<legend><?php esc_html_e( 'Bottom bar', 'moto-storie-player' ); ?></legend>
					<?php
					motostorie_player_checkbox( 'bar', __( 'Show the bar on every page', 'moto-storie-player' ), $settings );
					motostorie_player_checkbox( 'closable', __( 'Visitors can close it', 'moto-storie-player' ), $settings );
					?>
				</fieldset>
				<fieldset>
					<legend><?php esc_html_e( 'Appearance', 'moto-storie-player' ); ?></legend>
					<div class="motostorie-admin__row">
						<?php foreach ( $themes as $value => $label ) : ?>
							<label class="motostorie-admin__option"><input type="radio" name="motostorie_player_settings[theme]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $settings['theme'], $value ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</div>
					<label class="motostorie-admin__option"><?php esc_html_e( 'Button color', 'moto-storie-player' ); ?> <input type="color" name="motostorie_player_settings[color]" value="<?php echo esc_attr( $settings['color'] ); ?>"></label>
					<?php motostorie_player_checkbox( 'show_art', __( 'Show the cover of the track', 'moto-storie-player' ), $settings ); ?>
				</fieldset>
				<fieldset>
					<legend><?php esc_html_e( 'Link to Moto Storie', 'moto-storie-player' ); ?></legend>
					<?php motostorie_player_checkbox( 'show_link', __( 'Show a link to the Moto Storie website under the player', 'moto-storie-player' ), $settings ); ?>
					<p class="description"><?php esc_html_e( 'Off until you turn it on.', 'moto-storie-player' ); ?></p>
				</fieldset>
				<?php submit_button(); ?>
			</form>
			<div class="motostorie-admin__side">
				<h2><?php esc_html_e( 'Preview', 'moto-storie-player' ); ?></h2>
				<div data-motostorie-preview inert>
					<?php
					// Every value is escaped inside motostorie_player_get_markup().
					echo motostorie_player_get_markup( array( 'layout' => 'card' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</div>
				<h2><?php esc_html_e( 'Add it to a page', 'moto-storie-player' ); ?></h2>
				<p><?php esc_html_e( 'Look for the “Moto Storie Player” block in the editor, or paste one of these shortcodes:', 'moto-storie-player' ); ?></p>
				<p><code>[motostorie_player]</code></p>
				<p><code>[motostorie_player layout="compact"]</code></p>
				<p><code>[motostorie_player layout="button"]</code></p>
				<h2><?php esc_html_e( 'Schedule and podcasts', 'moto-storie-player' ); ?></h2>
				<p><?php esc_html_e( 'There are two more blocks, “Moto Storie Schedule” and “Moto Storie Episodes”, or these shortcodes:', 'moto-storie-player' ); ?></p>
				<p><code>[motostorie_schedule]</code></p>
				<p><code>[motostorie_episodes count="3"]</code></p>
				<h2><?php esc_html_e( 'Privacy', 'moto-storie-player' ); ?></h2>
				<p><?php esc_html_e( 'The browser of a visitor contacts the Moto Storie servers only after Play is pressed. The schedule and the episodes are read by your server, only if you add them.', 'moto-storie-player' ); ?></p>
			</div>
		</div>
	</div>
	<?php
}

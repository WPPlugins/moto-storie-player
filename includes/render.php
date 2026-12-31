<?php
/**
 * Block, shortcode, bottom bar and markup of the player.
 *
 * @package MotoStoriePlayer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers scripts, styles, block and shortcode.
 */
function motostorie_player_init() {
	wp_register_style(
		'motostorie-player',
		MOTOSTORIE_PLAYER_URL . 'assets/css/player.css',
		array(),
		MOTOSTORIE_PLAYER_VERSION
	);

	wp_register_script(
		'motostorie-player',
		MOTOSTORIE_PLAYER_URL . 'assets/js/player.js',
		array(),
		MOTOSTORIE_PLAYER_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	$station = motostorie_player_get_station();
	$config  = array(
		'name'       => $station['name'],
		'streams'    => array_values( array_map( 'esc_url_raw', (array) $station['streams'] ) ),
		'hls'        => esc_url_raw( $station['hls'] ),
		'hlsLibrary' => MOTOSTORIE_PLAYER_URL . 'assets/vendor/hls/hls.light.min.js?ver=1.7.5',
		'nowplaying' => esc_url_raw( $station['nowplaying'] ),
		'schedule'   => esc_url_raw( $station['schedule'] ),
		'i18n'       => array(
			/* translators: %s: name of the station. */
			'play'       => sprintf( __( 'Listen to %s', 'moto-storie-player' ), $station['name'] ),
			/* translators: %s: name of the station. */
			'stop'       => sprintf( __( 'Stop %s', 'moto-storie-player' ), $station['name'] ),
			'listen'     => __( 'Listen live', 'moto-storie-player' ),
			'connecting' => __( 'Connecting…', 'moto-storie-player' ),
			'playing'    => __( 'Now playing live', 'moto-storie-player' ),
			/* translators: %s: name of the program on air. */
			'onair'      => __( 'On air: %s', 'moto-storie-player' ),
			'error'      => __( 'The stream is not available right now. Try again in a moment.', 'moto-storie-player' ),
		),
	);
	wp_add_inline_script(
		'motostorie-player',
		'window.motostoriePlayer = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
		'before'
	);

	wp_register_script(
		'motostorie-player-block',
		MOTOSTORIE_PLAYER_URL . 'blocks/player/editor.js',
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-server-side-render' ),
		MOTOSTORIE_PLAYER_VERSION,
		true
	);
	wp_add_inline_script(
		'motostorie-player-block',
		'window.motostoriePlayerBlock = ' . wp_json_encode(
			array(
				'panel'       => __( 'Player', 'moto-storie-player' ),
				'layout'      => __( 'Layout', 'moto-storie-player' ),
				'card'        => __( 'Card with cover', 'moto-storie-player' ),
				'compact'     => __( 'Compact', 'moto-storie-player' ),
				'button'      => __( 'Button only', 'moto-storie-player' ),
				'theme'       => __( 'Theme', 'moto-storie-player' ),
				'themeGlobal' => __( 'As in the plugin settings', 'moto-storie-player' ),
				'dark'        => __( 'Dark', 'moto-storie-player' ),
				'light'       => __( 'Light', 'moto-storie-player' ),
				'auto'        => __( 'Same as the device', 'moto-storie-player' ),
			),
			JSON_HEX_TAG | JSON_HEX_AMP
		) . ';',
		'before'
	);

	register_block_type(
		MOTOSTORIE_PLAYER_DIR . 'blocks/player',
		array( 'render_callback' => 'motostorie_player_render_block' )
	);

	add_shortcode( 'motostorie_player', 'motostorie_player_shortcode' );
}
add_action( 'init', 'motostorie_player_init' );

/**
 * Renders the block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function motostorie_player_render_block( $attributes ) {
	return sprintf(
		'<div %1$s>%2$s</div>',
		get_block_wrapper_attributes(),
		motostorie_player_get_markup( $attributes )
	);
}

/**
 * Renders the [motostorie_player] shortcode.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function motostorie_player_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'layout' => 'card',
			'theme'  => '',
		),
		$atts,
		'motostorie_player'
	);
	return motostorie_player_get_markup( $atts );
}

/**
 * Prints the bottom bar when it is switched on.
 */
function motostorie_player_print_bar() {
	$settings = motostorie_player_get_settings();
	if ( $settings['bar'] ) {
		// Every value is escaped inside motostorie_player_get_markup().
		echo motostorie_player_get_markup( array( 'layout' => 'bar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
add_action( 'wp_footer', 'motostorie_player_print_bar', 5 );

/**
 * Loads the stylesheet in the head when the bar is on every page.
 */
function motostorie_player_enqueue_bar_assets() {
	$settings = motostorie_player_get_settings();
	if ( $settings['bar'] ) {
		wp_enqueue_style( 'motostorie-player' );
		wp_enqueue_script( 'motostorie-player' );
	}
}
add_action( 'wp_enqueue_scripts', 'motostorie_player_enqueue_bar_assets' );

/**
 * Black or white, whichever reads better on the given color.
 *
 * @param string $hex Color as #rgb or #rrggbb.
 * @return string
 */
function motostorie_player_contrast_color( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	$channels = array();
	foreach ( str_split( $hex, 2 ) as $part ) {
		$value      = hexdec( $part ) / 255;
		$channels[] = $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
	}
	$luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	return $luminance > 0.179 ? '#000000' : '#ffffff';
}

/**
 * Builds the markup of one player.
 *
 * @param array $args Accepts "layout" (card, compact, button, bar) and "theme" (dark, light, auto or empty).
 * @return string
 */
function motostorie_player_get_markup( $args ) {
	$settings = motostorie_player_get_settings();
	$station  = motostorie_player_get_station();
	$layout   = isset( $args['layout'] ) && in_array( $args['layout'], array( 'card', 'compact', 'button', 'bar' ), true ) ? $args['layout'] : 'card';
	$theme    = motostorie_player_sanitize_theme( isset( $args['theme'] ) ? $args['theme'] : '', $settings['theme'] );
	$is_bar   = 'bar' === $layout;

	wp_enqueue_style( 'motostorie-player' );
	wp_enqueue_script( 'motostorie-player' );

	/* translators: %s: name of the station. */
	$listen_label = sprintf( __( 'Listen to %s', 'moto-storie-player' ), $station['name'] );
	$style        = sprintf(
		'--motostorie-color:%1$s;--motostorie-on-color:%2$s',
		$settings['color'],
		motostorie_player_contrast_color( $settings['color'] )
	);

	ob_start();
	?>
	<div class="motostorie-player motostorie-player--<?php echo esc_attr( $layout ); ?> motostorie-player--<?php echo esc_attr( $theme ); ?>" style="<?php echo esc_attr( $style ); ?>" role="region" aria-label="<?php echo esc_attr( $station['name'] ); ?>" data-motostorie-player<?php echo $is_bar ? ' hidden' : ''; ?>>
		<div class="motostorie-player__box">
			<?php if ( 'card' === $layout && $settings['show_art'] ) : ?>
				<img class="motostorie-player__art" data-motostorie-art src="<?php echo esc_url( MOTOSTORIE_PLAYER_URL . 'assets/img/cover.svg' ); ?>" alt="" width="168" height="168" referrerpolicy="no-referrer">
			<?php endif; ?>
			<?php if ( 'button' !== $layout ) : ?>
				<div class="motostorie-player__text">
					<?php if ( 'card' === $layout ) : ?>
						<span class="motostorie-player__live"><?php esc_html_e( 'Live', 'moto-storie-player' ); ?></span>
					<?php endif; ?>
					<span class="motostorie-player__title" data-motostorie-title><?php echo esc_html( $station['name'] ); ?></span>
					<span class="motostorie-player__artist" data-motostorie-artist><?php esc_html_e( 'Listen live', 'moto-storie-player' ); ?></span>
					<?php if ( ! $is_bar ) : ?>
						<span class="motostorie-player__show" data-motostorie-show hidden></span>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="motostorie-player__controls">
				<button type="button" class="motostorie-player__toggle" data-motostorie-toggle aria-label="<?php echo esc_attr( $listen_label ); ?>">
					<svg class="motostorie-player__icon-play" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M7 4v16l13-8z" fill="currentColor"/></svg>
					<svg class="motostorie-player__icon-stop" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="M6 5h4v14H6zM14 5h4v14h-4z" fill="currentColor"/></svg>
					<?php if ( 'button' === $layout ) : ?>
						<span data-motostorie-button-text><?php echo esc_html( $listen_label ); ?></span>
					<?php endif; ?>
				</button>
				<?php if ( 'card' === $layout ) : ?>
					<label class="motostorie-player__volume" data-motostorie-volume>
						<span class="motostorie-player__sr"><?php esc_html_e( 'Volume', 'moto-storie-player' ); ?></span>
						<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 9v6h4l5 4V5L8 9H4zM17 9a4 4 0 0 1 0 6"/></svg>
						<input type="range" min="0" max="100" step="5" value="100">
					</label>
				<?php endif; ?>
			</div>
			<?php if ( $is_bar && $settings['closable'] ) : ?>
				<button type="button" class="motostorie-player__close" data-motostorie-close aria-label="<?php esc_attr_e( 'Close the player', 'moto-storie-player' ); ?>">
					<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5L5 19"/></svg>
				</button>
			<?php endif; ?>
		</div>
		<p class="motostorie-player__status" data-motostorie-status role="status"></p>
		<?php if ( $settings['show_link'] && ! $is_bar ) : ?>
			<a class="motostorie-player__link" href="<?php echo esc_url( $station['website'] ); ?>"><?php echo esc_html( $station['name'] ); ?></a>
		<?php endif; ?>
	</div>
	<?php
	// Collapses the white space between tags, so that wpautop() does not add empty paragraphs to the shortcode.
	return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
}

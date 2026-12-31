<?php
/**
 * Schedule and podcast episodes, from the public API of Moto Storie.
 *
 * The lists are read by the server of the site and kept as a copy: the browser of the visitor contacts nothing.
 *
 * @package MotoStoriePlayer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the blocks, the shortcodes and their script.
 */
function motostorie_player_lists_init() {
	wp_register_script(
		'motostorie-player-lists',
		MOTOSTORIE_PLAYER_URL . 'assets/js/lists.js',
		array(),
		MOTOSTORIE_PLAYER_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_register_script(
		'motostorie-player-lists-editor',
		MOTOSTORIE_PLAYER_URL . 'blocks/lists-editor.js',
		array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-server-side-render' ),
		MOTOSTORIE_PLAYER_VERSION,
		true
	);
	wp_add_inline_script(
		'motostorie-player-lists-editor',
		'window.motostoriePlayerLists = ' . wp_json_encode(
			array(
				'panel' => __( 'List', 'moto-storie-player' ),
				'count' => __( 'How many', 'moto-storie-player' ),
			),
			JSON_HEX_TAG | JSON_HEX_AMP
		) . ';',
		'before'
	);

	register_block_type(
		MOTOSTORIE_PLAYER_DIR . 'blocks/schedule',
		array( 'render_callback' => 'motostorie_player_render_schedule_block' )
	);
	register_block_type(
		MOTOSTORIE_PLAYER_DIR . 'blocks/episodes',
		array( 'render_callback' => 'motostorie_player_render_episodes_block' )
	);

	add_shortcode( 'motostorie_schedule', 'motostorie_player_schedule_shortcode' );
	add_shortcode( 'motostorie_episodes', 'motostorie_player_episodes_shortcode' );
}
add_action( 'init', 'motostorie_player_lists_init' );

/**
 * Reads a list from the API, at most once every 15 minutes.
 *
 * If the API does not answer, the last good copy is used and the next try is after 5 minutes.
 *
 * @param string $name "schedule" or "episodes".
 * @return array List of items, empty when there is nothing to show.
 */
function motostorie_player_get_list( $name ) {
	$fields  = array(
		'schedule' => 'programmi',
		'episodes' => 'puntate',
	);
	$station = motostorie_player_get_station();
	$url     = $station[ $name ];
	if ( ! $url ) {
		return array();
	}

	$key    = 'motostorie_player_' . $name;
	$cached = get_transient( $key );
	if ( ! is_array( $cached ) || ! isset( $cached['url'], $cached['next'], $cached['items'] ) || $cached['url'] !== $url ) {
		$cached = array(
			'url'   => $url,
			'next'  => 0,
			'items' => array(),
		);
	}
	if ( $cached['next'] > time() ) {
		return $cached['items'];
	}

	$response = wp_safe_remote_get(
		$url,
		array(
			'timeout'    => 4,
			// The default one would also send the address of the site.
			'user-agent' => 'Moto Storie Player/' . MOTOSTORIE_PLAYER_VERSION,
		)
	);
	$data     = 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;

	if ( is_array( $data ) && isset( $data[ $fields[ $name ] ] ) && is_array( $data[ $fields[ $name ] ] ) ) {
		$cached['items'] = array_values( array_filter( $data[ $fields[ $name ] ], 'is_array' ) );
		$cached['next']  = time() + 15 * MINUTE_IN_SECONDS;
	} else {
		$cached['next'] = time() + 5 * MINUTE_IN_SECONDS;
	}
	set_transient( $key, $cached, WEEK_IN_SECONDS );
	return $cached['items'];
}

/**
 * Keeps the number of rows between 1 and 20.
 *
 * @param mixed $count Requested number.
 * @return int
 */
function motostorie_player_sanitize_count( $count ) {
	$count = absint( $count );
	return $count ? min( 20, $count ) : 5;
}

/**
 * Message shown when a list is empty.
 *
 * @param string $message Text.
 * @return string
 */
function motostorie_player_empty_list( $message ) {
	return '<p class="motostorie-list__empty">' . esc_html( $message ) . '</p>';
}

/**
 * Next programs, in the time zone of the site.
 *
 * All the programs of the coming days are printed and the extra ones are hidden: assets/js/lists.js moves the list
 * forward, so it stays right even when the page comes from a cache.
 *
 * @param mixed $count How many programs.
 * @return string
 */
function motostorie_player_get_schedule( $count ) {
	$count = motostorie_player_sanitize_count( $count );
	$now   = time();
	$rows  = '';
	$shown = 0;
	$total = 0;

	foreach ( motostorie_player_get_list( 'schedule' ) as $item ) {
		$start = isset( $item['inizio'] ) ? strtotime( (string) $item['inizio'] ) : false;
		$end   = isset( $item['fine'] ) ? strtotime( (string) $item['fine'] ) : false;
		$name  = isset( $item['nome'] ) ? (string) $item['nome'] : '';
		if ( ! $start || ! $end || $end <= $now || '' === $name || $total >= $count + 30 ) {
			continue;
		}
		++$total;
		$hidden = $shown >= $count;
		if ( ! $hidden ) {
			++$shown;
		}
		$rows .= sprintf(
			'<li data-motostorie-start="%1$d" data-motostorie-end="%2$d"%3$s><time class="motostorie-list__time" datetime="%4$s">%5$s</time><span class="motostorie-list__name">%6$s</span><span class="motostorie-list__now"%7$s>%8$s</span></li>',
			$start,
			$end,
			$hidden ? ' hidden' : '',
			esc_attr( gmdate( 'c', $start ) ),
			esc_html( wp_date( 'D', $start ) . ' ' . wp_date( get_option( 'time_format' ), $start ) ),
			esc_html( $name ),
			$start <= $now ? '' : ' hidden',
			esc_html__( 'On air', 'moto-storie-player' )
		);
	}

	wp_enqueue_style( 'motostorie-player' );
	if ( '' === $rows ) {
		return motostorie_player_empty_list( __( 'The schedule is not available right now.', 'moto-storie-player' ) );
	}
	wp_enqueue_script( 'motostorie-player-lists' );
	return sprintf( '<ul class="motostorie-list" data-motostorie-schedule="%1$d">%2$s</ul>', $count, $rows );
}

/**
 * Latest podcast episodes. Each title opens the page of its podcast.
 *
 * @param mixed $count How many episodes.
 * @return string
 */
function motostorie_player_get_episodes( $count ) {
	$count = motostorie_player_sanitize_count( $count );
	$rows  = array();

	foreach ( motostorie_player_get_list( 'episodes' ) as $item ) {
		$title = isset( $item['titolo'] ) ? (string) $item['titolo'] : '';
		$link  = isset( $item['link'] ) ? esc_url( (string) $item['link'], array( 'https' ) ) : '';
		if ( '' === $title || '' === $link ) {
			continue;
		}
		$info = array();
		if ( ! empty( $item['podcast'] ) ) {
			$info[] = (string) $item['podcast'];
		}
		$date = empty( $item['data'] ) ? false : strtotime( (string) $item['data'] );
		if ( $date ) {
			$info[] = wp_date( get_option( 'date_format' ), $date );
		}
		$rows[] = sprintf(
			'<li><span class="motostorie-list__name"><a href="%1$s">%2$s</a><span class="motostorie-list__info">%3$s</span></span></li>',
			$link,
			esc_html( $title ),
			esc_html( implode( ' · ', $info ) )
		);
		if ( count( $rows ) >= $count ) {
			break;
		}
	}

	wp_enqueue_style( 'motostorie-player' );
	if ( ! $rows ) {
		return motostorie_player_empty_list( __( 'The episodes are not available right now.', 'moto-storie-player' ) );
	}
	return '<ul class="motostorie-list">' . implode( '', $rows ) . '</ul>';
}

/**
 * Renders the schedule block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function motostorie_player_render_schedule_block( $attributes ) {
	return sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), motostorie_player_get_schedule( $attributes['count'] ) );
}

/**
 * Renders the episodes block.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function motostorie_player_render_episodes_block( $attributes ) {
	return sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes(), motostorie_player_get_episodes( $attributes['count'] ) );
}

/**
 * Renders the [motostorie_schedule] shortcode.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function motostorie_player_schedule_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'count' => 5 ), $atts, 'motostorie_schedule' );
	return motostorie_player_get_schedule( $atts['count'] );
}

/**
 * Renders the [motostorie_episodes] shortcode.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function motostorie_player_episodes_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'count' => 5 ), $atts, 'motostorie_episodes' );
	return motostorie_player_get_episodes( $atts['count'] );
}

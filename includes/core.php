<?php
/**
 * Week Calendar – block registration, event query, cache and rendering.
 * Loaded from week-calendar.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const WKCAL_DATE_PARAM    = 'event_date';
const WKCAL_CACHE_OPTION  = 'wkcal_cache_version';
const WKCAL_META_IS_EVENT = '_piecal_is_event';
const WKCAL_META_START    = '_piecal_start_date';
const WKCAL_META_END      = '_piecal_end_date';
const WKCAL_META_ALL_DAY  = '_piecal_is_allday';

// The version lives only in the plugin header of week-calendar.php.
define( 'WKCAL_VERSION', get_file_data( WKCAL_FILE, array( 'Version' => 'Version' ) )['Version'] );

/* -------------------------------------------------------------------------
 * Registration
 * ---------------------------------------------------------------------- */

add_action( 'init', 'wkcal_register' );

function wkcal_register() {
	register_block_type( dirname( WKCAL_FILE ), array( 'render_callback' => 'wkcal_render_block' ) );
	add_shortcode( 'week_calendar', 'wkcal_render_shortcode' );
}

add_action( 'wp_enqueue_scripts', 'wkcal_enqueue_goto_date' );

/**
 * On a page opened with ?event_date=YYYY-MM-DD, load the script that moves Pie Calendar to that date.
 */
function wkcal_enqueue_goto_date() {
	if ( wkcal_requested_date() === '' ) {
		return;
	}
	wp_enqueue_script( 'wkcal-goto-date', plugins_url( 'goto-date.js', WKCAL_FILE ), array(), WKCAL_VERSION, true );
}

function wkcal_requested_date() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$value = isset( $_GET[ WKCAL_DATE_PARAM ] ) ? (string) wp_unslash( $_GET[ WKCAL_DATE_PARAM ] ) : '';
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
}

/* -------------------------------------------------------------------------
 * Data
 * ---------------------------------------------------------------------- */

/**
 * Seven consecutive days (DateTimeImmutable, site timezone) of the current week.
 *
 * @param int $week_starts_on 0 = Sunday, 1 = Monday.
 */
function wkcal_get_week_days( $week_starts_on ) {
	$today  = new DateTimeImmutable( 'today', wp_timezone() );
	$offset = ( (int) $today->format( 'w' ) - (int) $week_starts_on + 7 ) % 7;
	$start  = $today->modify( "-{$offset} days" );
	$days   = array();
	for ( $i = 0; $i < 7; $i++ ) {
		$days[] = $start->modify( "+{$i} days" );
	}
	return $days;
}

/**
 * Events per day for the given week:
 * array( 'Y-m-d' => array( 'count' => int, 'titles' => string[], 'events' => array[] ) ),
 * where each event is array( 'title', 'url', 'time', 'sort' ), sorted by start.
 * An event counts on every day it spans (start day through end day).
 *
 * @param DateTimeImmutable[] $days
 */
function wkcal_get_events_by_day( array $days ) {
	$first      = $days[0]->format( 'Y-m-d' );
	$after_last = $days[6]->modify( '+1 day' )->format( 'Y-m-d' );

	$cache_key = 'wkcal2_' . get_option( WKCAL_CACHE_OPTION, '1' ) . '_' . $first;
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$result = array();
	foreach ( $days as $day ) {
		$result[ $day->format( 'Y-m-d' ) ] = array(
			'count'  => 0,
			'titles' => array(),
			'events' => array(),
		);
	}

	// Dates are ISO strings (2026-11-15T10:00:00), so plain string comparison orders them correctly.
	$post_ids = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'posts_per_page'   => 200,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_query'       => array(
				'relation' => 'AND',
				array(
					'key'     => WKCAL_META_IS_EVENT,
					'value'   => array( '1', 'true' ),
					'compare' => 'IN',
				),
				array(
					'key'     => WKCAL_META_START,
					'value'   => $after_last,
					'compare' => '<',
					'type'    => 'CHAR',
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => WKCAL_META_START,
						'value'   => $first,
						'compare' => '>=',
						'type'    => 'CHAR',
					),
					array(
						'key'     => WKCAL_META_END,
						'value'   => $first,
						'compare' => '>=',
						'type'    => 'CHAR',
					),
				),
			),
		)
	);

	foreach ( $post_ids as $post_id ) {
		$start_raw = (string) get_post_meta( $post_id, WKCAL_META_START, true );
		$end_raw   = (string) get_post_meta( $post_id, WKCAL_META_END, true );
		$start_day = wkcal_day_part( $start_raw );
		if ( $start_day === '' ) {
			continue;
		}
		$end_day = wkcal_day_part( $end_raw );
		if ( $end_day !== '' && $end_day > $start_day && preg_match( '/^.{10}.00:00(:00)?$/', $end_raw ) ) {
			// Ends exactly at midnight: the event does not really occupy that last day.
			$end_day = gmdate( 'Y-m-d', strtotime( $end_day . ' 00:00:00 UTC' ) - DAY_IN_SECONDS );
		}
		if ( $end_day === '' || $end_day < $start_day ) {
			$end_day = $start_day;
		}

		$title   = wp_strip_all_tags( get_the_title( $post_id ) );
		$all_day = in_array( (string) get_post_meta( $post_id, WKCAL_META_ALL_DAY, true ), array( '1', 'true' ), true );
		$event   = array(
			'title' => $title,
			'url'   => (string) get_permalink( $post_id ),
			'time'  => $all_day ? '' : wkcal_time_range( $start_raw, $end_raw ),
			'sort'  => $start_raw,
		);
		foreach ( $result as $day_key => $unused ) {
			if ( $day_key >= $start_day && $day_key <= $end_day ) {
				$result[ $day_key ]['count']++;
				$result[ $day_key ]['titles'][] = $title;
				$result[ $day_key ]['events'][] = $event;
			}
		}
	}

	foreach ( $result as $day_key => $unused ) {
		usort( $result[ $day_key ]['events'], 'wkcal_compare_events' );
	}

	set_transient( $cache_key, $result, DAY_IN_SECONDS );
	return $result;
}

function wkcal_compare_events( $a, $b ) {
	return strcmp( $a['sort'], $b['sort'] );
}

/**
 * "7:00–7:45" from ISO start/end values; only the start when there is no end time
 * or it equals the start; empty when the start has no time.
 */
function wkcal_time_range( $start_raw, $end_raw ) {
	$start = wkcal_time_part( $start_raw );
	if ( $start === '' ) {
		return '';
	}
	$end = wkcal_time_part( $end_raw );
	return ( $end === '' || $end === $start ) ? $start : $start . '–' . $end;
}

/**
 * "7:00" from "2026-11-26T07:00:00" (or with a space instead of T); empty without a time.
 */
function wkcal_time_part( $value ) {
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}[T ](\d{2}):(\d{2})/', (string) $value, $match ) ) {
		return '';
	}
	return (int) $match[1] . ':' . $match[2];
}

function wkcal_day_part( $value ) {
	$day = substr( (string) $value, 0, 10 );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ? $day : '';
}

/* -------------------------------------------------------------------------
 * Cache invalidation
 * ---------------------------------------------------------------------- */

function wkcal_flush_cache() {
	update_option( WKCAL_CACHE_OPTION, str_replace( '.', '', (string) microtime( true ) ) );
}

function wkcal_flush_cache_on_meta( $meta_id, $object_id, $meta_key ) {
	if ( strpos( (string) $meta_key, '_piecal_' ) === 0 ) {
		wkcal_flush_cache();
	}
}

add_action( 'save_post_post', 'wkcal_flush_cache' );
add_action( 'rest_after_insert_post', 'wkcal_flush_cache' );
add_action( 'deleted_post', 'wkcal_flush_cache' );
add_action( 'trashed_post', 'wkcal_flush_cache' );
add_action( 'untrashed_post', 'wkcal_flush_cache' );
add_action( 'added_post_meta', 'wkcal_flush_cache_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'wkcal_flush_cache_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'wkcal_flush_cache_on_meta', 10, 3 );

/* -------------------------------------------------------------------------
 * Rendering
 * ---------------------------------------------------------------------- */

function wkcal_render_block( $attributes ) {
	$settings = array(
		'title'          => isset( $attributes['title'] ) ? $attributes['title'] : 'Kalendarium',
		'target_url'     => isset( $attributes['targetUrl'] ) ? $attributes['targetUrl'] : '',
		'pass_date'      => ! isset( $attributes['passDate'] ) || $attributes['passDate'],
		'week_starts_on' => isset( $attributes['weekStartsOn'] ) ? (int) $attributes['weekStartsOn'] : 0,
		'accent_color'   => isset( $attributes['accentColor'] ) ? $attributes['accentColor'] : '',
		'today_color'    => isset( $attributes['todayColor'] ) ? $attributes['todayColor'] : '',
		'show_today'     => ! isset( $attributes['showToday'] ) || $attributes['showToday'],
		'today_limit'    => isset( $attributes['todayLimit'] ) ? (int) $attributes['todayLimit'] : 3,
		'hide_empty'     => ! empty( $attributes['hideTodayIfEmpty'] ),
	);

	// In the editor preview the outer wrapper (with colors, spacing) is added by the editor itself.
	$is_editor_preview = defined( 'REST_REQUEST' ) && REST_REQUEST;

	return wkcal_render( $settings, ! $is_editor_preview );
}

function wkcal_render_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'title'      => 'Kalendarium',
			'url'        => '',
			'pass_date'  => '1',
			'week_start' => '0',
			'accent'     => '',
			'today'      => '',
			'events'     => '1',
			'limit'      => '3',
			'hide_empty' => '0',
		),
		$atts,
		'week_calendar'
	);

	wp_enqueue_style( 'week-calendar-strip-style' );
	wp_enqueue_script( 'week-calendar-strip-view-script' );

	return wkcal_render(
		array(
			'title'          => $atts['title'],
			'target_url'     => $atts['url'],
			'pass_date'      => $atts['pass_date'] !== '0',
			'week_starts_on' => (int) $atts['week_start'],
			'accent_color'   => $atts['accent'],
			'today_color'    => $atts['today'],
			'show_today'     => $atts['events'] !== '0',
			'today_limit'    => (int) $atts['limit'],
			'hide_empty'     => $atts['hide_empty'] === '1',
		),
		false
	);
}

function wkcal_render( array $settings, $use_block_wrapper ) {
	global $wp_locale;

	$week_starts_on = $settings['week_starts_on'] === 1 ? 1 : 0;
	$days           = wkcal_get_week_days( $week_starts_on );
	$events         = wkcal_get_events_by_day( $days );
	$today          = ( new DateTimeImmutable( 'today', wp_timezone() ) )->format( 'Y-m-d' );
	$target_url     = esc_url_raw( wkcal_resolve_url( $settings['target_url'] ) );
	$tag            = $target_url !== '' ? 'a' : 'span';

	$style = '';
	$color = wkcal_sanitize_color( $settings['accent_color'] );
	if ( $color !== '' ) {
		$style .= '--wkcal-accent:' . $color . ';';
	}
	$color = wkcal_sanitize_color( $settings['today_color'] );
	if ( $color !== '' ) {
		$style .= '--wkcal-today-bg:' . $color . ';';
	}

	if ( $use_block_wrapper ) {
		$wrapper = array( 'class' => 'wkcal' );
		if ( $style !== '' ) {
			$wrapper['style'] = $style;
		}
		$wrapper_attributes = get_block_wrapper_attributes( $wrapper );
	} else {
		$wrapper_attributes = 'class="wkcal"' . ( $style !== '' ? ' style="' . esc_attr( $style ) . '"' : '' );
	}

	$html = '<div ' . $wrapper_attributes . '>';

	$title = trim( (string) $settings['title'] );
	if ( $title !== '' ) {
		$html .= sprintf(
			'<%1$s class="wkcal__title"%2$s>%3$s</%1$s>',
			$tag,
			$target_url !== '' ? ' href="' . esc_url( $target_url ) . '"' : '',
			esc_html( $title )
		);
	}

	$html .= '<div class="wkcal__grid">';

	foreach ( $days as $day ) {
		$key      = $day->format( 'Y-m-d' );
		$count    = $events[ $key ]['count'];
		$weekday  = $wp_locale->get_weekday( (int) $day->format( 'w' ) );
		$initial  = $wp_locale->get_weekday_initial( $weekday );
		$label    = wp_date( 'l, j F', $day->getTimestamp() );
		$classes  = 'wkcal__day';
		$classes .= $key === $today ? ' is-today' : '';
		$classes .= $count > 0 ? ' has-events' : '';

		if ( $count > 0 ) {
			$label .= ' – ' . $count . ' ' . wkcal_events_noun( $count );
		}

		$href = '';
		if ( $target_url !== '' ) {
			$url  = $settings['pass_date'] ? add_query_arg( WKCAL_DATE_PARAM, $key, $target_url ) : $target_url;
			$href = ' href="' . esc_url( $url ) . '"';
		}

		$html .= sprintf(
			'<%1$s class="%2$s"%3$s data-date="%4$s" aria-label="%5$s"%6$s>',
			$tag,
			esc_attr( $classes ),
			$href,
			esc_attr( $key ),
			esc_attr( $label ),
			$count > 0 ? ' title="' . esc_attr( implode( "\n", $events[ $key ]['titles'] ) ) . '"' : ''
		);
		$html .= '<span class="wkcal__dow" aria-hidden="true">' . esc_html( $initial ) . '</span>';
		$html .= '<span class="wkcal__num" aria-hidden="true">' . esc_html( $day->format( 'j' ) );
		if ( $count > 0 ) {
			$html .= '<span class="wkcal__count">' . (int) $count . '</span>';
		}
		$html .= '</span></' . $tag . '>';
	}

	$html .= '</div>';

	if ( ! empty( $settings['show_today'] ) ) {
		$html .= wkcal_render_day_events( $days, $events, $today, $settings, $target_url );
	}

	$html .= '</div>';

	return $html;
}

/**
 * Event lists under the grid: one panel per day of the week, only today's visible.
 * view.js switches the visible panel by the visitor's date, so the list stays correct with full-page caching.
 *
 * @param DateTimeImmutable[] $days
 */
function wkcal_render_day_events( array $days, array $events, $today, array $settings, $target_url ) {
	$limit      = max( 1, min( 10, (int) $settings['today_limit'] ) );
	$hide_empty = ! empty( $settings['hide_empty'] );
	$html       = '';

	foreach ( $days as $day ) {
		$key        = $day->format( 'Y-m-d' );
		$day_events = $events[ $key ]['events'];
		$total      = count( $day_events );
		// "+1 więcej" would take as much room as the event itself, so one extra event is listed instead.
		$shown      = $total <= $limit + 1 ? $total : $limit;
		if ( $total === 0 && $hide_empty ) {
			continue;
		}

		$html .= '<div class="wkcal__today" data-date="' . esc_attr( $key ) . '"' . ( $key === $today ? '' : ' hidden' ) . '>';
		$html .= '<div class="wkcal__today-head">Dziś · ' . esc_html( wp_date( 'l, j F', $day->getTimestamp() ) ) . '</div>';

		if ( $total === 0 ) {
			$html .= '<p class="wkcal__empty">Brak zaplanowanych wydarzeń.</p>';
		} else {
			$html .= '<ul class="wkcal__events">';
			foreach ( array_slice( $day_events, 0, $shown ) as $event ) {
				$html .= '<li class="wkcal__event"><a href="' . esc_url( $event['url'] ) . '">';
				$html .= '<span class="wkcal__time">' . esc_html( $event['time'] ) . '</span>';
				$html .= '<span class="wkcal__event-title">' . esc_html( $event['title'] ) . '</span>';
				$html .= '</a></li>';
			}
			$html .= '</ul>';

			if ( $total > $shown ) {
				$more = '+' . ( $total - $shown ) . ' więcej';
				if ( $target_url !== '' ) {
					$url   = $settings['pass_date'] ? add_query_arg( WKCAL_DATE_PARAM, $key, $target_url ) : $target_url;
					$html .= '<a class="wkcal__more" href="' . esc_url( $url ) . '">' . esc_html( $more ) . ' — zobacz w kalendarzu ›</a>';
				} else {
					$html .= '<span class="wkcal__more">' . esc_html( $more ) . '</span>';
				}
			}
		}

		$html .= '</div>';
	}

	return $html;
}

/**
 * Polish plural form of "event" for the given number.
 */
function wkcal_events_noun( $count ) {
	$count = (int) $count;
	if ( $count === 1 ) {
		return 'wydarzenie';
	}
	$mod10  = $count % 10;
	$mod100 = $count % 100;
	if ( $mod10 >= 2 && $mod10 <= 4 && ( $mod100 < 12 || $mod100 > 14 ) ) {
		return 'wydarzenia';
	}
	return 'wydarzeń';
}

function wkcal_sanitize_color( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([0-9.,%\s\/a-z]+\)|var\(--[a-z0-9-]+\))$/i', $value ) ) {
		return $value;
	}
	return '';
}

/**
 * Turns the configured target into a full URL. Accepted forms:
 * full URL, page/post ID ("27704", "page_id=27704", "?p=12"), query string, path relative to the site address.
 */
function wkcal_resolve_url( $value ) {
	$value = trim( (string) $value );
	if ( $value === '' ) {
		return '';
	}
	if ( preg_match( '/^\??(?:page_id|p)=(\d+)$/', $value, $match ) || preg_match( '/^(\d+)$/', $value, $match ) ) {
		$permalink = get_permalink( (int) $match[1] );
		if ( $permalink ) {
			return $permalink;
		}
	}
	if ( preg_match( '#^([a-z][a-z0-9+.\-]*:)?//#i', $value ) || $value[0] === '#' ) {
		return $value;
	}
	if ( $value[0] === '?' ) {
		return home_url( '/' . $value );
	}
	if ( preg_match( '/^[\w\-]+=/', $value ) ) {
		return home_url( '/?' . $value );
	}
	return home_url( '/' . ltrim( $value, '/' ) );
}

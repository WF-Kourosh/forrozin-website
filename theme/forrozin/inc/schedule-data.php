<?php
/**
 * Schedule data: turns course series and events into one dated list.
 *
 * The same shape is printed as JSON for assets/js/schedule.js, which re-renders it against the
 * visitor's own date. The PHP helpers here render the first state on the server.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Today in Freiburg, as Y-m-d. Fixed to Europe/Berlin (like schedule.js), so the page and the script
 * agree even if the site's own timezone setting is UTC or a fixed offset.
 */
function fz_today() {
	return wp_date( 'Y-m-d', null, new DateTimeZone( 'Europe/Berlin' ) );
}

/** usort() that keeps equal items in their order, also on PHP 7.4 (stable sorting came with PHP 8.0). */
function fz_usort( array &$list, callable $cmp ) {
	$i = 0;
	foreach ( $list as $k => $v ) {
		$list[ $k ] = array( $i++, $v );
	}
	usort( $list, function ( $a, $b ) use ( $cmp ) {
		$r = $cmp( $a[1], $b[1] );
		return 0 !== $r ? $r : $a[0] - $b[0];
	} );
	foreach ( $list as $k => $v ) {
		$list[ $k ] = $v[1];
	}
}

function fz_weekday_label( $key, $long = true ) {
	$long_names  = array( 'mon' => 'Montag', 'tue' => 'Dienstag', 'wed' => 'Mittwoch', 'thu' => 'Donnerstag', 'fri' => 'Freitag', 'sat' => 'Samstag', 'sun' => 'Sonntag' );
	$short_names = array( 'mon' => 'Mo', 'tue' => 'Di', 'wed' => 'Mi', 'thu' => 'Do', 'fri' => 'Fr', 'sat' => 'Sa', 'sun' => 'So' );
	$list        = $long ? $long_names : $short_names;
	return isset( $list[ $key ] ) ? $list[ $key ] : '';
}

function fz_level_label( $lv ) {
	if ( 'all' === $lv ) {
		return 'Alle';
	}
	if ( 'gaf' === $lv ) {
		return 'Drop-in';
	}
	return 'Level ' . $lv;
}

/** "Di 24.11." style date. */
function fz_short_date( $ymd, $with_weekday = true ) {
	$ts = fz_is_date( $ymd ) ? strtotime( $ymd . ' 12:00:00' ) : false; // '' would otherwise give today
	if ( ! $ts ) {
		return '';
	}
	$wd = array( 'So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa' );
	return ( $with_weekday ? $wd[ (int) gmdate( 'w', $ts ) ] . ' ' : '' ) . gmdate( 'd.m.', $ts );
}

function fz_json_list( $raw ) {
	$list = json_decode( (string) $raw, true );
	return is_array( $list ) ? $list : array();
}

/**
 * A JSON list of rows (dates, entries, periods), each row a flat map of strings. Anything else is
 * dropped, so a hand-made or broken value can never reach string functions as an array (a fatal
 * TypeError in PHP 8).
 */
function fz_json_rows( $raw ) {
	$rows = array();
	foreach ( fz_json_list( $raw ) as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$clean = array();
		foreach ( $row as $k => $v ) {
			if ( is_string( $k ) && ( is_scalar( $v ) || null === $v ) ) {
				$clean[ $k ] = is_bool( $v ) ? ( $v ? '1' : '' ) : (string) $v;
			}
		}
		if ( $clean ) {
			$rows[] = $clean; // a row with nothing usable left is dropped
		}
	}
	return $rows;
}

/** A JSON list of attachment IDs. */
function fz_json_ids( $raw ) {
	return array_values( array_filter( array_map( 'intval', array_filter( fz_json_list( $raw ), 'is_numeric' ) ) ) );
}

/** "2026-12-22": the format and a real calendar day. */
function fz_is_date( $d ) {
	return is_string( $d ) && preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $d, $p ) && checkdate( (int) $p[2], (int) $p[3], (int) $p[1] );
}

/** One course series in the shape schedule.js expects. */
function fz_course_from_post( $post ) {
	$m     = function ( $key ) use ( $post ) {
		return get_post_meta( $post->ID, $key, true );
	};
	$dates = array();
	foreach ( fz_json_rows( $m( 'fz_dates' ) ) as $row ) {
		if ( ! isset( $row['date'] ) || ! fz_is_date( $row['date'] ) ) {
			continue;
		}
		$d      = array( 'date' => $row['date'] );
		$status = isset( $row['status'] ) ? $row['status'] : 'ok';
		$note   = isset( $row['note'] ) ? trim( (string) $row['note'] ) : '';
		if ( 'cancel' === $status ) {
			$d['cancel'] = '' !== $note ? $note : 'entfällt';
		} elseif ( 'swap' === $status ) {
			$d['swap'] = '' !== $note ? $note : 'geändert';
		}
		if ( ! empty( $row['theme'] ) ) {
			$d['theme'] = (string) $row['theme'];
		}
		if ( ! empty( $row['flag'] ) ) {
			$d['flag'] = true;
		}
		$dates[] = $d;
	}
	fz_usort( $dates, function ( $a, $b ) {
		return strcmp( $a['date'], $b['date'] );
	} );
	$place = (string) $m( 'fz_place' );
	$room  = (string) $m( 'fz_room' );
	$ext   = esc_url_raw( (string) $m( 'fz_ext_url' ), array( 'http', 'https' ) ); // no javascript: links
	return array(
		'id'      => $post->post_name,
		'day'     => (string) $m( 'fz_weekday' ),
		'start'   => (string) $m( 'fz_start' ),
		'end'     => (string) $m( 'fz_end' ),
		'name'    => fz_plain_title( $post ),
		'who'     => (string) $m( 'fz_teachers' ),
		'place'   => $room ? $place . ' · ' . $room : $place,
		'venue'   => $place,
		'lv'      => (string) $m( 'fz_level' ),
		'starter' => rest_sanitize_boolean( $m( 'fz_starter' ) ),
		'dates'   => $dates,
		'ext'     => '' === $ext ? null : array(
			'label' => (string) $m( 'fz_ext_label' ),
			'url'   => $ext,
			'note'  => (string) $m( 'fz_ext_note' ),
		),
	);
}

/** One special event in the shape schedule.js expects. */
function fz_special_from_post( $post ) {
	$m       = function ( $key ) use ( $post ) {
		return get_post_meta( $post->ID, $key, true );
	};
	$entries = array();
	$place   = (string) $m( 'fz_place' );
	foreach ( fz_json_rows( $m( 'fz_entries' ) ) as $row ) {
		if ( ! isset( $row['date'] ) || ! fz_is_date( $row['date'] ) ) {
			continue;
		}
		$title     = isset( $row['title'] ) ? trim( (string) $row['title'] ) : '';
		$entries[] = array(
			'date'  => (string) $row['date'],
			'time'  => isset( $row['time'] ) ? (string) $row['time'] : '',
			'name'  => '' !== $title ? $title : fz_plain_title( $post ), // an empty title means "the event's own title"
			'who'   => isset( $row['note'] ) ? (string) $row['note'] : '',
			'place' => $place,
		);
	}
	fz_usort( $entries, function ( $a, $b ) {
		return strcmp( $a['date'] . $a['time'], $b['date'] . $b['time'] );
	} );
	$end      = fz_is_date( $m( 'fz_end' ) ) ? (string) $m( 'fz_end' ) : '';
	$count    = fz_is_date( $m( 'fz_count_from' ) ) ? (string) $m( 'fz_count_from' ) : '';
	$announce = fz_is_date( $m( 'fz_announce' ) ) ? (string) $m( 'fz_announce' ) : '';
	$first    = $entries ? $entries[0]['date'] : '';
	$last     = $entries ? $entries[ count( $entries ) - 1 ]['date'] : '';
	/* Missing days fall back to each other and to the calendar entries, never to "" (which would sort before every date). */
	$count    = $count ? $count : ( $first ? $first : $end );
	$end      = $end ? $end : max( $last, $count ); // never before the first day (e.g. only a pre-party entered)
	/* No "Ankündigen ab": announce from the day it was published. */
	$announce = $announce ? $announce : get_post_time( 'Y-m-d', false, $post );

	/*
	 * When the event sits at the top. Extra periods come first, so their label wins where they
	 * overlap the automatic "X days before" period (the editor preview shows it the same way).
	 */
	$top = array();
	foreach ( fz_json_rows( $m( 'fz_top_extra' ) ) as $row ) {
		if ( ! isset( $row['from'], $row['to'] ) || ! fz_is_date( $row['from'] ) || ! fz_is_date( $row['to'] ) ) {
			continue;
		}
		$top[] = array( 'from' => (string) $row['from'], 'to' => (string) $row['to'], 'label' => isset( $row['label'] ) ? trim( (string) $row['label'] ) : '' );
	}
	$days = '' === (string) $m( 'fz_top_days' ) ? 7 : (int) $m( 'fz_top_days' );
	if ( $days > 0 && $count && $end ) {
		$top[] = array( 'from' => gmdate( 'Y-m-d', strtotime( $count . ' 12:00:00' ) - $days * DAY_IN_SECONDS ), 'to' => $end, 'label' => '' );
	}
	return array(
		'id'        => $post->post_name,
		'title'     => fz_plain_title( $post ),
		'when'      => (string) $m( 'fz_when' ),
		'style'     => (string) $m( 'fz_style' ),
		'announce'  => $announce,
		'top'       => $top,
		'countFrom' => $count,
		'end'       => $end,
		'soldOut'   => rest_sanitize_boolean( $m( 'fz_sold_out' ) ),
		'archive'   => rest_sanitize_boolean( $m( 'fz_archive' ) ),
		'url'       => get_permalink( $post ),
		'pid'       => $post->ID,
		'flyerIds'  => fz_json_ids( $m( 'fz_flyers' ) ), // turned into images only where shown (fz_special_flyers)
		'entries'   => $entries,
	);
}

function fz_courses_data() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$posts = get_posts( array(
		'post_type'      => 'fz_course',
		'post_status'    => 'publish',
		'fz_internal'    => true, // the theme picks what is public itself (see post-types.php)
		'has_password'   => false, // password-protected = not public yet
		'posts_per_page' => -1,
		'no_found_rows'  => true,
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	) );
	$cache = array_map( 'fz_course_from_post', $posts );
	/* By start time, so each day reads top to bottom (fz_usort is stable: equal times keep the order above). */
	fz_usort( $cache, function ( $a, $b ) {
		return strcmp( $a['start'], $b['start'] );
	} );
	return $cache;
}

/** Flyers of one event as image data, for where they are shown (homepage section, event page). */
function fz_special_flyers( $s ) {
	return fz_flyers_data( $s['flyerIds'], get_post( $s['pid'] ) ); // no flyers: the featured image
}

function fz_specials_data() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	/* All events: past ones stay published for the archive, so a cap would drop the newest ones. */
	$posts = get_posts( array(
		'post_type'      => 'fz_event',
		'post_status'    => 'publish',
		'fz_internal'    => true, // the theme picks what is public itself (see post-types.php)
		'has_password'   => false, // password-protected = not public yet
		'posts_per_page' => -1,
		'no_found_rows'  => true,
	) );
	$cache = array_map( 'fz_special_from_post', $posts );
	fz_usort( $cache, function ( $a, $b ) {
		return strcmp( $a['countFrom'], $b['countFrom'] );
	} );
	return $cache;
}

/**
 * Events this page may contain. The showcase keeps every event so the date simulator can travel in
 * time. The real site leaves out events that are not announced yet (so a surprise does not leak
 * through the page source) and, outside the archive list, events that are over.
 */
function fz_public_specials( $today, $with_past = true ) {
	if ( fz_demo_mode() ) {
		return fz_specials_data();
	}
	return array_values( array_filter( fz_specials_data(), function ( $s ) use ( $today, $with_past ) {
		return $s['announce'] <= $today && ( $with_past || $s['end'] >= $today );
	} ) );
}

function fz_visible( $s, $today ) {
	return '' !== $s['end'] && $s['announce'] <= $today && $today <= $s['end'];
}

/** The top period that contains $today, or null. */
function fz_top_range( $s, $today ) {
	foreach ( $s['top'] as $r ) {
		if ( $r['from'] <= $today && $today <= $r['to'] ) {
			return $r;
		}
	}
	return null;
}

function fz_promoted( $s, $today ) {
	return fz_visible( $s, $today ) && null !== fz_top_range( $s, $today );
}

/** Flyers as plain data: attachment IDs to image URLs. Falls back to the featured image. */
function fz_flyers_data( $ids, $post = null ) {
	$ids = array_filter( array_map( 'intval', (array) $ids ) );
	if ( ! $ids && $post && has_post_thumbnail( $post ) ) {
		$ids = array( (int) get_post_thumbnail_id( $post ) );
	}
	if ( count( $ids ) > 1 ) {
		_prime_post_caches( $ids, false, true ); // all attachments and their meta in two queries
	}
	$out = array();
	foreach ( $ids as $id ) {
		$full  = wp_get_attachment_image_src( $id, 'full' );
		$thumb = wp_get_attachment_image_src( $id, 'medium_large' );
		if ( ! $full ) {
			continue;
		}
		$alt   = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		$out[] = array(
			'id'    => $id,
			'full'  => $full[0],
			'w'     => (int) $full[1],
			'h'     => (int) $full[2],
			'thumb' => $thumb ? $thumb[0] : $full[0],
			'alt'   => '' !== $alt ? $alt : fz_plain_title( $id ),
			'file'  => basename( (string) get_attached_file( $id ) ),
		);
	}
	return $out;
}

/** Every dated entry (course sessions and event entries), sorted by date and time. */
function fz_all_entries( $today = null ) {
	$today = $today ? $today : fz_today();
	$out = array();
	foreach ( fz_courses_data() as $c ) {
		if ( ! empty( $c['ext'] ) ) {
			continue; // External courses (Unisport) get their own compact line, not agenda rows.
		}
		foreach ( $c['dates'] as $d ) {
			$out[] = array(
				'date'   => $d['date'],
				'time'   => $c['start'] . '–' . $c['end'],
				'sort'   => $c['start'],
				'name'   => $c['name'],
				'who'    => $c['who'],
				'place'  => $c['place'],
				'lv'     => $c['lv'],
				'cancel' => isset( $d['cancel'] ) ? $d['cancel'] : '',
				'swap'   => isset( $d['swap'] ) ? $d['swap'] : '',
				'theme'  => isset( $d['theme'] ) ? $d['theme'] : '',
			);
		}
	}
	foreach ( fz_specials_data() as $s ) {
		if ( $s['announce'] > $today ) {
			continue; // not announced yet: keep its dates out of the agenda and "Als Nächstes"
		}
		foreach ( $s['entries'] as $e ) {
			if ( '' !== $s['end'] && $e['date'] > $s['end'] ) {
				continue; // after the last day (e.g. the event was shortened): not a real date any more
			}
			$out[] = array_merge( $e, array(
				'sort'   => str_replace( 'ab ', '', $e['time'] ),
				'lv'     => 'special',
				'cancel' => '',
				'swap'   => '',
				'theme'  => '',
				'href'   => '#' . fz_event_anchor( $s ),
			) );
		}
	}
	fz_usort( $out, function ( $a, $b ) {
		return strcmp( $a['date'] . $a['sort'], $b['date'] . $b['sort'] );
	} );
	return $out;
}

/** The next entry that actually takes place. */
function fz_next_entry( $today ) {
	foreach ( fz_all_entries( $today ) as $e ) {
		if ( $e['date'] >= $today && '' === $e['cancel'] ) {
			return $e;
		}
	}
	return null;
}

/** Anchor of an event's section, e.g. "event-festival-2026". Prefixed so a slug like "kurse" cannot clash with the page's own sections. */
function fz_event_anchor( $s ) {
	return 'event-' . $s['id'];
}

/** The running course series: weekdays ("Di", "Do") and last date. null if it is over. Same as core.series in schedule.js. */
function fz_running_series( $today ) {
	$days  = array();
	$last  = '';
	$first = '';
	foreach ( fz_courses_data() as $c ) {
		if ( $c['ext'] || in_array( $c['lv'], array( 'all', 'gaf' ), true ) ) {
			continue;
		}
		foreach ( $c['dates'] as $x ) {
			if ( ! empty( $x['cancel'] ) ) {
				continue;
			}
			$first = ( '' === $first || $x['date'] < $first ) ? $x['date'] : $first;
			if ( $x['date'] >= $today ) {
				$days[ $c['day'] ] = true;
				$last              = max( $last, $x['date'] );
			}
		}
	}
	if ( '' === $last ) {
		return null;
	}
	$order = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );
	$names = array();
	foreach ( $order as $d ) {
		if ( isset( $days[ $d ] ) ) {
			$names[] = fz_weekday_label( $d, false );
		}
	}
	/* started: false while the series is entered but has not begun yet */
	return array( 'days' => $names, 'first' => $first, 'last' => $last, 'started' => $first <= $today );
}

/**
 * The site is German. If WordPress runs without the German language pack (e.g. the local build),
 * still print German month and weekday names in dates.
 */
add_filter( 'wp_date', function ( $date ) {
	if ( 0 !== strpos( determine_locale(), 'de' ) || is_textdomain_loaded( 'default' ) ) {
		/* Not German (e.g. an admin who set their profile to English), or the German pack is installed. */
		return $date;
	}
	static $map = null;
	if ( null === $map ) {
		$map = array_combine(
			array( 'January', 'February', 'March', 'May', 'June', 'July', 'October', 'December', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ),
			array( 'Januar', 'Februar', 'März', 'Mai', 'Juni', 'Juli', 'Oktober', 'Dezember', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag' )
		);
	}
	return strtr( $date, $map );
} );

/** Post title as plain text (get_the_title() returns HTML entities such as &amp; and &#8211;). */
function fz_plain_title( $post ) {
	return html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

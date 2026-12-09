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

/** Today in the site's timezone, as Y-m-d. */
function fz_today() {
	return wp_date( 'Y-m-d' );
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
	$ts = strtotime( $ymd . ' 12:00:00' );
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

/** One course series in the shape schedule.js expects. */
function fz_course_from_post( $post ) {
	$m     = function ( $key ) use ( $post ) {
		return get_post_meta( $post->ID, $key, true );
	};
	$dates = array();
	foreach ( fz_json_list( $m( 'fz_dates' ) ) as $row ) {
		if ( empty( $row['date'] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $row['date'] ) ) {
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
	usort( $dates, function ( $a, $b ) {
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
		'starter' => (bool) $m( 'fz_starter' ),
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
	foreach ( fz_json_list( $m( 'fz_entries' ) ) as $row ) {
		if ( empty( $row['date'] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $row['date'] ) ) {
			continue;
		}
		$entries[] = array(
			'date'  => (string) $row['date'],
			'time'  => isset( $row['time'] ) ? (string) $row['time'] : '',
			'name'  => isset( $row['title'] ) ? (string) $row['title'] : fz_plain_title( $post ),
			'who'   => isset( $row['note'] ) ? (string) $row['note'] : '',
			'place' => $place,
		);
	}
	$end      = (string) $m( 'fz_end' );
	$count    = (string) $m( 'fz_count_from' );
	$announce = (string) $m( 'fz_announce' );
	$first    = $entries ? $entries[0]['date'] : $end;
	$count    = $count ? $count : $first;
	$end      = $end ? $end : $first;

	/* When the event sits at the top: "X days before" until the last day, plus optional extra periods. */
	$top  = array();
	$days = '' === (string) $m( 'fz_top_days' ) ? 7 : (int) $m( 'fz_top_days' );
	if ( $days > 0 && $count ) {
		$top[] = array( 'from' => gmdate( 'Y-m-d', strtotime( $count . ' 12:00:00' ) - $days * DAY_IN_SECONDS ), 'to' => $end, 'label' => '' );
	}
	foreach ( fz_json_list( $m( 'fz_top_extra' ) ) as $row ) {
		if ( empty( $row['from'] ) || empty( $row['to'] ) ) {
			continue;
		}
		$top[] = array( 'from' => (string) $row['from'], 'to' => (string) $row['to'], 'label' => isset( $row['label'] ) ? trim( (string) $row['label'] ) : '' );
	}
	return array(
		'id'        => $post->post_name,
		'title'     => fz_plain_title( $post ),
		'when'      => (string) $m( 'fz_when' ),
		'style'     => (string) $m( 'fz_style' ),
		'announce'  => $announce ? $announce : $first,
		'top'       => $top,
		'countFrom' => $count,
		'end'       => $end,
		'soldOut'   => (bool) $m( 'fz_sold_out' ),
		'archive'   => (bool) $m( 'fz_archive' ),
		'url'       => get_permalink( $post ),
		'flyers'    => fz_flyers_data( fz_json_list( $m( 'fz_flyers' ) ), $post ),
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
		'posts_per_page' => 100,
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	) );
	$cache = array_map( 'fz_course_from_post', $posts );
	return $cache;
}

function fz_specials_data() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$posts = get_posts( array(
		'post_type'      => 'fz_event',
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'orderby'        => 'date',
		'order'          => 'ASC',
	) );
	$cache = array_map( 'fz_special_from_post', $posts );
	usort( $cache, function ( $a, $b ) {
		return strcmp( $a['countFrom'], $b['countFrom'] );
	} );
	return $cache;
}

function fz_visible( $s, $today ) {
	return $s['announce'] <= $today && $today <= $s['end'];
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
			'alt'   => '' !== $alt ? $alt : get_the_title( $id ),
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
			$out[] = array_merge( $e, array(
				'sort'   => str_replace( 'ab ', '', $e['time'] ),
				'lv'     => 'special',
				'cancel' => '',
				'swap'   => '',
				'theme'  => '',
				'href'   => '#' . $s['id'],
			) );
		}
	}
	usort( $out, function ( $a, $b ) {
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

/**
 * The site is German. If WordPress runs without the German language pack (e.g. the local build),
 * still print German month and weekday names in dates.
 */
add_filter( 'wp_date', function ( $date ) {
	if ( 0 === strpos( determine_locale(), 'de' ) && is_textdomain_loaded( 'default' ) ) {
		return $date; // German language pack installed: WordPress translates by itself.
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

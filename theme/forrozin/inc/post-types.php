<?php
/**
 * Content types: course series (Kursreihen) and special events (Sonder-Events).
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'fz_course', array(
		'labels'        => array(
			'name'               => 'Kursreihen',
			'singular_name'      => 'Kursreihe',
			'add_new'            => 'Neue Kursreihe',
			'add_new_item'       => 'Neue Kursreihe anlegen',
			'edit_item'          => 'Kursreihe bearbeiten',
			'all_items'          => 'Alle Kursreihen',
			'search_items'       => 'Kursreihen durchsuchen',
			'not_found'          => 'Keine Kursreihen gefunden',
			'menu_name'          => 'Kurse',
		),
		'description'   => 'Ein Kurs mit festem Wochentag, Uhrzeit und einer Liste von Terminen. Ausfälle werden pro Termin eingetragen.',
		'public'        => false,
		'show_ui'       => true,
		'show_in_rest'  => true,
		'menu_position' => 5,
		'menu_icon'     => 'dashicons-calendar-alt',
		/* 'editor' is needed for the block editor (and with it the sidebar panel in editor-panel.js). */
		'supports'      => array( 'title', 'editor', 'custom-fields', 'page-attributes' ),
		'template'      => array( array( 'core/paragraph', array( 'placeholder' => 'Hier musst du nichts schreiben: Uhrzeit, Ort und alle Termine stehen rechts in der Seitenleiste.' ) ) ),
		'template_lock' => 'all',
	) );

	register_post_type( 'fz_event', array(
		'labels'        => array(
			'name'               => 'Sonder-Events',
			'singular_name'      => 'Sonder-Event',
			'add_new'            => 'Neues Event',
			'add_new_item'       => 'Neues Sonder-Event anlegen',
			'edit_item'          => 'Sonder-Event bearbeiten',
			'all_items'          => 'Alle Sonder-Events',
			'not_found'          => 'Keine Sonder-Events gefunden',
			'menu_name'          => 'Events & Festivals',
		),
		'description'   => 'Festivals, Partys, Workshops: erscheinen ab dem Ankündigungsdatum auf der Startseite, rutschen ab "Hervorheben ab" nach oben und verschwinden nach dem Enddatum von selbst.',
		'public'        => true,
		'show_in_rest'  => true,
		'has_archive'   => false,
		'rewrite'       => array( 'slug' => 'events' ),
		'menu_position' => 6,
		'menu_icon'     => 'dashicons-megaphone',
		'supports'      => array( 'title', 'editor', 'excerpt', 'custom-fields', 'thumbnail' ),
	) );
} );

/* After the theme is switched on, rebuild the permalinks once so /events/… works without re-saving the settings. */
add_action( 'after_switch_theme', function () {
	update_option( 'fz_flush_rewrite', 1 );
} );
add_action( 'init', function () {
	if ( get_option( 'fz_flush_rewrite' ) ) {
		flush_rewrite_rules();
		delete_option( 'fz_flush_rewrite' );
	}
}, 99 );

/** Admin list columns so volunteers see the important dates without opening each entry. */
add_filter( 'manage_fz_course_posts_columns', function ( $cols ) {
	return array(
		'cb'       => $cols['cb'],
		'title'    => 'Kursreihe',
		'fz_when'  => 'Wann',
		'fz_level' => 'Level',
		'fz_next'  => 'Nächster Termin',
	);
} );
add_action( 'manage_fz_course_posts_custom_column', function ( $col, $post_id ) {
	static $cache = array(); // one build per row, not one per column
	if ( ! isset( $cache[ $post_id ] ) ) {
		$cache[ $post_id ] = fz_course_from_post( get_post( $post_id ) );
	}
	$c = $cache[ $post_id ];
	if ( 'fz_when' === $col ) {
		echo esc_html( fz_weekday_label( $c['day'] ) . ' ' . $c['start'] . '–' . $c['end'] . ' · ' . $c['place'] );
	} elseif ( 'fz_level' === $col ) {
		echo esc_html( fz_level_label( $c['lv'] ) );
	} elseif ( 'fz_next' === $col ) {
		$today = fz_today();
		$next  = '';
		foreach ( $c['dates'] as $d ) {
			if ( $d['date'] >= $today && empty( $d['cancel'] ) ) {
				$next = $d['date'];
				break;
			}
		}
		echo $next ? esc_html( fz_short_date( $next ) ) : '<span style="color:#888">abgeschlossen</span>';
	}
}, 10, 2 );

add_filter( 'manage_fz_event_posts_columns', function ( $cols ) {
	return array(
		'cb'         => $cols['cb'],
		'title'      => 'Event',
		'fz_when'    => 'Wann',
		'fz_status'  => 'Auf der Startseite',
	);
} );
add_action( 'manage_fz_event_posts_custom_column', function ( $col, $post_id ) {
	static $cache = array(); // one build per row, not one per column
	if ( ! isset( $cache[ $post_id ] ) ) {
		$cache[ $post_id ] = fz_special_from_post( get_post( $post_id ) );
	}
	$s = $cache[ $post_id ];
	if ( 'fz_when' === $col ) {
		echo esc_html( $s['when'] );
	} elseif ( 'fz_status' === $col ) {
		$today = fz_today();
		if ( 'publish' !== get_post_status( $post_id ) ) {
			echo '<span style="color:#888">noch nicht veröffentlicht</span>';
		} elseif ( '' === $s['end'] ) {
			echo '<span style="color:#b32d2e">noch ohne Datum</span>';
		} elseif ( $today > $s['end'] ) {
			echo $s['archive'] ? 'vorbei (im Archiv)' : 'vorbei';
		} elseif ( fz_promoted( $s, $today ) ) {
			echo '<strong>ganz oben</strong>';
		} elseif ( fz_visible( $s, $today ) ) {
			echo 'unter den Kursen';
		} else {
			echo esc_html( 'ab ' . fz_short_date( $s['announce'] ) );
		}
	}
}, 10, 2 );

/*
 * Events that are published but not announced yet ("Ankündigen ab" in the future) stay out of
 * public view on the real site: their page, search, the sitemap and the REST API. People who can
 * edit the event still see it. The showcase (demo mode) keeps them, for the date simulator.
 */
function fz_unannounced_event_ids() {
	static $ids = null;
	if ( null === $ids ) {
		$ids   = array();
		$today = fz_today();
		if ( ! fz_demo_mode() ) {
			foreach ( fz_specials_data() as $s ) {
				if ( $s['announce'] > $today ) {
					$ids[] = (int) $s['pid'];
				}
			}
		}
	}
	return $ids;
}

function fz_hidden_from_public( $post_id ) {
	return in_array( (int) $post_id, fz_unannounced_event_ids(), true ) && ! current_user_can( 'edit_post', $post_id );
}

add_action( 'template_redirect', function () {
	if ( is_singular( 'fz_event' ) && fz_hidden_from_public( get_queried_object_id() ) ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() && ! current_user_can( 'edit_others_posts' ) && fz_unannounced_event_ids() ) {
		$q->set( 'post__not_in', array_merge( (array) $q->get( 'post__not_in' ), fz_unannounced_event_ids() ) );
	}
} );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'fz_event' === $post_type && fz_unannounced_event_ids() ) {
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), fz_unannounced_event_ids() );
	}
	return $args;
}, 10, 2 );

add_filter( 'rest_fz_event_query', function ( $args ) {
	if ( ! current_user_can( 'edit_others_posts' ) && fz_unannounced_event_ids() ) {
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), fz_unannounced_event_ids() );
	}
	return $args;
} );

/* A single unannounced event over REST: answer "not found" before WordPress loads it. */
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
	if ( ! is_wp_error( $response ) && preg_match( '#^/wp/v2/fz_event/(\d+)$#', $request->get_route(), $m ) && fz_hidden_from_public( (int) $m[1] ) ) {
		return new WP_Error( 'rest_post_invalid_id', 'Ungültige Beitrags-ID.', array( 'status' => 404 ) );
	}
	return $response;
}, 10, 3 );

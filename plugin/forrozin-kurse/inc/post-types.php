<?php
/**
 * Content types: course series (Kursreihen) and special events (Sonder-Events).
 *
 * @package forrozin-kurse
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

/*
 * After the plugin is activated (see forrozin-kurse.php), rebuild the permalinks once, here on the next
 * request, when the types above are registered, so /events/… works without re-saving the settings.
 */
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
		} elseif ( '' !== get_post( $post_id )->post_password ) {
			echo '<span style="color:#888">passwortgeschützt, nicht auf der Startseite</span>';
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
			/* Password-protected events are left out of fz_specials_data(), so check them here. */
			$locked = get_posts( array( 'post_type' => 'fz_event', 'post_status' => 'publish', 'has_password' => true, 'posts_per_page' => -1, 'fz_internal' => true ) );
			foreach ( $locked as $p ) {
				if ( fz_special_from_post( $p )['announce'] > $today ) {
					$ids[] = (int) $p->ID;
				}
			}
		}
	}
	return $ids;
}

/* Password-protected courses and events: WordPress hides their text over REST, but not their fz_* data. */
foreach ( array( 'fz_course', 'fz_event' ) as $fz_type ) {
	add_filter( 'rest_prepare_' . $fz_type, function ( $response, $post ) {
		if ( post_password_required( $post ) && ! current_user_can( 'edit_post', $post->ID ) ) {
			$data = $response->get_data();
			if ( isset( $data['meta'] ) ) {
				$data['meta'] = array();
				$response->set_data( $data );
			}
		}
		return $response;
	}, 10, 2 );
}

function fz_hidden_from_public( $post_id ) {
	$post_id = (int) $post_id;
	if ( ! $post_id || 'fz_event' !== get_post_type( $post_id ) || current_user_can( 'edit_post', $post_id ) ) {
		return false;
	}
	return in_array( $post_id, fz_unannounced_event_ids(), true );
}

/* The event's own page, including its feed: "not found", with nothing of the event left in the query. */
add_action( 'template_redirect', function () {
	if ( is_singular( 'fz_event' ) && fz_hidden_from_public( get_queried_object_id() ) ) {
		global $wp_query;
		$wp_query->set_404();
		$wp_query->is_feed    = false;
		$wp_query->posts      = array();
		$wp_query->post_count = 0;
		$wp_query->post       = null;
		$wp_query->queried_object    = null; // nothing of the event left for the 404 page or plugins
		$wp_query->queried_object_id = 0;
		$GLOBALS['post']             = null;
		status_header( 404 );
		nocache_headers();
		/* No "canonical" redirect either (/events/geheimparty → …/geheimparty/ would answer 301 instead of 404). */
		remove_action( 'template_redirect', 'redirect_canonical' );
	}
}, 1 );

/**
 * Pauses the hiding in pre_get_posts below, for lookups that must see a hidden event to keep it hidden
 * (otherwise url_to_postid() finds nothing, and the check that guards the redirect never fires).
 */
function fz_hiding_paused( $set = null ) {
	static $paused = false;
	if ( null !== $set ) {
		$paused = (bool) $set;
	}
	return $paused;
}

/* Which post a URL points to, hidden events included. */
function fz_url_to_post_id( $url ) {
	fz_hiding_paused( true );
	try {
		return (int) url_to_postid( $url );
	} finally {
		fz_hiding_paused( false );
	}
}

/* WordPress "guesses" a near-miss URL (/events/geheim → /events/geheimparty/); never towards a hidden event. */
add_filter( 'redirect_canonical', function ( $redirect_url ) {
	return $redirect_url && fz_hidden_from_public( fz_url_to_post_id( $redirect_url ) ) ? false : $redirect_url;
} );

/* A renamed event's old address redirects to the new one; not while the event is hidden. */
add_filter( 'old_slug_redirect_post_id', function ( $post_id ) {
	return fz_hidden_from_public( $post_id ) ? 0 : $post_id;
} );

/*
 * Every other public list: search, feeds, the REST collection and REST search (/wp/v2/search).
 * Single pages are left to the check above, so an author can still open their own event.
 * admin-ajax.php counts as "admin" too, but other plugins answer public visitors there: keep hiding.
 */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ( is_admin() && ! wp_doing_ajax() ) || fz_hiding_paused() || $q->get( 'fz_internal' ) || ( $q->is_main_query() && $q->is_singular() ) || current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$types = (array) $q->get( 'post_type' );
	if ( ! $q->is_search() && ! array_intersect( $types, array( 'fz_event', 'any' ) ) ) {
		return;
	}
	$ids = fz_unannounced_event_ids();
	if ( ! $ids ) {
		return;
	}
	$q->set( 'post__not_in', array_merge( (array) $q->get( 'post__not_in' ), $ids ) );
	/* WP_Query ignores post__not_in when "p" or post__in is set (e.g. REST ?include=42), so filter those too. */
	if ( in_array( (int) $q->get( 'p' ), $ids, true ) ) {
		$q->set( 'p', -1 ); // matches nothing
	}
	$in = array_map( 'intval', (array) $q->get( 'post__in' ) );
	if ( $in ) {
		$left = array_values( array_diff( $in, $ids ) );
		$q->set( 'post__in', $left ? $left : array( 0 ) ); // array( 0 ): nothing left, match nothing
	}
} );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( 'fz_event' === $post_type && fz_unannounced_event_ids() ) {
		$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), fz_unannounced_event_ids() );
	}
	return $args;
}, 10, 2 );

/*
 * One event by ID over REST (/wp/v2/fz_event/12, in any letter case, also /revisions etc.): "not found".
 * Only event routes: /wp/v2/categories/12 has nothing to do with post 12.
 */
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
	if ( ! is_wp_error( $response ) && preg_match( '#^/wp/v2/fz_event/(\d+)#i', $request->get_route(), $m ) && fz_hidden_from_public( (int) $m[1] ) ) {
		return new WP_Error( 'rest_post_invalid_id', 'Ungültige Beitrags-ID.', array( 'status' => 404 ) );
	}
	return $response;
}, 10, 3 );

/*
 * "Previous / next post" links (e.g. Twenty Thirteen under an event, or the Post Navigation block):
 * WordPress finds the neighbour with its own query, outside the checks above. Leave hidden events out.
 */
foreach ( array( 'get_previous_post_where', 'get_next_post_where' ) as $fz_hook ) {
	add_filter( $fz_hook, function ( $where, $in_same_term, $excluded_terms, $taxonomy, $post ) {
		if ( ! $post || 'fz_event' !== get_post_type( $post ) || current_user_can( 'edit_others_posts' ) ) {
			return $where;
		}
		$ids = array_map( 'intval', fz_unannounced_event_ids() );
		return $ids ? $where . ' AND p.ID NOT IN (' . implode( ',', $ids ) . ')' : $where;
	}, 10, 5 );
}

/* oEmbed (/wp-json/oembed/1.0/embed?url=…) looks the post up by URL, outside the checks above. */
add_filter( 'oembed_request_post_id', function ( $post_id ) {
	return fz_hidden_from_public( $post_id ) ? -1 : $post_id; // -1, not 0: 0 would fall back to the global post
} );

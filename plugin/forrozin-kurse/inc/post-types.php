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
		$ids = array();
		if ( ! fz_demo_mode() ) {
			/*
			 * Only an "Ankündigen ab" in the future hides an event (without one it counts from its publish
			 * day), so ask for exactly those: one small query, also with years of past events, and without
			 * building the events (which would ask for their links, and those ask back here).
			 * Includes password-protected events.
			 */
			$today = fz_today();
			$found = get_posts( array( 'post_type' => 'fz_event', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1, 'no_found_rows' => true, 'fz_internal' => true, 'meta_key' => 'fz_announce', 'meta_value' => $today, 'meta_compare' => '>' ) );
			foreach ( $found as $id ) {
				if ( fz_is_date( get_post_meta( $id, 'fz_announce', true ) ) ) {
					$ids[] = (int) $id;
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

/*
 * Images of a hidden event (uploaded in its editor, its flyers, its featured image): the media list
 * (/wp/v2/media) would show them with the event's ID and address. Images that are also shown
 * elsewhere (an announced event, the course series) stay public.
 * Returns image ID => the hidden events that use it.
 */
function fz_hidden_attachment_map() {
	static $map = null;
	if ( null === $map ) {
		$map    = array();
		$events = fz_unannounced_event_ids();
		if ( $events ) {
			$use = function ( $att, $event ) use ( &$map ) {
				$att = (int) $att;
				if ( $att > 0 ) {
					$map[ $att ][] = (int) $event;
				}
			};
			$children = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_parent__in' => $events, 'fields' => 'id=>parent', 'posts_per_page' => -1, 'fz_internal' => true ) );
			foreach ( $children as $att => $parent ) { // WordPress 7.x: objects; older versions: ID => parent
				is_object( $parent ) ? $use( $parent->ID, $parent->post_parent ) : $use( $att, $parent );
			}
			foreach ( $events as $e ) {
				foreach ( fz_json_ids( get_post_meta( $e, 'fz_flyers', true ) ) as $att ) {
					$use( $att, $e );
				}
				$use( get_post_thumbnail_id( $e ), $e );
			}
			$shown = fz_json_ids( get_option( 'fz_series_flyers', '[]' ) );
			foreach ( fz_specials_data() as $s ) {
				if ( ! in_array( (int) $s['pid'], $events, true ) ) {
					$shown   = array_merge( $shown, $s['flyerIds'] );
					$shown[] = (int) get_post_thumbnail_id( $s['pid'] );
				}
			}
			/* Also shown: images uploaded to or featured on a published post or page (a venue photo reused as a flyer). */
			if ( $map ) {
				global $wpdb;
				$in    = "'" . implode( "','", array_map( 'intval', array_keys( $map ) ) ) . "'";
				$not   = implode( ',', array_map( 'intval', $events ) );
				$types = "'" . implode( "','", array_map( 'esc_sql', array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) ) ) . "'";
				$pub   = "p.post_status = 'publish' AND p.post_password = '' AND p.post_type IN ($types) AND p.ID NOT IN ($not)";
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integers and escaped post type names only
				$shown = array_merge(
					$shown,
					$wpdb->get_col( "SELECT a.ID FROM {$wpdb->posts} a JOIN {$wpdb->posts} p ON p.ID = a.post_parent WHERE a.ID IN ($in) AND $pub" ),
					$wpdb->get_col( "SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_thumbnail_id' AND m.meta_value IN ($in) AND $pub" )
				);
				// phpcs:enable
			}
			$map = array_diff_key( $map, array_flip( array_map( 'intval', $shown ) ) );
		}
	}
	return $map;
}

function fz_hidden_attachment_ids() {
	return array_keys( fz_hidden_attachment_map() );
}

/*
 * Hidden from the person asking? An event: unless they may edit it. An image of hidden events: unless
 * they may edit the image or one of those events (an author keeps the flyers of her own surprise, also
 * one an editor uploaded for her).
 */
function fz_hidden_from_public( $post_id ) {
	$post_id = (int) $post_id;
	$type    = $post_id ? get_post_type( $post_id ) : '';
	if ( 'fz_event' === $type ) {
		return in_array( $post_id, fz_unannounced_event_ids(), true ) && ! current_user_can( 'edit_post', $post_id );
	}
	if ( 'attachment' !== $type ) {
		return false;
	}
	$map = fz_hidden_attachment_map();
	if ( ! isset( $map[ $post_id ] ) || current_user_can( 'edit_post', $post_id ) ) {
		return false;
	}
	foreach ( $map[ $post_id ] as $event ) {
		if ( current_user_can( 'edit_post', $event ) ) {
			return false;
		}
	}
	return true;
}

/*
 * The event's own page (also its feed, embed, trackback) and the page of one of its images, by any
 * address or query (/events/x/, ?p=, ?post_type=attachment&p=, …): WordPress simply does not find it.
 * Everything after that (404, an empty feed, redirects) is then exactly what a missing address gets,
 * so nobody can tell a hidden event from one that does not exist.
 */
add_filter( 'posts_results', function ( $posts, $q ) {
	if ( ! $posts || is_admin() || ! $q->is_main_query() || ! $q->is_singular() ) {
		return $posts;
	}
	$left = array_values( array_filter( $posts, function ( $p ) {
		return ! fz_hidden_from_public( $p->ID );
	} ) );
	/*
	 * Found by its slug (/flyer/ is an image): WordPress has noted its ID, and that it is an image. A missing
	 * address has neither, and redirects are worked out from them, so forget both. Asked for by ID, the ID
	 * stays, like for a missing ID.
	 */
	$asked = fz_asked_query_vars();
	if ( ! $left && ! array_filter( array_intersect_key( $asked, array_flip( array( 'p', 'page_id', 'attachment_id', 'subpost_id' ) ) ) ) ) {
		$q->set( 'p', 0 );
		$q->set( 'page_id', 0 );
		$q->set( 'attachment_id', 0 );
		if ( $q->is_attachment ) {
			$q->is_attachment = false;
			$q->set( 'post_type', isset( $asked['post_type'] ) ? $asked['post_type'] : '' );
		}
	}
	return $left;
}, 10, 2 );

/* The query variables of the request itself (address and rewrite rule), before WordPress adds what it found. */
function fz_asked_query_vars() {
	return isset( $GLOBALS['wp'] ) && is_array( $GLOBALS['wp']->query_vars ) ? $GLOBALS['wp']->query_vars : array();
}

/*
 * Links to a hidden event (e.g. wp-trackback.php/12 redirects to the event's link): the plain address a
 * draft has, without the slug. People who can edit the event get the real one.
 */
add_filter( 'post_type_link', function ( $link, $post ) {
	return 'fz_event' === $post->post_type && fz_hidden_from_public( $post->ID ) ? add_query_arg( array( 'post_type' => 'fz_event', 'p' => (int) $post->ID ), home_url( '/' ) ) : $link;
}, 10, 2 );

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
		$id = (int) url_to_postid( $url );
		/* Without pretty permalinks an event's address is ?fz_event=slug, which url_to_postid() does not read. */
		if ( ! $id ) {
			parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $args );
			if ( ! empty( $args['fz_event'] ) && is_string( $args['fz_event'] ) ) {
				$event = get_page_by_path( $args['fz_event'], OBJECT, 'fz_event' );
				$id    = $event ? (int) $event->ID : 0;
			}
		}
		/* The image file itself (/wp-content/uploads/…/flyer.jpg). */
		if ( ! $id ) {
			$id = (int) attachment_url_to_postid( strtok( (string) $url, '?' ) );
		}
		return $id;
	} finally {
		fz_hiding_paused( false );
	}
}

/*
 * WordPress "guesses" near-miss addresses (/events/geh → the first post whose slug starts with "geh").
 * Hidden posts are left out of that search itself (so the guess goes to the next public post, exactly
 * as if the hidden one did not exist): refusing the redirect afterwards would give the slug away, letter by letter.
 */
add_filter( 'pre_redirect_guess_404_permalink', function ( $pre ) {
	static $busy = false;
	$ids = array_map( 'intval', array_merge( fz_unannounced_event_ids(), fz_hidden_attachment_ids() ) );
	if ( null !== $pre || $busy || ! $ids ) {
		return $pre;
	}
	global $wpdb;
	$head = "SELECT ID FROM $wpdb->posts WHERE post_name ";
	$skip = function ( $sql ) use ( $head, $wpdb, $ids ) {
		return 0 === strpos( $sql, $head ) ? "SELECT ID FROM $wpdb->posts WHERE ID NOT IN (" . implode( ',', $ids ) . ') AND post_name ' . substr( $sql, strlen( $head ) ) : $sql;
	};
	$busy = true;
	add_filter( 'query', $skip );
	try {
		$guess = redirect_guess_404_permalink();
	} finally {
		remove_filter( 'query', $skip );
		$busy = false;
	}
	/* Safety net, should core ever change that query: still never towards a hidden post. */
	return $guess && ! fz_hidden_from_public( fz_url_to_post_id( $guess ) ) ? $guess : false;
} );

/*
 * Other redirects towards a hidden event or image: refused, like for an address that does not exist.
 * - Asked for by ID (?p=, ?page_id=, ?attachment_id=, ?subpost_id=, also from a rewrite rule): WordPress
 *   never redirects a missing ID (and would send an image request on to the image file itself).
 * - Otherwise only clean-ups of an address that already names it, in its path or as ?fz_event=/?name=
 *   etc. (/events/geheimparty! → /events/geheimparty, /index.php?fz_event=geheimparty → /?fz_event=…):
 *   a missing slug gets the same clean-up, and nothing new is given away.
 */
add_filter( 'redirect_canonical', function ( $redirect_url, $requested_url ) {
	if ( ! $redirect_url ) {
		return $redirect_url;
	}
	$asked = fz_asked_query_vars();
	foreach ( array( 'p', 'page_id', 'attachment_id', 'subpost_id' ) as $qv ) {
		if ( isset( $asked[ $qv ] ) && is_scalar( $asked[ $qv ] ) && fz_hidden_from_public( absint( $asked[ $qv ] ) ) ) {
			return false;
		}
	}
	$id = fz_url_to_post_id( $redirect_url );
	if ( ! fz_hidden_from_public( $id ) ) {
		return $redirect_url;
	}
	$slug = strtolower( rawurldecode( (string) get_post_field( 'post_name', $id ) ) );
	if ( '' === $slug ) {
		return false;
	}
	foreach ( array( 'name', 'pagename', 'attachment', 'subpost', 'fz_event' ) as $qv ) {
		if ( isset( $asked[ $qv ] ) && is_string( $asked[ $qv ] ) && strtolower( rawurldecode( sanitize_title_for_query( wp_basename( $asked[ $qv ] ) ) ) ) === $slug ) {
			return $redirect_url;
		}
	}
	$path = strtolower( rawurldecode( (string) wp_parse_url( $requested_url, PHP_URL_PATH ) ) );
	return false !== strpos( $path, $slug ) ? $redirect_url : false;
}, 10, 2 );

/* A renamed event's old address redirects to the new one; not while the event is hidden. */
add_filter( 'old_slug_redirect_post_id', function ( $post_id ) {
	return fz_hidden_from_public( $post_id ) ? 0 : $post_id;
} );

/*
 * The address of an image page carries its slug, and the event's (/events/geheimparty/flyer/): for a
 * hidden image or an image of a hidden event, the plain ?attachment_id= address instead.
 */
add_filter( 'attachment_link', function ( $link, $attachment_id ) {
	$parent = wp_get_post_parent_id( $attachment_id );
	return fz_hidden_from_public( $attachment_id ) || ( $parent && fz_hidden_from_public( $parent ) ) ? add_query_arg( 'attachment_id', (int) $attachment_id, home_url( '/' ) ) : $link;
}, 10, 2 );

/*
 * Every other list: search, feeds, the REST collections (events and media), REST search (/wp/v2/search),
 * and in the admin area the media library and the event list (an author does not see someone else's
 * surprise). Single pages are left to the check above. Everyone keeps what they may edit themselves
 * (an author's own hidden event and its flyers, in the list and in the editor's media picker).
 */
add_action( 'pre_get_posts', function ( $q ) {
	if ( fz_hiding_paused() || $q->get( 'fz_internal' ) || ( $q->is_main_query() && $q->is_singular() ) || current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$types = (array) $q->get( 'post_type' );
	$ids   = array();
	if ( $q->is_search() || array_intersect( $types, array( 'fz_event', 'any' ) ) ) {
		$ids = fz_unannounced_event_ids();
	}
	if ( $q->is_search() || array_intersect( $types, array( 'attachment', 'any' ) ) ) {
		$ids = array_merge( $ids, fz_hidden_attachment_ids() );
	}
	if ( $ids && is_user_logged_in() ) {
		$ids = array_values( array_filter( $ids, 'fz_hidden_from_public' ) ); // keep out only what this person may not edit
	}
	if ( ! $ids ) {
		return;
	}
	$q->set( 'post__not_in', array_merge( (array) $q->get( 'post__not_in' ), $ids ) );
	/* WP_Query ignores post__not_in when "p" or post__in is set (e.g. REST ?include=42), so filter those too. */
	if ( in_array( (int) $q->get( 'p' ), $ids, true ) ) {
		$q->set( 'p', 0 );
		$q->set( 'post__in', array( 0 ) ); // matches nothing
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
 * One hidden event or one of its images by ID over REST (/wp/v2/fz_event/12, /wp/v2/media/13, in any
 * letter case, also /autosaves etc.): "not found", in WordPress's own words, like an ID that does not
 * exist. Only these routes: /wp/v2/categories/12 has nothing to do with post 12.
 * Returns 'id', 'parent' (a route below the post) or 'comment', or '' when the route is not about a hidden post.
 */
function fz_rest_hidden_route( $route ) {
	if ( preg_match( '#^/wp/v2/(?:fz_event|media)/(\d+)(/[^/]+)?#i', $route, $m ) && fz_hidden_from_public( (int) $m[1] ) ) {
		return ! empty( $m[2] ) && preg_match( '#^/(?:autosaves|revisions)$#i', $m[2] ) ? 'parent' : 'id'; // core's wording for a missing post
	}
	/* One comment on a hidden event or image (/wp/v2/comments/5): the comment lists already leave them out. */
	if ( preg_match( '#^/wp/v2/comments/(\d+)#i', $route, $m ) ) {
		$comment = get_comment( (int) $m[1] );
		if ( $comment && fz_hidden_from_public( (int) $comment->comment_post_ID ) ) {
			return 'comment';
		}
	}
	return '';
}

/*
 * Courses are only read by the editor (the site gets them from the page itself), so not public over REST:
 * the text box of a course is never shown on the site, notes written there stay internal.
 */
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$route  = $request->get_route();
	$hidden = fz_rest_hidden_route( $route );
	if ( 'id' === $hidden ) {
		return new WP_Error( 'rest_post_invalid_id', __( 'Invalid post ID.' ), array( 'status' => 404 ) );
	}
	if ( 'parent' === $hidden ) {
		return new WP_Error( 'rest_post_invalid_parent', __( 'Invalid post parent ID.' ), array( 'status' => 404 ) );
	}
	if ( 'comment' === $hidden ) {
		return new WP_Error( 'rest_comment_invalid_id', __( 'Invalid comment ID.' ), array( 'status' => 404 ) );
	}
	if ( preg_match( '#^/wp/v2/fz_course(?:/|$)#i', $route ) && ! current_user_can( 'edit_posts' ) ) {
		return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.' ), array( 'status' => rest_authorization_required_code() ) );
	}
	return $response;
}, 10, 3 );

/* WordPress then lists the allowed methods ("Allow: GET"), also for OPTIONS: a missing ID gets none. */
add_filter( 'rest_post_dispatch', function ( $response, $server, $request ) {
	if ( $response instanceof WP_HTTP_Response && fz_rest_hidden_route( $request->get_route() ) ) {
		$headers = $response->get_headers();
		unset( $headers['Allow'] );
		$response->set_headers( $headers );
	}
	return $response;
}, 20, 3 );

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

/*
 * Comments: images always take comments in WordPress (events do not), and the site-wide comment feed
 * shows "Comment on <image title>". A hidden event and its images take no comments or pings, and any
 * comments they have stay out of every list (feed, REST, widgets) for people who may not edit them.
 */
foreach ( array( 'comments_open', 'pings_open' ) as $fz_hook ) {
	add_filter( $fz_hook, function ( $open, $post_id ) {
		return $open && fz_hidden_from_public( $post_id ) ? false : $open;
	}, 10, 2 );
}

function fz_hidden_ids_for_viewer() {
	if ( current_user_can( 'edit_others_posts' ) ) {
		return array();
	}
	$ids = array_map( 'intval', array_merge( fz_unannounced_event_ids(), fz_hidden_attachment_ids() ) );
	return is_user_logged_in() ? array_values( array_filter( $ids, 'fz_hidden_from_public' ) ) : $ids;
}

add_filter( 'comment_feed_where', function ( $where ) {
	global $wpdb;
	$ids = fz_hidden_ids_for_viewer();
	return $ids ? $where . " AND {$wpdb->comments}.comment_post_ID NOT IN (" . implode( ',', $ids ) . ')' : $where;
} );

add_action( 'pre_get_comments', function ( $q ) {
	$ids = fz_hidden_ids_for_viewer();
	if ( ! $ids ) {
		return;
	}
	/* Comment queries start these as '' (not array()), and also take "5,9": parse, never cast. */
	$not_in                        = empty( $q->query_vars['post__not_in'] ) ? array() : wp_parse_id_list( $q->query_vars['post__not_in'] );
	$q->query_vars['post__not_in'] = array_merge( $not_in, $ids );
	if ( ! empty( $q->query_vars['post_id'] ) && in_array( (int) $q->query_vars['post_id'], $ids, true ) ) {
		$q->query_vars['post_id']  = 0;
		$q->query_vars['post__in'] = array( 0 ); // matches nothing
	} elseif ( ! empty( $q->query_vars['post__in'] ) ) {
		$left                      = array_values( array_diff( wp_parse_id_list( $q->query_vars['post__in'] ), $ids ) );
		$q->query_vars['post__in'] = $left ? $left : array( 0 );
	}
} );

/*
 * Admin area, media details: one image by ID (the media window, upload.php?item=12) is fetched outside
 * the lists above, and every image says which post it was "uploaded to". Neither for a hidden event or
 * image the person may not edit.
 */
add_action( 'wp_ajax_get-attachment', function () {
	$id = isset( $_REQUEST['id'] ) ? absint( wp_unslash( $_REQUEST['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- read-only, core checks the rest
	if ( $id && fz_hidden_from_public( $id ) ) {
		wp_send_json_error();
	}
}, 0 );
add_action( 'wp_ajax_send-attachment-to-editor', function () {
	$att = isset( $_POST['attachment'] ) && is_array( $_POST['attachment'] ) ? wp_unslash( $_POST['attachment'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- only the ID is read; core checks the rest
	if ( fz_hidden_from_public( absint( $att['id'] ?? 0 ) ) ) {
		wp_send_json_error();
	}
}, 0 );
add_action( 'wp_ajax_get-post-thumbnail-html', function () {
	$id = isset( $_POST['thumbnail_id'] ) ? absint( wp_unslash( $_POST['thumbnail_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- core checks it
	if ( fz_hidden_from_public( $id ) ) {
		add_filter( 'wp_get_attachment_image_src', function ( $image, $attachment_id ) use ( $id ) {
			return (int) $attachment_id === $id ? false : $image; // the empty box, as for a missing image
		}, 10, 2 );
	}
}, 0 );

add_filter( 'wp_prepare_attachment_for_js', function ( $response, $attachment ) {
	if ( ! empty( $response['uploadedTo'] ) && fz_hidden_from_public( (int) $response['uploadedTo'] ) ) {
		unset( $response['uploadedToTitle'], $response['uploadedToLink'] );
		$response['uploadedTo'] = 0;
	}
	return $response;
}, 10, 2 );

/*
 * XML-RPC (wp.getMediaItem, used by old apps): one image by ID, outside the lists above. Runs after
 * WordPress's own login and permission check, and ends the request with "not found".
 */
add_action( 'xmlrpc_call', function ( $method, $args = array(), $server = null ) {
	if ( 'wp.getMediaItem' === $method && is_array( $args ) && $server && fz_hidden_from_public( (int) ( $args[3] ?? 0 ) ) ) {
		$server->error( new IXR_Error( 404, __( 'Invalid attachment ID.' ) ) );
	}
}, 10, 3 );

/*
 * "Uploaded to: <title>" (media list, image edit screen) is shown to anyone who may read the event, and a
 * published event counts as readable. A hidden event is readable only for people who may edit it; the
 * others get WordPress's "(Private post)". Images themselves are not affected (WordPress does not ask
 * this for an image's event).
 */
add_filter( 'map_meta_cap', function ( $caps, $cap, $user_id, $args ) {
	if ( 'read_post' === $cap && ! empty( $args[0] ) && is_numeric( $args[0] ) ) {
		$id = (int) $args[0];
		if ( 'fz_event' === get_post_type( $id ) && in_array( $id, fz_unannounced_event_ids(), true ) && ! user_can( $user_id, 'edit_post', $id ) ) {
			return array( 'do_not_allow' );
		}
	}
	return $caps;
}, 10, 4 );

/*
 * Attaching an image to a hidden event the person cannot edit (XML-RPC wp.editPost lets authors set any
 * parent on their own images) would show them its title as "Uploaded to": the image keeps its old parent.
 */
add_filter( 'wp_insert_attachment_data', function ( $data, $postarr ) {
	$parent = isset( $data['post_parent'] ) ? (int) $data['post_parent'] : 0;
	if ( $parent && get_current_user_id() && fz_hidden_from_public( $parent ) ) {
		$old = empty( $postarr['ID'] ) ? 0 : (int) wp_get_post_parent_id( (int) $postarr['ID'] );
		if ( $old !== $parent ) {
			$data['post_parent'] = $old;
		}
	}
	return $data;
}, 10, 2 );

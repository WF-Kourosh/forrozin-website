<?php
/**
 * Post meta for course series and special events, exposed to the block editor.
 *
 * Lists of dates are stored as JSON strings so they round-trip through the REST API unchanged.
 *
 * @package forrozin-kurse
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	/* Only people who may edit this very post may change its fields. */
	$auth = function ( $allowed, $meta_key, $object_id, $user_id = null ) {
		/* WordPress passes the user it asks about (0 when logged out); only without one, the current user. */
		return null === $user_id ? current_user_can( 'edit_post', $object_id ) : user_can( (int) $user_id, 'edit_post', $object_id );
	};

	/*
	 * Sanitizers. The sidebar sends clean values; these catch the REST API and the "Custom Fields" box.
	 * Note: fz_end is a time ("21:00") for courses but a date for events.
	 */
	$str  = function ( $v ) {
		return is_scalar( $v ) ? trim( (string) $v ) : '';
	};
	$date = function ( $v ) use ( $str ) {
		$v = $str( $v );
		return fz_is_date( $v ) ? $v : ''; // also rejects days that do not exist, like 2026-13-01
	};
	$url  = function ( $v ) use ( $str ) {
		return esc_url_raw( $str( $v ), array( 'http', 'https' ) );
	};
	/* Lists of rows: every row a flat map of strings (see fz_json_rows), so nothing else can be stored. */
	$rows = function ( $v ) use ( $str ) {
		return wp_json_encode( fz_json_rows( $str( $v ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	};
	/* Flyers: images only, that the person saving may see (not someone else's private upload, not the flyer of a hidden event they cannot edit), at most 30. */
	$ids  = function ( $v ) use ( $str ) {
		$keep = array_filter( fz_json_ids( $str( $v ) ), function ( $id ) {
			return wp_attachment_is_image( $id ) && ( ! get_current_user_id() || ( current_user_can( 'read_post', $id ) && ! fz_hidden_from_public( $id ) ) ); // no user: the demo seed
		} );
		return wp_json_encode( array_slice( array_values( $keep ), 0, 30 ) );
	};
	$text = function ( $v ) use ( $str ) {
		return sanitize_text_field( $str( $v ) );
	};
	/* WordPress only casts booleans and numbers for the REST API, not for the "Custom Fields" box. */
	$bool = function ( $v ) {
		return rest_sanitize_boolean( $v );
	};
	$int  = function ( $v ) {
		return is_numeric( $v ) ? max( 0, (int) $v ) : 0;
	};
	$sanitizer = function ( $post_type, $key, $type ) use ( $date, $url, $rows, $ids, $text, $bool, $int ) {
		if ( 'boolean' === $type ) {
			return $bool;
		}
		if ( 'integer' === $type ) {
			return $int;
		}
		if ( in_array( $key, array( 'fz_announce', 'fz_count_from' ), true ) || ( 'fz_event' === $post_type && 'fz_end' === $key ) ) {
			return $date;
		}
		if ( in_array( $key, array( 'fz_ext_url', 'fz_ticket_url' ), true ) ) {
			return $url;
		}
		if ( in_array( $key, array( 'fz_dates', 'fz_entries', 'fz_top_extra' ), true ) ) {
			return $rows;
		}
		if ( 'fz_flyers' === $key ) {
			return $ids;
		}
		return $text;
	};

	$course = array(
		'fz_weekday'  => array( 'string', 'thu' ),
		'fz_start'    => array( 'string', '20:00' ),
		'fz_end'      => array( 'string', '21:00' ),
		'fz_place'    => array( 'string', 'Tanzhalle' ),
		'fz_room'     => array( 'string', '' ),
		'fz_teachers' => array( 'string', '' ),
		'fz_level'    => array( 'string', '1' ),
		'fz_starter'  => array( 'boolean', false ),
		'fz_dates'    => array( 'string', '[]' ),
		/* Courses run by someone else (e.g. Unisport): shown compactly with a sign-up link. */
		'fz_ext_label' => array( 'string', '' ),
		'fz_ext_url'   => array( 'string', '' ),
		'fz_ext_note'  => array( 'string', '' ),
	);
	foreach ( $course as $key => $def ) {
		register_post_meta( 'fz_course', $key, array(
			'type'              => $def[0],
			'single'            => true,
			'default'           => $def[1],
			'sanitize_callback' => $sanitizer( 'fz_course', $key, $def[0] ),
			'show_in_rest'      => true,
			'auth_callback'     => $auth,
		) );
	}

	$event = array(
		'fz_style'        => array( 'string', 'festival' ),
		'fz_eyebrow'      => array( 'string', '' ),
		'fz_when'         => array( 'string', '' ),
		'fz_place'        => array( 'string', '' ),
		'fz_announce'     => array( 'string', '' ),
		'fz_top_days'     => array( 'integer', 7 ),
		'fz_top_extra'    => array( 'string', '[]' ),
		'fz_flyers'       => array( 'string', '[]' ),
		'fz_count_from'   => array( 'string', '' ),
		'fz_end'          => array( 'string', '' ),
		'fz_ticket_url'   => array( 'string', '' ),
		'fz_ticket_label' => array( 'string', '' ),
		'fz_sold_out'     => array( 'boolean', false ),
		'fz_archive'      => array( 'boolean', true ),
		'fz_entries'      => array( 'string', '[]' ),
	);
	foreach ( $event as $key => $def ) {
		register_post_meta( 'fz_event', $key, array(
			'type'              => $def[0],
			'single'            => true,
			'default'           => $def[1],
			'sanitize_callback' => $sanitizer( 'fz_event', $key, $def[0] ),
			'show_in_rest'      => true,
			'auth_callback'     => $auth,
		) );
	}
} );

/*
 * The fz_* fields are edited in the plugin's sidebar panels (assets/js/editor-panel.js). Marked "protected", so they stay out of
 * WordPress's old "Individuelle Felder" box: that box would save its stale copy over the sidebar's
 * changes. Editing still works: the auth callbacks above decide who may change them.
 */
add_filter( 'is_protected_meta', function ( $protected, $meta_key, $meta_type ) {
	return ( 'post' === $meta_type && 0 === strpos( (string) $meta_key, 'fz_' ) ) ? true : $protected;
}, 10, 3 );

/*
 * Featured images (of events, and of any post: a blog post can show one too): the same rule as for
 * flyers. Only an image the person may see, and not one of a hidden event they cannot edit (WordPress
 * itself accepts any image ID there).
 */
foreach ( array( 'add_post_metadata', 'update_post_metadata' ) as $fz_hook ) {
	add_filter( $fz_hook, function ( $check, $object_id, $meta_key, $meta_value ) {
		$id = (int) $meta_value;
		if ( '_thumbnail_id' !== $meta_key || $id <= 0 || ! get_current_user_id() ) {
			return $check;
		}
		return ! current_user_can( 'read_post', $id ) || fz_hidden_from_public( $id ) ? false : $check;
	}, 10, 4 );
}

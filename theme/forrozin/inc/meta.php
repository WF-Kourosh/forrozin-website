<?php
/**
 * Post meta for course series and special events, exposed to the block editor.
 *
 * Lists of dates are stored as JSON strings so they round-trip through the REST API unchanged.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	/* Only people who may edit this very post may change its fields. */
	$auth = function ( $allowed, $meta_key, $object_id ) {
		return current_user_can( 'edit_post', $object_id );
	};

	/*
	 * Sanitizers. The sidebar sends clean values; these catch the REST API and the "Custom Fields" box.
	 * Note: fz_end is a time ("21:00") for courses but a date for events.
	 */
	$date = function ( $v ) {
		$v = trim( (string) $v );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	};
	$url  = function ( $v ) {
		return esc_url_raw( trim( (string) $v ), array( 'http', 'https' ) );
	};
	$list = function ( $v ) {
		$d = json_decode( (string) $v, true );
		return is_array( $d ) ? wp_json_encode( array_values( $d ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '[]';
	};
	$text = function ( $v ) {
		return sanitize_text_field( (string) $v );
	};
	$sanitizer = function ( $post_type, $key, $type ) use ( $date, $url, $list, $text ) {
		if ( 'string' !== $type ) {
			return null; // booleans and integers are cast by WordPress
		}
		if ( in_array( $key, array( 'fz_announce', 'fz_count_from' ), true ) || ( 'fz_event' === $post_type && 'fz_end' === $key ) ) {
			return $date;
		}
		if ( in_array( $key, array( 'fz_ext_url', 'fz_ticket_url' ), true ) ) {
			return $url;
		}
		if ( in_array( $key, array( 'fz_dates', 'fz_entries', 'fz_top_extra', 'fz_flyers' ), true ) ) {
			return $list;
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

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
	$auth = function () {
		return current_user_can( 'edit_posts' );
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
			'sanitize_callback' => 'fz_ext_url' === $key ? function ( $v ) {
				return esc_url_raw( (string) $v, array( 'http', 'https' ) );
			} : null,
			'show_in_rest'  => true,
			'auth_callback' => $auth,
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
			'type'          => $def[0],
			'single'        => true,
			'default'       => $def[1],
			'show_in_rest'  => true,
			'auth_callback' => $auth,
		) );
	}
} );

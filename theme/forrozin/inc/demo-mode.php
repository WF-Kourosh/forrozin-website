<?php
/**
 * Demo mode: only for the showcase. Adds the "Entwurf" banner, the date simulator, design notes
 * and tells search engines to stay away. Off by default, so the theme is production-ready.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

function fz_demo_mode() {
	return (bool) get_option( 'fz_demo_mode', false );
}

add_filter( 'wp_robots', function ( $robots ) {
	if ( fz_demo_mode() ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
} );

add_filter( 'body_class', function ( $classes ) {
	if ( fz_demo_mode() ) {
		$classes[] = 'fz-demo';
	}
	return $classes;
} );

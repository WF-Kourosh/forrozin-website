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

/*
 * The showcase is built without the German language pack (its download is unreliable in the local
 * build), and WordPress refuses to set a language that is not installed (and reads the setting
 * before the theme loads). Declare German anyway, so pages say lang="de-DE" and screen readers read
 * them as German. The real site has the pack installed and does not need this.
 */
add_filter( 'pre_determine_locale', function ( $locale ) {
	return fz_demo_mode() ? 'de_DE' : $locale;
} );

add_filter( 'body_class', function ( $classes ) {
	if ( fz_demo_mode() ) {
		$classes[] = 'fz-demo';
	}
	return $classes;
} );

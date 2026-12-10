<?php
/**
 * Demo mode: only for the showcase. Adds the "Entwurf" banner, the date simulator, design notes
 * and tells search engines to stay away. Off by default, so the theme is production-ready.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

/* The plugin "Forrózin Kurse & Events" defines the same function (it loads first); this one is for the theme alone. */
if ( ! function_exists( 'fz_demo_mode' ) ) {
	function fz_demo_mode() {
		return (bool) get_option( 'fz_demo_mode', false );
	}
}

/* Showcase mode on a real site: the plugin warns about it (with an off switch); without the plugin, warn here. */
add_action( 'admin_notices', function () {
	if ( fz_demo_mode() && ! defined( 'FZK_VERSION' ) && current_user_can( 'manage_options' ) ) {
		echo '<div class="notice notice-warning"><p><strong>Vorschau-Modus ist an</strong> (Option fz_demo_mode): Suchmaschinen werden ausgesperrt, oben steht "Entwurf". Nur für die Vorschau-Seite gedacht; das Plugin "Forrózin Kurse &amp; Events" hat einen Knopf zum Ausschalten.</p></div>';
	}
} );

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

/*
 * The site is German. If WordPress runs without the German language pack (e.g. the showcase),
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

add_filter( 'body_class', function ( $classes ) {
	if ( fz_demo_mode() ) {
		$classes[] = 'fz-demo';
	}
	return $classes;
} );

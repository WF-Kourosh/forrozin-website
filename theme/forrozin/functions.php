<?php
/**
 * Forrózin theme setup.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

define( 'FZ_VERSION', '0.3.0' );
define( 'FZ_DIR', get_template_directory() );
define( 'FZ_URI', get_template_directory_uri() );

/*
 * Courses, events and their data live in the companion plugin "Forrózin Kurse & Events"
 * (plugin/forrozin-kurse in the repository), so they survive a theme change and can be entered
 * before this theme is switched on. Without the plugin, the theme's course and event blocks render
 * nothing; the rest of the site works as usual.
 */
function fz_has_data() {
	return function_exists( 'fz_courses_data' );
}

/**
 * "Neuigkeiten": the posts page set under Settings → Reading, else /neuigkeiten/. WordPress keeps
 * page_for_posts even after switching back to "latest posts", so only use it while a static front
 * page is set. (The theme's front-page.html replaces "/" either way: set a static front page and a
 * posts page when switching to this theme, see README.)
 */
function fz_news_url() {
	$page = (int) get_option( 'page_for_posts' );
	if ( 'page' === get_option( 'show_on_front' ) && $page && 'publish' === get_post_status( $page ) ) {
		return get_permalink( $page );
	}
	return home_url( '/neuigkeiten/' );
}

/**
 * A page of this site that the showcase does not have (Impressum, podcast and photo categories):
 * the showcase links to the current live site, the real site to its own page.
 */
function fz_live_url( $path ) {
	return fz_demo_mode() ? 'https://forrozinfreiburg.de' . $path : home_url( $path );
}

require FZ_DIR . '/inc/demo-mode.php';
require FZ_DIR . '/inc/blocks.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/site.css' );
	load_theme_textdomain( 'forrozin', FZ_DIR . '/languages' );
} );

/** Front-end assets: one stylesheet, one script. No external requests. */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'forrozin-site', FZ_URI . '/assets/css/site.css', array(), FZ_VERSION );
	wp_enqueue_script( 'forrozin-schedule', FZ_URI . '/assets/js/schedule.js', array(), FZ_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );

/* Remember whether this page shows any of the theme's blocks (schedule, events, badge, …). */
add_filter( 'render_block', function ( $html, $block ) {
	$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
	if ( 0 === strpos( $name, 'fz/' ) && ! in_array( $name, array( 'fz/demo-banner', 'fz/note' ), true ) ) {
		$GLOBALS['fz_page_has_blocks'] = true;
	}
	return $html;
}, 10, 2 );

/** Print the schedule data once, for schedule.js to re-render against the visitor's own date. */
add_action( 'wp_footer', function () {
	if ( ! fz_has_data() ) {
		return; // plugin missing: the blocks rendered nothing, and schedule.js does nothing without #fz-data
	}
	if ( empty( $GLOBALS['fz_page_has_blocks'] ) && ! fz_demo_mode() ) {
		return; // e.g. a blog post or Impressum: nothing on it depends on the date (the showcase keeps it for its date simulator)
	}
	$today    = fz_today();
	$specials = array_map( function ( $s ) {
		unset( $s['flyerIds'], $s['pid'] ); // only needed on the server
		return $s;
	}, fz_public_specials( $today ) );
	$payload  = array(
		'today'    => $today,
		'demo'     => fz_demo_mode(),
		'courses'  => fz_courses_data(),
		'specials' => $specials,
	);
	echo '<script id="fz-data" type="application/json">' . wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n";
}, 5 );

/** Admin hint when the plugin is missing: the homepage would show no courses or events. */
add_action( 'admin_notices', function () {
	if ( fz_has_data() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Forrózin-Theme:</strong> Das Plugin "Forrózin Kurse &amp; Events" ist nicht aktiv. Ohne das Plugin zeigt die Startseite keine Kurse, Termine und Events. Bitte unter <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">Plugins</a> aktivieren.</p></div>';
} );

/** Keep the page lean: no emoji script, no oEmbed discovery, no generator tag. */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_generator' );
} );

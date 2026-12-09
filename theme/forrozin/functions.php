<?php
/**
 * Forrózin theme setup.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

define( 'FZ_VERSION', '0.2.0' );
define( 'FZ_DIR', get_template_directory() );
define( 'FZ_URI', get_template_directory_uri() );

require FZ_DIR . '/inc/post-types.php';
require FZ_DIR . '/inc/meta.php';
require FZ_DIR . '/inc/schedule-data.php';
require FZ_DIR . '/inc/blocks.php';
require FZ_DIR . '/inc/demo-mode.php';
require FZ_DIR . '/inc/series-settings.php';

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

/** Editor: sidebar panels for course series and special events. */
add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->post_type, array( 'fz_course', 'fz_event' ), true ) ) {
		return;
	}
	wp_enqueue_script(
		'forrozin-editor-panel',
		FZ_URI . '/assets/js/editor-panel.js',
		array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-block-editor', 'wp-media-utils' ),
		FZ_VERSION,
		true
	);
} );

/** Keep the page lean: no emoji script, no oEmbed discovery, no generator tag. */
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_generator' );
} );

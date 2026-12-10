<?php
/**
 * Plugin Name:       Forrózin Kurse & Events
 * Plugin URI:        https://forrozinfreiburg.de/
 * Description:       Kursreihen und Sonder-Events für Forrózin Freiburg: Termine, Ausfälle, Ankündigungsdaten und Flyer, gepflegt in der Seitenleiste des Editors. Das Forrózin-Theme zeigt sie auf der Startseite an. Die Daten bleiben erhalten, auch wenn das Theme gewechselt wird.
 * Version:           0.3.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Forrózin Freiburg
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       forrozin-kurse
 * Update URI:        false
 *
 * "Update URI: false": not from wordpress.org, so WordPress (and the host's update script) never
 * replaces it with a different plugin that happens to share the folder name.
 *
 * @package forrozin-kurse
 */

defined( 'ABSPATH' ) || exit;

define( 'FZK_VERSION', '0.3.0' );
define( 'FZK_FILE', __FILE__ );
define( 'FZK_DIR', __DIR__ );
define( 'FZK_URI', plugins_url( '', __FILE__ ) );

/*
 * Showcase switch (option fz_demo_mode, set only by the demo seed). Defined here as well as in the
 * theme, so the plugin also works with any other theme (e.g. Twenty Thirteen while the new site is
 * being prepared). Plugins load first, so this is the one in use when both are active.
 */
if ( ! function_exists( 'fz_demo_mode' ) ) {
	function fz_demo_mode() {
		return (bool) get_option( 'fz_demo_mode', false );
	}
}

require FZK_DIR . '/inc/schedule-data.php';
require FZK_DIR . '/inc/post-types.php';
require FZK_DIR . '/inc/meta.php';
require FZK_DIR . '/inc/series-settings.php';

/* Rebuild the permalinks once after activation, so /events/… works without re-saving the settings (see post-types.php). */
register_activation_hook( __FILE__, function () {
	update_option( 'fz_flush_rewrite', 1 );
} );

/* On deactivation, drop the /events/… rules again. The types are still registered in this request, so remove them first. */
register_deactivation_hook( __FILE__, function () {
	unregister_post_type( 'fz_event' );
	unregister_post_type( 'fz_course' );
	delete_option( 'fz_flush_rewrite' );
	flush_rewrite_rules();
} );

/** Editor: sidebar panels for course series and special events. */
add_action( 'enqueue_block_editor_assets', function () {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->post_type, array( 'fz_course', 'fz_event' ), true ) ) {
		return;
	}
	wp_enqueue_script(
		'forrozin-editor-panel',
		FZK_URI . '/assets/js/editor-panel.js',
		array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-block-editor', 'wp-media-utils' ),
		FZK_VERSION,
		true
	);
} );

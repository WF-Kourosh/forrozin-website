<?php
/**
 * fz/next-up: "Als Nächstes" line.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_has_data() ) {
	return; // plugin "Forrózin Kurse & Events" not active: nothing to show
}

$today = fz_today();
$next  = fz_next_entry( $today );
$text  = $next
	? implode( ' · ', array_filter( array( fz_short_date( $next['date'] ), trim( $next['time'] . ' ' . $next['name'] ), $next['place'] ) ) )
	: 'Die nächste Kursreihe wird bald angekündigt';
?>
<p <?php echo get_block_wrapper_attributes( array( 'class' => 'next-up' ) ); // phpcs:ignore ?>><span class="pill">Als Nächstes</span><span data-fz="next-up"><?php echo esc_html( $text ); ?></span></p>

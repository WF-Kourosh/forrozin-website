<?php
/**
 * fz/event-badge: the most relevant special event, with countdown.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_has_data() ) {
	return; // plugin "Forrózin Kurse & Events" not active: nothing to show
}

$today = fz_today();
$live  = array_values( array_filter( fz_public_specials( $today, false ), function ( $s ) use ( $today ) {
	return fz_visible( $s, $today );
} ) );
fz_usort( $live, function ( $a, $b ) use ( $today ) {
	$pa = fz_promoted( $a, $today );
	$pb = fz_promoted( $b, $today );
	if ( $pa !== $pb ) {
		return $pa ? -1 : 1;
	}
	return strcmp( $a['countFrom'], $b['countFrom'] );
} );

if ( $live ) {
	$s     = $live[0];
	$href  = '#' . fz_event_anchor( $s );
	$title = $s['title'];
	$when  = $s['when'];
	$pill  = fz_status_text( $s, $today, 'badge' );
} elseif ( $run = fz_running_series( $today ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
	/* No event right now, but a course series is running or about to start. */
	$href  = '#kurse';
	$title = $run['started'] ? 'Kursreihe läuft' : 'Neue Kursreihe';
	$when  = implode( ' & ', $run['days'] ) . ( $run['started'] ? ' · bis ' . fz_short_date( $run['last'], false ) : ' · ab ' . fz_short_date( $run['first'], false ) );
	$pill  = 'Termine ansehen';
} else {
	$href  = 'https://t.me/Forrozin';
	$title = 'Neue Kursreihe';
	$when  = 'Termine werden bald angekündigt';
	$pill  = 'Auf Telegram folgen';
}
?>
<a <?php echo get_block_wrapper_attributes( array( 'class' => 'badge' ) ); // phpcs:ignore ?> href="<?php echo esc_url( $href ); ?>" data-fz="badge"><b data-fz="badge-title"><?php echo esc_html( $title ); ?></b><span class="when" data-fz="badge-when"><?php echo esc_html( $when ); ?></span><span class="count" data-fz="badge-pill"><?php echo esc_html( $pill ); ?></span></a>

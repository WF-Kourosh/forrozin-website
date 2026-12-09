<?php
/**
 * fz/event-badge: the most relevant special event, with countdown.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

$today = fz_today();
$live  = array_values( array_filter( fz_specials_data(), function ( $s ) use ( $today ) {
	return fz_visible( $s, $today );
} ) );
usort( $live, function ( $a, $b ) use ( $today ) {
	$pa = fz_promoted( $a, $today );
	$pb = fz_promoted( $b, $today );
	if ( $pa !== $pb ) {
		return $pa ? -1 : 1;
	}
	return strcmp( $a['countFrom'], $b['countFrom'] );
} );

if ( $live ) {
	$s     = $live[0];
	$href  = '#' . $s['id'];
	$title = $s['title'];
	$when  = $s['when'];
	$pill  = fz_pill_text( $s, $today ) . ( $s['soldOut'] && $today < $s['countFrom'] ? ' · ausverkauft' : '' );
} else {
	$href  = 'https://t.me/Forrozin';
	$title = 'Neue Kursreihe';
	$when  = 'Termine werden bald angekündigt';
	$pill  = 'Auf Telegram folgen';
}
?>
<a <?php echo get_block_wrapper_attributes( array( 'class' => 'badge' ) ); // phpcs:ignore ?> href="<?php echo esc_url( $href ); ?>" data-fz="badge"><b data-fz="badge-title"><?php echo esc_html( $title ); ?></b><span class="when" data-fz="badge-when"><?php echo esc_html( $when ); ?></span><span class="count" data-fz="badge-pill"><?php echo esc_html( $pill ); ?></span></a>

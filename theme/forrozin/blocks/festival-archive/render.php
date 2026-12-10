<?php
/**
 * fz/festival-archive: past events. Every archivable event is printed; schedule.js shows the ones
 * that have ended for the visitor's date.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_has_data() ) {
	return; // plugin "Forrózin Kurse & Events" not active: nothing to show
}

$today = fz_today();
$items = array_reverse( array_filter( fz_public_specials( $today ), function ( $s ) {
	return $s['archive'] && '' !== $s['end'];
} ) );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'fz-archive' ) ); // phpcs:ignore ?> data-fz="archive">
	<h3 id="archiv">Festival- und Event-Archiv</h3>
	<ul>
		<?php foreach ( $items as $s ) : ?>
			<li data-fz-end="<?php echo esc_attr( $s['end'] ); ?>"<?php echo $s['end'] < $today ? '' : ' hidden'; ?>><a href="<?php echo esc_url( $s['url'] ); ?>"><?php echo esc_html( $s['title'] ); ?> <small><?php echo esc_html( $s['when'] ); ?></small></a></li>
		<?php endforeach; ?>
		<li><span>Nächstes Festival <small>wird hier angekündigt</small></span></li>
	</ul>
</div>

<?php
/**
 * fz/events-slot: special events. The "top" slot holds promoted events, the "below" slot the rest.
 * Every event is rendered once; schedule.js moves sections between slots for the visitor's date.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_has_data() ) {
	return; // plugin "Forrózin Kurse & Events" not active: nothing to show
}

$today    = fz_today();
$position = ( isset( $attributes['position'] ) && 'top' === $attributes['position'] ) ? 'top' : 'below';
$html     = '';

foreach ( fz_public_specials( $today, false ) as $s ) {
	$promoted = fz_promoted( $s, $today );
	if ( 'top' === $position && $promoted ) {
		$html .= fz_render_event_section( $s, false, $today );
	} elseif ( 'below' === $position && ! $promoted ) {
		$html .= fz_render_event_section( $s, ! fz_visible( $s, $today ), $today );
	}
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'fz-events-slot alignfull' ) ); // phpcs:ignore ?> data-fz-slot="<?php echo esc_attr( $position ); ?>"><?php echo $html; // phpcs:ignore -- built from escaped parts. ?></div>

<?php
/**
 * fz/flyers: flyer gallery of the current event, or of the current course series.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_has_data() ) {
	return; // plugin "Forrózin Kurse & Events" not active: nothing to show
}

if ( isset( $attributes['source'] ) && 'series' === $attributes['source'] ) {
	$flyers = fz_series_flyers();
} else {
	$post_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
	$flyers  = $post_id && ! post_password_required( $post_id ) ? fz_flyers_data( fz_json_ids( get_post_meta( $post_id, 'fz_flyers', true ) ), get_post( $post_id ) ) : array();
}
if ( ! $flyers ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'flyer-gallery', 'id' => ! empty( $attributes['anchor'] ) ? $attributes['anchor'] : 'flyer' ) ); // phpcs:ignore ?>>
	<h2>Flyer</h2>
	<p class="muted">Zum Ansehen antippen, zum Teilen herunterladen.</p>
	<?php echo fz_render_flyers( $flyers, 'is-gallery' ); // phpcs:ignore -- escaped inside. ?>
</section>

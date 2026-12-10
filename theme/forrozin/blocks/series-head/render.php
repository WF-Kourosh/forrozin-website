<?php
/**
 * fz/series-head: heading of the course section. Text and flyer come from Kurse → Kursreihe & Flyer.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_has_data() ) {
	return; // plugin "Forrózin Kurse & Events" not active: nothing to show
}

$label  = get_option( 'fz_series_label', '' );
$intro  = get_option( 'fz_series_intro', '' );
$flyers = fz_series_flyers();
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'series-head' . ( $flyers ? ' has-flyer' : '' ) ) ); // phpcs:ignore ?>>
	<div>
		<?php if ( $label ) : ?><p class="eyebrow"><?php echo esc_html( $label ); ?></p><?php endif; ?>
		<h2>Kurse &amp; Termine</h2>
		<?php if ( $intro ) : ?><p class="sec-intro"><?php echo esc_html( $intro ); ?></p><?php endif; ?>
	</div>
	<?php echo fz_render_flyers( array_slice( $flyers, 0, 1 ), 'is-compact' ); // phpcs:ignore -- escaped inside. ?>
</div>

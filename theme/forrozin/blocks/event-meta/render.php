<?php
/**
 * fz/event-meta: on an event's own page, the same status, date line and ticket button as its
 * homepage section. schedule.js keeps the status up to date for the visitor's date.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_has_data() ) {
	return; // plugin "Forrózin Kurse & Events" not active: nothing to show
}

$event_id = isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
$event    = $event_id ? get_post( $event_id ) : null;
if ( ! $event || 'fz_event' !== $event->post_type || post_password_required( $event ) ) { // behind a password: only the password form
	return;
}
/* Built from the post itself, so drafts and scheduled events show it in the preview too. */
$s = fz_special_from_post( $event );
$today  = fz_today();
$ticket = esc_url_raw( (string) get_post_meta( $event->ID, 'fz_ticket_url', true ), array( 'http', 'https' ) );
$label  = (string) get_post_meta( $event->ID, 'fz_ticket_label', true );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'event-meta' ) ); // phpcs:ignore ?>>
	<?php if ( '' !== $s['end'] ) : ?>
		<span class="status-pill" data-fz-pill="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( fz_status_text( $s, $today, 'section' ) ); ?></span>
	<?php endif; ?>
	<?php if ( '' !== $s['when'] ) : ?>
		<span class="event-when"><?php echo esc_html( $s['when'] ); ?></span>
	<?php endif; ?>
	<?php if ( $ticket ) : ?>
		<a class="btn btn-event" href="<?php echo esc_url( $ticket ); ?>" data-fz-until="<?php echo esc_attr( $s['end'] ); ?>"<?php echo '' !== $s['end'] && $s['end'] < $today ? ' hidden' : ''; ?>><?php echo esc_html( '' !== $label ? $label : 'Tickets' ); ?></a>
	<?php endif; ?>
</div>

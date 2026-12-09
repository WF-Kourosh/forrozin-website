<?php
/**
 * fz/note: design note, only rendered in demo mode.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_demo_mode() || empty( $attributes['text'] ) ) {
	return;
}
?>
<p <?php echo get_block_wrapper_attributes( array( 'class' => 'note' ) ); // phpcs:ignore ?>><?php echo wp_kses( $attributes['text'], array( 'b' => array(), 'strong' => array(), 'em' => array() ) ); ?></p>

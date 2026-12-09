<?php
/**
 * fz/demo-banner: only in demo mode. "Entwurf" note, date simulator, design-notes toggle, live-demo link.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_demo_mode() ) {
	return;
}
$live = get_option( 'fz_live_demo_url', '' );
?>
<div class="ribbon" data-fz="ribbon">
	<div class="wrap">
		<span><b>Entwurf</b> · Vorschau der neuen Forrózin-Website, keine echte Seite. Inhalte Stand <?php echo esc_html( wp_date( 'd.m.Y' ) ); ?>.</span>
		<div class="tools">
			<label for="fz-sim">Datum simulieren:</label>
			<select id="fz-sim" data-fz="sim">
				<option value="">Heute (echtes Datum)</option>
				<option value="2026-11-01">01.11. · Festival angekündigt, Ticketverkauf</option>
				<option value="2026-11-12">12.11. · Festival angekündigt, Kurse oben</option>
				<option value="2026-11-22">22.11. · Programm steht, Festival wieder oben</option>
				<option value="2026-11-27">27.11. · Festival läuft</option>
				<option value="2026-12-09">09.12. · Kursreihe läuft</option>
				<option value="2026-12-22">22.12. · Weihnachtsfeier</option>
				<option value="2027-01-07">07.01. · Pause zwischen Kursreihen</option>
			</select>
			<button type="button" data-fz="notes-toggle" aria-pressed="false">Design-Notizen zeigen</button>
			<?php if ( $live ) : ?>
				<a class="try" href="<?php echo esc_url( $live ); ?>">Selbst ausprobieren</a>
			<?php endif; ?>
		</div>
	</div>
</div>

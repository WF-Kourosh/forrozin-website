<?php
/**
 * fz/schedule: agenda + weekly plan with level filter. schedule.js makes it interactive.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

if ( ! fz_has_data() ) {
	return; // plugin "Forrózin Kurse & Events" not active: nothing to show
}

$today = fz_today();
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'fz-schedule' ) ); // phpcs:ignore ?> data-fz="schedule">
	<div class="series-end" data-fz="series-end" hidden>
		<div><b>Die aktuelle Kursreihe ist vorbei.</b><p>Die nächste Kursreihe wird bald angekündigt. Auf Telegram erfährst du's zuerst.</p></div>
		<a class="btn btn-ink" href="https://t.me/Forrozin">Telegram-Kanal</a>
	</div>
	<div class="controls">
		<div class="seg view" role="group" aria-label="Ansicht">
			<button type="button" data-v="agenda" aria-pressed="true">Nächste Termine</button>
			<button type="button" data-v="week" aria-pressed="false">Wochenplan</button>
		</div>
		<div class="seg filter" role="group" aria-label="Kurse filtern">
			<button type="button" data-f="all" aria-pressed="true">Alle</button>
			<button type="button" data-f="new" aria-pressed="false">Ich bin neu</button>
			<button type="button" data-f="exp" aria-pressed="false">Ich tanze schon</button>
		</div>
	</div>
	<div data-fz="view-agenda">
		<div class="agenda" data-fz="agenda"><?php echo fz_render_agenda_fallback( $today ); // phpcs:ignore -- escaped inside. ?></div>
		<button type="button" class="more" data-fz="more" aria-expanded="false" hidden>Alle weiteren Termine anzeigen</button>
		<div class="ext" data-fz="ext"></div>
	</div>
	<div data-fz="view-week" hidden>
		<div class="days" data-fz="days"></div>
	</div>
</div>

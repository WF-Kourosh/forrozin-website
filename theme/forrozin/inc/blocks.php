<?php
/**
 * Dynamic blocks. All are rendered in PHP (no build step); the editor previews them with ServerSideRender.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	wp_register_script(
		'forrozin-blocks-editor',
		FZ_URI . '/assets/js/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components' ),
		FZ_VERSION,
		true
	);
	foreach ( glob( FZ_DIR . '/blocks/*/block.json' ) as $file ) {
		register_block_type( dirname( $file ) );
	}
	register_block_pattern_category( 'forrozin', array( 'label' => 'Forrózin' ) );
} );

/** Block markup for a design note (used in patterns). Notes only render in demo mode. */
function fz_note( $text ) {
	return get_comment_delimited_block_content( 'fz/note', array( 'text' => $text ), '' );
}

/** Text for an event's status pill, e.g. "In 5 Tagen", "Läuft gerade!". Mirrors pillFor() in schedule.js. */
function fz_pill_text( $s, $today ) {
	if ( '' !== $s['end'] && $today > $s['end'] ) {
		return 'Vorbei'; // first: also when "Erster Tag" was set after "Letzter Tag" by mistake
	}
	$n = (int) round( ( strtotime( $s['countFrom'] ) - strtotime( $today ) ) / DAY_IN_SECONDS );
	if ( $n > 1 ) {
		return 'In ' . $n . ' Tagen';
	}
	if ( 1 === $n ) {
		return 'Morgen';
	}
	if ( $today <= $s['end'] ) {
		return $s['countFrom'] === $s['end'] ? 'Heute!' : 'Läuft gerade!';
	}
	return 'Vorbei';
}

/**
 * Full status text for an event. A labelled top period (e.g. "Ticketverkauf läuft") wins over the countdown.
 * $where is 'section' (pill on the event) or 'badge' (hero badge). Mirrors core.status() in schedule.js.
 */
function fz_status_text( $s, $today, $where = 'section' ) {
	$pill = fz_pill_text( $s, $today );
	if ( '' !== $s['end'] && $today > $s['end'] ) {
		return $pill; // "Vorbei", even if an extra period was set too long
	}
	if ( $s['soldOut'] && $today < $s['countFrom'] ) {
		/* Sold out wins over labels like "Ticketverkauf läuft". */
		return 'badge' === $where ? $pill . ' · ausverkauft' : 'Pässe ausverkauft · ' . $pill;
	}
	$r = fz_top_range( $s, $today );
	if ( $r && '' !== $r['label'] ) {
		return $r['label'];
	}
	return $pill;
}

/** Flyer thumbnails with "Herunterladen" links. schedule.js opens them large on click. */
function fz_render_flyers( $flyers, $class = '' ) {
	if ( ! $flyers ) {
		return '';
	}
	$html = '<div class="flyers' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">';
	foreach ( $flyers as $f ) {
		$html .= '<figure class="flyer"><a class="flyer-img" href="' . esc_url( $f['full'] ) . '" data-fz-flyer data-download="' . esc_attr( $f['file'] ) . '">'
			. '<img src="' . esc_url( $f['thumb'] ) . '" alt="' . esc_attr( $f['alt'] ) . '" width="' . (int) $f['w'] . '" height="' . (int) $f['h'] . '" loading="lazy" decoding="async"></a>'
			. '<figcaption><a href="' . esc_url( $f['full'] ) . '" download="' . esc_attr( $f['file'] ) . '" aria-label="' . esc_attr( 'Flyer herunterladen: ' . $f['alt'] ) . '">Flyer herunterladen</a></figcaption></figure>';
	}
	return $html . '</div>';
}

/** Flyers of the current course series (set under Kurse → Kursreihe & Flyer). */
function fz_series_flyers() {
	return fz_flyers_data( fz_json_ids( get_option( 'fz_series_flyers', '[]' ) ) );
}

/**
 * The event's text for its homepage section, rendered like on the event's own page (the event is
 * the current post, shortcodes and image markup work), but without top-level groups marked
 * "event-details" (travel details, directions), which only belong on the event page.
 */
function fz_section_content( $event ) {
	static $depth = 0;
	if ( $depth > 0 ) {
		return ''; // an events block inside an event's text would otherwise render itself forever
	}
	$keep = array_filter( parse_blocks( $event->post_content ), function ( $b ) {
		$class = isset( $b['attrs']['className'] ) ? (string) $b['attrs']['className'] : '';
		return ! preg_match( '/(^|\s)event-details(\s|$)/', $class );
	} );
	global $post;
	$before = $post;
	$post   = $event; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- restored below.
	setup_postdata( $event );
	$depth++;
	$html = apply_filters( 'the_content', serialize_blocks( $keep ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- core filter.
	$depth--;
	$post = $before; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	if ( $before ) {
		setup_postdata( $before );
	} else {
		wp_reset_postdata();
	}
	return $html;
}

/** One special event as a homepage section. */
function fz_render_event_section( $s, $hidden, $today ) {
	$post = get_post( $s['pid'] ); // already loaded with the event data, no extra query
	if ( ! $post ) {
		return '';
	}
	$all = fz_special_flyers( $s );
	$eyebrow = get_post_meta( $post->ID, 'fz_eyebrow', true );
	$ticket  = esc_url_raw( (string) get_post_meta( $post->ID, 'fz_ticket_url', true ), array( 'http', 'https' ) );
	$label   = get_post_meta( $post->ID, 'fz_ticket_label', true );
	$pill    = fz_status_text( $s, $today, 'section' );
	$flyers  = fz_render_flyers( array_slice( $all, 0, 2 ) );
	$more    = count( $all ) - 2;
	if ( $more > 0 ) {
		$flyers = substr( $flyers, 0, -6 ) . '<a class="textlink flyer-more" href="' . esc_url( get_permalink( $post ) ) . '#flyer">Alle ' . count( $all ) . ' Flyer ansehen</a></div>';
	}
	$style = in_array( $s['style'], array( 'festival', 'feier' ), true ) ? $s['style'] : 'festival';

	ob_start();
	?>
	<section class="fz-event fz-event--<?php echo esc_attr( $style ); ?>" id="<?php echo esc_attr( fz_event_anchor( $s ) ); ?>" data-fz-event="<?php echo esc_attr( $s['id'] ); ?>"<?php echo $hidden ? ' hidden' : ''; ?>>
		<div class="wrap">
			<div class="sec-head">
				<div>
					<?php if ( $eyebrow ) : ?><p class="eyebrow"><?php echo esc_html( $eyebrow ); ?></p><?php endif; ?>
					<h2><?php echo esc_html( $s['title'] ); ?></h2>
					<?php if ( has_excerpt( $post ) ) : ?><p><?php echo esc_html( get_the_excerpt( $post ) ); ?></p><?php endif; ?>
				</div>
				<span class="status-pill" data-fz-pill="<?php echo esc_attr( $s['id'] ); ?>"><?php echo esc_html( $pill ); ?></span>
			</div>
			<div class="fz-event-grid<?php echo $flyers ? ' has-flyers' : ''; ?>">
				<div class="fz-event-body"><?php echo fz_section_content( $post ); // phpcs:ignore WordPress.Security.EscapeOutput -- block content. ?></div>
				<?php echo $flyers; // phpcs:ignore -- escaped in fz_render_flyers(). ?>
			</div>
			<div class="fest-foot">
				<?php if ( $ticket ) : ?>
					<a class="btn btn-event" href="<?php echo esc_url( $ticket ); ?>"><?php echo esc_html( $label ? $label : 'Tickets' ); ?></a>
				<?php endif; ?>
				<a class="textlink" href="<?php echo esc_url( get_permalink( $post ) ); ?>">Alle Infos zum Event</a>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/** Server-side first state of the agenda (schedule.js replaces it with the interactive version). */
function fz_render_agenda_fallback( $today, $max_days = 5 ) {
	$groups = array();
	foreach ( fz_all_entries( $today ) as $e ) {
		if ( $e['date'] < $today ) {
			continue;
		}
		$groups[ $e['date'] ][] = $e;
	}
	if ( ! $groups ) {
		return '<p class="empty">Gerade stehen keine Termine im Kalender. Die nächste Kursreihe wird bald angekündigt, auf Telegram zuerst.</p>';
	}
	$weekdays = array( 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' );
	$html     = '';
	foreach ( array_slice( $groups, 0, $max_days, true ) as $date => $items ) {
		$ts    = strtotime( $date . ' 12:00:00' );
		$html .= '<article class="aday"><div class="adate"><span class="wd">' . esc_html( $weekdays[ (int) gmdate( 'w', $ts ) ] ) . '</span><span class="dm">' . esc_html( gmdate( 'd.m.', $ts ) ) . '</span></div><ul class="aitems">';
		foreach ( $items as $e ) {
			$sub   = $e['cancel'] ? ( 'entfällt' === $e['cancel'] ? 'Fällt aus' : 'Fällt aus: ' . $e['cancel'] ) : implode( ' · ', array_filter( array( $e['swap'], $e['place'], $e['swap'] ? '' : $e['who'] ) ) );
			$html .= '<li class="aitem' . ( $e['cancel'] ? ' cancel' : '' ) . '"><time>' . esc_html( $e['time'] ) . '</time><div class="what"><b>' . esc_html( $e['name'] ) . '</b><span class="sub">' . esc_html( $sub ) . '</span></div><span class="chip lv">' . esc_html( $e['cancel'] ? 'entfällt' : ( 'special' === $e['lv'] ? 'Für alle' : fz_level_label( $e['lv'] ) ) ) . '</span></li>';
		}
		$html .= '</ul></article>';
	}
	return $html;
}

/*
 * The event page shows the excerpt as its intro. Without a written excerpt WordPress would cut the
 * first 55 words out of the programme, so show nothing then (like the homepage section).
 */
add_filter( 'render_block_core/post-excerpt', function ( $html, $block, $instance ) {
	$post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : get_the_ID();
	if ( $post_id && 'fz_event' === get_post_type( $post_id ) && ! has_excerpt( $post_id ) ) {
		return '';
	}
	return $html;
}, 10, 3 );

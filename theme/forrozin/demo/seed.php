<?php
/**
 * Demo content for the showcase: the real November/December 2026 programme of Forrózin Freiburg.
 *
 * Run after wp-load.php with the theme and the plugin "Forrózin Kurse & Events" active
 * (see blueprint/*.json). Safe to run more than once:
 * entries are found by slug and updated.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

/*
 * Problems are collected and reported together at the end by failing this step, which stops
 * Playground and so the export. (Playground only shows a step's output when the step fails.)
 */
$GLOBALS['fz_seed_errors'] = array();
if ( ! function_exists( 'fz_seed_error' ) ) {
	function fz_seed_error( $message ) {
		$GLOBALS['fz_seed_errors'][] = $message;
	}
}

/* Courses and events come from the plugin "Forrózin Kurse & Events": without it there is nothing to fill in. */
if ( ! post_type_exists( 'fz_course' ) || ! post_type_exists( 'fz_event' ) || ! function_exists( 'fz_courses_data' ) ) {
	echo "Forrózin demo content has problems:\nDas Plugin \"Forrózin Kurse & Events\" ist nicht aktiv (Blueprint: activatePlugin/installPlugin vor dem Seed).\n";
	exit( 1 );
}

/* ---------------- settings ---------------- */
update_option( 'blogname', 'Forrózin Freiburg' );
update_option( 'blogdescription', 'Forró tanzen in Freiburg' );
update_option( 'timezone_string', 'Europe/Berlin' );
update_option( 'date_format', 'j. F Y' );
update_option( 'time_format', 'H:i' );
update_option( 'start_of_week', 1 );
update_option( 'default_comment_status', 'closed' );
update_option( 'default_ping_status', 'closed' );
update_option( 'fz_demo_mode', 1 );
update_option( 'fz_live_demo_url', 'https://playground.wordpress.net/?blueprint-url=' . rawurlencode( 'https://wf-kourosh.github.io/forrozin-website/blueprint.json' ) );

/* Remove WordPress's sample content. */
foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ), array( 'privacy-policy', 'page' ) ) as $sample ) {
	$p = get_page_by_path( $sample[0], OBJECT, $sample[1] );
	if ( $p ) {
		wp_delete_post( $p->ID, true );
	}
}

/* ---------------- helpers ---------------- */
function fz_seed_upsert( $type, $slug, $args, $meta = array() ) {
	$existing = get_page_by_path( $slug, OBJECT, $type );
	$args     = array_merge(
		array(
			'post_type'   => $type,
			'post_name'   => $slug,
			'post_status' => 'publish',
			'post_author' => 1,
		),
		$args
	);
	if ( $existing ) {
		$args['ID'] = $existing->ID;
		$id         = wp_update_post( wp_slash( $args ), true );
	} else {
		$id = wp_insert_post( wp_slash( $args ), true );
	}
	if ( is_wp_error( $id ) ) {
		fz_seed_error( 'Fehler bei ' . $slug . ': ' . $id->get_error_message() );
		return 0;
	}
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, is_array( $value ) ? wp_slash( wp_json_encode( $value, JSON_UNESCAPED_UNICODE ) ) : $value );
	}
	return $id;
}

function fz_seed_dates( $list, $extra = array() ) {
	$out = array();
	foreach ( $list as $d ) {
		$out[] = array_merge( array( 'date' => $d, 'status' => 'ok' ), isset( $extra[ $d ] ) ? $extra[ $d ] : array() );
	}
	return $out;
}

function fz_seed_p( $html, $class = '' ) {
	$attrs = $class ? ' {"className":"' . $class . '"}' : '';
	$cls   = $class ? ' class="' . $class . '"' : '';
	return "<!-- wp:paragraph{$attrs} -->\n<p{$cls}>{$html}</p>\n<!-- /wp:paragraph -->\n\n";
}

function fz_seed_list( $items, $class = '' ) {
	$attrs = $class ? ' {"className":"' . $class . '"}' : '';
	$out   = "<!-- wp:list{$attrs} -->\n<ul class=\"wp-block-list" . ( $class ? ' ' . $class : '' ) . '">';
	foreach ( $items as $li ) {
		$out .= "<!-- wp:list-item -->\n<li>{$li}</li>\n<!-- /wp:list-item -->";
	}
	return $out . "</ul>\n<!-- /wp:list -->\n\n";
}

function fz_seed_day( $date, $title, $hours, $items, $price = '' ) {
	$cls = 'fz-day-' . $date;
	$out = "<!-- wp:column {\"className\":\"{$cls}\"} -->\n<div class=\"wp-block-column {$cls}\">";
	$out .= "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">{$title}</h3>\n<!-- /wp:heading -->\n\n";
	$out .= fz_seed_p( $hours, 'hrs' );
	$out .= fz_seed_list( $items );
	if ( $price ) {
		$out .= fz_seed_p( $price, 'price' );
	}
	return $out . "</div>\n<!-- /wp:column -->";
}

/* ---------------- course series ---------------- */
$tue = array( '2026-11-03', '2026-11-10', '2026-11-17', '2026-11-24', '2026-12-01', '2026-12-08', '2026-12-15' );
// The old site lists 15.12. as the last Thursday date, but that is a Tuesday; the demo uses 17.12. (see the note in patterns/kurse.php).
$thu = array( '2026-11-05', '2026-11-12', '2026-11-19', '2026-11-26', '2026-12-03', '2026-12-10', '2026-12-17' );
$chk = array();

$courses = array(
	array( 'mittelstufe-2', 'Forró Mittelstufe 2', 'tue', '20:00', '21:00', 'E-Werk', '', 'mit Marina', '4', false, fz_seed_dates( $tue ) ),
	array( 'mittelstufe-1', 'Forró Mittelstufe 1', 'tue', '21:00', '22:00', 'E-Werk', '', 'mit Marina', '3', false, fz_seed_dates( $tue ) ),
	array( 'freies-tanzen-dienstag', 'Freies Tanzen', 'tue', '22:15', '24:00', 'E-Werk', '', 'offen für alle', 'all', false, fz_seed_dates( $tue ) ),
	array( 'basics-2', 'Forró Basics 2', 'thu', '19:00', '20:00', 'Tanzhalle', 'Saal 4', 'mit Isa & Fabi', '2', false,
		fz_seed_dates( $thu, array_merge( $chk, array( '2026-11-19' => array( 'status' => 'cancel', 'note' => 'nur Basics 1' ) ) ) ) ),
	array( 'basics-1', 'Forró Basics 1', 'thu', '20:00', '21:15', 'Tanzhalle', 'Saal 1', 'mit Isa & Fabi', '1', true,
		fz_seed_dates( $thu, array_merge( $chk, array( '2026-11-26' => array( 'status' => 'swap', 'note' => 'Pre-Party-Workshop, für Kursteilnehmende gratis' ) ) ) ) ),
	array( 'gafieira-pratica', 'Samba de Gafieira Prática', 'thu', '20:00', '21:00', 'Tanzhalle', 'Saal 4', 'mit Luisa & António · auf Spendenbasis', 'gaf', false,
		array(
			array( 'date' => '2026-11-12', 'status' => 'ok', 'theme' => 'Facão' ),
			array( 'date' => '2026-11-19', 'status' => 'cancel' ),
			array( 'date' => '2026-11-26', 'status' => 'cancel', 'note' => 'Festival' ),
			array( 'date' => '2026-12-03', 'status' => 'ok', 'theme' => 'Pescaria' ),
			array( 'date' => '2026-12-10', 'status' => 'ok', 'theme' => 'Corte' ),
			array( 'date' => '2026-12-17', 'status' => 'ok', 'theme' => 'Manteiga' ),
		) ),
	array( 'freies-tanzen-donnerstag', 'Freies Tanzen', 'thu', '21:15', '24:00', 'Tanzhalle', 'Saal 1', 'offen für alle', 'all', false,
		fz_seed_dates( array( '2026-11-05', '2026-11-12', '2026-11-19', '2026-12-03', '2026-12-10', '2026-12-17' ) ) ),
);
foreach ( $courses as $i => $c ) {
	fz_seed_upsert( 'fz_course', $c[0], array( 'post_title' => $c[1], 'menu_order' => $i + 1 ), array(
		'fz_weekday'  => $c[2],
		'fz_start'    => $c[3],
		'fz_end'      => $c[4],
		'fz_place'    => $c[5],
		'fz_room'     => $c[6],
		'fz_teachers' => $c[7],
		'fz_level'    => $c[8],
		'fz_starter'  => $c[9],
		'fz_dates'    => $c[10],
	) );
}

/* Unisport (Hochschulsport, Wintersemester 26/27): someone else's courses, shown compactly with a sign-up link. */
$uni_dates = fz_seed_dates( array( '2026-10-28', '2026-11-04', '2026-11-11', '2026-11-18', '2026-11-25', '2026-12-02', '2026-12-09', '2026-12-16', '2026-12-23', '2027-01-13', '2027-01-20', '2027-01-27', '2027-02-03', '2027-02-10' ) );
$uni       = array(
	'fz_weekday'   => 'wed',
	'fz_place'     => 'Turnhalle Schwarzwaldstr. 175',
	'fz_room'      => '',
	'fz_teachers'  => 'mit Lisa & Philipp',
	'fz_starter'   => false,
	'fz_dates'     => $uni_dates,
	'fz_ext_label' => 'Unisport',
	'fz_ext_url'   => 'https://www.hochschulsport-freiburg.de/angebote/aktueller_zeitraum/_Forr_.html',
	'fz_ext_note'  => 'für Studierende & Uni-Beschäftigte, Anmeldung beim Hochschulsport',
);
fz_seed_upsert( 'fz_course', 'unisport-mittelstufe', array( 'post_title' => 'Unisport Mittelstufe', 'menu_order' => 20 ), array_merge( $uni, array( 'fz_start' => '17:30', 'fz_end' => '19:00', 'fz_level' => '3' ) ) );
fz_seed_upsert( 'fz_course', 'unisport-anfaenger', array( 'post_title' => 'Unisport Anfänger:innen', 'menu_order' => 21 ), array_merge( $uni, array( 'fz_start' => '19:00', 'fz_end' => '20:30', 'fz_level' => '1' ) ) );

/* ---------------- flyers (from forrozinfreiburg.de, in demo/flyers) ---------------- */
function fz_seed_flyer( $file, $title ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_fz_seed_file', 'meta_value' => $file, 'posts_per_page' => 1, 'fields' => 'ids' ) );
	if ( $found ) {
		return (int) $found[0];
	}
	$path = __DIR__ . '/flyers/' . $file;
	if ( ! file_exists( $path ) ) {
		fz_seed_error( 'Flyer ' . $file . ': Datei fehlt in demo/flyers/' );
		return 0;
	}
	$up = wp_upload_bits( $file, null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! empty( $up['error'] ) ) {
		fz_seed_error( 'Flyer ' . $file . ': ' . $up['error'] );
		return 0;
	}
	$id = wp_insert_attachment( array( 'post_title' => $title, 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ), $up['file'] );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	update_post_meta( $id, '_fz_seed_file', $file );
	return (int) $id;
}

$fly = function ( $list ) {
	return array_values( array_filter( array_map( function ( $f ) {
		return fz_seed_flyer( $f[0], $f[1] );
	}, $list ) ) );
};
$festival_flyers = $fly( array(
	array( 'festival_november-2026.jpg', 'Flyer: Forrózin Freiburg Festival 27.–29.11.2026' ),
	array( 'festival_november-2026_schedule-overview.jpg', 'Flyer: Festival-Programm im Überblick' ),
	array( 'festival_november-2026_parties-00.jpg', 'Flyer: Festival-Partys' ),
	array( 'festival_november-2026_parties-preparty.jpg', 'Flyer: Pre-Party am 26.11.' ),
	array( 'festival_november-2026_parties-friday.jpg', 'Flyer: Party am Freitag' ),
	array( 'festival_november-2026_parties-saturday.jpg', 'Flyer: Party am Samstag' ),
	array( 'festival_november-2026_parties-sunday.jpg', 'Flyer: Party am Sonntag' ),
	array( 'festival_november-2026_workshops-00.jpg', 'Flyer: Festival-Workshops' ),
	array( 'festival_november-2026_workshops-saturday.jpg', 'Flyer: Workshops am Samstag' ),
	array( 'festival_november-2026_workshops-sunday.jpg', 'Flyer: Workshops am Sonntag' ),
) );
$xmas_flyers   = $fly( array( array( '2026-12-22_workshop-weihnachtsfeier.jpg', 'Flyer: Workshop & Weihnachtsfeier am 22.12. im E-Werk' ) ) );
$series_flyers = $fly( array( array( '2026-11_kursreihen_neu.jpg', 'Flyer: Kursplan November / Dezember 2026' ) ) );

update_option( 'fz_series_label', 'Kursreihe November / Dezember' );
update_option( 'fz_series_intro', 'Kursreihen mit 7 Terminen, Gafieira-Prática und freies Tanzen. Ausfälle und Sonder-Events sind schon eingetragen.' );
update_option( 'fz_series_flyers', wp_json_encode( $series_flyers ) );

/* ---------------- special events ---------------- */
$note = function ( $text ) {
	return fz_note( $text ) . "\n\n";
};

$festival = $note( '<b>Wann steht was oben?</b> Nach der Ankündigung steht das Festival eine Woche ganz oben ("Ticketverkauf läuft"), rutscht dann unter die Kurse und kommt 7 Tage vorher wieder nach oben, wenn das Programm steht. Danach wandert es von selbst ins Archiv. Beides stellt man beim Event ein, probier es oben mit "Datum simulieren". Das Programm ist Text, die Flyer gibt es daneben zum Ansehen und Herunterladen.' )
	. "<!-- wp:columns {\"className\":\"fz-programme\"} -->\n<div class=\"wp-block-columns fz-programme\">"
	. fz_seed_day( '2026-11-26', 'Do 26.11.', 'Pre-Party · 20–01 Uhr', array(
		'<strong>20:00</strong> Open-Level-Workshop <em>Connection and Embrace</em> mit Marina Lehmann, für Basics-1-Teilnehmende gratis',
		'<strong>21:00</strong> DJ Marinês',
		'<strong>23:00</strong> DJ Fernandinho',
	), 'Workshop + Party 15 € · nur Party 10 €' )
	. fz_seed_day( '2026-11-27', 'Fr 27.11.', '20–03 Uhr', array(
		'<strong>19:00</strong> Check-in',
		'<strong>20:00</strong> Welcome-Workshop <em>Turns on Base 2</em> mit Camila Alves, für alle Pässe',
		'<strong>21:00</strong> DJ Nikolai',
		'<strong>23:00</strong> Ramon Vieira',
		'<strong>01:00</strong> DJ Magno',
	) )
	. fz_seed_day( '2026-11-28', 'Sa 28.11.', '17–04 Uhr', array(
		'<strong>17:00</strong> DJ Marinês',
		'<strong>17:45</strong> Nandinho Barros',
		'<strong>19:30</strong> Pause bis 21:30',
		'<strong>21:30</strong> DJ Marinês',
		'<strong>00:00</strong> Alex Corrente',
		'<strong>02:00</strong> DJ Fernandinho',
	) )
	. fz_seed_day( '2026-11-29', 'So 29.11.', '16–24 Uhr', array(
		'<strong>16:00</strong> DJ Fernandinho',
		'<strong>18:00</strong> Alex Corrente',
		'<strong>20:00</strong> DJ Magno',
		'<strong>22:00</strong> DJ Nikolai',
	) )
	. "</div>\n<!-- /wp:columns -->\n\n"
	. fz_seed_p( 'Workshops tagsüber in drei Sälen. Die Workshop-Pläne findest du bei den Flyern.' );

$festival_page = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Anreise</h2>\n<!-- /wp:heading -->\n\n"
	. fz_seed_list( array(
		'<strong>Ort:</strong> Tanzhalle Freiburg, Markgrafenstraße 38',
		'<strong>Straßenbahn 5</strong> bis Dorfbrunnen oder <strong>Bus 14</strong> bis Markgrafenstraße',
		'<strong>Nächster Flughafen:</strong> EuroAirport Basel-Mulhouse-Freiburg, von dort mit Flixbus direkt zum Hauptbahnhof Freiburg',
	) )
	. "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Übernachten in der Nähe</h2>\n<!-- /wp:heading -->\n\n"
	. fz_seed_list( array( 'Gästehaus Goethe-Institut, ca. 10 Minuten', 'StayInn Freiburg, Hostel &amp; Gästehaus, ca. 10 Minuten', 'Black Forest Hostel, ca. 30 Minuten' ) )
	. "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Pässe weitergeben</h2>\n<!-- /wp:heading -->\n\n"
	. fz_seed_p( 'Die Festivalpässe sind ausverkauft. Wer einen Pass kaufen oder weitergeben möchte, schreibt an das Orga-Team: Wir prüfen den Pass und übertragen ihn. Bitte keine anderen Wege, es sind Betrüger unterwegs.' );
/* Only on the event page, not in the homepage section (see .event-details in site.css). */
$festival .= "<!-- wp:group {\"className\":\"event-details\",\"layout\":{\"type\":\"default\"}} -->
<div class=\"wp-block-group event-details\">" . $festival_page . "</div>
<!-- /wp:group -->

";

fz_seed_upsert( 'fz_event', 'festival-2026', array(
	'post_title'   => 'Forrózin Freiburg Festival',
	'post_excerpt' => '26.–29. November in der Tanzhalle, Markgrafenstraße 38. Festivalpässe sind ausverkauft, für die Pre-Party gibt es keinen Vorverkauf: einfach vorbeikommen.',
	'post_content' => $festival,
	'post_date'    => '2026-10-30 12:00:00',
), array(
	'fz_style'        => 'festival',
	'fz_eyebrow'      => 'Forrózin Freiburg Festival 2026',
	'fz_when'         => '27.–29.11. · Pre-Party am 26.11.',
	'fz_place'        => 'Tanzhalle',
	'fz_announce'     => '2026-10-30',
	'fz_top_days'     => 7,
	'fz_top_extra'    => array( array( 'from' => '2026-10-30', 'to' => '2026-11-06', 'label' => 'Ticketverkauf läuft' ) ),
	'fz_flyers'       => $festival_flyers,
	'fz_count_from'   => '2026-11-27',
	'fz_end'          => '2026-11-29',
	'fz_ticket_url'   => 'https://pretix.eu/Forrozin/festival-2026/',
	'fz_ticket_label' => 'Ticket-Shop (ausverkauft)',
	'fz_sold_out'     => true,
	'fz_archive'      => true,
	'fz_entries'      => array(
		array( 'date' => '2026-11-26', 'time' => '20:00–01:00', 'title' => 'Festival-Pre-Party', 'note' => 'Workshop mit Marina Lehmann, DJs Marinês & Fernandinho' ),
		array( 'date' => '2026-11-27', 'time' => '20:00–03:00', 'title' => 'Festival: Freitagsparty', 'note' => 'Welcome-Workshop, DJ Nikolai, Ramon Vieira, DJ Magno' ),
		array( 'date' => '2026-11-28', 'time' => '17:00–04:00', 'title' => 'Festival: Samstagsparty', 'note' => 'DJ Marinês, Nandinho Barros, Alex Corrente, DJ Fernandinho' ),
		array( 'date' => '2026-11-29', 'time' => '16:00–24:00', 'title' => 'Festival: Sonntagsparty', 'note' => 'DJ Fernandinho, Alex Corrente, DJ Magno, DJ Nikolai' ),
	),
) );

$xmas = $note( '<b>Event mit Ablaufdatum:</b> Erscheint ab der Ankündigung (04.12.) automatisch unter den Kursen, steht 7 Tage vorher ganz oben (die Zahl stellt man beim Event ein) und verschwindet nach dem 22.12. von selbst. Niemand muss daran denken.' )
	. "<!-- wp:columns {\"className\":\"feier-grid\"} -->\n<div class=\"wp-block-columns feier-grid\"><!-- wp:column {\"width\":\"40%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:40%\">"
	. fz_seed_p( '22.12.', 'feier-date' )
	. fz_seed_p( 'Dienstag im E-Werk<br>Eschholzstraße 77, 1. Stock', 'feier-meta' )
	. "</div>\n<!-- /wp:column -->\n\n<!-- wp:column -->\n<div class=\"wp-block-column\">"
	. fz_seed_list( array(
		'<strong>20:00</strong><strong>Open-Level-Workshop</strong><br>Thema wird noch bekannt gegeben',
		'<strong>21:30</strong><strong>Freies Tanzen &amp; Feiern</strong><br>Bringt gern weihnachtliche Snacks oder Getränke mit.',
	), 'feier-steps' )
	. "</div>\n<!-- /wp:column --></div>\n<!-- /wp:columns -->\n\n"
	/* Directions only on the event page, not in its homepage section (see fz_section_content). */
	. "<!-- wp:group {\"className\":\"event-details\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group event-details\"><!-- wp:pattern {\"slug\":\"forrozin/weg-ewerk\"} /--></div>\n<!-- /wp:group -->\n";

fz_seed_upsert( 'fz_event', 'weihnachtsfeier-2026', array(
	'post_title'   => 'Workshop & Weihnachtsfeier',
	'post_excerpt' => 'Zum Jahresende tanzen und feiern wir noch einmal zusammen. Alle sind willkommen, egal welches Level.',
	'post_content' => $xmas,
	'post_date'    => '2026-12-04 12:00:00',
), array(
	'fz_style'      => 'feier',
	'fz_eyebrow'    => 'Jahresabschluss',
	'fz_when'       => 'Di 22.12. · E-Werk',
	'fz_place'      => 'E-Werk',
	'fz_announce'   => '2026-12-04',
	'fz_top_days'   => 7,
	'fz_top_extra'  => array(),
	'fz_flyers'     => $xmas_flyers,
	'fz_count_from' => '2026-12-22',
	'fz_end'        => '2026-12-22',
	'fz_sold_out'   => false,
	'fz_archive'    => false,
	'fz_entries'    => array(
		array( 'date' => '2026-12-22', 'time' => '20:00–21:30', 'title' => 'Open-Level-Workshop', 'note' => 'Thema folgt · alle sind willkommen' ),
		array( 'date' => '2026-12-22', 'time' => 'ab 21:30', 'title' => 'Freies Tanzen & Weihnachtsfeier', 'note' => 'bringt gern Snacks oder Getränke mit' ),
	),
) );

fz_seed_upsert( 'fz_event', 'community-festival-2026', array(
	'post_title'   => 'Forrózin Community Festival',
	'post_excerpt' => 'Ein Festival aus unserer Community für unsere Community, 15.–17. Mai 2026 in der Tanzhalle.',
	'post_content' => fz_seed_list( array( 'Lokale DJs, Musiker:innen und Lehrende', 'Gemeinnützig und günstiger als sonst', 'Einsteigerfreundlich: für Neue, unsere Community und alle Forrózeir@s, die dazukommen wollen' ) )
		. fz_seed_p( 'Lerne die Menschen kennen, die diese Community mit Bewegung, Musik und Inspiration füllen, und genieße die gemütliche Forrózin-Atmosphäre.' ),
	'post_date'    => '2026-04-01 12:00:00',
), array(
	'fz_style'      => 'festival',
	'fz_when'       => '15.–17.05.2026',
	'fz_announce'   => '2026-04-01',
	'fz_top_days'   => 7,
	'fz_top_extra'  => array(),
	'fz_flyers'     => array(),
	'fz_ticket_url' => 'https://pretix.eu/Forrozin/community26/',
	'fz_ticket_label' => 'Ticket-Shop',
	'fz_count_from' => '2026-05-15',
	'fz_end'        => '2026-05-17',
	'fz_archive'    => true,
	'fz_entries'    => array(),
) );

/* ---------------- news posts (from forrozinfreiburg.de) ---------------- */
$posts = array(
	array( 'kursreihen-ab-november', '2026-11-04', 'Kursreihen ab November', 'Neu: Basics 2 am Donnerstag um 19 Uhr. Auch in der Festival-Woche finden die Kurse statt.', 'https://forrozinfreiburg.de/2026/11/04/kursreihen-ab-november/' ),
	array( 'update-zu-den-kursreihen', '2026-11-15', 'Update zu den Kursreihen', 'Samba de Gafieira läuft als offene Prática: jede Woche ein Thema, 10 Minuten Einführung, dann frei üben.', 'https://forrozinfreiburg.de/2026/11/15/update-zu-aktuellen-kursreihen/' ),
	array( 'festival-parties', '2026-11-21', 'Festival… Parties!', 'Das Party-Programm steht: Pre-Party am Donnerstag, dann drei Nächte mit DJs und Live-Musik in der Tanzhalle.', 'https://forrozinfreiburg.de/2026/11/21/festival-parties-2/' ),
	array( 'festival-workshops', '2026-11-25', 'Festival… Workshops!', 'Der Workshop-Plan für Samstag und Sonntag ist online.', 'https://forrozinfreiburg.de/2026/11/25/festival-workshops-3/' ),
	array( 'festival-workshop-details', '2026-11-28', 'Festival… Workshop-Details!', 'Beschreibungen zu allen Festival-Workshops, Saal für Saal.', 'https://forrozinfreiburg.de/2026/11/28/festival-workshop-details/' ),
	array( 'workshop-weihnachtsfeier', '2026-12-04', 'Workshop & Weihnachtsfeier am 22.12.', 'Open-Level-Workshop um 20 Uhr im E-Werk, danach freies Tanzen und Feiern. Bringt gern Snacks mit.', 'https://forrozinfreiburg.de/2026/12/04/forro-workshop-weihnachtsfeier-am-22-12-im-e-werk/' ),
);
foreach ( $posts as $p ) {
	fz_seed_upsert( 'post', $p[0], array(
		'post_title'   => $p[2],
		'post_excerpt' => $p[3],
		'post_date'    => $p[1] . ' 18:00:00',
		'post_content' => fz_seed_p( esc_html( $p[3] ) )
			. fz_seed_p( 'Diese Vorschau zeigt nur die Zusammenfassung. Den vollständigen Beitrag findest du auf der <a href="' . esc_url( $p[4] ) . '">bisherigen Website</a>.', 'meta' ),
	) );
}

/* ---------------- pages ---------------- */
$front = fz_seed_upsert( 'page', 'start', array(
	'post_title'   => 'Startseite',
	'post_content' => fz_seed_p( 'Die Startseite wird vom Theme gebaut (Kurse, Events, Neuigkeiten). Dieser Text erscheint nicht.' ),
) );
$news  = fz_seed_upsert( 'page', 'neuigkeiten', array( 'post_title' => 'Neuigkeiten', 'post_content' => '' ) );
require __DIR__ . '/pages.php';
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $front );
update_option( 'page_for_posts', $news );

/* ---------------- permalinks ---------------- */
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules( true );

if ( $GLOBALS['fz_seed_errors'] ) {
	/* Printed and then exit 1 (an exception would be replaced by WordPress's generic error page). */
	echo "Forrózin demo content has problems:\n" . implode( "\n", $GLOBALS['fz_seed_errors'] ) . "\n";
	exit( 1 );
}
echo "Forrózin demo content ready.\n";

<?php
/**
 * Demo content for the showcase: the real November/December 2026 programme of Forrózin Freiburg.
 *
 * Run after wp-load.php with the theme active (see blueprint/*.json). Safe to run more than once:
 * entries are found by slug and updated.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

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
		echo 'Fehler bei ' . esc_html( $slug ) . ': ' . esc_html( $id->get_error_message() ) . "\n";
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
$thu = array( '2026-11-05', '2026-11-12', '2026-11-19', '2026-11-26', '2026-12-03', '2026-12-10', '2026-12-15' );
$chk = array( '2026-12-15' => array( 'flag' => true, 'note' => 'Datum prüfen: 15.12. ist ein Dienstag' ) );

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
			array( 'date' => '2026-11-19', 'status' => 'cancel', 'note' => 'entfällt' ),
			array( 'date' => '2026-11-26', 'status' => 'cancel', 'note' => 'entfällt (Festival)' ),
			array( 'date' => '2026-12-03', 'status' => 'ok', 'theme' => 'Pescaria' ),
			array( 'date' => '2026-12-10', 'status' => 'ok', 'theme' => 'Corte' ),
			array( 'date' => '2026-12-15', 'status' => 'ok', 'theme' => 'Manteiga', 'flag' => true ),
		) ),
	array( 'freies-tanzen-donnerstag', 'Freies Tanzen', 'thu', '21:15', '24:00', 'Tanzhalle', 'Saal 1', 'offen für alle', 'all', false,
		fz_seed_dates( array( '2026-11-05', '2026-11-12', '2026-11-19', '2026-12-03', '2026-12-10' ) ) ),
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

/* ---------------- special events ---------------- */
$note = function ( $text ) {
	return fz_note( $text ) . "\n\n";
};

$festival = $note( '<b>Event mit Ablaufdatum:</b> Das Festival erscheint 4 Wochen vorher, steht in der Festivalwoche ganz oben und wandert danach von selbst ins Festival-Archiv unter "Neuigkeiten". Das Programm ist Text statt fünf Instagram-Bilder: lesbar auf dem Handy und von Google findbar.' )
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
	. fz_seed_p( 'Workshops tagsüber in drei Sälen, alle Details auf der Festival-Seite.' );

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
	'fz_promote'      => '2026-11-20',
	'fz_count_from'   => '2026-11-27',
	'fz_end'          => '2026-11-29',
	'fz_ticket_url'   => 'https://forrozinfreiburg.de/forrozin-freiburg-festival-november/',
	'fz_ticket_label' => 'Festival-Infos & Anreise',
	'fz_sold_out'     => true,
	'fz_archive'      => true,
	'fz_entries'      => array(
		array( 'date' => '2026-11-26', 'time' => '20:00–01:00', 'title' => 'Festival-Pre-Party', 'note' => 'Workshop mit Marina Lehmann, DJs Marinês & Fernandinho' ),
		array( 'date' => '2026-11-27', 'time' => '20:00–03:00', 'title' => 'Festival: Freitagsparty', 'note' => 'Welcome-Workshop, DJ Nikolai, Ramon Vieira, DJ Magno' ),
		array( 'date' => '2026-11-28', 'time' => '17:00–04:00', 'title' => 'Festival: Samstagsparty', 'note' => 'DJ Marinês, Nandinho Barros, Alex Corrente, DJ Fernandinho' ),
		array( 'date' => '2026-11-29', 'time' => '16:00–24:00', 'title' => 'Festival: Sonntagsparty', 'note' => 'DJ Fernandinho, Alex Corrente, DJ Magno, DJ Nikolai' ),
	),
) );

$xmas = $note( '<b>Event mit Ablaufdatum:</b> Erscheint ab der Ankündigung (04.12.) automatisch unter den Kursen, rutscht eine Woche vorher über die Kurse und verschwindet nach dem 22.12. von selbst. Niemand muss daran denken.' )
	. "<!-- wp:columns {\"className\":\"feier-grid\"} -->\n<div class=\"wp-block-columns feier-grid\"><!-- wp:column {\"width\":\"40%\"} -->\n<div class=\"wp-block-column\" style=\"flex-basis:40%\">"
	. fz_seed_p( '22.12.', 'feier-date' )
	. fz_seed_p( 'Dienstag im E-Werk<br>Eschholzstraße 77, 1. Stock', 'feier-meta' )
	. "</div>\n<!-- /wp:column -->\n\n<!-- wp:column -->\n<div class=\"wp-block-column\">"
	. fz_seed_list( array(
		'<strong>20:00</strong><strong>Open-Level-Workshop</strong><br>Thema wird noch bekannt gegeben',
		'<strong>21:30</strong><strong>Freies Tanzen &amp; Feiern</strong><br>Bringt gern weihnachtliche Snacks oder Getränke mit.',
	), 'feier-steps' )
	. "</div>\n<!-- /wp:column --></div>\n<!-- /wp:columns -->\n\n";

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
	'fz_promote'    => '2026-12-15',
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
	'post_excerpt' => 'Unser Community Festival im Mai 2026.',
	'post_content' => fz_seed_p( 'Das Community Festival fand vom 15. bis 17. Mai 2026 statt. Alle Infos stehen noch auf der <a href="https://forrozinfreiburg.de/forrozin-community-festival-mai/">bisherigen Festival-Seite</a>.' ),
	'post_date'    => '2026-04-01 12:00:00',
), array(
	'fz_style'      => 'festival',
	'fz_when'       => '15.–17.05.2026',
	'fz_announce'   => '2026-04-01',
	'fz_promote'    => '2026-05-08',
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
fz_seed_upsert( 'page', 'ueber-uns', array(
	'post_title'   => 'Über uns',
	'post_content' => fz_note( '<b>Platzhalter:</b> Hier kommt der Text der bisherigen Seite "Über uns" hin. Seiten wie diese bearbeitet ihr wie ein normales Dokument.' ) . "\n\n"
		. fz_seed_p( 'Forrózin Freiburg ist die Forró-Community in Freiburg. Wir bieten Kursreihen für Einsteiger:innen und Fortgeschrittene an, laden zum freien Tanzen ein und organisieren eigene Festivals.' )
		. fz_seed_p( 'Dienstags tanzen wir im E-Werk, donnerstags in der Tanzhalle. Kurzfristige Infos gibt es auf <a href="https://t.me/Forrozin">Telegram</a>.' )
		. fz_seed_p( '<a href="https://forrozinfreiburg.de/kontakt/">Kontakt</a> · <a href="https://forrozinfreiburg.de/impressum/">Impressum &amp; Datenschutz</a>' ),
) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $front );
update_option( 'page_for_posts', $news );

/* ---------------- permalinks ---------------- */
global $wp_rewrite;
$wp_rewrite->set_permalink_structure( '/%postname%/' );
flush_rewrite_rules( true );

echo "Forrózin demo content ready.\n";

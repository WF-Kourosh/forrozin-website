<?php
/**
 * Demo pages, rebuilt from the current forrozinfreiburg.de (text as of December 2026).
 * Included from seed.php, which defines the fz_seed_* helpers.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

function fz_seed_h( $text, $level = 2 ) {
	return "<!-- wp:heading" . ( 2 === $level ? '' : ' {"level":' . $level . '}' ) . " -->\n<h{$level} class=\"wp-block-heading\">{$text}</h{$level}>\n<!-- /wp:heading -->\n\n";
}

/** Cards in rows of two: each card is [title, html]. */
function fz_seed_cards( $cards ) {
	$out = '';
	foreach ( array_chunk( $cards, 2 ) as $row ) {
		$out .= "<!-- wp:columns {\"className\":\"info-cards\"} -->\n<div class=\"wp-block-columns info-cards\">";
		foreach ( $row as $c ) {
			$out .= "<!-- wp:column -->\n<div class=\"wp-block-column\">" . fz_seed_h( $c[0], 3 ) . fz_seed_p( $c[1] ) . "</div>\n<!-- /wp:column -->";
		}
		$out .= "</div>\n<!-- /wp:columns -->\n\n";
	}
	return $out;
}

$old  = 'https://forrozinfreiburg.de';
$mail = '<a href="mailto:info@forrozinfreiburg.de">info@forrozinfreiburg.de</a>';
$link = function ( $slug, $text ) {
	return '<a href="' . esc_url( home_url( '/' . $slug . '/' ) ) . '">' . $text . '</a>';
};

/* ---------- Kurse & Termine ---------- */
fz_seed_upsert( 'page', 'kurse', array(
	'post_title'   => 'Kurse & Termine',
	'menu_order'   => 1,
	'post_content' => fz_note( '<b>Eine Seite statt drei:</b> Bisher standen die Kurse auf "Dienstagskurse im E-Werk", "Donnerstags in der Tanzhalle" und "Unisportkurs". Hier steht alles zusammen, und der Terminplan oben ist derselbe wie auf der Startseite.' ) . "\n\n"
		. fz_seed_p( 'Wir tanzen dienstags im E-Werk und donnerstags in der Tanzhalle. Die Kurse laufen in Kursreihen mit 7 Terminen, damit eine feste Gruppe aufeinander aufbauend lernen kann. Eine Anmeldung vorab brauchst du nicht: Komm einfach zum ersten Termin der aktuellen Kursreihe.', 'lede' )
		. "<!-- wp:fz/schedule /-->\n\n"
		. fz_seed_h( 'Die Kurse' )
		. fz_seed_cards( array(
			array( 'Forró Basics 1 · Level 1', 'Donnerstags 20:00–21:15, Tanzhalle Saal 1, mit Isa &amp; Fabi. Der Einstieg für alle, ohne Vorkenntnisse. Nach dem Kurs ab ca. 21:15 freies Tanzen in Saal 1.' ),
			array( 'Forró Basics 2 · Level 2', 'Donnerstags 19:00–20:00, Tanzhalle Saal 4, mit Isa &amp; Fabi. Für alle, die Basics 1 gemacht haben.' ),
			array( 'Forró Mittelstufe 1 und 2 · Level 3 und 4', 'Dienstags 20:00–22:00 im E-Werk, mit Marina. Voraussetzung: zwei Basic-Kursreihen (donnerstags).' ),
			array( 'Samba de Gafieira Prática', 'Donnerstags 20:00–21:00, Tanzhalle Saal 4, mit Luisa &amp; António. Offene Prática auf Spendenbasis: jede Woche ein Thema, kurze Einführung, dann frei üben.' ),
			array( 'Freies Tanzen', 'Dienstags ab 22:15 im E-Werk und donnerstags ab 21:15 in der Tanzhalle, Saal 1. Offen für alle.' ),
			array( 'Fortgeschrittene · Level 5', 'Pausiert gerade. Zuletzt donnerstags mit Marina &amp; Nikolai.' ),
		) )
		. fz_seed_p( 'Mittwochs gibt es außerdem Forró beim Unisport, für Studierende und Uni-Beschäftigte: ' . $link( 'unisport', 'mehr zum Unisport-Kurs' ) . '.' )
		. fz_seed_h( 'So läuft eine Kursreihe' )
		. fz_seed_list( array(
			'<strong>7 Termine</strong>, eine feste Gruppe, die Inhalte bauen aufeinander auf.',
			'<strong>Der 1. Termin ist offen zum Schnuppern</strong>, ohne Zahlung.',
			'<strong>Einstieg bis zum 2. Termin</strong>, ab dem 3. Termin nicht mehr.',
			'<strong>Solibeitrag 65–95 €</strong> pro Kursreihe, <strong>nur Kartenzahlung</strong>.',
			'<strong>Ohne Partner:in und ohne Anmeldung.</strong>',
		) )
		. fz_seed_h( 'Führen und Folgen' )
		. fz_seed_p( 'Die Rollen Führen und Folgen haben nichts mit Gender zu tun. Am Anfang ist es eine Bereicherung, beide Perspektiven kennenzulernen, deshalb lernen in den Basics alle beides. Ab der Mittelstufe entscheidest du dich im Kurs für eine Rolle, die du vertiefen möchtest. Mit der Zeit kannst du natürlich beide lernen.' )
		. fz_seed_h( 'Gut zu wissen' )
		. fz_seed_list( array(
			'<strong>Keine Straßenschuhe:</strong> barfuß, in Socken oder mit Tanzschuhen.',
			'<strong>Gepflegt kommen:</strong> Beim Forró kommt man sich nahe. Im Zweifel vorher duschen, etwas Frisches anziehen, ein Kaugummi hilft auch.',
			'<strong>E-Werk:</strong> Eschholzstraße 77, 1. Stock an der Hausrückseite, ganz hinten die Wendeltreppe hoch (über der Pizzeria). <a href="#weg-ewerk">Fotos vom Weg</a>',
			'<strong>Tanzhalle:</strong> Markgrafenstraße 38, Straßenbahn 5 bis Dorfbrunnen oder Bus 14 bis Markgrafenstraße.',
		) )
		. "<!-- wp:pattern {\"slug\":\"forrozin/weg-ewerk\"} /-->\n"
		. "<!-- wp:fz/flyers {\"source\":\"series\"} /-->\n",
) );

/* ---------- Unisport ---------- */
fz_seed_upsert( 'page', 'unisport', array(
	'post_title'   => 'Forró beim Unisport',
	'menu_order'   => 2,
	'post_content' => fz_note( '<b>Immer aktuell:</b> Die bisherige Unisport-Seite zeigte noch das Sommersemester. Jetzt sind die Unisport-Kurse eine Kursreihe wie die anderen, nur mit "Anmeldung woanders": Terminplan und Wochenplan zeigen sie als eine kurze Zeile mit Link, und nach dem Semester verschwinden sie von selbst.' ) . "

"
		. fz_seed_p( 'Beim Hochschulsport der Uni Freiburg gibt es Forró für Studierende und Uni-Beschäftigte, mit Anmeldung über den Hochschulsport. Für alle anderen sind unsere ' . $link( 'kurse', 'Kurse dienstags und donnerstags' ) . ' offen.', 'lede' )
		. fz_seed_cards( array(
			array( 'Mittelstufe', 'Mittwochs 17:30–19:00. Für alle, die schon einen Anfänger:innen-Kurs gemacht haben oder seit etwa einem Jahr tanzen.' ),
			array( 'Anfänger:innen', 'Mittwochs 19:00–20:30. Ohne Vorkenntnisse.' ),
		) )
		. fz_seed_list( array(
			'<strong>Wintersemester 26/27:</strong> 28.10.2026 bis 10.02.2027, Pause über Weihnachten und Neujahr',
			'<strong>Ort:</strong> Turnhalle, Schwarzwaldstraße 175',
			'<strong>Unterricht:</strong> Lisa Blaschke &amp; Philipp von Flotow',
			'<strong>Anmeldung</strong> einzeln, als Leader oder Follower. Die Rolle bleibt im Kurs gleich, die Partner:innen wechseln.',
		) )
		. fz_seed_p( '<a href="https://www.hochschulsport-freiburg.de/angebote/aktueller_zeitraum/_Forr_.html">Zur Anmeldung beim Hochschulsport</a>' ),
) );

/* ---------- Was ist Forró? ---------- */
fz_seed_upsert( 'page', 'forro', array(
	'post_title'   => 'Was ist Forró?',
	'menu_order'   => 3,
	'post_content' => fz_seed_p( 'Forró ist sowohl eine Musikrichtung als auch ein Tanz aus dem Nordosten Brasiliens. Er hat eine große Bandbreite an Musik und Tanzstilen, die alle auf einem einfachen Rhythmus und einem Grundschritt basieren.', 'lede' )
		. fz_seed_p( 'Forró kann wild, stürmisch und mitreißend sein, schwungvoll, wippend, improvisiert und verrückt, aber auch sinnlich und weich, voller Freude oder traurig und melancholisch.' )
		. fz_seed_p( 'Seit den fünfziger Jahren hat sich Forró von einer Besonderheit des brasilianischen Nordostens, zuerst durch Migration in den Süden Brasiliens, zu einem überregionalen und inzwischen weltweiten Phänomen entwickelt.' )
		. fz_seed_p( 'Der Grundschritt ist so einfach, dass ihn alle in Badeschlappen tanzen können (auf Portugiesisch "Chinelas").' )
		. fz_seed_h( 'Die Instrumente' )
		. fz_seed_list( array(
			'<strong>Sanfona</strong> (Akkordeon) trägt die Melodie.',
			'<strong><a href="https://de.wikipedia.org/wiki/Zabumba">Zabumba</a></strong>, die Basstrommel, gibt den Puls.',
			'<strong>Triângulo</strong> (Triangel) hält den Groove.',
			'Oft auch zu hören: <a href="https://de.wikipedia.org/wiki/Pandeiro">Pandeiro</a>, <a href="https://pt.wikipedia.org/wiki/Rabeca">Rabeca</a>, Flöte oder Gitarre.',
		) )
		. fz_seed_h( 'Zum Weiterlesen' )
		. fz_seed_list( array(
			'<a href="' . $old . '/wp-content/uploads/2018/02/BA-Thesis-Forr%C3%B3-Pauli-Caldas.pdf">Catarina Caldas: Die Entwicklung des Forró in der zweiten Hälfte des 20. Jahrhunderts</a> (Bachelorarbeit, 2017, PDF)',
			'<a href="' . $old . '/wp-content/uploads/2018/01/What-is-forr%C3%B3-Text-by-Ivan-Dias-and-Sandrinho-Dupan-2017-Forr%C3%B3-em-vinil.pdf">What is forró? Ivan Dias und Sandrinho Dupan</a> (Broschüre auf Englisch, 2017, PDF)',
			'<a href="https://de.wikipedia.org/wiki/Forr%C3%B3">Wikipedia-Artikel über Forró</a>',
		), 'link-list' )
		. fz_seed_p( 'Reinhören? ' . $link( 'forro-playlists', 'Unsere Forró-Playlists' ) . '. Live gespielt: ' . $link( 'band', 'unsere Band' ) . '.' ),
) );

/* ---------- Über uns ---------- */
fz_seed_upsert( 'page', 'ueber-uns', array(
	'post_title'   => 'Über uns',
	'menu_order'   => 4,
	'post_content' => fz_seed_p( 'Angefangen hat alles mit zwei Forró-Begeisterten, die aus Stuttgart nach Freiburg zogen und den Paartanz mitbrachten. In Stuttgart gibt es schon seit 2006 eine Forró-Szene, aufgebaut vor allem von <a href="http://www.forrodedomingo.de/">Forró de Domingo</a>.', 'lede' )
		. fz_seed_p( 'In Freiburg mussten die beiden Forró-Missionare Jefferson Ribeiro und Janos Wild ganz von vorne anfangen. Mittlerweile tanzen wir mehrmals die Woche an verschiedenen Orten in Freiburg und Umgebung. Wir reisen gemeinsam zu Forró-Festivals und laden selbst Forrózeir@s aus ganz Europa zu unseren Festivals nach Freiburg ein.' )
		. fz_seed_p( 'Wir verstehen uns als eine Gruppe forróbegeisterter Menschen, die ihre Leidenschaft gern mit anderen teilt. Neben den Tanzveranstaltungen unterstützen wir auch Informations- und Kulturveranstaltungen zu Brasilien.' )
		. fz_seed_p( 'Wer wir sind, findest du am besten heraus, wenn du zu unseren ' . $link( 'kurse', 'Kursen und Tanzabenden' ) . ' kommst!' )
		. fz_seed_h( 'Mitmachen' )
		. fz_seed_p( 'Forrózin Freiburg ist, was ihr daraus macht. Wenn ihr findet, dass mehr Forró in Freiburg getanzt werden sollte, oder einen schönen Ort zum Tanzen kennt, meldet euch beim Orga-Team: persönlich bei den Veranstaltungen oder über die ' . $link( 'kontakt', 'Kontaktseite' ) . '.', 'callout' )
		. fz_seed_h( 'Mehr von uns' )
		. fz_seed_list( array(
			$link( 'band', 'Band' ) . ': Forró da Fonte und Forró na hora',
			$link( 'forro-playlists', 'Forró-Playlists' ) . ' zum Üben und Reinhören',
			$link( 'partner', 'Partnervereine' ),
			$link( 'links', 'Links' ) . ': Brasilien in Freiburg und Forró in der Region',
			$link( 'festivals', 'Festivals' ) . ': unsere eigenen und welche in Europa',
		), 'link-list' ),
) );

/* ---------- Kontakt ---------- */
fz_seed_upsert( 'page', 'kontakt', array(
	'post_title'   => 'Kontakt',
	'menu_order'   => 5,
	'post_content' => fz_note( '<b>Bitte prüfen:</b> Auf der bisherigen Seite gibt es für Kurse und Festivals eigene Adressen, die beim Auslesen nicht sichtbar waren. Hier steht deshalb überall info@. Die richtigen Adressen tragt ihr einfach im Text ein.' ) . "\n\n"
		. fz_seed_p( 'Fragen oder Anmerkungen? Schreibt an ' . $mail . '.', 'lede' )
		. fz_seed_cards( array(
			array( 'Kurse', 'Fragen zu den wöchentlichen Kursen (dienstags im E-Werk, donnerstags in der Tanzhalle): ' . $mail ),
			array( 'Festivals', 'Fragen zu unseren Festivals, oder ihr wollt mitorganisieren oder helfen: ' . $mail . ', oder sprecht uns bei den Veranstaltungen an.' ),
			array( 'Orga-Gruppe', 'Ihr wollt euch an der Organisation von Forrózin beteiligen? Schreibt an ' . $mail . ' oder sprecht uns einfach an.' ),
			array( 'Spontane Forró-Aktionen', 'Auf Telegram im <a href="https://t.me/Forrozin">Kanal</a> und im <a href="https://t.me/+n3m-srdWqcRhZmVi">Chat</a>, und auf <a href="https://www.instagram.com/forrozin_freiburg/">Instagram</a>.' ),
		) )
		. fz_seed_p( '<a href="' . $old . '/impressum/">Impressum &amp; Datenschutzerklärung</a>' ),
) );

/* ---------- Partner ---------- */
fz_seed_upsert( 'page', 'partner', array(
	'post_title'   => 'Partnervereine',
	'menu_order'   => 6,
	'post_content' => fz_seed_h( '<a href="https://zoukarium.com/">Zoukarium e.V.</a>' )
		. fz_seed_p( 'Eine gemeinnützige Tanzschule für Brazilian Zouk, die Kunst, Kultur und Sport fördert. Zoukarium verbindet Modern Zouk mit Vertrauen, Achtsamkeit und Partnerschaft und bietet einen sicheren Rahmen für Improvisation, Bewegung und Musik.' ),
) );

/* ---------- Band ---------- */
fz_seed_upsert( 'page', 'band', array(
	'post_title'   => 'Band',
	'menu_order'   => 7,
	'post_content' => fz_seed_p( 'In Freiburg gibt es schon lange Menschen, die zusammen Forró spielen. Die Besetzung hat sich immer wieder verändert, aber meistens waren Akkordeon, Triangel und Zabumba dabei, mal ergänzt durch Querflöte und Klarinette, mal durch Geige und Cello.', 'lede' )
		. fz_seed_h( 'Forró na hora: der spontane Forró' )
		. fz_seed_p( 'Dieser offene, fließende Charakter der Gruppe hat der Band ihren ersten Namen gegeben.' )
		. fz_seed_h( 'Forró da Fonte: der Forró vom Brunnen' )
		. fz_seed_p( 'Der zweite Name entstand, als sich eine Besetzung gefunden hat, die sich als feste Gruppe weiterentwickeln möchte. Er kommt vom Tanzbrunnen, einem ganz besonderen Ort in Freiburg.' ),
) );

/* ---------- Playlists ---------- */
$sp = function ( $id, $title, $who ) {
	return '<a href="https://open.spotify.com/playlist/' . $id . '">' . $title . '</a> <span class="muted">(' . $who . ')</span>';
};
fz_seed_upsert( 'page', 'forro-playlists', array(
	'post_title'   => 'Forró-Playlists',
	'menu_order'   => 8,
	'post_content' => fz_seed_p( 'Eine kleine Sammlung von Forró-Playlists, zum Üben, Reinhören und für die nächste Party.', 'lede' )
		. fz_seed_h( 'Spotify' )
		. fz_seed_list( array(
			$sp( '5wA3e1OrL8GVpDF92SbGCJ', 'Schnelle Lieder', 'Marina' ),
			$sp( '0ZagO6t7hXXN0QLPbq1i0u', 'Mittlere Geschwindigkeit', 'Marina' ),
			$sp( '0p0jrp4NhtIHWDf6FFKSOm', 'Langsame Lieder', 'Marina' ),
			$sp( '4H6W7tozSqW7nzrfwDuGAg', 'Langsame Songs mit leicht hörbarem Takt', 'Leo' ),
			$sp( '28oi77SRQQLVoZaEqXzrzt', 'Gemischte Forró-Playlist', 'Sandro' ),
			$sp( '4vuPGFkx9JPU6m0kfSBpps', 'Lieder, die den Basic-Rhythmus auch mal verlassen', 'Isa' ),
		), 'link-list' )
		. fz_seed_h( 'YouTube' )
		. fz_seed_list( array( '<a href="https://www.youtube.com/playlist?list=PLN_pi2niJPgS1uK9K1zmzpw0z8aFhBpn0">Große Forró-Playlist</a>' ), 'link-list' )
		. fz_seed_h( 'SoundCloud' )
		. fz_seed_list( array(
			'<a href="https://m.soundcloud.com/djvhinny">DJ Vhinny</a> <span class="muted">(DJ-Sets)</span>',
			'<a href="https://m.soundcloud.com/acervo-origens/sets/dj-set-cacai-nunes">Cacai Nunes</a> <span class="muted">(DJ-Set)</span>',
			'<a href="https://m.soundcloud.com/lucianoluv">Luciano Luv</a> <span class="muted">(DJ-Sets)</span>',
			'<a href="https://m.soundcloud.com/djblacklp/popular-tracks">DJ Black LP</a> <span class="muted">(Playlist)</span>',
		), 'link-list' ),
) );

/* ---------- Festivals ---------- */
fz_seed_upsert( 'page', 'festivals', array(
	'post_title'   => 'Festivals',
	'menu_order'   => 9,
	'post_content' => fz_seed_h( 'Unsere Festivals' )
		. fz_seed_list( array(
			'<a href="' . esc_url( home_url( '/events/festival-2026/' ) ) . '">Forrózin Freiburg Festival</a>, 27.–29.11.2026 (ausverkauft)',
			'<a href="' . esc_url( home_url( '/events/community-festival-2026/' ) ) . '">Forrózin Community Festival</a>, 15.–17.05.2026',
			'<a href="' . $old . '/festiv-all-3/">Forrózin Festiv-all-3</a>, 05.–08.02.2026',
		), 'link-list' )
		. fz_seed_h( 'Festivals in Europa' )
		. fz_seed_p( 'Wir reisen gern gemeinsam zu Festivals. Aktuelle Listen findet ihr hier:' )
		. fz_seed_list( array(
			'<a href="https://forro-app.com/forro-festivals/">Forró App: Festival-Liste</a>. Veranstalter:innen tragen ihre Events selbst ein.',
			'<a href="https://forrofederation.com/forro-events/forro-festivals/">Forró Federation: Europa-Festivalkalender</a>',
		), 'link-list' )
		. fz_note( '<b>Idee:</b> Die lange Festivalliste der bisherigen Seite (Europa 2026, von Hand gepflegt) könnte hier als Tabelle stehen, mit Ablaufdatum pro Eintrag, damit vergangene Festivals von selbst verschwinden.' ) . "\n\n",
) );

/* ---------- Links ---------- */
fz_seed_upsert( 'page', 'links', array(
	'post_title'   => 'Links',
	'menu_order'   => 10,
	'post_content' => fz_seed_h( 'Brasilien in Freiburg' )
		. fz_seed_list( array(
			'<a href="https://rdl.de/sendung/1cf">+1C@fé</a>: zweisprachiger Podcast von Radio Dreyeckland, in Kooperation mit Pulsar in Rio de Janeiro',
			'<a href="http://www.kooperation-brasilien.org/">Kooperation Brasilien (KoBra)</a>: Dachorganisation der Brasiliengruppen im deutschsprachigen Raum, Sitz in Freiburg',
			'<a href="https://www.brasilieninitiative.de/">Brasilieninitiative</a>: Brasilien-Nachrichten, brasilianische Bibliothek, Projektarbeit',
			'<a href="https://www.donaflor.de/">Dona Flor</a>: deutsch-brasilianischer Kulturverein, organisiert u. a. die Festa Junina',
		), 'link-list' )
		. fz_seed_h( 'Forró in der Region' )
		. fz_seed_list( array(
			'Basel: <a href="https://forrobasel.wordpress.com/">Website</a>',
			'Karlsruhe: <a href="https://forroinkarlsruhe.de/">Website</a>, Liveband <a href="http://www.forrodeka.com/">Forró de KA</a>',
			'Stuttgart: <a href="https://www.forrodedomingo.de/">Forró de Domingo</a>',
			'Zürich: <a href="https://www.forrodedois.com/">Forró de Dois</a>',
			'Bern: <a href="http://www.forroaare.ch/">Forró Aare</a>',
			'Tübingen: <a href="https://www.instagram.com/forrotuebingen/">Instagram</a>',
			'Mannheim: <a href="https://forrocoladinho.de/">Forró Coladinho</a>',
			'Konstanz: <a href="https://fwlt.de/konstanz">Forró in Konstanz</a>',
		), 'link-list' )
		. fz_seed_h( 'Weiter weg' )
		. fz_seed_list( array(
			'Darmstadt: <a href="https://forro-darmstadt.de/">Website</a>',
			'München: <a href="https://muniquedancaforro.de/">Munique Dança Forró</a>',
			'Frankfurt: <a href="https://letsforro.com/">Let’s Forró</a>',
			'Köln: <a href="http://www.forrodecolonia.com/">Forró de Colônia</a>',
			'Hamburg: <a href="https://www.forro-projeto.de/">Forró projeto de Hamburgo</a>',
			'Berlin: <a href="https://tomeforro.berlin/">tome forró</a>',
			'Lyon: <a href="https://forroemlyon.com/">Website</a>',
			'Paris: <a href="https://www.asso-cafune.com/">Association Cafuné</a>',
			'Brüssel: <a href="https://forrozimbom.com/">Forrozim Bom</a>',
		), 'link-list' ),
) );

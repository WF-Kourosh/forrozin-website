<?php
/**
 * Title: Neu hier?
 * Slug: forrozin/neu-hier
 * Categories: forrozin
 * Description: Drei Schritte für Neue, die wichtigsten Regeln und der Weg zu beiden Sälen.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

$osm = 'https://www.openstreetmap.org/search?query=';
?>
<!-- wp:group {"tagName":"section","align":"full","anchor":"neu","className":"block-sec","layout":{"type":"default"}} -->
<section id="neu" class="wp-block-group alignfull block-sec"><!-- wp:group {"className":"wrap","layout":{"type":"default"}} -->
<div class="wp-block-group wrap"><?php echo fz_note( '<b>Warum:</b> Die wichtigsten Regeln für Neue stehen heute verstreut auf zwei Unterseiten (Kartenzahlung, keine Straßenschuhe, ohne Partner:in). Hier stehen sie an einer Stelle, zusammen mit dem Weg zu beiden Sälen.' ); // phpcs:ignore ?>

<!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">Neu hier?</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"className":"sec-title"} -->
<h2 class="wp-block-heading sec-title">So fängst du an</h2>
<!-- /wp:heading -->

<!-- wp:list {"ordered":true,"className":"steps"} -->
<ol class="wp-block-list steps"><!-- wp:list-item -->
<li><strong>Zum ersten Termin kommen</strong>Basics 1 ist donnerstags um 20:00 in der Tanzhalle, Saal 1. Ohne Anmeldung und ohne Partner:in.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Gratis reinschnuppern</strong>Der erste Termin jeder Kursreihe ist frei. Einsteigen kannst du noch bis zum 2. Termin, danach lernt die Gruppe gemeinsam weiter.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>In der Gruppe weitertanzen</strong>Eine Kursreihe hat 7 Termine, Solibeitrag 65–95 €, bezahlt wird nur mit Karte. Nach dem Kurs geht's mit freiem Tanzen weiter.</li>
<!-- /wp:list-item --></ol>
<!-- /wp:list -->

<!-- wp:list {"className":"good"} -->
<ul class="wp-block-list good"><!-- wp:list-item -->
<li><strong>Keine Straßenschuhe:</strong> barfuß, in Socken oder mit Tanzschuhen.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Beide Rollen:</strong> In den Basics lernen alle Führen und Folgen, unabhängig vom Geschlecht.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Mittelstufe</strong> (dienstags) nach zwei Basic-Kursreihen.</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><strong>Gepflegt kommen:</strong> Beim Forró tanzt man eng, frische Kleidung freut alle.</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:columns {"className":"venues"} -->
<div class="wp-block-columns venues"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"venue-day"} -->
<p class="venue-day">Donnerstags</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Tanzhalle</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Markgrafenstraße 38, 79115 Freiburg</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"muted"} -->
<p class="muted">Straßenbahn 5 bis Dorfbrunnen oder Bus 14 bis Markgrafenstraße.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="<?php echo esc_url( $osm . rawurlencode( 'Markgrafenstraße 38, Freiburg' ) ); ?>">Auf der Karte zeigen</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"venue-day"} -->
<p class="venue-day">Dienstags</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">E-Werk</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Eschholzstraße 77, 79106 Freiburg</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"muted"} -->
<p class="muted">1. Stock, an der Hausrückseite ganz hinten die Wendeltreppe hoch, über der Pizzeria.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="#weg-ewerk">So findest du den Eingang</a> · <a href="<?php echo esc_url( $osm . rawurlencode( 'Eschholzstraße 77, Freiburg' ) ); ?>">Karte</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:pattern {"slug":"forrozin/weg-ewerk"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

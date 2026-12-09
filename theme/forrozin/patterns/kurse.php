<?php
/**
 * Title: Kurse & Termine
 * Slug: forrozin/kurse
 * Categories: forrozin
 * Description: Terminplan aller Kursreihen mit Filter, Wochenplan und den wichtigsten Regeln.
 *
 * @package forrozin
 */
?>
<!-- wp:group {"tagName":"section","align":"full","anchor":"kurse","className":"block-sec","layout":{"type":"default"}} -->
<section id="kurse" class="wp-block-group alignfull block-sec"><!-- wp:group {"className":"wrap","layout":{"type":"default"}} -->
<div class="wp-block-group wrap"><?php echo fz_note( '<b>Eine Terminliste für alles:</b> "Als Nächstes" oben, die Terminliste, die Datums-Chips, die Fortschrittsanzeige und das Event-Hinweis im Foto kommen alle aus denselben Einträgen unter "Kurse" und "Events &amp; Festivals". Termin einmal eintragen, überall richtig. Probier oben "Datum simulieren" aus.' ); // phpcs:ignore ?>

<!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">Kursreihe November / Dezember</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Kurse &amp; Termine</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"sec-intro"} -->
<p class="sec-intro">Kursreihen mit 7 Terminen, Gafieira-Prática und freies Tanzen. Ausfälle und Sonder-Events sind schon eingetragen.</p>
<!-- /wp:paragraph -->

<!-- wp:fz/schedule /-->

<!-- wp:group {"className":"sched-foot","layout":{"type":"default"}} -->
<div class="wp-block-group sched-foot"><!-- wp:paragraph -->
<p><strong>1. Termin gratis</strong>, Einstieg bis zum 2. Termin</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong>65–95 €</strong> Solibeitrag pro Kursreihe, <strong>nur Kartenzahlung</strong></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong>Gafieira-Prática</strong> auf Spendenbasis, ohne Anmeldung</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Fortgeschrittene (Level 5) pausiert</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<?php echo fz_note( '<b>Aufgefallen:</b> Flyer und Kursseiten nennen für die <b>Donnerstagskurse den 15.12.</b> als letzten Termin, das ist aber ein Dienstag (im Wochenplan rot gestrichelt). In einem Kalender fallen solche Widersprüche sofort auf.' ); // phpcs:ignore ?></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

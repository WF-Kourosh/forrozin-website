<?php
/**
 * Title: Startseite: Kopfbereich
 * Slug: forrozin/hero
 * Categories: forrozin
 * Description: Gelber Kopfbereich mit Wimpelkette, Überschrift, nächstem Termin und Event-Hinweis.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","className":"hero","layout":{"type":"default"}} -->
<section class="wp-block-group alignfull hero"><!-- wp:group {"className":"wrap","layout":{"type":"default"}} -->
<div class="wp-block-group wrap"><!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column {"width":"58%"} -->
<div class="wp-block-column" style="flex-basis:58%"><?php echo fz_note( '<b>Warum:</b> Neue Besucher:innen wollen in 5 Sekunden wissen: Was ist das, wann, wo, was kostet es. Heute steht oben ein Blogpost. Hier stehen die Antworten, plus der nächste echte Termin.' ); // phpcs:ignore ?>

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Forró tanzen in <em>Freiburg</em></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"lede"} -->
<p class="lede">Brasilianischer Paartanz aus dem Nordosten, jeden Dienstag und Donnerstag. Ohne Partner:in, ohne Anmeldung, die erste Stunde ist frei.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#kurse">Termine ansehen</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#neu">Neu hier? So geht's</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:fz/next-up /--></div>
<!-- /wp:column -->

<!-- wp:column {"width":"42%"} -->
<div class="wp-block-column" style="flex-basis:42%"><!-- wp:group {"className":"photo","layout":{"type":"default"}} -->
<div class="wp-block-group photo"><!-- wp:fz/event-badge /-->
<?php if ( fz_demo_mode() ) : /* placeholder caption: only in the showcase, never on the real site */ ?>

<!-- wp:paragraph {"className":"cap"} -->
<p class="cap">Platz für euer bestes Tanzfoto (Querformat geht auch)</p>
<!-- /wp:paragraph -->
<?php endif; ?></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

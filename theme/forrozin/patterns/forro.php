<?php
/**
 * Title: Was ist Forró?
 * Slug: forrozin/forro
 * Categories: forrozin
 * Description: Kurze Einführung in Forró mit den drei Instrumenten.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

$inst = function ( $slug, $name, $text ) {
	return '<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"inst-icon inst-' . $slug . '","layout":{"type":"default"}} -->
<div class="wp-block-group inst-icon inst-' . $slug . '"></div>
<!-- /wp:group -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . $name . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . $text . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->';
};
?>
<!-- wp:group {"tagName":"section","align":"full","anchor":"forro","className":"block-sec","layout":{"type":"default"}} -->
<section id="forro" class="wp-block-group alignfull block-sec"><!-- wp:group {"className":"wrap","layout":{"type":"default"}} -->
<div class="wp-block-group wrap"><!-- wp:columns {"className":"forro-cols"} -->
<div class="wp-block-columns forro-cols"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">Was ist Forró?</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Musik und Tanz aus dem Nordosten Brasiliens</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Forró ist Musik zum Tanzen: gespielt von Akkordeon, Trommel und Triangel, getanzt als Paartanz in enger oder offener Haltung. Die Grundschritte lernst du an einem Abend, und dann geht's ans Tanzen.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>In Freiburg tanzen wir seit Jahren zusammen, mit Kursen, freien Tanzabenden, Live-Konzerten und zwei eigenen Festivals im Jahr.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a class="textlink" href="<?php echo esc_url( home_url( '/forro/' ) ); ?>">Mehr über Forró</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><?php echo fz_note( '<b>Idee:</b> Hier passt ein 15-Sekunden-Video von einem Tanzabend besser als jeder Text, z. B. vom eigenen YouTube-Kanal.' ); // phpcs:ignore ?>

<!-- wp:columns {"className":"trio"} -->
<div class="wp-block-columns trio"><?php echo $inst( 'sanfona', 'Sanfona', 'Akkordeon, trägt die Melodie' ) . $inst( 'zabumba', 'Zabumba', 'Basstrommel, gibt den Puls' ) . $inst( 'triangulo', 'Triângulo', 'Triangel, hält den Groove' ); // phpcs:ignore ?></div>
<!-- /wp:columns --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

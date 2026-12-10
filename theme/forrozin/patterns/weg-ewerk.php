<?php
/**
 * Title: Weg zum Kursraum im E-Werk
 * Slug: forrozin/weg-ewerk
 * Categories: forrozin
 * Description: Drei Fotos, wie man den Kursraum im E-Werk findet (Eingang an der Hausrückseite).
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

$steps = array(
	array(
		'ewerk-weg-1-luftbild.jpg',
		'Luftbild vom E-Werk: Eine rote Linie führt von der Eschholzstraße links am Gebäude entlang bis zur hinteren Ecke, dort steht „1. OG“.',
		'<strong>1.</strong> Nicht vorne rein: Von der Eschholzstraße links am Gebäude vorbei bis zur hinteren Ecke.',
	),
	array(
		'ewerk-weg-2-seitenweg.jpg',
		'Weg an der Seite des E-Werks, das Gebäude rechts. Ein roter Pfeil zeigt geradeaus zu den Stufen am Ende des Wegs.',
		'<strong>2.</strong> Den Weg am Haus entlang geradeaus, bis zu den Stufen am Ende.',
	),
	array(
		'ewerk-weg-3-wendeltreppe.jpg',
		'Terrasse hinter dem E-Werk mit Tischen. Ein roter Pfeil führt nach hinten zur Wendeltreppe an der Hauswand.',
		'<strong>3.</strong> Über die Terrasse ganz nach hinten, dort die Wendeltreppe hoch in den 1. Stock.',
	),
);
?>
<!-- wp:group {"anchor":"weg-ewerk","className":"wayfind","layout":{"type":"default"}} -->
<div id="weg-ewerk" class="wp-block-group wayfind"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">So findest du den Kursraum im E-Werk</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"muted"} -->
<p class="muted">Der Eingang ist nicht vorne an der Straße, sondern an der Hausrückseite: 1. Stock, über der Pizzeria.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"wayfind-steps","layout":{"type":"default"}} -->
<div class="wp-block-group wayfind-steps"><?php foreach ( $steps as $s ) : $u = esc_url( get_theme_file_uri( 'assets/img/' . $s[0] ) ); ?><!-- wp:image {"sizeSlug":"full","linkDestination":"custom"} -->
<figure class="wp-block-image size-full"><a href="<?php echo $u; // phpcs:ignore ?>"><img src="<?php echo $u; // phpcs:ignore ?>" alt="<?php echo esc_attr( $s[1] ); ?>"/></a><figcaption class="wp-element-caption"><?php echo wp_kses( $s[2], array( 'strong' => array() ) ); ?></figcaption></figure>
<!-- /wp:image -->

<?php endforeach; ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

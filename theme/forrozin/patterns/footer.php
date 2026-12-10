<?php
/**
 * Title: Fußzeile
 * Slug: forrozin/footer
 * Categories: footer
 * Block Types: core/template-part/footer
 * Inserter: no
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"site-footer","layout":{"type":"default"}} -->
<div class="wp-block-group site-footer"><!-- wp:group {"className":"wrap","layout":{"type":"default"}} -->
<div class="wp-block-group wrap"><!-- wp:paragraph -->
<p>Forrózin Freiburg · Tanzen, Musik und Lebensgefühl</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"footer-links"} -->
<p class="footer-links"><a href="<?php echo esc_url( home_url( '/ueber-uns/' ) ); ?>">Über uns</a> <a href="<?php echo esc_url( home_url( '/kontakt/' ) ); ?>">Kontakt</a> <a href="<?php echo esc_url( home_url( '/partner/' ) ); ?>">Partner</a> <a href="<?php echo esc_url( home_url( '/links/' ) ); ?>">Links</a> <a href="<?php echo esc_url( home_url( '/festivals/' ) ); ?>">Festivals</a> <a href="<?php echo esc_url( fz_live_url( '/impressum/' ) ); ?>">Impressum &amp; Datenschutz</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

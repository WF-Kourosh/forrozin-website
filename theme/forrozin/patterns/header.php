<?php
/**
 * Title: Kopfzeile
 * Slug: forrozin/header
 * Categories: header
 * Block Types: core/template-part/header
 * Inserter: no
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

$home = home_url( '/' );
?>
<!-- wp:group {"className":"site-header","layout":{"type":"default"}} -->
<div class="wp-block-group site-header"><!-- wp:group {"className":"wrap","layout":{"type":"default"}} -->
<div class="wp-block-group wrap"><!-- wp:site-title {"level":0} /-->

<!-- wp:navigation {"overlayMenu":"mobile","layout":{"type":"flex","justifyContent":"right"}} -->
<!-- wp:navigation-link {"label":"Kurse \u0026 Termine","url":"<?php echo esc_url( home_url( '/kurse/' ) ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Neu hier?","url":"<?php echo esc_url( $home . '#neu' ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Was ist Forró?","url":"<?php echo esc_url( home_url( '/forro/' ) ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Neuigkeiten","url":"<?php echo esc_url( home_url( '/neuigkeiten/' ) ); ?>","kind":"custom"} /-->
<!-- wp:navigation-link {"label":"Über uns","url":"<?php echo esc_url( home_url( '/ueber-uns/' ) ); ?>","kind":"custom"} /-->
<!-- /wp:navigation -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://t.me/Forrozin">Telegram</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

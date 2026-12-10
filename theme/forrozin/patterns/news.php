<?php
/**
 * Title: Neuigkeiten
 * Slug: forrozin/news
 * Categories: forrozin
 * Description: Die drei neuesten Beiträge und das Festival-Archiv.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","anchor":"news","className":"block-sec","layout":{"type":"default"}} -->
<section id="news" class="wp-block-group alignfull block-sec"><!-- wp:group {"className":"wrap","layout":{"type":"default"}} -->
<div class="wp-block-group wrap"><?php echo fz_note( '<b>Warum:</b> Der Blog bleibt, aber als kompakte Liste der drei neuesten Beiträge statt als ganze Startseite. Vergangene Festivals landen automatisch im Archiv darunter.' ); // phpcs:ignore ?>

<!-- wp:group {"className":"sec-head","layout":{"type":"default"}} -->
<div class="wp-block-group sec-head"><!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"eyebrow"} -->
<p class="eyebrow">Neuigkeiten</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Aus der Community</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:paragraph -->
<p><a class="textlink" href="<?php echo esc_url( home_url( '/neuigkeiten/' ) ); ?>">Alle Neuigkeiten</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:query {"queryId":11,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false}} -->
<div class="wp-block-query"><!-- wp:post-template {"className":"news-grid","layout":{"type":"grid","columnCount":3}} -->
<!-- wp:post-date /-->

<!-- wp:post-title {"level":3,"isLink":true} /-->

<!-- wp:post-excerpt {"excerptLength":22} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query -->

<!-- wp:fz/festival-archive /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

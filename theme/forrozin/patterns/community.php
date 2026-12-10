<?php
/**
 * Title: Bleib dabei
 * Slug: forrozin/community
 * Categories: forrozin
 * Description: Grüner Abschnitt mit Telegram, Instagram und YouTube.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","align":"full","anchor":"community","className":"community","layout":{"type":"default"}} -->
<section id="community" class="wp-block-group alignfull community"><!-- wp:group {"className":"wrap","layout":{"type":"default"}} -->
<div class="wp-block-group wrap"><!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><?php echo fz_note( '<b>Warum:</b> Telegram ist euer Hauptkanal, steht aber heute nur in der Seitenleiste. Hier wird er zur Einladung, zusammen mit Instagram und YouTube.' ); // phpcs:ignore ?>

<!-- wp:heading -->
<h2 class="wp-block-heading">Bleib dabei</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Kurzfristige Änderungen, Partys und Festival-News kommen zuerst auf Telegram. Fotos und Videos gibt's auf Instagram und YouTube.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:list {"className":"link-cards"} -->
<ul class="wp-block-list link-cards"><!-- wp:list-item -->
<li><a href="https://t.me/Forrozin"><strong>Telegram-Kanal</strong><span>Offizielle News</span></a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="https://t.me/+n3m-srdWqcRhZmVi"><strong>Telegram-Chat</strong><span>Austausch in der Community</span></a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="https://www.instagram.com/forrozin_freiburg/"><strong>Instagram</strong><span>@forrozin_freiburg</span></a></li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li><a href="https://www.youtube.com/@ForrozinFreiburg"><strong>YouTube</strong><span>@ForrozinFreiburg</span></a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:paragraph {"className":"minor"} -->
<p class="minor"><a href="<?php echo esc_url( home_url( '/forro-playlists/' ) ); ?>">Playlists</a> <a href="<?php echo esc_url( fz_live_url( '/category/radio/' ) ); ?>">Podcast</a> <a href="<?php echo esc_url( fz_live_url( '/category/foto/' ) ); ?>">Fotos</a> <a href="<?php echo esc_url( home_url( '/band/' ) ); ?>">Band</a> <a href="<?php echo esc_url( home_url( '/festivals/' ) ); ?>">Festivals</a> <a href="<?php echo esc_url( home_url( '/kontakt/' ) ); ?>">Kontakt</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<?php
/**
 * Title: Link: Alle Neuigkeiten
 * Slug: forrozin/link-news
 * Inserter: no
 * Description: "Alle Neuigkeiten" under a post. A pattern (not template HTML) so the link follows the site's address and its posts page.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:paragraph {"className":"back"} -->
<p class="back"><a class="textlink" href="<?php echo esc_url( fz_news_url() ); ?>">Alle Neuigkeiten</a></p>
<!-- /wp:paragraph -->

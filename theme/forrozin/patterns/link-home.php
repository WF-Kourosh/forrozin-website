<?php
/**
 * Title: Link: Zur Startseite
 * Slug: forrozin/link-home
 * Inserter: no
 * Description: "Zur Startseite" button on the 404 page. A pattern (not template HTML) so the link follows the site's address.
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/' ) ); ?>">Zur Startseite</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

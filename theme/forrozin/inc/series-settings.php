<?php
/**
 * Kurse → Kursreihe & Flyer: one small page for what belongs to the whole course series
 * (period, short text, the flyer that also goes to Telegram and Instagram).
 *
 * @package forrozin
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=fz_course',
		'Kursreihe & Flyer',
		'Kursreihe & Flyer',
		'publish_posts', // the same people who may publish courses and events (Authors and up), not Contributors
		'fz-series',
		'fz_series_page'
	);
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'fz_course_page_fz-series' === $hook ) {
		wp_enqueue_media();
	}
} );

add_action( 'admin_post_fz_series_save', function () {
	if ( ! current_user_can( 'publish_posts' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	check_admin_referer( 'fz_series_save' );
	update_option( 'fz_series_label', sanitize_text_field( wp_unslash( $_POST['fz_series_label'] ?? '' ) ) );
	update_option( 'fz_series_intro', sanitize_textarea_field( wp_unslash( $_POST['fz_series_intro'] ?? '' ) ) );
	$ids = array_values( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['fz_series_flyers'] ?? '' ) ) ) ) ) );
	update_option( 'fz_series_flyers', wp_json_encode( $ids ) );
	wp_safe_redirect( admin_url( 'edit.php?post_type=fz_course&page=fz-series&saved=1' ) );
	exit;
} );

function fz_series_page() {
	$ids = fz_json_ids( get_option( 'fz_series_flyers', '[]' ) );
	?>
	<div class="wrap">
		<h1>Kursreihe &amp; Flyer</h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>Gespeichert. Die Startseite zeigt die neuen Angaben sofort.</p></div>
		<?php endif; ?>
		<p style="max-width:60ch">Was hier steht, gilt für die ganze Kursreihe: die Überschrift über dem Terminplan und der Flyer, den ihr ohnehin für Telegram und Instagram macht. Die einzelnen Kurse und Termine pflegt ihr unter <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=fz_course' ) ); ?>">Alle Kursreihen</a>.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="fz_series_save">
			<?php wp_nonce_field( 'fz_series_save' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="fz_series_label">Zeitraum / Überzeile</label></th>
					<td><input name="fz_series_label" id="fz_series_label" type="text" class="regular-text" value="<?php echo esc_attr( get_option( 'fz_series_label', '' ) ); ?>" placeholder="Kursreihe November / Dezember"></td>
				</tr>
				<tr>
					<th scope="row"><label for="fz_series_intro">Kurztext</label></th>
					<td><textarea name="fz_series_intro" id="fz_series_intro" rows="3" class="large-text"><?php echo esc_textarea( get_option( 'fz_series_intro', '' ) ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row">Flyer</th>
					<td>
						<input type="hidden" name="fz_series_flyers" id="fz_series_flyers" value="<?php echo esc_attr( implode( ',', array_map( 'intval', $ids ) ) ); ?>">
						<div id="fz-series-preview" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:10px">
							<?php foreach ( $ids as $id ) : ?>
								<?php echo wp_get_attachment_image( (int) $id, 'thumbnail' ); ?>
							<?php endforeach; ?>
						</div>
						<button type="button" class="button" id="fz-series-pick">Flyer auswählen oder hochladen</button>
						<button type="button" class="button-link" id="fz-series-clear" style="margin-left:8px">Entfernen</button>
						<p class="description">Der erste Flyer erscheint neben "Kurse &amp; Termine". Besucher:innen können ihn groß ansehen und herunterladen.</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Speichern' ); ?>
		</form>
	</div>
	<script>
	( function () {
		const input = document.getElementById( 'fz_series_flyers' );
		const preview = document.getElementById( 'fz-series-preview' );
		let frame;
		document.getElementById( 'fz-series-pick' ).addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = wp.media( { title: 'Flyer der Kursreihe', button: { text: 'Übernehmen' }, library: { type: 'image' }, multiple: 'add' } ); // 'add': a click or upload adds, it does not replace
				/* Start with the saved flyers selected, so adding one does not drop the others. */
				frame.on( 'open', function () {
					const selection = frame.state().get( 'selection' );
					selection.reset( input.value.split( ',' ).filter( Boolean ).map( function ( id ) {
						const a = wp.media.attachment( id );
						a.fetch();
						return a;
					} ) );
				} );
				frame.on( 'select', function () {
					const items = frame.state().get( 'selection' ).toJSON();
					input.value = items.map( ( m ) => m.id ).join( ',' );
					preview.innerHTML = '';
					items.forEach( ( m ) => {
						const img = document.createElement( 'img' );
						img.src = ( m.sizes && m.sizes.thumbnail ? m.sizes.thumbnail.url : m.url );
						img.width = 150;
						preview.appendChild( img );
					} );
				} );
			}
			frame.open();
		} );
		document.getElementById( 'fz-series-clear' ).addEventListener( 'click', function () {
			input.value = '';
			preview.innerHTML = '';
		} );
	} )();
	</script>
	<?php
}

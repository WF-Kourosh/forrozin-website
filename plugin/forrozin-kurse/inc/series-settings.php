<?php
/**
 * Kurse → Kursreihe & Flyer: one small page for what belongs to the whole course series
 * (period, short text, the flyer that also goes to Telegram and Instagram).
 *
 * @package forrozin-kurse
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=fz_course',
		'Kursreihe & Flyer',
		'Kursreihe & Flyer',
		'edit_others_posts', // shared by everyone's courses: the people who may edit others' courses (Editors and up)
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
	if ( ! current_user_can( 'edit_others_posts' ) ) {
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
						<?php
						/* Flyers that still exist (one deleted in the media library is dropped here). */
						$items = array();
						foreach ( $ids as $id ) {
							$src = wp_get_attachment_image_url( (int) $id, 'thumbnail' );
							if ( $src ) {
								$items[] = array( 'id' => (int) $id, 'src' => $src );
							}
						}
						?>
						<input type="hidden" name="fz_series_flyers" id="fz_series_flyers" value="<?php echo esc_attr( implode( ',', wp_list_pluck( $items, 'id' ) ) ); ?>">
						<div id="fz-series-preview" style="display:flex;gap:14px;flex-wrap:wrap;margin-bottom:10px"></div>
						<button type="button" class="button" id="fz-series-pick">Flyer auswählen oder hochladen</button>
						<p class="description">Nur der <strong>erste</strong> Flyer erscheint neben "Kurse &amp; Termine" (groß ansehen und herunterladen). Neu ausgewählte Flyer kommen an den Anfang.</p>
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
		let items = <?php echo wp_json_encode( $items, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ); ?>;
		let frame;
		const button = ( text, onClick ) => {
			const b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'button-link';
			b.textContent = text;
			b.addEventListener( 'click', onClick );
			return b;
		};
		/* Thumbnails with "Als ersten zeigen" and "Entfernen"; the hidden field follows the list. */
		function render() {
			input.value = items.map( ( i ) => i.id ).join( ',' );
			preview.innerHTML = '';
			items.forEach( ( it, n ) => {
				const box = document.createElement( 'div' );
				const img = document.createElement( 'img' );
				img.src = it.src;
				img.width = 150;
				img.alt = '';
				img.style.display = 'block';
				box.appendChild( img );
				const bar = document.createElement( 'div' );
				bar.style.cssText = 'display:flex;gap:10px;margin-top:4px;font-size:12px';
				if ( n === 0 ) {
					const on = document.createElement( 'strong' );
					on.textContent = 'wird gezeigt';
					bar.appendChild( on );
				} else {
					bar.appendChild( button( 'Als ersten zeigen', () => { items.unshift( items.splice( n, 1 )[ 0 ] ); render(); } ) );
				}
				bar.appendChild( button( 'Entfernen', () => { items.splice( n, 1 ); render(); } ) );
				box.appendChild( bar );
				preview.appendChild( box );
			} );
		}
		render();
		document.getElementById( 'fz-series-pick' ).addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = wp.media( { title: 'Flyer der Kursreihe', button: { text: 'Übernehmen' }, library: { type: 'image' }, multiple: 'add' } ); // 'add': a click or upload adds, it does not replace
				/* Start with the current flyers selected, so adding one does not drop the others. */
				frame.on( 'open', function () {
					frame.state().get( 'selection' ).reset( items.map( ( it ) => {
						const a = wp.media.attachment( it.id );
						a.fetch();
						return a;
					} ) );
				} );
				frame.on( 'select', function () {
					const picked = frame.state().get( 'selection' ).toJSON().filter( ( m ) => m.id );
					const had = items.map( ( i ) => i.id );
					const src = ( m ) => ( m.sizes && m.sizes.thumbnail ? m.sizes.thumbnail.url : m.url );
					/* New ones first (they are the new series' flyer), then the earlier ones still selected. */
					const added = picked.filter( ( m ) => had.indexOf( m.id ) < 0 && src( m ) ).map( ( m ) => ( { id: m.id, src: src( m ) } ) );
					const kept = items.filter( ( i ) => picked.some( ( m ) => m.id === i.id ) );
					items = added.concat( kept );
					render();
				} );
			}
			frame.open();
		} );
	} )();
	</script>
	<?php
}

/* Sidebar panels for "Kursreihe" and "Sonder-Event": the forms volunteers fill in. No build step. */
( function ( wp ) {
	const el = wp.element.createElement;
	const Fragment = wp.element.Fragment;
	const { useSelect, useDispatch } = wp.data;
	const BasePanel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || wp.editPost.PluginDocumentSettingPanel;
	const panelStore = wp.data.select( 'core/editor' ).isEditorPanelOpened ? 'core/editor' : 'core/edit-post';

	/*
	 * WordPress ignores initialOpen on these sidebar panels and starts them closed, so volunteers had to
	 * click "Termine" to see the dates. Open the marked ones each time the editor loads.
	 */
	function Panel( props ) {
		wp.element.useEffect( () => {
			const id = 'forrozin-panels/' + props.name;
			if ( props.initialOpen && ! wp.data.select( panelStore ).isEditorPanelOpened( id ) ) {
				wp.data.dispatch( panelStore ).toggleEditorPanelOpened( id );
			}
		}, [] );
		return el( BasePanel, props );
	}
	const C = wp.components;

	function useMeta() {
		const meta = useSelect( ( s ) => s( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {}, [] );
		const type = useSelect( ( s ) => s( 'core/editor' ).getCurrentPostType(), [] );
		const { editPost } = useDispatch( 'core/editor' );
		const set = ( key, value ) => editPost( { meta: { [ key ]: value } } );
		return { meta, type, set };
	}

	function parseList( raw ) {
		try {
			const v = JSON.parse( raw || '[]' );
			return Array.isArray( v ) ? v : [];
		} catch ( e ) {
			return [];
		}
	}

	function Text( label, value, onChange, extra ) {
		return el( C.TextControl, Object.assign( { label, value: value || '', onChange, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true }, extra || {} ) );
	}

	/* A list of rows, each with the given fields. Used for course dates and event programme entries. */
	function RowList( { rows, onChange, fields, addLabel, newRow, warn } ) {
		const update = ( i, key, value ) => onChange( rows.map( ( r, j ) => ( j === i ? Object.assign( {}, r, { [ key ]: value } ) : r ) ) );
		const remove = ( i ) => onChange( rows.filter( ( _, j ) => j !== i ) );
		return el( 'div', { className: 'fz-rows' },
			rows.map( ( row, i ) => el( 'div', { key: i, style: { borderTop: '1px solid #ddd', padding: '10px 0', display: 'grid', gap: '6px' } },
				warn && warn( row ) ? el( C.Notice, { status: 'warning', isDismissible: false }, warn( row ) ) : null,
				fields.filter( ( f ) => ! f.show || f.show( row ) ).map( ( f ) => f.options
					? el( C.SelectControl, { key: f.key, label: f.label, value: row[ f.key ] || f.options[ 0 ].value, options: f.options, onChange: ( v ) => update( i, f.key, v ), __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } )
					: f.toggle
						? el( C.ToggleControl, { key: f.key, label: f.label, checked: !! row[ f.key ], onChange: ( v ) => update( i, f.key, v ), __nextHasNoMarginBottom: true } )
						: el( C.TextControl, { key: f.key, label: f.label, type: f.type || 'text', value: row[ f.key ] || '', placeholder: f.placeholder || '', onChange: ( v ) => update( i, f.key, v ), __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } )
				),
				el( C.Button, { variant: 'link', isDestructive: true, onClick: () => remove( i ) }, 'Diesen Eintrag entfernen' )
			) ),
			el( C.Button, {
				variant: 'secondary',
				onClick: () => {
					const last = rows[ rows.length - 1 ];
					onChange( rows.concat( [ newRow( last ) ] ) );
				},
			}, addLabel )
		);
	}

	/* Next date one week after the previous row, so adding a series is mostly clicking "add". */
	function plusWeek( last ) {
		if ( ! last || ! /^\d{4}-\d{2}-\d{2}$/.test( last.date || '' ) ) {
			return '';
		}
		const p = last.date.split( '-' ).map( Number );
		const d = new Date( p[ 0 ], p[ 1 ] - 1, p[ 2 ] + 7 );
		return d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( d.getDate() ).padStart( 2, '0' );
	}

	function CoursePanel() {
		const { meta, set } = useMeta();
		const dates = parseList( meta.fz_dates );
		return el( Fragment, null,
			el( Panel, { name: 'fz-course', title: 'Kursreihe: wann und wo', initialOpen: true },
				el( 'div', { style: { display: 'grid', gap: '10px' } },
					el( C.SelectControl, {
						label: 'Wochentag', value: meta.fz_weekday, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true,
						options: [ [ 'mon', 'Montag' ], [ 'tue', 'Dienstag' ], [ 'wed', 'Mittwoch' ], [ 'thu', 'Donnerstag' ], [ 'fri', 'Freitag' ], [ 'sat', 'Samstag' ], [ 'sun', 'Sonntag' ] ].map( ( [ value, label ] ) => ( { value, label } ) ),
						onChange: ( v ) => set( 'fz_weekday', v ),
					} ),
					Text( 'Beginn', meta.fz_start, ( v ) => set( 'fz_start', v ), { type: 'time' } ),
					Text( 'Ende', meta.fz_end, ( v ) => set( 'fz_end', v ), { help: '24:00 für Mitternacht' } ),
					Text( 'Ort', meta.fz_place, ( v ) => set( 'fz_place', v ), { help: 'z. B. Tanzhalle oder E-Werk' } ),
					Text( 'Raum', meta.fz_room, ( v ) => set( 'fz_room', v ), { help: 'z. B. Saal 1 (optional)' } ),
					Text( 'Unterricht / Hinweis', meta.fz_teachers, ( v ) => set( 'fz_teachers', v ), { help: 'z. B. mit Isa & Fabi' } ),
					el( C.SelectControl, {
						label: 'Level', value: meta.fz_level, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true,
						options: [ [ '1', 'Level 1 (Basics 1)' ], [ '2', 'Level 2 (Basics 2)' ], [ '3', 'Level 3 (Mittelstufe 1)' ], [ '4', 'Level 4 (Mittelstufe 2)' ], [ '5', 'Level 5 (Fortgeschrittene)' ], [ 'all', 'Für alle (freies Tanzen)' ], [ 'gaf', 'Drop-in (Prática)' ] ].map( ( [ value, label ] ) => ( { value, label } ) ),
						onChange: ( v ) => set( 'fz_level', v ),
					} ),
					el( C.ToggleControl, { label: 'Einstiegskurs ("Hier starten")', checked: !! meta.fz_starter, onChange: ( v ) => set( 'fz_starter', v ), __nextHasNoMarginBottom: true } )
				)
			),
			el( Panel, { name: 'fz-course-ext', title: 'Anmeldung woanders (z. B. Unisport)', initialOpen: !! meta.fz_ext_url },
				el( 'div', { style: { display: 'grid', gap: '10px' } },
					el( 'p', { style: { margin: 0 } }, 'Nur für Kurse, die jemand anders anbietet. Mit Link erscheinen sie nicht einzeln im Terminplan, sondern als eine kurze Zeile mit Link zur Anmeldung.' ),
					Text( 'Name', meta.fz_ext_label, ( v ) => set( 'fz_ext_label', v ), { placeholder: 'Unisport' } ),
					Text( 'Link zur Anmeldung', meta.fz_ext_url, ( v ) => set( 'fz_ext_url', v ), { type: 'url' } ),
					Text( 'Für wen?', meta.fz_ext_note, ( v ) => set( 'fz_ext_note', v ), { placeholder: 'für Studierende & Uni-Beschäftigte' } )
				)
			),
			el( Panel, { name: 'fz-course-dates', title: 'Termine (' + dates.length + ')', initialOpen: true },
				el( 'p', { style: { marginTop: 0 } }, 'Jeder Termin einzeln. Fällt einer aus, Status auf "entfällt" stellen und den Grund eintragen: Die Website zeigt ihn dann überall durchgestrichen.' ),
				el( RowList, {
					rows: dates,
					onChange: ( v ) => set( 'fz_dates', JSON.stringify( v ) ),
					addLabel: '+ Termin hinzufügen',
					newRow: ( last ) => ( { date: plusWeek( last ), status: 'ok' } ),
					warn: ( row ) => {
						// Catches the kind of mistake found on the old site (a Thursday course dated on a Tuesday).
						if ( ! /^\d{4}-\d{2}-\d{2}$/.test( row.date || '' ) || ! meta.fz_weekday ) return null;
						const p = row.date.split( '-' ).map( Number );
						const day = [ 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' ][ new Date( p[ 0 ], p[ 1 ] - 1, p[ 2 ] ).getDay() ];
						if ( day === meta.fz_weekday ) return null;
						const names = { mon: 'Montag', tue: 'Dienstag', wed: 'Mittwoch', thu: 'Donnerstag', fri: 'Freitag', sat: 'Samstag', sun: 'Sonntag' };
						return 'Der ' + row.date.slice( 8, 10 ) + '.' + row.date.slice( 5, 7 ) + '. ist ein ' + names[ day ] + ', die Kursreihe ist am ' + names[ meta.fz_weekday ] + '. Bitte Datum prüfen.';
					},
					fields: [
						{ key: 'date', label: 'Datum', type: 'date' },
						{ key: 'status', label: 'Status', options: [ { value: 'ok', label: 'findet statt' }, { value: 'cancel', label: 'entfällt' }, { value: 'swap', label: 'geändert (z. B. Workshop)' } ] },
						/* Only shown for "entfällt" / "geändert": the website shows a note only there. */
						{ key: 'note', label: 'Grund / Hinweis', placeholder: 'z. B. Festival', show: ( row ) => ( row.status || 'ok' ) !== 'ok' },
						{ key: 'theme', label: 'Thema (optional)', placeholder: 'z. B. Pescaria' },
					],
				} )
			)
		);
	}

	const fmt = ( d ) => ( /^\d{4}-\d{2}-\d{2}$/.test( d || '' ) ? d.slice( 8, 10 ) + '.' + d.slice( 5, 7 ) + '.' : '?' );
	const addDays = ( d, n ) => {
		const p = d.split( '-' ).map( Number );
		const x = new Date( p[ 0 ], p[ 1 ] - 1, p[ 2 ] + n );
		return x.getFullYear() + '-' + String( x.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( x.getDate() ).padStart( 2, '0' );
	};

	/* Plain-language preview: "30.10.–06.11. ganz oben (Ticketverkauf läuft) · 07.11.–19.11. unter den Kursen …" */
	function Timeline( { meta, days, extra, postDate } ) {
		const ok = ( d ) => /^\d{4}-\d{2}-\d{2}$/.test( d || '' );
		/* Same fallbacks as the website (fz_special_from_post in schedule-data.php). */
		const dates = parseList( meta.fz_entries ).map( ( r ) => r.date ).filter( ok ).sort();
		const count = ok( meta.fz_count_from ) ? meta.fz_count_from : ( dates[ 0 ] || ( ok( meta.fz_end ) ? meta.fz_end : '' ) );
		const last = dates[ dates.length - 1 ] || '';
		const end = ok( meta.fz_end ) ? meta.fz_end : ( last > count ? last : count );
		/* A new, unsaved event has no date yet: it would be published today. */
		const published = ok( String( postDate || '' ).slice( 0, 10 ) ) ? String( postDate ).slice( 0, 10 ) : new Intl.DateTimeFormat( 'en-CA', { timeZone: 'Europe/Berlin' } ).format( new Date() ); // today in Freiburg, as Y-m-d
		const announce = ok( meta.fz_announce ) ? meta.fz_announce : published;
		const muted = ( text ) => el( 'p', { style: { margin: 0, color: '#757575' } }, text );
		if ( ! ok( end ) ) {
			return muted( 'Trage "Erster Tag" und "Letzter Tag" ein, dann siehst du hier den Ablauf.' );
		}
		if ( count > end ) {
			return el( 'p', { style: { margin: 0, color: '#b32d2e' } }, '"Erster Tag" liegt nach dem letzten Tag. Bitte die beiden Daten prüfen.' );
		}
		if ( announce > end ) {
			return el( 'p', { style: { margin: 0, color: '#b32d2e' } }, '"Ankündigen ab" liegt nach dem letzten Tag: So erscheint das Event nie auf der Startseite.' );
		}
		const archived = meta.fz_archive !== false;
		const ranges = extra.filter( ( r ) => ok( r.from ) && ok( r.to ) ).map( ( r ) => ( { from: r.from, to: r.to, label: r.label || '' } ) );
		if ( days > 0 && count ) ranges.push( { from: addDays( count, -days ), to: end, label: '' } );
		/* walk day by day and group equal states */
		const rows = [];
		for ( let d = announce, guard = 0; d <= end && guard < 400; d = addDays( d, 1 ), guard++ ) {
			const r = ranges.find( ( x ) => x.from <= d && d <= x.to );
			/* Like the website: before the first day, "sold out" replaces the period's label. */
			const label = meta.fz_sold_out && d < count ? 'Pässe ausverkauft' : r && r.label;
			const state = r ? 'top' + ( label ? ' (' + label + ')' : '' ) : 'below';
			const last = rows[ rows.length - 1 ];
			if ( last && last.state === state ) last.to = d;
			else rows.push( { from: d, to: d, state } );
		}
		return el( Fragment, null,
			ok( meta.fz_announce ) ? null : el( 'p', { style: { marginTop: 0, color: '#757575' } }, 'Ohne "Ankündigen ab" erscheint es ab dem Tag, an dem es veröffentlicht wird.' ),
			ok( meta.fz_end ) ? null : el( 'p', { style: { marginTop: 0, color: '#757575' } }, 'Ohne "Letzter Tag" gilt der letzte Termin im Kalender.' ),
			el( 'ul', { style: { margin: 0, paddingLeft: '18px', display: 'grid', gap: '6px' } },
				rows.map( ( r, i ) => el( 'li', { key: i },
					el( 'strong', null, fmt( r.from ) + ( r.to !== r.from ? '–' + fmt( r.to ) : '' ) ),
					' ' + ( r.state === 'below' ? 'unter den Kursen' : 'ganz oben' + r.state.slice( 3 ) )
				) ).concat( [ el( 'li', { key: 'end' }, el( 'strong', null, 'ab ' + fmt( addDays( end, 1 ) ) ), archived ? ' im Archiv' : ' nicht mehr zu sehen' ) ] )
			)
		);
	}

	/* Flyer picker using the media library. */
	function FlyerPicker( { ids, onChange } ) {
		const MediaUpload = wp.blockEditor && wp.blockEditor.MediaUpload;
		/* 'postType', 'attachment': the 'root', 'media' entity (getMedia) is deprecated since WordPress 6.9. */
		const media = useSelect( ( s ) => ids.map( ( id ) => s( 'core' ).getEntityRecord( 'postType', 'attachment', id ) ), [ ids.join( ',' ) ] );
		return el( 'div', { style: { display: 'grid', gap: '10px' } },
			el( 'p', { style: { margin: 0 } }, 'Die Flyer, die ihr für Telegram und Instagram macht. Die ersten zwei erscheinen auf der Startseite, alle auf der Event-Seite, zum Ansehen und Herunterladen.' ),
			el( 'div', { style: { display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '6px' } },
				media.map( ( m, i ) => el( 'div', { key: ids[ i ] || i, style: { position: 'relative' } },
					m
						? el( 'img', { src: ( m.media_details && m.media_details.sizes && m.media_details.sizes.thumbnail ? m.media_details.sizes.thumbnail.source_url : m.source_url ), alt: '', style: { width: '100%', aspectRatio: '1', objectFit: 'cover', borderRadius: '4px', display: 'block' } } )
						: el( 'span', null, '…' ),
					/* Remove just this flyer. */
					el( C.Button, {
						icon: 'no-alt', label: 'Diesen Flyer entfernen', size: 'small',
						style: { position: 'absolute', top: '2px', right: '2px', background: '#fff', borderRadius: '50%', minWidth: 0, padding: 0, height: '24px', width: '24px' },
						onClick: () => onChange( ids.filter( ( x, j ) => j !== i ) ),
					} )
				) )
			),
			MediaUpload ? el( MediaUpload, {
				/* "add": clicking or uploading adds to the saved flyers instead of replacing them. */
				allowedTypes: [ 'image' ], multiple: 'add', gallery: false, value: ids,
				onSelect: ( items ) => onChange( items.map( ( m ) => m.id ) ),
				render: ( { open } ) => el( C.Button, { variant: 'secondary', onClick: open }, ids.length ? 'Flyer ändern' : 'Flyer auswählen oder hochladen' ),
			} ) : null,
			ids.length ? el( C.Button, { variant: 'link', isDestructive: true, onClick: () => onChange( [] ) }, 'Alle Flyer entfernen' ) : null
		);
	}

	function EventPanel() {
		const { meta, set } = useMeta();
		const entries = parseList( meta.fz_entries );
		const extra = parseList( meta.fz_top_extra );
		const days = meta.fz_top_days === undefined || meta.fz_top_days === null || meta.fz_top_days === '' ? 7 : Number( meta.fz_top_days );
		const postDate = useSelect( ( s ) => s( 'core/editor' ).getEditedPostAttribute( 'date' ), [] );
		/* What is typed in the day count, so clearing the field to type a new number does not turn it into 0. */
		const [ daysDraft, setDaysDraft ] = wp.element.useState( null );
		return el( Fragment, null,
			el( Panel, { name: 'fz-event-when', title: 'Event: Startseite', initialOpen: true },
				el( 'div', { style: { display: 'grid', gap: '10px' } },
					el( 'p', { style: { margin: 0 } }, 'Die Startseite richtet sich nach diesen Daten. Danach musst du nichts mehr tun.' ),
					Text( 'Ankündigen ab', meta.fz_announce, ( v ) => set( 'fz_announce', v ), { type: 'date', help: 'Ab dann erscheint das Event auf der Startseite (unter den Kursen).' } ),
					Text( 'Erster Tag', meta.fz_count_from, ( v ) => set( 'fz_count_from', v ), { type: 'date', help: 'Für den Countdown "In 5 Tagen".' } ),
					Text( 'Letzter Tag', meta.fz_end, ( v ) => set( 'fz_end', v ), { type: 'date', help: 'Danach wandert es automatisch ins Archiv.' } ),
					el( C.__experimentalNumberControl || C.TextControl, {
						label: 'Ganz oben: wie viele Tage vorher?', type: 'number', min: 0, max: 60, value: null !== daysDraft ? daysDraft : days, __next40pxDefaultSize: true,
						help: 'Ab dann steht das Event über den Kursen, bis zum letzten Tag. 0 = nie automatisch.',
						onChange: ( v ) => {
							setDaysDraft( v );
							const n = parseInt( v, 10 );
							if ( ! isNaN( n ) ) set( 'fz_top_days', Math.max( 0, n ) );
						},
						onBlur: () => setDaysDraft( null ),
					} )
				)
			),
			el( Panel, { name: 'fz-event-top', title: 'Zusätzlich ganz oben (' + extra.length + ')', initialOpen: extra.length > 0 },
				el( 'p', { style: { marginTop: 0 } }, 'Für Zeiten, in denen das Event schon früher nach oben soll, z. B. eine Woche ab Ticketverkauf. Der Text erscheint dann statt des Countdowns.' ),
				el( RowList, {
					rows: extra,
					onChange: ( v ) => set( 'fz_top_extra', JSON.stringify( v ) ),
					addLabel: '+ Zeitraum hinzufügen',
					newRow: () => ( { from: '', to: '', label: '' } ),
					fields: [
						{ key: 'from', label: 'Von', type: 'date' },
						{ key: 'to', label: 'Bis', type: 'date' },
						{ key: 'label', label: 'Text auf dem Schild', placeholder: 'z. B. Ticketverkauf läuft' },
					],
				} )
			),
			el( Panel, { name: 'fz-event-timeline', title: 'So erscheint es auf der Startseite', initialOpen: true },
				el( Timeline, { meta, days, extra, postDate } )
			),
			el( Panel, { name: 'fz-event-flyers', title: 'Flyer', initialOpen: true },
				el( FlyerPicker, { ids: parseList( meta.fz_flyers ), onChange: ( ids ) => set( 'fz_flyers', JSON.stringify( ids ) ) } )
			),
			el( Panel, { name: 'fz-event-details', title: 'Event: Angaben', initialOpen: false },
				el( 'div', { style: { display: 'grid', gap: '10px' } },
					Text( 'Kurztext "Wann"', meta.fz_when, ( v ) => set( 'fz_when', v ), { help: 'z. B. 27.–29.11. · Pre-Party am 26.11.' } ),
					Text( 'Ort', meta.fz_place, ( v ) => set( 'fz_place', v ) ),
					Text( 'Überzeile', meta.fz_eyebrow, ( v ) => set( 'fz_eyebrow', v ), { help: 'z. B. Forrózin Freiburg Festival 2026' } ),
					el( C.SelectControl, {
						label: 'Farbe', value: meta.fz_style, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true,
						options: [ { value: 'festival', label: 'Festival (violett)' }, { value: 'feier', label: 'Feier (grün)' } ],
						onChange: ( v ) => set( 'fz_style', v ),
					} )
				)
			),
			el( Panel, { name: 'fz-event-tickets', title: 'Tickets', initialOpen: false },
				el( 'div', { style: { display: 'grid', gap: '10px' } },
					Text( 'Ticket-Link', meta.fz_ticket_url, ( v ) => set( 'fz_ticket_url', v ), { type: 'url' } ),
					Text( 'Button-Text', meta.fz_ticket_label, ( v ) => set( 'fz_ticket_label', v ), { help: 'z. B. Tickets kaufen' } ),
					el( C.ToggleControl, { label: 'Ausverkauft', checked: !! meta.fz_sold_out, onChange: ( v ) => set( 'fz_sold_out', v ), __nextHasNoMarginBottom: true } ),
					el( C.ToggleControl, { label: 'Nach dem Event im Archiv zeigen', checked: meta.fz_archive !== false, onChange: ( v ) => set( 'fz_archive', v ), __nextHasNoMarginBottom: true } )
				)
			),
			el( Panel, { name: 'fz-event-entries', title: 'Termine im Kalender (' + entries.length + ')', initialOpen: false },
				el( 'p', { style: { marginTop: 0 } }, 'Diese Einträge erscheinen in "Nächste Termine". Das ausführliche Programm schreibst du im Inhalt.' ),
				el( RowList, {
					rows: entries,
					onChange: ( v ) => set( 'fz_entries', JSON.stringify( v ) ),
					addLabel: '+ Eintrag hinzufügen',
					newRow: ( last ) => ( { date: last ? last.date : '', time: '', title: '' } ),
					fields: [
						{ key: 'date', label: 'Datum', type: 'date' },
						{ key: 'time', label: 'Uhrzeit', placeholder: '20:00–01:00 oder ab 21:30' },
						{ key: 'title', label: 'Titel', placeholder: 'z. B. Festival-Pre-Party' },
						{ key: 'note', label: 'Kurzinfo', placeholder: 'z. B. Workshop mit …, DJs …' },
					],
				} )
			)
		);
	}

	wp.plugins.registerPlugin( 'forrozin-panels', {
		render() {
			const type = useSelect( ( s ) => s( 'core/editor' ).getCurrentPostType(), [] );
			const ours = type === 'fz_course' || type === 'fz_event';
			/* The whole form lives in the sidebar: open it, even if it was closed last time. */
			wp.element.useEffect( () => {
				const ep = wp.data.dispatch( 'core/edit-post' );
				if ( ours && ep && ep.openGeneralSidebar ) {
					ep.openGeneralSidebar( 'edit-post/document' );
				}
			}, [ ours ] );
			if ( type === 'fz_course' ) {
				return el( CoursePanel );
			}
			if ( type === 'fz_event' ) {
				return el( EventPanel );
			}
			return null;
		},
	} );
} )( window.wp );

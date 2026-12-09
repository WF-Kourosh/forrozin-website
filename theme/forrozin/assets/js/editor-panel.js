/* Sidebar panels for "Kursreihe" and "Sonder-Event": the forms volunteers fill in. No build step. */
( function ( wp ) {
	const el = wp.element.createElement;
	const Fragment = wp.element.Fragment;
	const { useSelect, useDispatch } = wp.data;
	const Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || wp.editPost.PluginDocumentSettingPanel;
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
	function RowList( { rows, onChange, fields, addLabel, newRow } ) {
		const update = ( i, key, value ) => onChange( rows.map( ( r, j ) => ( j === i ? Object.assign( {}, r, { [ key ]: value } ) : r ) ) );
		const remove = ( i ) => onChange( rows.filter( ( _, j ) => j !== i ) );
		return el( 'div', { className: 'fz-rows' },
			rows.map( ( row, i ) => el( 'div', { key: i, style: { borderTop: '1px solid #ddd', padding: '10px 0', display: 'grid', gap: '6px' } },
				fields.map( ( f ) => f.options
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
			el( Panel, { name: 'fz-course-dates', title: 'Termine (' + dates.length + ')', initialOpen: true },
				el( 'p', { style: { marginTop: 0 } }, 'Jeder Termin einzeln. Fällt einer aus, Status auf "entfällt" stellen und den Grund eintragen: Die Website zeigt ihn dann überall durchgestrichen.' ),
				el( RowList, {
					rows: dates,
					onChange: ( v ) => set( 'fz_dates', JSON.stringify( v ) ),
					addLabel: '+ Termin hinzufügen',
					newRow: ( last ) => ( { date: plusWeek( last ), status: 'ok' } ),
					fields: [
						{ key: 'date', label: 'Datum', type: 'date' },
						{ key: 'status', label: 'Status', options: [ { value: 'ok', label: 'findet statt' }, { value: 'cancel', label: 'entfällt' }, { value: 'swap', label: 'geändert (z. B. Workshop)' } ] },
						{ key: 'note', label: 'Grund / Hinweis', placeholder: 'z. B. Festival' },
						{ key: 'theme', label: 'Thema (optional)', placeholder: 'z. B. Pescaria' },
					],
				} )
			)
		);
	}

	function EventPanel() {
		const { meta, set } = useMeta();
		const entries = parseList( meta.fz_entries );
		return el( Fragment, null,
			el( Panel, { name: 'fz-event-when', title: 'Event: Startseite', initialOpen: true },
				el( 'div', { style: { display: 'grid', gap: '10px' } },
					el( 'p', { style: { margin: 0 } }, 'Die Startseite richtet sich nach diesen Daten. Danach musst du nichts mehr tun.' ),
					Text( 'Ankündigen ab', meta.fz_announce, ( v ) => set( 'fz_announce', v ), { type: 'date', help: 'Ab dann erscheint das Event unter den Kursen.' } ),
					Text( 'Hervorheben ab', meta.fz_promote, ( v ) => set( 'fz_promote', v ), { type: 'date', help: 'Ab dann steht es ganz oben, über den Kursen.' } ),
					Text( 'Countdown bis', meta.fz_count_from, ( v ) => set( 'fz_count_from', v ), { type: 'date', help: 'Erster Haupttag, für "In 5 Tagen".' } ),
					Text( 'Letzter Tag', meta.fz_end, ( v ) => set( 'fz_end', v ), { type: 'date', help: 'Danach wandert es automatisch ins Archiv.' } ),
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

/* Editor side of the theme's dynamic blocks: previews via ServerSideRender, no build step. */
( function ( wp ) {
	const el = wp.element.createElement;
	const SSR = wp.serverSideRender;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl, TextareaControl, Placeholder } = wp.components;

	const preview = ( name ) => function Edit( props ) {
		const blockProps = useBlockProps();
		return el( 'div', blockProps, el( SSR, { block: name, attributes: props.attributes } ) );
	};

	[ 'fz/schedule', 'fz/next-up', 'fz/event-badge', 'fz/festival-archive', 'fz/series-head' ].forEach( ( name ) => {
		wp.blocks.registerBlockType( name, { edit: preview( name ), save: () => null } );
	} );

	/* Event status, date and tickets: a preview only where there is an event (not in the template editor). */
	wp.blocks.registerBlockType( 'fz/event-meta', {
		edit( props ) {
			const blockProps = useBlockProps();
			const ctx = props.context || {};
			if ( ctx.postId && 'fz_event' === ctx.postType ) {
				return el( 'div', blockProps, el( SSR, { block: 'fz/event-meta', attributes: props.attributes, urlQueryArgs: { post_id: ctx.postId } } ) );
			}
			return el( 'div', blockProps, el( Placeholder, {
				icon: 'tickets-alt',
				label: 'Event: Status, Datum und Tickets',
				instructions: 'Auf der Seite eines Events erscheinen hier der Status (z. B. "In 5 Tagen"), wann und wo, und der Ticket-Button, aus den Angaben in der Seitenleiste des Events.',
			} ) );
		},
		save: () => null,
	} );

	wp.blocks.registerBlockType( 'fz/events-slot', {
		edit( props ) {
			const blockProps = useBlockProps();
			return el( 'div', blockProps,
				el( InspectorControls, null,
					el( PanelBody, { title: 'Position' },
						el( SelectControl, {
							label: 'Welche Events?',
							value: props.attributes.position,
							options: [
								{ label: 'Oben: hervorgehobene Events', value: 'top' },
								{ label: 'Unten: angekündigte Events', value: 'below' },
							],
							onChange: ( position ) => props.setAttributes( { position } ),
						} )
					)
				),
				el( Placeholder, {
					icon: 'star-filled',
					label: props.attributes.position === 'top' ? 'Events-Platz oben' : 'Events-Platz unten',
					instructions: 'Hier erscheinen Sonder-Events automatisch nach ihren Daten. Bearbeiten unter "Events & Festivals".',
				} )
			);
		},
		save: () => null,
	} );

	wp.blocks.registerBlockType( 'fz/flyers', {
		edit( props ) {
			const blockProps = useBlockProps();
			return el( 'div', blockProps,
				el( InspectorControls, null,
					el( PanelBody, { title: 'Flyer' },
						el( SelectControl, {
							label: 'Welche Flyer?',
							value: props.attributes.source,
							options: [
								{ label: 'Flyer dieses Events', value: 'post' },
								{ label: 'Flyer der aktuellen Kursreihe', value: 'series' },
							],
							onChange: ( source ) => props.setAttributes( { source } ),
						} )
					)
				),
				el( Placeholder, {
					icon: 'format-gallery',
					label: 'Flyer',
					instructions: props.attributes.source === 'series'
						? 'Zeigt die Flyer der Kursreihe (Kurse → Kursreihe & Flyer).'
						: 'Zeigt die Flyer, die in der Seitenleiste unter "Flyer" ausgewählt sind.',
				} )
			);
		},
		save: () => null,
	} );

	wp.blocks.registerBlockType( 'fz/demo-banner', {
		edit() {
			return el( 'div', useBlockProps(), el( Placeholder, { icon: 'visibility', label: 'Demo-Leiste', instructions: 'Nur sichtbar, wenn der Demo-Modus aktiv ist.' } ) );
		},
		save: () => null,
	} );

	wp.blocks.registerBlockType( 'fz/note', {
		edit( props ) {
			const blockProps = useBlockProps( { className: 'note is-editor' } );
			return el( 'div', blockProps,
				el( InspectorControls, null,
					el( PanelBody, { title: 'Notiz' },
						el( TextareaControl, {
							label: 'Text (nur im Demo-Modus sichtbar)',
							value: props.attributes.text,
							onChange: ( text ) => props.setAttributes( { text } ),
						} )
					)
				),
				el( 'p', null, props.attributes.text || 'Design-Notiz: Text in der Seitenleiste eingeben.' )
			);
		},
		save: () => null,
	} );
} )( window.wp );

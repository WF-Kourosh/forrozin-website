/*
 * Forrózin schedule: re-renders the dated parts of a page against the visitor's own date, so a
 * static copy never shows stale "next" information. Data comes from <script id="fz-data">.
 *
 * FZ.core holds the pure date logic (tested in tools/schedule.test.mjs); the rest touches the DOM.
 */
( function ( root ) {
	'use strict';

	/* ---------------- pure logic ---------------- */
	const WD = [ 'So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa' ];
	const WDL = [ 'Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag' ];
	const parse = ( s ) => { const p = s.split( '-' ); return new Date( +p[ 0 ], +p[ 1 ] - 1, +p[ 2 ] ); };
	const dm = ( s ) => { const p = s.split( '-' ); return p[ 2 ] + '.' + p[ 1 ] + '.'; };
	const iso = ( d ) => d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( d.getDate() ).padStart( 2, '0' );
	const daysBetween = ( from, to ) => Math.round( ( parse( to ) - parse( from ) ) / 86400000 );

	const core = {
		WD, WDL, parse, dm, iso,
		/* Today in Freiburg: the courses happen there, whatever the visitor's own time zone. */
		berlinToday( now ) {
			try {
				return new Intl.DateTimeFormat( 'en-CA', { timeZone: 'Europe/Berlin', year: 'numeric', month: '2-digit', day: '2-digit' } ).format( now || new Date() );
			} catch ( e ) {
				return iso( now || new Date() );
			}
		},
		rel( date, today ) {
			const n = daysBetween( today, date );
			if ( n === 0 ) return 'Heute';
			if ( n === 1 ) return 'Morgen';
			if ( n > 1 && n < 7 ) return 'In ' + n + ' Tagen';
			return '';
		},
		visible: ( s, today ) => !! s.end && s.announce <= today && today <= s.end,
		/* The top period containing today (from "X Tage vorher" or an extra period), or null. */
		topRange: ( s, today ) => ( s.top || [] ).find( ( r ) => r.from <= today && today <= r.to ) || null,
		promoted: ( s, today ) => core.visible( s, today ) && !! core.topRange( s, today ),
		/* Status text: a labelled top period ("Ticketverkauf läuft") wins over the countdown. */
		/* Same order as fz_status_text(): over → "Vorbei"; sold out wins over labels; then the label; then the countdown. */
		status( s, today, where ) {
			const p = core.pill( s, today );
			if ( s.end && today > s.end ) return p;
			if ( s.soldOut && today < s.countFrom ) return where === 'badge' ? p + ' · ausverkauft' : 'Pässe ausverkauft · ' + p;
			const r = core.topRange( s, today );
			if ( r && r.label ) return r.label;
			return p;
		},
		pill( s, today ) {
			if ( s.end && today > s.end ) return 'Vorbei'; // first: also when the first day was set after the last by mistake
			const n = daysBetween( today, s.countFrom );
			if ( n > 1 ) return 'In ' + n + ' Tagen';
			if ( n === 1 ) return 'Morgen';
			if ( today <= s.end ) return s.countFrom === s.end ? 'Heute!' : 'Läuft gerade!';
			return 'Vorbei';
		},
		matches( lv, filter ) {
			if ( filter === 'all' || lv === 'all' || lv === 'special' || lv === 'ext' ) return true;
			if ( filter === 'new' ) return lv === '1' || lv === '2';
			return lv === '3' || lv === '4' || lv === '5' || lv === 'gaf';
		},
		/* Only http(s) links, site paths and in-page anchors; anything else (e.g. javascript:) becomes "#". */
		safeUrl: ( u ) => ( /^(https?:\/\/|\/(?!\/)|#)/i.test( String( u || '' ) ) ? String( u ) : '#' ), // not "//other-site"
		entries( data, today ) {
			const out = [];
			data.courses.filter( ( c ) => ! c.ext ).forEach( ( c ) => c.dates.forEach( ( x ) => out.push( {
				date: x.date, time: c.start + '–' + c.end, sort: c.start, name: c.name, who: c.who, place: c.place, lv: c.lv,
				cancel: x.cancel || '', swap: x.swap || '', theme: x.theme || '',
			} ) ) );
			/* An event's dates count only from its announcement date ("Ankündigen ab"). */
			data.specials.filter( ( s ) => ! today || s.announce <= today ).forEach( ( s ) => s.entries.filter( ( e ) => ! s.end || e.date <= s.end ).forEach( ( e ) => out.push( Object.assign( {
				lv: 'special', sort: String( e.time ).replace( 'ab ', '' ), href: '#event-' + s.id, url: s.url, kind: s.style, cancel: '', swap: '', theme: '',
			}, e ) ) ) );
			return out.sort( ( a, b ) => ( a.date + a.sort < b.date + b.sort ? -1 : a.date + a.sort > b.date + b.sort ? 1 : 0 ) );
		},
		next( data, today ) {
			return core.entries( data, today ).find( ( e ) => e.date >= today && ! e.cancel ) || null;
		},
		nextUpText( data, today ) {
			const n = core.next( data, today );
			return n
				? [ ( core.rel( n.date, today ) || WD[ parse( n.date ).getDay() ] ) + ' ' + dm( n.date ), ( n.time + ' ' + n.name ).trim(), n.place ].filter( Boolean ).join( ' · ' )
				: 'Die nächste Kursreihe wird bald angekündigt';
		},
		badge( data, today ) {
			const live = data.specials.filter( ( s ) => core.visible( s, today ) )
				.sort( ( a, b ) => ( core.promoted( b, today ) - core.promoted( a, today ) ) || ( a.countFrom < b.countFrom ? -1 : a.countFrom > b.countFrom ? 1 : 0 ) );
			const s = live[ 0 ];
			if ( ! s ) {
				/* No event right now: show the running course series, or else the wait for the next one. */
				const run = core.series( data, today );
				if ( run && ! run.started ) return { href: '#kurse', url: '#kurse', title: 'Neue Kursreihe', when: run.days.join( ' & ' ) + ' · ab ' + dm( run.first ), pill: 'Termine ansehen' };
				return run
					? { href: '#kurse', url: '#kurse', title: 'Kursreihe läuft', when: run.days.join( ' & ' ) + ' · bis ' + dm( run.last ), pill: 'Termine ansehen' }
					: { href: 'https://t.me/Forrozin', title: 'Neue Kursreihe', when: 'Termine werden bald angekündigt', pill: 'Auf Telegram folgen' };
			}
			return { href: '#event-' + s.id, url: s.url, title: s.title, when: s.when, pill: core.status( s, today, 'badge' ) };
		},
		/* Where each special event goes: 'top', 'below' or null (hidden). */
		placement( data, today ) {
			const out = {};
			data.specials.forEach( ( s ) => { out[ s.id ] = core.promoted( s, today ) ? 'top' : core.visible( s, today ) ? 'below' : null; } );
			return out;
		},
		/* The running course series: its weekdays ("Di", "Do") and its last date. null if it is over. */
		series( data, today ) {
			const order = [ 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ];
			const short = { mon: 'Mo', tue: 'Di', wed: 'Mi', thu: 'Do', fri: 'Fr', sat: 'Sa', sun: 'So' };
			const days = {};
			let last = '', first = '';
			/* Only courses that still have a date ahead: a finished course left published must not make the next series look "running". */
			const upcoming = ( c ) => c.dates.some( ( x ) => ! x.cancel && x.date >= today );
			data.courses.filter( ( c ) => ! c.ext && c.lv !== 'all' && c.lv !== 'gaf' && upcoming( c ) ).forEach( ( c ) => c.dates.forEach( ( x ) => {
				if ( x.cancel ) return;
				if ( ! first || x.date < first ) first = x.date;
				if ( x.date >= today ) {
					days[ c.day ] = true;
					if ( x.date > last ) last = x.date;
				}
			} ) );
			/* started: false while the series is entered but has not begun yet */
			return last ? { days: order.filter( ( d ) => days[ d ] ).map( ( d ) => short[ d ] ), first, last, started: first <= today } : null;
		},
		seriesOver( data, today ) {
			return ! data.courses.some( ( c ) => ! c.ext && c.lv !== 'all' && c.lv !== 'gaf' && c.dates.some( ( x ) => x.date >= today && ! x.cancel ) );
		},
		/* External courses (e.g. Unisport), grouped by sign-up link: one compact line each. */
		ext( data, today ) {
			const groups = [];
			data.courses.filter( ( c ) => c.ext ).forEach( ( c ) => {
				let g = groups.find( ( x ) => x.url === c.ext.url && x.day === c.day );
				if ( ! g ) groups.push( g = { label: c.ext.label, url: c.ext.url, note: c.ext.note, day: c.day, place: c.place, items: [], next: null, last: null } );
				const name = c.ext.label && c.name.indexOf( c.ext.label + ' ' ) === 0 ? c.name.slice( c.ext.label.length + 1 ) : c.name;
				g.items.push( { time: c.start, end: c.end, name, who: c.who } );
				c.dates.forEach( ( x ) => {
					if ( x.cancel ) return;
					if ( x.date >= today && ( ! g.next || x.date < g.next ) ) g.next = x.date;
					if ( ! g.last || x.date > g.last ) g.last = x.date;
				} );
			} );
			groups.forEach( ( g ) => g.items.sort( ( a, b ) => ( a.time < b.time ? -1 : a.time > b.time ? 1 : 0 ) ) );
			return groups;
		},
		extText( g, today ) {
			const days = { mon: 'Montags', tue: 'Dienstags', wed: 'Mittwochs', thu: 'Donnerstags', fri: 'Freitags', sat: 'Samstags', sun: 'Sonntags' };
			const when = g.next
				? 'nächster Termin ' + ( g.next === today ? 'heute' : WD[ parse( g.next ).getDay() ] + ' ' + dm( g.next ) ) + ', bis ' + dm( g.last )
				: 'neue Kurse zum Semesterstart';
			return { title: ( days[ g.day ] || '' ) + ( g.label ? ' außerdem: Forró beim ' + g.label : ' außerdem: Forró mit Anmeldung woanders' ), times: g.items.map( ( i ) => i.time + ' ' + i.name ).join( ' · ' ), when };
		},
		progress( c, today ) {
			const held = c.dates.filter( ( x ) => ! x.cancel );
			const done = held.filter( ( x ) => x.date < today ).length;
			if ( ! held.length ) return { text: '', open: false };
			if ( done >= held.length ) return { text: 'Kursreihe abgeschlossen · nächste Kursreihe wird angekündigt', open: false };
			if ( done === 0 ) return { text: 'Startet am ' + dm( held[ 0 ].date ) + ' · erster Termin gratis', open: true };
			if ( done === 1 ) return { text: 'Termin 2 von ' + held.length + ' · letzte Chance zum Einstieg', open: true };
			return { text: 'Termin ' + ( done + 1 ) + ' von ' + held.length + ' · Einstieg wieder mit der nächsten Kursreihe', open: false };
		},
	};

	root.FZ = { core };
	if ( typeof document === 'undefined' ) return;

	/* ---------------- DOM ---------------- */

	/* Flyer viewer: works on every page, also without schedule data. */
	document.addEventListener( 'click', ( ev ) => {
		const a = ev.target.closest && ev.target.closest( '[data-fz-flyer]' );
		if ( ! a || ev.metaKey || ev.ctrlKey || ev.shiftKey || typeof HTMLDialogElement === 'undefined' ) return;
		ev.preventDefault();
		let dlg = document.getElementById( 'fz-flyer-dialog' );
		if ( ! dlg ) {
			dlg = document.createElement( 'dialog' );
			dlg.id = 'fz-flyer-dialog';
			dlg.className = 'flyer-dialog';
			dlg.setAttribute( 'aria-label', 'Flyer' );
			dlg.innerHTML = '<img alt=""><div class="flyer-dialog-bar"><a class="btn btn-ink" download>Flyer herunterladen</a><button type="button" class="btn">Schließen</button></div>';
			dlg.querySelector( 'button' ).addEventListener( 'click', () => dlg.close() );
			dlg.addEventListener( 'click', ( e ) => { if ( e.target === dlg ) dlg.close(); } );
			document.body.appendChild( dlg );
		}
		const img = a.querySelector( 'img' );
		dlg.querySelector( 'img' ).src = a.href;
		dlg.querySelector( 'img' ).alt = img ? img.alt : '';
		const dl = dlg.querySelector( 'a' );
		dl.href = a.href;
		dl.setAttribute( 'download', a.dataset.download || '' );
		dlg.showModal();
	} );

	const dataEl = document.getElementById( 'fz-data' );
	if ( ! dataEl ) return;
	let data;
	try { data = JSON.parse( dataEl.textContent ); } catch ( e ) { return; }

	const realToday = core.berlinToday();
	const state = { today: realToday, filter: 'all', showAll: false };
	const $ = ( sel, ctx ) => ( ctx || document ).querySelector( sel );
	const $$ = ( sel, ctx ) => Array.from( ( ctx || document ).querySelectorAll( sel ) );
	const esc = ( s ) => String( s ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );
	const chip = ( lv ) => lv === 'all' ? '<span class="chip all">Alle</span>'
		: lv === 'special' ? '<span class="chip fest">Für alle</span>'
		: lv === 'gaf' ? '<span class="chip all">Drop-in</span>'
		: '<span class="chip lv">Level ' + esc( lv ) + '</span>';

	function renderAgenda() {
		const box = $( '[data-fz="agenda"]' );
		if ( ! box ) return;
		const today = state.today;
		const list = core.entries( data, today ).filter( ( e ) => e.date >= today && core.matches( e.lv, state.filter ) );
		const groups = [], by = {};
		list.forEach( ( e ) => { if ( ! by[ e.date ] ) { by[ e.date ] = []; groups.push( e.date ); } by[ e.date ].push( e ); } );
		const shown = state.showAll ? groups : groups.slice( 0, 5 );
		box.innerHTML = shown.map( ( date ) => {
			const items = by[ date ], r = core.rel( date, today );
			const isFest = items.some( ( e ) => e.kind === 'festival' ), isFeier = items.some( ( e ) => e.kind === 'feier' );
			return '<article class="aday' + ( date === today ? ' is-today' : '' ) + ( isFest ? ' is-fest' : '' ) + ( isFeier ? ' is-special' : '' ) + '">' +
				'<div class="adate"><span class="wd">' + WDL[ parse( date ).getDay() ] + '</span><span class="dm">' + esc( dm( date ) ) + '</span>' + ( r ? '<span class="rel">' + r + '</span>' : '' ) + '</div>' +
				'<ul class="aitems">' + items.map( ( e ) => {
					const sub = e.cancel ? ( e.cancel === 'entfällt' ? 'Fällt aus' : 'Fällt aus: ' + esc( e.cancel ) ) : [ e.swap, e.place, e.swap ? '' : e.who ].filter( Boolean ).map( esc ).join( ' · ' );
					const what = '<b>' + esc( e.name ) + '</b>' + ( e.theme ? '<span class="theme">Thema: ' + esc( e.theme ) + '</span>' : '' ) + '<span class="sub">' + sub + '</span>';
					const tag = e.cancel ? '<span class="chip off">entfällt</span>' : e.swap ? '<span class="chip fest">geändert</span>' : chip( e.lv );
					/* Link to the event's section if this page has it (homepage), otherwise to the event page. */
					const sec = e.href ? document.getElementById( e.href.slice( 1 ) ) : null;
					const href = e.href ? ( sec && ! sec.hidden ? e.href : core.safeUrl( e.url ) ) : '';
					return '<li class="aitem' + ( e.cancel ? ' cancel' : '' ) + '"><time>' + esc( e.time ) + '</time>' +
						( href ? '<a class="what" href="' + esc( href ) + '">' + what + '</a>' : '<div class="what">' + what + '</div>' ) + tag + '</li>';
				} ).join( '' ) + '</ul></article>';
		} ).join( '' ) || '<p class="empty">Gerade stehen keine Termine im Kalender. Die nächste Kursreihe wird bald angekündigt, auf Telegram zuerst.</p>';
		const extBox = $( '[data-fz="ext"]' );
		if ( extBox ) {
			extBox.innerHTML = core.ext( data, today ).map( ( g ) => {
				const t = core.extText( g, today );
				return '<p class="ext-line">' + ( g.label ? '<span class="ext-tag">' + esc( g.label ) + '</span>' : '' ) + '<span class="ext-body"><b>' + esc( t.title ) + '</b> ' + esc( t.times ) +
					'<span class="sub">' + ( g.note ? esc( g.note ) + ' · ' : '' ) + esc( t.when ) + '</span></span>' +
					'<a class="ext-link" href="' + esc( core.safeUrl( g.url ) ) + '">Zur Anmeldung</a></p>';
			} ).join( '' );
		}
		const more = $( '[data-fz="more"]' );
		if ( more ) {
			more.hidden = groups.length <= 5;
			more.textContent = state.showAll ? 'Weniger anzeigen' : 'Alle weiteren Termine anzeigen (' + groups.length + ' Tage)';
			more.setAttribute( 'aria-expanded', String( state.showAll ) );
		}
	}

	function renderWeek() {
		const box = $( '[data-fz="days"]' );
		if ( ! box ) return;
		const today = state.today;
		const dayNames = { mon: 'Montag', tue: 'Dienstag', wed: 'Mittwoch', thu: 'Donnerstag', fri: 'Freitag', sat: 'Samstag', sun: 'Sonntag' };
		const order = [ 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ].filter( ( d ) => data.courses.some( ( c ) => c.day === d && ! c.ext ) );
		box.innerHTML = order.map( ( day ) => {
			const courses = data.courses.filter( ( c ) => c.day === day && ! c.ext );
			const venue = courses.length && courses.every( ( c ) => c.venue === courses[ 0 ].venue ) ? courses[ 0 ].venue : '';
			return '<article class="day"><div class="day-head"><h3>' + dayNames[ day ] + '</h3><span class="venue">' + esc( venue ) + '</span></div><ul class="slots">' +
				courses.map( ( c ) => {
					let nextIdx = -1;
					c.dates.forEach( ( x, i ) => { if ( nextIdx < 0 && x.date >= today && ! x.cancel ) nextIdx = i; } );
					const strip = '<ul class="dates" aria-label="Termine">' + c.dates.map( ( x, i ) => {
						let cls = x.date < today ? 'past' : x.cancel ? 'cancel' : x.swap ? 'swap' : ( i === nextIdx ? 'next' : '' );
						if ( x.flag ) cls += ' flag';
						const sub = x.cancel ? 'entfällt' : x.swap ? 'geändert' : ( x.theme || ( i === nextIdx ? ( x.date === today ? 'heute' : 'als Nächstes' ) : '' ) );
						return '<li class="' + cls.trim() + '"' + ( x.flag ? ' title="Datum bitte prüfen"' : '' ) + '>' + dm( x.date ) + ( sub ? '<small>' + esc( sub ) + '</small>' : '' ) + '</li>';
					} ).join( '' ) + '</ul>';
					const series = c.lv !== 'all' && c.lv !== 'gaf';
					const prog = series ? core.progress( c, today ) : { text: '', open: false };
					const room = venue && c.place.indexOf( ' · ' ) > -1 ? c.place.split( ' · ' ).slice( 1 ).join( ' · ' ) : c.place;
					return '<li class="slot' + ( c.starter && prog.open ? ' start' : '' ) + '" data-lv="' + esc( c.lv ) + '">' +
						'<div class="slot-top"><time>' + esc( c.start ) + '–' + esc( c.end ) + '</time><div class="what"><b>' + esc( c.name ) + '</b><span>' + esc( room ) + ( c.who ? ' · ' + esc( c.who ) : '' ) + '</span></div>' + chip( c.lv ) + '</div>' +
						strip + ( prog.text ? '<p class="progress">' + esc( prog.text ) + '</p>' : '' ) + '</li>';
				} ).join( '' ) + '</ul></article>';
		} ).join( '' ) + core.ext( data, today ).map( ( g ) => {
				const t = core.extText( g, today );
				return '<article class="day ext"><div class="day-head"><h3>' + esc( dayNames[ g.day ] || '' ) + ( g.label ? ' · ' + esc( g.label ) : '' ) + '</h3><span class="venue">' + esc( g.place ) + '</span></div>' +
					'<ul class="ext-slots">' + g.items.map( ( i ) => '<li><time>' + esc( i.time ) + '–' + esc( i.end ) + '</time> <b>' + esc( i.name ) + '</b>' + ( i.who ? ' <span>' + esc( i.who ) + '</span>' : '' ) + '</li>' ).join( '' ) + '</ul>' +
					'<p class="ext-foot">' + ( g.note ? esc( g.note ) + ' · ' : '' ) + esc( t.when ) + ' · <a href="' + esc( core.safeUrl( g.url ) ) + '">Zur Anmeldung</a></p></article>';
			} ).join( '' );
		applyDim();
	}

	function applyDim() {
		$$( '[data-fz="days"] .slot' ).forEach( ( s ) => s.classList.toggle( 'dim', ! core.matches( s.getAttribute( 'data-lv' ), state.filter ) ) );
	}

	function renderEvents() {
		const top = $( '[data-fz-slot="top"]' ), below = $( '[data-fz-slot="below"]' );
		const place = core.placement( data, state.today );
		/* In date order within each slot, also after a section moved between them. */
		const order = data.specials.slice().sort( ( a, b ) => ( a.countFrom < b.countFrom ? -1 : a.countFrom > b.countFrom ? 1 : 0 ) ).map( ( s ) => s.id );
		const rank = ( sec ) => order.indexOf( sec.getAttribute( 'data-fz-event' ) );
		/* Only move a section that is not already in place (moving one reloads e.g. a video embedded in it). */
		const placed = new Map();
		Array.from( $$( '[data-fz-event]' ) ).sort( ( a, b ) => rank( a ) - rank( b ) ).forEach( ( sec ) => {
			const where = place[ sec.getAttribute( 'data-fz-event' ) ];
			sec.hidden = ! where;
			const target = where === 'top' ? top : below;
			if ( ! target ) return;
			const prev = placed.get( target );
			const want = prev ? prev.nextElementSibling : target.firstElementChild;
			if ( sec !== want ) target.insertBefore( sec, want );
			placed.set( target, sec );
		} );
		data.specials.forEach( ( s ) => {
			$$( '[data-fz-pill="' + s.id + '"]' ).forEach( ( pill ) => { pill.textContent = core.status( s, state.today, 'section' ); } );
		} );
		/* Programme columns carry a class like "fz-day-2026-11-26" (set in the editor under "Erweitert"). */
		$$( '[class*="fz-day-"]' ).forEach( ( d ) => {
			const m = d.className.match( /fz-day-(\d{4}-\d{2}-\d{2})/ );
			d.classList.toggle( 'is-today', !! m && m[ 1 ] === state.today );
		} );
		$$( '[data-fz-until]' ).forEach( ( el ) => { const u = el.getAttribute( 'data-fz-until' ); el.hidden = !! u && u < state.today; } ); // e.g. ticket buttons
		$$( '[data-fz-end]' ).forEach( ( li ) => { const end = li.getAttribute( 'data-fz-end' ); li.hidden = ! end || end >= state.today; } );
	}

	function renderHero() {
		const next = $( '[data-fz="next-up"]' );
		if ( next ) next.textContent = core.nextUpText( data, state.today );
		const badge = $( '[data-fz="badge"]' );
		if ( badge ) {
			const b = core.badge( data, state.today );
			/* The event's section if this page shows it, otherwise the event's own page. */
			const sec = b.href.charAt( 0 ) === '#' ? document.getElementById( b.href.slice( 1 ) ) : null;
			badge.setAttribute( 'href', b.href.charAt( 0 ) !== '#' || ( sec && ! sec.hidden ) ? b.href : core.safeUrl( b.url ) );
			$( '[data-fz="badge-title"]', badge ).textContent = b.title;
			$( '[data-fz="badge-when"]', badge ).textContent = b.when;
			$( '[data-fz="badge-pill"]', badge ).textContent = b.pill;
		}
		const end = $( '[data-fz="series-end"]' );
		if ( end ) end.hidden = ! core.seriesOver( data, state.today );
	}

	function renderAll() {
		renderEvents();
		renderHero();
		renderAgenda();
		renderWeek();
	}

	/* controls */
	$$( '.fz-schedule .filter button' ).forEach( ( b ) => b.addEventListener( 'click', () => {
		state.filter = b.dataset.f;
		$$( '.fz-schedule .filter button' ).forEach( ( x ) => x.setAttribute( 'aria-pressed', String( x === b ) ) );
		renderAgenda();
		applyDim();
	} ) );
	$$( '.fz-schedule .view button' ).forEach( ( b ) => b.addEventListener( 'click', () => {
		$$( '.fz-schedule .view button' ).forEach( ( x ) => x.setAttribute( 'aria-pressed', String( x === b ) ) );
		$( '[data-fz="view-agenda"]' ).hidden = b.dataset.v !== 'agenda';
		$( '[data-fz="view-week"]' ).hidden = b.dataset.v !== 'week';
	} ) );
	const more = $( '[data-fz="more"]' );
	if ( more ) more.addEventListener( 'click', () => { state.showAll = ! state.showAll; renderAgenda(); } );

	/* demo mode: date simulator and design notes */
	const sim = $( '[data-fz="sim"]' );
	if ( sim ) {
		sim.addEventListener( 'change', () => { state.today = sim.value || realToday; state.showAll = false; renderAll(); } );
		/* Firefox keeps the chosen date on reload: show that date, not today. */
		if ( sim.value ) state.today = sim.value; // the first renderAll() below uses it
	}
	const notes = $( '[data-fz="notes-toggle"]' );
	if ( notes ) notes.addEventListener( 'click', () => {
		const on = document.body.classList.toggle( 'show-notes' );
		notes.setAttribute( 'aria-pressed', String( on ) );
		notes.textContent = on ? 'Design-Notizen ausblenden' : 'Design-Notizen zeigen';
	} );

	renderAll();
} )( typeof window !== 'undefined' ? window : globalThis );

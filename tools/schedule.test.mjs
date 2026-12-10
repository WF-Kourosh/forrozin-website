// Checks the date logic in theme/forrozin/assets/js/schedule.js for the five demo dates.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const src = readFileSync(new URL('../theme/forrozin/assets/js/schedule.js', import.meta.url), 'utf8');
const ctx = {};
runInNewContext(src, ctx);
const { core } = ctx.FZ;

const TUE = ['2026-11-03', '2026-11-10', '2026-11-17', '2026-11-24', '2026-12-01', '2026-12-08', '2026-12-15'];
const THU = ['2026-11-05', '2026-11-12', '2026-11-19', '2026-11-26', '2026-12-03', '2026-12-10', '2026-12-17'];
const WED = ['2026-12-09', '2026-12-16', '2026-12-23', '2027-01-13', '2027-02-10'];
const UNI = { label: 'Unisport', url: 'https://example.org/forro', note: 'für Studierende & Uni-Beschäftigte' };
const mk = (list, extra = {}) => list.map((date) => ({ date, ...(extra[date] || {}) }));

const data = {
  courses: [
    { id: 'm2', day: 'tue', start: '20:00', end: '21:00', name: 'Forró Mittelstufe 2', who: 'mit Marina', place: 'E-Werk', venue: 'E-Werk', lv: '4', dates: mk(TUE) },
    { id: 'b2', day: 'thu', start: '19:00', end: '20:00', name: 'Forró Basics 2', who: 'mit Isa & Fabi', place: 'Tanzhalle · Saal 4', venue: 'Tanzhalle', lv: '2', dates: mk(THU, { '2026-11-19': { cancel: 'nur Basics 1' } }) },
    { id: 'b1', day: 'thu', start: '20:00', end: '21:15', name: 'Forró Basics 1', who: 'mit Isa & Fabi', place: 'Tanzhalle · Saal 1', venue: 'Tanzhalle', lv: '1', starter: true, dates: mk(THU, { '2026-11-26': { swap: 'Pre-Party-Workshop' } }) },
    { id: 'ft', day: 'tue', start: '22:15', end: '24:00', name: 'Freies Tanzen', who: 'offen für alle', place: 'E-Werk', venue: 'E-Werk', lv: 'all', dates: mk(TUE) },
    // Unisport: someone else's courses, shown as one compact line (never as agenda rows)
    { id: 'um', day: 'wed', start: '17:30', end: '19:00', name: 'Unisport Mittelstufe', who: '', place: 'Turnhalle', venue: 'Turnhalle', lv: '3', ext: UNI, dates: mk(WED) },
    { id: 'ua', day: 'wed', start: '19:00', end: '20:30', name: 'Unisport Anfänger:innen', who: '', place: 'Turnhalle', venue: 'Turnhalle', lv: '1', ext: UNI, dates: mk(WED) },
  ],
  specials: [
    { id: 'festival', style: 'festival', title: 'Forrózin Freiburg Festival', when: '27.–29.11.', announce: '2026-10-30', countFrom: '2026-11-27', end: '2026-11-29', soldOut: true,
      // on top for a week after the announcement (ticket sale), then again 7 days before
      top: [{ from: '2026-11-20', to: '2026-11-29', label: '' }, { from: '2026-10-30', to: '2026-11-06', label: 'Ticketverkauf läuft' }],
      entries: [
        { date: '2026-11-26', time: '20:00–01:00', name: 'Festival-Pre-Party', who: '', place: 'Tanzhalle' },
        { date: '2026-11-27', time: '20:00–03:00', name: 'Festival: Freitagsparty', who: '', place: 'Tanzhalle' },
      ] },
    { id: 'xmas', style: 'feier', title: 'Workshop & Weihnachtsfeier', when: 'Di 22.12. · E-Werk', announce: '2026-12-04', countFrom: '2026-12-22', end: '2026-12-22', soldOut: false,
      top: [{ from: '2026-12-15', to: '2026-12-22', label: '' }],
      entries: [
        { date: '2026-12-22', time: '20:00–21:30', name: 'Open-Level-Workshop', who: '', place: 'E-Werk' },
        { date: '2026-12-22', time: 'ab 21:30', name: 'Freies Tanzen & Weihnachtsfeier', who: '', place: 'E-Werk' },
      ] },
  ],
};

test('01.11.: festival just announced, on top; "sold out" wins over its label', () => {
  const t = '2026-11-01';
  assert.deepEqual({ ...core.placement(data, t) }, { festival: 'top', xmas: null });
  assert.equal(core.badge(data, t).pill, 'In 26 Tagen · ausverkauft');
  assert.equal(core.status(data.specials[0], t, 'section'), 'Pässe ausverkauft · In 26 Tagen');
  // not sold out: the label of the extra period shows
  const open = { ...data.specials[0], soldOut: false };
  assert.equal(core.status(open, t, 'section'), 'Ticketverkauf läuft');
  // an extra period set past the end never hides "Vorbei"
  const long = { ...open, top: [{ from: '2026-10-30', to: '2026-12-31', label: 'Ticketverkauf läuft' }] };
  assert.equal(core.status(long, '2026-12-05', 'section'), 'Vorbei');
});

test('12.11.: festival announced but out of focus, below the classes', () => {
  const t = '2026-11-12';
  assert.deepEqual({ ...core.placement(data, t) }, { festival: 'below', xmas: null });
  assert.equal(core.status(data.specials[0], t, 'section'), 'Pässe ausverkauft · In 15 Tagen');
});

test('22.11.: festival promoted above the classes, a week out', () => {
  const t = '2026-11-22';
  assert.deepEqual({ ...core.placement(data, t) }, { festival: 'top', xmas: null });
  assert.equal(core.badge(data, t).pill, 'In 5 Tagen · ausverkauft');
  assert.equal(core.nextUpText(data, t), 'In 2 Tagen 24.11. · 20:00–21:00 Forró Mittelstufe 2 · E-Werk');
  assert.equal(core.seriesOver(data, t), false);
});

test('27.11.: festival running', () => {
  const t = '2026-11-27';
  assert.equal(core.badge(data, t).pill, 'Läuft gerade!');
  assert.equal(core.nextUpText(data, t), 'Heute 27.11. · 20:00–03:00 Festival: Freitagsparty · Tanzhalle');
});

test('09.12.: festival retired, Christmas party announced below the classes', () => {
  const t = '2026-12-09';
  assert.deepEqual({ ...core.placement(data, t) }, { festival: null, xmas: 'below' });
  assert.equal(core.badge(data, t).title, 'Workshop & Weihnachtsfeier');
  assert.equal(core.badge(data, t).pill, 'In 13 Tagen');
  assert.equal(core.nextUpText(data, t), 'Morgen 10.12. · 19:00–20:00 Forró Basics 2 · Tanzhalle · Saal 4');
});

test('22.12.: Christmas party on top, series over', () => {
  const t = '2026-12-22';
  assert.deepEqual({ ...core.placement(data, t) }, { festival: null, xmas: 'top' });
  assert.equal(core.badge(data, t).pill, 'Heute!');
  assert.equal(core.seriesOver(data, t), true);
});

test('01.12.: between two events, the badge shows the running course series', () => {
  const t = '2026-12-01';
  const b = core.badge(data, t);
  assert.equal(b.title, 'Kursreihe läuft');
  assert.match(b.when, /^(Mo|Di|Mi|Do|Fr|Sa|So)( & (Mo|Di|Mi|Do|Fr|Sa|So))* · bis \d\d\.\d\d\.$/);
  assert.equal(b.href, '#kurse');
});

test('before the series starts, the badge says it is coming, not running', () => {
  const t = '2026-10-20';
  const d = { courses: data.courses, specials: [] };
  const b = core.badge(d, t);
  assert.equal(b.title, 'Neue Kursreihe');
  assert.match(b.when, / · ab \d\d\.\d\d\.$/);
});

test('a finished course left published does not make the next series look running', () => {
  const t = '2027-01-05';
  const next = { id: 'n1', day: 'tue', start: '20:00', end: '21:00', name: 'Forró Basics 1', who: '', place: 'E-Werk', venue: 'E-Werk', lv: '1', dates: mk(['2027-01-12', '2027-01-19']) };
  const d = { courses: [data.courses[0], next], specials: [] }; // data.courses[0] ended on 15.12.
  const b = core.badge(d, t);
  assert.equal(b.title, 'Neue Kursreihe');
  assert.equal(b.when, 'Di · ab 12.01.');
});

test('equal start dates or times keep their order', () => {
  const a = { ...data.specials[1], id: 'a', countFrom: '2026-12-22' };
  const z = { ...data.specials[1], id: 'z', countFrom: '2026-12-22' };
  assert.equal(core.badge({ courses: [], specials: [a, z] }, '2026-12-20').href, '#event-a');
  const g = core.ext({ courses: [
    { ...data.courses[4], id: 'x1', name: 'Unisport Erste', start: '18:00' },
    { ...data.courses[4], id: 'x2', name: 'Unisport Zweite', start: '18:00' },
  ] }, '2026-12-01')[0];
  assert.deepEqual([...g.items].map((i) => i.name), ['Erste', 'Zweite']);
});

test('first day after last day by mistake: "Vorbei" once the last day is past', () => {
  const s = { ...data.specials[0], countFrom: '2026-11-29', end: '2026-11-27' };
  assert.equal(core.pill(s, '2026-11-28'), 'Vorbei');
});

test('07.01.: nothing left, clean empty state', () => {
  const t = '2027-01-07';
  assert.deepEqual({ ...core.placement(data, t) }, { festival: null, xmas: null });
  assert.equal(core.badge(data, t).title, 'Neue Kursreihe');
  assert.equal(core.nextUpText(data, t), 'Die nächste Kursreihe wird bald angekündigt');
});

test('cancelled dates are skipped and progress tracks the join window', () => {
  const b2 = data.courses[1];
  assert.equal(core.progress(b2, '2026-11-01').text, 'Startet am 05.11. · erster Termin gratis');
  assert.equal(core.progress(b2, '2026-11-06').open, true);
  assert.equal(core.progress(b2, '2026-12-09').text, 'Termin 5 von 6 · Einstieg wieder mit der nächsten Kursreihe');
  assert.equal(core.matches('2', 'new'), true);
  assert.equal(core.matches('4', 'new'), false);
  assert.equal(core.matches('special', 'exp'), true);
});

test('Unisport: one compact line, never in the agenda or the "next" line', () => {
  const t = '2026-12-10';
  assert.equal(core.entries(data).some((e) => e.name.startsWith('Unisport')), false);
  const [g] = core.ext(data, t);
  assert.deepEqual([...g.items.map((i) => i.time + ' ' + i.name)], ['17:30 Mittelstufe', '19:00 Anfänger:innen']);
  assert.deepEqual({ ...core.extText(g, t) }, { title: 'Mittwochs außerdem: Forró beim Unisport', times: '17:30 Mittelstufe · 19:00 Anfänger:innen', when: 'nächster Termin Mi 16.12., bis 10.02.' });
  assert.equal(core.extText(core.ext(data, '2027-03-01')[0], '2027-03-01').when, 'neue Kurse zum Semesterstart');
});

test('events stay out of the agenda until their announcement date', () => {
  const names = (t) => [...core.entries(data, t)].filter((e) => e.date >= t).map((e) => e.name);
  assert.equal(names('2026-11-22').includes('Freies Tanzen & Weihnachtsfeier'), false); // announced 04.12.
  assert.equal(names('2026-12-04').includes('Freies Tanzen & Weihnachtsfeier'), true);
});

test('links: only http(s), site paths and anchors pass', () => {
  assert.equal(core.safeUrl('https://www.hochschulsport-freiburg.de/x'), 'https://www.hochschulsport-freiburg.de/x');
  assert.equal(core.safeUrl('/events/festival-2026/'), '/events/festival-2026/');
  assert.equal(core.safeUrl('#festival'), '#festival');
  assert.equal(core.safeUrl('javascript:alert(1)'), '#');
  assert.equal(core.safeUrl(' JavaScript:alert(1)'), '#');
  assert.equal(core.safeUrl('data:text/html,x'), '#');
});

test('today is the date in Freiburg, not in the visitor\'s time zone', () => {
  // 23:30 UTC on 9 Dec is already 10 Dec in Freiburg (UTC+1)
  assert.equal(core.berlinToday(new Date('2026-12-09T23:30:00Z')), '2026-12-10');
  assert.equal(core.berlinToday(new Date('2026-12-09T22:30:00Z')), '2026-12-09');
});

test('an event without any dates is never shown', () => {
  const s = { id: 'x', announce: '2026-12-01', countFrom: '', end: '', top: [], entries: [] };
  assert.equal(core.visible(s, '2026-12-09'), false);
  assert.equal(core.promoted(s, '2026-12-09'), false);
});

test('the drop-in Prática does not keep "series over" from showing', () => {
  const gaf = { id: 'g', day: 'thu', start: '21:15', end: '22:15', name: 'Samba de Gafieira Prática', who: '', place: 'Tanzhalle', venue: 'Tanzhalle', lv: 'gaf', dates: mk(['2026-12-31']) };
  const d = { courses: [...data.courses, gaf], specials: data.specials };
  assert.equal(core.seriesOver(d, '2026-12-22'), true);
});

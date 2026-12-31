import assert from 'node:assert/strict'
import test from 'node:test'
import { addressLabel, isMapsLink, mapsEmbedUrl, mapsLink, nominatimUrl, parseMapsLink, parseNominatimList } from '../src/core/geo.js'
import { cellText, importTasks, tableFromRows, wrongList } from '../src/core/importer.js'
import { daysOf, emptyTask, fromNow, intervalOf, missingIn, monthChoices, timeChoices, weekChoices, withDay, withInterval, withPerson } from '../src/core/objekt-zeilen.js'

const TODAY = '2026-12-31' // Donnerstag, KW 53

test('Zeile ausfüllen: Tage antippen, Uhrzeit, fertig erst mit Tagen und Zeiten', () => {
  let t = emptyTask('t1', 'o1', { today: TODAY })
  assert.deepEqual(missingIn(t), ['Tage', 'von', 'bis'])
  t = { ...t, recurrence: withDay(withDay(t.recurrence, 5, true), 1, true) }
  assert.deepEqual(daysOf(t.recurrence), [1, 5])
  assert.deepEqual(missingIn({ ...t, start: '17:30' }), ['bis'])
  assert.deepEqual(missingIn({ ...t, start: '17:30', end: '19:30' }), [])
  assert.deepEqual(daysOf(withDay(t.recurrence, 1, false)), [5])
})

test('Rhythmus wechseln: wöchentlich ↔ monatlich ↔ einmalig, Saison und Ende bleiben', () => {
  const w = { type: 'weekly', weekdays: [3, 5], everyWeeks: 1, anchor: '2026-11-02', months: [4, 5], until: '2027-06-30' }
  assert.deepEqual(withInterval(w, 'w2', TODAY), { ...w, everyWeeks: 2 })
  const m = withInterval(w, 'm3', TODAY)
  assert.deepEqual(m, { type: 'monthly', mode: 'nth', nth: 1, weekday: 3, everyMonths: 3, anchor: '2026-12-01', months: [4, 5], until: '2027-06-30' })
  assert.equal(intervalOf(m), 'm3')
  assert.deepEqual(daysOf(withDay(m, 2, true)), [2], 'monatlich: genau ein Wochentag')
  assert.deepEqual(daysOf(withDay(m, 3, false)), [3], 'der eine Tag lässt sich nicht abwählen')
  assert.deepEqual(withInterval(m, 'w1', TODAY).weekdays, [3])
  assert.deepEqual(withInterval(w, 'once', TODAY), { type: 'once', date: TODAY })
  assert.deepEqual(withInterval({ type: 'once', date: '2027-01-04' }, 'w1', TODAY).weekdays, [1], 'einmalig am Montag → wöchentlich am Montag')
  const fix = { type: 'monthly', mode: 'day', day: 15, everyMonths: 1, anchor: '2026-01-01' }
  assert.deepEqual(withInterval(fix, 'm3', TODAY), { ...fix, everyMonths: 3 }, 'fixer Tag bleibt')
  assert.deepEqual(missingIn({ recurrence: fix, start: '08:00', end: '09:00' }), [])
  assert.deepEqual(missingIn({ recurrence: withInterval(emptyTask('t', 'o', { today: TODAY }).recurrence, 'm1', TODAY), start: '08:00', end: '09:00' }), ['Tage'])
})

test('14-tägig und quartalsweise: welche Woche, welcher Monat', () => {
  const r = { type: 'weekly', weekdays: [1], everyWeeks: 2, anchor: '2026-12-21' }
  assert.deepEqual(weekChoices(r, TODAY).map((x) => [x.value, x.week, x.selected]), [['2026-12-28', 53, false], ['2027-01-04', 1, true]])
  assert.deepEqual(weekChoices({ ...r, everyWeeks: 1 }, TODAY), [])
  const m = monthChoices({ type: 'monthly', everyMonths: 3, anchor: '2026-05-01' }, TODAY)
  assert.deepEqual(m, [{ value: '2026-12-01', selected: false }, { value: '2027-01-01', selected: false }, { value: '2027-02-01', selected: true }])
})

test('Uhrzeiten zur Auswahl: Viertelstunden ab 5 Uhr, krumme Zeit an ihrer Stelle', () => {
  const list = timeChoices('17:20')
  assert.equal(list[0], '05:00')
  assert.equal(list.length, 97)
  assert.deepEqual(list.slice(list.indexOf('17:15'), list.indexOf('17:15') + 3), ['17:15', '17:20', '17:30'])
  assert.equal(timeChoices('17:30').length, 96)
  const night = timeChoices('23:50')
  assert.deepEqual(night.slice(night.indexOf('23:45'), night.indexOf('23:45') + 3), ['23:45', '23:50', '00:00'])
  const early = timeChoices('04:50')
  assert.equal(early.at(-1), '04:50')
})

test('Personen dazu und weg: Zahl wächst mit, offene zweite Person bleibt', () => {
  const t = emptyTask('t', 'o', { today: TODAY })
  const two = withPerson(withPerson(t, 'a', true), 'b', true)
  assert.deepEqual([two.regulars, two.staff], [['a', 'b'], 2])
  assert.deepEqual([withPerson(two, 'a', false).regulars, withPerson(two, 'a', false).staff], [['b'], 1])
  assert.equal(withPerson({ ...t, staff: 3, regulars: ['a'] }, 'a', false).staff, 3)
})

test('Google Maps: Karte und Link aus Koordinaten oder Adresse, Link zurücklesen', () => {
  assert.equal(mapsEmbedUrl({ address: 'Mustergasse 1, 5020 Salzburg' }), 'https://www.google.com/maps?q=Mustergasse%201%2C%205020%20Salzburg&z=18&t=m&hl=de&output=embed')
  assert.match(mapsEmbedUrl({ lat: 47.8, lon: 13.05, address: 'x' }, { satellite: true }), /q=47\.8%2C13\.05&z=18&t=h/)
  assert.equal(mapsEmbedUrl({ address: ' ' }), '')
  assert.equal(mapsLink({ lat: 47.8, lon: 13.05 }), 'https://www.google.com/maps/search/?api=1&query=47.8%2C13.05')
  const link = 'https://www.google.com/maps/place/Mustergasse+1,+5020+Salzburg,+%C3%96sterreich/@47.8001,13.0401,17z/data=!3m1!4b1!4m6!3m5!1s0x0:0x0!8m2!3d47.8112345!4d13.0512345'
  assert.deepEqual(parseMapsLink(link), { lat: 47.811235, lon: 13.051235, address: 'Mustergasse 1, 5020 Salzburg' }, 'Stecknadel vor Bildmitte')
  assert.deepEqual(parseMapsLink('https://www.google.at/maps/@47.8001,13.0401,17z'), { lat: 47.8001, lon: 13.0401, address: '' })
  assert.deepEqual(parseMapsLink('https://maps.google.com/?q=47.8001,13.0401'), { lat: 47.8001, lon: 13.0401, address: '' })
  assert.equal(isMapsLink('https://maps.app.goo.gl/AbC'), true)
  assert.equal(parseMapsLink('https://maps.app.goo.gl/AbC'), null, 'Kurzlink ohne Koordinaten')
  assert.equal(isMapsLink('Googlestraße 3, Wien'), false)
  assert.equal(parseMapsLink('https://example.com/@47.8001,13.0401'), null)
})

test('Adressvorschläge: kurze Anschrift, gleiche nur einmal', () => {
  assert.equal(addressLabel({ road: 'Mustergasse', house_number: '1', postcode: '5020', city: 'Salzburg' }), 'Mustergasse 1, 5020 Salzburg')
  assert.equal(addressLabel({ village: 'Rif', postcode: '5400' }), '5400 Rif')
  const hit = (lat) => ({ lat, lon: '13.05', display_name: 'lang', address: { road: 'Mustergasse', house_number: '1', postcode: '5020', city: 'Salzburg' } })
  assert.deepEqual(parseNominatimList([hit('47.8'), hit('47.81'), { lat: 'x' }]), [{ lat: 47.8, lon: 13.05, label: 'Mustergasse 1, 5020 Salzburg' }])
  assert.match(nominatimUrl('Mustergasse 1', 5), /limit=5&countrycodes=at&addressdetails=1&q=Mustergasse%201$/)
})

test('Excel-Datei: Titelzeilen darüber, Uhrzeit- und Datumszellen, Zeilennummern der Datei', () => {
  assert.equal(cellText(new Date('1899-12-30T17:29:59.999Z')), '17:30')
  assert.equal(cellText(new Date('2026-12-31T00:00:00Z')), '31.12.2026')
  assert.equal(cellText('Zeile 1\nZeile 2'), 'Zeile 1 Zeile 2')
  const time = (h) => new Date(Date.UTC(1899, 11, 30, h))
  const rows = [
    { no: 1, cells: ['Reinigungsplan 2027'] },
    { no: 3, cells: ['Objekt', 'Straße', 'PLZ', 'Ort', 'Tage', 'Von', 'Bis', 'Farbe'] },
    { no: 4, cells: ['Kanzlei Muster', 'Mustergasse 1', 5020, 'Salzburg', 'Mo, Fr', time(17), time(19), 'rot'] },
    { no: 5, cells: ['', '', '', '', '', '', ''] },
    { no: 7, cells: ['Praxis', 'Hauptplatz 2', 5400, 'Hallein', 'irgendwann', time(6), time(8)] },
    { no: 8, cells: ['Wohnanlage', 'Lindenweg 3', 5400, 'Hallein'] },
  ]
  const t = tableFromRows(rows)
  assert.deepEqual(t.lines, [4, 7, 8])
  assert.deepEqual(t.unknown, ['Farbe'])
  const res = importTasks(t.text, [], { lines: t.lines })
  assert.deepEqual(res.items.map((x) => [x.object, x.address, x.task.start, x.task.end]), [['Kanzlei Muster', 'Mustergasse 1, 5020 Salzburg', '17:00', '19:00']])
  assert.deepEqual(res.errors, ['Zeile 7: Tage nicht erkannt („irgendwann“)'])
  assert.deepEqual(res.objects, [{ object: 'Wohnanlage', address: 'Lindenweg 3, 5400 Hallein', region: '' }], 'ohne Zeiten: nur das Objekt')
  assert.equal(tableFromRows([['a', 'b'], ['c', 'd']]), null, 'keine Überschrift')
})

test('Falsche Liste erkannt: Mitarbeiterliste bei den Objekten und umgekehrt', () => {
  assert.equal(wrongList('Name\tPersonalnummer\tWochenstunden\nAna\t1\t40', 'tasks'), true)
  assert.equal(wrongList('Name\tAdresse\nHaus A\tWeg 1', 'tasks'), false)
  assert.equal(wrongList('Objekt\tAdresse\nHaus A\tWeg 1', 'employees'), true)
  assert.equal(wrongList('Name\tHandy\nAna\t0660', 'employees'), false)
})

test('Neuer Einsatz alle paar Monate beginnt nie in der Vergangenheit', () => {
  const r = { type: 'monthly', mode: 'nth', nth: 1, weekday: 3, everyMonths: 3, anchor: '2026-12-28' }
  assert.equal(fromNow(r, '2026-12-31').anchor, '2027-01-01', '1. Mittwoch im Dezember ist vorbei')
  assert.equal(fromNow(r, '2026-12-02').anchor, '2026-12-01', 'heute ist der 1. Mittwoch')
  assert.equal(fromNow({ ...r, nth: -1 }, '2026-12-31').anchor, '2026-12-01', 'letzter im Monat')
  assert.equal(fromNow({ type: 'monthly', mode: 'day', day: 15, everyMonths: 6 }, '2026-12-16').anchor, '2027-01-01')
  const weekly = { type: 'weekly', weekdays: [1], everyWeeks: 1 }
  assert.equal(fromNow(weekly, '2026-12-31'), weekly)
})

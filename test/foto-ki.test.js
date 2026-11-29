// KI-Objektkontrolle per Foto (core/foto-ki.js): Anfrage (ein Foto bzw. vorher/nachher, ohne Namen), Prüfung der Antwort,
// Befund als Text, Schaden erkannt. Alle Daten erfunden.
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { checkFotoKi, findingText, fotoKiRequest, hasDamage } from '../src/core/foto-ki.js'

const photo = (d) => ({ mediaType: 'image/jpeg', data: d })

test('Anfrage: ein Foto bzw. vorher/nachher, Schema, nur Bereich', () => {
  const one = fotoKiRequest({ photos: [photo('AAA')], area: 'Sanitär' })
  assert.equal(one.messages[0].content.filter((c) => c.type === 'image').length, 1)
  assert.match(one.system[0].text, /Objektkontrolle/)
  assert.match(one.messages[0].content.at(-1).text, /Bereich: Sanitär/)
  assert.equal(one.output_config.format.type, 'json_schema')
  const two = fotoKiRequest({ mode: 'vergleich', photos: [photo('V'), photo('N')], area: 'Büro', task: 'Unterhaltsreinigung' })
  assert.deepEqual(two.messages[0].content.map((c) => c.type), ['text', 'image', 'text', 'image', 'text'])
  assert.match(two.system[0].text, /VORHER/)
  assert.equal(fotoKiRequest({ mode: 'vergleich', photos: [photo('X')] }).messages[0].content.filter((c) => c.type === 'image').length, 1, 'ohne zweites Foto: einfache Prüfung')
})

test('Antwort prüfen, Text, Schaden', () => {
  const r = checkFotoKi({ bewertung: 3, befunde: [{ art: 'verschmutzung', ort: 'Waschbecken links', text: 'Kalkflecken am Armaturenfuß', sicher: true }, { art: 'schaden', ort: 'Spiegel', text: 'Sprung in der Ecke', sicher: true }, { art: 'erfunden', ort: '', text: 'x', sicher: true }, { art: 'ordnung', ort: '', text: '', sicher: false }], gereinigt: [], zusammenfassung: 'Insgesamt mittel.', bildqualitaet: '' })
  assert.deepEqual([r.rating, r.findings.length, r.problems], [3, 2, []])
  assert.ok(hasDamage(r))
  assert.equal(findingText(r), 'KI-Befund: Zustand 3 von 5 (mittel).\nVerschmutzung (Waschbecken links): Kalkflecken am Armaturenfuß\nSchaden (Spiegel): Sprung in der Ecke\nInsgesamt mittel.')
  const v = checkFotoKi({ bewertung: 5, befunde: [], gereinigt: ['Boden gewischt', 'Mistkübel geleert'], zusammenfassung: '', bildqualitaet: '' })
  assert.equal(findingText(v, { vergleich: true }), 'KI-Befund (Vorher/Nachher): Zustand 5 von 5 (sehr gut).\nGereinigt: Boden gewischt; Mistkübel geleert.')
  assert.ok(!hasDamage(v))
  assert.match(checkFotoKi({ bewertung: 0, befunde: [], gereinigt: [] }).problems[0], /nichts zu beurteilen/)
  assert.equal(checkFotoKi({ bewertung: 9 }).rating, 0)
})

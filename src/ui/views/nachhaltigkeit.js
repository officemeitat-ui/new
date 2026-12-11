// Nachhaltigkeitsbericht (Betriebsmittel → Nachhaltigkeit, Kürzel nh-): Jahr wählen, Kennzahlen mit Vorjahr (CO₂, Reinigungsmittel,
// Umweltzeichen, km), Reinigungsmittel je Objekt und Artikel, Fahrzeuge mit Antrieb, Werte des Betriebs (Wasser, Strom,
// Heizung, Abfall) eintragen, Artikel mit Umweltzeichen markieren, PDF. Zähler des Betriebs (Wasser, Strom, Gas, Fernwärme)
// mit Ablesungen, Foto und Ablesen per KI; daraus Wasser, Strom und Heizung des Berichts, solange nichts von Hand
// eingetragen ist (core/zaehler.js). Rechenkern: core/nachhaltigkeit.js, PDF: export/nachhaltigkeit-pdf.js. Einstellungen
// in material/material.json → settings.sustainability.

import { kmFromLog } from '../../core/fuhrparkkosten.js'
import { chemicals, FUELS, isChemical, siteFootprint, summary, vehicleCo2 } from '../../core/nachhaltigkeit.js'
import { formatDate, todayISO } from '../../core/dates.js'
import { checkMeterKi, consumption, DEFAULT_INTERVAL, dueMeters, lastReading, METER_KINDS, meterKiRequest, meterKind, meterLabel, meterUnit, monthly, num as meterNum, readingProblems, yearTotals } from '../../core/zaehler.js'
import { sustainabilityDocument, sustainabilityPdfName } from '../../export/nachhaltigkeit-pdf.js'
import { app, canEdit, closeModal, confirmStep, openModal, persist, registerActions, registerModal, registerView, renderModal, renderNow, toast } from '../context.js'
import { openFile, storeFile } from '../files.js'
import { kixBox, kixButton, kixConsent, kixFailed, kixFile, kixSet } from '../kix.js'
import { registerTodo } from '../modals/todo.js'
import { loadLogo, pdfBlob } from '../pdf.js'
import { checked, download, esc, ICON, modalFrame, options, uid, val } from '../shared.js'

const sees = (m) => !app.access || app.access.sees(m)
const editable = () => canEdit('material') && !app.readOnly
const S = () => {
  const m = (app.data.material ||= { articles: [], moves: [], settings: {} })
  m.settings ||= {}
  const s = (m.settings.sustainability ||= {})
  s.eco ||= []
  s.fuel ||= {}
  s.manual ||= {}
  s.meters ||= []
  return s
}
const meterOf = (id) => S().meters.find((m) => m.id === id)
const short = (d) => (d ? formatDate(d, { weekday: false, year: true }) : '')
const objName = (id) => (app.data.objects || []).find((o) => o.id === id)?.name || id
const nf = (v, d = 0) => (v === null || v === undefined ? '–' : Number(v).toLocaleString('de-AT', { maximumFractionDigits: d }))

/** Daten eines Jahres (nur Bereiche, die die Rolle sieht). */
export function yearData(year) {
  const from = `${year}-01-01`
  const to = `${year}-12-31`
  const s = S()
  const mat = sees('material') ? app.data.material || {} : {}
  const chem = sees('material') ? chemicals({ articles: mat.articles || [], moves: mat.moves || [], from, to, eco: s.eco }) : null
  let fleet = null
  if (sees('fahrzeuge')) {
    const vehicles = (app.data.fahrzeuge?.vehicles || []).filter((v) => !v.inactive)
    const trips = app.data.fahrtenbuch || []
    const km = Object.fromEntries(vehicles.map((v) => {
      const t = trips.filter((x) => x.vehicleId === v.id && String(x.date || '').startsWith(String(year)) && !x.dismissed)
      return [v.id, t.length ? t.reduce((sum, x) => sum + (Number(x.km) || 0), 0) : kmFromLog(v, from, to)]
    }))
    fleet = vehicleCo2({ vehicles, km, fuel: s.fuel })
  }
  // Wasser, Strom, Heizung: von Hand eingetragen, sonst aus den Zählerständen
  const man = s.manual[year] || {}
  const meters = yearTotals(s.meters, year)
  const from_ = {}
  const merged = { ...man }
  for (const k of ['water', 'power', 'heat']) {
    if (Number(man[k]) > 0 || !meters[k]) continue
    merged[k] = meters[k].amount
    from_[k] = meters[k]
  }
  const site = { ...siteFootprint(merged), meters: from_ }
  return summary({ chem, fleet, site, employees: (app.data.employees || []).filter((e) => !e.exitDate || e.exitDate >= from).length })
}

function nhView() {
  const year = Number(app.ui.nhYear) || Number(todayISO().slice(0, 4))
  const d = yearData(year)
  const p = yearData(year - 1)
  const ed = editable()
  const pct = (a, b) => (b > 0 ? Math.round(((a - b) / b) * 100) : null)
  const tile = (label, value, ch = null, good = 'down') => `<div class="stat ${ch === null ? '' : (good === 'down' ? ch <= 0 : ch >= 0) ? 'ok' : 'warn'}"><div class="label">${label}</div><div class="value">${value}</div>${ch === null ? '' : `<small class="muted">${ch > 0 ? '+' : ''}${ch} % zum Vorjahr</small>`}</div>`
  const years = [0, 1, 2].map((x) => Number(todayISO().slice(0, 4)) - x)
  const chemRows = (d.chem?.byObject || []).slice(0, 15).map((o) => `<tr><td>${esc(objName(o.objectId))}</td><td class="num">${nf(o.liters, 1)}</td></tr>`).join('')
  const artRows = (d.chem?.byArticle || []).slice(0, 10).map((a) => `<tr><td>${esc(a.name)}${S().eco.includes(a.articleId) ? ' <span class="pill ok">Umweltzeichen</span>' : ''}</td><td class="num">${nf(a.liters, 1)}</td></tr>`).join('')
  const vehRows = (d.fleet?.rows || []).map((r) => `<tr><td>${esc(r.label)}</td><td>${ed ? `<select data-change="nh-fuel" data-id="${esc(r.id)}" aria-label="Antrieb ${esc(r.label)}">${options(Object.entries(FUELS), r.fuel)}</select>` : esc(FUELS[r.fuel])}</td><td class="num">${nf(r.km)}</td><td class="num">${nf(r.co2Kg)}</td></tr>`).join('')
  return `<div class="section-head"><div><h2>Nachhaltigkeit</h2><p>Reinigungsmittel, Fahrten und CO₂ je Jahr mit Vergleich zum Vorjahr – für Kunden, Ausschreibungen und die eigene Steuerung. Schätzung ohne Gewähr.</p></div>
      <div class="actions"><label class="field inline"><span>Jahr</span><select id="nh-year" data-change="nh-year">${options(years.map((y) => [String(y), String(y)]), String(year))}</select></label>${ed ? '<button class="btn" data-action="nh-manual">Werte des Betriebs</button><button class="btn" data-action="nh-eco">Umweltzeichen</button>' : ''}<button class="btn" data-action="nh-pdf">PDF</button></div></div>
    <div class="impact-stats tc-stats">${tile('CO₂ gesamt', `${nf(d.co2Kg / 1000, 1)} t`, pct(d.co2Kg, p.co2Kg))}${d.chem ? tile('Reinigungsmittel', `${nf(d.chem.liters)} l`, pct(d.chem.liters, p.chem?.liters)) : ''}${d.chem ? tile('Umweltzeichen', d.chem.ecoShare === null ? '–' : `${d.chem.ecoShare} %`, null) : ''}${d.fleet ? tile('Gefahrene km', nf(d.fleet.km), pct(d.fleet.km, p.fleet?.km)) : ''}</div>
    ${d.chem?.unknown ? `<p class="note">${d.chem.unknown} Ausgaben ohne Liter- bzw. kg-Angabe (Einheit „Stück“ ohne Gebinde wie „10 l“): in Material & Lager das Gebinde eintragen.</p>` : ''}
    <div class="nh-grid">
      ${d.chem ? `<section class="card"><h3>Reinigungsmittel je Objekt</h3>${chemRows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Objekt</th><th class="num">l bzw. kg</th></tr></thead><tbody>${chemRows}</tbody></table></div>` : '<p class="muted">Keine Ausgaben an Objekte im Jahr.</p>'}</section>
      <section class="card"><h3>Meistverbrauchte Mittel</h3>${artRows ? `<div class="table-wrap"><table class="data"><tbody>${artRows}</tbody></table></div>` : '<p class="muted">–</p>'}${d.chem.hazardShare !== null ? `<p class="muted">${d.chem.hazardShare} % mit Gefahrenkennzeichnung (GHS).</p>` : ''}</section>` : ''}
      ${d.fleet ? `<section class="card"><h3>Fahrzeuge</h3>${vehRows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Fahrzeug</th><th>Antrieb</th><th class="num">km</th><th class="num">CO₂ kg</th></tr></thead><tbody>${vehRows}</tbody></table></div>` : '<p class="muted">Keine Fahrzeuge.</p>'}</section>` : ''}
      <section class="card"><h3>Betrieb ${year}</h3><p>Wasser ${nf(d.site.water, 1)} m³ · Strom ${nf(d.site.power)} kWh · Heizung ${nf(d.site.heat)} kWh · Abfall ${nf(d.site.waste)} kg</p>${siteSource(d.site)}<p class="muted">CO₂ Strom und Heizung: ${nf(d.site.co2Kg)} kg${d.co2PerEmployee !== null ? ` · gesamt je Person ${nf(d.co2PerEmployee)} kg` : ''}</p></section>
    </div>
    ${meterCard(year, ed)}`
}

registerView({
  id: 'nachhaltigkeit',
  order: 112,
  label: 'Nachhaltigkeit',
  group: 'lager',
  section: 'betrieb',
  module: '*',
  noWeek: true,
  available: () => !app.access || app.access.all || ['material', 'fahrzeuge'].some((m) => app.access.sees(m)),
  icon: '<path d="M5 19c0-8 6-13 15-14-1 9-6 15-14 15"/><path d="M5 19c3-4 6-6 10-8"/>',
  text: 'Reinigungsmittel, Fahrten und CO₂ je Jahr',
  render: nhView,
})

const SITE_LABEL = { water: 'Wasser', power: 'Strom', heat: 'Heizung' }
/** Herkunft der Werte des Betriebs: aus Zählerständen (ggf. hochgerechnet). */
function siteSource(site) {
  const parts = Object.entries(site.meters || {}).map(([k, t]) => `${SITE_LABEL[k]}${t.estimated ? ` (hochgerechnet, ${Math.round(t.coverage * 100)} % abgelesen)` : ''}`)
  return parts.length ? `<p class="muted">Aus Zählerständen: ${esc(parts.join(', '))}.</p>` : ''
}

/** Karte „Zähler“: je Zähler letzter Stand, Verbrauch im Jahr, fällig; Ablesen und Anlegen. */
function meterCard(year, ed) {
  const today = todayISO()
  const due = new Set(dueMeters(S().meters, today).map((x) => x.meter.id))
  const list = [...S().meters].sort((a, b) => Number(a.active === false) - Number(b.active === false) || meterLabel(a).localeCompare(meterLabel(b), 'de'))
  const rows = list
    .map((m) => {
      const last = lastReading(m)
      const c = consumption(m, `${year}-01-01`, `${year}-12-31`)
      const unit = meterUnit(m)
      return `<tr class="clickable" data-action="nh-meter-open" data-id="${esc(m.id)}"><td><strong>${esc(meterLabel(m))}</strong>${m.active === false ? ' <span class="pill">außer Betrieb</span>' : due.has(m.id) ? ' <span class="pill warning">ablesen</span>' : ''}${m.number ? `<br><span class="muted">Nr. ${esc(m.number)}</span>` : ''}</td><td>${esc(meterKind(m).label)}</td>
        <td>${last ? `${nf(meterNum(last.value), 3)} ${esc(unit)}<br><span class="muted">${esc(short(last.date))}</span>` : '<span class="muted">noch keine</span>'}</td>
        <td class="num">${c && c.coverage > 0 ? `${nf(c.amount, unit === 'm³' ? 1 : 0)} ${esc(unit)}${c.estimated ? '<br><span class="muted">hochgerechnet</span>' : ''}` : '–'}</td>
        <td>${ed && m.active !== false ? `<button class="btn small" data-action="nh-read-open" data-id="${esc(m.id)}">Ablesen</button>` : ''}</td></tr>`
    })
    .join('')
  return `<section class="card nh-meters"><div class="card-head"><h3>Zähler des Betriebs</h3>${ed ? `<button class="btn small" data-action="nh-meter-open">${ICON.plus} Zähler</button>` : ''}</div>
    ${rows ? `<div class="table-wrap"><table class="data"><thead><tr><th>Zähler</th><th>Art</th><th>Letzter Stand</th><th class="num">Verbrauch ${year}</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>` : `<p class="muted">Wasser-, Strom- und Gaszähler von Büro, Lager oder Werkstatt anlegen und monatlich ablesen (auch per Foto). Dann rechnet die App den Verbrauch je Jahr selbst und trägt ihn hier ein.</p>`}</section>`
}

function meterModal(c, m) {
  const x = m.id ? meterOf(m.id) : null
  if (m.id && !x) return ''
  const v = { ...(x || { kind: 'water', interval: DEFAULT_INTERVAL }), ...(m.preview || {}) }
  const ed = editable()
  const dis = ed ? '' : 'disabled'
  const year = Number(app.ui.nhYear) || Number(todayISO().slice(0, 4))
  const reads = [...(x?.readings || [])].sort((a, b) => (a.date < b.date ? 1 : -1))
  const unit = meterUnit(v)
  const months = x ? monthly(x, year) : []
  const max = Math.max(1, ...months.map((mm) => mm?.amount || 0))
  const MON = ['Jän', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez']
  const bars = months.some(Boolean)
    ? `<h4>Verbrauch je Monat ${year}</h4><div class="fak-bars nh-bars">${months.map((mm, i) => `<div class="fak-bar" title="${MON[i]} ${year}: ${mm ? `${nf(mm.amount, 1)} ${unit}${mm.estimated ? ' (hochgerechnet)' : ''}` : 'keine Ablesung'}"><span class="fak-bar-fill${mm?.estimated ? ' est' : ''}" style="height:${mm ? Math.max(2, Math.round((mm.amount / max) * 100)) : 0}%"></span><small>${MON[i]}</small></div>`).join('')}</div><p class="muted small">Zwischen zwei Ablesungen gleichmäßig verteilt; hell: hochgerechnet.</p>`
    : ''
  const list = reads.length
    ? `<h4>Ablesungen</h4><div class="table-wrap"><table class="data nh-reads"><thead><tr><th>Datum</th><th class="num">Stand</th><th>Vermerk</th><th></th></tr></thead><tbody>${reads
        .map((r) => `<tr><td>${esc(short(r.date))}</td><td class="num">${nf(meterNum(r.value), 3)} ${esc(unit)}${r.swap ? `<br><span class="muted">Zählertausch, alter Zähler ${nf(meterNum(r.old), 3)}</span>` : ''}</td><td>${esc(r.by || '')}${r.ki ? ' <span class="kix-tag">KI</span>' : ''}${r.note ? `<br><span class="muted">${esc(r.note)}</span>` : ''}${r.photo ? ` <button class="link-btn" data-action="nh-read-photo-open" data-id="${esc(x.id)}" data-read="${esc(r.id)}">Foto</button>` : ''}</td><td>${ed ? `<button class="link-btn" data-action="nh-read-del" data-id="${esc(x.id)}" data-read="${esc(r.id)}">${app.ui.confirm === `nh-rdel:${r.id}` ? 'wirklich löschen?' : 'löschen'}</button>` : ''}</td></tr>`)
        .join('')}</tbody></table></div>`
    : x ? '<p class="muted">Noch keine Ablesung.</p>' : ''
  return modalFrame({
    title: x ? meterLabel(x) : 'Zähler anlegen',
    subtitle: x ? `${esc(meterKind(x).label)}${x.number ? ` · Nr. ${esc(x.number)}` : ''}` : 'Wasser, Strom, Gas oder Fernwärme des Betriebs',
    body: `<div class="form-grid">
        <label class="field"><span>Art</span><select id="nh-m-kind" ${dis} data-change="nh-meter-kind">${options(Object.entries(METER_KINDS).map(([k, d]) => [k, `${d.label} (${d.unit})`]), v.kind)}</select></label>
        <label class="field"><span>Bezeichnung</span><input type="text" id="nh-m-label" value="${esc(v.label || '')}" placeholder="z. B. Wasser Büro" maxlength="60" ${dis}></label>
        <label class="field"><span>Zählernummer</span><input type="text" id="nh-m-number" value="${esc(v.number || '')}" maxlength="40" ${dis}></label>
        <label class="field"><span>Erinnern alle … Tage</span><input type="number" id="nh-m-interval" min="7" max="366" value="${esc(String(v.interval || DEFAULT_INTERVAL))}" ${dis}></label>
        ${v.kind === 'gas' ? `<label class="field"><span>kWh je m³ (laut Gasrechnung)</span><input type="text" inputmode="decimal" id="nh-m-factor" value="${esc(String(v.factor || METER_KINDS.gas.factor).replace('.', ','))}" ${dis}></label>` : ''}
        ${x ? `<label class="check"><input type="checkbox" id="nh-m-active" ${x.active !== false ? 'checked' : ''} ${dis}><span>in Betrieb</span></label>` : ''}
      </div>${bars}${list}`,
    foot: `${ed && x ? `<button class="btn danger" data-action="nh-meter-del" data-id="${esc(x.id)}">${app.ui.confirm === `nh-mdel:${x.id}` ? 'Wirklich löschen?' : 'Löschen'}</button>` : '<button class="btn" data-action="close-modal">Schließen</button>'}<div class="actions">${ed && x && x.active !== false ? `<button class="btn" data-action="nh-read-open" data-id="${esc(x.id)}">Ablesen</button>` : ''}${ed ? `<button class="btn primary" data-action="nh-meter-save" data-id="${esc(x?.id || '')}">Speichern</button>` : ''}</div>`,
  })
}
registerModal('nh-meter', meterModal, { module: 'material' })

// Foto der Ablesung bis zum Speichern (nicht im Dialog-Zustand: der bleibt serialisierbar)
let pendingPhoto = null

function readModal(c, m) {
  const x = meterOf(m.id)
  if (!x) return ''
  const d = m.draft
  const unit = meterUnit(x)
  const last = lastReading(x)
  const ki = m.ki
  const probs = readingProblems(x, { ...d, value: meterNum(d.value), old: meterNum(d.old) }, todayISO()).filter(() => d.value !== '')
  return modalFrame({
    title: `Ablesen: ${meterLabel(x)}`,
    subtitle: last ? `Letzter Stand ${esc(String(meterNum(last.value)).replace('.', ','))} ${esc(unit)} am ${esc(short(last.date))}` : 'Erste Ablesung',
    body: `<div class="ek-beleg-bar"><label class="btn">${ICON.camera} Foto vom Zähler<input type="file" id="nh-r-photo" accept="image/*" capture="environment" data-change="nh-read-photo" hidden></label>
        ${kixButton(pendingPhoto ? '<button type="button" class="btn kix-btn" data-action="nh-read-ki">Stand vom Foto lesen (KI)</button>' : '')}
        <span class="muted small">${pendingPhoto ? `Foto bereit: ${esc(pendingPhoto.name || 'foto.jpg')} (wird beim Speichern abgelegt)` : 'Foto als Nachweis, auf Wunsch liest die KI den Stand.'}</span></div>
      ${kixBox('nh-read')}
      ${ki ? `<p class="info-text"><span class="pill info">KI</span> Gelesen: <strong>${ki.value === null ? '–' : esc(String(ki.value).replace('.', ','))} ${esc(unit)}</strong>${ki.number ? `, Zählernummer ${esc(ki.number)}` : ''}${ki.hint ? ` · ${esc(ki.hint)}` : ''}. Bitte mit dem Zähler vergleichen.</p>${ki.problems.length ? `<ul class="ek-problems">${ki.problems.map((t) => `<li class="warn-text">${esc(t)}</li>`).join('')}</ul>` : ''}` : ''}
      <div class="form-grid">
        <label class="field"><span>Datum</span><input type="date" id="nh-r-date" value="${esc(d.date)}" max="${esc(todayISO())}"></label>
        <label class="field${ki ? ' kix-mark' : ''}"><span>Zählerstand (${esc(unit)})</span><input type="text" inputmode="decimal" id="nh-r-value" value="${esc(d.value)}" autocomplete="off"></label>
        <label class="check"><input type="checkbox" id="nh-r-swap" ${d.swap ? 'checked' : ''} data-change="nh-read-redraw"><span>Zählertausch (neuer Zähler)</span></label>
        ${d.swap ? `<label class="field"><span>Endstand des alten Zählers (${esc(unit)})</span><input type="text" inputmode="decimal" id="nh-r-old" value="${esc(d.old || '')}"></label>` : ''}
        <label class="field wide"><span>Vermerk</span><input type="text" id="nh-r-note" value="${esc(d.note || '')}" maxlength="200"></label>
      </div>
      ${probs.length ? `<ul class="ek-problems">${probs.map((p) => `<li class="${p.level === 'error' ? 'err-text' : 'warn-text'}">${esc(p.text)}</li>`).join('')}</ul>` : ''}`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary${app.ui.confirm === `nh-rwarn:${x.id}` ? ' danger confirm' : ''}" data-action="nh-read-save" data-id="${esc(x.id)}">${app.ui.confirm === `nh-rwarn:${x.id}` ? 'Trotzdem speichern?' : 'Speichern'}</button></div>`,
  })
}
registerModal('nh-read', readModal, { module: 'material' })

const readForm = (m) => {
  if (!document.getElementById('nh-r-date')) return m.draft
  Object.assign(m.draft, { date: val('nh-r-date'), value: val('nh-r-value').trim(), swap: checked('nh-r-swap'), old: document.getElementById('nh-r-old') ? val('nh-r-old').trim() : m.draft.old || '', note: val('nh-r-note').trim() })
  return m.draft
}

registerTodo({
  id: 'betriebszaehler',
  module: 'material',
  title: 'Zählerstände des Betriebs',
  compute: (today) => (editable() && app.data.material ? dueMeters(S().meters, today || todayISO()).map((x) => ({ id: `z:${x.meter.id}:${x.last?.date || ''}`, ...x })) : []),
  render: (items) =>
    items
      .map((x) => `<div class="todo-item"><span class="flag">${ICON.camera}</span><div class="todo-text"><strong>Zählerstand ablesen:</strong> ${esc(meterLabel(x.meter))}${x.last ? ` (zuletzt ${esc(short(x.last.date))})` : ' (noch keine Ablesung)'}</div><button class="btn small" data-action="nh-read-open" data-id="${esc(x.meter.id)}">Ablesen</button></div>`)
      .join(''),
})

function manualModal() {
  const year = Number(app.ui.nhYear) || Number(todayISO().slice(0, 4))
  const v = S().manual[year] || {}
  return modalFrame({
    title: `Werte des Betriebs ${year}`,
    body: `<p class="muted">Aus den Jahresabrechnungen von Wasser, Strom, Gas bzw. Fernwärme und Entsorgung (Büro, Lager, Werkstatt). Leer lassen: Wasser, Strom und Heizung kommen dann aus den Zählerständen, soweit abgelesen.</p><div class="form-grid">
      <label class="field"><span>Wasser (m³)</span><input type="text" inputmode="decimal" id="nh-water" value="${esc(String(v.water ?? ''))}"></label>
      <label class="field"><span>Strom (kWh)</span><input type="text" inputmode="decimal" id="nh-power" value="${esc(String(v.power ?? ''))}"></label>
      <label class="field"><span>Heizung (kWh)</span><input type="text" inputmode="decimal" id="nh-heat" value="${esc(String(v.heat ?? ''))}"></label>
      <label class="field"><span>Abfall (kg)</span><input type="text" inputmode="decimal" id="nh-waste" value="${esc(String(v.waste ?? ''))}"></label></div>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="nh-manual-save">Speichern</button></div>`,
  })
}
registerModal('nh-manual', manualModal, { module: 'material' })

function ecoModal() {
  const list = (app.data.material?.articles || []).filter((a) => a.active !== false && isChemical(a)).sort((a, b) => a.name.localeCompare(b.name, 'de'))
  return modalFrame({
    title: 'Mittel mit Umweltzeichen',
    body: `<p class="muted">Anhaken, was ein Umweltzeichen trägt (z. B. Österreichisches Umweltzeichen, EU Ecolabel).</p><ul class="fvt-picks">${list.map((a) => `<li><label class="check"><input type="checkbox" name="nh-eco" value="${esc(a.id)}" ${S().eco.includes(a.id) ? 'checked' : ''}><span>${esc(a.name)}</span></label></li>`).join('') || '<li class="muted">Keine Reinigungsmittel im Lager.</li>'}</ul>`,
    foot: `<button class="btn" data-action="close-modal">Abbrechen</button><div class="actions"><button class="btn primary" data-action="nh-eco-save">Speichern</button></div>`,
  })
}
registerModal('nh-eco', ecoModal, { module: 'material' })

const NO_EDIT = 'Ändern nur mit Recht auf Material & Lager.'
const num = (v) => {
  const n = Number(String(v || '').replace(/\s/g, '').replace(/\.(?=\d{3}(\D|$))/g, '').replace(',', '.'))
  return Number.isFinite(n) && n >= 0 ? n : 0
}

registerActions({
  'nh-year': () => {
    app.ui.nhYear = val('nh-year')
    renderNow()
  },
  'nh-fuel': (el) => {
    if (!editable()) return toast(NO_EDIT)
    S().fuel[el.dataset.id] = el.value
    persist()
    renderNow()
  },
  'nh-manual': () => (editable() ? openModal({ type: 'nh-manual' }) : toast(NO_EDIT)),
  'nh-manual-save': () => {
    if (!editable()) return toast(NO_EDIT)
    const year = Number(app.ui.nhYear) || Number(todayISO().slice(0, 4))
    S().manual[year] = { water: num(val('nh-water')), power: num(val('nh-power')), heat: num(val('nh-heat')), waste: num(val('nh-waste')) }
    persist()
    closeModal()
    toast(`Werte ${year} gespeichert.`)
    renderNow()
  },
  'nh-eco': () => (editable() ? openModal({ type: 'nh-eco' }) : toast(NO_EDIT)),
  'nh-eco-save': () => {
    if (!editable()) return toast(NO_EDIT)
    S().eco = [...document.querySelectorAll('input[name="nh-eco"]:checked')].map((x) => x.value)
    persist()
    closeModal()
    toast(`${S().eco.length} Mittel mit Umweltzeichen.`)
    renderNow()
  },
  // ---------------------------------------------------------------- Zähler
  'nh-meter-open': (el) => openModal({ type: 'nh-meter', id: el.dataset.id || '' }),
  'nh-meter-kind': () => {
    const m = app.ui.modal
    if (m?.type !== 'nh-meter') return
    // Gas: Feld für kWh je m³ ein- bzw. ausblenden, Eingaben behalten
    m.preview = { label: val('nh-m-label'), number: val('nh-m-number'), interval: val('nh-m-interval'), kind: val('nh-m-kind') }
    renderModal()
  },
  'nh-meter-save': (el) => {
    if (!editable()) return toast(NO_EDIT)
    const kind = val('nh-m-kind')
    if (!METER_KINDS[kind]) return
    const fields = {
      kind,
      label: val('nh-m-label').trim().slice(0, 60),
      number: val('nh-m-number').trim().slice(0, 40),
      interval: Math.min(366, Math.max(7, Number(val('nh-m-interval')) || DEFAULT_INTERVAL)),
      ...(kind === 'gas' && document.getElementById('nh-m-factor') ? { factor: meterNum(val('nh-m-factor')) > 0 ? meterNum(val('nh-m-factor')) : METER_KINDS.gas.factor } : {}),
    }
    if (!fields.label && !fields.number) return toast('Bitte eine Bezeichnung oder die Zählernummer eintragen.')
    const x = el.dataset.id ? meterOf(el.dataset.id) : null
    if (x) {
      if (x.kind !== kind && (x.readings || []).length) return toast('Die Art lässt sich nach der ersten Ablesung nicht mehr ändern. Bitte einen neuen Zähler anlegen.')
      Object.assign(x, fields, { active: checked('nh-m-active') })
      if (kind !== 'gas') delete x.factor
    } else S().meters.push({ id: uid('zm'), ...fields, active: true, readings: [], createdAt: new Date().toISOString(), createdBy: app.user?.name || '' })
    persist()
    closeModal()
    toast(x ? 'Zähler gespeichert.' : 'Zähler angelegt. Jetzt den ersten Stand ablesen.')
    renderNow()
  },
  'nh-meter-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    const x = meterOf(el.dataset.id)
    if (!x) return
    if (!confirmStep(`nh-mdel:${x.id}`, renderModal)) return
    S().meters = S().meters.filter((m) => m.id !== x.id)
    persist()
    closeModal()
    toast('Zähler gelöscht (Fotos bleiben im Ordner material/zaehler).')
    renderNow()
  },
  'nh-read-open': (el) => {
    if (!editable()) return toast(NO_EDIT)
    const x = meterOf(el.dataset.id)
    if (!x) return
    pendingPhoto = null
    openModal({ type: 'nh-read', id: x.id, draft: { date: todayISO(), value: '', swap: false, old: '', note: '' } })
  },
  'nh-read-redraw': () => {
    const m = app.ui.modal
    if (m?.type !== 'nh-read') return
    readForm(m)
    renderModal()
  },
  'nh-read-photo': (el) => {
    const m = app.ui.modal
    const file = el.files?.[0]
    if (m?.type !== 'nh-read' || !file) return
    readForm(m)
    pendingPhoto = file
    m.ki = null
    renderModal()
  },
  'nh-read-ki': async (el) => {
    const m = app.ui.modal
    const x = m?.type === 'nh-read' ? meterOf(m.id) : null
    if (!x || !pendingPhoto) return toast('Bitte zuerst ein Foto vom Zähler aufnehmen.')
    readForm(m)
    if (!el?.dataset?.consent && !kixConsent('nh-read', 'Das Foto vom Zähler', { action: 'nh-read-ki' })) return
    kixSet('nh-read', { busy: 'Die KI liest den Zählerstand …' })
    try {
      const photo = await kixFile(pendingPhoto)
      const { kiSend } = await import('../../ai/client.js')
      const { parseKiJson } = await import('../../core/ki-vorschlag.js')
      const raw = await kiSend(meterKiRequest(photo, x), { maxTokens: 800, purpose: 'zaehler' })
      const res = checkMeterKi(parseKiJson(raw, 'Die Antwort der KI zum Zähler'), x, { date: m.draft.date, today: todayISO() })
      if (app.ui.modal !== m) return
      m.ki = res
      if (res.value !== null) m.draft.value = String(res.value).replace('.', ',')
      kixSet('nh-read', res.value === null ? { error: res.problems[0] } : {})
      renderModal()
    } catch (err) {
      if (app.ui.modal === m) kixSet('nh-read', { error: kixFailed(err) })
    }
  },
  'nh-read-save': async (el) => {
    if (!editable()) return toast(NO_EDIT)
    const m = app.ui.modal
    const x = meterOf(el.dataset.id)
    if (m?.type !== 'nh-read' || !x) return
    const d = readForm(m)
    const reading = { date: d.date, value: meterNum(d.value), swap: !!d.swap, ...(d.swap ? { old: meterNum(d.old) } : {}) }
    const probs = readingProblems(x, reading, todayISO())
    const err = probs.find((p) => p.level === 'error')
    if (err) {
      renderModal()
      return toast(err.text)
    }
    if (probs.length && !confirmStep(`nh-rwarn:${x.id}`, renderModal)) return toast(`${probs[0].text} Nochmals klicken speichert trotzdem.`)
    app.ui.confirm = null
    const id = uid('zl')
    const entry = { id, ...reading, by: app.user?.name || '', at: new Date().toISOString(), ...(d.note ? { note: d.note.slice(0, 200) } : {}), ...(m.ki && m.ki.value !== null && meterNum(d.value) === m.ki.value ? { ki: true } : {}) }
    if (pendingPhoto) {
      const ext = /png$/i.test(pendingPhoto.type) ? 'png' : 'jpg'
      const meta = await storeFile(pendingPhoto, `material/zaehler/${x.id}/${d.date}_${id}.${ext}`, { image: true })
      if (meta) entry.photo = meta
    }
    x.readings = [...(x.readings || []), entry]
    pendingPhoto = null
    persist()
    closeModal()
    const c = consumption(x, `${d.date.slice(0, 4)}-01-01`, `${d.date.slice(0, 4)}-12-31`)
    toast(`Zählerstand gespeichert.${c ? ` Verbrauch ${d.date.slice(0, 4)}: ${nf(c.amount, meterUnit(x) === 'm³' ? 1 : 0)} ${meterUnit(x)}${c.estimated ? ' (hochgerechnet)' : ''}.` : ''}`)
    renderNow()
  },
  'nh-read-del': (el) => {
    if (!editable()) return toast(NO_EDIT)
    const x = meterOf(el.dataset.id)
    const r = x?.readings?.find((y) => y.id === el.dataset.read)
    if (!r) return
    if (!confirmStep(`nh-rdel:${r.id}`, renderModal)) return
    x.readings = x.readings.filter((y) => y.id !== r.id)
    persist()
    toast('Ablesung gelöscht.')
    renderModal()
  },
  'nh-read-photo-open': (el) => openFile(meterOf(el.dataset.id)?.readings?.find((y) => y.id === el.dataset.read)?.photo),
  'nh-pdf': async () => {
    const year = Number(app.ui.nhYear) || Number(todayISO().slice(0, 4))
    toast('PDF wird erstellt …')
    const company = app.data.fakturierung?.settings?.sender?.name || app.config.brand?.name || ''
    download(sustainabilityPdfName(year), await pdfBlob(sustainabilityDocument({ year, data: yearData(year), prev: yearData(year - 1), objectName: objName, company, brand: app.config.brand || {}, logo: await loadLogo().catch(() => null) })))
  },
})

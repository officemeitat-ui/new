// Nachhaltigkeitsbericht (Betriebsmittel → Nachhaltigkeit, Kürzel nh-): Jahr wählen, Kennzahlen mit Vorjahr (CO₂, Reinigungsmittel,
// Umweltzeichen, km), Reinigungsmittel je Objekt und Artikel, Fahrzeuge mit Antrieb, Werte des Betriebs (Wasser, Strom,
// Heizung, Abfall) eintragen, Artikel mit Umweltzeichen markieren, PDF. Rechenkern: core/nachhaltigkeit.js, PDF:
// export/nachhaltigkeit-pdf.js. Einstellungen in material/material.json → settings.sustainability.

import { kmFromLog } from '../../core/fuhrparkkosten.js'
import { chemicals, FUELS, isChemical, siteFootprint, summary, vehicleCo2 } from '../../core/nachhaltigkeit.js'
import { todayISO } from '../../core/dates.js'
import { sustainabilityDocument, sustainabilityPdfName } from '../../export/nachhaltigkeit-pdf.js'
import { app, canEdit, closeModal, openModal, persist, registerActions, registerModal, registerView, renderNow, toast } from '../context.js'
import { loadLogo, pdfBlob } from '../pdf.js'
import { download, esc, modalFrame, options, val } from '../shared.js'

const sees = (m) => !app.access || app.access.sees(m)
const editable = () => canEdit('material') && !app.readOnly
const S = () => {
  const m = (app.data.material ||= { articles: [], moves: [], settings: {} })
  m.settings ||= {}
  const s = (m.settings.sustainability ||= {})
  s.eco ||= []
  s.fuel ||= {}
  s.manual ||= {}
  return s
}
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
  const site = siteFootprint(s.manual[year] || {})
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
      <section class="card"><h3>Betrieb ${year}</h3><p>Wasser ${nf(d.site.water)} m³ · Strom ${nf(d.site.power)} kWh · Heizung ${nf(d.site.heat)} kWh · Abfall ${nf(d.site.waste)} kg</p><p class="muted">CO₂ Strom und Heizung: ${nf(d.site.co2Kg)} kg${d.co2PerEmployee !== null ? ` · gesamt je Person ${nf(d.co2PerEmployee)} kg` : ''}</p></section>
    </div>`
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

function manualModal() {
  const year = Number(app.ui.nhYear) || Number(todayISO().slice(0, 4))
  const v = S().manual[year] || {}
  return modalFrame({
    title: `Werte des Betriebs ${year}`,
    body: `<p class="muted">Aus den Jahresabrechnungen von Wasser, Strom, Gas bzw. Fernwärme und Entsorgung (Büro, Lager, Werkstatt).</p><div class="form-grid">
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
  'nh-pdf': async () => {
    const year = Number(app.ui.nhYear) || Number(todayISO().slice(0, 4))
    toast('PDF wird erstellt …')
    const company = app.data.fakturierung?.settings?.sender?.name || app.config.brand?.name || ''
    download(sustainabilityPdfName(year), await pdfBlob(sustainabilityDocument({ year, data: yearData(year), prev: yearData(year - 1), objectName: objName, company, brand: app.config.brand || {}, logo: await loadLogo().catch(() => null) })))
  },
})

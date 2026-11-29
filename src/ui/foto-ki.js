// KI-Fotobefund in Dialogen (Formulare, Schadensfälle; core/foto-ki.js): Knopf „Foto mit KI prüfen“ bzw. „Vorher/Nachher
// vergleichen“, Hinweis vor dem ersten Senden, Ergebnis als Liste, „Befund übernehmen“ (in das Textfeld der Stelle) und bei
// einem sicheren Schaden „Schadensfall anlegen“. Jede Stelle meldet sich mit registerFotoKi(kind, { photos, area, apply })
// an: photos(m) → [Datei-Vermerk] (bei Vergleich vorher, nachher), area(m) → Bereich, apply(m, text, result).

import { checkFotoKi, findingText, FINDING_KINDS, fotoKiRequest, hasDamage, RATING } from '../core/foto-ki.js'
import { app, canEdit, openModal, registerActions, renderModal, toast } from './context.js'
import { fileBlob } from './files.js'
import { kixBox, kixButton, kixConsent, kixFailed, kixFile, kixSet } from './kix.js'
import { esc, ICON } from './shared.js'

const SOURCES = {}
export const registerFotoKi = (kind, src) => (SOURCES[kind] = src)
/** Stelle zu einer Art „frm:feld“ (Name vor dem Doppelpunkt) und der Teil danach (z. B. das Feld). */
const srcOf = (kind) => ({ src: SOURCES[kind] || SOURCES[String(kind).split(':')[0]], sub: String(kind).split(':')[1] || '' })

/** Block im Dialog: Knopf, Box, Ergebnis. vergleich: zwei Fotos (vorher, nachher). */
export function fotoKiBlock(kind, { vergleich = false, label = '' } = {}) {
  const m = app.ui.modal
  const res = m?.fki?.[kind]
  const btn = kixButton(`<button type="button" class="btn small" data-action="fki-run" data-kind="${esc(kind)}" data-v="${vergleich ? '1' : ''}">${ICON.camera} ${esc(label || (vergleich ? 'Vorher/Nachher mit KI vergleichen' : 'Foto mit KI prüfen'))}</button>`)
  const list = res
    ? `<div class="fki-result"><p><span class="pill info">KI</span> <strong>Vorschlag aus dem Foto – bitte selbst prüfen</strong>${res.rating ? ` · Zustand ${res.rating} von 5 (${esc(RATING[res.rating])})` : ''}</p>
      ${res.cleaned.length ? `<p class="muted">Gereinigt: ${esc(res.cleaned.join('; '))}</p>` : ''}
      ${res.findings.length ? `<ul>${res.findings.map((f) => `<li><strong>${esc(FINDING_KINDS[f.kind])}</strong>${f.where ? ` (${esc(f.where)})` : ''}: ${esc(f.text)}${f.sure ? '' : ' <span class="muted">(unsicher)</span>'}</li>`).join('')}</ul>` : '<p class="muted">Keine Befunde.</p>'}
      ${res.summary ? `<p>${esc(res.summary)}</p>` : ''}${res.quality ? `<p class="muted">${esc(res.quality)}</p>` : ''}
      <div class="actions"><button type="button" class="btn small" data-action="fki-take" data-kind="${esc(kind)}">Befund übernehmen</button>${hasDamage(res) && canEdit('schaeden') && !app.readOnly && kind !== 'sch' ? `<button type="button" class="btn small" data-action="fki-damage" data-kind="${esc(kind)}">Schadensfall anlegen</button>` : ''}</div></div>`
    : ''
  return btn || list ? `<div class="fki">${btn}${kixBox(`fki-${kind}`)}${list}</div>` : ''
}

async function run(el) {
  const kind = el.dataset.kind
  const { src, sub } = srcOf(kind)
  const m = app.ui.modal
  if (!src || !m) return
  const vergleich = !!el.dataset.v
  const metas = (src.photos(m, vergleich, sub) || []).filter(Boolean)
  if (!metas.length || (vergleich && metas.length < 2)) return toast(vergleich ? 'Für den Vergleich braucht es zwei Fotos (vorher und nachher).' : 'Bitte zuerst ein Foto aufnehmen.')
  if (!el.dataset.consent && !kixConsent(`fki-${kind}`, vergleich ? 'Die zwei Fotos' : 'Das Foto', { action: 'fki-run', data: { kind, v: el.dataset.v || '', consent: '1' } })) return
  kixSet(`fki-${kind}`, { busy: 'Die KI sieht sich das Foto an …' })
  try {
    const photos = []
    for (const meta of metas.slice(0, 2)) {
      const blob = meta instanceof Blob ? meta : await fileBlob(meta)
      if (!blob) throw new Error('Das Foto ist (noch) nicht lesbar. Bitte erneut aufnehmen.')
      photos.push(await kixFile(new File([blob], meta.name || 'foto.jpg', { type: blob.type || 'image/jpeg' })))
    }
    const { kiSend } = await import('../ai/client.js')
    const { parseKiJson } = await import('../core/ki-vorschlag.js')
    const raw = await kiSend(fotoKiRequest({ mode: vergleich ? 'vergleich' : 'zustand', photos, area: src.area?.(m, sub) || '' }), { maxTokens: 3000 })
    const res = checkFotoKi(parseKiJson(raw, 'Die Antwort der KI zum Foto'))
    if (app.ui.modal !== m) return
    m.fki = { ...(m.fki || {}), [kind]: { ...res, vergleich } }
    kixSet(`fki-${kind}`, res.problems.length && !res.findings.length && !res.rating ? { error: res.problems[0] } : {})
    renderModal()
  } catch (err) {
    if (app.ui.modal === m) kixSet(`fki-${kind}`, { error: kixFailed(err) })
  }
}

registerActions({
  'fki-run': (el) => run(el),
  'fki-take': (el) => {
    const kind = el.dataset.kind
    const m = app.ui.modal
    const res = m?.fki?.[kind]
    const { src, sub } = srcOf(kind)
    if (!res || !src) return
    src.apply(m, findingText(res, { vergleich: res.vergleich }), res, sub)
    toast('Befund übernommen – bitte prüfen und speichern.')
    renderModal()
  },
  'fki-damage': (el) => {
    const kind = el.dataset.kind
    const m = app.ui.modal
    const res = m?.fki?.[kind]
    const { src, sub } = srcOf(kind)
    if (!res || !src) return
    const damage = res.findings.find((f) => f.kind === 'schaden' && f.sure)
    const pre = src.damage?.(m, sub) || {}
    openModal({ type: 'sch-edit', draft: { id: `sch${Date.now().toString(36)}`, no: '', objectId: pre.objectId || '', date: pre.date || new Date().toISOString().slice(0, 10), title: (damage?.text || 'Schaden laut Foto').slice(0, 120), description: findingText(res), cause: 'sonst', employeeIds: [], estimate: '', photos: pre.photos || [], docs: [], status: 'gemeldet', insurance: { insurer: '', policyNo: '', claimNo: '', reportedAt: '', deductible: '', paid: '', paidAt: '' }, costs: [], customerInformedAt: '', measure: '', history: [] } })
  },
})

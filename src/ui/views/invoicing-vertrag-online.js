// Verträge digital (Fakturierung → Verträge → Vertrag, Abschnitt „Fassungen & Unterschrift“, Kürzel fvo-): Fassungen mit
// Vergleich, Vertragsdokument als PDF je Fassung, Online-Unterschrift über den Kundenbereich (kunden.php, wie die
// Online-Annahme der Angebote) und das Abholen der Unterschriften. Dazu „Indexzahlen von Statistik Austria holen“
// (vpi.php) bei den Daueraufträgen. Rechenkern: core/vertrag-online.js, PDF: export/vertrag-pdf.js. Mit invoicing.js geladen.

import { todayISO } from '../../core/dates.js'
import { newOfferId, offerLink } from '../../core/customer-invoices.js'
import { customerName, emptyInvoicing, monthLabel, recipientOf, settingsOf, termsSetup } from '../../core/invoicing.js'
import { newCode, sha256Hex } from '../../core/staffplan.js'
import { addVersion, applySignature, contractSnapshot, lastVersion, newSignatures, parseVpi, signCheck, signPayload, signValidUntil, signatureOf, versionChanges, versionNeeded, versionsOf, vpiChanges } from '../../core/vertrag-online.js'
import { contractDocument, contractPdfName } from '../../export/vertrag-pdf.js'
import { app, canEdit, confirmStep, persist, registerActions, renderModal, renderNow, toast } from '../context.js'
import { openCompose } from '../mailer.js'
import { loadLogo, pdfBlob } from '../pdf.js'
import { download, esc, ICON } from '../shared.js'
import { portalAddress, portalCall, portalOffers, portalReady, signHooks } from './customer-portal.js'
import { contractHooks } from './invoicing-vertraege.js'

const F = () => (app.data.fakturierung ||= emptyInvoicing())
const S = () => settingsOf(F())
const editable = () => canEdit('fakturierung') && !app.readOnly
const by = () => app.user?.name || 'Browser'
const nowIso = () => new Date().toISOString()
const contractOf = (id) => (F().contracts || []).find((c) => c.id === id)
const custOf = (id) => (F().customers || []).find((c) => c.id === id)
const objName = (id) => (app.data.objects || []).find((o) => o.id === id)?.name || id
const when = (iso) => (iso ? new Date(iso).toLocaleString('de-AT', { timeZone: 'Europe/Vienna', day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '')
const offerOf = (c) => (c?.online?.id ? portalOffers().find((o) => o.id === c.online.id) : null)
const linkOf = (c) => {
  const o = offerOf(c)
  return o && !o.revokedAt ? offerLink(portalAddress(), o.token) : ''
}

function replace(next) {
  const list = F().contracts
  const i = list.findIndex((c) => c.id === next.id)
  if (i >= 0) list[i] = next
  return next
}

const snapOf = (c) => contractSnapshot(c, { recurring: F().recurring || [], customerName: customerName(custOf(c.customerId) || {}), objectName: objName })

/** Fassung festhalten, wenn sich die Bedingungen geändert haben; liefert den (neuen) Vertrag. */
function withVersion(c, reason) {
  const r = addVersion(c, snapOf(c), { at: nowIso(), by: by(), reason })
  return r.added ? replace(r.contract) : c
}

// nach dem Speichern im Vertrag: neue Fassung, wenn sich die Bedingungen geändert haben (ab der ersten Fassung)
contractHooks.saved = (saved) => {
  const r = addVersion(saved, snapOf(saved), { at: nowIso(), by: by(), reason: versionsOf(saved).length ? 'geändert' : 'angelegt' })
  return r.added ? r.contract : null
}

async function pdfOf(c, version) {
  const cu = custOf(c.customerId) || {}
  const s = S()
  const sender = s.sender || {}
  const threshold = (F().recurring || []).find((r) => r.contractId === c.id && r.index?.active)?.index?.threshold ?? 3
  return pdfBlob(
    contractDocument({
      contract: c,
      version,
      customer: recipientOf(cu),
      company: { name: sender.name, address: sender.address, uid: sender.uid },
      paymentDays: termsSetup(cu, F().paymentTerms, s).days || 14,
      indexName: s.indexName || 'VPI 2020',
      threshold,
      brand: app.config.brand || {},
      logo: await loadLogo().catch(() => null),
    }),
  )
}

async function sha256Blob(blob) {
  const buf = await crypto.subtle.digest('SHA-256', await blob.arrayBuffer())
  return [...new Uint8Array(buf)].map((b) => b.toString(16).padStart(2, '0')).join('')
}

// ---------------------------------------------------------------- Abschnitt im Vertrag

contractHooks.section = (x) => {
  const c = contractOf(x.id) || x
  const ed = editable()
  const versions = versionsOf(c)
  const changed = !versions.length || versionNeeded(c, snapOf(c))
  const open = app.ui.fvoOpen
  const rows = versions
    .slice()
    .reverse()
    .map((v, i, arr) => {
      const prev = versions.find((p) => p.v === v.v - 1)
      const diff = prev ? versionChanges(prev.data, v.data) : []
      const sig = v.signed
      return `<tr><td><strong>Fassung ${v.v}</strong>${i === 0 ? ' <span class="pill">aktuell</span>' : ''}<br><span class="muted">${esc(when(v.at))}${v.by ? ` · ${esc(v.by)}` : ''}${v.reason ? ` · ${esc(v.reason)}` : ''}</span>
          ${diff.length ? `<details ${open === v.v ? 'open' : ''}><summary>${diff.length} ${diff.length === 1 ? 'Änderung' : 'Änderungen'} zu Fassung ${prev.v}</summary><ul class="fvo-diff">${diff.map((d) => `<li>${esc(d.label)}: <span class="muted">${esc(d.from)}</span> → ${esc(d.to)}</li>`).join('')}</ul></details>` : ''}</td>
        <td>${sig ? `<span class="pill ok">unterschrieben</span><br><span class="muted">${esc(sig.name)}${sig.role ? `, ${esc(sig.role)}` : ''} · ${esc(when(sig.at))}${sig.signature ? ' · mit Unterschrift' : ''}${sig.pdfOk === false ? ' · PDF-Prüfsumme weicht ab' : ''}</span>` : c.online?.v === v.v && !c.online.revokedAt ? '<span class="pill warning">zur Unterschrift online</span>' : '<span class="muted">–</span>'}</td>
        <td class="actions-cell"><button class="btn small" data-action="fvo-pdf" data-id="${esc(c.id)}" data-v="${v.v}">${ICON.download} PDF</button></td></tr>`
    })
    .join('')
  const link = linkOf(c)
  const cu = custOf(c.customerId)
  const chk = signCheck(c, { today: todayISO(), version: lastVersion(c) })
  const online = c.online && !c.online.revokedAt
  const signedNow = lastVersion(c)?.signed
  const actions = ed
    ? [
        changed ? `<button class="btn small" data-action="fvo-version" data-id="${esc(c.id)}">Fassung festhalten</button>` : '',
        !online && !signedNow ? `<button class="btn small primary" data-action="fvo-sign" data-id="${esc(c.id)}">Online unterschreiben lassen</button>` : '',
        online ? `<button class="btn small" data-action="fvo-copy" data-id="${esc(c.id)}">Link kopieren</button><button class="btn small" data-action="fvo-mail" data-id="${esc(c.id)}">Per E-Mail senden</button><button class="btn small" data-action="fvo-check" data-id="${esc(c.id)}">Unterschrift abholen</button><button class="btn small ghost" data-action="fvo-revoke" data-id="${esc(c.id)}">${app.ui.confirm === `fvo-revoke:${c.id}` ? 'Wirklich zurückziehen?' : 'Zurückziehen'}</button>` : '',
      ].join('')
    : ''
  return `<h3>Fassungen & Unterschrift</h3>
    <p class="muted">Jede Änderung der Bedingungen (Laufzeit, Fristen, Klausel, Leistung, Positionen) ist eine eigene Fassung. Unterschrieben wird immer eine bestimmte Fassung – online im Kundenbereich (Name, Funktion, Unterschrift mit Finger oder Maus) oder auf Papier.</p>
    ${rows ? `<div class="table-wrap"><table class="data fvo-table"><thead><tr><th>Fassung</th><th>Unterschrift</th><th></th></tr></thead><tbody>${rows}</tbody></table></div>` : '<p class="muted">Noch keine Fassung.</p>'}
    ${changed && versions.length ? '<p class="note">Die Bedingungen haben sich seit der letzten Fassung geändert.</p>' : ''}
    ${online ? `<p class="note">Fassung ${c.online.v} liegt zur Unterschrift bereit (bis ${esc(c.online.validUntil?.split('-').reverse().join('.') || '')}).${link ? ` Link: <code class="fvo-link">${esc(link)}</code>` : ''}</p>` : ''}
    ${!online && !signedNow && !chk.ok && ed && versions.length ? `<p class="muted">${esc(chk.reason)}</p>` : ''}
    ${cu?.consumer ? '<p class="muted">Verbraucher: Online-Unterschrift wird nicht angeboten (Rücktrittsrecht, FAGG); bitte auf Papier.</p>' : ''}
    ${actions ? `<div class="filters">${actions}</div>` : ''}`
}

// ---------------------------------------------------------------- Unterschriften abholen (customer-portal.js → syncAcceptances)

signHooks.take = async (annahmen) => {
  const contracts = F().contracts || []
  const taken = []
  for (const { contract, entry } of newSignatures(annahmen, contracts)) {
    const sig = signatureOf(entry, contract)
    const next = applySignature(contract, sig)
    if (next !== contract) {
      replace(next)
      taken.push(next)
    }
  }
  if (taken.length) {
    persist()
    await app.service?.flush?.()
    toast(taken.length === 1 ? `Vertrag ${taken[0].no || taken[0].title} wurde online unterschrieben (${taken[0].signed.name}).` : `${taken.length} Verträge wurden online unterschrieben.`)
    if (app.ui.modal?.type === 'fvt-edit') renderModal()
    else if (app.ui.view === 'fakturierung') renderNow()
  }
  const signedIds = new Set(contracts.filter((c) => c.online?.id && versionsOf(c).some((v) => v.v === c.online.v && v.signed)).map((c) => c.online.id))
  for (const c of taken) if (c.online?.id) signedIds.add(c.online.id)
  return { taken, done: [...signedIds] }
}

// ---------------------------------------------------------------- Aktionen

const NO_EDIT = 'Ändern nur mit Recht zum Bearbeiten der Fakturierung.'

registerActions({
  'fvo-version': (el) => {
    if (!editable()) return toast(NO_EDIT)
    const c = contractOf(el.dataset.id)
    if (!c) return
    const n = versionsOf(c).length
    const next = withVersion(c, 'festgehalten')
    persist()
    toast(versionsOf(next).length > n ? `Fassung ${lastVersion(next).v} festgehalten.` : 'Keine Änderung seit der letzten Fassung.')
    renderModal()
  },
  'fvo-pdf': async (el) => {
    const c = contractOf(el.dataset.id)
    const v = versionsOf(c).find((x) => x.v === Number(el.dataset.v))
    if (!c || !v) return
    toast('PDF wird erstellt …')
    download(contractPdfName(c, v), await pdfOf(c, v))
  },
  'fvo-sign': async (el) => {
    if (!editable()) return toast(NO_EDIT)
    let c = contractOf(el.dataset.id)
    if (!c) return
    if (!portalReady()) return toast('Zuerst den Kundenbereich einrichten: „Objektservice → Kundenbereich → Einstellungen“.')
    if (custOf(c.customerId)?.consumer) return toast('Der Kunde ist Verbraucher: bitte auf Papier unterschreiben lassen (Rücktrittsrecht, FAGG).')
    c = withVersion(c, 'zur Unterschrift')
    const version = lastVersion(c)
    const chk = signCheck(c, { today: todayISO(), version })
    if (!chk.ok) return toast(chk.reason)
    toast('Vertrag wird übertragen …')
    try {
      const blob = await pdfOf(c, version)
      const sha = await sha256Blob(blob)
      let o = offerOf(c)
      if (o && (o.revokedAt || o.v !== version.v)) o = null
      if (!o) {
        o = { id: newOfferId(), contractId: c.id, v: version.v, number: c.no || '', token: newCode(), createdAt: nowIso(), createdBy: by() }
        portalOffers().push(o)
      }
      const validUntil = signValidUntil(todayISO())
      const res = await portalCall('angebot', { body: signPayload({ contract: c, version, id: o.id, hash: await sha256Hex(o.token), sig: sha.slice(0, 32), customerName: customerName(custOf(c.customerId) || {}), validUntil, fileName: contractPdfName(c, version) }) })
      if (res.pdf) {
        const up = await portalCall('angebot-datei', { raw: blob, query: `&angebot=${encodeURIComponent(o.id)}` })
        if (up.sha256 !== sha) throw new Error('Das PDF kam am Webspace verändert an. Bitte noch einmal übertragen.')
      }
      const now = nowIso()
      Object.assign(o, { publishedAt: now, validUntil, error: '' })
      c = replace({ ...contractOf(c.id), online: { id: o.id, v: version.v, publishedAt: now, publishedBy: by(), validUntil, pdfSha256: sha }, history: [...(contractOf(c.id).history || []), { at: now, by: by(), text: `Fassung ${version.v} zur Online-Unterschrift übertragen (bis ${validUntil})` }] })
      persist()
      toast(`Fassung ${version.v} liegt im Kundenbereich zur Unterschrift bereit. Link kopieren oder per E-Mail senden.`)
      renderModal()
    } catch (err) {
      persist()
      toast(`Übertragen ging nicht: ${err.message || err}`)
      renderModal()
    }
  },
  'fvo-copy': async (el) => {
    const link = linkOf(contractOf(el.dataset.id))
    if (!link) return
    try {
      await navigator.clipboard.writeText(link)
      toast('Link kopiert.')
    } catch {
      toast(`Link: ${link}`)
    }
  },
  'fvo-mail': (el) => {
    const c = contractOf(el.dataset.id)
    const link = linkOf(c)
    if (!c || !link) return
    const to = c.contact?.email || custOf(c.customerId)?.email || ''
    const sender = S().sender?.name || ''
    openCompose({ to, subject: `Vertrag ${c.no || c.title || ''} zur Unterschrift`.trim(), body: `Guten Tag${c.contact?.name ? ` ${c.contact.name}` : ''},\n\nanbei der Link zu unserem Vertrag „${c.title || 'Reinigungsvertrag'}“ (Fassung ${c.online.v}). Sie können ihn dort ansehen, als PDF speichern und online unterschreiben:\n\n${link}\n\nDer Link gilt bis ${c.online.validUntil.split('-').reverse().join('.')}.\n\nFreundliche Grüße\n${app.user?.name || ''}${sender ? `\n${sender}` : ''}` })
  },
  'fvo-check': async () => {
    const { syncAcceptances } = await import('./customer-portal.js')
    const n = await syncAcceptances({ force: true }).catch(() => 0)
    if (!n && app.ui.modal?.type === 'fvt-edit') toast('Noch keine neue Unterschrift.')
  },
  'fvo-revoke': async (el) => {
    if (!editable()) return toast(NO_EDIT)
    const c = contractOf(el.dataset.id)
    if (!c?.online || !confirmStep(`fvo-revoke:${c.id}`, renderModal)) return
    try {
      const r = await portalCall('angebot-entfernen', { body: { ids: [c.online.id] } })
      if ((r.behalten || []).includes(c.online.id)) {
        const { syncAcceptances } = await import('./customer-portal.js')
        await syncAcceptances({ force: true })
        return toast('Der Vertrag wurde inzwischen unterschrieben: die Unterschrift ist übernommen.')
      }
      const now = nowIso()
      const o = offerOf(c)
      if (o) Object.assign(o, { revokedAt: now, removedAt: now })
      replace({ ...c, online: { ...c.online, revokedAt: now }, history: [...(c.history || []), { at: now, by: by(), text: `Online-Unterschrift zu Fassung ${c.online.v} zurückgezogen` }] })
      persist()
      toast('Link zurückgezogen.')
      renderModal()
    } catch (err) {
      toast(`Zurückziehen ging nicht: ${err.message || err}`)
    }
  },
  // Indexzahlen (VPI) von Statistik Austria über vpi.php (Fakturierung → Daueraufträge → Indexzahlen)
  'fvo-vpi': async () => {
    if (!editable()) return toast(NO_EDIT)
    toast('Indexzahlen werden geholt …')
    try {
      const r = await fetch('vpi.php', { cache: 'no-store' })
      const j = await r.json().catch(() => ({}))
      if (!r.ok || !j.csv) throw new Error(j.fehler || `Fehler ${r.status}`)
      applyVpi(j.csv, j.alt ? ' (letzter gespeicherter Stand)' : '')
    } catch (err) {
      toast(`Indexzahlen holen ging nicht: ${err.message || err}. Alternativ die CSV-Datei von Statistik Austria einlesen oder den Wert von Hand eintragen.`)
    }
  },
  'fvo-vpi-file': async (el) => {
    if (!editable()) return toast(NO_EDIT)
    const file = el.files?.[0]
    if (!file) return
    applyVpi(await file.text(), '')
    el.value = ''
  },
})

/** Neue Indexzahlen übernehmen (nur fehlende; geänderte, z. B. von vorläufig auf endgültig, mit Hinweis). */
function applyVpi(text, note) {
  const p = parseVpi(text)
  if (!p.count) return toast('In der Datei stehen keine Indexzahlen (erwartet: Monat und Wert, z. B. die Open-Data-Datei des VPI 2020).')
  const d = F()
  d.indexValues ||= {}
  const ch = vpiChanges(d.indexValues, p.values)
  const add = Object.entries(ch.add).sort((a, b) => a[0].localeCompare(b[0]))
  for (const [ym, v] of add) d.indexValues[ym] = v
  for (const c of ch.changed) d.indexValues[c.ym] = c.to
  if (!add.length && !ch.changed.length) return toast(`Alle ${p.count} Indexzahlen sind schon eingetragen${note}.`)
  persist()
  const last = add.at(-1)
  toast(`${add.length} neue Indexzahl${add.length === 1 ? '' : 'en'}${last ? ` bis ${monthLabel(last[0])} (${String(last[1]).replace('.', ',')})` : ''}${ch.changed.length ? `, ${ch.changed.length} geändert (${ch.changed.map((c) => monthLabel(c.ym)).join(', ')})` : ''}${note}.`)
  renderNow()
}

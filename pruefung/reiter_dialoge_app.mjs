// Alle Bereiche durchspielen (Browser-Modus mit Beispieldaten): in jeder Ansicht jeden Reiter (auch die in Gruppen
// und Unterreiter eine Ebene tiefer) und jeden Knopf zum Anlegen („Neu …“, „Anlegen“, „Hinzufügen“, „Erfassen“) einmal
// auslösen, im Dialog den Hauptknopf ohne Eingaben drücken (Hinweis statt Ausnahme) und wieder schließen. Je Schritt: keine Ausnahme, keine Fehlermeldung in der Konsole,
// kein „undefined“, „NaN“ oder „[object Object]“ im Text. Am Handy (390 px) zusätzlich je Reiter kein Querscrollen.
// Port 19921.
import { chromium, check, finish, note, openApp, startServer, wait } from './ablauf-lib.mjs'

const PORT = 19921
const server = startServer(PORT)
await wait(800)
const browser = await chromium.launch()
const errors = []
const BAD_TEXT = /\bundefined\b|\bNaN\b|\[object Object\]/
// nichts auslösen, was Dateien erzeugt, sendet, löscht oder die App verlässt
const SKIP_ACTION = /(del|delete|remove|send|mail|export|download|pdf|csv|xlsx|print|reset|logout|reload|import|imp-|upload|restore|zip|share|copy|webhook|ki-|ai-|scan|watch|repair|run$|start$|test$|neu-los|sich-|wzp-all|wzp-repair|photo|foto|camera|file)/i
// Knöpfe zum Anlegen: Plus-Symbol oder ein Wort wie „neu“, „anlegen“, „erfassen“ (nicht „neu laden“, „neu berechnen“ …)
const NEW_LABEL = /(^|\s)(\+|Neu|Neue|Neuer|Neues|anlegen|Anlegen|hinzufügen|Hinzufügen|erfassen|Erfassen|eintragen|Eintragen)(\s|$)/
const NOT_NEW = /neu (laden|berechnen|ermitteln|beginnen|anmelden|prüfen|lesen|einlesen|planen|verteilen|vorschlagen|nummerieren)/i

/** Reiter in main: [{ action, data }] (Knöpfe in .seg/.tabs/role=tab, Einträge in Reiter-Gruppen). */
const tabsOf = (A) =>
  A.state(() => {
    const out = []
    const seen = new Set()
    for (const el of document.querySelectorAll('main .seg [data-action], main .tabs [data-action], main [role="tab"][data-action], main .tab-group [data-action]')) {
      if (el.closest('#modal-root') || el.disabled) continue
      const data = { ...el.dataset }
      delete data.action
      const key = `${el.dataset.action}|${JSON.stringify(data)}`
      if (seen.has(key)) continue
      seen.add(key)
      out.push({ action: el.dataset.action, data, label: (el.innerText || el.textContent || '').trim().slice(0, 40) })
    }
    return out
  })

/** Knöpfe zum Anlegen in main. */
const newButtonsOf = (A) =>
  A.state(([src, notSrc]) => {
    const re = new RegExp(src)
    const not = new RegExp(notSrc, 'i')
    const out = []
    const seen = new Set()
    for (const el of document.querySelectorAll('main button[data-action], main [role="menuitem"][data-action]')) {
      if (el.disabled || el.closest('#modal-root')) continue
      const label = (el.innerText || el.textContent || '').replace(/\s+/g, ' ').trim()
      const plus = [...el.querySelectorAll('svg path')].some((p) => p.getAttribute('d') === 'M8 3v10M3 8h10')
      if (!(plus || re.test(label)) || not.test(label)) continue
      const data = { ...el.dataset }
      delete data.action
      const key = `${el.dataset.action}|${JSON.stringify(data)}`
      if (seen.has(key)) continue
      seen.add(key)
      out.push({ action: el.dataset.action, data, label: label.slice(0, 40) })
    }
    return out
  }, [NEW_LABEL.source, NOT_NEW.source])

async function settle(A) {
  let t = ''
  await A.waitFor(async () => {
    const now = await A.text('main')
    const same = now === t && !/wird geladen/i.test(now)
    t = now
    return same
  }, 4000, 200)
  return t
}

try {
  for (const mobile of [false, true]) {
    const where = mobile ? 'Handy' : 'PC'
    const A = await openApp(browser, PORT, { errors, mobile })
    await A.closeModals()
    const views = await A.state(async () => (await import('/src/ui/context.js')).visibleViews().map((v) => ({ id: v.id, label: v.label || v.id })))
    const bad = []
    let nTabs = 0
    let nNew = 0
    let nSave = 0
    const t0 = Date.now()
    for (const v of views) {
      const problem = async (what, before) => {
        const main = await A.text('main')
        const modal = await A.text('#modal-root')
        const p = []
        if (BAD_TEXT.test(main)) p.push(`Text: ${(main.match(/.{0,30}(\bundefined\b|\bNaN\b|\[object Object\]).{0,30}/) || [''])[0]}`)
        if (BAD_TEXT.test(modal)) p.push(`Dialog: ${(modal.match(/.{0,30}(\bundefined\b|\bNaN\b|\[object Object\]).{0,30}/) || [''])[0]}`)
        if (errors.length > before) p.push(`Fehler: ${errors.slice(before).join(' | ').slice(0, 220)}`)
        if (mobile) {
          const over = await A.state(() => document.documentElement.scrollWidth - window.innerWidth)
          if (over > 1) p.push(`Querscrollen ${over} px`)
        }
        if (p.length) bad.push(`${v.label} (${v.id}) → ${what}: ${p.join('; ')}`)
      }
      await A.view(v.id)
      await settle(A)
      if (await A.state(() => !!document.querySelector('main .tool-slot, main iframe'))) continue // Werkzeuge im eigenen Fenster
      // Reiter (eine Ebene Unterreiter)
      const done = new Set()
      const queue = (await tabsOf(A)).map((t) => ({ ...t, depth: 0 }))
      let guard = 0
      while (queue.length && guard++ < 40) {
        const t = queue.shift()
        const key = `${t.action}|${JSON.stringify(t.data)}`
        if (done.has(key) || SKIP_ACTION.test(t.action)) continue
        done.add(key)
        const before = errors.length
        await A.act(t.action, t.data)
        await settle(A)
        nTabs++
        await problem(`Reiter „${t.label}“`, before)
        if (await A.state(() => !!document.querySelector('#modal-root .modal'))) await A.closeModals()
        if (t.depth < 1) for (const n of await tabsOf(A)) if (!done.has(`${n.action}|${JSON.stringify(n.data)}`)) queue.push({ ...n, depth: t.depth + 1 })
      }
      // Anlegen-Dialoge (nur am PC; am Handy dieselben Dialoge)
      if (!mobile) {
        await A.view(v.id)
        await settle(A)
        for (const b of await newButtonsOf(A)) {
          if (SKIP_ACTION.test(b.action)) continue
          const before = errors.length
          await A.act(b.action, b.data)
          await settle(A)
          nNew++
          await problem(`Anlegen „${b.label}“`, before)
          // im Dialog den Hauptknopf ohne Eingaben drücken: Hinweis statt Ausnahme
          const primary = await A.state(() => {
            const el = document.querySelector('#modal-root .modal .btn.primary[data-action]:not([disabled])')
            if (!el) return null
            const data = { ...el.dataset }
            delete data.action
            return { action: el.dataset.action, data, label: (el.innerText || '').trim().slice(0, 30) }
          })
          if (primary && !SKIP_ACTION.test(primary.action)) {
            const b2 = errors.length
            await A.act(primary.action, primary.data)
            await settle(A)
            nSave++
            await problem(`Anlegen „${b.label}“ → leer „${primary.label}“`, b2)
          }
          await A.closeModals()
          if ((await A.state(() => (window.location.hash || '').slice(1))) !== v.id) {
            await A.view(v.id)
            await settle(A)
          }
        }
      }
    }
    note(`${where}: ${views.length} Ansichten, ${nTabs} Reiter${mobile ? '' : `, ${nNew} Anlegen-Knöpfe, ${nSave} leer gespeichert`} in ${Math.round((Date.now() - t0) / 1000)} s`)
    check(`${where}: alle Reiter${mobile ? ' ohne Querscrollen' : ' und Anlegen-Dialoge'} ohne Fehler`, !bad.length, bad.join(' ‖ ').slice(0, 3000))
    if (bad.length) for (const b of bad) note(b)
    await A.ctx.close()
  }
} catch (err) {
  check('Ablauf ohne Ausnahme', false, String(err?.stack || err).slice(0, 900))
}
errors.length = 0 // je Schritt schon gewertet
await finish(browser, [server], errors)

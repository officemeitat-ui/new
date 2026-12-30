// Startwache: Bleibt die App beim Ladebildschirm (Logo) stehen, sagt diese kleine Datei nach kurzer Zeit warum und
// bietet „Neu laden“ an. Häufigster Grund: Beim Hochladen fehlt der Unterordner app/ (Code und Design der App).
// Sie liegt deshalb neben index.html und nicht in app/. Sie liest keine Daten und sendet nichts.
// Die App setzt globalThis.cleanosStartet, sobald ihr Code läuft (src/ui/app.js).
;(() => {
  if (window.self !== window.top) return // unsichtbares Fenster der Microsoft-Anmeldung
  const fehler = []
  addEventListener('error', (e) => {
    if (e.message && fehler.length < 3) fehler.push(String(e.message))
  })

  // eigene Dateien der Seite (Design und Code), ohne Schriften von außen
  const eigene = () =>
    [...document.querySelectorAll('link[rel="stylesheet"][href], script[src]')]
      .map((el) => el.getAttribute('href') || el.getAttribute('src'))
      .filter((u) => u && !/^([a-z]+:)?\/\//i.test(u) && !/startwache\.js$/.test(u))

  async function fehlend() {
    const out = []
    for (const u of eigene()) {
      try {
        const r = await fetch(u, { method: 'HEAD', cache: 'no-store' })
        if (!r.ok) out.push(`${u} (${r.status === 404 ? 'nicht gefunden' : `Fehler ${r.status}`})`)
      } catch {
        out.push(`${u} (keine Verbindung)`)
      }
    }
    return out
  }

  async function leeren() {
    // nur die gespeicherten App-Dateien (Service Worker), keine Daten und keine ungespeicherten Änderungen
    try {
      for (const reg of (await navigator.serviceWorker?.getRegistrations?.()) || []) await reg.unregister()
    } catch {}
    try {
      for (const key of await caches.keys()) if (key.startsWith('dienstplan-')) await caches.delete(key)
    } catch {}
    location.reload()
  }

  function knopf(text, onClick, primary) {
    const b = document.createElement('button')
    b.type = 'button'
    b.textContent = text
    b.style.cssText = `font:600 15px/1.2 system-ui,sans-serif;padding:10px 16px;border-radius:8px;cursor:pointer;margin:12px 8px 0 0;border:1px solid #0e2433;${primary ? 'background:#0e2433;color:#fff' : 'background:#fff;color:#0e2433'}`
    b.addEventListener('click', onClick)
    return b
  }

  function zeigen(titel, absaetze, liste = []) {
    const card = document.querySelector('#app .boot-card') || document.getElementById('app')
    if (!card || card.querySelector('.startwache')) return
    const logo = card.querySelector('.boot-logo')
    if (logo) logo.style.cssText = 'height:48px;width:auto;max-width:70%'
    const box = document.createElement('div')
    box.className = 'startwache'
    box.setAttribute('role', 'alert')
    box.style.cssText = 'margin-top:16px;padding:14px 16px;border-radius:10px;background:#fff4e5;color:#3d2800;border:1px solid #e0a030;font:15px/1.45 system-ui,sans-serif;max-width:560px;text-align:left'
    const h = document.createElement('strong')
    h.textContent = titel
    h.style.cssText = 'display:block;font-size:17px;margin-bottom:6px'
    box.append(h)
    for (const text of absaetze) {
      const p = document.createElement('p')
      p.textContent = text
      p.style.margin = '6px 0'
      box.append(p)
    }
    if (liste.length) {
      const ul = document.createElement('ul')
      ul.style.cssText = 'margin:6px 0;padding-left:20px;font:13px/1.4 ui-monospace,Menlo,Consolas,monospace;word-break:break-all'
      for (const t of liste.slice(0, 6)) ul.append(Object.assign(document.createElement('li'), { textContent: t }))
      box.append(ul)
    }
    box.append(knopf('Neu laden', () => location.reload(), true), knopf('Gespeicherte App-Dateien löschen und neu laden', leeren))
    card.append(box)
  }

  async function pruefen() {
    if (globalThis.cleanosStartet) return
    const fehlt = await fehlend()
    if (globalThis.cleanosStartet) return
    if (fehlt.length) {
      zeigen('Die App-Dateien fehlen am Webspace', [
        'Beim Hochladen ist der Ordner „app“ nicht mitgekommen oder liegt an der falschen Stelle.',
        'Im Ordner der App am Webspace (dort, wo index.html liegt) muss ein Unterordner „app“ sein, mit Dateien wie app-….js und styles-….css. Bitte das Paket noch einmal ganz hochladen und entpacken, mit allen Ordnern, dann neu laden.',
        'Nicht gefunden:',
      ], fehlt)
    } else {
      zeigen('Die App startet in diesem Browser nicht', [
        'Bitte neu laden. Hilft das nicht: „Gespeicherte App-Dateien löschen und neu laden“ antippen, den Browser aktualisieren oder einen anderen Browser versuchen.',
        ...(fehler.length ? [`Meldung: ${fehler[0]}`] : []),
      ])
    }
  }

  const nachLaden = () => setTimeout(pruefen, 1500)
  if (document.readyState === 'complete') nachLaden()
  else addEventListener('load', nachLaden)

  // Code läuft, aber der Start hängt (Anmeldung, SharePoint): nach einer Weile „Neu laden“ anbieten
  setTimeout(() => {
    if (globalThis.cleanosStartet && document.querySelector('#app .boot-card.loading') && !document.querySelector('main')) {
      zeigen('Das dauert länger als sonst', ['Vielleicht ist die Verbindung schwach. Bitte kurz warten oder neu laden.'])
    }
  }, 45000)
})()

// Fehlerprotokoll (Systemcheck → Reiter „Fehler“): Programmfehler der App (unbehandelte Ausnahmen) je Gerät erfassen, gleiche
// Fehler zusammenfassen und an den Webspace melden (dienste.php → privat/fehler/<JJJJ-MM>.json), damit das Büro bzw. die IT
// Fehler aller Geräte an einer Stelle sieht. Reine Funktionen (test/fehler.test.js); Erfassung: ui/fehlerprotokoll.js.
//
// Eintrag: { at, meldung, quelle (Datei:Zeile ohne Adresse), ansicht, version, geraet (z. B. „Android · Chrome 131“),
//            anzahl, gemeldet }
// Datenschutz: E-Mail-Adressen und lange Ziffernfolgen (IBAN, SV-Nummer) werden vor dem Speichern unkenntlich gemacht.

export const FEHLER_MAX = 50
/** Gleiche Meldung an gleicher Stelle innerhalb dieser Zeit: zählen statt neu anlegen. */
export const FEHLER_ZUSAMMEN_MS = 10 * 60e3

/** E-Mail-Adressen und lange Ziffernfolgen unkenntlich, Steuerzeichen weg, gekürzt. */
export function maskText(v, max = 500) {
  return String(v ?? '')
    .replace(/[\u0000-\u0008\u000B-\u001F\u007F]/g, ' ')
    .replace(/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/g, '[E-Mail]')
    .replace(/\d[\d ]{9,}\d/g, '[Ziffern]')
    .trim()
    .slice(0, max)
}

/** Kein Programmfehler der App: Netz weg, Erweiterungen des Browsers, Meldungen fremder Skripte, Abbruch. */
export function ignoreError({ message = '', source = '' } = {}) {
  const m = String(message)
  if (!m.trim()) return true
  if (/^Script error\.?$/i.test(m)) return true
  if (/ResizeObserver loop/i.test(m)) return true
  if (/AbortError|aborted|The user aborted/i.test(m)) return true
  if (/Failed to fetch|NetworkError|Load failed|network error|Keine Verbindung|ERR_INTERNET|offline/i.test(m)) return true
  if (/(chrome|moz|safari)-extension:\/\//i.test(`${source} ${m}`)) return true
  return false
}

/** Erste Stelle im Stack bzw. Quelle als „datei.js:12“ (ohne Adresse und Abfrage). */
export function sourceOf({ stack = '', source = '', line = 0 } = {}) {
  const fromStack = /(?:https?:\/\/[^\s)]+\/)?([^/\s():]+\.(?:js|mjs))(?:\?[^\s):]*)?:(\d+)(?::\d+)?/.exec(String(stack))
  if (fromStack) return `${fromStack[1]}:${fromStack[2]}`
  const file = String(source).split('?')[0].split('/').pop()
  return file ? `${file}${line ? `:${line}` : ''}` : ''
}

/** Gerät kurz aus dem User-Agent: „Android · Chrome 131“, „iPhone · Safari 18“, „Windows · Edge 131“. */
export function deviceLabel(ua = '') {
  const s = String(ua)
  const os = /iPhone/.test(s) ? 'iPhone' : /iPad/.test(s) ? 'iPad' : /Android/.test(s) ? 'Android' : /Windows/.test(s) ? 'Windows' : /Mac OS X|Macintosh/.test(s) ? 'Mac' : /Linux/.test(s) ? 'Linux' : 'Gerät'
  const m = /Edg\/(\d+)/.exec(s) || /SamsungBrowser\/(\d+)/.exec(s) || /Firefox\/(\d+)/.exec(s) || /CriOS\/(\d+)/.exec(s) || /Chrome\/(\d+)/.exec(s) || /Version\/(\d+).*Safari/.exec(s)
  const name = !m ? '' : m[0].startsWith('Edg') ? 'Edge' : m[0].startsWith('Samsung') ? 'Samsung Internet' : m[0].startsWith('Firefox') ? 'Firefox' : m[0].startsWith('CriOS') || m[0].startsWith('Chrome') ? 'Chrome' : 'Safari'
  return name ? `${os} · ${name} ${m[1]}` : os
}

/** Eintrag aus einem Fehler bzw. Ereignis. */
export function errorEntry({ message = '', stack = '', source = '', line = 0, view = '', version = '', device = '', at = new Date().toISOString() } = {}) {
  return { at, meldung: maskText(message), quelle: maskText(sourceOf({ stack, source, line }), 200), ansicht: maskText(view, 60), version: maskText(version, 40), geraet: maskText(device, 120), anzahl: 1, gemeldet: false }
}

/** Eintrag anhängen: gleicher Fehler kurz danach zählt mit (und wird neu gemeldet), höchstens max Einträge. */
export function addError(list = [], entry, { max = FEHLER_MAX } = {}) {
  const t = Date.parse(entry.at) || 0
  const i = list.findIndex((e) => e.meldung === entry.meldung && e.quelle === entry.quelle && t - (Date.parse(e.at) || 0) < FEHLER_ZUSAMMEN_MS)
  if (i >= 0) {
    const next = [...list]
    next[i] = { ...list[i], at: entry.at, anzahl: (list[i].anzahl || 1) + 1, gemeldet: false }
    return next
  }
  return [...list, entry].slice(-max)
}

/** Fehler der letzten Tage (für Systemcheck und Hinweis). */
export const recentErrors = (list = [], days = 7, now = Date.now()) => list.filter((e) => now - (Date.parse(e.at) || 0) <= days * 864e5)

/** Bericht als Text (kopieren, an die IT senden). */
export function errorReport(list = []) {
  return list
    .map((e) => `${e.at}  ${e.meldung}${e.anzahl > 1 ? ` (${e.anzahl}×)` : ''}\n    ${[e.quelle, e.ansicht && `Ansicht ${e.ansicht}`, e.version && `Version ${e.version}`, e.geraet].filter(Boolean).join(' · ')}`)
    .join('\n')
}

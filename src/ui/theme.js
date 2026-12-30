// Darstellung: Farbschema, hell/dunkel und Schriftgröße. Jede Person wählt
// für ihr Gerät; die Voreinstellung für alle kommt aus config.json
// (brand.theme). Marken-Farbschemata (nach der Website der Firma) stehen
// in themes/<marke>.css und sind in brand.themes beschrieben; die
// eingebauten (Standard, Ruhig, Hoher Kontrast) haben keinen Markenbezug und
// lassen sich mit brand.builtinThemes: false ausblenden.

import { app, closeModal, openModal, registerActions, registerModal, renderModal, renderNow } from './context.js'
import { esc, ICON, modalFrame } from './shared.js'
import { activeSeason, seasonInfo, seasonPref, setSeasonPref } from './season.js'
import { SEASONS } from '../core/season.js'
import { isMobile } from './mobile.js'

/** preview: Farben für die Vorschaukarte (header, headerLine, logo, bg, line, primary, text, ok, okSoft) */
export const BUILTIN_THEMES = {
  standard: { label: 'Standard', note: 'Blau und Grau, schmale Schrift', preview: { header: '#ffffff', headerLine: '#d2d9e1', logo: '#1d4ea6', bg: '#f1f3f6', line: '#d2d9e1', primary: '#1d4ea6', text: '#142030', ok: '#1d7646', okSoft: '#e1f2e8' }, dark: '#0e141b' },
  ruhig: { label: 'Ruhig', note: 'Petrol und warme Grautöne, wenig Farbe', preview: { header: '#ffffff', headerLine: '#dcdad4', logo: '#1f6f78', bg: '#f4f4f2', line: '#dcdad4', primary: '#1f6f78', text: '#1f2421', ok: '#2e6b3a', okSoft: '#e3f0e5' }, dark: '#121413' },
  kontrast: { label: 'Hoher Kontrast', note: 'Schwarz auf Weiß, kräftige Rahmen: für Sonne am Handy', preview: { header: '#ffffff', headerLine: '#000000', logo: '#000000', bg: '#ffffff', line: '#000000', primary: '#0047ab', text: '#000000', ok: '#00602b', okSoft: '#dcf2e3' }, dark: '#000000' },
}

export const MODES = { auto: 'Wie das Gerät', hell: 'Hell', dunkel: 'Dunkel' }
export const SCALES = { normal: 'Normal', gross: 'Groß' }
/** Stil: „Modern“ mit feinen Schatten, Bereichsfarben und sanfter Bewegung (keine Verläufe); „Schlicht“ flach wie bisher. Kontrast-Schemata immer schlicht. */
export const LOOKS = { modern: 'Modern', schlicht: 'Schlicht' }
const sober = (skin) => /kontrast/.test(skin)

/**
 * Alle wählbaren Farbschemata: Marke zuerst, dann die eingebauten.
 * brand.builtinThemes: false = nur die der Marke (interne App ganz im Corporate Design).
 */
export function themeList(brand = {}) {
  const own = Object.entries(brand.themes || {}).map(([id, t]) => ({ id, ...t, brand: true }))
  if (brand.theme && !own.some((t) => t.id === brand.theme)) own.unshift({ id: brand.theme, label: brand.name || brand.theme, note: 'Hausfarben', brand: true })
  if (brand.builtinThemes === false && own.length) return own
  return [...own, ...Object.entries(BUILTIN_THEMES).map(([id, t]) => ({ id, ...t }))]
}

/** Gültige Auswahl: gespeichert, sonst Voreinstellung der Marke, sonst Standard. */
export function resolveTheme(prefs = {}, brand = {}) {
  const ids = themeList(brand).map((t) => t.id)
  const fallback = brand.theme && ids.includes(brand.theme) ? brand.theme : 'standard'
  return {
    skin: ids.includes(prefs.skin) ? prefs.skin : fallback,
    mode: MODES[prefs.mode] ? prefs.mode : 'auto',
    scale: SCALES[prefs.scale] ? prefs.scale : 'normal',
    look: LOOKS[prefs.look] ? prefs.look : 'modern',
  }
}

const darkNow = (mode) => mode === 'dunkel' || (mode === 'auto' && globalThis.matchMedia?.('(prefers-color-scheme: dark)').matches)

/**
 * Schrift Barlow (Google Fonts) nur für das Schema, das sie benutzt („Standard“). Die Marken-Schemata haben die Schrift des
 * Geräts: Für sie wird nichts von außen geladen, der Start wartet auf keinen fremden Server.
 */
const WEBFONT = 'https://fonts.googleapis.com/css2?family=Barlow:wght@400;500;600;700&family=Barlow+Condensed:wght@500;600;700&display=swap'
function loadWebfont(skin) {
  if (skin !== 'standard' || document.querySelector('link[data-webfont]')) return
  const link = Object.assign(document.createElement('link'), { rel: 'stylesheet', href: WEBFONT })
  link.dataset.webfont = ''
  document.head.append(link)
}

/** Auf die Seite anwenden (data-skin, data-theme, data-scale, Farbe der Statusleiste am Handy). */
export function applyTheme(prefs, brand, root = document.documentElement) {
  const t = resolveTheme(prefs, brand)
  root.dataset.skin = t.skin
  loadWebfont(t.skin)
  if (t.mode === 'auto') delete root.dataset.theme
  else root.dataset.theme = t.mode === 'dunkel' ? 'dark' : 'light'
  if (t.scale === 'normal') delete root.dataset.scale
  else root.dataset.scale = t.scale
  root.dataset.look = sober(t.skin) ? 'schlicht' : t.look
  const theme = themeList(brand).find((x) => x.id === t.skin)
  const meta = document.querySelector('meta[name="theme-color"]') || document.head.appendChild(Object.assign(document.createElement('meta'), { name: 'theme-color' }))
  // Handy: färbt das Schema die Kopfzeile (--m-head-bg, z. B. Nachtblau), dann die Statusleiste gleich
  const narrow = globalThis.matchMedia?.('(max-width: 700px)').matches
  const head = narrow && typeof getComputedStyle === 'function' ? getComputedStyle(root).getPropertyValue('--m-head-bg').trim() : ''
  meta.content = darkNow(t.mode) ? theme?.dark || '#0e141b' : head || theme?.preview?.header || '#ffffff'
  return t
}

// ---------------------------------------------------------------- Dialog

const current = () => resolveTheme(app.ui, app.config.brand)

function previewStyle(p = {}) {
  const v = { h: p.header, hl: p.headerLine, logo: p.logo, bg: p.bg, line: p.line, p: p.primary, t: p.text, ok: p.ok, 'ok-soft': p.okSoft }
  return Object.entries(v)
    .filter(([, x]) => x)
    .map(([k, x]) => `--tp-${k}: ${x}`)
    .join('; ')
}

function appearanceModal() {
  const t = current()
  const seg = (name, list, value) => `<div class="seg" role="radiogroup">${Object.entries(list).map(([k, label]) => `<button type="button" class="btn ${value === k ? 'primary' : ''}" role="radio" aria-checked="${value === k}" data-action="theme-${name}" data-v="${k}">${esc(label)}</button>`).join('')}</div>`
  return modalFrame({
    title: 'Darstellung',
    subtitle: 'Gilt für dieses Gerät',
    wide: true,
    body: `<section><h3>Farbschema</h3><div class="theme-grid">${themeList(app.config.brand)
      .map(
        (x) => `<button type="button" class="theme-card" data-action="theme-skin" data-v="${esc(x.id)}" aria-pressed="${t.skin === x.id}">
          <span class="theme-preview" style="${esc(previewStyle(x.preview))}" aria-hidden="true"><span class="tp-head"><span class="tp-logo"></span></span><span class="tp-body"><span class="tp-line"></span><span class="tp-pill"></span><span class="tp-line short"></span><span class="tp-btn"></span></span></span>
          <strong>${esc(x.label)}${t.skin === x.id ? ' <span class="theme-check">✓</span>' : ''}</strong><span class="muted">${esc(x.note || '')}</span></button>`,
      )
      .join('')}</div></section>
      <section><h3>Stil</h3>${sober(t.skin) ? '<p class="muted">Beim Kontrast-Schema immer schlicht (ohne Schatten und Bereichsfarben).</p>' : `${seg('look', LOOKS, t.look)}<p class="muted">Modern: feine Schatten, Bereichsfarben und sanfte Bewegung. Schlicht: flach und ruhig.</p>`}</section>
      <section><h3>Hell oder dunkel</h3>${seg('mode', MODES, t.mode)}</section>
      <section><h3>Schriftgröße</h3>${seg('scale', SCALES, t.scale)}</section>
      ${seasonSection()}
      ${isMobile() ? `<section><h3>Leiste unten</h3><p class="muted">Was unten in der Leiste steht, z. B. Finanzen, Wasserzähler oder Objektkontrolle. Gilt auf diesem Gerät${app.user ? ' für dein Konto' : ''}.</p><button type="button" class="btn" data-action="bn-edit">${ICON.list} Leiste unten anpassen</button></section>` : ''}
      <p class="note">Die Voreinstellung für alle steht in config.json (brand.theme). Was hier gewählt ist, gilt nur auf diesem Gerät und bleibt gespeichert.</p>`,
    foot: '<button class="btn" data-action="theme-reset">Voreinstellung</button><div class="actions"><button class="btn primary" data-action="close-modal">Fertig</button></div>',
  })
}

/** Saison-Deko: Cleo im Kostüm und Deko auf der Übersicht (an/aus, Vorschau). */
function seasonSection() {
  const pref = seasonPref()
  const now = seasonInfo(activeSeason())
  const mode = pref === 'aus' ? 'aus' : 'auto'
  const seg = `<div class="seg" role="radiogroup">${[['auto', 'Nach Datum'], ['aus', 'Aus']].map(([k, label]) => `<button type="button" class="btn ${mode === k && !SEASONS[pref] ? 'primary' : ''}" role="radio" aria-checked="${mode === k && !SEASONS[pref]}" data-action="theme-season" data-v="${k}">${label}</button>`).join('')}</div>`
  const preview = `<label class="field inline"><span>Vorschau</span><select id="theme-season-preview" data-change="theme-season-preview"><option value="">–</option>${Object.entries(SEASONS).map(([k, x]) => `<option value="${k}" ${pref === k ? 'selected' : ''}>${esc(x.label)}</option>`).join('')}</select></label>`
  return `<section><h3>Saison-Deko</h3>${seg} ${preview}<p class="muted">${now ? `Gerade: ${esc(now.label)}. Cleo trägt das passende Kostüm, die Übersicht ist dezent geschmückt.` : 'Gerade kein Anlass: Cleo im Heldenanzug.'} Zu Halloween, im Advent, zu Silvester, im Fasching, zu Ostern und zum Frühjahrsputz.</p></section>`
}

registerModal('appearance', appearanceModal)

function set(key, value) {
  app.ui[key] = value
  applyTheme(app.ui, app.config.brand)
  app.savePrefs?.()
  renderNow()
  renderModal()
}

registerActions({
  'theme-open': () => openModal({ type: 'appearance' }),
  'theme-skin': (el) => set('skin', el.dataset.v),
  'theme-mode': (el) => set('mode', el.dataset.v),
  'theme-scale': (el) => set('scale', el.dataset.v),
  'theme-look': (el) => set('look', el.dataset.v),
  'theme-season': (el) => {
    setSeasonPref(el.dataset.v)
    renderNow()
    renderModal()
  },
  'theme-season-preview': (el) => {
    setSeasonPref(el.value || 'auto')
    renderNow()
    renderModal()
  },
  'theme-reset': () => {
    for (const k of ['skin', 'mode', 'scale', 'look']) delete app.ui[k]
    setSeasonPref('auto') // Saison-Deko wieder nach Datum
    applyTheme(app.ui, app.config.brand)
    app.savePrefs?.()
    renderNow()
    closeModal()
  },
})

export const themeButton = () => `<button class="btn small icon" data-action="theme-open" aria-label="Darstellung" title="Darstellung: Farbschema, hell/dunkel, Schriftgröße">${ICON.palette}</button>`

// Dateien der neuen Bereiche (Formulare, Objektordner, Schäden, Subunternehmer): Fotos verkleinern, in SharePoint ablegen
// (ohne Netz wartet die Datei im Gerät, storage/offline.js), wieder öffnen. Im Browser-Modus bleiben Dateien nur in dieser
// Sitzung (Vorschau). Gespeichert wird je Datei ein kleiner Vermerk { path, name, type, size, at, by, url?, queued?, local? }.

import { app, toast } from './context.js'

const MEM = new Map()
const nowIso = () => new Date().toISOString()
const user = () => app.user?.name || 'Browser'

/** Foto verkleinern (längste Seite höchstens max Pixel, JPEG); kleine Bilder und andere Dateien bleiben. */
export async function shrinkImage(file, max = 2000, quality = 0.82, minSize = 600e3) {
  if (!/^image\//.test(file.type) || file.size < minSize || typeof createImageBitmap !== 'function') return file
  try {
    const bmp = await createImageBitmap(file)
    const scale = Math.min(1, max / Math.max(bmp.width, bmp.height))
    const canvas = document.createElement('canvas')
    canvas.width = Math.round(bmp.width * scale)
    canvas.height = Math.round(bmp.height * scale)
    canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height)
    const blob = await new Promise((r) => canvas.toBlob(r, 'image/jpeg', quality))
    return blob && blob.size < file.size ? new File([blob], `${String(file.name || 'foto').replace(/\.\w+$/, '')}.jpg`, { type: 'image/jpeg' }) : file
  } catch {
    return file
  }
}

/** Dateiname ohne Pfad- und Sonderzeichen (für SharePoint). */
export const safeName = (name) =>
  String(name || 'datei')
    .normalize('NFKD')
    .replace(/[̀-ͯ]/g, '')
    .replace(/[^A-Za-z0-9._-]+/g, '_')
    .replace(/^_+|_+$/g, '')
    .slice(0, 80) || 'datei'

/** Datei ablegen (path relativ zum App-Ordner); liefert den Vermerk oder null (mit Meldung). maxMb: Obergrenze. */
export async function storeFile(file, path, { maxMb = 25, image = false } = {}) {
  if (!file) return null
  if (file.size > maxMb * 1e6) {
    toast(`${file.name}: zu groß (höchstens ${maxMb} MB).`)
    return null
  }
  const blob = image ? await shrinkImage(file) : file
  const meta = { path, name: file.name || path.split('/').pop(), type: blob.type || 'application/octet-stream', size: blob.size, at: nowIso(), by: user() }
  MEM.set(path, blob)
  if (app.store?.kind !== 'sharepoint') return { ...meta, local: true }
  try {
    const up = await app.store.upload(path, blob, meta.type)
    return { ...meta, ...(up?.webUrl ? { url: up.webUrl } : {}), ...(up?.queued ? { queued: true } : {}) }
  } catch (err) {
    toast(`${meta.name} nicht gespeichert: ${err.message}`)
    return null
  }
}

/** Inhalt einer abgelegten Datei (oder null). */
export async function fileBlob(meta) {
  if (!meta) return null
  const mem = MEM.get(meta.path)
  if (mem) return mem
  if (meta.local || !app.store?.readBlob) return null
  return app.store.readBlob(meta.path).catch(() => null)
}

/** Datei in einem neuen Fenster öffnen. */
export async function openFile(meta) {
  if (!meta) return
  const mem = MEM.get(meta.path)
  if (mem) return void window.open(URL.createObjectURL(mem), '_blank', 'noopener')
  if (meta.local) return toast('Im Browser-Modus werden Dateien nicht gespeichert (nur im Betrieb mit SharePoint).')
  if (meta.url) return void window.open(meta.url, '_blank', 'noopener')
  const blob = await fileBlob(meta)
  if (!blob) return toast(meta.queued ? 'Die Datei wartet noch im Gerät aufs Hochladen.' : 'Datei nicht gefunden.')
  window.open(URL.createObjectURL(blob), '_blank', 'noopener')
}

/** Datei entfernen (SharePoint; im Browser-Modus nur aus dieser Sitzung). */
export async function removeFile(meta) {
  if (!meta) return
  MEM.delete(meta.path)
  if (meta.local || app.store?.kind !== 'sharepoint') return
  await app.store.remove?.(meta.path).catch(() => {})
}

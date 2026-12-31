// Excel- und CSV-Dateien lesen: Zellen als Werte (Datum, Zahl, Text), Tabellenblätter mit Zeilennummern. ExcelJS wird
// erst beim ersten Lesen geladen. Benutzt von „Aus Excel übernehmen“ (views/excel-import.js) und der Übernahme aus
// orgaMAX (views/invoicing-import.js).

import { parseCsvRows } from '../core/bank.js'
import { loadScript } from './load-script.js'

export const fileExt = (name) => String(name).toLowerCase().split('.').pop()

/** Text einer Datei: UTF-8, sonst Windows-1252 (CSV aus deutschem Excel). */
export function decodeText(bytes) {
  try {
    return new TextDecoder('utf-8', { fatal: true }).decode(bytes)
  } catch {
    return new TextDecoder('windows-1252').decode(bytes)
  }
}

/** Zellwert aus ExcelJS: Rich Text, Formeln, Links, Datum. */
export function cellValue(v) {
  if (v == null) return ''
  if (v instanceof Date) return v
  if (typeof v === 'object') {
    if (Array.isArray(v.richText)) return v.richText.map((x) => x.text).join('')
    if ('result' in v) return cellValue(v.result)
    if ('text' in v) return cellValue(v.text)
    if ('error' in v) return ''
  }
  return v
}

/** Tabellenblätter einer .xlsx-Datei: [{ name, rows: [{ no, cells }] }] (leere Zeilen fehlen). */
export async function readSheets(bytes) {
  await loadScript('vendor/exceljs.min.js')
  const wb = new window.ExcelJS.Workbook()
  await wb.xlsx.load(bytes)
  const out = []
  wb.eachSheet((sheet) => {
    const rows = []
    sheet.eachRow({ includeEmpty: false }, (row, no) => rows.push({ no, cells: Array.from(row.values.slice(1), cellValue) }))
    out.push({ name: sheet.name, rows })
  })
  return out
}

/** Excel- oder CSV-Datei → Tabellenblätter wie readSheets; Fehler mit verständlichem Text. */
export async function readTableFile(file) {
  const e = fileExt(file.name)
  const bytes = new Uint8Array(await file.arrayBuffer())
  if (e === 'xlsx' || e === 'xlsm') {
    try {
      return await readSheets(bytes)
    } catch (err) {
      console.warn('Excel-Datei', err)
      throw new Error('Die Datei lässt sich nicht lesen. Bitte in Excel öffnen und neu als .xlsx speichern.')
    }
  }
  if (e === 'csv' || e === 'txt' || e === 'tsv') return [{ name: file.name, rows: parseCsvRows(decodeText(bytes)).rows.map((cells, i) => ({ no: i + 1, cells })) }]
  if (e === 'xls') throw new Error('Altes Excel-Format (.xls). Bitte in Excel öffnen und als .xlsx speichern.')
  throw new Error('Bitte eine Excel-Datei (.xlsx) oder CSV-Datei wählen.')
}

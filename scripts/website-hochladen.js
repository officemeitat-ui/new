// Lädt die Website (dist-website/) per FTP(S) auf den Webspace, z. B. World4You.
//
// Aufruf:  npm run website:hochladen                baut (streng) und lädt hoch
//          node scripts/website-hochladen.js --probe  nur anmelden und den Zielordner zeigen
//          … --aufraeumen                            alte Bilder in bilder/ löschen, die der neue Bau nicht braucht
//
// Zugang: hochladen-website.json im Projektordner (liegt nicht im Repository):
//   { "host": "ftp.example.at", "benutzer": "…", "ordner": "/website", "sicher": true }
// Fehlt die Datei, gelten host, benutzer und sicher aus hochladen.json (derselbe Webspace wie die App),
// der Ordner muss aber immer eigens angegeben werden. Umgebung: WEBSITE_FTP_HOST, WEBSITE_FTP_BENUTZER,
// WEBSITE_FTP_ORDNER, WEBSITE_FTP_SICHER=0. Passwort aus FTP_PASSWORT oder Abfrage, nie gespeichert.
//
// Schutz vor Versehen:
// - Nur ein Bau ohne offene Angaben (⟨…⟩) wird hochgeladen.
// - Liegt im Zielordner die App (ihre .htaccess), bricht das Hochladen ab.
// - Liegt dort WordPress (wp-config.php, wp-admin), bricht es ebenfalls ab: Empfohlen ist ein eigener
//   Ordner, auf den die Domain im Kundenbereich umgestellt wird (Rückweg mit einem Klick).
//   Mit --neben-wordpress wird trotzdem hochgeladen; die .htaccess von WordPress wird vorher
//   als .htaccess.wordpress-<Datum> gesichert. WordPress selbst wird nicht gelöscht.
// - Reihenfolge: Bilder und Formular zuerst, dann die Seiten, .htaccess und index.html zuletzt.
import { existsSync, readFileSync } from 'node:fs'
import { readdir } from 'node:fs/promises'
import { join, posix, relative, sep } from 'node:path'
import { createInterface } from 'node:readline'
import { fileURLToPath } from 'node:url'
import { MARKE as APP_MARKE } from './htaccess.js'
import { baue, ZIEL } from './website.js'
import { zugang } from './hochladen.js'

const root = join(fileURLToPath(new URL('.', import.meta.url)), '..')

/** Reihenfolge: Bilder, Symbole, privat/, anfrage.php, übrige Dateien, Unterseiten, .htaccess, index.html */
export function reihenfolge(dateien) {
  const rang = (d) =>
    d.startsWith('bilder/') ? 0 : /^(favicon\.ico|apple-touch-icon\.png|icon-192\.png)$/.test(d) ? 1 : d.startsWith('privat/') ? 2 : d === 'anfrage.php' ? 3 : d === '.htaccess' ? 6 : d === 'index.html' ? 7 : d.endsWith('.html') ? 5 : 4
  return [...dateien].sort((a, b) => rang(a) - rang(b) || a.localeCompare(b))
}

/** Zugang für die Website: eigener Ordner Pflicht, nie derselbe wie die App. */
export function websiteZugang({ website = null, app = null, env = process.env } = {}) {
  // host, benutzer, sicher und port fallen auf die der App zurück (derselbe Webspace), der Ordner nie
  const basis = { host: website?.host || app?.host, benutzer: website?.benutzer || app?.benutzer, sicher: website?.sicher ?? app?.sicher, port: website?.port ?? app?.port }
  const ordner = env.WEBSITE_FTP_ORDNER || website?.ordner || ''
  if (!ordner) throw new Error('Für die Website fehlt der Zielordner: "ordner" in hochladen-website.json (z. B. "/website") oder WEBSITE_FTP_ORDNER. Er wird nie geraten, damit nichts im Ordner der App oder von WordPress landet.')
  const z = zugang(basis, {
    FTP_HOST: env.WEBSITE_FTP_HOST,
    FTP_BENUTZER: env.WEBSITE_FTP_BENUTZER,
    FTP_ORDNER: ordner,
    FTP_SICHER: env.WEBSITE_FTP_SICHER,
    FTP_PORT: env.WEBSITE_FTP_PORT,
  })
  const norm = (o) => `/${String(o || '').replace(/^\/+|\/+$/g, '')}`
  if (app?.ordner && norm(app.ordner) === norm(z.ordner) && (!website?.host || website.host === app.host)) throw new Error(`Der Zielordner ${z.ordner} ist der Ordner der App (hochladen.json). Die Website braucht einen eigenen Ordner.`)
  return z
}

/** Was liegt im Zielordner? → { app, wordpress, htaccess } */
export function zielPruefen(namen, htaccessText = '') {
  const set = new Set(namen)
  return {
    app: htaccessText.includes(APP_MARKE),
    wordpress: set.has('wp-config.php') || set.has('wp-admin') || set.has('wp-content'),
    htaccess: set.has('.htaccess'),
  }
}

async function dateienIn(dir, basis = dir) {
  const out = []
  for (const e of await readdir(dir, { withFileTypes: true })) {
    const p = join(dir, e.name)
    if (e.isDirectory()) out.push(...(await dateienIn(p, basis)))
    else if (e.isFile()) out.push(relative(basis, p).split(sep).join('/'))
  }
  return out
}

function frage(text) {
  return new Promise((resolve) => {
    const rl = createInterface({ input: process.stdin, output: process.stdout, terminal: true })
    rl._writeToOutput = (s) => rl.output.write(s.includes(text) ? s : '')
    rl.question(text, (antwort) => {
      rl.close()
      process.stdout.write('\n')
      resolve(antwort)
    })
  })
}

const lies = (datei) => (existsSync(join(root, datei)) ? JSON.parse(readFileSync(join(root, datei), 'utf8')) : null)

async function main(args) {
  const z = websiteZugang({ website: lies('hochladen-website.json'), app: lies('hochladen.json') })
  if (!args.includes('--probe')) await baue({ streng: true })
  const { Client } = await import('basic-ftp')
  const client = new Client(30000)
  try {
    const passwort = process.env.FTP_PASSWORT || (await frage(`FTP-Passwort für ${z.benutzer}@${z.host}: `))
    await client.access({ host: z.host, port: z.port, user: z.benutzer, password: passwort, secure: z.sicher, secureOptions: { servername: z.host } })
    await client.ensureDir(z.ordner)
    const basis = await client.pwd()
    const liste = await client.list()
    let htaccessText = ''
    if (liste.some((f) => f.name === '.htaccess')) {
      const teile = []
      const { Writable } = await import('node:stream')
      await client.downloadTo(new Writable({ write: (c, _e, cb) => (teile.push(c), cb()) }), '.htaccess')
      htaccessText = Buffer.concat(teile).toString('utf8')
    }
    const lage = zielPruefen(liste.map((f) => f.name), htaccessText)
    console.log(`Zielordner ${z.host}${basis}: ${liste.length} Einträge${lage.wordpress ? ', WordPress' : ''}${lage.app ? ', App' : ''}`)
    if (args.includes('--probe')) {
      for (const f of liste.slice(0, 40)) console.log(`  ${f.isDirectory ? '[Ordner] ' : ''}${f.name}`)
      return
    }
    if (lage.app) throw new Error('Im Zielordner liegt die Cleanos App. Die Website gehört in einen eigenen Ordner.')
    if (lage.wordpress && !args.includes('--neben-wordpress'))
      throw new Error('Im Zielordner liegt WordPress. Empfohlen: eigener Ordner (z. B. /website) und die Domain im Kundenbereich darauf umstellen (website/LIESMICH.md). Bewusst in den WordPress-Ordner: --neben-wordpress')
    if (lage.wordpress && lage.htaccess && !htaccessText.includes('scripts/website.js')) {
      const sicherung = `.htaccess.wordpress-${new Date().toISOString().slice(0, 10)}`
      await client.rename('.htaccess', sicherung)
      console.log(`.htaccess von WordPress gesichert als ${sicherung}`)
    }

    const dateien = reihenfolge(await dateienIn(ZIEL))
    for (const [i, d] of dateien.entries()) {
      await client.cd(basis)
      const ordner = posix.dirname(d)
      if (ordner !== '.') await client.ensureDir(ordner)
      await client.uploadFrom(join(ZIEL, ...d.split('/')), posix.basename(d))
      process.stdout.write(`\r${i + 1}/${dateien.length} ${d}`.padEnd(70).slice(0, 90))
    }
    process.stdout.write('\n')

    let geloescht = 0
    if (args.includes('--aufraeumen')) {
      await client.cd(posix.join(basis, 'bilder'))
      const neu = new Set(dateien.filter((d) => d.startsWith('bilder/')).map((d) => d.slice('bilder/'.length)))
      for (const f of await client.list()) if (f.isFile && !neu.has(f.name)) (await client.remove(f.name), geloescht++)
    }
    console.log(`Hochgeladen: ${dateien.length} Dateien nach ${z.host}${basis}${geloescht ? `, ${geloescht} alte Bilder gelöscht` : ''}.`)
    console.log('Jetzt prüfen: Startseite, ein Formular absenden (kommt die E-Mail an?), https://www.cleanos.at/team/ leitet auf /unternehmen/#team weiter.')
  } finally {
    client.close()
  }
}

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1])
  main(process.argv.slice(2)).catch((err) => {
    console.error(`Hochladen fehlgeschlagen: ${err.message}`)
    process.exitCode = 1
  })

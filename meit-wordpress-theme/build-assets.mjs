#!/usr/bin/env node
/*
 * Verkleinerte Fassungen der Stylesheets und Skripte für die Auslieferung: meit/assets/dist/.
 *
 *   npm ci                 (einmal, im Ordner meit-wordpress-theme; holt esbuild)
 *   node build-assets.mjs  (läuft automatisch in build-zip.sh)
 *
 * Die lesbaren Dateien in meit/assets/css und meit/assets/js bleiben die Quelle – nur dort ändern.
 * Daraus entsteht:
 *   dist/css/<name>.css       verkleinert
 *   dist/css/<name>.dark.css  verkleinert und mit der dunklen Ergänzung (css/dark/<name>.css) in einer
 *                             Datei – eine Anfrage statt zwei, die Reihenfolge der Regeln bleibt gleich
 *   dist/js/<name>.js         verkleinert
 *   dist/manifest.php         welche Datei woraus entstanden ist, mit Größe der Quellen
 *
 * Die Website nimmt die verkleinerte Fassung nur, wenn die Quellen noch genau die Größe haben, die im
 * Manifest steht (inc/setup.php, meit_dist_use). Wer eine Quelle direkt am Server ändert, sieht die
 * Änderung also sofort; mit SCRIPT_DEBUG lädt WordPress immer die lesbaren Dateien.
 */
import { transform } from 'esbuild';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.dirname(fileURLToPath(import.meta.url));
const THEME = path.join(ROOT, 'meit');
const ASSETS = path.join(THEME, 'assets');
const DIST = path.join(ASSETS, 'dist');

// Ziel-Browser: nichts Neueres erzeugen, als diese können (Quellen bleiben, wie sie sind).
const CSS_TARGET = ['chrome100', 'edge100', 'firefox100', 'safari15', 'ios15'];
const JS_TARGET = 'es2017';
// Dunkle Ergänzungen wie in inc/setup.php (Filter style_loader_tag): css/dark/<name>.css,
// hinter main.css zusätzlich die Grundregeln dark/basis.css.
const DARK_EXTRA = { main: ['basis'] };

const version = (fs.readFileSync(path.join(THEME, 'functions.php'), 'utf8').match(/define\(\s*'MEIT_VERSION',\s*'([^']+)'/) || [])[1] || '?';
const rel = (abs) => path.relative(THEME, abs).split(path.sep).join('/');
const hash = (s) => crypto.createHash('sha1').update(s).digest('hex').slice(0, 10);
const size = (abs) => fs.statSync(abs).size;
const kb = (n) => (n / 1024).toFixed(1).padStart(6) + ' KB';

fs.rmSync(DIST, { recursive: true, force: true });
fs.mkdirSync(path.join(DIST, 'css'), { recursive: true });
fs.mkdirSync(path.join(DIST, 'js'), { recursive: true });

const manifest = {};
let before = 0;
let after = 0;
let warnings = 0;

// Relative Adressen in url(…) gelten ab dem Ordner der Quelle (css/ oder css/dark/). Die verkleinerte
// Datei liegt in dist/css/, also werden sie auf diesen Ordner umgerechnet (aus ../icons/ wird ../../icons/).
function rebaseUrls(code, srcAbs, outAbs) {
	// Ganze url(…) als Einheit lesen, damit ein url(…) innerhalb einer data:-Grafik nicht mitgezählt wird.
	return code.replace(/url\(\s*(?:"([^"]*)"|'([^']*)'|([^'")\s]*))\s*\)/g, (all, dq, sq, bare) => {
		const quote = dq !== undefined ? '"' : sq !== undefined ? "'" : '';
		const url = dq ?? sq ?? bare;
		if (!url || /^(data:|#|[a-z][a-z0-9+.-]*:|\/)/i.test(url)) return all;
		const target = path.resolve(path.dirname(srcAbs), url.split(/[?#]/)[0]);
		if (!fs.existsSync(target)) throw new Error(`${rel(srcAbs)}: url(${url}) zeigt auf keine Datei`);
		const suffix = url.slice(url.split(/[?#]/)[0].length);
		const moved = path.relative(path.dirname(outAbs), target).split(path.sep).join('/') + suffix;
		return `url(${quote}${moved}${quote})`;
	});
}

async function build(loader, sources, outAbs, label) {
	const code = sources.map((s) => {
		const text = fs.readFileSync(s, 'utf8');
		return loader === 'css' ? rebaseUrls(text, s, outAbs) : text;
	}).join('\n');
	const res = await transform(code, {
		loader,
		minify: true,
		target: loader === 'css' ? CSS_TARGET : JS_TARGET,
		legalComments: 'none',
		charset: 'utf8',
		logLevel: 'silent',
	});
	for (const w of res.warnings) {
		warnings++;
		console.warn(`  Warnung in ${label}: ${w.text}`);
	}
	const banner = `/* ME-IT ${version} – verkleinert aus ${sources.map(rel).join(' + ')}; lesbare Fassung dort. */\n`;
	const out = banner + res.code;
	fs.writeFileSync(outAbs, out);
	const parts = {};
	for (const s of sources) parts[rel(s)] = size(s);
	return { file: rel(outAbs), hash: hash(out), parts, bytes: Buffer.byteLength(out) };
}

// Stylesheets
for (const f of fs.readdirSync(path.join(ASSETS, 'css')).filter((f) => f.endsWith('.css')).sort()) {
	const name = f.slice(0, -4);
	const src = path.join(ASSETS, 'css', f);
	const entry = {};
	entry.min = await build('css', [src], path.join(DIST, 'css', f), f);
	before += size(src);
	after += entry.min.bytes;
	const dark = [name, ...(DARK_EXTRA[name] || [])].map((n) => path.join(ASSETS, 'css', 'dark', n + '.css')).filter((p) => fs.existsSync(p));
	if (dark.length) {
		entry.dark = await build('css', [src, ...dark], path.join(DIST, 'css', name + '.dark.css'), f + ' (dunkel)');
	}
	manifest[rel(src)] = entry;
	console.log(`css/${f.padEnd(20)} ${kb(size(src))} → ${kb(entry.min.bytes)}${entry.dark ? '   mit dunkler Ergänzung ' + kb(entry.dark.bytes) : ''}`);
}

// Skripte (vendor/ ist schon verkleinert)
for (const f of fs.readdirSync(path.join(ASSETS, 'js')).filter((f) => f.endsWith('.js')).sort()) {
	const src = path.join(ASSETS, 'js', f);
	const entry = { min: await build('js', [src], path.join(DIST, 'js', f), f) };
	before += size(src);
	after += entry.min.bytes;
	manifest[rel(src)] = entry;
	console.log(`js/${f.padEnd(21)} ${kb(size(src))} → ${kb(entry.min.bytes)}`);
}

// Manifest als PHP (schnell, landet im Opcache)
const q = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const variant = (v) => `array( 'file' => ${q(v.file)}, 'hash' => ${q(v.hash)}, 'parts' => array( ${Object.entries(v.parts).map(([k, n]) => `${q(k)} => ${n}`).join(', ')} ) )`;
let php = "<?php\n/**\n * AUTOMATISCH ERZEUGT von build-assets.mjs – nicht von Hand ändern.\n * Verkleinerte Fassungen und die Größe ihrer Quellen (siehe meit_dist_use() in inc/setup.php).\n *\n * @package meit\n */\n\ndefined( 'ABSPATH' ) || exit;\n\nreturn array(\n";
for (const [src, e] of Object.entries(manifest)) {
	php += `\t${q(src)} => array(\n\t\t'min' => ${variant(e.min)},\n`;
	if (e.dark) php += `\t\t'dark' => ${variant(e.dark)},\n`;
	php += '\t),\n';
}
php += ');\n';
fs.writeFileSync(path.join(DIST, 'manifest.php'), php);

console.log(`\nZusammen ${kb(before)} → ${kb(after)} (ohne dunkle Ergänzungen), ${Object.keys(manifest).length} Dateien${warnings ? `, ${warnings} Warnungen` : ''}.`);

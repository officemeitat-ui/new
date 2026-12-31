// Erzeugt das ruhende Höhenlinien-Bild meit/assets/img/hoehenlinien.svg aus demselben Gelände,
// das motion.js im Seitenkopf bewegt (Abschnitt zwischen HOEHENLINIEN-FELD:START und :END).
// So sieht der Seitenkopf ohne JavaScript, bei „Bewegung reduzieren“ und vor dem Start der
// Animation genauso aus wie ihr erstes Bild.
//
// Aufruf (im Ordner meit-wordpress-theme): node qa-werkzeuge/hoehenlinien.mjs

import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const base = join(dirname(fileURLToPath(import.meta.url)), '..', 'meit');
const js = readFileSync(join(base, 'assets/js/motion.js'), 'utf8');
const a = js.indexOf('/* HOEHENLINIEN-FELD:START */');
const b = js.indexOf('/* HOEHENLINIEN-FELD:END */');
if (a < 0 || b < a) {
	throw new Error('Markierungen in motion.js nicht gefunden');
}
const { CONTOUR: F, contourField, contourSegments } = new Function(
	js.slice(a, b) + '\nreturn { CONTOUR: CONTOUR, contourField: contourField, contourSegments: contourSegments };'
)();

const STEP = 5;
const nx = Math.ceil(F.w / STEP) + 3;
const ny = Math.ceil(F.h / STEP) + 3;
const f = contourField(F, 0);
const g = new Float32Array(nx * ny);
for (let j = 0; j < ny; j++) {
	for (let i = 0; i < nx; i++) {
		g[j * nx + i] = f(i * STEP - STEP, j * STEP - STEP);
	}
}
const levels = contourSegments(g, nx, ny, STEP, -STEP, -STEP, F.levels);

// Einzelne Strecken zu Linienzügen verbinden.
const key = (x, y) => Math.round(x * 100) + ',' + Math.round(y * 100);
function chain(s) {
	const segs = [];
	for (let n = 0; n < s.length; n += 4) {
		segs.push([[s[n], s[n + 1]], [s[n + 2], s[n + 3]]]);
	}
	const ends = new Map();
	const add = (k, idx) => {
		if (!ends.has(k)) {
			ends.set(k, []);
		}
		ends.get(k).push(idx);
	};
	segs.forEach((sg, idx) => {
		add(key(...sg[0]), idx);
		add(key(...sg[1]), idx);
	});
	const used = new Uint8Array(segs.length);
	const lines = [];
	const next = (pt) => {
		const list = ends.get(key(...pt)) || [];
		for (const idx of list) {
			if (!used[idx]) {
				return idx;
			}
		}
		return -1;
	};
	for (let start = 0; start < segs.length; start++) {
		if (used[start]) {
			continue;
		}
		used[start] = 1;
		const line = [segs[start][0], segs[start][1]];
		for (let dir = 0; dir < 2; dir++) {
			for (;;) {
				const tail = line[line.length - 1];
				const idx = next(tail);
				if (idx < 0) {
					break;
				}
				used[idx] = 1;
				const [p, q] = segs[idx];
				line.push(key(...p) === key(...tail) ? q : p);
			}
			line.reverse();
		}
		lines.push(line);
	}
	return lines;
}

// Ramer-Douglas-Peucker: Punkte weglassen, die kaum von der Linie abweichen.
function simplify(pts, tol) {
	if (pts.length < 3) {
		return pts;
	}
	const [ax, ay] = pts[0];
	const [bx, by] = pts[pts.length - 1];
	const dx = bx - ax;
	const dy = by - ay;
	const len = Math.hypot(dx, dy);
	let max = 0;
	let at = 0;
	for (let i = 1; i < pts.length - 1; i++) {
		// Geschlossener Ring (Anfang = Ende): Abstand zum Anfangspunkt, sonst Abstand zur Sehne.
		const d = len < 1e-6
			? Math.hypot(pts[i][0] - ax, pts[i][1] - ay)
			: Math.abs(dy * pts[i][0] - dx * pts[i][1] + bx * ay - by * ax) / len;
		if (d > max) {
			max = d;
			at = i;
		}
	}
	if (max <= tol) {
		return [pts[0], pts[pts.length - 1]];
	}
	return simplify(pts.slice(0, at + 1), tol).slice(0, -1).concat(simplify(pts.slice(at), tol));
}

const r = (v) => String(Math.round(v * 10) / 10);
let normal = '';
let strong = '';
levels.forEach((s, k) => {
	const d = chain(s)
		.map((line) => simplify(line, 0.45))
		.filter((line) => line.length > 1)
		.map((line) => 'M' + line.map((p) => r(p[0]) + ' ' + r(p[1])).join('L'))
		.join('');
	if ((k + 1) % F.index === 0) {
		strong += d;
	} else {
		normal += d;
	}
});

const svg =
	`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${F.w} ${F.h}" preserveAspectRatio="xMidYMid slice">` +
	`<g fill="none" stroke="#000" stroke-linejoin="round">` +
	`<path vector-effect="non-scaling-stroke" stroke-opacity=".55" stroke-width="1" d="${normal}"/>` +
	`<path vector-effect="non-scaling-stroke" stroke-width="1.5" d="${strong}"/>` +
	`</g></svg>\n`;
const out = join(base, 'assets/img/hoehenlinien.svg');
writeFileSync(out, svg);
console.log('geschrieben:', out, (svg.length / 1024).toFixed(1) + ' KB');

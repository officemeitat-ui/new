/*!
 * ME-IT Logo-Szene (Block meit/logo-szene): Das ME-IT-Logo als 3D-Wolke aus Partikeln.
 *
 * Beim Scrollen verwandelt sich die Wolke Schritt für Schritt: Logo → Schild („sicher“) →
 * Globus („innovativ“) → Person („persönlich“) → wieder Logo. Die Partikel weichen der Maus aus,
 * das Ganze neigt sich leicht zum Mauszeiger.
 *
 * Eigenes WebGL ohne Bibliothek. Startet erst, wenn die Szene in die Nähe des Bildschirms kommt,
 * zeichnet nur, solange sie zu sehen ist, und läuft nur mit Effekten an (<html class="fx">).
 * Ohne WebGL oder mit „Animationen aus“ bleibt das normale Logo als Bild stehen.
 */
(function () {
	'use strict';

	var doc = document;
	var root = doc.documentElement;
	var scenes = doc.querySelectorAll('[data-meit-l3d]');
	if (!scenes.length || !root.classList.contains('fx') || !('IntersectionObserver' in window)) {
		return;
	}

	var TAU = Math.PI * 2;
	var clamp = function (v, a, b) { return v < a ? a : (v > b ? b : v); };
	var smooth = function (a, b, v) { var t = clamp((v - a) / (b - a), 0, 1); return t * t * (3 - 2 * t); };

	/* ------------------------------------------------------------------ Formen abtasten */

	// Zufall mit festem Startwert: jede Seite sieht gleich aus, ohne Flackern beim Neuaufbau.
	function rng(seed) {
		var s = seed >>> 0;
		return function () {
			s = (s + 0x6D2B79F5) >>> 0;
			var t = s;
			t = Math.imul(t ^ (t >>> 15), t | 1);
			t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
			return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
		};
	}

	// Punkte aus einer gezeichneten Form: kräftige Pixel (Umriss) häufig, schwache (Fläche) selten.
	function sampleCanvas(draw, size, n, rand, depth) {
		var c = doc.createElement('canvas');
		c.width = c.height = size;
		var g = c.getContext('2d', { willReadFrequently: true });
		draw(g, size);
		var d = g.getImageData(0, 0, size, size).data;
		var strong = [];
		var weak = [];
		for (var i = 0; i < size * size; i++) {
			var v = d[i * 4];
			if (v > 200) { strong.push(i); } else if (v > 20) { weak.push(i); }
		}
		var out = new Float32Array(n * 3);
		var half = size / 2;
		for (var k = 0; k < n; k++) {
			var list = (weak.length && rand() < 0.07) ? weak : strong;
			var idx = list[(rand() * list.length) | 0];
			var x = (idx % size) + rand();
			var y = ((idx / size) | 0) + rand();
			var px = (x - half) / half;
			out[k * 3] = px;
			out[k * 3 + 1] = -(y - half) / half;
			// leicht gewölbt statt flach: beim Drehen sieht man die Tiefe, der Umriss bleibt scharf
			out[k * 3 + 2] = (1 - px * px) * depth + (rand() - 0.5) * 0.05;
		}
		return out;
	}

	function shield(g, s) {
		var k = s / 200;
		g.scale(k, k);
		g.lineJoin = g.lineCap = 'round';
		var p = new Path2D('M100 14 L166 40 V94 C166 140 136 170 100 186 C64 170 34 140 34 94 V40 Z');
		g.fillStyle = 'rgb(70,0,0)';
		g.fill(p);
		g.strokeStyle = 'rgb(255,0,0)';
		g.lineWidth = 6;
		g.stroke(p);
		g.lineWidth = 9;
		g.stroke(new Path2D('M68 100 L91 123 L134 78'));
	}

	function person(g, s) {
		var k = s / 200;
		g.scale(k, k);
		g.lineJoin = g.lineCap = 'round';
		var head = new Path2D();
		head.arc(100, 66, 34, 0, TAU);
		var body = new Path2D('M30 184 C30 136 62 114 100 114 C138 114 170 136 170 184 Z');
		g.fillStyle = 'rgb(70,0,0)';
		g.fill(head);
		g.fill(body);
		g.strokeStyle = 'rgb(255,0,0)';
		g.lineWidth = 6;
		g.stroke(head);
		g.stroke(body);
	}

	// Globus: Breiten- und Längenkreise, dazu feiner Staub auf der Kugel – echtes 3D.
	function globe(n, rand) {
		var out = new Float32Array(n * 3);
		var R = 0.92;
		var tilt = 0.38;
		var ct = Math.cos(tilt);
		var st = Math.sin(tilt);
		for (var k = 0; k < n; k++) {
			var u = rand();
			var lat;
			var lon;
			if (u < 0.45) {
				lat = (((rand() * 7) | 0) - 3) * (Math.PI / 8);
				lon = rand() * TAU;
			} else if (u < 0.9) {
				lon = ((rand() * 12) | 0) * (Math.PI / 6);
				lat = (rand() - 0.5) * Math.PI;
			} else {
				lat = Math.asin(rand() * 2 - 1);
				lon = rand() * TAU;
			}
			var r = R * (1 + (rand() - 0.5) * 0.012);
			var x = r * Math.cos(lat) * Math.cos(lon);
			var y = r * Math.sin(lat);
			var z = r * Math.cos(lat) * Math.sin(lon);
			out[k * 3] = x;
			out[k * 3 + 1] = y * ct - z * st;
			out[k * 3 + 2] = y * st + z * ct;
		}
		return out;
	}

	// Startwolke: locker verteilt um die Mitte.
	function cloud(n, rand) {
		var out = new Float32Array(n * 3);
		for (var k = 0; k < n; k++) {
			var a = rand() * TAU;
			var b = Math.acos(rand() * 2 - 1);
			var r = 1.1 + Math.pow(rand(), 0.6) * 1.7;
			out[k * 3] = r * Math.sin(b) * Math.cos(a) * 1.25;
			out[k * 3 + 1] = r * Math.cos(b) * 0.7;
			out[k * 3 + 2] = r * Math.sin(b) * Math.sin(a);
		}
		return out;
	}

	// Logo aus dem Original-Bild: Ring und „ME-IT“ in den echten Farben, ohne die kleine Slogan-Zeile.
	function logoPoints(img, n, rand) {
		var W = 400;
		var H = Math.round(W * img.naturalHeight / img.naturalWidth);
		var c = doc.createElement('canvas');
		c.width = W;
		c.height = H;
		var g = c.getContext('2d', { willReadFrequently: true });
		g.drawImage(img, 0, 0, W, H);
		var d = g.getImageData(0, 0, W, H).data;
		var cand = [];
		for (var i = 0; i < W * H; i++) {
			var r = d[i * 4];
			var gr = d[i * 4 + 1];
			var b = d[i * 4 + 2];
			if (d[i * 4 + 3] < 150) { continue; }
			var gray = Math.abs(r - gr) < 24 && Math.abs(gr - b) < 24;
			if (gray && ((i / W) | 0) > H * 0.69) { continue; }
			cand.push(i);
		}
		if (!cand.length) { return null; }
		var pos = new Float32Array(n * 3);
		var col = new Float32Array(n * 3);
		var s = 2 / Math.max(W, H);
		for (var k = 0; k < n; k++) {
			var idx = cand[(rand() * cand.length) | 0];
			var x = (idx % W) + rand();
			var y = ((idx / W) | 0) + rand();
			var lx = (x - W / 2) * s;
			pos[k * 3] = lx;
			pos[k * 3 + 1] = -(y - H / 2) * s;
			pos[k * 3 + 2] = (1 - lx * lx) * 0.2 + (rand() - 0.5) * 0.05;
			col[k * 3] = d[idx * 4] / 255;
			col[k * 3 + 1] = d[idx * 4 + 1] / 255;
			col[k * 3 + 2] = d[idx * 4 + 2] / 255;
		}
		// Ohne Slogan-Zeile sitzt das Logo im Bild zu hoch: auf die Mitte der Punkte setzen.
		// Auf die Mitte der Punkte setzen (das Bild hat ungleiche Ränder).
		var minX = 9, maxX = -9, minY = 9, maxY = -9;
		for (k = 0; k < n; k++) {
			minX = Math.min(minX, pos[k * 3]); maxX = Math.max(maxX, pos[k * 3]);
			minY = Math.min(minY, pos[k * 3 + 1]); maxY = Math.max(maxY, pos[k * 3 + 1]);
		}
		var dx = (minX + maxX) / 2;
		var dy = (minY + maxY) / 2;
		for (k = 0; k < n; k++) { pos[k * 3] -= dx; pos[k * 3 + 1] -= dy; }
		return { pos: pos, col: col };
	}

	/* ------------------------------------------------------------------ Shader */

	var VS = [
		'precision highp float;',
		'attribute vec3 aT0; attribute vec3 aT1; attribute vec3 aT2; attribute vec3 aT3; attribute vec3 aT4;',
		'attribute vec4 aRand; attribute vec3 aCol;',
		'uniform float uFrom, uTo, uF, uTime, uSpin, uScale, uSize, uDist, uExit;',
		'uniform vec2 uRot, uUnit, uOffset, uMouse, uRes;',
		'uniform vec3 uTq1, uTq2;',
		'varying vec3 vCol; varying float vAlpha;',
		'float eq(float a, float b) { return 1.0 - step(0.5, abs(a - b)); }',
		'vec3 rotY(vec3 p, float a) { float c = cos(a), s = sin(a); return vec3(c * p.x + s * p.z, p.y, -s * p.x + c * p.z); }',
		'vec3 rotX(vec3 p, float a) { float c = cos(a), s = sin(a); return vec3(p.x, c * p.y - s * p.z, s * p.y + c * p.z); }',
		'vec3 pick(float i, vec3 g) { return aT0 * eq(i, 0.0) + aT1 * eq(i, 1.0) + aT2 * eq(i, 2.0) + g * eq(i, 3.0) + aT4 * eq(i, 4.0); }',
		'vec3 tint(float i) { vec3 tq = mix(uTq1, uTq2, aRand.w); return mix(tq, aCol, eq(i, 1.0)); }',
		'void main() {',
		'  vec3 g = rotY(aT3, uSpin);',
		// Jeder Partikel startet etwas versetzt: die Form „fließt“ statt zu springen.
		'  float f = smoothstep(0.0, 1.0, clamp((uF - aRand.x * 0.35) / 0.65, 0.0, 1.0));',
		'  vec3 p = mix(pick(uFrom, g), pick(uTo, g), f);',
		'  vec3 dir = normalize(aRand.xyz * 2.0 - 1.0 + 0.0001);',
		'  p += dir * sin(f * 3.14159) * 0.36;',
		'  p += 0.014 * vec3(sin(uTime * 1.1 + aRand.y * 40.0), cos(uTime * 0.9 + aRand.z * 40.0), sin(uTime * 0.7 + aRand.x * 40.0));',
		// Ausgang: Das Logo zerstiebt nach außen und zum Betrachter hin.
		'  float ex = uExit * uExit * (3.0 - 2.0 * uExit);',
		'  p += dir * ex * (0.5 + aRand.y * 1.1);',
		'  p.z += ex * aRand.w * 1.4;',
		'  p = rotX(rotY(p, uRot.x), uRot.y) * uScale;',
		'  float persp = uDist / (uDist - p.z);',
		'  vec2 ndc = p.xy * persp * uUnit + uOffset;',
		// Der Maus ausweichen (in Bildschirm-Pixeln gerechnet).
		'  vec2 dp = (ndc - uMouse) * 0.5 * uRes;',
		'  float dist = length(dp);',
		'  float push = (1.0 - smoothstep(0.0, 120.0, dist)) * 34.0;',
		'  ndc += (dp / max(dist, 0.001)) * push * 2.0 / uRes;',
		'  gl_Position = vec4(ndc, 0.0, 1.0);',
		'  gl_PointSize = uSize * persp * (0.65 + aRand.z * 0.7);',
		'  vCol = mix(tint(uFrom), tint(uTo), f);',
		'  float cl = (1.0 - eq(uFrom, 0.0) * (1.0 - f)) * (1.0 - eq(uTo, 0.0) * f);',
		'  vAlpha = (0.55 + 0.45 * cl) * clamp(0.75 + p.z * 0.35, 0.35, 1.0) * (1.0 - smoothstep(0.15, 0.95, uExit));',
		'}'
	].join('\n');

	var FS = [
		'precision mediump float;',
		'varying vec3 vCol; varying float vAlpha;',
		'uniform float uGlow;',
		'void main() {',
		'  vec2 c = gl_PointCoord - 0.5;',
		'  float r = length(c);',
		'  float a = smoothstep(0.5, 0.2 - uGlow * 0.2, r) * vAlpha;',
		'  if (a < 0.01) discard;',
		'  gl_FragColor = vec4(vCol * a, a);',
		'}'
	].join('\n');

	function shader(gl, type, src) {
		var s = gl.createShader(type);
		gl.shaderSource(s, src);
		gl.compileShader(s);
		if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) {
			if (window.console) { window.console.warn('ME-IT Logo-Szene:', gl.getShaderInfoLog(s)); }
			return null;
		}
		return s;
	}

	function rgb(str, fallback) {
		var m = String(str || '').match(/(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/);
		var v = m ? [+m[1], +m[2], +m[3]] : fallback;
		return [v[0] / 255, v[1] / 255, v[2] / 255];
	}

	/* ------------------------------------------------------------------ Szene */

	function start(scene) {
		var stage = scene.querySelector('[data-l3d-stage]');
		var cards = Array.prototype.slice.call(scene.querySelectorAll('[data-l3d-card]'));
		var img = scene.querySelector('[data-l3d-logo]');
		if (!stage || !img || cards.length < 2) { return; }

		var canvas = doc.createElement('canvas');
		canvas.className = 'meit-l3d__canvas';
		canvas.setAttribute('aria-hidden', 'true');
		var gl = canvas.getContext('webgl', { antialias: false, alpha: true, premultipliedAlpha: true, powerPreference: 'low-power' }) ||
			canvas.getContext('experimental-webgl');
		if (!gl) { return; }

		var vs = shader(gl, gl.VERTEX_SHADER, VS);
		var fs = shader(gl, gl.FRAGMENT_SHADER, FS);
		if (!vs || !fs) { return; }
		var prog = gl.createProgram();
		gl.attachShader(prog, vs);
		gl.attachShader(prog, fs);
		gl.linkProgram(prog);
		if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) { return; }
		gl.useProgram(prog);

		var small = window.matchMedia('(max-width: 56.25em)').matches;
		var cores = navigator.hardwareConcurrency || 4;
		var N = small ? (cores >= 6 ? 6500 : 4500) : 13000;
		var rand = rng(20240611);

		var logo = logoPoints(img, N, rand);
		if (!logo) { return; }
		var targets = [
			cloud(N, rand),
			logo.pos,
			sampleCanvas(shield, 200, N, rand, 0.24),
			globe(N, rand),
			sampleCanvas(person, 200, N, rand, 0.24)
		];
		// Schild und Person etwas kleiner als das Logo, der Globus sitzt dazwischen.
		[2, 4].forEach(function (t) { for (var i = 0; i < targets[t].length; i++) { targets[t][i] *= 0.86; } });
		var rnd = new Float32Array(N * 4);
		for (var i = 0; i < N * 4; i++) { rnd[i] = rand(); }

		// Farben: heller Stil → kräftiges Türkis auf Weiß; dunkler Stil → leuchtend mit Glanz.
		var css = window.getComputedStyle(scene);
		var dark = (css.getPropertyValue('--l3d-dark') || '').trim() === '1';
		if (dark) {
			// Das graue „IT“ des Logos ginge auf Dunkel unter: Grautöne werden helles Silber.
			for (var j = 0; j < logo.col.length; j += 3) {
				var mx = Math.max(logo.col[j], logo.col[j + 1], logo.col[j + 2]);
				if (mx - Math.min(logo.col[j], logo.col[j + 1], logo.col[j + 2]) < 0.12) {
					logo.col[j] = logo.col[j + 1] = logo.col[j + 2] = 0.72 + mx * 0.22;
				}
			}
		}

		function attr(name, data, size) {
			var loc = gl.getAttribLocation(prog, name);
			if (loc < 0) { return; }
			var b = gl.createBuffer();
			gl.bindBuffer(gl.ARRAY_BUFFER, b);
			gl.bufferData(gl.ARRAY_BUFFER, data, gl.STATIC_DRAW);
			gl.enableVertexAttribArray(loc);
			gl.vertexAttribPointer(loc, size, gl.FLOAT, false, 0, 0);
		}
		targets.forEach(function (t, k) { attr('aT' + k, t, 3); });
		attr('aRand', rnd, 4);
		attr('aCol', logo.col, 3);

		var U = {};
		['uFrom', 'uTo', 'uF', 'uExit', 'uTime', 'uSpin', 'uScale', 'uSize', 'uDist', 'uRot', 'uUnit', 'uOffset', 'uMouse', 'uRes', 'uTq1', 'uTq2', 'uGlow'].forEach(function (n) {
			U[n] = gl.getUniformLocation(prog, n);
		});

		var tq1 = rgb(css.getPropertyValue('--l3d-tq1'), dark ? [64, 220, 230] : [0, 150, 168]);
		var tq2 = rgb(css.getPropertyValue('--l3d-tq2'), dark ? [150, 238, 244] : [3, 190, 204]);
		gl.uniform3fv(U.uTq1, tq1);
		gl.uniform3fv(U.uTq2, tq2);
		gl.uniform1f(U.uGlow, dark ? 1 : 0);
		gl.uniform1f(U.uDist, 4.2);
		gl.disable(gl.DEPTH_TEST);
		gl.enable(gl.BLEND);
		if (dark) {
			gl.blendFunc(gl.ONE, gl.ONE);
		} else {
			gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
		}

		stage.appendChild(canvas);

		var W = 0;
		var H = 0;
		var dpr = 1;
		var wide = true;
		function resize() {
			dpr = Math.min(window.devicePixelRatio || 1, small ? 2 : 1.75);
			W = stage.clientWidth;
			H = stage.clientHeight;
			wide = W > 900;
			canvas.width = Math.round(W * dpr);
			canvas.height = Math.round(H * dpr);
			gl.viewport(0, 0, canvas.width, canvas.height);
			gl.uniform2f(U.uRes, canvas.width, canvas.height);
			gl.uniform1f(U.uSize, (wide ? 2.2 : 2.1) * dpr * (dark ? 1.15 : 1));
		}
		resize();

		/* Fortschritt aus den Textkarten: Karte k in der Bildschirmmitte = Form k+1. */
		var target = 0;
		var shown = 0;
		var exitTarget = 0;
		var exitShown = 0;
		function measure() {
			var vh = window.innerHeight;
			var vc = vh / 2;
			var last = cards.length - 1;
			// Das Schluss-Logo steht fertig, sobald die letzte Karte oben angekommen ist – die Bühne steht dann noch.
			var centers = cards.map(function (c, i) { var r = c.getBoundingClientRect(); return i === last ? r.top + vh * 0.35 : r.top + r.height / 2; });
			// Ausgang: Erst wenn der Abschnitt nach oben wegscrollt, zerstiebt das Logo (vorher steht es ruhig).
			exitTarget = clamp((vh - scene.getBoundingClientRect().bottom) / (vh * 0.6), 0, 1);
			if (vc <= centers[0]) {
				target = 1 - clamp((centers[0] - vc) / (window.innerHeight * 0.95), 0, 1);
				return;
			}
			if (vc >= centers[last]) {
				target = last + 1;
				return;
			}
			for (var k = 0; k < last; k++) {
				if (vc < centers[k + 1]) {
					target = k + 1 + smooth(0.22, 0.78, (vc - centers[k]) / (centers[k + 1] - centers[k]));
					return;
				}
			}
		}

		var SEQ = [0, 1, 2, 3, 4, 1];
		var mouse = { x: 9, y: 9, tx: 9, ty: 9, rx: 0, ry: 0 };
		var running = false;
		var visible = false;
		var raf = 0;
		var t0 = performance.now();
		var spin = 0;
		var last = t0;

		function frame(now) {
			raf = 0;
			var dt = Math.min(0.05, (now - last) / 1000);
			last = now;
			var t = (now - t0) / 1000;
			shown += (target - shown) * Math.min(1, dt * 5);
			exitShown += (exitTarget - exitShown) * Math.min(1, dt * 6);
			var s = clamp(shown, 0, SEQ.length - 1);
			var k = Math.min(Math.floor(s), SEQ.length - 2);
			var f = s - k;

			// Desktop: Form rechts neben dem Text, zum Schluss groß in der Mitte. Handy: oben.
			var fin = smooth(4, 5, s);
			var px = Math.min(wide ? Math.min(W * 0.21, H * 0.36) : Math.min(W * 0.4, H * 0.22), 420) * (1 + fin * (wide ? 0.25 : 0));
			gl.uniform2f(U.uUnit, 2 * px / W, 2 * px / H);
			gl.uniform2f(U.uOffset, wide ? 0.44 * (1 - fin) : 0, wide ? 0 : 0.42 * (1 - fin));
			gl.uniform1f(U.uScale, 1);

			// Globus dreht sich, solange er zu sehen ist.
			var gw = (SEQ[k] === 3 ? 1 - f : 0) + (SEQ[k + 1] === 3 ? f : 0);
			spin += dt * (0.25 + gw * 0.45);

			mouse.x += (mouse.tx - mouse.x) * Math.min(1, dt * 8);
			mouse.y += (mouse.ty - mouse.y) * Math.min(1, dt * 8);
			var inside = Math.abs(mouse.tx) < 2;
			mouse.rx += ((inside ? mouse.tx : 0) - mouse.rx) * Math.min(1, dt * 2.5);
			mouse.ry += ((inside ? mouse.ty : 0) - mouse.ry) * Math.min(1, dt * 2.5);
			gl.uniform2f(U.uRot, Math.sin(t * 0.32) * 0.26 + mouse.rx * 0.35, Math.sin(t * 0.23) * 0.07 - mouse.ry * 0.18);
			gl.uniform2f(U.uMouse, mouse.x, mouse.y);
			gl.uniform1f(U.uFrom, SEQ[k]);
			gl.uniform1f(U.uTo, SEQ[k + 1]);
			gl.uniform1f(U.uF, f);
			gl.uniform1f(U.uExit, exitShown);
			gl.uniform1f(U.uTime, t);
			gl.uniform1f(U.uSpin, spin);

			gl.clearColor(0, 0, 0, 0);
			gl.clear(gl.COLOR_BUFFER_BIT);
			gl.drawArrays(gl.POINTS, 0, N);

			if (!scene.classList.contains('is-gl')) { scene.classList.add('is-gl'); }
			if (running) { raf = window.requestAnimationFrame(frame); }
		}

		function play() {
			var on = visible && !doc.hidden && root.classList.contains('fx');
			if (on && !running) {
				running = true;
				last = performance.now();
				measure();
				if (!raf) { raf = window.requestAnimationFrame(frame); }
			} else if (!on) {
				running = false;
			}
		}

		new IntersectionObserver(function (es) {
			visible = es[0].isIntersecting;
			play();
		}, { rootMargin: '10% 0px' }).observe(scene);
		doc.addEventListener('visibilitychange', play);
		window.addEventListener('scroll', measure, { passive: true });
		window.addEventListener('resize', function () { resize(); measure(); });

		// Schalter „Animationen aus“: Szene anhalten und das Bild zeigen.
		if ('MutationObserver' in window) {
			new MutationObserver(function () {
				if (root.classList.contains('fx')) {
					canvas.style.display = '';
					play();
				} else {
					running = false;
					scene.classList.remove('is-gl');
					canvas.style.display = 'none';
				}
			}).observe(root, { attributes: true, attributeFilter: ['class'] });
		}

		stage.addEventListener('pointermove', function (e) {
			if (e.pointerType === 'touch') { return; }
			var r = canvas.getBoundingClientRect();
			mouse.tx = ((e.clientX - r.left) / r.width) * 2 - 1;
			mouse.ty = -(((e.clientY - r.top) / r.height) * 2 - 1);
		}, { passive: true });
		// Die Textkarten liegen über der Bühne: Mausbewegung auch dort mitnehmen.
		scene.addEventListener('pointermove', function (e) {
			if (e.pointerType === 'touch' || e.target === canvas) { return; }
			var r = canvas.getBoundingClientRect();
			mouse.tx = ((e.clientX - r.left) / r.width) * 2 - 1;
			mouse.ty = -(((e.clientY - r.top) / r.height) * 2 - 1);
		}, { passive: true });
		// Maus weg: Ausweich-Punkt sofort entfernen (nicht quer durch die Form ziehen).
		scene.addEventListener('pointerleave', function () { mouse.tx = mouse.x = 9; mouse.ty = mouse.y = 9; });

		canvas.addEventListener('webglcontextlost', function (e) {
			e.preventDefault();
			running = false;
			scene.classList.remove('is-gl');
		});

		play();
	}

	/* Erst laden, wenn die Szene näher kommt: Bild fertig, dann Formen berechnen. */
	var io = new IntersectionObserver(function (entries) {
		entries.forEach(function (en) {
			if (!en.isIntersecting) { return; }
			io.unobserve(en.target);
			var scene = en.target;
			var img = scene.querySelector('[data-l3d-logo]');
			var go = function () {
				var run = function () { try { start(scene); } catch (err) { if (window.console) { window.console.warn('ME-IT Logo-Szene:', err); } } };
				if ('requestIdleCallback' in window) { window.requestIdleCallback(run, { timeout: 600 }); } else { window.setTimeout(run, 30); }
			};
			if (img && !img.complete) {
				img.addEventListener('load', go, { once: true });
				img.loading = 'eager';
			} else {
				go();
			}
		});
	}, { rootMargin: '120% 0px' });
	Array.prototype.forEach.call(scenes, function (s) { io.observe(s); });
}());

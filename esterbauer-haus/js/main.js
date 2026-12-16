/* Esterbauer Holzbau – Interaktionen (ohne Abhängigkeiten) */
(() => {
  'use strict';

  const doc = document.documentElement;
  doc.classList.remove('no-js');
  doc.classList.add('js');

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const clamp = (v, min, max) => Math.min(max, Math.max(min, v));
  const smooth = (a, b, v) => { const t = clamp((v - a) / (b - a), 0, 1); return t * t * (3 - 2 * t); };
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
  const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
  const mobileMQ = matchMedia('(max-width: 760px)');
  const hasIO = 'IntersectionObserver' in window;

  $$('[data-year]').forEach((el) => { el.textContent = String(new Date().getFullYear()); });

  /* =======================================================
     Eröffnung: „Holz.“ – Zoom in das „l“, dann Triptychon
     ======================================================= */
  const open = $('[data-open]');
  const O = { ready: false, isStatic: false, ox: 0, oy: 0, sEnd: 70, sSwitch: 12, lastP: -1, stem: null };
  const stage = $('[data-open-stage]');
  const svg = $('[data-open-svg]');
  const clipText = $('[data-open-clip]');
  const woodText = $('[data-open-wood]');
  const stemRect = $('[data-open-stem]');
  const woodPattern = $('[data-wood-pattern]');
  const woodImg = $('[data-wood-img]');
  const openImgs = $$('[data-open-img]');
  const tri = $('[data-tri]');
  const tps = tri ? $$('.tp', tri) : [];
  const pre = $('[data-open-pre]');
  const scrollHint = $('[data-open-scroll]');

  // Lage des Grundstrichs im „l“ relativ zu Glyphen-Ursprung und Grundlinie (in em)
  function measureStem() {
    try {
      const ref = 200;
      const w = 200; const h = 300;
      const c = document.createElement('canvas');
      c.width = w; c.height = h;
      const ctx = c.getContext('2d', { willReadFrequently: true });
      ctx.font = `400 ${ref}px "Instrument Serif", Georgia, serif`;
      ctx.textBaseline = 'alphabetic';
      const bx = 60; const by = 230;
      ctx.fillText('l', bx, by);
      const data = ctx.getImageData(0, 0, w, h).data;
      const ink = (x, y) => data[(y * w + x) * 4 + 3] > 128;
      let top = -1; let bottom = -1;
      for (let y = 0; y < h; y += 1) {
        for (let x = 0; x < w; x += 1) {
          if (ink(x, y)) { if (top < 0) top = y; bottom = y; break; }
        }
      }
      if (top < 0) return null;
      const mid = Math.round((top + bottom) / 2);
      let l = -1; let r = -1;
      for (let x = 0; x < w; x += 1) if (ink(x, mid)) { if (l < 0) l = x; r = x; }
      if (l < 0) return null;
      const sx = Math.round((l + r) / 2);
      let st = -1; let sb = -1;
      for (let y = 0; y < h; y += 1) if (ink(sx, y)) { if (st < 0) st = y; sb = y; }
      return {
        dx: ((l + r + 1) / 2 - bx) / ref,
        cy: ((st + sb + 1) / 2 - by) / ref,
        w: (r - l + 1) / ref,
        h: (sb - st + 1) / ref,
        top: (top - by) / ref
      };
    } catch (err) {
      return null;
    }
  }

  function layoutOpening() {
    if (!open || !stage || !svg || !woodText || !tri) return;
    O.isStatic = reduceMotion.matches;
    open.classList.toggle('is-static', O.isStatic);
    if (O.isStatic) {
      tri.classList.add('is-on');
      tri.style.setProperty('--band', '1');
      return;
    }
    const sr = stage.getBoundingClientRect();
    const W = Math.max(1, Math.round(sr.width));
    const H = Math.max(1, Math.round(sr.height));
    svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
    [woodPattern, woodImg].forEach((el) => { el.setAttribute('width', W); el.setAttribute('height', H); });

    // Bilder exakt wie die Felder des Triptychons anordnen
    openImgs.forEach((img, i) => {
      const tp = tps[i];
      if (!tp) return;
      const r = tp.getBoundingClientRect();
      img.setAttribute('x', (r.left - sr.left).toFixed(2));
      img.setAttribute('y', (r.top - sr.top).toFixed(2));
      img.setAttribute('width', r.width.toFixed(2));
      img.setAttribute('height', r.height.toFixed(2));
    });

    // Schriftgröße: Wort füllt ~72 % (mobil 86 %) der Breite, höchstens ~58 % der Höhe
    const texts = [clipText, woodText];
    texts.forEach((t) => {
      t.removeAttribute('transform');
      t.setAttribute('font-size', '100');
      t.setAttribute('x', String(W / 2));
      t.setAttribute('y', '100');
    });
    const len100 = woodText.getComputedTextLength() || 210;
    const stem = O.stem || { dx: 0.11, cy: -0.36, w: 0.07, h: 0.72, top: -0.72 };
    const inkH = Math.abs(stem.top) || 0.72;
    const k = W < 700 ? 0.86 : 0.72;
    const fs = Math.min((k * W) / (len100 / 100), (0.58 * H) / inkH);
    const base = H / 2 + (inkH * fs) / 2 + H * 0.02;
    texts.forEach((t) => { t.setAttribute('font-size', fs.toFixed(2)); t.setAttribute('y', base.toFixed(2)); });

    // Zoom-Ursprung: Mitte des Grundstrichs im „l“ (3. Zeichen)
    let lx;
    try { lx = woodText.getStartPositionOfChar(2).x; } catch (err) { lx = W / 2 - 0.1 * fs; }
    O.ox = lx + stem.dx * fs;
    O.oy = base + stem.cy * fs;
    const sw = Math.max(1, stem.w * fs);
    const sh = Math.max(1, stem.h * fs);
    O.sEnd = clamp(Math.max((2 * Math.max(O.ox, W - O.ox)) / sw, (2 * Math.max(O.oy, H - O.oy)) / sh) * 1.12, 20, 600);

    // Sehr große Schrift zeichnen Browser nicht zuverlässig: Sobald nur noch der Grundstrich
    // im Bild ist, übernimmt ein Rechteck in Strichbreite die Maske.
    if (stemRect) {
      stemRect.setAttribute('x', (O.ox - sw / 2).toFixed(2));
      stemRect.setAttribute('y', (O.oy - sh / 2).toFixed(2));
      stemRect.setAttribute('width', sw.toFixed(2));
      stemRect.setAttribute('height', sh.toFixed(2));
      let left = 0.12 * fs; let right = 0.16 * fs;
      try {
        left = Math.max(1, O.ox - woodText.getEndPositionOfChar(1).x);
        right = Math.max(1, woodText.getStartPositionOfChar(3).x - O.ox);
      } catch (err) { /* Schätzwerte behalten */ }
      const top = Math.max(1, O.oy - (base + stem.top * fs));
      const bottom = Math.max(1, base - O.oy);
      O.sSwitch = Math.min(O.sEnd * 0.8, Math.max(O.ox / left, (W - O.ox) / right, O.oy / top, (H - O.oy) / bottom, 3) * 1.15);
    }
    O.lastP = -1;
  }

  function updateOpening() {
    if (!open || !O.ready || O.isStatic) return;
    const r = open.getBoundingClientRect();
    const dist = open.offsetHeight - innerHeight;
    const p = dist > 0 ? clamp(-r.top / dist, 0, 1) : 1;
    if (Math.abs(p - O.lastP) < 0.0005) return;
    O.lastP = p;

    const fade = 1 - clamp((p - 0.02) / 0.12, 0, 1);
    pre.style.opacity = fade.toFixed(3);
    scrollHint.style.opacity = fade.toFixed(3);
    scrollHint.style.visibility = fade < 0.02 ? 'hidden' : '';

    const wood = 1 - smooth(0.05, 0.2, p);
    woodText.style.opacity = wood.toFixed(3);
    woodText.style.visibility = wood < 0.01 ? 'hidden' : '';

    const t = clamp((p - 0.08) / 0.5, 0, 1);
    const e = t * t * (3 - 2 * t);
    const s = Math.pow(O.sEnd, e);
    const tr = `translate(${O.ox.toFixed(2)} ${O.oy.toFixed(2)}) scale(${s.toFixed(4)}) translate(${(-O.ox).toFixed(2)} ${(-O.oy).toFixed(2)})`;
    const useRect = !!stemRect && s >= O.sSwitch;
    clipText.style.display = useRect ? 'none' : '';
    if (stemRect) {
      stemRect.style.display = useRect ? 'inline' : 'none';
      stemRect.setAttribute('transform', tr);
    }
    if (!useRect) clipText.setAttribute('transform', tr);
    if (wood > 0) woodText.setAttribute('transform', tr);

    const done = t >= 1;
    tri.classList.toggle('is-on', done);
    svg.style.visibility = done ? 'hidden' : '';
    const band = clamp((p - 0.6) / 0.22, 0, 1);
    tri.style.setProperty('--band', (1 - Math.pow(1 - band, 3)).toFixed(3));
  }

  if (open) {
    scrollHint?.addEventListener('click', (e) => {
      if (O.isStatic || !O.ready) return;
      e.preventDefault();
      const dist = open.offsetHeight - innerHeight;
      const top = open.getBoundingClientRect().top + scrollY + dist * 0.86;
      window.scrollTo({ top, behavior: 'smooth' });
    });
    const fontLoad = document.fonts && document.fonts.load
      ? Promise.race([document.fonts.load('400 100px "Instrument Serif"'), new Promise((res) => setTimeout(res, 2500))])
      : Promise.resolve();
    fontLoad.catch(() => {}).then(() => {
      O.stem = measureStem();
      layoutOpening();
      O.ready = true;
      open.classList.add('is-ready');
      frame();
    });
  }

  /* =======================================================
     Kopfzeile, Dropdowns, Menü
     ======================================================= */
  const header = $('[data-header]');
  const progress = $('[data-progress]');
  const menuBtn = $('[data-menu-toggle]');
  const menu = $('[data-menu]');
  const menuLabel = $('[data-menu-label]');
  const dds = $$('[data-dd]');
  const mbar = $('[data-mbar]');
  let contactVisible = false;
  let inOpening = !!open;
  let lastY = scrollY;

  function updateMbar() {
    if (!mbar) return;
    mbar.classList.toggle('is-hidden', inOpening || contactVisible || !!(menu && !menu.hidden));
  }

  function setDD(dd, isOpen) {
    dd.classList.toggle('is-open', isOpen);
    $('.dd__btn', dd).setAttribute('aria-expanded', String(isOpen));
  }
  dds.forEach((dd) => {
    const btn = $('.dd__btn', dd);
    btn.addEventListener('click', () => {
      const willOpen = !dd.classList.contains('is-open');
      dds.forEach((d) => setDD(d, false));
      setDD(dd, willOpen);
    });
    dd.addEventListener('focusout', (e) => { if (!dd.contains(e.relatedTarget)) setDD(dd, false); });
    dd.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && dd.classList.contains('is-open')) { setDD(dd, false); btn.focus(); }
    });
    dd.addEventListener('mouseenter', () => { if (finePointer.matches) btn.setAttribute('aria-expanded', 'true'); });
    dd.addEventListener('mouseleave', () => { if (finePointer.matches) setDD(dd, false); });
    $$('a', dd).forEach((a) => a.addEventListener('click', () => { setDD(dd, false); a.blur(); }));
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-dd]')) dds.forEach((d) => setDD(d, false));
  });

  function setMenu(isOpen) {
    if (!menu) return;
    menu.hidden = !isOpen;
    menuBtn.setAttribute('aria-expanded', String(isOpen));
    if (menuLabel) menuLabel.textContent = isOpen ? 'Schließen' : 'Menü';
    document.body.classList.toggle('is-locked', isOpen);
    header.classList.remove('is-hidden');
    dds.forEach((d) => setDD(d, false));
    if (isOpen) $('a', menu)?.focus({ preventScroll: true });
    updateMbar();
  }
  menuBtn?.addEventListener('click', () => setMenu(menu.hidden));
  menu?.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && menu && !menu.hidden) { setMenu(false); menuBtn.focus(); }
  });

  function updateHeader(y) {
    const openEnd = open ? open.offsetTop + open.offsetHeight - innerHeight : 0;
    const delta = y - lastY;
    if (!menu || menu.hidden) {
      if (y > openEnd + 160 && delta > 6) {
        header.classList.add('is-hidden');
        dds.forEach((d) => setDD(d, false));
      } else if (delta < -6 || y <= openEnd + 160) {
        header.classList.remove('is-hidden');
      }
    }
    lastY = y;
    const nowInOpening = !!open && y < openEnd + innerHeight * 0.3;
    if (nowInOpening !== inOpening) { inOpening = nowInOpening; updateMbar(); }
    const max = doc.scrollHeight - innerHeight;
    if (progress) progress.style.transform = `scaleX(${max > 0 ? clamp(y / max, 0, 1).toFixed(4) : 0})`;
  }

  /* =======================================================
     Einblenden, Zähler, Überschriften Wort für Wort
     ======================================================= */
  function splitWords(el) {
    let i = 0;
    const walk = (node) => {
      Array.from(node.childNodes).forEach((child) => {
        if (child.nodeType === 3) {
          const frag = document.createDocumentFragment();
          child.textContent.split(/(\s+)/).forEach((part) => {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
            const w = document.createElement('span');
            w.className = 'w';
            const inner = document.createElement('span');
            inner.textContent = part;
            inner.style.setProperty('--i', String(i));
            i += 1;
            w.appendChild(inner);
            frag.appendChild(w);
          });
          child.replaceWith(frag);
        } else if (child.nodeType === 1 && child.tagName !== 'BR') {
          walk(child);
        }
      });
    };
    walk(el);
  }

  const revealIO = hasIO ? new IntersectionObserver((entries, io) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) { entry.target.classList.add('is-in'); io.unobserve(entry.target); }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' }) : null;
  $$('.rise').forEach((el) => { if (!reduceMotion.matches) splitWords(el); });
  $$('.reveal, .rise').forEach((el) => (revealIO ? revealIO.observe(el) : el.classList.add('is-in')));

  function countUp(el) {
    const target = Number(el.dataset.count);
    if (!target || reduceMotion.matches) return;
    const dur = 1600;
    const t0 = performance.now();
    const step = (now) => {
      const k = clamp((now - t0) / dur, 0, 1);
      el.textContent = String(Math.round(target * (1 - Math.pow(1 - k, 3))));
      if (k < 1) requestAnimationFrame(step);
    };
    el.textContent = '0';
    requestAnimationFrame(step);
  }
  if (hasIO) {
    const countIO = new IntersectionObserver((entries, io) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) { countUp(entry.target); io.unobserve(entry.target); }
      });
    }, { threshold: 0.6 });
    $$('[data-count]').forEach((el) => countIO.observe(el));
  }

  /* =======================================================
     Projekt-Check (4 Schritte) + Vorbelegung
     ======================================================= */
  const OFFICE = 'office@esterbauer-haus.com';
  const check = $('[data-check]');
  const C = { cur: 0, cfg: '' };
  let prefill = () => {};

  if (check) {
    const stepEls = $$('[data-check-step]', check);
    const last = stepEls.length - 1;
    const bars = $$('.check__prog i', check);
    const noEl = $('[data-check-no]', check);
    const back = $('[data-check-back]', check);
    const skip = $('[data-check-skip]', check);
    const nextLabel = $('[data-check-next-label]', check);
    const status = $('[data-check-status]', check);
    const catalogRow = $('[data-catalog-fields]', check);
    const cfgEl = $('[data-check-cfg]', check);
    const message = $('[data-message]', check);
    const katalogBox = $$('input[name="wunsch"]', check).find((c) => c.value === 'Katalog');

    const setStatus = (text, kind) => {
      status.textContent = text;
      status.classList.toggle('is-error', kind === 'error');
      status.classList.toggle('is-ok', kind === 'ok');
    };

    const goStep = (n, focus = false) => {
      C.cur = clamp(n, 0, last);
      stepEls.forEach((s, i) => { s.hidden = i !== C.cur; s.classList.toggle('is-on', i === C.cur); });
      bars.forEach((b, i) => b.classList.toggle('is-on', i <= C.cur));
      noEl.textContent = String(C.cur + 1);
      back.hidden = C.cur === 0;
      skip.hidden = C.cur === last;
      nextLabel.textContent = C.cur === last ? 'Anfrage senden' : 'Weiter';
      setStatus('', null);
      if (focus) $('input, textarea', stepEls[C.cur])?.focus({ preventScroll: true });
    };

    const syncCatalog = () => {
      const on = !!(katalogBox && katalogBox.checked);
      catalogRow.hidden = !on;
      $$('[data-catalog-required]', check).forEach((f) => {
        f.required = on;
        const lbl = f.closest('.fld')?.querySelector('span');
        if (lbl && f.name === 'nachname') lbl.textContent = on ? 'Nachname *' : 'Nachname';
      });
    };

    const setChip = (name, value) => {
      if (!value) return;
      const box = $$(`input[name="${name}"]`, check).find((c) => c.value === value);
      if (box) box.checked = true;
    };

    prefill = ({ want = '', project = '', msg = '', cfg = '' } = {}) => {
      setChip('wunsch', want);
      setChip('vorhaben', project);
      syncCatalog();
      if (cfg) {
        C.cfg = cfg;
        cfgEl.textContent = `Ihre Auswahl im Projektfolder: ${cfg}`;
        cfgEl.hidden = false;
      }
      if (msg && !message.value.includes(msg)) message.value = message.value ? `${message.value}\n${msg}` : msg;
      if (want === 'Katalog' || want === 'Rückruf' || cfg || msg) goStep(last);
      else if (project) goStep(0);
    };

    back.addEventListener('click', () => goStep(C.cur - 1, true));
    skip.addEventListener('click', () => goStep(last, true));
    check.addEventListener('change', (e) => { if (e.target.name === 'wunsch') syncCatalog(); });
    check.addEventListener('input', (e) => {
      const t = e.target;
      t.removeAttribute('aria-invalid');
      t.closest('.fld')?.classList.remove('is-invalid');
      t.closest('.consent')?.classList.remove('is-invalid');
      if (t.matches('[data-reach]')) {
        $$('[data-reach]', check).forEach((f) => { f.removeAttribute('aria-invalid'); f.closest('.fld').classList.remove('is-invalid'); });
      }
    });

    const markInvalid = (field) => {
      field.setAttribute('aria-invalid', 'true');
      (field.closest('.fld') || field.closest('.consent'))?.classList.add('is-invalid');
    };

    check.addEventListener('submit', (e) => {
      e.preventDefault();
      if (C.cur < last) { goStep(C.cur + 1, true); return; }

      const data = new FormData(check);
      const get = (key) => String(data.get(key) || '').trim();
      const invalid = [];
      const email = $('input[name="email"]', check);
      if (!get('email') && !get('telefon')) $$('[data-reach]', check).forEach((f) => invalid.push(f));
      else if (get('email') && !email.checkValidity()) invalid.push(email);
      $$('[data-catalog-required]', check).forEach((f) => { if (f.required && !f.value.trim()) invalid.push(f); });
      const consent = $('input[name="datenschutz"]', check);
      if (!consent.checked) invalid.push(consent);

      if (invalid.length) {
        invalid.forEach(markInvalid);
        const parts = [];
        if (invalid.some((f) => f.matches('[data-reach]'))) parts.push('eine gültige E-Mail-Adresse oder Telefonnummer');
        if (invalid.some((f) => f.matches('[data-catalog-required]'))) parts.push('Name und Adresse für den Katalogversand');
        if (invalid.includes(consent)) parts.push('Ihre Zustimmung zur Datenverarbeitung');
        const list = parts.length > 1 ? `${parts.slice(0, -1).join(', ')} und ${parts[parts.length - 1]}` : parts[0];
        setStatus(`Bitte ergänzen Sie noch ${list}.`, 'error');
        invalid[0].focus();
        return;
      }

      const vorhaben = data.getAll('vorhaben');
      const wunsch = data.getAll('wunsch');
      const name = [get('vorname'), get('nachname')].filter(Boolean).join(' ');
      const lines = [
        'Projekt-Check über die Website', '',
        `Bauvorhaben: ${vorhaben.length ? vorhaben.join(', ') : '–'}`,
        `Grundstück: ${get('grundstueck') || '–'}${get('ort') ? ` (${get('ort')})` : ''}`,
        `Start: ${get('start') || '–'}`,
        `Nächster Schritt: ${wunsch.length ? wunsch.join(', ') : '–'}`,
        C.cfg ? `Projektfolder: ${C.cfg}` : null,
        '',
        `Name: ${name || '–'}`,
        get('email') ? `E-Mail: ${get('email')}` : null,
        get('telefon') ? `Telefon: ${get('telefon')}` : null,
        wunsch.includes('Katalog') ? `Adresse für den Katalog: ${get('strasse')}, ${get('plzort')}` : null,
        get('nachricht') ? `\nNachricht:\n${get('nachricht')}` : null
      ].filter((line) => line !== null);
      const subject = `Anfrage über die Website${vorhaben.length ? ` – ${vorhaben.join(', ')}` : ''}`;
      setStatus('Danke! Ihr E-Mail-Programm öffnet sich mit der vorbereiteten Anfrage – bitte dort noch auf „Senden“ klicken.', 'ok');
      window.location.href = `mailto:${OFFICE}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(lines.join('\n'))}`;
    });

    syncCatalog();
    goStep(0);
  }

  $$('[data-want], [data-project]').forEach((a) => {
    a.addEventListener('click', () => prefill({ want: a.dataset.want || '', project: a.dataset.project || '' }));
  });

  function toContact() {
    $('#kontakt')?.scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth', block: 'start' });
  }

  /* =======================================================
     Projektfolder-Konfigurator
     ======================================================= */
  const config = $('[data-config]');
  const SIZES = { efh: [116, 139, 164], bungalow: [95, 105] };
  const TYPE_LABEL = { efh: 'Einfamilienhaus', bungalow: 'Bungalow' };
  const ROOF_LABEL = { flachdach: 'Flachdach', pultdach: 'Pultdach', walmdach: 'Walmdach', satteldach: 'Satteldach' };
  const ROOF_TEXT = {
    flachdach: {
      efh: 'Die moderne Alternative zu traditionellen Dachformen: keine Schrägen, deshalb lässt sich das Obergeschoß zur Gänze nutzen.',
      bungalow: 'Die moderne Alternative zu traditionellen Dachformen – ohne Schrägen. Gerade bei Bungalows kommen Flachdächer besonders gern zum Einsatz.'
    },
    pultdach: {
      efh: 'Die Neigung gibt Ihrem Haus einen futuristischen Look und signalisiert Moderne und Beweglichkeit. Da eine Schräge entfällt, bietet das Pultdach im Obergeschoß mehr Wohnraum als ein Satteldach.',
      bungalow: 'Die Neigung des Pultdachs gibt Ihrem Bungalow einen futuristischen Look und signalisiert durch seine Diagonale Moderne und Beweglichkeit.'
    },
    walmdach: {
      efh: 'Besonders beständig gegen Wind und Wetter, da es auf allen Seiten eine Schräge hat. Solar- oder Photovoltaikanlagen sind problemlos möglich, die Räume im Obergeschoß haben volle Raumhöhe.',
      bungalow: 'Besonders beständig gegen Wind und Wetter, da es auf allen Seiten eine Schräge hat. Eine Solar- oder Photovoltaikanlage lässt sich problemlos installieren.'
    },
    satteldach: {
      efh: 'Die beliebteste Dachform bei Einfamilienhäusern, weil sie sich in fast jede Umgebung fügt. Verschiedene Neigungen sind möglich – je höher der Kniestock, desto mehr Raumhöhe.',
      bungalow: 'Der Klassiker, der sich ästhetisch in fast jede Umgebung fügt. Verschiedene Dachneigungen sind möglich.'
    }
  };
  const TYPE_TEXT = {
    efh: 'Ein zentraler Raum für gemeinsame Stunden und genug Platz für jeden Einzelnen.',
    bungalow: 'Maximales Wohnvergnügen auf einer Ebene – auf Wunsch auch barrierefrei.'
  };

  function elevationGeometry(typ, dach, geschoss) {
    const ground = 230;
    let L; let W; let top;
    if (typ === 'bungalow') { L = 60; W = 280; top = 160; } else {
      L = 90; W = 220;
      const split = dach === 'pultdach' || dach === 'satteldach';
      top = split && geschoss === 'dg' ? 138 : 110;
    }
    const R = L + W;
    const M = L + W / 2;
    const k = typ === 'bungalow' ? 0.72 : 1;
    let pts;
    switch (dach) {
      case 'flachdach': pts = [[L - 8, top], [L - 8, top - 12], [R + 8, top - 12], [R + 8, top]]; break;
      case 'pultdach': pts = [[L - 10, top], [L - 10, top - 14], [R + 10, top - 60 * k], [R + 10, top]]; break;
      case 'walmdach': pts = [[L - 14, top], [L + 64, top - 54 * k], [R - 64, top - 54 * k], [R + 14, top]]; break;
      default: pts = [[L - 14, top], [M - 1, top - 76 * k], [M + 1, top - 76 * k], [R + 14, top]];
    }
    const roof = `M${pts.map((pt) => `${pt[0].toFixed(1)} ${pt[1].toFixed(1)}`).join(' L')} Z`;
    const dims = `M${L} 244h${W}M${L} 238v12M${R} 238v12`;
    return { L, W, top, h: ground - top, roof, dims, labelY: top + (ground - top) / 2 + 11 };
  }

  if (config) {
    const sizesBox = $('[data-sizes]', config);
    const geschossBox = $('[data-geschoss]', config);
    const imgs = $$('[data-config-img]', config);
    const tag = $('[data-config-tag]', config);
    const title = $('[data-config-title]', config);
    const desc = $('[data-config-desc]', config);
    const roofPath = $('[data-roof]', config);
    const body = $('[data-body]', config);
    const dim = $('[data-dim]', config);
    const area = $('[data-area]', config);
    const cta = $('[data-config-cta]', config);
    const state = { typ: 'efh', size: 139, dach: 'satteldach', geschoss: 'dg' };
    let front = 0;

    const renderSizes = () => {
      const sizes = SIZES[state.typ];
      if (!sizes.includes(state.size)) state.size = sizes[Math.min(1, sizes.length - 1)];
      sizesBox.textContent = '';
      sizes.forEach((s) => {
        const label = document.createElement('label');
        const input = document.createElement('input');
        input.type = 'radio'; input.name = 'size'; input.value = String(s); input.checked = s === state.size;
        const span = document.createElement('span');
        span.textContent = `${s} m²`;
        label.append(input, span);
        sizesBox.appendChild(label);
      });
    };

    const setImage = (src, alt) => {
      const current = imgs[front];
      if (current.getAttribute('src') === src) { current.alt = alt; return; }
      const next = imgs[1 - front];
      const swap = () => {
        next.alt = alt;
        next.classList.add('is-active');
        current.classList.remove('is-active');
        current.alt = '';
        front = 1 - front;
      };
      next.onload = () => { next.onload = null; swap(); };
      next.src = src;
      if (next.complete && next.naturalWidth) { next.onload = null; swap(); }
    };

    const render = () => {
      const split = state.typ === 'efh' && (state.dach === 'pultdach' || state.dach === 'satteldach');
      geschossBox.hidden = !split;
      const vg = split && state.geschoss === 'vg';
      const label = `${TYPE_LABEL[state.typ]} · ${state.size} m² · ${ROOF_LABEL[state.dach]}${vg ? ' · Vollgeschoß' : ''}`;
      tag.textContent = label;
      title.textContent = ROOF_LABEL[state.dach];
      desc.textContent = `${ROOF_TEXT[state.dach][state.typ]} ${TYPE_TEXT[state.typ]}`;
      setImage(`img/konf-${state.typ}-${state.dach}.webp`, `Visualisierung: ${TYPE_LABEL[state.typ]} mit ${ROOF_LABEL[state.dach]}`);

      const g = elevationGeometry(state.typ, state.dach, split ? state.geschoss : 'vg');
      roofPath.setAttribute('d', g.roof);
      roofPath.style.d = `path("${g.roof}")`;
      dim.setAttribute('d', g.dims);
      dim.style.d = `path("${g.dims}")`;
      [['x', g.L], ['y', g.top], ['width', g.W], ['height', g.h]].forEach(([key, v]) => {
        body.setAttribute(key, String(v));
        body.style[key] = `${v}px`;
      });
      area.setAttribute('y', String(g.labelY));
      area.style.y = `${g.labelY}px`;
      area.textContent = `${state.size} m²`;
      cta.dataset.summary = label.replace(/ · /g, ', ');
    };

    config.addEventListener('change', (e) => {
      const t = e.target;
      if (t.name === 'typ') { state.typ = t.value; renderSizes(); }
      if (t.name === 'size') state.size = Number(t.value);
      if (t.name === 'dach') state.dach = t.value;
      if (t.name === 'geschoss') state.geschoss = t.value;
      render();
    });
    config.addEventListener('submit', (e) => e.preventDefault());

    cta.addEventListener('click', () => {
      prefill({ project: state.typ === 'bungalow' ? 'Bungalow' : 'Einfamilienhaus', cfg: cta.dataset.summary });
      toContact();
    });

    renderSizes();
    render();
  }

  /* =======================================================
     Ablauf – Schritte
     ======================================================= */
  const steps = $$('[data-step]');
  const stepImgs = $$('[data-step-img]');
  const stepNum = $('[data-step-num]');
  if (steps.length && hasIO) {
    const stepIO = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const i = steps.indexOf(entry.target);
        steps.forEach((s, k) => s.classList.toggle('is-active', k === i));
        stepImgs.forEach((img, k) => img.classList.toggle('is-active', k === i));
        if (stepNum) stepNum.textContent = String(i + 1).padStart(2, '0');
      });
    }, { rootMargin: '-48% 0px -48% 0px' });
    steps.forEach((s) => stepIO.observe(s));
  }

  /* =======================================================
     Zeitraffer-Film
     ======================================================= */
  const film = $('[data-film]');
  const filmFrame = $('[data-film-frame]');
  const video = $('[data-film-video]');
  const filmToggle = $('[data-film-toggle]');
  const filmLabel = $('[data-film-label]');
  const filmMQ = matchMedia('(min-width: 761px)');
  let userPaused = false;

  const ensureSrc = () => { if (video && !video.getAttribute('src')) video.src = video.dataset.src; };
  const setFilmUI = (playing) => {
    filmToggle.setAttribute('aria-pressed', String(playing));
    filmLabel.textContent = playing ? 'Video pausieren' : 'Video abspielen';
  };
  const playFilm = () => {
    ensureSrc();
    const pr = video.play();
    if (pr && pr.catch) pr.catch(() => setFilmUI(false));
  };
  if (video && filmToggle) {
    video.addEventListener('play', () => setFilmUI(true));
    video.addEventListener('pause', () => setFilmUI(false));
    filmToggle.addEventListener('click', () => {
      if (video.paused) { userPaused = false; playFilm(); } else { userPaused = true; video.pause(); }
    });
    if (hasIO) {
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => { if (entry.isIntersecting) ensureSrc(); });
      }, { rootMargin: '600px 0px' }).observe(film);
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting && !userPaused && !reduceMotion.matches) playFilm();
          if (!entry.isIntersecting && !video.paused) video.pause();
        });
      }, { threshold: 0.35 }).observe(filmFrame);
    }
  }
  function updateFilm() {
    if (!film || !filmFrame) return;
    if (!filmMQ.matches || reduceMotion.matches) { filmFrame.style.removeProperty('--p'); return; }
    const r = film.getBoundingClientRect();
    if (r.bottom < -100 || r.top > innerHeight + 100) return;
    const extra = film.offsetHeight - innerHeight;
    const p = clamp((innerHeight * 0.5 - r.top) / (innerHeight * 0.5 + extra * 0.55), 0, 1);
    filmFrame.style.setProperty('--p', p.toFixed(3));
  }

  /* =======================================================
     Referenzen – Vorschau & Dialog
     ======================================================= */
  const refList = $('[data-refs]');
  const preview = $('[data-ref-preview]');
  const dialog = $('[data-ref-dialog]');
  if (refList && preview && finePointer.matches) {
    const pImg = $('img', preview);
    let tx = 0; let ty = 0; let cx = 0; let cy = 0; let raf = 0;
    const loop = () => {
      cx += (tx - cx) * 0.18; cy += (ty - cy) * 0.18;
      preview.style.translate = `${cx.toFixed(1)}px ${cy.toFixed(1)}px`;
      raf = Math.abs(tx - cx) + Math.abs(ty - cy) > 0.5 ? requestAnimationFrame(loop) : 0;
    };
    refList.addEventListener('pointermove', (e) => {
      tx = e.clientX + 30; ty = e.clientY;
      if (!preview.classList.contains('is-on')) { cx = tx; cy = ty; }
      if (!raf) raf = requestAnimationFrame(loop);
    });
    $$('.ref__row', refList).forEach((row) => {
      row.addEventListener('pointerenter', () => {
        pImg.src = `img/${row.dataset.images.split('|')[0]}.webp`;
        preview.classList.add('is-on');
      });
    });
    refList.addEventListener('pointerleave', () => preview.classList.remove('is-on'));
  }

  if (refList && dialog && typeof dialog.showModal === 'function') {
    const main = $('[data-ref-main]', dialog);
    const thumbs = $('[data-ref-thumbs]', dialog);
    const dTitle = $('[data-ref-title]', dialog);
    const dMeta = $('[data-ref-meta]', dialog);
    const dText = $('[data-ref-text]', dialog);
    const dCta = $('[data-ref-cta]', dialog);
    let current = '';

    const show = (images, i, name) => {
      main.src = `img/${images[i]}.webp`;
      main.alt = `${name} – Bild ${i + 1} von ${images.length}`;
      $$('button', thumbs).forEach((b, k) => b.setAttribute('aria-current', String(k === i)));
    };

    refList.addEventListener('click', (e) => {
      const row = e.target.closest('.ref__row');
      if (!row) return;
      const li = row.closest('.ref');
      const images = row.dataset.images.split('|');
      const name = $('.ref__name', row).textContent.trim();
      const place = $('.ref__place', row).textContent.trim();
      const type = $('.ref__type', row).textContent.trim();
      const no = $('.ref__no', row).textContent.trim();
      current = name;
      dTitle.textContent = name;
      dMeta.textContent = `Referenz ${no} · ${place} · ${type}`;
      dText.textContent = '';
      $$('p', $('.ref__story', li)).forEach((pEl) => dText.appendChild(pEl.cloneNode(true)));
      thumbs.textContent = '';
      if (images.length > 1) {
        images.forEach((src, k) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.setAttribute('aria-label', `Bild ${k + 1} zeigen`);
          const im = document.createElement('img');
          im.src = `img/${src}.webp`; im.alt = ''; im.loading = 'lazy';
          b.appendChild(im);
          b.addEventListener('click', () => show(images, k, name));
          thumbs.appendChild(b);
        });
      }
      show(images, 0, name);
      preview?.classList.remove('is-on');
      dialog.showModal();
      document.body.classList.add('is-locked');
    });
    dialog.addEventListener('close', () => { if (!menu || menu.hidden) document.body.classList.remove('is-locked'); });
    $('[data-ref-close]', dialog).addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    dCta.addEventListener('click', (e) => {
      e.preventDefault();
      dialog.close();
      prefill({ want: 'Erstgespräch', msg: `Ich habe die Referenz „${current}“ gesehen und hätte gerne einen Beratungstermin.` });
      toContact();
    });
  }

  /* =======================================================
     Kundenstimmen
     ======================================================= */
  const vTrack = $('[data-voice-track]');
  if (vTrack) {
    const slides = $$('.voice', vTrack);
    const idx = $('[data-voice-index]');
    let vi = 0;
    const go = (n) => {
      vi = (n + slides.length) % slides.length;
      vTrack.style.transform = `translateX(calc(${-vi} * (100% + 64px)))`;
      idx.textContent = String(vi + 1).padStart(2, '0');
      slides.forEach((s, k) => s.setAttribute('aria-hidden', String(k !== vi)));
    };
    $('[data-voice-prev]').addEventListener('click', () => go(vi - 1));
    $('[data-voice-next]').addEventListener('click', () => go(vi + 1));
    const vp = $('[data-voices]');
    let sx = null;
    vp.addEventListener('pointerdown', (e) => { sx = e.clientX; });
    vp.addEventListener('pointerup', (e) => {
      if (sx === null) return;
      const dx = e.clientX - sx;
      if (Math.abs(dx) > 50) go(vi + (dx < 0 ? 1 : -1));
      sx = null;
    });
    vp.addEventListener('pointercancel', () => { sx = null; });
    go(0);
  }

  /* =======================================================
     Zeitstrahl
     ======================================================= */
  const tl = $('[data-tl-track]');
  if (tl) {
    const prevBtn = $('[data-tl-prev]');
    const nextBtn = $('[data-tl-next]');
    const stepW = () => ($('li', tl)?.offsetWidth || 260);
    const syncBtns = () => {
      const max = tl.scrollWidth - tl.clientWidth - 2;
      prevBtn.disabled = tl.scrollLeft <= 2;
      nextBtn.disabled = tl.scrollLeft >= max;
    };
    prevBtn.addEventListener('click', () => tl.scrollBy({ left: -stepW(), behavior: 'smooth' }));
    nextBtn.addEventListener('click', () => tl.scrollBy({ left: stepW(), behavior: 'smooth' }));
    tl.addEventListener('scroll', syncBtns, { passive: true });
    let down = false; let startX = 0; let startLeft = 0;
    tl.addEventListener('pointerdown', (e) => {
      if (e.pointerType !== 'mouse') return;
      down = true; startX = e.clientX; startLeft = tl.scrollLeft;
      tl.setPointerCapture(e.pointerId);
    });
    tl.addEventListener('pointermove', (e) => {
      if (!down) return;
      const dx = e.clientX - startX;
      if (Math.abs(dx) > 3) tl.classList.add('is-drag');
      tl.scrollLeft = startLeft - dx;
    });
    const end = () => { down = false; tl.classList.remove('is-drag'); };
    tl.addEventListener('pointerup', end);
    tl.addEventListener('pointercancel', end);
    tl.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight') { e.preventDefault(); tl.scrollBy({ left: stepW(), behavior: 'smooth' }); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); tl.scrollBy({ left: -stepW(), behavior: 'smooth' }); }
    });
    addEventListener('load', syncBtns);
    syncBtns();
  }

  /* =======================================================
     Mobile Leiste: ausblenden, solange das Formular sichtbar ist
     ======================================================= */
  if (mbar && hasIO && $('#kontakt')) {
    new IntersectionObserver((entries) => {
      entries.forEach((entry) => { contactVisible = entry.isIntersecting; });
      updateMbar();
    }, { threshold: 0.08 }).observe($('#kontakt'));
  }

  /* =======================================================
     Scroll-Schleife & Layout
     ======================================================= */
  let ticking = false;
  function frame() {
    ticking = false;
    const y = scrollY;
    updateHeader(y);
    updateOpening();
    updateFilm();
  }
  addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }, { passive: true });

  let resizeT = 0;
  let lastW = innerWidth;
  let lastH = innerHeight;
  const relayout = () => {
    if (O.ready) layoutOpening();
    frame();
  };
  addEventListener('resize', () => {
    // Mobile Browser ändern beim Scrollen die Höhe leicht – nur echte Größenänderungen neu berechnen
    if (innerWidth === lastW && !finePointer.matches && Math.abs(innerHeight - lastH) < 120) return;
    lastW = innerWidth; lastH = innerHeight;
    clearTimeout(resizeT);
    resizeT = setTimeout(relayout, 120);
  });
  reduceMotion.addEventListener?.('change', relayout);
  mobileMQ.addEventListener?.('change', relayout);
  addEventListener('load', relayout);
  frame();
  updateMbar();
})();

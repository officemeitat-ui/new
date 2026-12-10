/* Esterbauer – Zuhause daheim. Interaktionen (ohne Abhängigkeiten) */
(() => {
  'use strict';

  const doc = document.documentElement;
  doc.classList.remove('no-js');

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const clamp = (v, min, max) => Math.min(max, Math.max(min, v));
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
  const finePointer = matchMedia('(hover: hover) and (pointer: fine)');

  /* ---------- Jahr ---------- */
  $$('[data-year]').forEach((el) => { el.textContent = String(new Date().getFullYear()); });

  /* =======================================================
     Header, Fortschritt, Mobile-Menü
     ======================================================= */
  const header = $('[data-header]');
  const progress = $('[data-progress]');
  const hero = $('.hero');
  const menuBtn = $('[data-menu-toggle]');
  const menu = $('[data-menu]');
  let lastY = scrollY;

  function setMenu(open) {
    menu.hidden = !open;
    menuBtn.setAttribute('aria-expanded', String(open));
    $('.menu-toggle__label', menuBtn).textContent = open ? 'Schließen' : 'Menü';
    document.body.classList.toggle('menu-open', open);
    header.classList.remove('is-hidden');
    if (open) $('a', menu)?.focus({ preventScroll: true });
  }
  menuBtn.addEventListener('click', () => setMenu(menu.hidden));
  menu.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !menu.hidden) { setMenu(false); menuBtn.focus(); }
  });

  function updateHeader(y) {
    const solidFrom = hero ? hero.offsetHeight - header.offsetHeight - 10 : 40;
    header.classList.toggle('is-solid', y > solidFrom);
    const delta = y - lastY;
    if (!document.body.classList.contains('menu-open')) {
      if (y > solidFrom + 200 && delta > 6) header.classList.add('is-hidden');
      else if (delta < -6 || y < solidFrom) header.classList.remove('is-hidden');
    }
    lastY = y;
    const max = doc.scrollHeight - innerHeight;
    if (progress) progress.style.transform = `scaleX(${max > 0 ? clamp(y / max, 0, 1) : 0})`;
  }

  // aktiver Menüpunkt
  const navLinks = $$('.nav__list a');
  const navTargets = navLinks.map((a) => $(a.getAttribute('href'))).filter(Boolean);
  if ('IntersectionObserver' in window && navTargets.length) {
    const inBand = new Set();
    const navIO = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) inBand.add(entry.target.id); else inBand.delete(entry.target.id);
      });
      navLinks.forEach((a) => a.classList.toggle('is-current', inBand.has(a.getAttribute('href').slice(1))));
    }, { rootMargin: '-45% 0px -50% 0px' });
    navTargets.forEach((t) => navIO.observe(t));
  }

  /* =======================================================
     Hero-Parallax
     ======================================================= */
  const heroImg = $('[data-hero-media] img');
  const heroInner = $('.hero__inner');
  function updateHero(y) {
    if (!hero || reduceMotion.matches) return;
    const h = hero.offsetHeight;
    if (y > h) return;
    const p = clamp(y / h, 0, 1);
    if (heroImg) heroImg.style.translate = `0 ${(p * 6).toFixed(2)}%`;
    if (heroInner) {
      heroInner.style.opacity = String(clamp(1 - p * 1.6, 0, 1));
      heroInner.style.translate = `0 ${(-p * 80).toFixed(1)}px`;
    }
  }

  /* =======================================================
     Einblenden, Zähler, Wort-für-Wort
     ======================================================= */
  const revealIO = 'IntersectionObserver' in window ? new IntersectionObserver((entries, io) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) { entry.target.classList.add('is-in'); io.unobserve(entry.target); }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' }) : null;
  $$('.reveal').forEach((el) => (revealIO ? revealIO.observe(el) : el.classList.add('is-in')));

  function countUp(el) {
    const target = Number(el.dataset.count);
    if (!target || reduceMotion.matches) return;
    const dur = 1600;
    const t0 = performance.now();
    const step = (t) => {
      const k = clamp((t - t0) / dur, 0, 1);
      const eased = 1 - Math.pow(1 - k, 3);
      el.textContent = String(Math.round(target * eased));
      if (k < 1) requestAnimationFrame(step);
    };
    el.textContent = '0';
    requestAnimationFrame(step);
  }
  if ('IntersectionObserver' in window) {
    const countIO = new IntersectionObserver((entries, io) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) { countUp(entry.target); io.unobserve(entry.target); }
      });
    }, { threshold: 0.6 });
    $$('[data-count]').forEach((el) => countIO.observe(el));
  }

  const statement = $('[data-words]');
  let words = [];
  let wordsOn = -1;
  if (statement && !reduceMotion.matches) {
    const text = statement.textContent.trim().replace(/\s+/g, ' ');
    statement.setAttribute('aria-label', text);
    statement.textContent = '';
    text.split(' ').forEach((w, i, arr) => {
      const span = document.createElement('span');
      span.className = 'w';
      span.setAttribute('aria-hidden', 'true');
      span.textContent = w;
      statement.appendChild(span);
      if (i < arr.length - 1) statement.appendChild(document.createTextNode(' '));
    });
    words = $$('.w', statement);
  }
  function updateWords() {
    if (!words.length) return;
    const r = statement.getBoundingClientRect();
    const p = clamp((innerHeight * 0.88 - r.top) / (r.height + innerHeight * 0.38), 0, 1);
    const n = Math.round(p * words.length);
    if (n === wordsOn) return;
    wordsOn = n;
    words.forEach((w, i) => w.classList.toggle('is-on', i < n));
  }

  /* =======================================================
     Häuser – horizontaler Scroll
     ======================================================= */
  const houses = $('[data-hscroll]');
  const hTrack = $('[data-htrack]');
  const hViewport = $('.houses__viewport');
  const hBar = $('[data-hbar]');
  const pinMQ = matchMedia('(min-width: 900px) and (min-height: 600px)');
  let hDist = 0;
  let hPad = 0;

  function layoutHouses() {
    if (!houses) return;
    const canPin = pinMQ.matches && !reduceMotion.matches;
    houses.classList.toggle('is-pinned', canPin);
    if (!canPin) {
      houses.style.height = '';
      hTrack.style.transform = '';
      hDist = 0;
      return;
    }
    const vw = doc.clientWidth;
    hPad = parseFloat(getComputedStyle(hViewport).paddingLeft) || 0;
    hDist = Math.max(0, hTrack.scrollWidth + hPad * 2 - vw);
    houses.style.height = `${innerHeight + hDist}px`;
  }
  function updateHouses() {
    if (!houses) return;
    if (houses.classList.contains('is-pinned') && hDist > 0) {
      const r = houses.getBoundingClientRect();
      const p = clamp(-r.top / hDist, 0, 1);
      hTrack.style.transform = `translate3d(${(-p * hDist).toFixed(1)}px,0,0)`;
      if (hBar) hBar.style.transform = `scaleX(${(0.12 + p * 0.88).toFixed(3)})`;
    } else if (hBar && hViewport) {
      const max = hViewport.scrollWidth - hViewport.clientWidth;
      const p = max > 0 ? hViewport.scrollLeft / max : 0;
      hBar.style.transform = `scaleX(${(0.12 + p * 0.88).toFixed(3)})`;
    }
  }
  hViewport?.addEventListener('scroll', updateHouses, { passive: true });
  // Tastaturfokus: Karte ins Bild holen
  hTrack?.addEventListener('focusin', (e) => {
    if (!houses.classList.contains('is-pinned')) return;
    const card = e.target.closest('.house-card');
    if (!card) return;
    const tx = clamp(card.offsetLeft - hPad, 0, hDist);
    const top = houses.getBoundingClientRect().top + scrollY;
    window.scrollTo({ top: top + tx, behavior: 'instant' });
  });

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
    const roof = `M${pts.map((p) => `${p[0].toFixed(1)} ${p[1].toFixed(1)}`).join(' L')} Z`;
    const dims = `M${L} 244h${W}M${L} 238v12M${R} 238v12`;
    return { L, W, top, h: ground - top, roof, dims, labelY: top + (ground - top) / 2 + 11 };
  }

  if (config) {
    const sizesBox = $('[data-sizes]', config);
    const geschossBox = $('[data-geschoss]', config);
    const imgs = $$('[data-config-img]', config);
    const tag = $('[data-config-tag]');
    const title = $('[data-config-title]');
    const desc = $('[data-config-desc]');
    const roofPath = $('[data-roof]');
    const body = $('[data-body]');
    const dim = $('[data-dim]');
    const area = $('[data-area]');
    const cta = $('[data-config-cta]');
    const state = { typ: 'efh', size: 139, dach: 'satteldach', geschoss: 'dg' };
    let front = 0;

    function renderSizes() {
      const sizes = SIZES[state.typ];
      if (!sizes.includes(state.size)) state.size = sizes[Math.min(1, sizes.length - 1)];
      sizesBox.innerHTML = sizes.map((s) => `<label><input type="radio" name="size" value="${s}"${s === state.size ? ' checked' : ''}><span>${s} m²</span></label>`).join('');
    }

    function setImage(src, alt) {
      const current = imgs[front];
      if (current.getAttribute('src') === src) { current.alt = alt; return; }
      const next = imgs[1 - front];
      const swap = () => {
        next.alt = alt;
        next.classList.add('is-active');
        current.classList.remove('is-active');
        front = 1 - front;
      };
      next.onload = swap;
      next.src = src;
      if (next.complete && next.naturalWidth) { next.onload = null; swap(); }
    }

    function render() {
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
      [['x', g.L], ['y', g.top], ['width', g.W], ['height', g.h]].forEach(([k, v]) => {
        body.setAttribute(k, String(v));
        body.style[k] = `${v}px`;
      });
      area.setAttribute('y', String(g.labelY));
      area.style.y = `${g.labelY}px`;
      area.textContent = `${state.size} m²`;
      cta.dataset.summary = label.replace(/ · /g, ', ');
    }

    config.addEventListener('change', (e) => {
      const t = e.target;
      if (t.name === 'typ') { state.typ = t.value; renderSizes(); }
      if (t.name === 'size') state.size = Number(t.value);
      if (t.name === 'dach') state.dach = t.value;
      if (t.name === 'geschoss') state.geschoss = t.value;
      render();
    });

    cta.addEventListener('click', () => {
      prefillContact({
        interest: state.typ === 'bungalow' ? 'Bungalow' : null,
        message: `Bitte senden Sie mir den Projektfolder: ${cta.dataset.summary}.`
      });
    });

    renderSizes();
    render();
  }

  /* =======================================================
     Bauablauf – Schritte
     ======================================================= */
  const steps = $$('[data-step]');
  const stepImgs = $$('[data-step-img]');
  const stepNum = $('[data-step-num]');
  if (steps.length && 'IntersectionObserver' in window) {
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
  let filmVisible = false;

  function ensureSrc() {
    if (video && !video.getAttribute('src')) video.src = video.dataset.src;
  }
  function setFilmUI(playing) {
    filmToggle.setAttribute('aria-pressed', String(playing));
    filmLabel.textContent = playing ? 'Video pausieren' : 'Video abspielen';
  }
  function playFilm() {
    ensureSrc();
    const pr = video.play();
    if (pr && pr.catch) pr.catch(() => setFilmUI(false));
  }
  if (video) {
    video.addEventListener('play', () => setFilmUI(true));
    video.addEventListener('pause', () => setFilmUI(false));
    filmToggle.addEventListener('click', () => {
      if (video.paused) { userPaused = false; playFilm(); } else { userPaused = true; video.pause(); }
    });
    if ('IntersectionObserver' in window) {
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => { if (entry.isIntersecting) ensureSrc(); });
      }, { rootMargin: '600px 0px' }).observe(film);
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          filmVisible = entry.isIntersecting;
          if (filmVisible && !userPaused && !reduceMotion.matches) playFilm();
          if (!filmVisible && !video.paused) video.pause();
        });
      }, { threshold: 0.35 }).observe(filmFrame);
    }
  }
  function updateFilm() {
    if (!film || !filmFrame) return;
    if (!filmMQ.matches || reduceMotion.matches) { filmFrame.style.removeProperty('--p'); return; }
    const r = film.getBoundingClientRect();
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
        const first = row.dataset.images.split('|')[0];
        pImg.src = `img/${first}.webp`;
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

    function show(images, i, name) {
      main.src = `img/${images[i]}.webp`;
      main.alt = `${name} – Bild ${i + 1} von ${images.length}`;
      $$('button', thumbs).forEach((b, k) => b.setAttribute('aria-current', String(k === i)));
    }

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
      dText.innerHTML = $('.ref__story', li).innerHTML;
      thumbs.innerHTML = images.length > 1 ? images.map((src, k) => `<button type="button" aria-label="Bild ${k + 1} zeigen"><img src="img/${src}.webp" alt="" loading="lazy"></button>`).join('') : '';
      $$('button', thumbs).forEach((b, k) => b.addEventListener('click', () => show(images, k, name)));
      show(images, 0, name);
      preview?.classList.remove('is-on');
      dialog.showModal();
      doc.style.overflow = 'hidden';
    });
    dialog.addEventListener('close', () => { doc.style.overflow = ''; });
    $('[data-ref-close]', dialog).addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    dCta.addEventListener('click', () => {
      dialog.close();
      prefillContact({ message: `Ich habe die Referenz „${current}“ gesehen und hätte gerne einen Beratungstermin.` });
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
      vTrack.style.transform = `translateX(${-vi * 100}%)`;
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
    const stepW = () => ($('li', tl)?.offsetWidth || 260);
    $('[data-tl-prev]').addEventListener('click', () => tl.scrollBy({ left: -stepW(), behavior: 'smooth' }));
    $('[data-tl-next]').addEventListener('click', () => tl.scrollBy({ left: stepW(), behavior: 'smooth' }));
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
  }

  /* =======================================================
     Kontakt: Tabs, Vorbelegung, Versand per E-Mail-Programm
     ======================================================= */
  const tabs = $$('[role="tab"]');
  function selectTab(name, focus = false) {
    tabs.forEach((t) => {
      const on = t.dataset.tab === name;
      t.setAttribute('aria-selected', String(on));
      t.tabIndex = on ? 0 : -1;
      const panel = document.getElementById(t.getAttribute('aria-controls'));
      if (panel) panel.hidden = !on;
      if (on && focus) t.focus();
    });
  }
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => selectTab(t.dataset.tab));
    t.addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      const n = tabs[(i + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
      selectTab(n.dataset.tab, true);
    });
  });
  $$('[data-open-tab]').forEach((a) => a.addEventListener('click', () => selectTab(a.dataset.openTab)));

  const anfrage = $('[data-form="anfrage"]');
  function prefillContact({ interest = null, message = '' } = {}) {
    selectTab('anfrage');
    if (interest) {
      const box = $$('input[name="interesse"]', anfrage).find((c) => c.value === interest);
      if (box) box.checked = true;
    }
    if (message) {
      const ta = $('[data-message]', anfrage);
      ta.value = ta.value ? `${ta.value}\n${message}` : message;
    }
    $('#kontakt').scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth', block: 'start' });
  }
  $$('[data-interest]').forEach((a) => a.addEventListener('click', (e) => {
    e.preventDefault();
    prefillContact({ interest: a.dataset.interest });
  }));

  const OFFICE = 'office@esterbauer-haus.com';
  $$('[data-form]').forEach((form) => {
    const status = $('[data-status]', form);
    form.addEventListener('input', (e) => {
      if (e.target.getAttribute('aria-invalid') === 'true' && e.target.checkValidity()) e.target.removeAttribute('aria-invalid');
    });
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const fields = $$('input, textarea', form);
      const invalid = fields.filter((f) => !f.checkValidity());
      fields.forEach((f) => (f.checkValidity() ? f.removeAttribute('aria-invalid') : f.setAttribute('aria-invalid', 'true')));
      if (invalid.length) {
        status.textContent = 'Bitte füllen Sie die markierten Pflichtfelder aus und bestätigen Sie die Einwilligung.';
        status.classList.add('is-error');
        invalid[0].focus();
        return;
      }
      const data = new FormData(form);
      let subject; let lines;
      if (form.dataset.form === 'katalog') {
        subject = 'Katalogbestellung über die Website';
        lines = [
          'Bitte senden Sie mir den kostenlosen Esterbauer-Katalog.', '',
          `Name: ${data.get('name')}`, `Straße: ${data.get('strasse')}`, `PLZ/Ort: ${data.get('plzort')}`,
          `Telefon: ${data.get('telefon')}`, `E-Mail: ${data.get('email')}`
        ];
      } else {
        const interests = data.getAll('interesse');
        subject = `Anfrage über die Website${interests.length ? ` – ${interests.join(', ')}` : ''}`;
        lines = [
          interests.length ? `Ich interessiere mich für: ${interests.join(', ')}` : null,
          data.get('nachricht') ? `\n${data.get('nachricht')}\n` : null,
          `Name: ${data.get('name')}`, `E-Mail: ${data.get('email')}`,
          data.get('telefon') ? `Telefon: ${data.get('telefon')}` : null,
          data.get('ort') ? `Grundstück: ${data.get('ort')}` : null
        ].filter(Boolean);
      }
      const href = `mailto:${OFFICE}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(lines.join('\n'))}`;
      status.classList.remove('is-error');
      status.textContent = 'Danke! Ihr E-Mail-Programm öffnet sich mit der vorbereiteten Nachricht – bitte dort noch auf „Senden“ klicken.';
      window.location.href = href;
    });
  });

  /* =======================================================
     Scroll-Schleife
     ======================================================= */
  let ticking = false;
  function frame() {
    ticking = false;
    const y = scrollY;
    updateHeader(y);
    updateHero(y);
    updateWords();
    updateHouses();
    updateFilm();
  }
  const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(frame); } };
  addEventListener('scroll', onScroll, { passive: true });

  let resizeT = 0;
  const relayout = () => { layoutHouses(); frame(); };
  addEventListener('resize', () => { clearTimeout(resizeT); resizeT = setTimeout(relayout, 120); });
  pinMQ.addEventListener?.('change', relayout);
  reduceMotion.addEventListener?.('change', relayout);
  addEventListener('load', relayout);
  if (document.fonts?.ready) document.fonts.ready.then(relayout);
  relayout();
})();

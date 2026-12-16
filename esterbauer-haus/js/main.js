/* Esterbauer Holzbau – Interaktionen (ohne Abhängigkeiten) */
(() => {
  'use strict';

  const doc = document.documentElement;
  doc.classList.remove('no-js');
  doc.classList.add('js');

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const clamp = (v, min, max) => Math.min(max, Math.max(min, v));
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
  const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
  const hasIO = 'IntersectionObserver' in window;

  $$('[data-year]').forEach((el) => { el.textContent = String(new Date().getFullYear()); });

  /* =======================================================
     Kopfzeile, Dropdowns, Menü
     ======================================================= */
  const header = $('[data-header]');
  const hero = $('#top');
  const menuBtn = $('[data-menu-toggle]');
  const menu = $('[data-menu]');
  const menuLabel = $('[data-menu-label]');
  const dds = $$('[data-dd]');
  const mbar = $('[data-mbar]');
  let contactVisible = false;
  let heroVisible = !!hero;
  let lastY = scrollY;

  function updateMbar() {
    if (!mbar) return;
    mbar.classList.toggle('is-hidden', heroVisible || contactVisible || !!(menu && !menu.hidden));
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
    const delta = y - lastY;
    header.classList.toggle('is-scrolled', y > 8);
    if (!menu || menu.hidden) {
      if (y > innerHeight * 0.9 && delta > 6) {
        header.classList.add('is-hidden');
        dds.forEach((d) => setDD(d, false));
      } else if (delta < -6 || y <= innerHeight * 0.9) {
        header.classList.remove('is-hidden');
      }
    }
    lastY = y;
  }

  /* =======================================================
     Sanftes Einblenden
     ======================================================= */
  const revealIO = hasIO ? new IntersectionObserver((entries, io) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) { entry.target.classList.add('is-in'); io.unobserve(entry.target); }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' }) : null;
  $$('.reveal').forEach((el) => (revealIO ? revealIO.observe(el) : el.classList.add('is-in')));

  /* Bilder öffnen sich wie ein Vorhang */
  const curtainSel = '.way__img, .house__img, .gal__img, .tile__media, .showhouse__media, .partner__media img, .story__portrait img, .jobs__media img';
  if (hasIO && !reduceMotion.matches) {
    const curtainIO = new IntersectionObserver((entries, io) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const el = entry.target;
        io.unobserve(el);
        el.classList.add('is-open');
        // danach wieder den normalen Zustand herstellen (Hover-Effekte etc.)
        setTimeout(() => el.classList.remove('curtain', 'is-open'), 2000);
      });
    }, { threshold: 0.15, rootMargin: '0px 0px -4% 0px' });
    $$(curtainSel).forEach((el) => {
      // Was beim Laden schon sichtbar ist, bleibt einfach stehen
      if (el.getBoundingClientRect().top < innerHeight * 0.9) return;
      el.classList.add('curtain');
      curtainIO.observe(el);
    });
  }

  /* =======================================================
     Wandaufbau: Schicht für Schicht
     Desktop: folgt dem Scrollen; Handy: baut sich einmal von selbst auf
     ======================================================= */
  const wall = $('[data-wall]');
  if (wall) {
    const layers = $$('.wall__layer', wall);
    const feet = $$('.wall__foot', wall);
    const steps = $$('.wall__step', wall);
    const note = $('[data-wall-note]', wall);
    const replay = $('[data-wall-replay]', wall);
    const wide = matchMedia('(min-width: 1001px)');
    const NOTES = {
      zellulose: 'Zellulose: aus recyceltem Altpapier, fugenlos eingeblasen.',
      holzfaser: 'Holzfaser: aus Restholz – speichert Wärme und hält im Sommer die Hitze draußen.',
      schafwolle: 'Schafwolle: eine Naturfaser, die Feuchtigkeit aufnimmt und wieder abgibt.',
      stroh: 'Stroh: ein nachwachsender Rohstoff aus der Landwirtschaft.',
      holz: 'Holzschalung: Holz außen wie innen – natürlich und lebendig.',
      putz: 'Putz: klassisch verputzt – und innen trotzdem ganz Holzhaus.',
      schindel: 'Schindeln: traditionell gedeckt, wie man es aus der Region kennt.',
    };
    const FILL = { zellulose: 'w-zellulose', holzfaser: 'w-holzfaser', schafwolle: 'w-schafwolle', stroh: 'w-stroh', holz: 'w-f-holz', putz: 'w-f-putz', schindel: 'w-f-schindel' };

    const setStep = (n) => {
      wall.dataset.step = String(n);
      wall.classList.toggle('is-exploded', n > 0 && n < 5);
      layers.forEach((l, i) => {
        l.classList.toggle('is-off', i + 1 > n);
        l.classList.toggle('is-current', i + 1 === n);
      });
      feet.forEach((f, i) => f.classList.toggle('is-off', i + 1 > n));
      steps.forEach((s, i) => s.classList.toggle('is-active', i + 1 === n || (n === 0 && i === 0)));
    };
    const pulse = (sel) => {
      const l = $(sel, wall)?.closest('.wall__layer');
      if (!l) return;
      l.classList.remove('is-pulse'); void l.getBoundingClientRect(); l.classList.add('is-pulse');
    };
    wall.addEventListener('change', (e) => {
      const t = e.target;
      if (!t.matches('input[type="radio"]')) return;
      const isIns = t.name === 'wall-ins';
      $$(isIns ? '.ins' : '.fac', wall).forEach((el) => el.setAttribute('fill', `url(#${FILL[t.value]})`));
      if (note) note.textContent = NOTES[t.value] || '';
      pulse(isIns ? '.ins' : '.fac');
      // Gewählte Schicht kurz zeigen, wenn die Wand schon fertig steht
      if (wall.dataset.step === '5' && !reduceMotion.matches) {
        wall.classList.add('is-exploded');
        layers.forEach((l, i) => l.classList.toggle('is-current', i === (isIns ? 1 : 3)));
        clearTimeout(wall._t);
        wall._t = setTimeout(() => { if (wall.dataset.step === '5') { wall.classList.remove('is-exploded'); layers.forEach((l) => l.classList.remove('is-current')); } }, 1600);
      }
    });

    let auto = 0;
    const autoBuild = () => {
      clearInterval(auto);
      let n = 0;
      setStep(0);
      auto = setInterval(() => { n += 1; setStep(n); if (n >= 5) clearInterval(auto); }, reduceMotion.matches ? 10 : 850);
    };
    if (replay) replay.addEventListener('click', autoBuild);

    if (hasIO) {
      // Desktop: aktiver Schritt = der Text in Bildschirmmitte
      const stepIO = new IntersectionObserver((entries) => {
        if (!wide.matches) return;
        entries.forEach((entry) => {
          if (entry.isIntersecting) setStep(Number(entry.target.dataset.layer));
        });
      }, { rootMargin: '-48% 0px -48% 0px' });
      steps.forEach((s) => stepIO.observe(s));
      // Vor dem ersten Schritt: leerer Platz, die Wand entsteht erst
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!wide.matches) return;
          const r = entry.boundingClientRect;
          if (!entry.isIntersecting && r.top > 0) setStep(0);
        });
      }, { rootMargin: '0px 0px -40% 0px' }).observe(steps[0]);
      // Handy: einmal automatisch aufbauen, sobald die Grafik zu sehen ist
      let built = false;
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (wide.matches || built || !entry.isIntersecting) return;
          built = true;
          autoBuild();
        });
      }, { threshold: 0.45 }).observe($('.wall__figure', wall));
      const applyMode = () => {
        if (replay) replay.hidden = wide.matches;
        if (wide.matches) {
          clearInterval(auto);
          const mid = innerHeight / 2;
          const cur = steps.findIndex((s) => { const r = s.getBoundingClientRect(); return r.top <= mid && r.bottom >= mid; });
          setStep(cur >= 0 ? cur + 1 : (steps[0].getBoundingClientRect().top > mid ? 0 : 5));
        } else if (!built) {
          setStep(0);
        }
      };
      wide.addEventListener?.('change', applyMode);
      applyMode();
    }
  }

  /* =======================================================
     Einstieg: ruhiger Bildwechsel (Tag bis Abend)
     ======================================================= */
  const slideBox = $('[data-slides]');
  if (slideBox) {
    const slides = $$('.hero__slide', slideBox);
    const cap = $('[data-slide-cap]', slideBox);
    const nav = $('[data-slide-nav]', slideBox);
    const DUR = 7000;
    let cur = 0;
    let timer = 0;
    let paused = reduceMotion.matches;
    let inView = true;
    const dots = slides.map((s, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'hero__dot';
      b.setAttribute('aria-label', `Bild ${i + 1} von ${slides.length}`);
      b.addEventListener('click', () => { show(i); restart(); });
      nav.append(b);
      return b;
    });
    const pauseBtn = document.createElement('button');
    pauseBtn.type = 'button';
    pauseBtn.className = 'hero__pause';
    nav.append(pauseBtn);
    const ICON_PAUSE = '<svg viewBox="0 0 10 10" aria-hidden="true"><rect x="1.5" y="1" width="2.4" height="8" rx=".6"/><rect x="6.1" y="1" width="2.4" height="8" rx=".6"/></svg>';
    const ICON_PLAY = '<svg viewBox="0 0 10 10" aria-hidden="true"><path d="M2.5 1.2v7.6L8.8 5z"/></svg>';
    const paintPause = () => {
      pauseBtn.innerHTML = paused ? ICON_PLAY : ICON_PAUSE;
      pauseBtn.setAttribute('aria-label', paused ? 'Bildwechsel starten' : 'Bildwechsel anhalten');
      slideBox.classList.toggle('is-paused', paused);
    };
    nav.style.setProperty('--dur', `${DUR}ms`);
    nav.hidden = slides.length < 2;

    function show(i) {
      cur = (i + slides.length) % slides.length;
      slides.forEach((s, k) => {
        s.classList.toggle('is-active', k === cur);
        if (k === cur) { s.style.animation = 'none'; void s.offsetWidth; s.style.animation = ''; }
      });
      dots.forEach((d, k) => {
        d.classList.toggle('is-active', k === cur);
        d.classList.toggle('is-done', k < cur);
        d.setAttribute('aria-current', k === cur ? 'true' : 'false');
        if (k === cur) { d.classList.remove('is-active'); void d.offsetWidth; d.classList.add('is-active'); }
      });
      if (cap) {
        cap.classList.add('is-fading');
        setTimeout(() => { cap.textContent = slides[cur].dataset.caption || ''; cap.classList.remove('is-fading'); }, 350);
      }
    }
    function bar() {
      const d = dots[cur];
      if (!d) return;
      d.classList.remove('is-active'); void d.offsetWidth; d.classList.add('is-active');
    }
    function restart() {
      clearInterval(timer);
      if (!paused && inView && !document.hidden) timer = setInterval(() => show(cur + 1), DUR);
    }
    pauseBtn.addEventListener('click', () => {
      paused = !paused;
      paintPause();
      if (!paused) bar();
      restart();
    });
    document.addEventListener('visibilitychange', restart);
    if (hasIO) {
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          const was = inView;
          inView = entry.isIntersecting;
          if (inView && !was) bar();
        });
        slideBox.classList.toggle('is-paused', paused || !inView);
        restart();
      }, { threshold: 0.2 }).observe(slideBox);
    }
    paintPause();
    dots[0]?.classList.add('is-active');
    restart();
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
      if (video.paused) playFilm(); else video.pause();
    });
    if (hasIO) {
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => { if (entry.isIntersecting) ensureSrc(); });
      }, { rootMargin: '600px 0px' }).observe(film);
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting && !video.paused) video.pause();
        });
      }, { threshold: 0.35 }).observe(filmFrame);
    }
  }

  /* =======================================================
     Referenzen – Dialog
     ======================================================= */
  const refList = $('[data-refs]');
  const dialog = $('[data-ref-dialog]');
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
      current = name;
      dTitle.textContent = name;
      dMeta.textContent = `${place} · ${type}`;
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
     Karte „Unser Baugebiet“: Österreich & Bayern, Zoom rund um Moosdorf
     ======================================================= */
  const refmap = $('[data-refmap]');
  if (refmap) {
    const rowFor = (place) => $$('.ref__row').find((r) => $('.ref__place', r)?.textContent.trim() === place);
    const markFor = (place) => $$('[data-place]', refmap).filter((m) => m.dataset.place === place);
    $$('[data-place]', refmap).forEach((m) => {
      const row = rowFor(m.dataset.place);
      if (!row) return;
      const name = $('.ref__name', row).textContent.trim();
      m.setAttribute('aria-label', `${m.dataset.place}: ${name} – Details öffnen`);
      m.addEventListener('click', () => row.click());
    });
    // Liste und Karte heben sich gegenseitig hervor
    $$('.ref__row').forEach((row) => {
      const place = $('.ref__place', row)?.textContent.trim();
      const on = (v) => markFor(place).forEach((m) => m.classList.toggle('is-hot', v));
      row.addEventListener('mouseenter', () => on(true));
      row.addEventListener('mouseleave', () => on(false));
      row.addEventListener('focus', () => on(true));
      row.addEventListener('blur', () => on(false));
    });
    // Ansicht umschalten: ganz Österreich & Bayern oder rund um Moosdorf
    const viewBtns = $$('[data-view]', refmap);
    const setView = (zoom) => {
      refmap.classList.toggle('is-zoom', zoom);
      viewBtns.forEach((b) => b.setAttribute('aria-pressed', String((b.dataset.view === 'zoom') === zoom)));
      // In der Übersicht liegen die Referenzen im Nahbereich zu dicht: erst nach dem Zoom antippbar
      $$('.pin--near', refmap).forEach((p) => { p.tabIndex = zoom ? 0 : -1; });
    };
    viewBtns.forEach((b) => b.addEventListener('click', () => setView(b.dataset.view === 'zoom')));
    $('[data-zoom-in]', refmap)?.addEventListener('click', () => {
      setView(true);
      viewBtns.find((b) => b.dataset.view === 'zoom')?.focus({ preventScroll: true });
    });
    setView(false);
    if (hasIO) {
      new IntersectionObserver((entries, io) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) { refmap.classList.add('is-in'); io.disconnect(); }
        });
      }, { threshold: 0.3 }).observe($('.refmap__map', refmap));
    } else {
      refmap.classList.add('is-in');
    }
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
     Mobile Leiste: im Einstieg ausblenden
     ======================================================= */
  if (mbar && hasIO && hero) {
    new IntersectionObserver((entries) => {
      entries.forEach((entry) => { heroVisible = entry.isIntersecting; });
      updateMbar();
    }, { threshold: 0, rootMargin: '0px 0px -55% 0px' }).observe(hero);
  } else {
    heroVisible = false;
  }

  /* =======================================================
     Scroll
     ======================================================= */
  let ticking = false;
  const frame = () => { ticking = false; updateHeader(scrollY); };
  addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }, { passive: true });
  frame();
  updateMbar();
})();

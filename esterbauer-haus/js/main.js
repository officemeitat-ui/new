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
    // Folgebilder erst nach dem ersten Bild laden – das Titelbild hat Vorrang
    const fetchRest = () => slides.forEach((s) => {
      if (!s.dataset.src) return;
      if (s.dataset.srcset) s.srcset = s.dataset.srcset;
      s.src = s.dataset.src;
      delete s.dataset.src;
    });
    if (document.readyState === 'complete') fetchRest();
    else window.addEventListener('load', fetchRest, { once: true });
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
    video.addEventListener('play', () => { setFilmUI(true); film.classList.add('is-playing'); });
    video.addEventListener('pause', () => { setFilmUI(false); film.classList.remove('is-playing'); });
    filmToggle.addEventListener('click', () => {
      if (video.paused) playFilm(); else video.pause();
    });
    if (hasIO) {
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting && !video.paused) video.pause();
        });
      }, { threshold: 0.35 }).observe(filmFrame);
    }
  }

  /* Baustelle zum Scrollen: Einzelbilder aus dem Zeitraffer folgen der Scrollposition.
     Bei „Bewegung reduzieren“ bleibt der Abschnitt normal hoch, die Bauphase wählt man mit dem Regler. */
  const fCanvas = $('[data-film-canvas]');
  const fCtx = fCanvas && fCanvas.getContext ? fCanvas.getContext('2d') : null;
  if (film && fCtx && hasIO) {
    const track = $('[data-film-track]');
    const sticky = $('[data-film-sticky]');
    const range = $('[data-film-range]');
    const segs = $$('[data-film-segs] li');
    const countEl = $('[data-film-count]');
    const nameEl = $('[data-film-name]');
    const hint = $('[data-film-hint]');
    const total = Number(fCanvas.dataset.count) || 1;
    const last = total - 1;
    const stages = segs.map((li, i) => ({
      li,
      from: Number(li.dataset.from),
      to: i < segs.length - 1 ? Number(segs[i + 1].dataset.from) : last,
      name: li.dataset.name,
    }));
    const frames = new Array(total);
    let pos = 0; // Position in Bildern, als Kommazahl
    let shown = -1;
    let scrub = false;
    let near = false;
    let raf = 0;

    const src = (n) => fCanvas.dataset.frames.replace('{n}', String(n).padStart(2, '0'));
    const load = () => {
      if (frames[0]) return;
      // erst grob (Anfang, Ende, jedes 8. Bild), dann immer feiner
      const order = [];
      [total, 8, 4, 2, 1].forEach((step) => {
        for (let i = 0; i < total; i += step) if (!order.includes(i)) order.push(i);
        if (step === total && !order.includes(last)) order.push(last);
      });
      let next = 0;
      const pump = () => {
        if (next >= order.length) return;
        const i = order[next++];
        const img = new Image();
        img.decoding = 'async';
        img.onload = () => { frames[i] = img; if (shown !== Math.round(pos)) draw(true); pump(); };
        img.onerror = pump;
        img.src = src(i);
      };
      for (let k = 0; k < 4; k++) pump();
    };
    const nearest = (i) => {
      for (let d = 0; d < total; d++) {
        if (frames[i - d]) return frames[i - d];
        if (frames[i + d]) return frames[i + d];
      }
      return null;
    };
    const size = () => {
      const r = fCanvas.getBoundingClientRect();
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      fCanvas.width = Math.max(1, Math.round(r.width * dpr));
      fCanvas.height = Math.max(1, Math.round(r.height * dpr));
      shown = -1;
    };
    const draw = (force) => {
      const i = clamp(Math.round(pos), 0, last);
      if (!force && i === shown) return;
      const img = nearest(i);
      if (!img) return;
      const cw = fCanvas.width;
      const ch = fCanvas.height;
      const s = Math.max(cw / img.naturalWidth, ch / img.naturalHeight);
      const w = img.naturalWidth * s;
      const h = img.naturalHeight * s;
      fCtx.drawImage(img, (cw - w) / 2, (ch - h) / 2, w, h);
      if (frames[i]) shown = i;
      film.classList.add('has-frames');
    };
    const ui = () => {
      let cur = 0;
      stages.forEach((st, k) => {
        const f = clamp((pos - st.from) / Math.max(1, st.to - st.from), 0, 1);
        st.li.style.setProperty('--f', f.toFixed(3));
        if (pos >= st.from - 0.001) cur = k;
      });
      const label = `Etappe ${cur + 1} von ${stages.length}`;
      if (countEl.textContent !== label) {
        countEl.textContent = label;
        nameEl.textContent = stages[cur].name;
      }
      range.value = String(Math.round(pos));
      range.setAttribute('aria-valuetext', `${label}: ${stages[cur].name}`);
      hint.classList.toggle('is-gone', pos > 0.6);
      // unterwegs nur das Bild, am Ende wieder die Eckdaten
      film.classList.toggle('is-mid', scrub && pos > 0.6 && pos < last - 0.5);
    };
    const geometry = () => {
      const top = parseFloat(getComputedStyle(sticky).top) || 0;
      const r = track.getBoundingClientRect();
      return { top, r, span: r.height - sticky.offsetHeight };
    };
    const fromScroll = () => {
      raf = 0;
      if (!scrub) return;
      const { top, r, span } = geometry();
      pos = span > 0 ? clamp((top - r.top) / span, 0, 1) * last : last;
      ui();
      draw();
    };
    const onScroll = () => { if (near && !raf) raf = requestAnimationFrame(fromScroll); };

    range.addEventListener('input', () => {
      const v = Number(range.value);
      if (scrub) {
        // Regler und Scrollposition bleiben gleich: an die passende Stelle springen
        const { top, r, span } = geometry();
        const target = scrollY + r.top - top + (v / last) * span;
        window.scrollTo({ top: target, behavior: 'instant' });
      }
      pos = v;
      ui();
      draw();
    });

    const setMode = () => {
      scrub = !reduceMotion.matches;
      film.classList.toggle('is-scrub', scrub);
      film.classList.add('is-frames');
      size();
      if (scrub) fromScroll();
      else { pos = last; ui(); draw(true); }
    };
    $('[data-film-diary]').hidden = false;
    setMode();
    reduceMotion.addEventListener?.('change', setMode);
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', () => { size(); if (scrub) fromScroll(); else draw(true); });
    new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        near = entry.isIntersecting;
        if (near) { load(); onScroll(); }
      });
    }, { rootMargin: '1200px 0px' }).observe(film);
  }

  /* =======================================================
     Werkstour – horizontale Fahrt durch die Halle
     ======================================================= */
  const tour = $('[data-tour]');
  if (tour) {
    const track = $('[data-tour-track]', tour);
    const sticky = $('[data-tour-sticky]', tour);
    const vp = $('[data-tour-viewport]', tour);
    const list = $('[data-tour-list]', tour);
    const noEl = $('[data-tour-no]', tour);
    const bar = $('[data-tour-bar]', tour);
    const items = $$('.tour__item', list);
    const stations = items.filter((li) => !li.classList.contains('tour__end'));
    const pinMQ = matchMedia('(min-width: 761px) and (min-height: 660px) and (prefers-reduced-motion: no-preference)');
    let pinned = false;
    let overflow = 0;
    let tx = 0;
    let ticking = false;
    let near = !hasIO;

    const navH = () => parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--nav-h')) || 76;

    // Aktuelle Station, Fortschrittsbalken und leichte Bild-Parallaxe
    const paint = (p) => {
      const vw = vp.clientWidth;
      const vl = vp.getBoundingClientRect().left;
      const pad = parseFloat(getComputedStyle(list).paddingLeft) || 0;
      let cur = 0;
      let best = Infinity;
      stations.forEach((li, i) => {
        const left = li.getBoundingClientRect().left - vl;
        const d = Math.abs(left - pad);
        if (d < best) { best = d; cur = i; }
        if (!reduceMotion.matches) {
          const mid = left + li.offsetWidth / 2;
          li.style.setProperty('--sh', clamp((mid - vw / 2) / (vw / 2), -1, 1).toFixed(3));
        }
      });
      if (p > 0.97) cur = stations.length - 1;
      noEl.textContent = String(cur + 1).padStart(2, '0');
      bar.style.setProperty('--p', clamp(p, 0, 1).toFixed(4));
    };

    const update = () => {
      ticking = false;
      if (pinned) {
        const top = track.getBoundingClientRect().top;
        const p = overflow > 0 ? clamp((navH() - top) / overflow, 0, 1) : 0;
        tx = -Math.round(p * overflow);
        list.style.setProperty('--tx', tx + 'px');
        paint(p);
      } else {
        tx = 0;
        const max = vp.scrollWidth - vp.clientWidth;
        paint(max > 0 ? vp.scrollLeft / max : 0);
      }
    };
    const request = () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } };

    const measure = () => {
      pinned = pinMQ.matches;
      tour.classList.toggle('is-pinned', pinned);
      list.style.removeProperty('--tx');
      if (pinned) {
        vp.scrollLeft = 0;
        overflow = Math.max(0, list.scrollWidth - vp.clientWidth);
        track.style.setProperty('--track-h', Math.round(sticky.offsetHeight + overflow) + 'px');
      } else {
        overflow = 0;
        track.style.removeProperty('--track-h');
      }
      update();
    };

    // Fokus per Tastatur: passende Stelle der Fahrt anscrollen
    tour.addEventListener('focusin', (e) => {
      if (!pinned) return;
      const li = e.target.closest('.tour__item');
      sticky.scrollLeft = 0;
      vp.scrollLeft = 0;
      if (!li || !overflow) return;
      const want = clamp(li.getBoundingClientRect().left - items[0].getBoundingClientRect().left, 0, overflow);
      const trackTop = track.getBoundingClientRect().top + window.scrollY;
      window.scrollTo({ top: trackTop - navH() + want, behavior: 'instant' });
      request();
    });

    // Bilder rechtzeitig laden, auch wenn sie noch rechts außerhalb liegen
    const eager = () => $$('img', list).forEach((img) => { img.loading = 'eager'; });
    if (hasIO) {
      new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          near = entry.isIntersecting;
          if (near) { eager(); request(); }
        });
      }, { rootMargin: '600px 0px' }).observe(tour);
    }

    window.addEventListener('scroll', () => { if (pinned && near) request(); }, { passive: true });
    vp.addEventListener('scroll', () => { if (!pinned) request(); }, { passive: true });
    let rz;
    window.addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(measure, 120); });
    pinMQ.addEventListener?.('change', measure);
    document.fonts?.ready.then(measure);
    measure();
  }

  /* =======================================================
     Musterhaus-Rundgang – Fotos mit Grundriss
     ======================================================= */
  const mh = $('[data-mhtour]');
  if (mh) {
    const slides = $$('.mhtour__slide', mh);
    const stage = $('[data-mh-slides]', mh);
    const planBox = $('[data-mh-planbox]', mh);
    const planImg = $('[data-mh-planimg]', mh);
    const floorBtns = $$('[data-mh-floor]', mh);
    const countEl = $('[data-mh-count]', mh);
    const plans = {
      eg: { src: 'img/mh-plan-eg.webp', h: 1319, alt: 'Grundriss Erdgeschoß des Musterhauses' },
      og: { src: 'img/mh-plan-og.webp', h: 1326, alt: 'Grundriss Obergeschoß des Musterhauses' }
    };
    const total = slides.length;
    let cur = 0;
    let floor = null;

    mh.classList.add('is-tour');
    countEl.removeAttribute('aria-live');
    const live = document.createElement('p');
    live.className = 'visually-hidden';
    live.setAttribute('aria-live', 'polite');
    mh.append(live);

    // Nummerierte Punkte auf dem Grundriss
    const pins = slides.map((li, i) => {
      const name = $('figcaption b', li)?.textContent.trim() || `Station ${i + 1}`;
      const pin = document.createElement('button');
      pin.type = 'button';
      pin.className = 'mhtour__pin';
      pin.textContent = String(i + 1);
      pin.setAttribute('aria-label', `${i + 1}. ${name}`);
      pin.style.setProperty('--x', li.dataset.x);
      pin.style.setProperty('--y', li.dataset.y);
      pin.dataset.fl = li.dataset.fl;
      pin.addEventListener('click', () => show(i));
      planBox.append(pin);
      return { pin, name };
    });

    const setFloor = (fl) => {
      if (fl === floor) return;
      floor = fl;
      if (planImg.getAttribute('src') !== plans[fl].src) planImg.src = plans[fl].src;
      planImg.height = plans[fl].h;
      planImg.alt = plans[fl].alt;
      floorBtns.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.mhFloor === fl)));
      pins.forEach(({ pin }) => { pin.hidden = pin.dataset.fl !== fl; });
    };

    function show(i, announce = true) {
      cur = (i + total) % total;
      slides.forEach((li, k) => {
        const on = k === cur;
        li.classList.toggle('is-on', on);
        li.setAttribute('aria-hidden', String(!on));
      });
      // Nachbarbilder vorladen
      [cur, (cur + 1) % total, (cur - 1 + total) % total].forEach((k) => { const img = $('img', slides[k]); if (img) img.loading = 'eager'; });
      setFloor(slides[cur].dataset.fl);
      pins.forEach(({ pin }, k) => pin.setAttribute('aria-current', String(k === cur)));
      countEl.textContent = `${cur + 1} / ${total}`;
      if (announce) live.textContent = `${pins[cur].name}, Station ${cur + 1} von ${total}`;
    }

    floorBtns.forEach((b) => b.addEventListener('click', () => {
      const fl = b.dataset.mhFloor;
      if (slides[cur].dataset.fl === fl) return;
      show(slides.findIndex((li) => li.dataset.fl === fl));
    }));
    $$('[data-mh-step]', mh).forEach((b) => b.addEventListener('click', () => show(cur + Number(b.dataset.mhStep))));
    mh.addEventListener('keydown', (e) => {
      if (e.target.closest('input, textarea, select')) return;
      if (e.key === 'ArrowRight') { e.preventDefault(); show(cur + 1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); show(cur - 1); }
    });

    // Wischen auf dem Foto
    let sx = null;
    let sy = 0;
    stage.addEventListener('pointerdown', (e) => { if (e.pointerType !== 'mouse') { sx = e.clientX; sy = e.clientY; } });
    stage.addEventListener('pointerup', (e) => {
      if (sx === null) return;
      const dx = e.clientX - sx;
      const dy = e.clientY - sy;
      sx = null;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.3) show(cur + (dx < 0 ? 1 : -1));
    });
    stage.addEventListener('pointercancel', () => { sx = null; });

    // anderen Grundriss vorab holen, sobald der Rundgang in Sicht kommt
    const preload = () => { const pre = new Image(); pre.src = plans.og.src; };
    if (hasIO) {
      const io = new IntersectionObserver((entries) => {
        if (entries.some((en) => en.isIntersecting)) { preload(); io.disconnect(); }
      }, { rootMargin: '400px 0px' });
      io.observe(mh);
    } else preload();
    show(0, false);
  }

  /* =======================================================
     Häuser im Detail – Dialog mit Bild-Übergang
     ======================================================= */
  const hDlg = $('[data-house-dialog]');
  const houseEls = $$('.house[id^="haus-"]');
  if (hDlg && houseEls.length && typeof hDlg.showModal === 'function') {
    const hero = $('[data-house-hero]', hDlg);
    const count = $('[data-house-count]', hDlg);
    const thumbs = $('[data-house-thumbs]', hDlg);
    const hBody = $('[data-house-body]', hDlg);
    const scroller = $('[data-house-scroll]', hDlg);
    const hMeta = $('[data-house-meta]', hDlg);
    const hTitle = $('[data-house-title]', hDlg);
    const hText = $('[data-house-text]', hDlg);
    const hFacts = $('[data-house-facts]', hDlg);
    const hCta = $('[data-house-cta]', hDlg);
    const hCfg = $('[data-house-cfg]', hDlg);
    const steps = $$('[data-house-step]', hDlg);
    const houses = houseEls.map((li) => {
      const det = $('.house__detail', li);
      return {
        li,
        id: li.id,
        img: $('.house__img img', li),
        meta: $('.house__meta', li).textContent.trim(),
        title: $('.house__title', li).textContent.trim(),
        project: $('[data-project]', li).dataset.project,
        cfg: det.dataset.cfg,
        lead: $('.house__lead', det).textContent.trim(),
        paras: $$(':scope > p:not(.house__lead)', det).map((pEl) => pEl.textContent.trim()),
        facts: $$('.house__facts li', det).map((x) => x.textContent.trim()),
        gal: $$('.house__gal span', det).map((x) => ({ src: `img/${x.dataset.img}.webp`, alt: x.dataset.alt }))
      };
    });
    let cur = 0;
    let pic = 0;
    const canMorph = () => typeof document.startViewTransition === 'function' && !reduceMotion.matches;
    const inView = (el) => { const r = el.getBoundingClientRect(); return r.bottom > 0 && r.top < innerHeight && r.width > 0; };
    const decoded = () => Promise.race([
      Promise.resolve(hero.decode ? hero.decode() : null).catch(() => {}),
      new Promise((r) => setTimeout(r, 450))
    ]);

    const showPic = (k, animate) => {
      const h = houses[cur];
      pic = (k + h.gal.length) % h.gal.length;
      const g = h.gal[pic];
      const apply = () => { hero.src = g.src; hero.alt = g.alt; };
      if (animate && !reduceMotion.matches) {
        hero.classList.add('is-swap');
        setTimeout(() => { apply(); decoded().then(() => hero.classList.remove('is-swap')); }, 180);
      } else apply();
      count.textContent = `${pic + 1} / ${h.gal.length}`;
      count.hidden = h.gal.length < 2;
      $$('button', thumbs).forEach((b, i) => b.setAttribute('aria-current', String(i === pic)));
    };

    const fill = (i) => {
      cur = (i + houses.length) % houses.length;
      const h = houses[cur];
      hMeta.textContent = h.meta;
      hTitle.textContent = h.title;
      hText.textContent = '';
      [h.lead, ...h.paras].forEach((t, k) => {
        const pEl = document.createElement('p');
        if (k === 0) pEl.className = 'hdlg__lead';
        pEl.textContent = t;
        hText.appendChild(pEl);
      });
      hFacts.textContent = '';
      h.facts.forEach((f) => { const li = document.createElement('li'); li.textContent = f; hFacts.appendChild(li); });
      hCfg.hidden = !h.cfg;
      thumbs.textContent = '';
      thumbs.hidden = h.gal.length < 2;
      if (h.gal.length > 1) {
        h.gal.forEach((g, k) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.setAttribute('aria-label', `Bild ${k + 1} von ${h.gal.length}: ${g.alt}`);
          const im = document.createElement('img');
          im.src = g.src; im.alt = ''; im.loading = 'lazy'; im.decoding = 'async';
          b.appendChild(im);
          b.addEventListener('click', () => showPic(k, true));
          thumbs.appendChild(b);
        });
      }
      steps.forEach((b) => {
        const n = houses[(cur + Number(b.dataset.houseStep) + houses.length) % houses.length];
        $('[data-house-step-name]', b).textContent = n.title;
      });
      showPic(0, false);
      scroller.scrollTop = 0;
      history.replaceState(null, '', `#${h.id}`);
    };

    const lock = () => {
      hDlg.showModal();
      document.body.classList.add('is-locked');
    };

    const open = async (i) => {
      if (hDlg.open) { swapTo(i); return; }
      fill(i);
      const card = houses[cur].img;
      if (!canMorph() || !inView(card)) { hDlg.classList.remove('is-vt'); lock(); return; }
      await decoded();
      hDlg.classList.add('is-vt');
      card.style.viewTransitionName = 'house-hero';
      const t = document.startViewTransition(() => {
        card.style.viewTransitionName = '';
        hero.style.viewTransitionName = 'house-hero';
        lock();
      });
      t.finished.finally(() => { hero.style.viewTransitionName = ''; });
    };

    const close = () => {
      if (!hDlg.open) return;
      const card = houses[cur].img;
      const heroVisible = scroller.scrollTop < hero.offsetHeight * 0.5;
      if (!canMorph() || !inView(card) || !heroVisible) { hDlg.close(); return; }
      hero.style.viewTransitionName = 'house-hero';
      const t = document.startViewTransition(() => {
        hero.style.viewTransitionName = '';
        card.style.viewTransitionName = 'house-hero';
        hDlg.close();
      });
      t.finished.finally(() => { card.style.viewTransitionName = ''; });
    };

    // Seite im Hintergrund mitführen, damit das Schließen zur richtigen Karte zurückfindet
    const syncPage = () => houses[cur].li.scrollIntoView({ block: 'center', behavior: 'instant' });

    const swapTo = (i) => {
      if (reduceMotion.matches) { fill(i); syncPage(); return; }
      hBody.classList.add('is-swap');
      hero.classList.add('is-swap');
      setTimeout(() => {
        fill(i);
        syncPage();
        decoded().then(() => { hBody.classList.remove('is-swap'); hero.classList.remove('is-swap'); });
      }, 220);
    };

    houses.forEach((h, i) => {
      const btn = $('[data-house-open]', h.li);
      btn.hidden = false;
      btn.setAttribute('aria-haspopup', 'dialog');
      btn.addEventListener('click', () => open(i));
      h.img.addEventListener('click', () => open(i));
    });
    steps.forEach((b) => b.addEventListener('click', () => swapTo(cur + Number(b.dataset.houseStep))));
    $('[data-house-close]', hDlg).addEventListener('click', close);
    hDlg.addEventListener('click', (e) => { if (e.target === hDlg) close(); });
    hDlg.addEventListener('cancel', (e) => { e.preventDefault(); close(); });
    hDlg.addEventListener('close', () => {
      hDlg.classList.remove('is-vt');
      if (!menu || menu.hidden) document.body.classList.remove('is-locked');
      if (/^#haus-/.test(location.hash)) history.replaceState(null, '', location.pathname + location.search);
    });
    hDlg.addEventListener('keydown', (e) => {
      if (e.target.closest('input, textarea') || houses[cur].gal.length < 2) return;
      if (e.key === 'ArrowRight') showPic(pic + 1, true);
      if (e.key === 'ArrowLeft') showPic(pic - 1, true);
    });
    // Wischen und Tippen auf dem großen Bild
    let downX = null;
    hero.addEventListener('pointerdown', (e) => { downX = e.clientX; });
    hero.addEventListener('pointerup', (e) => {
      if (downX === null || houses[cur].gal.length < 2) return;
      const dx = e.clientX - downX;
      downX = null;
      if (Math.abs(dx) > 40) showPic(pic + (dx < 0 ? 1 : -1), true);
      else showPic(pic + 1, true);
    });

    hCta.addEventListener('click', (e) => {
      e.preventDefault();
      const h = houses[cur];
      hDlg.close();
      prefill({ project: h.project });
      toContact();
    });
    hCfg.addEventListener('click', (e) => {
      e.preventDefault();
      const h = houses[cur];
      hDlg.close();
      const r = $(`input[name="typ"][value="${h.cfg}"]`);
      if (r && !r.checked) { r.checked = true; r.dispatchEvent(new Event('change', { bubbles: true })); }
      $('#konfigurator')?.scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth', block: 'start' });
    });

    // Direktlinks (#haus-bungalow …) aus Menü, Fußzeile oder geteilter Adresse
    const byHash = (hash) => houses.findIndex((h) => `#${h.id}` === hash);
    document.addEventListener('click', (e) => {
      const a = e.target.closest('a[href^="#haus-"]');
      if (!a) return;
      const i = byHash(a.getAttribute('href'));
      if (i < 0) return;
      e.preventDefault();
      requestAnimationFrame(() => {
        houses[i].li.scrollIntoView({ block: 'center', behavior: 'instant' });
        requestAnimationFrame(() => open(i));
      });
    });
    const fromHash = () => { const i = byHash(location.hash); if (i >= 0 && !hDlg.open) open(i); };
    window.addEventListener('hashchange', fromHash);
    if (document.readyState === 'complete') fromHash();
    else window.addEventListener('load', fromHash, { once: true });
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
     Kennzahlen als Zählwerk: Ziffern rollen einmal ein
     ======================================================= */
  const odo = $('[data-odo]');
  if (odo && hasIO && !reduceMotion.matches) {
    $$('b', odo).forEach((b) => {
      const first = b.firstChild;
      if (!first || first.nodeType !== 3) return;
      const m = first.nodeValue.match(/^(\d+)(.*)$/s);
      if (!m) return;
      const sr = document.createElement('span');
      sr.className = 'visually-hidden';
      sr.textContent = m[1];
      const wrap = document.createElement('span');
      wrap.className = 'odo';
      wrap.setAttribute('aria-hidden', 'true');
      m[1].split('').forEach((d, i) => {
        const cell = document.createElement('span');
        cell.className = 'odo__d';
        cell.style.setProperty('--t', String(10 + Number(d)));
        cell.style.setProperty('--i', String(i));
        let reel = '';
        for (let k = 0; k < 20; k++) reel += `<span>${k % 10}</span>`;
        cell.innerHTML = `<span class="odo__size">${d}</span><span class="odo__reel">${reel}</span>`;
        wrap.appendChild(cell);
      });
      first.nodeValue = m[2];
      b.insertBefore(wrap, first);
      b.insertBefore(sr, wrap);
    });
    odo.classList.add('is-odo');
    const odoIO = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const b = entry.target;
        b.classList.add('is-counted');
        odoIO.unobserve(b);
        // danach wieder schlichter Text (Kopieren, Vorlesen, Schriftbild)
        setTimeout(() => {
          const sr = $('.visually-hidden', b);
          const o = $('.odo', b);
          if (!sr || !o) return;
          b.insertBefore(document.createTextNode(sr.textContent), sr);
          sr.remove();
          o.remove();
        }, 2900);
      });
    }, { rootMargin: '0px 0px -12% 0px', threshold: 1 });
    $$('.odo', odo).forEach((o) => odoIO.observe(o.parentElement));
  }

  /* =======================================================
     Leitsätze färben sich beim Lesen Wort für Wort ein
     ======================================================= */
  const wordBlocks = $$('[data-words]');
  if (wordBlocks.length && hasIO && !reduceMotion.matches) {
    const blocks = wordBlocks.map((p) => {
      const words = p.textContent.trim().split(/\s+/);
      const esc = (w) => w.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      p.innerHTML = words.map((w) => `<span class="w">${esc(w)}</span>`).join(' ');
      p.classList.add('is-words');
      return { p, spans: $$('.w', p), lit: -1, active: false };
    });
    let wRaf = 0;
    const paint = () => {
      wRaf = 0;
      const vh = window.innerHeight;
      blocks.forEach((bl) => {
        if (!bl.active) return;
        const r = bl.p.getBoundingClientRect();
        // von „Absatz taucht unten auf“ bis „Absatzende auf 55 % der Höhe“
        const start = vh * 0.92;
        const end = vh * 0.55;
        const prog = clamp((start - r.top) / (start - end + r.height), 0, 1);
        const n = Math.round(prog * bl.spans.length);
        if (n === bl.lit) return;
        bl.spans.forEach((s, i) => s.classList.toggle('is-lit', i < n));
        bl.lit = n;
      });
    };
    const onWords = () => { if (!wRaf) wRaf = requestAnimationFrame(paint); };
    const wIO = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        const bl = blocks.find((b) => b.p === entry.target);
        if (bl) bl.active = entry.isIntersecting;
      });
      onWords();
    }, { rootMargin: '100px 0px' });
    blocks.forEach((bl) => wIO.observe(bl.p));
    window.addEventListener('scroll', onWords, { passive: true });
    window.addEventListener('resize', onWords);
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

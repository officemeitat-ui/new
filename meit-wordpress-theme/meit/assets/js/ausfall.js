/**
 * ME-IT Ausfallkosten-Rechner: rechnet beim Verschieben der Regler live mit.
 * Es wird nichts gespeichert oder übertragen.
 */
(function () {
	'use strict';

	var fmt;
	try {
		fmt = new Intl.NumberFormat('de-AT', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0, minimumFractionDigits: 0 });
	} catch (e) {
		fmt = { format: function (v) { return '€ ' + Math.round(v).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); } };
	}
	var eur = function (v) { return fmt.format(Math.round(v)); };
	var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	Array.prototype.forEach.call(document.querySelectorAll('[data-meit-ausfall]'), function (root) {
		var form = root.querySelector('form');
		var q = function (s) { return root.querySelector(s); };
		var range = function (k) { return q('input[data-key="' + k + '"]'); };
		var out = function (k) { return q('[data-out="' + k + '"]'); };
		var hoursEl = range('hours');
		var steps = JSON.parse(hoursEl.getAttribute('data-steps') || '[]');
		var labels = JSON.parse(hoursEl.getAttribute('data-labels') || '[]');
		var totalEl = q('[data-total]');
		var mini = q('[data-mini]');
		var live = q('[data-live]');
		var shown = 0;
		var anim = 0;
		var liveTimer = 0;

		var parse = function (s) { return parseFloat(String(s).replace(/[^\d,]/g, '').replace(',', '.')) || 0; };
		shown = parse(totalEl.textContent);

		if (form) {
			form.addEventListener('submit', function (e) { e.preventDefault(); });
		}

		var set = function (k, text) {
			var o = out(k);
			var r = range(k);
			if (o) { o.textContent = text; }
			if (r) { r.setAttribute('aria-valuetext', text); }
		};

		var fill = function (r) {
			var min = parseFloat(r.min) || 0;
			var max = parseFloat(r.max) || 100;
			r.style.setProperty('--fill', ((parseFloat(r.value) - min) / (max - min) * 100) + '%');
		};

		var countTo = function (target) {
			cancelAnimationFrame(anim);
			if (still) {
				shown = target;
				totalEl.textContent = eur(target);
				if (mini) { mini.textContent = eur(target); }
				return;
			}
			var from = shown;
			var t0 = performance.now();
			var dur = 520;
			var step = function (now) {
				var p = Math.min(1, (now - t0) / dur);
				var e = 1 - Math.pow(1 - p, 3);
				shown = from + (target - from) * e;
				totalEl.textContent = eur(shown);
				if (mini) { mini.textContent = eur(shown); }
				if (p < 1) { anim = requestAnimationFrame(step); }
			};
			anim = requestAnimationFrame(step);
		};

		var calc = function () {
			var people = parseInt(range('people').value, 10) || 1;
			var hours = steps[parseInt(hoursEl.value, 10)] || 1;
			var rate = parseFloat(range('rate').value) || 0;
			var rev = parseFloat(range('revenue').value) || 0;
			var checked = q('input[data-key="impact"]:checked');
			var impact = (checked ? parseFloat(checked.value) : 100) / 100;
			var staff = people * rate * hours * impact;
			var lost = rev * hours;
			var total = staff + lost;

			set('people', people === 1 ? '1 Person' : people + ' Personen');
			set('hours', labels[parseInt(hoursEl.value, 10)] || hours + ' Stunden');
			set('rate', eur(rate));
			set('revenue', rev ? eur(rev) : 'nicht eingerechnet');
			Array.prototype.forEach.call(root.querySelectorAll('input[type="range"]'), fill);

			q('[data-staff]').textContent = eur(staff);
			q('[data-rev]').textContent = eur(lost);
			q('[data-per]').textContent = eur(hours ? total / hours : 0);
			root.classList.toggle('has-revenue', rev > 0);
			countTo(total);

			clearTimeout(liveTimer);
			liveTimer = setTimeout(function () {
				if (live) { live.textContent = 'Geschätzte Kosten: ' + eur(total); }
			}, 700);
		};

		root.addEventListener('input', calc);
		root.addEventListener('change', calc);
		root.classList.add('is-live');
		calc();
		// Nach „Zurück“ stellt der Browser die Eingaben erst nach dem Start wieder her: noch einmal abgleichen.
		window.addEventListener('pageshow', function (e) {
			if (e.persisted) { return; }
			calc();
		});
	});
}());

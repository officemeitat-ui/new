/**
 * ME-IT Passwort-Check und Passphrasen-Generator.
 * Alles läuft nur hier im Browser: Es wird nichts gespeichert, gesendet oder protokolliert.
 *
 * Schätzung nach dem Prinzip „Wie würde ein Angreifer raten?“: Das Passwort wird in Teile zerlegt
 * (häufige Passwörter, Wörter, Namen, Jahreszahlen, Daten, Folgen wie 1234 oder qwertz, Wiederholungen,
 * Rest zufällig) und die günstigste Zerlegung zählt. Annahme: 10 Milliarden Versuche pro Sekunde.
 */
(function () {
	'use strict';

	var RATE = 1e10;
	var LOG2 = Math.log(2);
	function log2(x) { return Math.log(x) / LOG2; }

	/* Wortliste des Generators (1.024 Wörter = genau 10 Bit pro Wort). */
	var WORDS = 'Abend Abfahrt Achat Achse Adler Advent Affe Ahorn Akkord Akku Alarm Album Allee Alm Ameise Ananas Angel Anker Antenne Antwort Anzug Apfel Apparat April Arche Arena Armband Arzt Atelier Atem Atlas Atoll August Ausflug Auto Bach Bagel Bagger Bahn Bahnhof Balken Ball Ballade Ballon Bambus Banane Band Banjo Bank Baron Bart Basalt Basis Bass Bastei Bauer Bauhof Baum Becher Becken Beere Beet Beil Berg Bergsee Besen Beton Bett Beutel Biber Biene Bild Billard Birke Birne Bison Blase Blatt Blech Blitz Block Blume Bluse Bob Boden Bogen Bohne Bohrer Bolzen Bonbon Boot Bote Bowling Brett Brezel Brief Brille Brise Brocken Bronze Brosche Brot Brunnen Buch Buche Bucht Bude Bund Bunker Burg Bus Busch Bussard Busserl Butter Cabrio Cello Chip Chor Chrom Clown Code Cord Dach Dachs Damm Dampf Dampfer Darts Dattel Daumen Decke Deckel Degen Deich Delfin Delta Denim Diamant Dichter Dienst Dinkel Dirndl Distel Docht Dohle Dom Domino Donner Dorf Dose Drache Drachen Draht Dreirad Drossel Duene Duft Dunst Ebene Eber Echo Echse Ecke Efeu Ehre Eibe Eiche Eimer Einhorn Eisen Elan Elch Elfe Elster Engel Ente Enzian Erbe Erbse Erde Erdnuss Erle Ernte Esel Etage Etui Eule Fabel Fabrik Fach Fackel Faden Faerber Fagott Fahne Fahrrad Falke Falte Fanfare Farbe Farn Fasan Fass Faust Februar Fechten Feder Fee Feier Feige Feile Feld Fels Fenchel Fenster Ferien Ferne Fest Feuer Fichte Figur Film Filter Filz Finger Fink Firma Firn Fisch Fischer Fjord Flachs Flagge Flamme Flasche Fleck Flieder Fliege Flieger Flocke Floh Floss Flosse Flur Fluss Flut Folie Forelle Form Foto Fracht Frage Freitag Freude Frost Fuchs Funke Gabel Galaxie Galerie Gams Gang Gans Garage Garn Garten Gasse Gast Gasthof Gaukler Gazelle Gecko Gedicht Geige Geiger Geist Gerber Geroell Gerste Geruch Gesang Gewicht Giebel Gipfel Gips Giraffe Gitarre Gitter Glanz Glas Glaser Glasur Gleiter Globus Glocke Glut Gold Golf Gondel Gong Gorilla Graben Graf Granat Granit Graphit Gras Grat Griff Grill Grille Grotte Gruppe Gruss Gulasch Gummi Gurke Gurt Hafen Hafer Hagel Hai Hain Haken Halle Halm Hals Hammer Hamster Hanf Hang Hantel Harfe Harfner Hase Hasel Haube Haufen Haus Haut Hebel Hecht Hecke Heft Heide Held Helm Hemd Herbst Herd Hering Herz Herzog Heu Hexe Himmel Hirsch Hirse Hirte Hitze Hobel Hockey Hof Holz Honig Horn Hose Hotel Huhn Hummel Hummer Hund Hupe Hut Idee Igel Ikone Iltis Imker Impuls Ingwer Inhalt Insel Jacht Jacke Jade Jaeger Jagd Jaguar Jahr Janker Januar Jause Joch Jodler Joggen Joghurt Joker Juli Juni Jupiter Jute Juwel Kabel Kabine Kachel Kadett Kaffee Kahn Kai Kaiser Kajak Kakadu Kakao Kaktus Kalk Kamel Kamera Kamin Kammer Kanal Kanne Kante Kantine Kanu Kap Kapelle Kappe Kapsel Kar Karotte Karpfen Karren Karte Kasse Kasten Katalog Kater Katze Kauz Kegel Keil Keks Kelle Keller Keramik Kerbel Kern Kerze Kessel Kette Kiefer Kies Kiesel Kino Kiosk Kipferl Kirche Kirsche Kirtag Kissen Kiste Kittel Kiwi Klamm Klang Klappe Klasse Klavier Klee Kleid Klemme Klinke Klippe Kloster Knappe Knopf Knoten Koala Kobalt Kobold Kobra Koch Koffer Kohl Kohle Kojote Kokos Kolben Kolibri Kombi Komet Kompass Kompott Kopf Koralle Korb Kork Kosmos Krabbe Kraft Kragen Krake Kran Kranich Krapfen Krater Kraut Krebs Kreide Kreis Kren Kreuz Kricket Krokus Krone Krug Kuchen Kugel Kupfer Kuppel Kurbel Kurier Kurve Kutsche Kutter Labor Lachs Lack Laden Lager Lagune Lama Lampe Land Lanze Lappen Last Laster Laterne Latsche Laub Lauch Lauf Laune Laute Lava Lawine Leder Legende Lehm Lehrer Leim Leine Leinen Leiter Lemur Leopard Lerche Leuchte Libelle Licht Lied Lilie Limette Linde Linse Liste Loch Loden Lohn Loipe Lok Lorbeer Lot Lotse Luchs Luft Luna Lupe Lupine Lurch Macht Magen Magma Magnet Mahl Mais Maler Mandel Mango Mangold Mantel Mappe Marder Marille Marke Markt Marmor Mars Marsch Maske Mast Matrose Matte Mauer Maurer Maus Meer Mehl Meise Melodie Melone Menge Mensa Merkur Messer Messing Meteor Milan Minze Mistel Mittag Mitte Mode Mohn Molch Mole Monat Mond Monsun Montag Moor Moos Moped Mops Morgen Motor Motte Muffin Mufflon Mulde Murgang Muschel Museum Muster Mut Nabel Nacht Nadel Nagel Name Nashorn Natter Nebel Nelke Neptun Nerz Nest Netz Nickel Nockerl Nomade Note Nova Nudel Nummer Nuss Oase Oboe Obst Ofen Ohr Ohrring Oktober Olive Onyx Opal Oper Orange Orbit Ordner Oregano Orgel Orkan Ort Otter Overall Ozelot Paddel Paket Palast Palme Panda Panther Papagei Papaya Papier Pappel Paprika Park Party Pasta Pauke Pelikan Perle Pfad Pfanne Pfau Pfeffer Pfeife Pfeil Pferd Pflaume Pier Pilger Pilot Pilz Pinguin Pinsel Pirat Pirol Pizza Plan Planet Plateau Platin Platz Pluto Pokal Polenta Polka Poncho Pony Posaune Praline Prinz Pudding Pulli Pulsar Puma Puppe Puzzle Qualle Quark Quarz Quasar Quelle Quitte Rabe Rad Radio Rahm Rahmen Rakete Ranger Rathaus Rattan Ratte Raupe Ravioli Regal Regen Reh Reiher Reis Reise Rennen Rettich Rezept Ribisel Richter Riese Riff Rikscha Rind Rinde Ring Risotto Ritter Robbe Rock Rodel Roggen Roller Roman Rose Rosine Rubin Ruder Rudern Rugby Ruhe Ruine Runde Saat Sack Saenger Sage Sahne Saison Saite Sakko Salat Salbei Saline Sammler Samstag Samt Sand Sandale Sanduhr Saphir Sardine Sattel Saturn Savanne Schach Schaf Schal Scharte Schauer Schere Scheune Schiff Schild Schilf Schirm Schloss Schmied Schnee Schrank Schuh Schule Schwan Seehund Segel Segeln Segler Seide Seil Semmel Senf Senke Senner Sesam Sessel Shuttle Sieb Silber Sirup Slalom Smaragd Socke Sommer Sonde Sonne Sonntag Spargel Spaten Spatz Specht Spiegel Spinat Spinne Sprung Spule Stadion Stadt Staffel Stahl Stall Start Steg Stempel Steppe Stern Stiefel Stier Stollen Storch Strand Strasse Strauss Strom Strudel Stuhl Sturm Sumpf Suppe Surfen Tablett Taco Tafel Taifun Takt Tal Tandem Tango Tanne Tanz Tapir Tasche Tasse Tau Taube Tauchen Taucher Taxi Tee Teich Teller Tempel Tennis Teppich Theater Thermos Thymian Tiger Tinte Tisch Titan Toaster Toepfer Tofu Tomate Topas Topf Topfen Tor Torf Tornado Torte Traktor Tram Traube Traum Tresor Trommel Truhe Tuba Tukan Tulpe Tundra Tunnel Turm Turnier Tweed Ufer Uhr Uhu Ulme Umhang Uranus Urlaub Vanille Vase Venus Viadukt Villa Vulkan Waage Wachtel Waffel Wagen Wal Wald Walnuss Walross Walzer Wandern Wasser Weber Wecker Wehr Weide Weizen Welle Werft Wespe Weste Widder Wiege Wiese Wiesel Wind Winter Winzer Wirt Woche Wolf Wolke Wolle Wunder Wurm Wurzel Yak Zahnrad Zander Zange Zauber Zebra Zecke Zeder Zelt Zettel Ziege Ziegel Ziel Zimt Zink Zinn Zirbe Zirkel Zither Zitrone Zoo Zucker Zug Zweig Zwerg Zwiebel Zyklon'.split(' ');

	/* Häufige Passwörter (Reihenfolge ≈ Häufigkeit). */
	var COMMON = ('123456 passwort password 12345678 123456789 hallo 12345 qwertz 1234 111111 1234567 123123 hallo123 '
		+ 'passwort1 password1 qwerty abc123 000000 1234567890 iloveyou ichliebedich schatz 654321 666666 121212 '
		+ 'geheim test test123 admin admin123 willkommen welcome master letmein dragon monkey football fussball '
		+ 'sommer winter sonne baby schatzi mausi hase engel liebe love 112233 123321 147258 159753 987654321 '
		+ 'qwertz123 asdf asdfgh yxcvbnm qwertzuiop passwort123 password123 secret computer internet hallo1 '
		+ 'bayern schalke04 rapid austria salzburg wien hallein tennengau oesterreich deutschland '
		+ 'superman batman starwars pokemon sunshine princess shadow freedom killer michael thomas '
		+ 'charlie jordan hunter ranger buster soccer hockey summer flower cookie cheese pepper ginger '
		+ 'zaq12wsx 1q2w3e4r 1qaz2wsx qwer1234 asdf1234 aaaaaa abcdef abcd1234 a1b2c3 hello hello123 '
		+ 'blabla sternchen schnecke maus katze hund tiger fuchs blume pferd fisch biene susi lieblings '
		+ 'firma office buero arbeit start start123 login zugang kennwort kennwort1 passw0rt p4ssw0rt').split(' ');

	/* Häufige Vornamen und Wörter, die oft in Passwörtern stecken. */
	var NAMES = ('anna maria lisa laura julia sarah lena hannah sophie katharina christina sandra sabine nicole petra '
		+ 'claudia andrea barbara elisabeth eva martina monika susanne michael thomas andreas stefan markus '
		+ 'christian daniel martin peter wolfgang johann josef franz florian lukas david alexander sebastian '
		+ 'tobias simon paul felix max jakob elias leon jonas maximilian manuel patrick mario robert gerhard '
		+ 'helmut karl kurt gabriele birgit karin ursula renate tanja bianca jasmin nina marie emma mia lea '
		+ 'valentina johanna magdalena theresa verena melanie stefanie daniela michaela alexandra christoph '
		+ 'philipp dominik matthias bernhard harald herbert walter werner georg anton hans fritz gerald').split(' ');
	var WORDS_DE = ('liebe schatz sommer winter herbst fruehling sonne mond stern engel teufel drache prinzessin '
		+ 'koenig koenigin fussball tennis musik gitarre computer handy auto motorrad urlaub strand berge alpen '
		+ 'familie mama papa oma opa kinder baby freund freundin geburtstag weihnachten ostern montag freitag '
		+ 'januar februar maerz april mai juni juli august september oktober november dezember gluck glueck '
		+ 'zuhause heimat leben zukunft traum himmel hoelle feuer wasser erde luft eis schnee regen wolke '
		+ 'katze hund pferd hase maus baer tiger loewe adler wolf fuchs fisch delfin pinguin panda biene '
		+ 'apfel banane kaffee schoko schokolade pizza bier wein party disco hallo servus gruezi moin tschuess '
		+ 'firma office buero arbeit chef kunde technik system server netzwerk passwort kennwort zugang login '
		+ 'das ist ein eine einer der die und oder mein meine dein deine sein seine lang lange langes kurz gut '
		+ 'gross klein neu alt ich du er sie es wir ihr nicht auch nur noch schon sehr mal hier dort heute '
		+ 'immer nie gern viel mehr super toll geil cool satz wort haus garten baum blume sicher innovativ '
		+ 'persoenlich schnell stark schoen rot blau gruen gelb schwarz weiss gold silber gross klein frei '
		+ 'glueck gesund geld reich lustig happy sweet sexy hot meit esterbauer').split(' ');

	var LEET = { '4': 'a', '@': 'a', '3': 'e', '1': 'i', '!': 'i', '0': 'o', '5': 's', '$': 's', '7': 't', '9': 'g', '8': 'b' };
	var ROWS = ['qwertzuiopü', 'asdfghjklöä', 'yxcvbnm', 'qwertyuiop', 'asdfghjkl', 'zxcvbnm', '1234567890', '!"§$%&/()=?', '!@#$%^&*()'];

	var DICTS = [];
	function addDict(list, kind, costFn) {
		var map = Object.create(null);
		list.forEach(function (w, i) {
			w = w.toLowerCase();
			if (w && !(w in map)) { map[w] = costFn(i); }
		});
		DICTS.push({ map: map, kind: kind });
	}
	addDict(COMMON, 'common', function (i) { return log2(i + 2); });
	addDict(NAMES, 'name', function () { return log2(NAMES.length * 2); });
	addDict(WORDS_DE, 'word', function () { return log2(WORDS_DE.length * 2); });
	addDict(WORDS, 'word', function () { return 10; });

	function cls(c) {
		if (/[a-zäöüß]/.test(c)) { return 'lower'; }
		if (/[A-ZÄÖÜ]/.test(c)) { return 'upper'; }
		if (/[0-9]/.test(c)) { return 'digit'; }
		return 'symbol';
	}
	var POOL = { lower: 26, upper: 26, digit: 10, symbol: 33 };

	function caseBits(s) {
		var up = 0, low = 0;
		for (var i = 0; i < s.length; i++) {
			if (/[A-ZÄÖÜ]/.test(s[i])) { up++; } else if (/[a-zäöüß]/.test(s[i])) { low++; }
		}
		if (!up) { return 0; }
		if (!low || (up === 1 && /[A-ZÄÖÜ]/.test(s[0]))) { return 1; }
		// gemischt: Anzahl der Möglichkeiten, die Großbuchstaben zu verteilen
		var n = up + low, k = Math.min(up, low), c = 1;
		for (var j = 1; j <= k; j++) { c = c * (n - k + j) / j; }
		return log2(c);
	}

	function unleet(s, one) {
		var out = '', subs = 0;
		for (var i = 0; i < s.length; i++) {
			var ch = s[i].toLowerCase();
			if (ch === '1' && one) { out += one; subs++; continue; }
			if (LEET[ch]) { out += LEET[ch]; subs++; continue; }
			out += ch;
		}
		return { s: out, subs: subs };
	}

	function dictMatch(sub) {
		var best = null;
		var low = sub.toLowerCase();
		var variants = [{ s: low, subs: 0 }];
		if (/[0-9@$!]/.test(low)) {
			variants.push(unleet(sub, 'i'));
			variants.push(unleet(sub, 'l'));
		}
		for (var v = 0; v < variants.length; v++) {
			var w = variants[v].s;
			for (var d = 0; d < DICTS.length; d++) {
				var c = DICTS[d].map[w];
				if (c === undefined) { continue; }
				var cost = c + caseBits(sub) + variants[v].subs;
				if (!best || cost < best.cost) {
					best = { cost: cost, kind: DICTS[d].kind, leet: variants[v].subs > 0, word: sub };
				}
			}
		}
		return best;
	}

	function seqMatch(sub) {
		if (sub.length < 3) { return null; }
		var d = sub.charCodeAt(1) - sub.charCodeAt(0);
		if (d !== 1 && d !== -1) { return null; }
		for (var i = 2; i < sub.length; i++) {
			if (sub.charCodeAt(i) - sub.charCodeAt(i - 1) !== d) { return null; }
		}
		var c0 = cls(sub[0]);
		for (var j = 1; j < sub.length; j++) { if (cls(sub[j]) !== c0) { return null; } }
		return { cost: log2(POOL[c0]) + log2(sub.length) + 1, kind: 'seq' };
	}

	function rowMatch(sub) {
		if (sub.length < 3) { return null; }
		var low = sub.toLowerCase();
		var rev = low.split('').reverse().join('');
		for (var r = 0; r < ROWS.length; r++) {
			if (ROWS[r].indexOf(low) !== -1 || ROWS[r].indexOf(rev) !== -1) {
				return { cost: 6 + log2(sub.length) + caseBits(sub), kind: 'row' };
			}
		}
		return null;
	}

	function repeatMatch(sub) {
		if (sub.length < 3) { return null; }
		for (var i = 1; i < sub.length; i++) { if (sub[i] !== sub[0]) { return null; } }
		return { cost: log2(POOL[cls(sub[0])]) + log2(sub.length), kind: 'repeat' };
	}

	function dateMatch(sub) {
		if (/^(19\d\d|20[0-4]\d)$/.test(sub)) { return { cost: log2(150), kind: 'year' }; }
		var m = sub.match(/^(\d{1,2})[.\-\/]?(\d{1,2})[.\-\/]?(\d{2}|\d{4})$/);
		if (m && sub.length >= 4) {
			var dd = +m[1], mm = +m[2];
			if ((dd >= 1 && dd <= 31 && mm >= 1 && mm <= 12) || (mm >= 1 && mm <= 31 && dd >= 1 && dd <= 12)) {
				return { cost: log2(366 * 100), kind: 'date' };
			}
		}
		return null;
	}

	/* Passphrase nach dem Muster des Generators: genau so viel Zufall, wie der Generator hineinsteckt. */
	var GEN = Object.create(null);
	WORDS.forEach(function (w) { GEN[w.toLowerCase()] = true; });
	function phraseBits(pw) {
		var m = pw.match(/^[A-Za-z]+([-._ ])/);
		if (!m) { return null; }
		var parts = pw.split(m[1]);
		var num = /^\d{2}$/.test(parts[parts.length - 1]) ? parts.pop() : null;
		if (parts.length < 3) { return null; }
		var extra = 0;
		for (var i = 0; i < parts.length; i++) {
			if (!GEN[parts[i].toLowerCase()]) { return null; }
			if (parts[i] !== parts[i].charAt(0).toUpperCase() + parts[i].slice(1).toLowerCase()) { extra += caseBits(parts[i]); }
		}
		return parts.length * log2(WORDS.length) + 2 + (num ? log2(90) : 0) + extra;
	}

	function estimate(pw) {
		var chars = Array.from(pw);
		var n = chars.length;
		var classes = { lower: false, upper: false, digit: false, symbol: false };
		chars.forEach(function (c) { classes[cls(c)] = true; });
		var pool = 0;
		Object.keys(classes).forEach(function (k) { if (classes[k]) { pool += POOL[k]; } });
		var brute = log2(Math.max(pool, 10));

		var best = [0], back = [null];
		for (var j = 1; j <= n; j++) {
			best[j] = best[j - 1] + brute;
			back[j] = { i: j - 1, kind: 'brute', cost: brute, word: chars[j - 1] };
			for (var i = Math.max(0, j - 30); i <= j - 3; i++) {
				var sub = chars.slice(i, j).join('');
				var cands = [dictMatch(sub), seqMatch(sub), rowMatch(sub), repeatMatch(sub), dateMatch(sub)];
				for (var c = 0; c < cands.length; c++) {
					var m = cands[c];
					if (m && best[i] + m.cost < best[j]) {
						best[j] = best[i] + m.cost;
						back[j] = { i: i, kind: m.kind, cost: m.cost, leet: m.leet, word: sub };
					}
				}
			}
		}
		var tokens = [];
		for (var p = n; p > 0;) {
			tokens.unshift(back[p]);
			p = back[p].i;
		}
		// Zufällige Reste zusammenfassen und nur mit ihren eigenen Zeichenarten rechnen;
		// ein wiederholtes Trennzeichen (z. B. „-“ zwischen Wörtern) kostet kaum etwas.
		var sum = 0, seen = Object.create(null), parts = 0, fact = 0;
		for (var t = 0; t < tokens.length;) {
			if (tokens[t].kind !== 'brute') {
				sum += tokens[t].cost;
				parts++;
				t++;
				continue;
			}
			var run = '';
			while (t < tokens.length && tokens[t].kind === 'brute') { run += tokens[t].word; t++; }
			if (run.length === 1 && cls(run) === 'symbol' && seen[run]) {
				sum += 1;
			} else {
				var rp = 0, have = {};
				Array.from(run).forEach(function (ch) { have[cls(ch)] = true; });
				Object.keys(have).forEach(function (k) { rp += POOL[k]; });
				sum += Array.from(run).length * log2(rp);
			}
			if (run.length === 1 && cls(run) === 'symbol') { seen[run] = true; }
			parts++;
		}
		// Angreifer müssen auch die Reihenfolge der Teile raten.
		for (var f = 2; f <= parts; f++) { fact += log2(f); }
		var bits = Math.min(best[n], sum) + fact;
		var pb = phraseBits(pw);
		if (pb !== null && pb < bits) { bits = pb; }
		var secs = Math.pow(2, bits) / 2 / RATE;
		return { bits: bits, secs: secs, tokens: tokens, classes: classes, length: n };
	}

	function levelOf(secs) {
		if (secs < 60) { return 0; }
		if (secs < 86400) { return 1; }
		if (secs < 3.156e8) { return 2; }
		if (secs < 3.156e11) { return 3; }
		return 4;
	}
	var LEVELS = ['Sehr schwach', 'Schwach', 'Mittel', 'Stark', 'Sehr stark'];

	var nf = (window.Intl && Intl.NumberFormat) ? new Intl.NumberFormat('de-DE', { maximumFractionDigits: 0 }) : { format: function (x) { return String(Math.round(x)); } };
	function duration(secs) {
		if (secs < 1) { return 'sofort'; }
		if (secs < 60) { return 'wenige Sekunden'; }
		var min = secs / 60, h = min / 60, d = h / 24, y = d / 365.25;
		if (min < 60) { return nf.format(Math.round(min)) + (Math.round(min) === 1 ? ' Minute' : ' Minuten'); }
		if (h < 24) { return nf.format(Math.round(h)) + (Math.round(h) === 1 ? ' Stunde' : ' Stunden'); }
		if (d < 31) { return nf.format(Math.round(d)) + (Math.round(d) === 1 ? ' Tag' : ' Tage'); }
		if (y < 1) { return nf.format(Math.round(d / 30.4)) + (Math.round(d / 30.4) === 1 ? ' Monat' : ' Monate'); }
		if (y < 2) { return 'rund 1 Jahr'; }
		if (y < 1e6) {
			var mag = Math.pow(10, Math.floor(Math.log10(y)) - 1);
			var r = y < 100 ? Math.round(y) : Math.round(y / mag) * mag;
			return 'rund ' + nf.format(r) + ' Jahre';
		}
		if (y < 1e9) { return 'über eine Million Jahre'; }
		return 'über eine Milliarde Jahre';
	}

	function tipsFor(r, pw) {
		var tips = [];
		var kinds = {};
		r.tokens.forEach(function (t) { kinds[t.kind] = kinds[t.kind] || []; kinds[t.kind].push(t); });
		var lvl = levelOf(r.secs);
		if (kinds.common && r.tokens.length <= 2) {
			tips.push(['bad', 'Das gehört zu den häufigsten Passwörtern überhaupt. Angreifer probieren es als Erstes.']);
		} else if (kinds.common || kinds.name || kinds.word) {
			var words = [].concat(kinds.common || [], kinds.name || [], kinds.word || []);
			if (words.length < 4 || lvl < 3) {
				tips.push(['bad', 'Enthält ' + (words.length === 1 ? 'ein bekanntes Wort oder einen Namen' : 'bekannte Wörter oder Namen') + ' („' + words.map(function (t) { return t.word; }).slice(0, 3).join('“, „') + '“). Wörter stehen in den Listen der Angreifer. Erst mehrere zufällige Wörter machen es stark.']);
			}
		}
		if (kinds.year || kinds.date) {
			tips.push(['bad', 'Jahreszahlen und Daten wie Geburtstage sind schnell erraten.']);
		}
		if (kinds.seq || kinds.row) {
			tips.push(['bad', 'Folgen wie „123“, „abc“ oder „qwertz“ probieren Angreifer zuerst.']);
		}
		if (kinds.repeat) {
			tips.push(['bad', 'Wiederholungen wie „aaa“ bringen kaum Sicherheit.']);
		}
		if (r.tokens.some(function (t) { return t.leet; })) {
			tips.push(['bad', 'Ersetzungen wie „4“ für „a“ oder „0“ für „o“ kennen Angreifer, deshalb helfen sie kaum.']);
		}
		if (/^[A-ZÄÖÜ][a-zäöüß]+[0-9]+[^A-Za-z0-9]?$/.test(pw)) {
			tips.push(['bad', 'Großer Anfangsbuchstabe, Wort, Zahl und Zeichen am Ende ist das häufigste Muster überhaupt.']);
		}
		if (r.length < 8) {
			tips.push(['bad', 'Viel zu kurz: Nehmen Sie mindestens 12 Zeichen oder gleich eine Passphrase aus mehreren Wörtern.']);
		} else if (r.length < 12 && lvl < 4) {
			tips.push(['warn', 'Etwas kurz: Ab 12 Zeichen wird es deutlich sicherer.']);
		}
		var nClasses = Object.keys(r.classes).filter(function (k) { return r.classes[k]; }).length;
		if (nClasses === 1 && r.length < 16 && lvl < 3) {
			tips.push(['warn', 'Nur eine Zeichenart: Länger machen hilft mehr als Sonderzeichen.']);
		}
		if (lvl >= 3) {
			tips.push(['good', 'Gut! Verwenden Sie dieses Passwort nur für einen einzigen Dienst und speichern Sie es im Passwort-Manager.']);
		}
		return tips.slice(0, 4);
	}

	/* ---------- Zufall (Web Crypto) ---------- */

	function randInt(max) {
		var c = window.crypto || window.msCrypto;
		var buf = new Uint32Array(1);
		var limit = Math.floor(4294967296 / max) * max;
		var x;
		do {
			c.getRandomValues(buf);
			x = buf[0];
		} while (x >= limit);
		return x % max;
	}

	/* ---------- Oberfläche ---------- */

	function init(root) {
		var input = root.querySelector('[data-pw-input]');
		if (!input) { return; }
		root.classList.add('is-ready');
		var meter = root.querySelector('[data-pw-meter]');
		var levelEl = root.querySelector('[data-pw-level]');
		var timeEl = root.querySelector('[data-pw-time]');
		var lenEl = root.querySelector('[data-pw-len]');
		var tipsEl = root.querySelector('[data-pw-tips]');
		var live = root.querySelector('[data-pw-live]');
		var toggle = root.querySelector('[data-pw-toggle]');
		var liveTimer;

		function render() {
			var pw = input.value;
			[].forEach.call(root.querySelectorAll('[data-fact]'), function (li) { li.classList.remove('is-on'); });
			tipsEl.textContent = '';
			if (!pw) {
				meter.setAttribute('data-level', '-1');
				levelEl.textContent = 'Noch nichts eingegeben';
				timeEl.textContent = '–';
				lenEl.textContent = '0';
				root.removeAttribute('data-level');
				return;
			}
			var r = estimate(pw);
			var lvl = levelOf(r.secs);
			meter.setAttribute('data-level', String(lvl));
			root.setAttribute('data-level', String(lvl));
			levelEl.textContent = LEVELS[lvl];
			timeEl.textContent = duration(r.secs);
			lenEl.textContent = String(r.length);
			root.querySelector('[data-fact="len"]').classList.toggle('is-on', r.length >= 12);
			['lower', 'upper', 'digit', 'symbol'].forEach(function (k) {
				root.querySelector('[data-fact="' + k + '"]').classList.toggle('is-on', r.classes[k]);
			});
			tipsFor(r, pw).forEach(function (t) {
				var li = document.createElement('li');
				li.className = 'is-' + t[0];
				li.textContent = t[1];
				tipsEl.appendChild(li);
			});
			clearTimeout(liveTimer);
			liveTimer = setTimeout(function () {
				live.textContent = LEVELS[lvl] + '. Geschätzte Zeit zum Knacken: ' + duration(r.secs) + '.';
			}, 900);
		}
		input.addEventListener('input', render);

		if (toggle) {
			toggle.addEventListener('click', function () {
				var show = input.type === 'password';
				input.type = show ? 'text' : 'password';
				toggle.setAttribute('aria-pressed', show ? 'true' : 'false');
				toggle.setAttribute('aria-label', show ? 'Passwort verbergen' : 'Passwort anzeigen');
				input.focus();
			});
		}

		/* Generator */
		var gen = root.querySelector('[data-pw-gen]');
		if (!gen || !(window.crypto || window.msCrypto) || !(window.crypto || window.msCrypto).getRandomValues) { return; }
		var phraseEl = gen.querySelector('[data-pw-phrase]');
		var example = gen.querySelector('[data-pw-example]');
		var wordsIn = gen.querySelector('[data-pw-words]');
		var wordsOut = gen.querySelector('[data-pw-words-out]');
		var numIn = gen.querySelector('[data-pw-num]');
		var info = gen.querySelector('[data-pw-gen-info]');
		var copyBtn = gen.querySelector('[data-pw-copy]');
		var copyLabel = gen.querySelector('[data-pw-copy-label]');
		var current = '';
		var copyTimer;
		gen.classList.add('is-ready');
		if (example) { example.hidden = true; }

		function sep() {
			var r = gen.querySelector('[data-pw-sep]:checked');
			return r ? r.value : '-';
		}

		function make() {
			var n = parseInt(wordsIn.value, 10) || 6;
			var s = sep();
			var parts = [];
			for (var i = 0; i < n; i++) { parts.push(WORDS[randInt(WORDS.length)]); }
			if (numIn.checked) { parts.push(String(10 + randInt(90))); }
			current = parts.join(s);
			phraseEl.textContent = '';
			parts.forEach(function (p, i) {
				if (i) {
					var sp = document.createElement('span');
					sp.className = 'meit-pw__sep';
					sp.textContent = s === ' ' ? ' ' : s;
					phraseEl.appendChild(sp);
				}
				var w = document.createElement('span');
				w.className = 'meit-pw__word';
				w.textContent = p;
				phraseEl.appendChild(w);
			});
			phraseEl.classList.remove('is-new');
			void phraseEl.offsetWidth;
			phraseEl.classList.add('is-new');
			var bits = n * log2(WORDS.length) + 2 + (numIn.checked ? log2(90) : 0);
			info.textContent = n + ' Wörter aus ' + nf.format(WORDS.length) + (numIn.checked ? ' plus Zahl' : '') + ': rund ' + Math.round(bits) + ' Bit Zufall. Geschätzte Zeit zum Knacken: ' + duration(Math.pow(2, bits) / 2 / RATE) + '.';
			wordsOut.textContent = String(n);
			wordsIn.style.setProperty('--fill', ((n - 5) / 3 * 100) + '%');
			wordsIn.setAttribute('aria-valuetext', n + ' Wörter');
			if (copyLabel) { copyLabel.textContent = 'Kopieren'; }
			copyBtn.classList.remove('is-done');
		}

		wordsIn.addEventListener('input', make);
		numIn.addEventListener('change', make);
		[].forEach.call(gen.querySelectorAll('[data-pw-sep]'), function (r) { r.addEventListener('change', make); });
		gen.querySelector('[data-pw-new]').addEventListener('click', make);

		function copied(ok) {
			copyLabel.textContent = ok ? 'Kopiert' : 'Bitte markieren und kopieren';
			copyBtn.classList.toggle('is-done', ok);
			live.textContent = ok ? 'Passphrase in die Zwischenablage kopiert.' : '';
			clearTimeout(copyTimer);
			copyTimer = setTimeout(function () {
				copyLabel.textContent = 'Kopieren';
				copyBtn.classList.remove('is-done');
			}, 2200);
		}
		copyBtn.addEventListener('click', function () {
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(current).then(function () { copied(true); }, function () { copied(false); });
				return;
			}
			var range = document.createRange();
			range.selectNodeContents(phraseEl);
			var sel = window.getSelection();
			sel.removeAllRanges();
			sel.addRange(range);
			var ok = false;
			try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
			copied(ok);
		});

		var testBtn = gen.querySelector('[data-pw-test]');
		if (testBtn) {
			testBtn.addEventListener('click', function () {
				input.value = current;
				render();
				input.focus({ preventScroll: true });
				var r = input.getBoundingClientRect();
				if (r.top < 100 || r.bottom > window.innerHeight) {
					input.scrollIntoView({ block: 'center', behavior: 'smooth' });
				}
			});
		}

		make();
	}

	function boot() {
		[].forEach.call(document.querySelectorAll('[data-meit-pw]'), init);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}

	// Für Tests in der Konsole: window.meitPwEstimate('Sommer2026!')
	window.meitPwEstimate = function (pw) { var r = estimate(pw); return { bits: Math.round(r.bits * 10) / 10, level: LEVELS[levelOf(r.secs)], time: duration(r.secs), tokens: r.tokens.map(function (t) { return t.kind + (t.word ? ':' + t.word : ''); }) }; };
})();

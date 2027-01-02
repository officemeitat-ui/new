#!/usr/bin/env node
/**
 * Baukasten – Prüfskript (nur für die Entwicklung, wird von WordPress nicht geladen).
 *
 * Aufruf im Theme-Ordner:   node werkzeuge/pruefen.mjs
 *
 * Prüft:
 *  1. alle JSON-Dateien lassen sich lesen,
 *  2. jede block.json hat name, title, editorScript und alle verwiesenen Dateien gibt es,
 *  3. jede Muster-Datei hat den nötigen Kopf (Title, Slug mit „baukasten/“, Categories oder Inserter: no),
 *  4. Farbkontraste (WCAG AA) aller Farbpaletten inklusive der Farbschleier über Fotos,
 *  5. Bewegung (animation, transition, @keyframes, smooth scroll) steht nur in
 *     @media (prefers-reduced-motion: no-preference).
 *
 * Keine Abhängigkeiten, keine Netzwerkzugriffe. Rückgabewert 1, wenn etwas fehlschlägt.
 */

import { readFileSync, readdirSync, existsSync, statSync } from 'node:fs';
import { join, dirname, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const WURZEL = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
let fehler = 0;
let geprueft = 0;

const ok = ( text ) => console.log( '  ok     ' + text );
const schlecht = ( text ) => {
	fehler++;
	console.log( '  FEHLER ' + text );
};

function dateien( ordner, endung ) {
	const liste = [];
	for ( const name of readdirSync( ordner ) ) {
		if ( name === 'node_modules' || name.startsWith( '.' ) ) {
			continue;
		}
		const pfad = join( ordner, name );
		if ( statSync( pfad ).isDirectory() ) {
			liste.push( ...dateien( pfad, endung ) );
		} else if ( name.endsWith( endung ) ) {
			liste.push( pfad );
		}
	}
	return liste.sort();
}

const rel = ( p ) => relative( WURZEL, p );

/* 1. JSON ---------------------------------------------------------------- */
console.log( '\n1) JSON-Dateien' );
const json = {};
for ( const datei of dateien( WURZEL, '.json' ) ) {
	geprueft++;
	try {
		json[ datei ] = JSON.parse( readFileSync( datei, 'utf8' ) );
		ok( rel( datei ) );
	} catch ( e ) {
		schlecht( rel( datei ) + ': ' + e.message );
	}
}

/* 2. block.json ---------------------------------------------------------- */
console.log( '\n2) Blöcke (block.json)' );
const blockDateien = dateien( join( WURZEL, 'blocks' ), 'block.json' );
const dateiFelder = [ 'editorScript', 'script', 'viewScript', 'style', 'editorStyle', 'viewStyle', 'render' ];
for ( const datei of blockDateien ) {
	geprueft++;
	const b = json[ datei ];
	if ( ! b ) {
		schlecht( rel( datei ) + ': nicht lesbar' );
		continue;
	}
	const probleme = [];
	for ( const feld of [ 'name', 'title', 'editorScript' ] ) {
		if ( ! b[ feld ] ) {
			probleme.push( `„${ feld }“ fehlt` );
		}
	}
	if ( b.apiVersion !== 3 ) {
		probleme.push( 'apiVersion ist nicht 3' );
	}
	if ( b.name && ! b.name.startsWith( 'baukasten/' ) ) {
		probleme.push( 'Name beginnt nicht mit baukasten/' );
	}
	if ( b.textdomain !== 'baukasten' ) {
		probleme.push( 'textdomain ist nicht „baukasten“' );
	}
	for ( const feld of dateiFelder ) {
		const werte = [].concat( b[ feld ] || [] );
		for ( const wert of werte ) {
			if ( typeof wert === 'string' && wert.startsWith( 'file:' ) ) {
				const ziel = join( dirname( datei ), wert.slice( 5 ) );
				if ( ! existsSync( ziel ) ) {
					probleme.push( `${ feld }: ${ wert } gibt es nicht` );
				}
				if ( /\.js$/.test( ziel ) && ! existsSync( ziel.replace( /\.js$/, '.asset.php' ) ) ) {
					probleme.push( `${ feld }: ${ wert.replace( /\.js$/, '.asset.php' ) } fehlt` );
				}
			}
		}
	}
	if ( probleme.length ) {
		schlecht( rel( datei ) + ': ' + probleme.join( '; ' ) );
	} else {
		ok( `${ rel( datei ) } (${ b.name })` );
	}
}

/* 3. Muster -------------------------------------------------------------- */
console.log( '\n3) Muster (patterns/*.php)' );
const slugs = new Set();
for ( const datei of dateien( join( WURZEL, 'patterns' ), '.php' ) ) {
	geprueft++;
	const text = readFileSync( datei, 'utf8' );
	const kopfTreffer = text.match( /\/\*\*([\s\S]*?)\*\// );
	const kopf = {};
	if ( kopfTreffer ) {
		for ( const zeile of kopfTreffer[ 1 ].split( '\n' ) ) {
			const m = zeile.match( /^\s*\*?\s*([A-Za-z ]+):\s*(.+?)\s*$/ );
			if ( m ) {
				kopf[ m[ 1 ].trim().toLowerCase() ] = m[ 2 ];
			}
		}
	}
	const probleme = [];
	if ( ! kopf.title ) {
		probleme.push( 'Title fehlt' );
	}
	if ( ! kopf.slug ) {
		probleme.push( 'Slug fehlt' );
	} else {
		if ( ! kopf.slug.startsWith( 'baukasten/' ) ) {
			probleme.push( 'Slug beginnt nicht mit baukasten/' );
		}
		if ( slugs.has( kopf.slug ) ) {
			probleme.push( 'Slug doppelt' );
		}
		slugs.add( kopf.slug );
	}
	const versteckt = /^(no|false)$/i.test( kopf.inserter || '' );
	if ( ! kopf.categories && ! versteckt ) {
		probleme.push( 'Categories fehlt (oder Inserter: no)' );
	}
	if ( ! /defined\(\s*'ABSPATH'\s*\)/.test( text ) ) {
		probleme.push( 'ABSPATH-Schutz fehlt' );
	}
	if ( probleme.length ) {
		schlecht( rel( datei ) + ': ' + probleme.join( '; ' ) );
	} else {
		ok( `${ rel( datei ) } (${ kopf.slug }${ versteckt ? ', versteckt' : '' })` );
	}
}

/* 4. Kontraste ----------------------------------------------------------- */
console.log( '\n4) Farbkontraste (WCAG 2.x, AA)' );

const hexZuRgb = ( hex ) => {
	let h = hex.replace( '#', '' );
	if ( h.length === 3 ) {
		h = h.split( '' ).map( ( z ) => z + z ).join( '' );
	}
	return [ 0, 2, 4 ].map( ( i ) => parseInt( h.slice( i, i + 2 ), 16 ) );
};
const mischen = ( oben, unten, anteil ) => oben.map( ( w, i ) => w * anteil + unten[ i ] * ( 1 - anteil ) );
const leuchtdichte = ( rgb ) => {
	const [ r, g, b ] = rgb.map( ( w ) => {
		const c = w / 255;
		return c <= 0.03928 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 );
	} );
	return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};
const kontrast = ( a, b ) => {
	const [ h, d ] = [ leuchtdichte( a ), leuchtdichte( b ) ].sort( ( x, y ) => y - x );
	return ( h + 0.05 ) / ( d + 0.05 );
};

const basis = json[ join( WURZEL, 'theme.json' ) ];
const palette = ( daten ) => Object.fromEntries( ( daten?.settings?.color?.palette || [] ).map( ( f ) => [ f.slug, f.color ] ) );
const custom = ( daten ) => daten?.settings?.custom || {};
const paletten = [ [ 'Basis (theme.json)', palette( basis ), custom( basis ) ] ];
for ( const datei of dateien( join( WURZEL, 'styles' ), '.json' ) ) {
	const v = json[ datei ];
	paletten.push( [
		`${ v?.title || rel( datei ) } (${ rel( datei ) })`,
		{ ...palette( basis ), ...palette( v ) },
		{ ...custom( basis ), ...custom( v ), band: { ...custom( basis ).band, ...( custom( v ).band || {} ) } },
	] );
}

const WEISS = [ 255, 255, 255 ];

for ( const [ name, p, c ] of paletten ) {
	console.log( `\n  ${ name }` );
	const f = ( slug ) => hexZuRgb( p[ slug ] );
	const bandAnteil = parseFloat( c?.band?.deckkraft || '92' ) / 100;
	const fokus = hexZuRgb( c?.fokus || '#1a73e8' );

	// Schlimmster Fall für Text auf Farbschleiern: darunter liegt ein reinweißes Foto.
	const heldBand = ( farbe ) => mischen( f( farbe ), WEISS, bandAnteil );
	const aufrufSchleier = mischen( f( 'primary-2' ), WEISS, 0.88 );
	const aufrufMitGlanz = mischen( f( 'accent' ), aufrufSchleier, 0.22 );

	const paare = [
		// [Beschreibung, Vordergrund, Hintergrund, Mindestwert]
		[ 'Text contrast auf base', f( 'contrast' ), f( 'base' ), 4.5 ],
		[ 'Text contrast-2 auf base', f( 'contrast-2' ), f( 'base' ), 4.5 ],
		[ 'Text contrast-2 auf base-2', f( 'contrast-2' ), f( 'base-2' ), 4.5 ],
		[ 'Text contrast auf base-2', f( 'contrast' ), f( 'base-2' ), 4.5 ],
		[ 'Link/Vorzeile primary auf base', f( 'primary' ), f( 'base' ), 4.5 ],
		[ 'Link/Vorzeile primary auf base-2', f( 'primary' ), f( 'base-2' ), 4.5 ],
		[ 'Knopf: base auf primary', f( 'base' ), f( 'primary' ), 4.5 ],
		[ 'Knopf Hover: base auf primary-2', f( 'base' ), f( 'primary-2' ), 4.5 ],
		[ 'Knopf Akzent: contrast auf accent', f( 'contrast' ), f( 'accent' ), 4.5 ],
		[ 'Fußzeile: base auf contrast', f( 'base' ), f( 'contrast' ), 4.5 ],
		[ 'Fußzeile Symbole: accent auf contrast (Grafik)', f( 'accent' ), f( 'contrast' ), 3 ],
		[ 'Symbole primary auf base-2 (Grafik)', f( 'primary' ), f( 'base-2' ), 3 ],
		[ 'Formularrand linie auf base (Grafik)', f( 'contrast-2' ), f( 'base' ), 3 ],
		[ 'Held: base auf Band primary über Weiß', f( 'base' ), heldBand( 'primary' ), 4.5 ],
		[ 'Held: base auf Band contrast über Weiß', f( 'base' ), heldBand( 'contrast' ), 4.5 ],
		[ 'Held: Knopf hell (primary auf base)', f( 'primary' ), f( 'base' ), 4.5 ],
		[ 'Aufruf: base auf Schleier über Weiß', f( 'base' ), aufrufSchleier, 4.5 ],
		[ 'Aufruf: base auf Schleier + Akzent-Glanz', f( 'base' ), aufrufMitGlanz, 4.5 ],
		[ 'Zahlen: base auf primary', f( 'base' ), f( 'primary' ), 4.5 ],
		[ 'Fokusrahmen auf base (Grafik)', fokus, f( 'base' ), 3 ],
		[ 'Fokusrahmen auf base-2 (Grafik)', fokus, f( 'base-2' ), 3 ],
		[ 'Fokus auf dunkel: accent auf contrast (Grafik)', f( 'accent' ), f( 'contrast' ), 3 ],
		[ 'Fokus auf dunkel: accent auf primary (Grafik)', f( 'accent' ), f( 'primary' ), 3 ],
	];
	for ( const [ text, vorne, hinten, minimum ] of paare ) {
		geprueft++;
		const wert = kontrast( vorne, hinten );
		const zeile = `${ text }: ${ wert.toFixed( 2 ) } : 1 (mind. ${ minimum })`;
		if ( wert + 1e-9 >= minimum ) {
			ok( zeile );
		} else {
			schlecht( zeile );
		}
	}
}

// Feste Meldungsfarben im Formular.
console.log( '\n  Formular-Meldungen (feste Farben)' );
for ( const [ text, vorne, hinten ] of [
	[ 'Erfolg #1e6b3a auf #e6f4ea', '#1e6b3a', '#e6f4ea' ],
	[ 'Fehler #b3261e auf #fce8e6', '#b3261e', '#fce8e6' ],
	[ 'Fehlerrand #b3261e auf Weiß (Grafik, mind. 3)', '#b3261e', '#ffffff' ],
] ) {
	geprueft++;
	const wert = kontrast( hexZuRgb( vorne ), hexZuRgb( hinten ) );
	( wert >= ( text.includes( 'Grafik' ) ? 3 : 4.5 ) ? ok : schlecht )( `${ text }: ${ wert.toFixed( 2 ) } : 1` );
}

/* 5. Bewegung ------------------------------------------------------------ */
console.log( '\n5) Bewegung nur in @media (prefers-reduced-motion: no-preference)' );
/*
 * Sucht animation, transition, @keyframes und scroll-behavior: smooth außerhalb
 * der Medienabfrage. Ausnahmen: „animation: none“ (schaltet ab) sowie Regeln in
 * einem @supports-Block, dessen Kommentar davor „bk-ohne-bewegung“ enthält.
 */
for ( const datei of [ ...dateien( join( WURZEL, 'assets' ), '.css' ), ...dateien( join( WURZEL, 'blocks' ), '.css' ) ] ) {
	geprueft++;
	const roh = readFileSync( datei, 'utf8' );
	const stapel = [];
	const funde = [];
	let letzterKommentar = '';
	let kopf = '';
	for ( let i = 0; i < roh.length; i++ ) {
		if ( roh.startsWith( '/*', i ) ) {
			const ende = roh.indexOf( '*/', i + 2 );
			letzterKommentar = roh.slice( i, ende + 2 );
			i = ende + 1;
			continue;
		}
		const z = roh[ i ];
		if ( z === '{' ) {
			const sel = kopf.trim();
			const elternErlaubt = stapel.some( ( s ) => s.erlaubt );
			const erlaubt =
				/prefers-reduced-motion:\s*no-preference/.test( sel ) ||
				( sel.startsWith( '@supports' ) && letzterKommentar.includes( 'bk-ohne-bewegung' ) );
			stapel.push( { sel, erlaubt: erlaubt || elternErlaubt } );
			if ( sel.startsWith( '@keyframes' ) && ! stapel.some( ( s ) => s.erlaubt ) ) {
				funde.push( sel );
			}
			kopf = '';
		} else if ( z === '}' ) {
			stapel.pop();
			kopf = '';
		} else if ( z === ';' ) {
			const decl = kopf.trim();
			kopf = '';
			if ( stapel.some( ( s ) => s.erlaubt ) || stapel.some( ( s ) => s.sel.startsWith( '@keyframes' ) ) ) {
				continue;
			}
			if ( /^(animation|animation-name|transition|transition-property)\s*:/.test( decl ) && ! /:\s*none(\s*!important)?$/.test( decl ) ) {
				funde.push( decl );
			}
			if ( /^scroll-behavior\s*:\s*smooth/.test( decl ) ) {
				funde.push( decl );
			}
		} else {
			kopf += z;
		}
	}
	if ( funde.length ) {
		schlecht( rel( datei ) + ': ' + funde.join( ' | ' ) );
	} else {
		ok( rel( datei ) );
	}
}

console.log( `\n${ geprueft } Prüfungen, ${ fehler } Fehler.` );
process.exit( fehler ? 1 : 0 );

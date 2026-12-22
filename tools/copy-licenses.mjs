// Writes build/licenses.txt: the licenses of the libraries bundled in build/,
// which the release has to carry.
import { existsSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const libraries = [
	'pdf-lib',
	'@pdf-lib/fontkit',
	'@pdf-lib/standard-fonts',
	'@pdf-lib/upng',
	'pako',
	'tslib',
	'pdfjs-dist',
	'woff2-encoder',
];

const sections = [ 'Libraries bundled in the JavaScript files of this folder.' ];

for ( const library of libraries ) {
	const folder = join( root, 'node_modules', library );
	if ( ! existsSync( folder ) ) {
		throw new Error( `${ library } is not installed: run npm install.` );
	}
	const data = JSON.parse( readFileSync( join( folder, 'package.json' ), 'utf8' ) );
	const file = readdirSync( folder ).find( ( name ) => /^licen[sc]e/i.test( name ) );
	// Some packages only name their license in package.json.
	const text = file ? readFileSync( join( folder, file ), 'utf8' ).trim() : `License: ${ data.license }`;
	sections.push( `${ library } ${ data.version } (${ data.license })\nhttps://www.npmjs.com/package/${ library }\n\n${ text }` );
}

writeFileSync( join( root, 'build', 'licenses.txt' ), sections.join( `\n\n${ '-'.repeat( 72 ) }\n\n` ) + '\n' );
console.log( 'Wrote build/licenses.txt' );

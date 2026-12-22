// Makes the release zip, event-badge-designer-<version>.zip: the committed
// files of the plugin (without the development ones, marked export-ignore in
// .gitattributes) plus build/, which is not in Git. `npm run release` builds
// the JavaScript first.
import { execFileSync } from 'node:child_process';
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const slug = 'event-badge-designer';
const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const git = ( ...args ) => execFileSync( 'git', args, { cwd: root, encoding: 'utf8' } );
const read = ( file ) => readFileSync( join( root, file ), 'utf8' );

// The zip has the committed files, so anything else would be left out.
if ( git( 'status', '--porcelain' ).trim() ) {
	console.error( 'There are uncommitted changes: commit them first.' );
	process.exit( 1 );
}

const versions = {
	'Plugin header': read( `${ slug }.php` ).match( /^ \* Version:\s+(\S+)/m )?.[ 1 ],
	CTBD_VERSION: read( `${ slug }.php` ).match( /'CTBD_VERSION', '([^']+)'/ )?.[ 1 ],
	'Stable tag': read( 'readme.txt' ).match( /^Stable tag:\s+(\S+)/m )?.[ 1 ],
	'package.json': JSON.parse( read( 'package.json' ) ).version,
};
if ( new Set( Object.values( versions ) ).size !== 1 ) {
	console.error( 'The versions do not match:', versions );
	process.exit( 1 );
}

const version = versions[ 'Plugin header' ];
if ( ! read( 'readme.txt' ).includes( `\n= ${ version } =\n` ) ) {
	console.error( `readme.txt has no changelog for ${ version }.` );
	process.exit( 1 );
}

const zip = `${ slug }-${ version }.zip`;
const build = readdirSync( join( root, 'build' ) ).map( ( file ) => `--add-file=build/${ file }` );
git( 'archive', '--format=zip', '-o', zip, `--prefix=${ slug }/build/`, ...build, `--prefix=${ slug }/`, 'HEAD' );

console.log( `${ zip } (${ ( statSync( join( root, zip ) ).size / 1024 / 1024 ).toFixed( 1 ) } MB)` );

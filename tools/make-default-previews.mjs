// Makes the preview images of the two default backgrounds, which the plugin
// includes so they show in the Media Library on any server: a JPG next to each
// PDF of default-design/, at 128 dpi, as WordPress makes them. Run it when the
// artwork changes, from the repo root:
//
//   node tools/make-default-previews.mjs
//
// Uses the Playwright that @wordpress/scripts installs and the browser of
// this computer: Chrome, or another channel, such as "msedge", as an argument.
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const site = 'http://preview.localhost';
const browser = await chromium.launch( { channel: process.argv[ 2 ] || 'chrome' } );
const page = await browser.newPage();

// PDF.js needs a site: these answers come from the repo, not from a server.
await page.route( site + '/**', ( route ) => {
	const { pathname } = new URL( route.request().url() );
	if ( pathname === '/' ) {
		return route.fulfill( { contentType: 'text/html', body: '<p></p>' } );
	}
	if ( pathname.endsWith( '.pdf' ) ) {
		return route.fulfill( {
			contentType: 'application/pdf',
			body: readFileSync( join( root, 'default-design', pathname ) ),
		} );
	}
	return route.fulfill( {
		contentType: 'text/javascript',
		body: readFileSync( join( root, 'node_modules/pdfjs-dist/build', pathname ) ),
	} );
} );
await page.goto( site + '/' );

for ( const name of [ 'background', 'background-camptix' ] ) {
	const data = await page.evaluate( async ( [ origin, file ] ) => {
		const pdfjs = await import( origin + '/pdf.min.mjs' );
		pdfjs.GlobalWorkerOptions.workerSrc = origin + '/pdf.worker.min.mjs';
		const pdf = await pdfjs.getDocument( { url: `${ origin }/${ file }.pdf` } ).promise;
		const sheet = await pdf.getPage( 1 );
		const viewport = sheet.getViewport( { scale: 128 / 72 } );
		const canvas = document.createElement( 'canvas' );
		canvas.width = Math.round( viewport.width );
		canvas.height = Math.round( viewport.height );
		await sheet.render( { canvas, viewport } ).promise;
		return canvas.toDataURL( 'image/jpeg', 0.9 );
	}, [ site, name ] );
	writeFileSync( join( root, 'default-design', name + '.jpg' ), Buffer.from( data.split( ',' )[ 1 ], 'base64' ) );
	console.log( `default-design/${ name }.jpg` );
}
await browser.close();

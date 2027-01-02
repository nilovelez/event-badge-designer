// Renders banner.html, and banner-es.html in Spanish, into the WordPress.org
// banners in ../assets, at their two sizes. The icon is not made here: it is artwork by Nilo, with its large
// versions in this folder. From the repo root:
//
//   node assets-src/render-assets.mjs
//
// Uses the Playwright that @wordpress/scripts installs and the browser of
// this computer: Edge, or another channel, such as "chrome", as an argument.
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { chromium } from 'playwright';

const here = dirname( fileURLToPath( import.meta.url ) );
const images = [
	{ page: 'banner.html', file: 'banner-1544x500.png', width: 1544, height: 500 },
	{ page: 'banner.html', file: 'banner-772x250.png', width: 772, height: 250 },
	{ page: 'banner-es.html', file: 'banner-1544x500-es.png', width: 1544, height: 500 },
	{ page: 'banner-es.html', file: 'banner-772x250-es.png', width: 772, height: 250 },
];

const browser = await chromium.launch( { channel: process.argv[ 2 ] || 'msedge' } );
for ( const image of images ) {
	const page = await browser.newPage( { viewport: { width: image.width, height: image.height } } );
	await page.goto( pathToFileURL( join( here, image.page ) ).href );
	await page.evaluate( ( width ) => {
		// The pages are designed at the large size.
		document.documentElement.style.zoom = width / parseFloat( getComputedStyle( document.body ).width );
		return document.fonts.ready;
	}, image.width );
	await page.screenshot( { path: join( here, '..', 'assets', image.file ) } );
	await page.close();
	console.log( image.file );
}
await browser.close();

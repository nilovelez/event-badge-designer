// Renders icon.html and banner.html into the WordPress.org icons and banners
// in ../assets, each at its two sizes. From the repo root:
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
	{ page: 'icon.html', file: 'icon-256x256.png', width: 256, height: 256 },
	{ page: 'icon.html', file: 'icon-128x128.png', width: 128, height: 128 },
	{ page: 'banner.html', file: 'banner-1544x500.png', width: 1544, height: 500 },
	{ page: 'banner.html', file: 'banner-772x250.png', width: 772, height: 250 },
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

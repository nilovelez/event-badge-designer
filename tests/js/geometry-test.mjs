/**
 * Tests for the print size, linked to the proportions of the background.
 *
 * Usage: node tests/js/geometry-test.mjs
 */
import { register } from 'node:module';

register( './resolve-js.mjs', import.meta.url );
const { changeSize, isValidSize, proposedSize, sizeLimits } =
	await import( '../../src/editor/geometry.js' );

let failed = 0;
function check( label, actual, expected ) {
	const ok = JSON.stringify( actual ) === JSON.stringify( expected );
	if ( ! ok ) {
		failed++;
	}
	console.log(
		( ok ? 'ok   ' : 'FAIL ' ) + label,
		ok ? '' : JSON.stringify( actual ) + ' expected ' + JSON.stringify( expected )
	);
}

const size = ( width, height, bleed ) => ( { width, height, bleed, safe: 5 } );
const image = { type: 'png', pixelWidth: 200, pixelHeight: 400 };
const pdf = { type: 'pdf', pageWidth: 110, pageHeight: 160 };
const canva = { type: 'pdf', pageWidth: 27, pageHeight: 37 };

check( 'no background: free', changeSize( null, size( 100, 150, 3 ), 'width', 50 ), size( 50, 150, 3 ) );
check( 'width moves the height', changeSize( image, size( 20, 40, 0 ), 'width', 30 ), size( 30, 60, 0 ) );
check( 'height moves the width', changeSize( image, size( 20, 40, 0 ), 'height', 60 ), size( 30, 60, 0 ) );
check( 'the proportions are those of the file, with its bleed', changeSize( pdf, size( 100, 150, 5 ), 'width', 200 ), size( 200, 295.5, 5 ) );
check( 'and back', changeSize( pdf, size( 200, 295.5, 5 ), 'width', 100 ), size( 100, 150, 5 ) );
check( 'the bleed keeps the size of the file', changeSize( pdf, size( 100, 150, 5 ), 'bleed', 3 ), size( 104, 154, 3 ) );
check( 'the safe area changes nothing else', changeSize( pdf, size( 100, 150, 5 ), 'safe', 8 ), { ...size( 100, 150, 5 ), safe: 8 } );
check( 'a PDF proposes its real size', proposedSize( pdf, null, size( 100, 150, 3 ) ), size( 104, 154, 3 ) );
check( 'an image keeps the width', proposedSize( image, null, size( 100, 150, 0 ) ), size( 100, 200, 0 ) );
check( 'a new version of the background keeps the size', proposedSize( pdf, { type: 'png', pixelWidth: 1299, pixelHeight: 1890 }, size( 200, 295.5, 5 ) ), size( 200, 295.5, 5 ) );
check( 'the Canva PDF at three times its size', changeSize( canva, proposedSize( canva, null, size( 100, 150, 0 ) ), 'width', 81 ), size( 81, 111, 0 ) );
check( 'a PDF too small to print proposes a valid size', isValidSize( proposedSize( canva, null, size( 100, 150, 5 ) ) ), true );
const limits = sizeLimits( image, size( 100, 200, 0 ), 'width' );
check( 'limits keep both sides valid', limits, { min: 20, max: 250 } );

let steps = size( 100, 150, 5 );
for ( const width of [ 73.3, 211.7, 45.5, 100 ] ) {
	steps = changeSize( pdf, steps, 'width', width );
	const ratio = ( steps.width + 10 ) / ( steps.height + 10 );
	check( `proportions kept at ${ width } mm`, Math.abs( ratio / ( 110 / 160 ) - 1 ) < 0.001, true );
}
check( 'no drift after many changes', steps, size( 100, 150, 5 ) );

console.log( failed ? `\n${ failed } failed` : '\nAll passed' );
process.exit( failed ? 1 : 0 );

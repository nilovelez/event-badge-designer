// Builds default-design/background.pdf, the background of the default badge
// design included in the plugin (milestone 17): a generic vector PDF, with no
// logos or event branding, 100 × 150 mm plus 3 mm bleed, made to go with the
// elements the editor places by default (src/editor/elements.js). Nilo will
// replace it with his own artwork.
// Usage: node tools/make-default-design.mjs
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { PDFDocument, rgb } from 'pdf-lib';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const PT_PER_MM = 72 / 25.4;
const BLEED = 3;
const WIDTH = 100 + 2 * BLEED;
const HEIGHT = 150 + 2 * BLEED;

// Millimeters from the top-left corner of the trim box, as the editor
// measures, to PDF points from the bottom-left corner of the page.
function box( x, y, width, height ) {
	return {
		x: ( BLEED + x ) * PT_PER_MM,
		y: ( HEIGHT - BLEED - y - height ) * PT_PER_MM,
		width: width * PT_PER_MM,
		height: height * PT_PER_MM,
	};
}

const navy = rgb( 0.11, 0.21, 0.34 );
const amber = rgb( 0.96, 0.64, 0.38 );
const paper = rgb( 1, 1, 1 );

const doc = await PDFDocument.create();
doc.setTitle( 'Badge Designer default background' );
doc.setCreator( 'CampTix Badge Designer' );
const page = doc.addPage( [ WIDTH * PT_PER_MM, HEIGHT * PT_PER_MM ] );

// The whole page, bleed included.
page.drawRectangle( { ...box( -BLEED, -BLEED, WIDTH, HEIGHT ), color: paper } );
// Top band, behind the upper half of the Gravatar, and a thin accent line.
page.drawRectangle( { ...box( -BLEED, -BLEED, WIDTH, 32 + BLEED ), color: navy } );
page.drawRectangle( { ...box( -BLEED, 32, WIDTH, 1.5 ), color: amber } );
// Bottom band, below the QR code.
page.drawRectangle( { ...box( -BLEED, 141, WIDTH, 9 + BLEED ), color: navy } );
page.drawRectangle( { ...box( -BLEED, 139.5, WIDTH, 1.5 ), color: amber } );

const folder = join( root, 'default-design' );
mkdirSync( folder, { recursive: true } );
writeFileSync( join( folder, 'background.pdf' ), await doc.save( { useObjectStreams: false } ) );
console.log( 'default-design/background.pdf written.' );

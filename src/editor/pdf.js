/**
 * PDF.js, to read the page size of a PDF background and draw it on the
 * canvas. Each PDF is loaded once.
 */
import apiFetch from '@wordpress/api-fetch';
import * as pdfjs from 'pdfjs-dist';
import { round1 } from './geometry';

pdfjs.GlobalWorkerOptions.workerSrc = window.ctbdSettings.pdfWorkerUrl;

const documents = new Map();

/**
 * @param {string} url PDF URL.
 * @return {Promise<Object>} PDF.js document.
 */
export function loadPdf( url ) {
	if ( ! documents.has( url ) ) {
		const promise = pdfjs.getDocument( { url } ).promise;
		// Do not keep a failed load: a retry should try again.
		promise.catch( () => documents.delete( url ) );
		documents.set( url, promise );
	}
	return documents.get( url );
}

/**
 * Size of the first page, in millimeters.
 *
 * @param {string} url PDF URL.
 * @return {Promise<{pageWidth: number, pageHeight: number}>} Page size.
 */
export async function readPdfPageSize( url ) {
	const pdf = await loadPdf( url );
	const page = await pdf.getPage( 1 );
	const viewport = page.getViewport( { scale: 1 } );
	return {
		pageWidth: round1( ( viewport.width * 25.4 ) / 72 ),
		pageHeight: round1( ( viewport.height * 25.4 ) / 72 ),
	};
}

// Resolution of the preview, as WordPress makes them, and its longest side.
const PREVIEW_DPI = 128;
const PREVIEW_MAX_PIXELS = 2000;

/**
 * Draws the first page of a PDF and stores it as its preview image in the
 * Media Library, for servers that cannot read PDF files.
 *
 * @param {number} id  Attachment id of the PDF.
 * @param {string} url PDF URL.
 * @return {Promise<string>} URL of the preview image, empty without one.
 */
export async function savePdfPreview( id, url ) {
	const pdf = await loadPdf( url );
	const page = await pdf.getPage( 1 );
	const natural = page.getViewport( { scale: 1 } );
	const viewport = page.getViewport( {
		scale: Math.min(
			PREVIEW_DPI / 72,
			PREVIEW_MAX_PIXELS / Math.max( natural.width, natural.height )
		),
	} );
	const canvas = document.createElement( 'canvas' );
	canvas.width = Math.round( viewport.width );
	canvas.height = Math.round( viewport.height );
	await page.render( { canvas, viewport } ).promise;
	const image = await new Promise( ( resolve ) =>
		canvas.toBlob( resolve, 'image/jpeg', 0.9 )
	);
	const response = await apiFetch( {
		path: `/ctbd/v1/pdf-preview/${ id }`,
		method: 'POST',
		headers: { 'Content-Type': 'image/jpeg' },
		body: image,
	} );
	return response.preview;
}

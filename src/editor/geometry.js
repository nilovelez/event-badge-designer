/**
 * Size helpers. Every size in the design is in millimeters.
 */

// Same limits as the server (includes/design.php).
export const LIMITS = {
	width: { min: 20, max: 500 },
	height: { min: 20, max: 500 },
	bleed: { min: 0, max: 10 },
	safe: { min: 0, max: 30 },
};

export const RECOMMENDED_DPI = 300;

export function round1( value ) {
	return Math.round( value * 10 ) / 10;
}

/**
 * Page size including the bleed on every side.
 *
 * @param {Object} size {width, height, bleed}.
 * @return {{width: number, height: number}} Page size in mm.
 */
export function pageSize( size ) {
	return {
		width: round1( size.width + 2 * size.bleed ),
		height: round1( size.height + 2 * size.bleed ),
	};
}

/**
 * Size of each printed page, without crop marks. A folded badge prints
 * the face twice, one above the other, joined at the fold without bleed
 * between them: twice the trim height, plus the bleed at the top and the
 * bottom.
 *
 * @param {Object}  size   {width, height, bleed}.
 * @param {boolean} folded Whether the badge is folded.
 * @return {{width: number, height: number}} Page size in mm.
 */
export function printedPageSize( size, folded ) {
	return {
		width: round1( size.width + 2 * size.bleed ),
		height: round1( ( folded ? 2 : 1 ) * size.height + 2 * size.bleed ),
	};
}

// Crop marks: 5 mm long, starting at the edge of the bleed. The page grows
// by the bleed plus 6 mm on every side to make room for them.
export const CROP_MARK_LENGTH = 5;
export const CROP_MARK_SPARE = 1;

// Hole mark: a vertical line at the top center, this long inside the trim,
// in mm, that marks the center for punching the lanyard hole. It starts in
// the bleed, so it still reaches the edge if the cut is slightly off.
export const HOLE_MARK_LENGTH = 15;

/**
 * Size of each PDF page. Here and not in build-pdf.js, so the PDF dialogs
 * can show it before pdf-lib loads.
 *
 * @param {Object} design Design.
 * @return {{margin: number, width: number, height: number}} In mm: the space around the trim box and the page size.
 */
export function pageGeometry( design ) {
	const { width, height, bleed } = design.size;
	let margin = bleed;
	if ( design.cropMarks ) {
		margin = bleed + CROP_MARK_LENGTH + CROP_MARK_SPARE;
	}
	// A folded badge prints the face twice, joined at the fold.
	const faces = design.folded ? 2 : 1;
	return {
		margin,
		width: width + 2 * margin,
		height: faces * height + 2 * margin,
	};
}

/**
 * Resolution of a bitmap background printed on the page with bleed.
 *
 * @param {Object} background Background from the design.
 * @param {Object} size       Print size.
 * @return {number|null} Dots per inch (the lower of both axes), or null for a PDF.
 */
export function effectiveDpi( background, size ) {
	if (
		! background ||
		background.type === 'pdf' ||
		! background.pixelWidth
	) {
		return null;
	}
	const page = pageSize( size );
	return Math.round(
		Math.min(
			background.pixelWidth / ( page.width / 25.4 ),
			background.pixelHeight / ( page.height / 25.4 )
		)
	);
}

/**
 * Pixels needed for the page at the recommended resolution.
 *
 * @param {Object} size Print size.
 * @return {{width: number, height: number}} Pixels.
 */
export function recommendedPixels( size ) {
	const page = pageSize( size );
	return {
		width: Math.ceil( ( page.width / 25.4 ) * RECOMMENDED_DPI ),
		height: Math.ceil( ( page.height / 25.4 ) * RECOMMENDED_DPI ),
	};
}

/**
 * Proportions of a background: the width of the whole file, bleed included,
 * divided by its height.
 *
 * @param {Object|null} background Background from the design.
 * @return {number|null} Proportions, or null without a background.
 */
export function backgroundRatio( background ) {
	if ( ! background ) {
		return null;
	}
	const isPdf = background.type === 'pdf';
	const width = isPdf ? background.pageWidth : background.pixelWidth;
	const height = isPdf ? background.pageHeight : background.pixelHeight;
	return width && height ? width / height : null;
}

/**
 * Whether a print size is within limits.
 *
 * @param {Object} size {width, height}.
 * @return {boolean} True when it is.
 */
export function isValidSize( size ) {
	return [ 'width', 'height' ].every(
		( side ) =>
			size[ side ] >= LIMITS[ side ].min &&
			size[ side ] <= LIMITS[ side ].max
	);
}

/**
 * The print size after changing one of its fields. With a background, the
 * width and the height are linked, so it is never stretched or cropped:
 * changing one changes the other. The proportions are those of the whole
 * file, which includes the bleed. Changing the bleed keeps the size of the
 * file, so the trim changes.
 *
 * @param {Object|null} background Background from the design.
 * @param {Object}      size       Print size.
 * @param {string}      field      width, height, bleed or safe.
 * @param {number}      value      New value, in mm.
 * @return {Object} New print size.
 */
export function changeSize( background, size, field, value ) {
	const next = { ...size, [ field ]: value };
	const ratio = backgroundRatio( background );
	if ( ! ratio || field === 'safe' ) {
		return next;
	}
	if ( field === 'height' ) {
		next.width = round1(
			( value + 2 * size.bleed ) * ratio - 2 * size.bleed
		);
		return next;
	}
	if ( field === 'bleed' ) {
		next.width = round1( size.width + 2 * ( size.bleed - value ) );
	}
	next.height = round1(
		( next.width + 2 * next.bleed ) / ratio - 2 * next.bleed
	);
	return next;
}

/**
 * Limits of a field of the print size: with a background, those that keep
 * both the width and the height within theirs.
 *
 * @param {Object|null} background Background from the design.
 * @param {Object}      size       Print size.
 * @param {string}      field      width or height.
 * @return {{min: number, max: number}} Limits, in mm.
 */
export function sizeLimits( background, size, field ) {
	const { min, max } = LIMITS[ field ];
	if ( ! backgroundRatio( background ) ) {
		return { min, max };
	}
	const other = field === 'width' ? 'height' : 'width';
	const at = ( value ) =>
		changeSize( background, size, other, value )[ field ];
	return {
		min: Math.max( min, at( LIMITS[ other ].min ) ),
		max: Math.min( max, at( LIMITS[ other ].max ) ),
	};
}

/**
 * The print size proposed for a background just chosen: the real size of a
 * PDF, and for an image the current width. A new version of the current
 * background, with the same proportions, keeps the current width.
 *
 * @param {Object}      background Background just chosen.
 * @param {Object|null} previous   Current background.
 * @param {Object}      size       Current print size.
 * @return {Object} Print size.
 */
export function proposedSize( background, previous, size ) {
	const ratio = backgroundRatio( background );
	const previousRatio = backgroundRatio( previous );
	const sameShape =
		previousRatio && Math.abs( ratio / previousRatio - 1 ) <= 0.01;
	if ( background.type === 'pdf' && ! sameShape ) {
		const real = changeSize(
			background,
			size,
			'width',
			round1( background.pageWidth - 2 * size.bleed )
		);
		if ( isValidSize( real ) ) {
			return real;
		}
	}
	return changeSize( background, size, 'width', size.width );
}

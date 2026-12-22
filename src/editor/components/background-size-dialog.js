/**
 * Shown when a background is chosen: asks for the print size, which always
 * keeps the proportions of the background, how much of the file is bleed,
 * and the badge type, single or folded.
 */
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { Button, Modal, Notice } from '@wordpress/components';
import { BadgeTypeControl } from './badge-type';
import { SizeFields } from './size-fields';
import {
	LIMITS,
	RECOMMENDED_DPI,
	effectiveDpi,
	isValidSize,
	pageSize,
	proposedSize,
} from '../geometry';

export function BackgroundSizeDialog( {
	background,
	previous,
	size,
	folded: initialFolded,
	onApply,
	onCancel,
} ) {
	const [ folded, setFolded ] = useState( !! initialFolded );
	const [ newSize, setNewSize ] = useState( () =>
		proposedSize( background, previous, size )
	);
	const page = pageSize( newSize );
	const valid = isValidSize( newSize );
	const dpi = effectiveDpi( background, newSize );

	return (
		<Modal
			title={ __( 'Badge size and type', 'event-badge-designer' ) }
			onRequestClose={ onCancel }
			className="ctbd-size-dialog"
		>
			<p>
				{ background.type === 'pdf'
					? sprintf(
							/* translators: 1: PDF page width, 2: PDF page height, in millimeters. */
							__(
								'This PDF page is %1$s × %2$s mm, bleed included. It can be printed at another size, always with the same proportions.',
								'event-badge-designer'
							),
							background.pageWidth,
							background.pageHeight
						)
					: sprintf(
							/* translators: 1: image width, 2: image height, in pixels. */
							__(
								'This image is %1$s × %2$s px, bleed included. Choose the print size: it always keeps the proportions of the image.',
								'event-badge-designer'
							),
							background.pixelWidth,
							background.pixelHeight
						) }
			</p>
			<SizeFields
				background={ background }
				size={ newSize }
				onChange={ setNewSize }
			/>

			<p>
				{ sprintf(
					/* translators: 1: width, 2: height, 3: width with bleed, 4: height with bleed, all in millimeters. */
					__(
						'Print size: %1$s × %2$s mm. Page with bleed: %3$s × %4$s mm.',
						'event-badge-designer'
					),
					newSize.width,
					newSize.height,
					page.width,
					page.height
				) }
			</p>
			{ dpi !== null && (
				<Notice
					status={ dpi >= RECOMMENDED_DPI ? 'info' : 'warning' }
					isDismissible={ false }
				>
					{ dpi < RECOMMENDED_DPI
						? sprintf(
								/* translators: 1: resolution of the image, 2: recommended resolution, in dpi. */
								__(
									'%1$d dpi at this size: too low for print. %2$d dpi are recommended.',
									'event-badge-designer'
								),
								dpi,
								RECOMMENDED_DPI
							)
						: sprintf(
								/* translators: %d: resolution of the image, in dpi. */
								__(
									'%d dpi at this size.',
									'event-badge-designer'
								),
								dpi
							) }
				</Notice>
			) }
			{ ! valid && (
				<Notice status="error" isDismissible={ false }>
					{ sprintf(
						/* translators: 1: minimum, 2: maximum size, in millimeters. */
						__(
							'The print size must be between %1$d and %2$d mm on each side.',
							'event-badge-designer'
						),
						LIMITS.width.min,
						LIMITS.width.max
					) }
				</Notice>
			) }

			<BadgeTypeControl
				folded={ folded }
				size={ newSize }
				onChange={ setFolded }
			/>

			<div className="ctbd-size-dialog__actions">
				<Button variant="tertiary" onClick={ onCancel }>
					{ __( 'Cancel', 'event-badge-designer' ) }
				</Button>
				<Button
					variant="primary"
					disabled={ ! valid }
					onClick={ () => onApply( newSize, folded ) }
				>
					{ __( 'Use this background', 'event-badge-designer' ) }
				</Button>
			</div>
		</Modal>
	);
}

/**
 * The width, height and bleed fields, in the Print size panel and in the
 * dialog of a background just chosen. With a background, the width and the
 * height are linked, with a chain between them, and keep its proportions.
 */
import { __ } from '@wordpress/i18n';
import { Icon, Tooltip } from '@wordpress/components';
import { link } from '@wordpress/icons';
import { MmField } from './mm-field';
import { LIMITS, backgroundRatio, changeSize, sizeLimits } from '../geometry';

export function SizeFields( { background, size, onChange } ) {
	const linked = !! backgroundRatio( background );
	const change = ( field ) => ( value ) =>
		onChange( changeSize( background, size, field, value ) );
	const note = __(
		'Linked: the background keeps its proportions.',
		'event-badge-designer'
	);

	return (
		<div className={ 'ctbd-size-grid' + ( linked ? ' is-linked' : '' ) }>
			<MmField
				label={ __( 'Width', 'event-badge-designer' ) }
				value={ size.width }
				{ ...sizeLimits( background, size, 'width' ) }
				onChange={ change( 'width' ) }
			/>
			{ linked && (
				<Tooltip text={ note }>
					<span
						className="ctbd-size-grid__link"
						role="img"
						aria-label={ note }
					>
						<Icon icon={ link } size={ 20 } />
					</span>
				</Tooltip>
			) }
			<MmField
				label={ __( 'Height', 'event-badge-designer' ) }
				value={ size.height }
				{ ...sizeLimits( background, size, 'height' ) }
				onChange={ change( 'height' ) }
			/>
			<MmField
				label={ __( 'Bleed', 'event-badge-designer' ) }
				value={ size.bleed }
				{ ...LIMITS.bleed }
				onChange={ change( 'bleed' ) }
			/>
		</div>
	);
}

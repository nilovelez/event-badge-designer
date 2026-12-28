/**
 * The fixed right sidebar, with the Document and Element tabs.
 */
import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	Button,
	Modal,
	Notice,
	PanelBody,
	Spinner,
	ToggleControl,
} from '@wordpress/components';
import {
	chevronDown,
	chevronUp,
	trash,
	typography,
	image,
	grid,
} from '@wordpress/icons';
import { MmField } from './mm-field';
import { SizeFields } from './size-fields';
import { DefaultBackgroundButton } from './default-background-button';
import { AttendeesList } from './attendees-list';
import { ElementPanel } from './element-panel';
import { scriptById, sortScripts } from '../../shared/scripts';
import { fontLibraryUrl, isInstalled } from '../fonts';
import { FontLink } from './font-link';
import { BadgeTypeControl } from './badge-type';
import { elementLabel, isPastTrim, moveInsideSafeArea } from '../elements';
import {
	LIMITS,
	RECOMMENDED_DPI,
	effectiveDpi,
	pageSize,
	recommendedPixels,
} from '../geometry';

const TYPE_NAMES = { pdf: 'PDF', png: 'PNG', jpg: 'JPG' };
const ELEMENT_ICONS = { text: typography, gravatar: image, qr: grid };

/**
 * Miniature of the background: the image itself, or the preview image of a
 * PDF. Without one, or if it does not load, the document icon of WordPress.
 *
 * @param {Object}      props
 * @param {string}      props.type Type of the background.
 * @param {Object|null} props.file {url, preview} of the background, or null.
 */
function BackgroundThumb( { type, file } ) {
	const [ failedUrl, setFailedUrl ] = useState( null );
	const url = file && ( type === 'pdf' ? file.preview : file.url );

	if ( ! url || url === failedUrl ) {
		return (
			<span className="ctbd-background-card__thumb is-icon">
				<img src={ window.ctbdSettings.documentIcon } alt="" />
			</span>
		);
	}
	return (
		<img
			className="ctbd-background-card__thumb"
			src={ url }
			alt=""
			onError={ () => setFailedUrl( url ) }
		/>
	);
}

function BackgroundPanel( {
	design,
	backgroundFile,
	onSelectBackground,
	onDefaultBackground,
	loadingDefault,
	onRemove,
} ) {
	const { background, size } = design;

	if ( ! background ) {
		return (
			<PanelBody title={ __( 'Background', 'event-badge-designer' ) }>
				<p>
					{ __(
						'A PDF, PNG or JPG file with the badge artwork, including the bleed.',
						'event-badge-designer'
					) }
				</p>
				<div className="ctbd-button-row">
					<Button variant="secondary" onClick={ onSelectBackground }>
						{ __( 'Select background', 'event-badge-designer' ) }
					</Button>
					<DefaultBackgroundButton
						onClick={ onDefaultBackground }
						loading={ loadingDefault }
					/>
				</div>
			</PanelBody>
		);
	}

	const dpi = effectiveDpi( background, size );
	let detail;
	if ( background.type === 'pdf' ) {
		detail = sprintf(
			/* translators: 1: width, 2: height of the PDF page, in millimeters. */
			__( 'PDF, vector · %1$s × %2$s mm', 'event-badge-designer' ),
			background.pageWidth,
			background.pageHeight
		);
	} else {
		detail = sprintf(
			/* translators: 1: file type (PNG or JPG), 2: width, 3: height, in pixels; 4: resolution, in dpi. */
			__( '%1$s · %2$d × %3$d px · %4$d dpi', 'event-badge-designer' ),
			TYPE_NAMES[ background.type ],
			background.pixelWidth,
			background.pixelHeight,
			dpi
		);
	}

	return (
		<PanelBody title={ __( 'Background', 'event-badge-designer' ) }>
			<div className="ctbd-background-card">
				<BackgroundThumb
					type={ background.type }
					file={ backgroundFile }
				/>
				<span className="ctbd-background-card__text">
					<strong>
						{ backgroundFile
							? backgroundFile.filename
							: __( 'Missing file', 'event-badge-designer' ) }
					</strong>
					<span>{ detail }</span>
				</span>
			</div>
			{ ! backgroundFile && (
				<Notice status="error" isDismissible={ false }>
					{ __(
						'The background file is no longer in the Media Library. Select it again.',
						'event-badge-designer'
					) }
				</Notice>
			) }
			{ dpi !== null && dpi < RECOMMENDED_DPI && (
				<Notice status="warning" isDismissible={ false }>
					{ sprintf(
						/* translators: 1: recommended resolution, in dpi; 2: width, 3: height, in pixels. */
						__(
							'Low resolution for print. At this size, %1$d dpi needs %2$d × %3$d px.',
							'event-badge-designer'
						),
						RECOMMENDED_DPI,
						recommendedPixels( size ).width,
						recommendedPixels( size ).height
					) }
				</Notice>
			) }
			<div className="ctbd-button-row">
				<Button variant="secondary" onClick={ onSelectBackground }>
					{ __( 'Replace', 'event-badge-designer' ) }
				</Button>
				{ ! backgroundFile && (
					<DefaultBackgroundButton
						onClick={ onDefaultBackground }
						loading={ loadingDefault }
					/>
				) }
				<Button variant="tertiary" isDestructive onClick={ onRemove }>
					{ __( 'Remove', 'event-badge-designer' ) }
				</Button>
			</div>
		</PanelBody>
	);
}

/**
 * Warns about elements that go past the trim, for example after the print
 * size changed, and offers to bring them back inside.
 *
 * @param {Object}   props
 * @param {Object}   props.design       Design.
 * @param {Function} props.updateDesign Design updater.
 */
function PastTrimNotice( { design, updateDesign } ) {
	const past = design.elements.filter( ( element ) =>
		isPastTrim( element, design.size )
	);
	if ( ! past.length ) {
		return null;
	}
	const message = sprintf(
		/* translators: 1: number of elements, 2: their names. */
		_n(
			'%1$d element goes past the edge of the badge and will be cut: %2$s.',
			'%1$d elements go past the edge of the badge and will be cut: %2$s.',
			past.length,
			'event-badge-designer'
		),
		past.length,
		past.map( elementLabel ).join( ', ' )
	);
	return (
		<Notice
			status="warning"
			isDismissible={ false }
			spokenMessage={ message }
		>
			{ message }{ ' ' }
			<Button
				variant="link"
				onClick={ () =>
					updateDesign( ( current ) => ( {
						...current,
						elements: current.elements.map( ( element ) =>
							isPastTrim( element, current.size )
								? moveInsideSafeArea( element, current.size )
								: element
						),
					} ) )
				}
			>
				{ __( 'Move them inside', 'event-badge-designer' ) }
			</Button>
		</Notice>
	);
}

function PrintSizePanel( { design, updateDesign } ) {
	const { size } = design;
	const page = pageSize( size );
	const setFlag = ( key ) => ( value ) =>
		updateDesign( ( current ) => ( { ...current, [ key ]: value } ) );

	return (
		<PanelBody title={ __( 'Print size', 'event-badge-designer' ) }>
			<SizeFields
				background={ design.background }
				size={ size }
				onChange={ ( next ) =>
					updateDesign( ( current ) => ( {
						...current,
						size: next,
					} ) )
				}
			/>
			<p className="ctbd-help">
				{ sprintf(
					/* translators: 1: width, 2: height of the page with bleed, in millimeters. */
					__(
						'Millimeters. Page with bleed: %1$s × %2$s mm.',
						'event-badge-designer'
					),
					page.width,
					page.height
				) }
			</p>
			<PastTrimNotice design={ design } updateDesign={ updateDesign } />
			<BadgeTypeControl
				folded={ !! design.folded }
				size={ size }
				onChange={ setFlag( 'folded' ) }
			/>
			<MmField
				label={ __( 'Safe area', 'event-badge-designer' ) }
				value={ size.safe }
				{ ...LIMITS.safe }
				onChange={ ( safe ) =>
					updateDesign( ( current ) => ( {
						...current,
						size: { ...current.size, safe },
					} ) )
				}
				help={ __(
					'Margin inside the trim for text and images.',
					'event-badge-designer'
				) }
			/>
			<div className="ctbd-toggles">
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __(
						'Crop marks in the PDF',
						'event-badge-designer'
					) }
					checked={ design.cropMarks }
					onChange={ setFlag( 'cropMarks' ) }
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __(
						'Mark for the lanyard hole',
						'event-badge-designer'
					) }
					help={ __(
						'Small line at the top center to help punch the hole.',
						'event-badge-designer'
					) }
					checked={ !! design.holeMark }
					onChange={ setFlag( 'holeMark' ) }
				/>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __(
						'Show trim and safe area',
						'event-badge-designer'
					) }
					checked={ design.guides }
					onChange={ setFlag( 'guides' ) }
				/>
			</div>
		</PanelBody>
	);
}

function ElementsPanel( {
	design,
	updateDesign,
	selectedId,
	onSelectElement,
	onReorder,
	onDelete,
} ) {
	const elements = design.elements;
	if ( ! elements.length ) {
		return (
			<PanelBody title={ __( 'Elements', 'event-badge-designer' ) }>
				<p className="ctbd-help">
					{ __(
						'No elements. Add one with the + button.',
						'event-badge-designer'
					) }
				</p>
			</PanelBody>
		);
	}
	// Top layer first, as in layer lists.
	const rows = [ ...elements ].reverse();
	return (
		<PanelBody title={ __( 'Elements', 'event-badge-designer' ) }>
			<PastTrimNotice design={ design } updateDesign={ updateDesign } />
			<ul className="ctbd-layers">
				{ rows.map( ( element ) => {
					const index = elements.indexOf( element );
					return (
						<li
							key={ element.id }
							className={
								element.id === selectedId ? 'is-selected' : ''
							}
						>
							<Button
								className="ctbd-layers__name"
								icon={ ELEMENT_ICONS[ element.type ] }
								onClick={ () => onSelectElement( element.id ) }
							>
								{ elementLabel( element ) }
							</Button>
							<Button
								size="small"
								icon={ chevronUp }
								label={ __(
									'Bring forward',
									'event-badge-designer'
								) }
								disabled={ index === elements.length - 1 }
								onClick={ () => onReorder( element.id, 1 ) }
							/>
							<Button
								size="small"
								icon={ chevronDown }
								label={ __(
									'Send backward',
									'event-badge-designer'
								) }
								disabled={ index === 0 }
								onClick={ () => onReorder( element.id, -1 ) }
							/>
							<Button
								size="small"
								icon={ trash }
								label={ __( 'Delete', 'event-badge-designer' ) }
								onClick={ () => onDelete( element.id ) }
							/>
						</li>
					);
				} ) }
			</ul>
		</PanelBody>
	);
}

/**
 * A warning with a list of attendees to check, each a link to their badge.
 *
 * @param {Object}   props         Props.
 * @param {Array}    props.items   Attendees: {number, name}.
 * @param {string}   props.summary What they have in common.
 * @param {Function} props.detail  Optional: extra text for each one.
 * @param {Function} props.onGoTo  Shows an attendee's badge.
 * @return {Element|null} Notice.
 */
function AttendeeNotice( { items, summary, detail, onGoTo } ) {
	if ( ! items.length ) {
		return null;
	}
	// A plain-text spokenMessage: without it, Notice serializes its children
	// for screen readers, which renders the Buttons outside React and breaks
	// the editor when the list changes.
	return (
		<Notice
			status="warning"
			isDismissible={ false }
			spokenMessage={ summary + '.' }
		>
			{ summary }:
			<ul className="ctbd-overflow-list">
				{ items.slice( 0, 50 ).map( ( item ) => (
					<li key={ item.number }>
						<Button
							variant="link"
							onClick={ () => onGoTo( item.number ) }
						>
							#{ item.number } { item.name }
						</Button>
						{ detail && ' (' + detail( item ) + ')' }
					</li>
				) ) }
			</ul>
			{ items.length > 50 && (
				<span>
					{ sprintf(
						/* translators: %d: number of attendees not listed. */
						__( '…and %d more.', 'event-badge-designer' ),
						items.length - 50
					) }
				</span>
			) }
		</Notice>
	);
}

/**
 * The scripts the badges need beyond the fonts of their text boxes, with how
 * many attendees use each and the font that prints them, or the one to
 * install (milestone 13).
 *
 * @param {Object} props         Props.
 * @param {Object} props.scripts By script id: {count, families, unresolved}.
 * @return {Element|null} Table.
 */
function ScriptTable( { scripts } ) {
	const ids = sortScripts( Object.keys( scripts || {} ) );
	if ( ! ids.length ) {
		return null;
	}
	return (
		<div className="ctbd-script-table">
			<p className="ctbd-label">
				{ __( 'Other scripts', 'event-badge-designer' ) }
			</p>
			<table>
				<thead>
					<tr>
						<th>{ __( 'Script', 'event-badge-designer' ) }</th>
						<th>
							{ __( 'Install font', 'event-badge-designer' ) }
						</th>
					</tr>
				</thead>
				<tbody>
					{ ids.map( ( id ) => {
						const script = scriptById( id );
						const entry = scripts[ id ];
						// Those already printed with a fallback, in green, and
						// those still waiting for a font: a script can have both.
						const printed = entry.count - entry.unresolved;
						let pending = null;
						if ( ! entry.unresolved ) {
							pending = null;
						} else if ( ! script.font ) {
							pending = __(
								'No font can print them',
								'event-badge-designer'
							);
						} else if (
							script.font === 'Inter' ||
							isInstalled( script.font )
						) {
							pending = __(
								'Mixed with another script: split the box',
								'event-badge-designer'
							);
						} else {
							pending = <FontLink name={ script.font } />;
						}
						const both = printed > 0 && entry.unresolved > 0;
						const status = (
							<>
								{ printed > 0 && (
									<span className="is-done">
										<span aria-hidden="true">✓ </span>
										{ entry.families.join( ', ' ) }
									</span>
								) }
								{ both && <br /> }
								{ pending }
							</>
						);
						return (
							<tr key={ id }>
								<td>
									{ sprintf(
										/* translators: 1: a script, such as Japanese, 2: number of attendees. */
										__(
											'%1$s (%2$d)',
											'event-badge-designer'
										),
										script.label,
										entry.count
									) }
								</td>
								<td>{ status }</td>
							</tr>
						);
					} ) }
				</tbody>
			</table>
			{ fontLibraryUrl() &&
				ids.some( ( id ) => scripts[ id ].unresolved > 0 ) && (
					<p className="ctbd-help">
						{ __(
							'Reload this page after installing a font.',
							'event-badge-designer'
						) }
					</p>
				) }
		</div>
	);
}

function AttendeesPanel( {
	attendees,
	usesGravatar,
	overflows,
	missing,
	scriptStats,
	onGoTo,
	design,
	updateDesign,
} ) {
	const [ open, setOpen ] = useState( false );
	const { data, error } = attendees;

	let body;
	if ( error ) {
		body = (
			<Notice status="warning" isDismissible={ false }>
				{ error }
			</Notice>
		);
	} else if ( ! data ) {
		body = <Spinner />;
	} else {
		body = (
			<>
				<p>
					{ sprintf(
						/* translators: %d: number of attendees. */
						_n(
							'%d attendee, in purchase order.',
							'%d attendees, in purchase order.',
							data.attendees.length,
							'event-badge-designer'
						),
						data.attendees.length
					) }
				</p>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __(
						'Fix names written in all caps or all lowercase',
						'event-badge-designer'
					) }
					help={ sprintf(
						/* translators: %d: number of attendees. */
						_n(
							'%d attendee has a name written that way.',
							'%d attendees have a name written that way.',
							data.stats.namesNormalized,
							'event-badge-designer'
						),
						data.stats.namesNormalized
					) }
					checked={ design.fixNames !== false }
					onChange={ ( value ) =>
						updateDesign( ( current ) => ( {
							...current,
							fixNames: value,
						} ) )
					}
				/>
				<p className="ctbd-help">
					{ sprintf(
						/* translators: %d: number of attendees. */
						__(
							'%d without a WordPress.org username (no QR code).',
							'event-badge-designer'
						),
						data.stats.withoutUsername
					) }
					<br />
					{ sprintf(
						/* translators: %s: where the attendees come from, CampTix or a CSV file. */
						__( 'Source: %s', 'event-badge-designer' ),
						data.source
					) }
				</p>
				<AttendeeNotice
					items={ overflows }
					summary={ sprintf(
						/* translators: %d: number of attendees. */
						_n(
							'%d attendee has text that does not fit and is cut',
							'%d attendees have text that does not fit and is cut',
							overflows.length,
							'event-badge-designer'
						),
						overflows.length
					) }
					onGoTo={ onGoTo }
				/>
				<ScriptTable scripts={ scriptStats } />
				<AttendeeNotice
					items={ missing }
					summary={ sprintf(
						/* translators: %d: number of attendees. */
						_n(
							'%d attendee has characters the font cannot print',
							'%d attendees have characters the font cannot print',
							missing.length,
							'event-badge-designer'
						),
						missing.length
					) }
					detail={ ( item ) =>
						item.scripts
							.map( ( id ) => scriptById( id ).label )
							.join( ', ' )
					}
					onGoTo={ onGoTo }
				/>
				<Button variant="secondary" onClick={ () => setOpen( true ) }>
					{ __( 'View list', 'event-badge-designer' ) }
				</Button>
				{ open && (
					<Modal
						title={ __( 'Attendees', 'event-badge-designer' ) }
						onRequestClose={ () => setOpen( false ) }
						size="fill"
					>
						<AttendeesList
							data={ data }
							usesGravatar={ usesGravatar }
						/>
					</Modal>
				) }
			</>
		);
	}

	return (
		<PanelBody
			title={ __( 'Attendees', 'event-badge-designer' ) }
			initialOpen={ true }
		>
			{ body }
		</PanelBody>
	);
}

function DocumentTab( props ) {
	return (
		<>
			<BackgroundPanel { ...props } />
			<PrintSizePanel { ...props } />
			<ElementsPanel { ...props } />
			<AttendeesPanel
				attendees={ props.attendees }
				usesGravatar={ props.usesGravatar }
				overflows={ props.overflows }
				missing={ props.missing }
				scriptStats={ props.scriptStats }
				onGoTo={ props.onGoTo }
				design={ props.design }
				updateDesign={ props.updateDesign }
			/>
		</>
	);
}

function tabs() {
	return [
		{ name: 'document', title: __( 'Document', 'event-badge-designer' ) },
		{ name: 'element', title: __( 'Element', 'event-badge-designer' ) },
	];
}

export function Sidebar( props ) {
	const { tab, onTab } = props;
	return (
		<aside
			className="ctbd-sidebar"
			aria-label={ __( 'Settings', 'event-badge-designer' ) }
		>
			<div className="ctbd-sidebar__tabs" role="tablist">
				{ tabs().map( ( item ) => (
					<button
						key={ item.name }
						type="button"
						role="tab"
						id={ 'ctbd-tab-' + item.name }
						aria-selected={ tab === item.name }
						aria-controls={ 'ctbd-tabpanel-' + item.name }
						className={
							'ctbd-sidebar__tab' +
							( tab === item.name ? ' is-active' : '' )
						}
						onClick={ () => onTab( item.name ) }
					>
						{ item.title }
					</button>
				) ) }
			</div>
			<div
				role="tabpanel"
				id={ 'ctbd-tabpanel-' + tab }
				aria-labelledby={ 'ctbd-tab-' + tab }
			>
				{ tab === 'document' ? (
					<DocumentTab { ...props } />
				) : (
					<ElementPanel
						element={ props.selectedElement }
						layout={
							props.selectedElement
								? props.layouts[ props.selectedElement.id ]
								: null
						}
						textStats={
							props.selectedElement
								? props.textStats[ props.selectedElement.id ]
								: null
						}
						questions={ props.attendees.questions }
						images={ props.images }
						onPickImage={ props.onPickImage }
						onChange={ props.onChangeElement }
						onDelete={ () =>
							props.onDelete( props.selectedElement.id )
						}
					/>
				) }
			</div>
		</aside>
	);
}

/**
 * The new badge wizard and the Data source page (milestone 15).
 *
 * New badge: two steps, the name with the attendees, then the background;
 * it creates the badge design and opens its editor. Data source: the first
 * step alone, to change the name and the attendees of a badge design.
 *
 * With CampTix the attendees are filtered by ticket type and admin flag.
 * What is saved is what the organizer unchecks, so a ticket type or flag
 * created later is included.
 */
import { createRoot, useEffect, useMemo, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	Button,
	CheckboxControl,
	Notice,
	Spinner,
	TextControl,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import './wizard.scss';

const settings = window.ctbdWizard || {};
const NO_FLAGS = ':none';
const BACKGROUND_TYPES = [ 'application/pdf', 'image/png', 'image/jpeg' ];

/**
 * Whether an attendee gets the badge, as in ctbd_attendee_in_source().
 *
 * @param {Array}       match           [ticket key, flag keys].
 * @param {Set<string>} excludedTickets Unchecked ticket types.
 * @param {Set<string>} excludedFlags   Unchecked flags, NO_FLAGS included.
 * @return {boolean} Whether they get it.
 */
function passes( match, excludedTickets, excludedFlags ) {
	const [ ticket, flags ] = match;
	if ( excludedTickets.has( ticket ) ) {
		return false;
	}
	if ( ! flags.length ) {
		return ! excludedFlags.has( NO_FLAGS );
	}
	return flags.some( ( flag ) => ! excludedFlags.has( flag ) );
}

/**
 * A set with one key added or removed.
 *
 * @param {Set<string>} set     Set.
 * @param {string}      key     Key.
 * @param {boolean}     checked Whether the key is checked (so not excluded).
 * @return {Set<string>} New set.
 */
function toggle( set, key, checked ) {
	const next = new Set( set );
	if ( checked ) {
		next.delete( key );
	} else {
		next.add( key );
	}
	return next;
}

let mediaFrame = null;

/**
 * Opens the Media Library to pick the background.
 *
 * @param {(attachment: Object) => void} onPick Called with the attachment.
 */
function pickBackground( onPick ) {
	if ( ! mediaFrame ) {
		mediaFrame = window.wp.media( {
			title: __( 'Badge background', 'camptix-badge-designer' ),
			button: {
				text: __( 'Use as background', 'camptix-badge-designer' ),
			},
			library: { type: BACKGROUND_TYPES },
			multiple: false,
		} );
	}
	mediaFrame.off( 'select' );
	mediaFrame.on( 'select', () => {
		onPick( mediaFrame.state().get( 'selection' ).first().toJSON() );
	} );
	mediaFrame.open();
}

function Steps( { step } ) {
	const steps = [
		__( 'Name and attendees', 'camptix-badge-designer' ),
		__( 'Background', 'camptix-badge-designer' ),
		__( 'Design', 'camptix-badge-designer' ),
	];
	return (
		<ol
			className="ctbd-steps"
			aria-label={ __( 'Steps', 'camptix-badge-designer' ) }
		>
			{ steps.map( ( label, index ) => {
				const number = index + 1;
				let state = '';
				if ( number < step ) {
					state = 'is-done';
				} else if ( number === step ) {
					state = 'is-current';
				}
				return (
					<li
						key={ label }
						className={ state }
						aria-current={ number === step ? 'step' : undefined }
					>
						<span className="ctbd-steps__number" aria-hidden="true">
							{ number < step ? '✓' : number }
						</span>
						{ label }
					</li>
				);
			} ) }
		</ol>
	);
}

function AttendeesFields( {
	options,
	excludedTickets,
	setExcludedTickets,
	excludedFlags,
	setExcludedFlags,
	total,
} ) {
	const ticketCounts = {};
	const flagCounts = { [ NO_FLAGS ]: 0 };
	for ( const [ ticket, flags ] of options.matches ) {
		ticketCounts[ ticket ] = ( ticketCounts[ ticket ] || 0 ) + 1;
		if ( ! flags.length ) {
			flagCounts[ NO_FLAGS ]++;
		}
		for ( const flag of flags ) {
			flagCounts[ flag ] = ( flagCounts[ flag ] || 0 ) + 1;
		}
	}

	if ( ! options.filterable ) {
		return (
			<p className="ctbd-wizard__source">
				{ __(
					'Every attendee in the list gets this badge.',
					'camptix-badge-designer'
				) }
			</p>
		);
	}

	const flagItems = [
		{
			key: NO_FLAGS,
			label: __( 'Tickets without flags', 'camptix-badge-designer' ),
		},
		...options.flags,
	];

	return (
		<>
			<p className="ctbd-wizard__source">
				{ __(
					'Attendees come from CampTix on this site, always up to date.',
					'camptix-badge-designer'
				) }
			</p>
			<fieldset className="ctbd-wizard__group">
				<legend>
					{ __( 'Ticket types', 'camptix-badge-designer' ) }
				</legend>
				<div className="ctbd-wizard__checks">
					{ options.tickets.map( ( ticket ) => (
						<CheckboxControl
							__nextHasNoMarginBottom
							key={ ticket.key }
							label={ sprintf(
								/* translators: 1: ticket type, 2: number of attendees. */
								__( '%1$s (%2$d)', 'camptix-badge-designer' ),
								ticket.label,
								ticketCounts[ ticket.key ] || 0
							) }
							checked={ ! excludedTickets.has( ticket.key ) }
							onChange={ ( checked ) =>
								setExcludedTickets(
									toggle(
										excludedTickets,
										ticket.key,
										checked
									)
								)
							}
						/>
					) ) }
				</div>
			</fieldset>
			{ options.flags.length > 0 && (
				<fieldset className="ctbd-wizard__group">
					<legend>
						{ __( 'Admin flags', 'camptix-badge-designer' ) }
					</legend>
					<p className="ctbd-wizard__help">
						{ __(
							'Uncheck the flags whose attendees do not get this badge. An attendee with several flags gets it if any of them is checked.',
							'camptix-badge-designer'
						) }
					</p>
					<div className="ctbd-wizard__checks">
						{ flagItems.map( ( flag ) => (
							<CheckboxControl
								__nextHasNoMarginBottom
								key={ flag.key }
								label={ sprintf(
									/* translators: 1: admin flag, 2: number of attendees. */
									__(
										'%1$s (%2$d)',
										'camptix-badge-designer'
									),
									flag.label,
									flagCounts[ flag.key ] || 0
								) }
								checked={ ! excludedFlags.has( flag.key ) }
								onChange={ ( checked ) =>
									setExcludedFlags(
										toggle(
											excludedFlags,
											flag.key,
											checked
										)
									)
								}
							/>
						) ) }
					</div>
				</fieldset>
			) }
			<p className="ctbd-wizard__total" role="status">
				{ sprintf(
					/* translators: %d: number of attendees. */
					_n(
						'%d attendee gets this badge.',
						'%d attendees get this badge.',
						total,
						'camptix-badge-designer'
					),
					total
				) }
			</p>
		</>
	);
}

function BackgroundStep( { background, setBackground, setError } ) {
	function choose() {
		pickBackground( ( attachment ) => {
			if ( ! BACKGROUND_TYPES.includes( attachment.mime ) ) {
				setError(
					__(
						'The background must be a PDF, PNG or JPG file.',
						'camptix-badge-designer'
					)
				);
				return;
			}
			setError( null );
			setBackground( attachment );
		} );
	}

	return (
		<section className="ctbd-wizard__card">
			<h2>{ __( 'Background', 'camptix-badge-designer' ) }</h2>
			<p className="ctbd-wizard__help">
				{ __(
					'A PDF, PNG or JPG file with the badge artwork, including the bleed. The editor then asks for the print size. You can also choose it later in the editor.',
					'camptix-badge-designer'
				) }
			</p>
			{ background ? (
				<div className="ctbd-wizard__file">
					<strong>{ background.filename }</strong>
					<Button variant="secondary" onClick={ choose }>
						{ __( 'Replace', 'camptix-badge-designer' ) }
					</Button>
					<Button
						variant="tertiary"
						isDestructive
						onClick={ () => setBackground( null ) }
					>
						{ __( 'Remove', 'camptix-badge-designer' ) }
					</Button>
				</div>
			) : (
				<Button variant="secondary" onClick={ choose }>
					{ __( 'Select or upload', 'camptix-badge-designer' ) }
				</Button>
			) }
		</section>
	);
}

function App() {
	const isNew = settings.mode !== 'source';
	const [ options, setOptions ] = useState( null );
	const [ loadError, setLoadError ] = useState( null );
	const [ step, setStep ] = useState( 1 );
	const [ name, setName ] = useState( '' );
	const [ excludedTickets, setExcludedTickets ] = useState( new Set() );
	const [ excludedFlags, setExcludedFlags ] = useState( new Set() );
	const [ background, setBackground ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( null );

	useEffect( () => {
		const requests = [ apiFetch( { path: '/ctbd/v1/source-options' } ) ];
		if ( ! isNew ) {
			requests.push(
				apiFetch( {
					path: `/ctbd/v1/badges/${ settings.badge }/source`,
				} )
			);
		}
		Promise.all( requests )
			.then( ( [ loaded, current ] ) => {
				if ( current ) {
					setName( current.name );
					setExcludedTickets(
						new Set( current.source.excludedTickets )
					);
					setExcludedFlags( new Set( current.source.excludedFlags ) );
				}
				setOptions( loaded );
			} )
			.catch( ( e ) => setLoadError( e.message || String( e ) ) );
	}, [ isNew ] );

	const total = useMemo(
		() =>
			options
				? options.matches.filter( ( match ) =>
						passes( match, excludedTickets, excludedFlags )
					).length
				: 0,
		[ options, excludedTickets, excludedFlags ]
	);

	if ( loadError ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ sprintf(
					/* translators: %s: error message. */
					__(
						'The attendees could not be loaded: %s',
						'camptix-badge-designer'
					),
					loadError
				) }
			</Notice>
		);
	}
	if ( ! options ) {
		return <Spinner />;
	}

	const source = {
		excludedTickets: [ ...excludedTickets ],
		excludedFlags: [ ...excludedFlags ],
	};
	const named = name.trim() !== '';

	async function create() {
		setSaving( true );
		setError( null );
		try {
			const created = await apiFetch( {
				path: '/ctbd/v1/badges',
				method: 'POST',
				data: {
					name,
					source,
					background: background ? background.id : 0,
				},
			} );
			window.location.href = created.editorUrl;
		} catch ( e ) {
			setError( e.message || String( e ) );
			setSaving( false );
		}
	}

	async function save() {
		setSaving( true );
		setError( null );
		try {
			await apiFetch( {
				path: `/ctbd/v1/badges/${ settings.badge }/source`,
				method: 'POST',
				data: { name, source },
			} );
			window.location.href = settings.listUrl + '&ctbd_saved=1';
		} catch ( e ) {
			setError( e.message || String( e ) );
			setSaving( false );
		}
	}

	return (
		<div className="ctbd-wizard">
			{ isNew && <Steps step={ step } /> }
			{ error && (
				<Notice status="error" onRemove={ () => setError( null ) }>
					{ error }
				</Notice>
			) }
			{ step === 1 && (
				<section className="ctbd-wizard__card">
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						className="ctbd-wizard__name"
						label={ __( 'Name', 'camptix-badge-designer' ) }
						help={ __(
							'Only you see it, in the list of badges. For example: Attendees, or Volunteers.',
							'camptix-badge-designer'
						) }
						value={ name }
						onChange={ setName }
					/>
					<AttendeesFields
						options={ options }
						excludedTickets={ excludedTickets }
						setExcludedTickets={ setExcludedTickets }
						excludedFlags={ excludedFlags }
						setExcludedFlags={ setExcludedFlags }
						total={ total }
					/>
				</section>
			) }
			{ step === 2 && (
				<BackgroundStep
					background={ background }
					setBackground={ setBackground }
					setError={ setError }
				/>
			) }
			<div className="ctbd-wizard__footer">
				{ step === 1 ? (
					<Button variant="secondary" href={ settings.listUrl }>
						{ __( 'Cancel', 'camptix-badge-designer' ) }
					</Button>
				) : (
					<Button
						variant="secondary"
						onClick={ () => setStep( 1 ) }
						disabled={ saving }
					>
						{ __( 'Back', 'camptix-badge-designer' ) }
					</Button>
				) }
				{ isNew && step === 1 && (
					<Button
						variant="primary"
						onClick={ () => setStep( 2 ) }
						disabled={ ! named }
					>
						{ __( 'Next: background', 'camptix-badge-designer' ) }
					</Button>
				) }
				{ isNew && step === 2 && (
					<Button
						variant="primary"
						onClick={ create }
						isBusy={ saving }
						disabled={ saving }
					>
						{ __(
							'Create and open the editor',
							'camptix-badge-designer'
						) }
					</Button>
				) }
				{ ! isNew && (
					<Button
						variant="primary"
						onClick={ save }
						isBusy={ saving }
						disabled={ saving || ! named }
					>
						{ __( 'Save', 'camptix-badge-designer' ) }
					</Button>
				) }
			</div>
		</div>
	);
}

const container = document.getElementById( 'ctbd-wizard' );
if ( container ) {
	createRoot( container ).render( <App /> );
}

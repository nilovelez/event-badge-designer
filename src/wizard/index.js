/**
 * The new badge wizard and the Data source page.
 *
 * New badge: the name with the attendees, then the background; it creates
 * the badge design and opens its editor. Data source: the same fields
 * without the background, to change the name and the attendees later.
 *
 * With CampTix (milestone 15) the attendees are filtered by ticket type and
 * admin flag. Without CampTix (milestone 16) they come from a CSV file in
 * the Media Library: the organizer says what each column holds, and can
 * filter by ticket type when a column holds it. What is saved is what the
 * organizer unchecks, so a ticket type or flag created later is included.
 */
import {
	createRoot,
	useEffect,
	useMemo,
	useRef,
	useState,
} from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import {
	Button,
	CheckboxControl,
	ExternalLink,
	Modal,
	Notice,
	SelectControl,
	Spinner,
	TextControl,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import './wizard.scss';

const settings = window.ctbdWizard || {};
const isCsv = ! settings.camptix;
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

const mediaFrames = {};

/**
 * Opens the Media Library to pick a file.
 *
 * @param {string}                       purpose 'background' or 'csv'.
 * @param {(attachment: Object) => void} onPick  Called with the attachment.
 */
function pickFile( purpose, onPick ) {
	if ( ! mediaFrames[ purpose ] ) {
		mediaFrames[ purpose ] = window.wp.media( {
			title:
				purpose === 'csv'
					? __( 'Attendee list', 'event-badge-designer' )
					: __( 'Badge background', 'event-badge-designer' ),
			button: {
				text:
					purpose === 'csv'
						? __( 'Use this list', 'event-badge-designer' )
						: __( 'Use as background', 'event-badge-designer' ),
			},
			library: {
				type: purpose === 'csv' ? [ 'text/csv' ] : BACKGROUND_TYPES,
			},
			multiple: false,
		} );
	}
	const frame = mediaFrames[ purpose ];
	frame.off( 'select' );
	frame.on( 'select', () => {
		onPick( frame.state().get( 'selection' ).first().toJSON() );
	} );
	frame.open();
}

/**
 * What a column can be used as, in the Columns step.
 *
 * @return {Array<{value: string, label: string}>} Options.
 */
function roleOptions() {
	return [
		{ value: 'first', label: __( 'First name', 'event-badge-designer' ) },
		{ value: 'last', label: __( 'Last name', 'event-badge-designer' ) },
		{
			value: 'email',
			label: __(
				'Email (Gravatar only, never printed)',
				'event-badge-designer'
			),
		},
		{
			value: 'username',
			label: __( 'WordPress.org username', 'event-badge-designer' ),
		},
		{
			value: 'ticket',
			label: __( 'Ticket type', 'event-badge-designer' ),
		},
		{
			value: 'question',
			label: __( 'Variable for text boxes', 'event-badge-designer' ),
		},
		{ value: 'id', label: __( 'Attendee ID', 'event-badge-designer' ) },
		{
			value: 'date',
			label: __( 'Purchase date', 'event-badge-designer' ),
		},
		{
			value: 'profile',
			label: __( 'WordPress.org profile URL', 'event-badge-designer' ),
		},
		{
			value: 'status',
			label: __(
				'Status (only confirmed tickets)',
				'event-badge-designer'
			),
		},
		{ value: 'skip', label: __( 'Don’t use', 'event-badge-designer' ) },
	];
}

function Steps( { labels, step } ) {
	return (
		<ol
			className="ctbd-steps"
			aria-label={ __( 'Steps', 'event-badge-designer' ) }
		>
			{ labels.map( ( label, index ) => {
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

function CsvFileField( { file, onPick, setError } ) {
	function choose() {
		pickFile( 'csv', ( attachment ) => {
			if ( ! /\.csv$/i.test( attachment.filename ) ) {
				setError(
					__(
						'The attendee list must be a CSV file.',
						'event-badge-designer'
					)
				);
				return;
			}
			setError( null );
			onPick( { id: attachment.id, filename: attachment.filename } );
		} );
	}
	return (
		<div className="ctbd-wizard__group">
			<h2>{ __( 'Attendee list', 'event-badge-designer' ) }</h2>
			<p className="ctbd-wizard__help">
				{ __(
					'A CSV file with one attendee per row. It can be the attendee export of a WordCamp site (Tickets › Tools › Export, as CSV), with any columns you add, or a file of your own.',
					'event-badge-designer'
				) }{ ' ' }
				<a href={ settings.sampleUrl } download>
					{ __(
						'Download the sample CSV file',
						'event-badge-designer'
					) }
				</a>{ ' ' }
				{ __(
					'to use as a model for your own data.',
					'event-badge-designer'
				) }
			</p>
			<p className="ctbd-wizard__help">
				{ __(
					'The file is kept in the Media Library. Delete it there to delete the data.',
					'event-badge-designer'
				) }
			</p>
			{ file ? (
				<div className="ctbd-wizard__file">
					<strong>{ file.filename }</strong>
					<Button variant="secondary" onClick={ choose }>
						{ __( 'Replace', 'event-badge-designer' ) }
					</Button>
				</div>
			) : (
				<div>
					<Button variant="secondary" onClick={ choose }>
						{ __( 'Select or upload CSV', 'event-badge-designer' ) }
					</Button>
				</div>
			) }
		</div>
	);
}

/**
 * The text box variable a column gives.
 *
 * @param {string} role      Role of the column.
 * @param {string} column    Column name.
 * @param {Array}  questions Questions, as {key, label}.
 * @return {string} Variable, or an empty string.
 */
function variableOf( role, column, questions ) {
	const fixed = {
		first: '{first_name}',
		last: '{last_name}',
		username: '{username}',
	};
	if ( fixed[ role ] ) {
		return fixed[ role ];
	}
	if ( role === 'question' ) {
		const question = questions.find( ( item ) => item.label === column );
		return question ? '{question:' + question.key + '}' : '';
	}
	return '';
}

/**
 * Asks for the consent to use Gravatar, every time a column is chosen as the
 * email address. Not a setting: what is saved is the column.
 *
 * @param {Object}     props
 * @param {() => void} props.onAccept Accepted.
 * @param {() => void} props.onCancel Cancelled or closed.
 */
function GravatarConsent( { onAccept, onCancel } ) {
	return (
		<Modal
			title={ __( 'Use Gravatar?', 'event-badge-designer' ) }
			size="medium"
			onRequestClose={ onCancel }
		>
			<p>
				{ __(
					'Gravatar is an external service by Automattic. To get the attendees’ photos, your browser will send it a secure, irreversible SHA-256 hash of each email address, never the address itself.',
					'event-badge-designer'
				) }
			</p>
			<p className="ctbd-wizard__links">
				<ExternalLink href="https://wordpress.com/tos/">
					{ __( 'Terms of service', 'event-badge-designer' ) }
				</ExternalLink>
				<ExternalLink href="https://automattic.com/privacy/">
					{ __( 'Privacy policy', 'event-badge-designer' ) }
				</ExternalLink>
			</p>
			<div className="ctbd-wizard__buttons">
				<Button variant="tertiary" onClick={ onCancel }>
					{ __( 'Cancel', 'event-badge-designer' ) }
				</Button>
				<Button variant="primary" onClick={ onAccept }>
					{ __( 'Use Gravatar', 'event-badge-designer' ) }
				</Button>
			</div>
		</Modal>
	);
}

function ColumnsTable( { preview, columns, setColumns, questions } ) {
	// The column chosen as the email address, until Gravatar is accepted.
	const [ asking, setAsking ] = useState( null );

	function assign( column, role ) {
		setColumns( { ...columns, [ column ]: role } );
	}

	function answer( accepted ) {
		assign( asking, accepted ? 'email' : 'skip' );
		setAsking( null );
	}

	return (
		<div className="ctbd-wizard__group">
			{ asking !== null && (
				<GravatarConsent
					onAccept={ () => answer( true ) }
					onCancel={ () => answer( false ) }
				/>
			) }
			<h2>{ __( 'Columns', 'event-badge-designer' ) }</h2>
			<p className="ctbd-wizard__help">
				{ sprintf(
					/* translators: %s: CSV file name. */
					__(
						'Tell Badge Designer what each column of %s holds. The columns of a CampTix export are recognized. Any other column you use becomes a variable for the text boxes.',
						'event-badge-designer'
					),
					preview.file.filename
				) }
			</p>
			<div className="ctbd-wizard__table">
				<table>
					<thead>
						<tr>
							<th scope="col">
								{ __(
									'Column in the file',
									'event-badge-designer'
								) }
							</th>
							<th scope="col">
								{ __(
									'First attendee',
									'event-badge-designer'
								) }
							</th>
							<th scope="col">
								{ __( 'Use it as', 'event-badge-designer' ) }
							</th>
							<th scope="col">
								{ __(
									'In text boxes',
									'event-badge-designer'
								) }
							</th>
						</tr>
					</thead>
					<tbody>
						{ preview.header.map( ( column, index ) => {
							const role = columns[ column ] || 'skip';
							const variable = variableOf(
								role,
								column,
								questions
							);
							return (
								<tr key={ column + index }>
									<th scope="row">{ column }</th>
									<td>{ preview.firstRow[ index ] || '' }</td>
									<td>
										<SelectControl
											__next40pxDefaultSize
											__nextHasNoMarginBottom
											label={ sprintf(
												/* translators: %s: column name. */
												__(
													'Use the column %s as',
													'event-badge-designer'
												),
												column
											) }
											hideLabelFromVision
											value={ role }
											options={ roleOptions() }
											onChange={ ( value ) =>
												value === 'email'
													? setAsking( column )
													: assign( column, value )
											}
										/>
									</td>
									<td>
										{ variable && (
											<code>{ variable }</code>
										) }
									</td>
								</tr>
							);
						} ) }
					</tbody>
				</table>
			</div>
		</div>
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

	const flagItems = [
		{
			key: NO_FLAGS,
			label: __( 'Tickets without flags', 'event-badge-designer' ),
		},
		...options.flags,
	];

	return (
		<>
			{ ! isCsv && (
				<p className="ctbd-wizard__source">
					{ __(
						'Attendees come from CampTix on this site, always up to date.',
						'event-badge-designer'
					) }
				</p>
			) }
			{ options.filterable && (
				<fieldset className="ctbd-wizard__group">
					<legend>
						{ __( 'Ticket types', 'event-badge-designer' ) }
					</legend>
					{ isCsv && (
						<p className="ctbd-wizard__help">
							{ __(
								'Shown because a column is the ticket type. Without that column, every row in the file gets a badge.',
								'event-badge-designer'
							) }
						</p>
					) }
					<div className="ctbd-wizard__checks">
						{ options.tickets.map( ( ticket ) => (
							<CheckboxControl
								__nextHasNoMarginBottom
								key={ ticket.key }
								label={ sprintf(
									/* translators: 1: ticket type, 2: number of attendees. */
									__( '%1$s (%2$d)', 'event-badge-designer' ),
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
			) }
			{ options.flags.length > 0 && (
				<fieldset className="ctbd-wizard__group">
					<legend>
						{ __( 'Admin flags', 'event-badge-designer' ) }
					</legend>
					<p className="ctbd-wizard__help">
						{ __(
							'Uncheck the flags whose attendees do not get this badge. An attendee with several flags gets it if any of them is checked.',
							'event-badge-designer'
						) }
					</p>
					<div className="ctbd-wizard__checks">
						{ flagItems.map( ( flag ) => (
							<CheckboxControl
								__nextHasNoMarginBottom
								key={ flag.key }
								label={ sprintf(
									/* translators: 1: admin flag, 2: number of attendees. */
									__( '%1$s (%2$d)', 'event-badge-designer' ),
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
						'event-badge-designer'
					),
					total
				) }
			</p>
		</>
	);
}

/**
 * A small picture of the default badge design, as in default-design/background.pdf.
 *
 * @param {Object}  props
 * @param {boolean} props.usesGravatar Whether the badge has the Gravatar.
 */
function DefaultBadgePreview( { usesGravatar } ) {
	return (
		<svg
			className="ctbd-wizard__preview"
			viewBox="5 5 100 150"
			width="100"
			height="150"
			aria-hidden="true"
		>
			<rect width="110" height="160" fill="#f3f2ee" />
			<path d="M0 90.3 69.7 160H0z" fill="#1a32a8" />
			<path d="M0 116.1 43.9 160H0z" fill="#3858e9" />
			<path d="M59.7 150h21.5l10 10H69.7z" fill="#c7d2ff" />
			<rect x="10" y="100" width="90" height="50" rx="5" fill="#fff" />
			{ usesGravatar && <circle cx="55" cy="43" r="20" fill="#c3c4c7" /> }
			<rect x="28" y="70" width="54" height="7" rx="1" fill="#1e1e1e" />
			<rect x="38" y="83" width="34" height="4" rx="1" fill="#8c8f94" />
			<rect x="62.5" y="107.5" width="30" height="30" fill="#c3c4c7" />
			{ /* With CampTix, the background has the WordPress logo. */ }
			{ ! isCsv && (
				<g fill="#32373c">
					<circle cx="19" cy="141" r="3.6" />
					<rect x="24.5" y="139" width="26" height="4" rx="1" />
				</g>
			) }
		</svg>
	);
}

/**
 * The background step: the default badge design included in the plugin
 * (milestone 17), or a background of the organizer's own, which can also be
 * chosen later in the editor.
 *
 * @param {Object}                       props
 * @param {string|Object|null}           props.background    'default', an attachment, or null.
 * @param {(value: any) => void}         props.setBackground Changes it.
 * @param {(error: string|null) => void} props.setError      Shows an error.
 * @param {boolean}                      props.usesGravatar  Whether the badge has the Gravatar.
 */
function BackgroundStep( {
	background,
	setBackground,
	setError,
	usesGravatar,
} ) {
	const isDefault = background === 'default';
	function choose() {
		pickFile( 'background', ( attachment ) => {
			if ( ! BACKGROUND_TYPES.includes( attachment.mime ) ) {
				setError(
					__(
						'The background must be a PDF, PNG or JPG file.',
						'event-badge-designer'
					)
				);
				return;
			}
			setError( null );
			setBackground( attachment );
		} );
	}

	return (
		<fieldset className="ctbd-wizard__options">
			<legend className="screen-reader-text">
				{ __( 'Background', 'event-badge-designer' ) }
			</legend>
			<div
				className={
					'ctbd-wizard__option' + ( isDefault ? ' is-selected' : '' )
				}
			>
				<div className="ctbd-wizard__option-picture">
					<DefaultBadgePreview usesGravatar={ usesGravatar } />
				</div>
				<div className="ctbd-wizard__option-text">
					<input
						type="radio"
						id="ctbd-background-default"
						name="ctbd-background"
						checked={ isDefault }
						onChange={ () => setBackground( 'default' ) }
					/>
					<div>
						<label htmlFor="ctbd-background-default">
							{ __( 'Default badge', 'event-badge-designer' ) }
						</label>
						<p className="ctbd-wizard__help">
							{ usesGravatar
								? __(
										'Included with the plugin, with the Gravatar, the name and the QR code already placed. 100 × 150 mm.',
										'event-badge-designer'
									)
								: __(
										'Included with the plugin, with the name and the QR code already placed. 100 × 150 mm.',
										'event-badge-designer'
									) }
						</p>
					</div>
				</div>
			</div>
			<div
				className={
					'ctbd-wizard__option' +
					( ! isDefault ? ' is-selected' : '' )
				}
			>
				<div className="ctbd-wizard__option-picture">
					<svg
						width="56"
						height="56"
						viewBox="0 0 56 56"
						fill="none"
						stroke="#8c8f94"
						strokeWidth="2"
						aria-hidden="true"
					>
						<rect x="6" y="10" width="44" height="36" rx="3" />
						<circle cx="20" cy="22" r="4" />
						<path d="M6 40l14-12 10 9 8-6 12 10" />
					</svg>
				</div>
				<div className="ctbd-wizard__option-text">
					<input
						type="radio"
						id="ctbd-background-own"
						name="ctbd-background"
						checked={ ! isDefault }
						onChange={ () => setBackground( null ) }
					/>
					<div>
						<label htmlFor="ctbd-background-own">
							{ __(
								'Your own background',
								'event-badge-designer'
							) }
						</label>
						<p className="ctbd-wizard__help">
							{ __(
								'A PDF, PNG or JPG file with the badge artwork, including the bleed. The editor then asks for the print size. You can also choose it later in the editor.',
								'event-badge-designer'
							) }
						</p>
						{ ! isDefault && background && (
							<p className="ctbd-wizard__file">
								<strong>{ background.filename }</strong>
								<Button
									variant="tertiary"
									isDestructive
									onClick={ () => setBackground( null ) }
								>
									{ __( 'Remove', 'event-badge-designer' ) }
								</Button>
							</p>
						) }
						{ ! isDefault && (
							<Button variant="secondary" onClick={ choose }>
								{ background
									? __( 'Replace', 'event-badge-designer' )
									: __(
											'Select or upload',
											'event-badge-designer'
										) }
							</Button>
						) }
					</div>
				</div>
			</div>
		</fieldset>
	);
}

function stepLabels() {
	if ( isCsv ) {
		return [
			__( 'Title and attendee list', 'event-badge-designer' ),
			__( 'Columns', 'event-badge-designer' ),
			__( 'Background', 'event-badge-designer' ),
			__( 'Design', 'event-badge-designer' ),
		];
	}
	return [
		__( 'Title and attendees', 'event-badge-designer' ),
		__( 'Background', 'event-badge-designer' ),
		__( 'Design', 'event-badge-designer' ),
	];
}

function App() {
	const isNew = settings.mode !== 'source';
	const [ ready, setReady ] = useState( isNew );
	const [ options, setOptions ] = useState( null );
	const [ loading, setLoading ] = useState( false );
	const [ loadError, setLoadError ] = useState( null );
	const [ step, setStep ] = useState( 1 );
	// The title of a new badge design, filled in so it can be kept as it is.
	const [ name, setName ] = useState(
		isNew ? __( 'My badge design', 'event-badge-designer' ) : ''
	);
	const [ csv, setCsv ] = useState( null );
	const [ columns, setColumns ] = useState( {} );
	const [ excludedTickets, setExcludedTickets ] = useState( new Set() );
	const [ excludedFlags, setExcludedFlags ] = useState( new Set() );
	// The default badge design unless the organizer picks their own.
	const [ background, setBackground ] = useState( 'default' );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( null );
	const latest = useRef( 0 );

	// The Data source page starts from the saved data source.
	useEffect( () => {
		if ( isNew ) {
			return;
		}
		apiFetch( { path: `/ctbd/v1/badges/${ settings.badge }/source` } )
			.then( ( current ) => {
				setName( current.name );
				setExcludedTickets( new Set( current.source.excludedTickets ) );
				setExcludedFlags( new Set( current.source.excludedFlags ) );
				if ( current.source.csv ) {
					setCsv( { id: current.source.csv, filename: '' } );
				}
				setColumns(
					Array.isArray( current.source.columns )
						? {}
						: current.source.columns
				);
				setReady( true );
			} )
			.catch( ( e ) => setLoadError( e.message || String( e ) ) );
	}, [ isNew ] );

	// The options of the data source as it is now: with a CSV file, they
	// change with the file and the columns.
	const csvId = csv ? csv.id : 0;
	const columnsKey = JSON.stringify( columns );
	useEffect( () => {
		if ( ! ready ) {
			return;
		}
		const request = ++latest.current;
		setLoading( true );
		apiFetch( {
			path: '/ctbd/v1/source-options',
			method: 'POST',
			data: { source: { csv: csvId, columns: JSON.parse( columnsKey ) } },
		} )
			.then( ( loaded ) => {
				if ( request !== latest.current ) {
					return;
				}
				setOptions( loaded );
				if ( loaded.csv ) {
					// The roles of columns not assigned yet, as suggested.
					if ( JSON.stringify( loaded.csv.columns ) !== columnsKey ) {
						setColumns( loaded.csv.columns );
					}
					setCsv( loaded.csv.file );
				}
				setLoading( false );
			} )
			.catch( ( e ) => {
				if ( request === latest.current ) {
					setLoadError( e.message || String( e ) );
				}
			} );
	}, [ ready, csvId, columnsKey ] );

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
						'event-badge-designer'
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
		csv: csvId,
		columns,
	};
	const named = name.trim() !== '';
	const columnsReady = !! options.csv && ! options.error && ! loading;
	const labels = stepLabels();
	const columnsStep = isCsv ? 2 : 0;
	const backgroundStep = isCsv ? 3 : 2;

	function chooseCsv( file ) {
		// A new version of the file keeps the roles of the columns it shares.
		setCsv( file );
	}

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
					background:
						background === 'default'
							? 'default'
							: ( background && background.id ) || 0,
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

	const filters = (
		<AttendeesFields
			options={ options }
			excludedTickets={ excludedTickets }
			setExcludedTickets={ setExcludedTickets }
			excludedFlags={ excludedFlags }
			setExcludedFlags={ setExcludedFlags }
			total={ total }
		/>
	);

	const columnsCard = (
		<section className="ctbd-wizard__card">
			{ options.error && (
				<Notice status="warning" isDismissible={ false }>
					{ options.error }
				</Notice>
			) }
			{ options.csv && (
				<ColumnsTable
					preview={ options.csv }
					columns={ columns }
					setColumns={ setColumns }
					questions={ options.questions }
				/>
			) }
			{ columnsReady && filters }
		</section>
	);

	// The first step, and on the Data source page everything.
	const firstCard = (
		<section className="ctbd-wizard__card">
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				className="ctbd-wizard__name"
				label={ __( 'Title', 'event-badge-designer' ) }
				help={ __(
					'Only you see it, in the list of badge designs. For example: Attendees, or Volunteers.',
					'event-badge-designer'
				) }
				value={ name }
				onChange={ setName }
			/>
			{ isCsv ? (
				<CsvFileField
					file={ csv }
					onPick={ chooseCsv }
					setError={ setError }
				/>
			) : (
				filters
			) }
		</section>
	);

	let nextDisabled = ! named;
	if ( isCsv && step === 1 ) {
		nextDisabled = ! named || ! csv;
	} else if ( step === columnsStep ) {
		nextDisabled = ! columnsReady;
	}

	const showColumns = isCsv && ( isNew ? step === columnsStep : !! csv );

	return (
		<div className={ 'ctbd-wizard' + ( showColumns ? ' is-wide' : '' ) }>
			{ isNew && <Steps labels={ labels } step={ step } /> }
			{ error && (
				<Notice status="error" onRemove={ () => setError( null ) }>
					{ error }
				</Notice>
			) }
			{ ( step === 1 || ! isNew ) && firstCard }
			{ showColumns && (
				<div className="ctbd-wizard__more">{ columnsCard }</div>
			) }
			{ isNew && step === backgroundStep && (
				<BackgroundStep
					background={ background }
					setBackground={ setBackground }
					setError={ setError }
					usesGravatar={
						! isCsv || Object.values( columns ).includes( 'email' )
					}
				/>
			) }
			<div className="ctbd-wizard__footer">
				{ step === 1 || ! isNew ? (
					<Button variant="secondary" href={ settings.listUrl }>
						{ __( 'Cancel', 'event-badge-designer' ) }
					</Button>
				) : (
					<Button
						variant="secondary"
						onClick={ () => setStep( step - 1 ) }
						disabled={ saving }
					>
						{ __( 'Back', 'event-badge-designer' ) }
					</Button>
				) }
				{ isNew && step < backgroundStep && (
					<Button
						variant="primary"
						onClick={ () => setStep( step + 1 ) }
						disabled={ nextDisabled }
					>
						{ step + 1 === columnsStep
							? __( 'Next: columns', 'event-badge-designer' )
							: __( 'Next: background', 'event-badge-designer' ) }
					</Button>
				) }
				{ isNew && step === backgroundStep && (
					<Button
						variant="primary"
						onClick={ create }
						isBusy={ saving }
						disabled={ saving }
					>
						{ __(
							'Create and open the editor',
							'event-badge-designer'
						) }
					</Button>
				) }
				{ ! isNew && (
					<Button
						variant="primary"
						onClick={ save }
						isBusy={ saving }
						disabled={
							saving || ! named || ( isCsv && ! columnsReady )
						}
					>
						{ __( 'Save', 'event-badge-designer' ) }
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

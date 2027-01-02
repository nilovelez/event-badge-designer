<?php
/**
 * Tests for includes/attendees.php that run without WordPress:
 * php tests/php/attendees-test.php
 *
 * All names and data are invented.
 *
 * @package Event_Badge_Designer
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput, WordPress.NamingConventions.PrefixAllGlobals

define( 'ABSPATH', __DIR__ . '/' );
define( 'CTBD_PLUGIN_DIR', dirname( __DIR__, 2 ) . '/' );

// Minimal stand-ins for the WordPress functions the file uses.
function apply_filters( $hook, $value ) {
	return $value;
}
function add_action() {}
function add_filter() {}
function __( $text ) {
	return $text;
}
$translations = array();
function _x( $text ) {
	global $translations;
	return $translations[ $text ] ?? $text;
}
function absint( $value ) {
	return abs( (int) $value );
}
function is_email( $email ) {
	return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
}
function sanitize_title( $title ) {
	// Like WordPress's remove_accents(): decompose and drop the accent marks.
	$title = strtolower( preg_replace( '/\p{Mn}+/u', '', Normalizer::normalize( $title, Normalizer::FORM_D ) ) );
	return trim( preg_replace( '/[^a-z0-9]+/', '-', $title ), '-' );
}
class WP_Error {
	public $message;
	public function __construct( $code, $message ) {
		$this->message = $message;
	}
}
function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

require CTBD_PLUGIN_DIR . 'includes/camptix.php';
require CTBD_PLUGIN_DIR . 'includes/attendees.php';
require CTBD_PLUGIN_DIR . 'includes/csv.php';
require CTBD_PLUGIN_DIR . 'includes/source.php';
require CTBD_PLUGIN_DIR . 'includes/import.php';
require CTBD_PLUGIN_DIR . 'includes/default-design.php';

$failures = 0;
function check( $label, $actual, $expected ) {
	global $failures;
	if ( $actual === $expected ) {
		echo "ok   $label\n";
		return;
	}
	++$failures;
	echo "FAIL $label\n     expected: " . var_export( $expected, true ) . "\n     actual:   " . var_export( $actual, true ) . "\n";
}

// Names.
check( 'lowercase first name', ctbd_normalize_name( 'maría josé' ), 'María José' );
check( 'uppercase last name', ctbd_normalize_name( 'GARCÍA PÉREZ' ), 'García Pérez' );
check( 'mixed case is kept', ctbd_normalize_name( 'McDonald' ), 'McDonald' );
check( 'only the all-caps word changes', ctbd_normalize_name( 'maría José' ), 'María José' );
check( 'particles in lowercase', ctbd_normalize_name( 'DE LA FUENTE ORTIZ' ), 'de la Fuente Ortiz' );
check( 'particles typed with capitals are kept', ctbd_normalize_name( 'De la Fuente' ), 'De la Fuente' );
check( 'a lone particle-like name', ctbd_normalize_name( 'del' ), 'Del' );
check( 'hyphenated', ctbd_normalize_name( 'fernández-villaverde' ), 'Fernández-Villaverde' );
check( 'ñ and accents', ctbd_normalize_name( 'ÍÑIGO NÚÑEZ' ), 'Íñigo Núñez' );
check( 'extra spaces', ctbd_normalize_name( '  ana   ruiz ' ), 'Ana Ruiz' );
check( 'empty', ctbd_normalize_name( '' ), '' );
check( 'apostrophe', ctbd_normalize_name( "O'BRIEN" ), "O'Brien" );
check( 'typographic apostrophe', ctbd_normalize_name( 'd’angelo' ), 'D’Angelo' );
check( 'Mc', ctbd_normalize_name( 'MCDONALD' ), 'McDonald' );
check( 'Mac is left alone', ctbd_normalize_name( 'MACÍAS' ), 'Macías' );
check( 'particles with no name after them', ctbd_normalize_name( 'LE VAN' ), 'Le Van' );
check( 'particle before a name', ctbd_normalize_name( 'VAN DER BERG' ), 'van der Berg' );
check( 'particle at the end', ctbd_normalize_name( 'JUAN DE' ), 'Juan De' );
check( 'apostrophe after a particle', ctbd_normalize_name( "jeanne d'arc" ), "Jeanne D'Arc" );

// Usernames.
check( 'valid username', ctbd_sanitize_wporg_username( 'janedoe42' ), 'janedoe42' );
check( 'username with dot and dash', ctbd_sanitize_wporg_username( ' jane.doe-x ' ), 'jane.doe-x' );
check( 'placeholder', ctbd_sanitize_wporg_username( 'Awaiting attendee ([[ unconfirmed ]])' ), '' );
check( 'empty username', ctbd_sanitize_wporg_username( '' ), '' );
check( 'URL is not a username', ctbd_sanitize_wporg_username( 'https://wordpress.org/@jane' ), '' );

// A whole export.
$csv    = array(
	'header'    => array( 'Attendee ID', 'Ticket Type', 'First Name', 'Last Name', 'E-mail Address', 'Status', 'Username', 'Severe allergy', 'First Time Attending', '¿Vendrás el domingo?' ),
	'rows'      => array(
		array( '12', 'General', 'luis', 'PEÑA', 'Luis@Example.com ', 'Publish', 'luispena', 'No', 'Yes', 'Sí' ),
		array( '3', 'General', 'Ana', 'Ruiz', 'ana@example.com', 'Publish', 'Awaiting attendee ([[ unconfirmed ]])', 'Yes (we will contact you)', 'No', 'No' ),
		array( '7', 'General', 'Eva', 'Vidal', 'not-an-email', 'Refund', 'eva', 'No', 'No', 'No' ),
		array( '15', 'General', 'Unknown', 'Attendee', 'unknown.attendee@example.org', 'Publish', 'Awaiting attendee ([[ unconfirmed ]])', '', '', '' ),
	),
	'malformed' => 1,
);
$result = ctbd_parse_attendees( $csv );
check( 'sorted by Attendee ID', array_column( $result['attendees'], 'attendeeId' ), array( 3, 12 ) );
check( 'numbered from 1', array_column( $result['attendees'], 'number' ), array( 1, 2 ) );
check( 'only Publish tickets', $result['stats']['skippedByStatus'], array( 'Refund' => 1 ) );
check( 'normalized last name', $result['attendees'][1]['lastName'], 'Peña' );
check( 'Gravatar hash of trimmed lowercase email', $result['attendees'][1]['gravatarHash'], hash( 'sha256', 'luis@example.com' ) );
check( 'no email in the output', false !== strpos( json_encode( $result ), 'example.com' ), false );
check( 'placeholder username removed', $result['attendees'][0]['username'], '' );
check( 'questions: event ones and first time, never allergies', array_column( $result['questions'], 'label' ), array( 'First Time Attending', '¿Vendrás el domingo?' ) );
check( 'answers keyed by question', $result['attendees'][1]['answers'], array( 'first-time-attending' => 'Yes', 'vendras-el-domingo' => 'Sí' ) );
check( 'stats', array( $result['stats']['rows'], $result['stats']['malformed'], $result['stats']['withoutUsername'] ), array( 5, 1, 1 ) );
check( 'unknown attendee placeholder left out', $result['stats']['placeholders'], 1 );
check( 'no flags from a CSV', array( $result['flags'], $result['attendees'][1]['flags'] ), array( array(), array() ) );

// Live from CampTix: only the event's questions become variables, and the
// admin flags are read from their columns.
$live   = array(
	'header'           => array( 'Attendee ID', 'Ticket Type', 'First Name', 'Last Name', 'E-mail Address', 'Status', 'Country', 'Phone Number', 'Volunteer', 'Username', 'First Time Attending' ),
	'rows'             => array(
		array( '4', 'General', 'Eva', 'Vidal', 'eva@example.com', 'Publish', 'Spain', '+34 600 000 000', 'Yes', 'eva', 'No' ),
		array( '5', 'General', 'Jon', 'Sanz', 'jon@example.com', 'Publish', 'Italy', '', 'No', 'jon', 'Yes' ),
	),
	'malformed'        => 0,
	'question_columns' => array( 'Country' ),
	'flag_columns'     => array( 'volunteer' => 'Volunteer' ),
);
$result = ctbd_parse_attendees( $live );
check( 'live: only questions and allowed columns', array_column( $result['questions'], 'label' ), array( 'Country', 'First Time Attending' ) );
check( 'live: flags listed', $result['flags'], array( array( 'key' => 'volunteer', 'label' => 'Volunteer' ) ) );
check( 'live: attendee flags', array_column( $result['attendees'], 'flags' ), array( array( 'volunteer' ), array() ) );

// Names as typed, sent only when fixing them changed them.
$typed = ctbd_parse_attendees(
	array(
		'header'    => array( 'Attendee ID', 'First Name', 'Last Name', 'Status' ),
		'rows'      => array(
			array( '1', 'bell', 'hooks', 'Publish' ),
			array( '2', 'Ana', 'DI  MARIA', 'Publish' ),
			array( '3', 'Eva', 'Vidal', 'Publish' ),
		),
		'malformed' => 0,
	)
)['attendees'];
check( 'names as typed: both', array( $typed[0]['firstName'], $typed[0]['firstNameAsTyped'], $typed[0]['lastNameAsTyped'] ), array( 'Bell', 'bell', 'hooks' ) );
check( 'names as typed: spaces collapsed, first name unchanged', array( isset( $typed[1]['firstNameAsTyped'] ), $typed[1]['lastNameAsTyped'] ), array( false, 'DI MARIA' ) );
check( 'names as typed: none when unchanged', isset( $typed[2]['firstNameAsTyped'] ) || isset( $typed[2]['lastNameAsTyped'] ), false );

// Activity ticket seats left out by ctbd_read_camptix() are counted.
check( 'activity seats counted', ctbd_parse_attendees( array_merge( $live, array( 'companions' => 2 ) ) )['stats']['activitySeats'], 2 );

// Profile URLs for the QR code, without WordCamp.org.
check( 'profile URL from the login', $result['attendees'][0]['profileUrl'], 'https://profiles.wordpress.org/eva/' );
check( 'profile URL from the export column', ctbd_profile_url( 'https://wordpress.org/@jane-doe', false, 'jane.doe' ), 'https://wordpress.org/@jane-doe' );
check( 'profile URL column that is not a profile', ctbd_profile_url( 'https://example.com/@jane', false, 'jane' ), 'https://profiles.wordpress.org/jane/' );
check( 'no profile URL without a username', ctbd_profile_url( '', false, '' ), '' );
check( 'no account without WordCamp.org', ctbd_wporg_account( 'eva' ), false );

// On WordCamp.org: wcorg_get_user_by_canonical_names() finds the account.
// Declared here, inside a block, so the tests above run without it.
class WP_User {
	public $user_email;
	public $user_nicename;
	public function __construct( $email, $nicename ) {
		$this->user_email    = $email;
		$this->user_nicename = $nicename;
	}
}
if ( true ) {
	function wcorg_get_user_by_canonical_names( $name ) {
		$users = array(
			'jane.doe' => new WP_User( 'Jane@Example.net', 'jane-doe' ),
			'eva'      => new WP_User( 'eva@example.com', 'eva' ),
		);
		return isset( $users[ $name ] ) ? $users[ $name ] : false;
	}
}
$wcorg = ctbd_parse_attendees(
	array(
		'header'    => array( 'Attendee ID', 'First Name', 'Last Name', 'E-mail Address', 'Status', 'Username' ),
		'rows'      => array(
			array( '1', 'Jane', 'Doe', 'jane@example.com', 'Publish', 'jane.doe' ),
			array( '2', 'Eva', 'Vidal', 'eva@example.com', 'Publish', 'eva' ),
			array( '3', 'Jon', 'Sanz', 'jon@example.com', 'Publish', 'jon' ),
		),
		'malformed' => 0,
	)
)['attendees'];
check( 'wcorg: account Gravatar hash', $wcorg[0]['accountGravatarHash'], hash( 'sha256', 'jane@example.net' ) );
check( 'wcorg: profile URL from the nicename', $wcorg[0]['profileUrl'], 'https://wordpress.org/@jane-doe' );
check( 'wcorg: no account hash when it is the ticket email', isset( $wcorg[1]['accountGravatarHash'] ), false );
check( 'wcorg: unknown account falls back to the login', array( isset( $wcorg[2]['accountGravatarHash'] ), $wcorg[2]['profileUrl'] ), array( false, 'https://profiles.wordpress.org/jon/' ) );
check( 'wcorg: no email in the output', false !== strpos( json_encode( $wcorg ), 'example' ), false );

// CSV files without CampTix (milestone 16).
$csv_header = array( 'Purchase date', 'Ticket Type', 'First Name', 'Last Name', 'E-mail Address', 'Username', 'Job title', 'Coupon' );
$columns    = ctbd_csv_columns( $csv_header, array() );
check( 'csv: suggested roles', array_values( $columns ), array( 'date', 'ticket', 'first', 'last', 'skip', 'username', 'question', 'skip' ) );
check( 'csv: the email address only when chosen', ctbd_csv_columns( array( 'E-mail Address' ), array( 'E-mail Address' => 'email' ) ), array( 'E-mail Address' => 'email' ) );
check( 'csv: saved roles win', ctbd_csv_columns( array( 'Job title', 'Wifi' ), array( 'Job title' => 'skip' ) ), array( 'Job title' => 'skip', 'Wifi' => 'question' ) );
$csv_file = array(
	'header'    => $csv_header,
	'rows'      => array(
		array( '2026-08-02 10:00:00', 'Microsponsor', 'Eva', 'Vidal', 'eva@example.com', 'eva', 'Teacher', 'X' ),
		array( 'not a date', 'General', 'Jon', 'Sanz', 'jon@example.com', '', 'Student', '' ),
		array( '2026-08-01 09:00:00', 'General', 'Ana', 'Ruiz', 'ana@example.com', 'ana', 'Developer', '' ),
	),
	'malformed' => 0,
);
$parsed     = ctbd_parse_attendees( ctbd_apply_csv_columns( $csv_file, $columns ) );
check( 'csv: ordered by purchase date, unreadable dates last', array_column( $parsed['attendees'], 'firstName' ), array( 'Ana', 'Eva', 'Jon' ) );
check( 'csv: ticket types by name', array_column( $parsed['attendees'], 'ticket' ), array( 'General', 'Microsponsor', 'General' ) );
check( 'csv: variable from a column', $parsed['attendees'][0]['answers'], array( 'job-title' => 'Developer' ) );
check( 'csv: skipped column is not a variable', array_column( $parsed['questions'], 'label' ), array( 'Job title' ) );
check( 'csv: no Gravatar hash without the email column', array_unique( array_column( $parsed['attendees'], 'gravatarHash' ) ), array( '' ) );
$with_email = ctbd_parse_attendees( ctbd_apply_csv_columns( $csv_file, array_merge( $columns, array( 'E-mail Address' => 'email' ) ) ) );
check( 'csv: Gravatar hash with the email column', $with_email['attendees'][0]['gravatarHash'], hash( 'sha256', 'ana@example.com' ) );
check( 'source: Gravatar only with an email column', array( ctbd_source_uses_gravatar( array( 'columns' => $columns ) ), ctbd_source_uses_gravatar( array( 'columns' => array( 'Mail' => 'email' ) ) ) ), array( false, true ) );
$filtered = ctbd_filter_attendees(
	$parsed,
	array(
		'excludedTickets' => array( 'Microsponsor' ),
		'excludedFlags'   => array(),
	)
);
check( 'source: filtered and numbered again', array_column( $filtered['attendees'], 'number', 'firstName' ), array( 'Ana' => 1, 'Jon' => 2 ) );
check( 'source: counts only the filtered attendees', $filtered['stats']['withoutUsername'], 1 );
$filtered = ctbd_filter_attendees(
	$parsed,
	array(
		'excludedTickets' => array( 'General' ),
		'excludedFlags'   => array(),
	)
);
check( 'source: everyone left has a username', $filtered['stats']['withoutUsername'], 0 );
$no_name = $columns;
$no_name['First Name'] = 'skip';
$no_name['Last Name']  = 'skip';
check( 'csv: no name column is an error', is_wp_error( ctbd_apply_csv_columns( $csv_file, $no_name ) ), true );
$last_only = $columns;
$last_only['First Name'] = 'skip';
$parsed    = ctbd_parse_attendees( ctbd_apply_csv_columns( $csv_file, $last_only ) );
check( 'csv: only the last name', array( $parsed['attendees'][0]['firstName'], $parsed['attendees'][0]['lastName'] ), array( '', 'Ruiz' ) );
$sample = ctbd_read_csv( CTBD_PLUGIN_DIR . 'sample-data/attendees-sample.csv' );
$sample = ctbd_parse_attendees( ctbd_apply_csv_columns( $sample, ctbd_csv_columns( $sample['header'], array() ) ) );
check( 'sample csv: Wapuu with username and questions', array( $sample['attendees'][0]['firstName'], $sample['attendees'][0]['username'], $sample['attendees'][0]['answers'] ), array( 'Wapuu', 'wordpressdotorg', array( 'job-title' => 'WordPress mascot', 'city' => 'Worldwide' ) ) );

// Badge designs imported on another site (milestone 18).
$imported = array(
	'background' => array( 'id' => 7 ),
	'elements'   => array(
		array(
			'fallback'      => 'image',
			'fallbackImage' => 8,
		),
		array(
			'fallback'      => 'retro',
			'fallbackImage' => 9,
		),
	),
);
check( 'import: nothing missing, nothing changes', ctbd_design_without_files( $imported, array() ), $imported );
$cleaned = ctbd_design_without_files( $imported, array( 7, 8 ) );
check( 'import: missing background taken out', $cleaned['background'], null );
check( 'import: missing image taken out', $cleaned['elements'][0], array( 'fallback' => '404', 'fallbackImage' => 0 ) );
check( 'import: the image that is there stays', $cleaned['elements'][1], $imported['elements'][1] );

// The export of a WordCamp in another language: CampTix translates the names
// of its columns. These are its translations.
$roles_in_english = ctbd_csv_columns( array( 'Attendee ID', 'Ticket Type', 'First Name', 'Last Name', 'E-mail Address', 'Purchase date', 'Last Modified date', 'Status', 'Transaction ID', 'Coupon', 'Ticket Buyer Name', 'Ticket Buyer E-mail Address', 'Payment Method', 'WordPress.org Profile URL', 'Username', 'Attended the event', 'Severe allergy', 'Accessibility needs', 'First Time Attending' ), array() );
check( 'csv: roles of the export in English', array_values( $roles_in_english ), array( 'id', 'ticket', 'first', 'last', 'skip', 'date', 'skip', 'status', 'skip', 'skip', 'skip', 'skip', 'skip', 'profile', 'username', 'skip', 'skip', 'skip', 'question' ) );
$translations = array(
	'Attendee ID' => 'ID de asistente',
	'Ticket Type' => 'Tipo de entrada',
	'First Name' => 'Nombre',
	'Last Name' => 'Apellidos',
	'E-mail Address' => 'Dirección de correo electrónico',
	'Purchase date' => 'Fecha de compra',
	'Last Modified date' => 'Fecha de la última modificación',
	'Status' => 'Estado',
	'Transaction ID' => 'ID de transacción',
	'Coupon' => 'Cupón',
	'Ticket Buyer Name' => 'Nombre del comprador de la entrada',
	'Ticket Buyer E-mail Address' => 'Dirección de correo electrónico del comprador de la entrada',
	'Payment Method' => 'Método de pago',
	'WordPress.org Profile URL' => 'URL del perfil de WordPress.org',
	'Username' => 'Nombre de usuario',
	'Attended the event' => 'Asistió al evento',
	'Severe allergy' => 'Alergia grave',
	'Accessibility needs' => 'Necesidades de accesibilidad',
	'First Time Attending' => 'Asistente por primera vez',
);
check( 'csv: export in Spanish', array_values( ctbd_csv_columns( array_values( $translations ), array() ) ), array_values( $roles_in_english ) );
check( 'csv: export in English with the user in Spanish', ctbd_csv_columns( array_keys( $translations ), array() ), $roles_in_english );
check( 'csv: dietary question in English', ctbd_csv_suggest_role( 'Dietary requirements' ), 'skip' );
$translations['allerg, diet, food, meal, accessibility'] = 'alerg, alérg, diet, aliment, comida, accesibilidad';
check( 'csv: sensitive questions in Spanish', array( ctbd_csv_suggest_role( 'Requerimientos de alimentación' ), ctbd_csv_suggest_role( 'Alergia severa' ), ctbd_csv_suggest_role( 'Cargo' ) ), array( 'skip', 'skip', 'question' ) );
check( 'csv: other columns stay variables', ctbd_csv_suggest_role( '¿Vienes al Contributor Day?' ), 'question' );
$translations = array(
	'Attendee ID' => '参加者 ID',
	'Ticket Type' => 'チケットの種類',
	'First Name' => '名 (First Name)',
	'Last Name' => '姓 (Last Name)',
	'E-mail Address' => 'メールアドレス',
	'Purchase date' => '購入日',
	'Last Modified date' => '最終変更日',
	'Status' => 'ステータス',
	'Transaction ID' => 'トランザクション ID',
	'Coupon' => 'クーポン',
	'Ticket Buyer Name' => 'チケット購入者名',
	'Ticket Buyer E-mail Address' => 'チケット購入者のメールアドレス',
	'Payment Method' => '支払方法',
	'WordPress.org Profile URL' => 'WordPress.org プロフィール URL',
	'Username' => 'ユーザー名',
	'Attended the event' => 'イベントに参加済み',
	'Severe allergy' => '重度のアレルギー',
	'Accessibility needs' => '特別な対応',
	'First Time Attending' => '初めての参加',
);
check( 'csv: export in Japanese', array_values( ctbd_csv_columns( array_values( $translations ), array() ) ), array_values( $roles_in_english ) );
$translations = array();

// The questions the default badge prints, with CampTix.
function questions( $list ) {
	$questions = array();
	foreach ( $list as $title => $type ) {
		$questions[] = array(
			'title' => $title,
			'type'  => $type,
		);
	}
	return array_values( ctbd_find_badge_questions( $questions ) );
}
check( 'default badge: job title, city and country', questions( array( 'Country' => 'country', 'T-shirt size' => 'select', 'Job title' => 'text', 'Hometown' => 'text' ) ), array( 'Job title', 'Hometown', 'Country' ) );
check( 'default badge: longer questions', questions( array( 'What is your current position?' => 'text', 'Which city do you live in?' => 'text' ) ), array( 'What is your current position?', 'Which city do you live in?', '' ) );
check( 'default badge: words inside other words do not count', questions( array( 'Room capacity' => 'text', 'Jobs board: may we contact you?' => 'checkbox', 'Velocity' => 'text' ) ), array( '', '', '' ) );
check( 'default badge: the first one wins', questions( array( 'Job title' => 'text', 'Previous job' => 'text' ) ), array( 'Job title', '', '' ) );
$translations = array(
	'job, job title, position, occupation, profession' => 'cargo, puesto, profesión, ocupación',
	'city, town, hometown, location'                   => 'ciudad, localidad, población',
);
check( 'default badge: questions in Spanish', questions( array( '¿Cuál es tu puesto?' => 'text', 'Ciudad de residencia' => 'text', 'País' => 'country' ) ), array( '¿Cuál es tu puesto?', 'Ciudad de residencia', 'País' ) );
$translations = array();

// Separators and encodings of CSV files.
function read_text( $text ) {
	$path = tempnam( sys_get_temp_dir(), 'ctbd' );
	file_put_contents( $path, $text );
	$csv = ctbd_read_csv( $path );
	unlink( $path );
	return array( $csv['header'], $csv['rows'] );
}
$expected = array( array( 'Name', 'Company' ), array( array( 'Iván', 'Muñoz, S.L.' ) ) );
check( 'csv: commas', read_text( "Name,Company\nIván,\"Muñoz, S.L.\"\n" ), $expected );
check( 'csv: semicolons', read_text( "Name;Company\r\nIván;Muñoz, S.L.\r\n" ), $expected );
check( 'csv: tabs', read_text( "\n\nName\tCompany\nIván\tMuñoz, S.L.\n" ), $expected );
check( 'csv: a semicolon inside a column name', read_text( "Name,\"Company; or school; or none\"\nIván,X\n" ), array( array( 'Name', 'Company; or school; or none' ), array( array( 'Iván', 'X' ) ) ) );
check( 'csv: one column', read_text( "Name\nIván\n" ), array( array( 'Name' ), array( array( 'Iván' ) ) ) );
check( 'csv: Windows-1252', read_text( mb_convert_encoding( "Name;Company\nIván;Muñoz, S.L.\n", 'Windows-1252', 'UTF-8' ) ), $expected );
check( 'csv: byte order mark', read_text( "\xEF\xBB\xBFName;Company\nIván;Muñoz, S.L.\n" ), $expected );

echo $failures ? "\n$failures failed\n" : "\nAll passed\n";
exit( $failures ? 1 : 0 );

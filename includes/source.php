<?php
/**
 * The data source of each badge design: which attendees get it.
 *
 * With CampTix, the attendees are filtered by ticket type and by admin flag
 * (camptix-admin-flags). What is stored is what the organizer unchecked, so
 * a ticket type or a flag created later is included (decided by Nilo,
 * milestone 15). Without CampTix, the attendees come from a CSV file in the
 * Media Library (includes/csv.php), filtered by ticket type when a column
 * holds it (milestone 16).
 *
 * @package Event_Badge_Designer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post meta key of the data source of a badge design.
 */
const CTBD_SOURCE_META = '_ctbd_source';

/**
 * Post meta key of a background chosen in the new badge wizard, which the
 * editor applies the first time it opens (it reads the PDF's page size and
 * asks for the print size).
 */
const CTBD_PENDING_BACKGROUND_META = '_ctbd_pending_background';

/**
 * Key of "Tickets without flags" among the admin flags. Flag keys are slugs,
 * so it never matches a real flag.
 */
const CTBD_NO_FLAGS = ':none';

/**
 * Cleans a list of keys sent by the browser.
 *
 * @param mixed $input List.
 * @return string[] Keys.
 */
function ctbd_sanitize_keys( $input ) {
	$keys = array();
	if ( ! is_array( $input ) ) {
		return $keys;
	}
	foreach ( array_slice( $input, 0, 500 ) as $key ) {
		if ( ! is_scalar( $key ) ) {
			continue;
		}
		$key = mb_substr( sanitize_text_field( (string) $key ), 0, 191 );
		if ( '' !== $key && ! in_array( $key, $keys, true ) ) {
			$keys[] = $key;
		}
	}
	return $keys;
}

/**
 * Checks and cleans a data source sent by the browser.
 *
 * @param mixed $input Data source.
 * @return array Data source: excludedTickets and excludedFlags (what is
 *               unchecked), and without CampTix the CSV file (attachment
 *               ID) and its columns (column name => role).
 */
function ctbd_sanitize_source( $input ) {
	$input = is_array( $input ) ? $input : array();
	return array(
		'excludedTickets' => ctbd_sanitize_keys( $input['excludedTickets'] ?? array() ),
		'excludedFlags'   => ctbd_sanitize_keys( $input['excludedFlags'] ?? array() ),
		'csv'             => absint( $input['csv'] ?? 0 ),
		'columns'         => ctbd_sanitize_csv_columns( $input['columns'] ?? array() ),
	);
}

/**
 * Checks that a data source can be saved: without CampTix, it needs a CSV
 * file from the Media Library.
 *
 * @param array $source Data source.
 * @return true|WP_Error True, or why not.
 */
function ctbd_validate_source( $source ) {
	if ( ctbd_camptix_is_active() ) {
		return true;
	}
	if ( ! $source['csv'] ) {
		return new WP_Error( 'ctbd_no_csv', __( 'Choose the CSV file with the attendees.', 'event-badge-designer' ), array( 'status' => 400 ) );
	}
	$path = ctbd_csv_file( $source['csv'] );
	if ( is_wp_error( $path ) ) {
		$path->add_data( array( 'status' => 400 ) );
	}
	return is_wp_error( $path ) ? $path : true;
}

/**
 * The data source of a badge design.
 *
 * @param int $post_id Badge design.
 * @return array Data source.
 */
function ctbd_get_source( $post_id ) {
	ctbd_check_imported_badge( $post_id );
	return ctbd_sanitize_source( get_post_meta( $post_id, CTBD_SOURCE_META, true ) );
}

/**
 * Whether a data source uses Gravatar. With CampTix, always. With a CSV
 * file, when the organizer said which column is the email address, which
 * asks for their consent (src/wizard/index.js).
 *
 * @param array $source Data source.
 * @return bool Whether it does.
 */
function ctbd_source_uses_gravatar( $source ) {
	return ctbd_camptix_is_active() || in_array( 'email', $source['columns'], true );
}

/**
 * Whether an attendee gets a badge design: their ticket type is not
 * unchecked, and either they have no flags and "Tickets without flags" is
 * checked, or at least one of their flags is checked.
 *
 * @param array $attendee Attendee, with ticket and flags.
 * @param array $source   Data source.
 * @return bool Whether they get it.
 */
function ctbd_attendee_in_source( $attendee, $source ) {
	$ticket = isset( $attendee['ticket'] ) ? (string) $attendee['ticket'] : '';
	if ( in_array( $ticket, $source['excludedTickets'], true ) ) {
		return false;
	}

	$flags = isset( $attendee['flags'] ) ? (array) $attendee['flags'] : array();
	if ( empty( $flags ) ) {
		return ! in_array( CTBD_NO_FLAGS, $source['excludedFlags'], true );
	}
	foreach ( $flags as $flag ) {
		if ( ! in_array( (string) $flag, $source['excludedFlags'], true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * The attendee list of a badge design: the attendees its data source lets
 * through, numbered again from 1 in purchase order, with the counts about
 * attendees made again for them.
 *
 * @param array $result Result of ctbd_get_attendees().
 * @param array $source Data source.
 * @return array The same result, with only those attendees.
 */
function ctbd_filter_attendees( $result, $source ) {
	$attendees = array();

	$result['stats']['withoutUsername'] = 0;
	$result['stats']['withoutEmail']    = 0;
	$result['stats']['namesNormalized'] = 0;

	foreach ( $result['attendees'] as $attendee ) {
		if ( ! ctbd_attendee_in_source( $attendee, $source ) ) {
			continue;
		}
		if ( '' === $attendee['username'] ) {
			++$result['stats']['withoutUsername'];
		}
		if ( '' === $attendee['gravatarHash'] ) {
			++$result['stats']['withoutEmail'];
		}
		if ( isset( $attendee['firstNameAsTyped'] ) || isset( $attendee['lastNameAsTyped'] ) ) {
			++$result['stats']['namesNormalized'];
		}
		$attendee['number'] = count( $attendees ) + 1;
		$attendees[]        = $attendee;
	}

	$result['attendees'] = $attendees;
	return $result;
}

/**
 * What the data source form needs: where the attendees come from (CampTix,
 * or a CSV file with its columns), whether they can be filtered by ticket
 * type (always with CampTix; with a CSV file, when a column is the ticket
 * type), the ticket types and flags, the event's questions, and the ticket
 * and flags of each attendee, to count the badges as the organizer checks
 * and unchecks.
 *
 * @param array $source Data source.
 * @return array|WP_Error {mode, csv, error, filterable, tickets, flags, questions, matches}.
 */
function ctbd_source_options( $source ) {
	$camptix = ctbd_camptix_is_active();
	$options = array(
		'mode'       => $camptix ? 'camptix' : 'csv',
		'csv'        => null,
		'error'      => '',
		'filterable' => false,
		'tickets'    => array(),
		'flags'      => array(),
		'questions'  => array(),
		'matches'    => array(),
	);

	if ( ! $camptix ) {
		if ( ! $source['csv'] ) {
			return $options;
		}
		$preview = ctbd_csv_preview( $source );
		if ( is_wp_error( $preview ) ) {
			$options['error'] = $preview->get_error_message();
			return $options;
		}
		$options['csv'] = $preview;
	}

	$result = ctbd_get_source_attendees( $source );
	if ( is_wp_error( $result ) ) {
		if ( $camptix ) {
			return $result;
		}
		// For example, no column holds the names yet.
		$options['error'] = $result->get_error_message();
		return $options;
	}

	foreach ( $result['attendees'] as $attendee ) {
		$options['matches'][] = array( (string) $attendee['ticket'], array_map( 'strval', $attendee['flags'] ) );
	}
	$options['filterable'] = $camptix || in_array( 'ticket', $result['columns'] ?? array(), true );
	$options['tickets']    = $result['tickets'];
	$options['flags']      = $result['flags'];
	$options['questions']  = $result['questions'];
	return $options;
}
/**
 * Joins names into a short list: "A", "A or B", "A, B or C".
 *
 * @param string[] $names Names.
 * @return string List.
 */
function ctbd_or_list( $names ) {
	if ( count( $names ) < 2 ) {
		return implode( '', $names );
	}
	$last = array_pop( $names );
	return sprintf(
		/* translators: 1: comma-separated names, 2: the last name. */
		__( '%1$s or %2$s', 'event-badge-designer' ),
		implode( ', ', $names ),
		$last
	);
}

/**
 * A short description of a data source, for the list of badge designs:
 * the CSV file without CampTix, then "All ticket types", "General Admission, Speaker", "All ticket types,
 * without flags" or "All ticket types, flagged Organizer or Volunteer".
 *
 * @param array $source  Data source.
 * @param array $options Result of ctbd_source_options().
 * @return string Description.
 */
function ctbd_source_summary( $source, $options ) {
	if ( 'csv' === $options['mode'] ) {
		if ( ! $options['csv'] ) {
			return __( 'No attendee list', 'event-badge-designer' );
		}
		$file = $options['csv']['file']['filename'];
		if ( ! $options['filterable'] ) {
			return $file;
		}
		/* translators: 1: CSV file name, 2: ticket types. */
		return sprintf( __( '%1$s: %2$s', 'event-badge-designer' ), $file, ctbd_source_summary( $source, array_merge( $options, array( 'mode' => 'camptix' ) ) ) );
	}
	if ( ! $options['filterable'] ) {
		return __( 'All attendees', 'event-badge-designer' );
	}

	$tickets = array();
	foreach ( $options['tickets'] as $ticket ) {
		if ( ! in_array( $ticket['key'], $source['excludedTickets'], true ) ) {
			$tickets[] = $ticket['label'];
		}
	}
	if ( count( $tickets ) === count( $options['tickets'] ) ) {
		$summary = __( 'All ticket types', 'event-badge-designer' );
	} elseif ( ! $tickets ) {
		$summary = __( 'No ticket types', 'event-badge-designer' );
	} else {
		$summary = implode( ', ', $tickets );
	}

	// Flags only matter once one is unchecked.
	$excluded = array_intersect( $source['excludedFlags'], array_merge( array( CTBD_NO_FLAGS ), wp_list_pluck( $options['flags'], 'key' ) ) );
	if ( ! $options['flags'] || ! $excluded ) {
		return $summary;
	}

	$flagged = array();
	foreach ( $options['flags'] as $flag ) {
		if ( ! in_array( $flag['key'], $source['excludedFlags'], true ) ) {
			$flagged[] = $flag['label'];
		}
	}
	$without = ! in_array( CTBD_NO_FLAGS, $source['excludedFlags'], true );

	if ( $without && $flagged ) {
		/* translators: %s: names of CampTix admin flags, such as "Organizer or Volunteer". */
		$flags = sprintf( __( 'without flags or flagged %s', 'event-badge-designer' ), ctbd_or_list( $flagged ) );
	} elseif ( $without ) {
		$flags = __( 'without flags', 'event-badge-designer' );
	} elseif ( $flagged ) {
		/* translators: %s: names of CampTix admin flags, such as "Organizer or Volunteer". */
		$flags = sprintf( __( 'flagged %s', 'event-badge-designer' ), ctbd_or_list( $flagged ) );
	} else {
		$flags = __( 'no attendees', 'event-badge-designer' );
	}

	/* translators: 1: ticket types, 2: which admin flags. */
	return sprintf( __( '%1$s, %2$s', 'event-badge-designer' ), $summary, $flags );
}

/*
 * REST routes of the new badge wizard and the Data source page.
 */

/**
 * Registers the routes.
 */
function ctbd_register_source_routes() {
	register_rest_route(
		'ctbd/v1',
		'/source-options',
		array(
			// POST with {source}: the options of a data source being edited.
			'methods'             => WP_REST_Server::READABLE . ', ' . WP_REST_Server::CREATABLE,
			'callback'            => 'ctbd_rest_source_options',
			'permission_callback' => 'ctbd_can_edit_badges',
		)
	);
	register_rest_route(
		'ctbd/v1',
		'/badges',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'ctbd_rest_create_badge',
			'permission_callback' => 'ctbd_can_edit_badges',
		)
	);
	register_rest_route(
		'ctbd/v1',
		'/badges/(?P<id>\d+)/source',
		array(
			'args' => array(
				'id' => array(
					'type'     => 'integer',
					'required' => true,
				),
			),
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => 'ctbd_rest_get_source',
				'permission_callback' => 'ctbd_can_edit_badge',
			),
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => 'ctbd_rest_save_source',
				'permission_callback' => 'ctbd_can_edit_badge',
			),
		)
	);
}
add_action( 'rest_api_init', 'ctbd_register_source_routes' );

/**
 * REST callback: what the data source form needs.
 *
 * @param WP_REST_Request $request Request, with a JSON body {source} when posted.
 * @return WP_REST_Response|WP_Error Options.
 */
function ctbd_rest_source_options( $request ) {
	$params  = $request->get_json_params();
	$options = ctbd_source_options( ctbd_sanitize_source( $params['source'] ?? array() ) );
	if ( is_wp_error( $options ) ) {
		$options->add_data( array( 'status' => 404 ) );
		return $options;
	}
	$response = rest_ensure_response( $options );
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/**
 * Cleans the name of a badge design.
 *
 * @param mixed $name Name sent by the browser.
 * @return string Name, never empty.
 */
function ctbd_sanitize_badge_name( $name ) {
	$name = trim( sanitize_text_field( is_string( $name ) ? $name : '' ) );
	return '' === $name ? __( 'Badge design', 'event-badge-designer' ) : mb_substr( $name, 0, 200 );
}

/**
 * REST callback: creates a badge design from the wizard.
 *
 * @param WP_REST_Request $request JSON body {name, source, background}.
 * @return WP_REST_Response|WP_Error {id, editorUrl}.
 */
function ctbd_rest_create_badge( $request ) {
	$params = $request->get_json_params();

	// The default badge design (milestone 17), or a background of the
	// organizer's own, or none yet.
	$default    = 'default' === ( $params['background'] ?? '' );
	$background = $default ? 0 : absint( $params['background'] ?? 0 );
	if ( $background && ! isset( ctbd_background_types()[ (string) get_post_mime_type( $background ) ] ) ) {
		return new WP_Error( 'ctbd_invalid_background', __( 'The background must be a PDF, PNG or JPG file from the Media Library.', 'event-badge-designer' ), array( 'status' => 400 ) );
	}

	$source = ctbd_sanitize_source( $params['source'] ?? array() );
	$valid  = ctbd_validate_source( $source );
	if ( is_wp_error( $valid ) ) {
		return $valid;
	}

	$design = null;
	if ( $default ) {
		$default_background = ctbd_default_background_id();
		if ( is_wp_error( $default_background ) ) {
			return $default_background;
		}
		$design = ctbd_default_badge_design( $default_background, ctbd_source_uses_gravatar( $source ) );
	}

	$post_id = ctbd_create_badge( ctbd_sanitize_badge_name( $params['name'] ?? '' ), $design );
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	update_post_meta( $post_id, CTBD_SOURCE_META, $source );
	if ( $background ) {
		update_post_meta( $post_id, CTBD_PENDING_BACKGROUND_META, $background );
	}

	return rest_ensure_response(
		array(
			'id'        => $post_id,
			'editorUrl' => ctbd_badge_editor_url( $post_id ),
		)
	);
}

/**
 * REST callback: the name and data source of a badge design.
 *
 * @param WP_REST_Request $request Request with the id of the badge design.
 * @return WP_REST_Response {name, source}.
 */
function ctbd_rest_get_source( $request ) {
	$post_id = (int) $request['id'];
	return rest_ensure_response(
		array(
			'name'   => get_the_title( $post_id ),
			'source' => ctbd_get_source( $post_id ),
		)
	);
}

/**
 * Adds the Gravatar, in its default place, to a badge design that has none,
 * when its data source starts using it.
 *
 * @param int $post_id Badge design.
 */
function ctbd_add_default_gravatar( $post_id ) {
	$design = ctbd_get_design( $post_id );
	// Without elements yet, the editor adds the default ones when it opens.
	if ( ! is_array( $design['elements'] ) || in_array( 'gravatar', array_column( $design['elements'], 'type' ), true ) ) {
		return;
	}
	array_unshift( $design['elements'], ctbd_default_gravatar( $design ) );
	update_post_meta( $post_id, CTBD_DESIGN_META, $design );
}

/**
 * REST callback: saves the name and data source of a badge design.
 *
 * @param WP_REST_Request $request JSON body {name, source}.
 * @return WP_REST_Response|WP_Error {name, source}.
 */
function ctbd_rest_save_source( $request ) {
	$post_id = (int) $request['id'];
	$params  = $request->get_json_params();
	$source  = ctbd_sanitize_source( $params['source'] ?? array() );
	$valid   = ctbd_validate_source( $source );
	if ( is_wp_error( $valid ) ) {
		return $valid;
	}

	$used_gravatar = ctbd_source_uses_gravatar( ctbd_get_source( $post_id ) );

	$updated = wp_update_post(
		array(
			'ID'         => $post_id,
			'post_title' => ctbd_sanitize_badge_name( $params['name'] ?? '' ),
		),
		true
	);
	if ( is_wp_error( $updated ) ) {
		return $updated;
	}
	update_post_meta( $post_id, CTBD_SOURCE_META, $source );
	if ( ! $used_gravatar && ctbd_source_uses_gravatar( $source ) ) {
		ctbd_add_default_gravatar( $post_id );
	}

	return ctbd_rest_get_source( $request );
}

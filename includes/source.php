<?php
/**
 * The data source of each badge design: which attendees get it.
 *
 * With CampTix, the attendees are filtered by ticket type and by admin flag
 * (camptix-admin-flags). What is stored is what the organizer unchecked, so
 * a ticket type or a flag created later is included (decided by Nilo,
 * milestone 15). Without CampTix, every attendee gets every badge design
 * until milestone 16.
 *
 * @package CampTix_Badge_Designer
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
 * Data source of a new badge design: every attendee.
 *
 * @return array {excludedTickets: string[], excludedFlags: string[]}.
 */
function ctbd_default_source() {
	return array(
		'excludedTickets' => array(),
		'excludedFlags'   => array(),
	);
}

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
 * @return array Data source.
 */
function ctbd_sanitize_source( $input ) {
	$input = is_array( $input ) ? $input : array();
	return array(
		'excludedTickets' => ctbd_sanitize_keys( $input['excludedTickets'] ?? array() ),
		'excludedFlags'   => ctbd_sanitize_keys( $input['excludedFlags'] ?? array() ),
	);
}

/**
 * The data source of a badge design.
 *
 * @param int $post_id Badge design.
 * @return array Data source.
 */
function ctbd_get_source( $post_id ) {
	return ctbd_sanitize_source( get_post_meta( $post_id, CTBD_SOURCE_META, true ) );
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
 * through, numbered again from 1 in purchase order.
 *
 * @param array $result Result of ctbd_get_attendees().
 * @param array $source Data source.
 * @return array The same result, with only those attendees.
 */
function ctbd_filter_attendees( $result, $source ) {
	$attendees = array();
	foreach ( $result['attendees'] as $attendee ) {
		if ( ctbd_attendee_in_source( $attendee, $source ) ) {
			$attendee['number'] = count( $attendees ) + 1;
			$attendees[]        = $attendee;
		}
	}
	$result['attendees'] = $attendees;
	return $result;
}

/**
 * What the data source form needs: whether it can filter (only with
 * CampTix, until milestone 16), the ticket types and flags, and the ticket
 * and flags of each attendee, to count the badges as the organizer checks
 * and unchecks. Nothing personal.
 *
 * @return array|WP_Error {filterable, tickets, flags, matches}.
 */
function ctbd_source_options() {
	$result = ctbd_get_attendees();
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$matches = array();
	foreach ( $result['attendees'] as $attendee ) {
		$matches[] = array( (string) $attendee['ticket'], array_map( 'strval', $attendee['flags'] ) );
	}

	return array(
		'filterable' => ctbd_camptix_is_active(),
		'tickets'    => $result['tickets'],
		'flags'      => $result['flags'],
		'matches'    => $matches,
	);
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
		__( '%1$s or %2$s', 'camptix-badge-designer' ),
		implode( ', ', $names ),
		$last
	);
}

/**
 * A short description of a data source, for the list of badge designs:
 * "All ticket types", "General Admission, Speaker", "All ticket types,
 * without flags" or "All ticket types, flagged Organizer or Volunteer".
 *
 * @param array $source  Data source.
 * @param array $options Result of ctbd_source_options().
 * @return string Description.
 */
function ctbd_source_summary( $source, $options ) {
	if ( ! $options['filterable'] ) {
		return __( 'All attendees', 'camptix-badge-designer' );
	}

	$tickets = array();
	foreach ( $options['tickets'] as $ticket ) {
		if ( ! in_array( $ticket['key'], $source['excludedTickets'], true ) ) {
			$tickets[] = $ticket['label'];
		}
	}
	if ( count( $tickets ) === count( $options['tickets'] ) ) {
		$summary = __( 'All ticket types', 'camptix-badge-designer' );
	} elseif ( ! $tickets ) {
		$summary = __( 'No ticket types', 'camptix-badge-designer' );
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
		$flags = sprintf( __( 'without flags or flagged %s', 'camptix-badge-designer' ), ctbd_or_list( $flagged ) );
	} elseif ( $without ) {
		$flags = __( 'without flags', 'camptix-badge-designer' );
	} elseif ( $flagged ) {
		/* translators: %s: names of CampTix admin flags, such as "Organizer or Volunteer". */
		$flags = sprintf( __( 'flagged %s', 'camptix-badge-designer' ), ctbd_or_list( $flagged ) );
	} else {
		$flags = __( 'no attendees', 'camptix-badge-designer' );
	}

	/* translators: 1: ticket types, 2: which admin flags. */
	return sprintf( __( '%1$s, %2$s', 'camptix-badge-designer' ), $summary, $flags );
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
			'methods'             => WP_REST_Server::READABLE,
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
 * @return WP_REST_Response|WP_Error Options.
 */
function ctbd_rest_source_options() {
	$options = ctbd_source_options();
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
	return '' === $name ? __( 'Badge design', 'camptix-badge-designer' ) : mb_substr( $name, 0, 200 );
}

/**
 * REST callback: creates a badge design from the wizard.
 *
 * @param WP_REST_Request $request JSON body {name, source, background}.
 * @return WP_REST_Response|WP_Error {id, editorUrl}.
 */
function ctbd_rest_create_badge( $request ) {
	$params = $request->get_json_params();

	$background = absint( $params['background'] ?? 0 );
	if ( $background && ! isset( ctbd_background_types()[ (string) get_post_mime_type( $background ) ] ) ) {
		return new WP_Error( 'ctbd_invalid_background', __( 'The background must be a PDF, PNG or JPG file from the Media Library.', 'camptix-badge-designer' ), array( 'status' => 400 ) );
	}

	$post_id = ctbd_create_badge( ctbd_sanitize_badge_name( $params['name'] ?? '' ) );
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	update_post_meta( $post_id, CTBD_SOURCE_META, ctbd_sanitize_source( $params['source'] ?? array() ) );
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
 * REST callback: saves the name and data source of a badge design.
 *
 * @param WP_REST_Request $request JSON body {name, source}.
 * @return WP_REST_Response|WP_Error {name, source}.
 */
function ctbd_rest_save_source( $request ) {
	$post_id = (int) $request['id'];
	$params  = $request->get_json_params();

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
	update_post_meta( $post_id, CTBD_SOURCE_META, ctbd_sanitize_source( $params['source'] ?? array() ) );

	return ctbd_rest_get_source( $request );
}

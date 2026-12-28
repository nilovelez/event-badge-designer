<?php
/**
 * Attendees from a CSV file, on sites without CampTix (milestone 16).
 *
 * The organizer uploads the attendee export of a WordCamp site, or a file of
 * their own (sample-data/attendees-sample.csv is a model), to the Media
 * Library, and says what each column holds. The columns are then renamed to
 * the names of the CampTix export, so ctbd_parse_attendees() reads them as
 * it reads CampTix.
 *
 * @package Event_Badge_Designer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a column can be used as, with the CampTix export name each one gets.
 * Columns used as variables keep their own name, like CampTix questions.
 *
 * @return array Role => CampTix column name.
 */
function ctbd_csv_roles() {
	return array(
		'id'       => 'Attendee ID',
		'date'     => 'Purchase date',
		'ticket'   => 'Ticket Type',
		'first'    => 'First Name',
		'last'     => 'Last Name',
		'email'    => 'E-mail Address',
		'username' => 'Username',
		'profile'  => 'WordPress.org Profile URL',
		'status'   => 'Status',
		'question' => '',
		'skip'     => '',
	);
}

/**
 * Whether the name of a column suggests answers that should not be printed on
 * a badge: allergies, food or accessibility needs. It is only a guess, in
 * English and in the language of the user: the column starts as "Don't use",
 * and the organizer can change it.
 *
 * @param string $column Column name.
 * @return bool Whether it does.
 */
function ctbd_csv_is_sensitive( $column ) {
	$english    = 'allerg, diet, food, meal, accessibility';
	$translated = _x( 'allerg, diet, food, meal, accessibility', 'Beginnings of words, separated by commas. Columns with any of them (allergies, dietary requirements, accessibility needs) are not printed by default.', 'event-badge-designer' );
	$column     = mb_strtolower( $column, 'UTF-8' );
	foreach ( explode( ',', $english . ',' . $translated ) as $word ) {
		$word = mb_strtolower( trim( $word ), 'UTF-8' );
		if ( '' !== $word && false !== mb_strpos( $column, $word, 0, 'UTF-8' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * What a column is used as when the organizer has not said: the columns of
 * the CampTix export by name, in English or in the language of the user;
 * the export's other fixed columns and the sensitive ones, not used; and any
 * other column a variable, like an event question. The email address is
 * never suggested: it is used for Gravatar, an external service, so the
 * organizer has to choose it and accept the notice of the wizard.
 *
 * @param string $column Column name.
 * @return string Role.
 */
function ctbd_csv_suggest_role( $column ) {
	$standard = ctbd_camptix_column( $column );
	if ( '' !== $standard ) {
		$role = array_search( $standard, ctbd_csv_roles(), true );
		if ( 'email' === $role ) {
			return 'skip';
		}
		if ( false !== $role ) {
			return $role;
		}
		if ( ! in_array( $standard, ctbd_allowed_standard_questions(), true ) ) {
			return 'skip';
		}
	}
	if ( in_array( $column, ctbd_excluded_questions(), true ) || ctbd_csv_is_sensitive( $column ) ) {
		return 'skip';
	}
	return 'question';
}

/**
 * Cleans the column assignments sent by the browser.
 *
 * @param mixed $input Column name => role.
 * @return array Column name => role.
 */
function ctbd_sanitize_csv_columns( $input ) {
	$columns = array();
	if ( ! is_array( $input ) ) {
		return $columns;
	}
	$roles = ctbd_csv_roles();
	foreach ( array_slice( $input, 0, 200, true ) as $column => $role ) {
		$column = mb_substr( sanitize_text_field( (string) $column ), 0, 191 );
		if ( '' !== $column && is_string( $role ) && isset( $roles[ $role ] ) ) {
			$columns[ $column ] = $role;
		}
	}
	return $columns;
}

/**
 * The role of every column of a file: the saved one, or the suggested one
 * for columns not seen before (a new version of the file keeps the rest).
 *
 * @param string[] $header Column names.
 * @param array    $saved  Saved column name => role.
 * @return array Column name => role.
 */
function ctbd_csv_columns( $header, $saved ) {
	$columns = array();
	foreach ( $header as $column ) {
		$columns[ $column ] = $saved[ $column ] ?? ctbd_csv_suggest_role( $column );
	}
	return $columns;
}

/**
 * Renames and keeps the columns of a CSV file as assigned, so it reads like
 * a CampTix export. Without Attendee ID, the attendees are numbered by
 * purchase date when there is one, otherwise in the order of the file.
 *
 * @param array $csv     Result of ctbd_read_csv().
 * @param array $columns Column name => role.
 * @return array|WP_Error The same structure, plus question_columns.
 */
function ctbd_apply_csv_columns( $csv, $columns ) {
	$roles     = ctbd_csv_roles();
	$used      = array();
	$keep      = array();
	$header    = array();
	$questions = array();

	foreach ( $csv['header'] as $index => $column ) {
		$role = $columns[ $column ] ?? 'skip';
		if ( 'question' === $role ) {
			$keep[]      = $index;
			$header[]    = $column;
			$questions[] = $column;
		} elseif ( '' !== $roles[ $role ] && ! isset( $used[ $role ] ) ) {
			// A role used twice keeps the first column.
			$used[ $role ] = true;
			$keep[]        = $index;
			$header[]      = $roles[ $role ];
		}
	}

	if ( ! isset( $used['first'] ) && ! isset( $used['last'] ) ) {
		return new WP_Error( 'ctbd_no_name', __( 'Choose the column with the first name or the last name.', 'event-badge-designer' ) );
	}

	$rows = array();
	foreach ( $csv['rows'] as $row ) {
		$line = array();
		foreach ( $keep as $index ) {
			$line[] = $row[ $index ];
		}
		$rows[] = $line;
	}

	// A missing first or last name column is an empty one.
	foreach ( array( 'first', 'last' ) as $role ) {
		if ( ! isset( $used[ $role ] ) ) {
			$header[] = $roles[ $role ];
			foreach ( $rows as $index => $line ) {
				$rows[ $index ][] = '';
			}
		}
	}

	if ( ! isset( $used['id'] ) ) {
		$date = array_search( $roles['date'], $header, true );
		if ( false !== $date ) {
			// Oldest purchase first; rows with no readable date go last, in file order.
			$order = array();
			foreach ( $rows as $index => $line ) {
				$time    = strtotime( (string) $line[ $date ] );
				$order[] = array( false === $time ? PHP_INT_MAX : $time, $index );
			}
			sort( $order );
			$sorted = array();
			foreach ( $order as $item ) {
				$sorted[] = $rows[ $item[1] ];
			}
			$rows = $sorted;
		}
		$header[] = $roles['id'];
		foreach ( $rows as $index => $line ) {
			$rows[ $index ][] = (string) ( $index + 1 );
		}
	}

	return array(
		'header'           => $header,
		'rows'             => $rows,
		'malformed'        => $csv['malformed'],
		'question_columns' => $questions,
		'flag_columns'     => array(),
	);
}

/**
 * The CSV file of a data source, if it is still in the Media Library.
 *
 * @param int $attachment_id Attachment.
 * @return string|WP_Error File path.
 */
function ctbd_csv_file( $attachment_id ) {
	$path = $attachment_id ? get_attached_file( $attachment_id ) : '';
	if ( ! $path || 'csv' !== strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) || ! is_readable( $path ) ) {
		return new WP_Error( 'ctbd_no_csv', __( 'The attendee list of this badge design is not in the Media Library any more. Choose a CSV file in Data source.', 'event-badge-designer' ) );
	}
	return $path;
}

/**
 * The attendees of a CSV data source, read once per request.
 *
 * @param array $source Data source.
 * @return array|WP_Error Result of ctbd_parse_attendees(), plus source and
 *                        columns (column name => role) and preview.
 */
function ctbd_read_csv_source( $source ) {
	static $cache = array();

	$key = md5( wp_json_encode( array( $source['csv'], $source['columns'] ) ) );
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$path = ctbd_csv_file( $source['csv'] );
	$csv  = is_wp_error( $path ) ? $path : ctbd_read_csv( $path );
	if ( is_wp_error( $csv ) ) {
		$cache[ $key ] = $csv;
		return $csv;
	}

	$columns = ctbd_csv_columns( $csv['header'], $source['columns'] );
	$applied = ctbd_apply_csv_columns( $csv, $columns );
	$result  = is_wp_error( $applied ) ? $applied : ctbd_parse_attendees( $applied );
	if ( ! is_wp_error( $result ) ) {
		$result['source']  = wp_basename( $path );
		$result['columns'] = $columns;
	}

	$cache[ $key ] = $result;
	return $result;
}

/**
 * What the Columns step shows of a CSV file: its columns, the first row and
 * the role of each column. The organizer uploaded the file, so its values
 * are not hidden (decided by Nilo).
 *
 * @param array $source Data source.
 * @return array|WP_Error {file, header, firstRow, columns, rows}.
 */
function ctbd_csv_preview( $source ) {
	$path = ctbd_csv_file( $source['csv'] );
	$csv  = is_wp_error( $path ) ? $path : ctbd_read_csv( $path );
	if ( is_wp_error( $csv ) ) {
		return $csv;
	}
	return array(
		'file'     => array(
			'id'       => $source['csv'],
			'filename' => wp_basename( $path ),
		),
		'header'   => $csv['header'],
		'firstRow' => $csv['rows'] ? $csv['rows'][0] : array(),
		'columns'  => ctbd_csv_columns( $csv['header'], $source['columns'] ),
		'rows'     => count( $csv['rows'] ),
	);
}

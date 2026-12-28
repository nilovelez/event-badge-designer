<?php
/**
 * The default badge design included in the plugin (milestone 17): a
 * background (artwork by Nilo) and the elements laid out on it. The new badge
 * wizard offers it as Default badge.
 *
 * There are two backgrounds, the same but for the WordPress logo:
 *
 * - default-design/background-camptix.pdf, with the logo, when the attendees
 *   come from CampTix: the site is that of an official WordPress event.
 * - default-design/background.pdf, without it, for any other event, which may
 *   not be allowed to use the logo.
 *
 * @package Event_Badge_Designer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The default background of this site: with the WordPress logo when CampTix
 * is active, without it otherwise.
 *
 * @return array {file: in default-design/, preview: image of the file, made
 *               with tools/make-default-previews.mjs, name: its name in the
 *               Media Library, option: with its attachment ID once it is there}.
 */
function ctbd_default_background_file() {
	if ( ctbd_camptix_is_active() ) {
		return array(
			'file'    => 'background-camptix.pdf',
			'preview' => 'background-camptix.jpg',
			'name'    => 'badge-designer-default-background-wordpress.pdf',
			'option'  => 'ctbd_default_background_camptix',
		);
	}
	return array(
		'file'    => 'background.pdf',
		'preview' => 'background.jpg',
		'name'    => 'badge-designer-default-background.pdf',
		'option'  => 'ctbd_default_background',
	);
}

/**
 * The default background in the Media Library. The plugin's file is copied
 * there the first time a badge design uses it; later ones reuse that copy.
 * Background images are attachments, like any other the organizer picks.
 *
 * @return int|WP_Error Attachment ID.
 */
function ctbd_default_background_id() {
	$default = ctbd_default_background_file();

	$id = absint( get_option( $default['option'] ) );
	if ( $id && 'application/pdf' === get_post_mime_type( $id ) && is_readable( (string) get_attached_file( $id ) ) ) {
		ctbd_add_pdf_preview( $id, CTBD_PLUGIN_DIR . 'default-design/' . $default['preview'] );
		return $id;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the plugin, not a URL.
	$pdf    = file_get_contents( CTBD_PLUGIN_DIR . 'default-design/' . $default['file'] );
	$upload = $pdf ? wp_upload_bits( $default['name'], null, $pdf ) : array();
	if ( ! $upload || $upload['error'] ) {
		return new WP_Error( 'ctbd_default_background', __( 'The default background could not be copied to the Media Library.', 'event-badge-designer' ), array( 'status' => 500 ) );
	}

	$id = wp_insert_attachment(
		array(
			'post_title'     => __( 'Badge Designer default background', 'event-badge-designer' ),
			'post_mime_type' => $upload['type'],
			'guid'           => $upload['url'],
		),
		$upload['file'],
		0,
		true
	);
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $upload['file'] );
		$id->add_data( array( 'status' => 500 ) );
		return $id;
	}
	wp_update_attachment_metadata( $id, array( 'filesize' => wp_filesize( $upload['file'] ) ) );

	// Without it the background works the same, so a failure here is ignored.
	ctbd_add_pdf_preview( $id, CTBD_PLUGIN_DIR . 'default-design/' . $default['preview'] );
	update_option( $default['option'], $id, false );
	return $id;
}

/**
 * Whether the title of a question has any of some words. Words in English
 * have to be whole; in other languages, any part of the title counts.
 *
 * @param string $title      Title of the question.
 * @param string $english    Words separated by commas, in lowercase.
 * @param string $translated The same words in the language of the user.
 * @return bool Whether it does.
 */
function ctbd_question_is_about( $title, $english, $translated ) {
	$title = mb_strtolower( $title, 'UTF-8' );
	foreach ( array_map( 'trim', explode( ',', $english ) ) as $word ) {
		if ( preg_match( '/\b' . preg_quote( $word, '/' ) . '\b/u', $title ) ) {
			return true;
		}
	}
	if ( $translated === $english ) {
		return false;
	}
	foreach ( array_map( 'trim', explode( ',', mb_strtolower( $translated, 'UTF-8' ) ) ) as $word ) {
		if ( '' !== $word && false !== mb_strpos( $title, $word, 0, 'UTF-8' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * The questions about the job title, the city and the country, among those of
 * an event. CampTix has no such questions of its own: each event writes them
 * as it likes. Only the country has its own type; the others are found by the
 * words of their title.
 *
 * @param array $questions Questions, as {title, type}, in the event's order.
 * @return array {job, city, country}: the title of each, or ''.
 */
function ctbd_find_badge_questions( $questions ) {
	$job  = 'job, job title, position, occupation, profession';
	$city = 'city, town, hometown, location';

	$job_translated  = _x( 'job, job title, position, occupation, profession', 'Words, separated by commas, that tell that a question of an event asks for the job title of the attendee.', 'event-badge-designer' );
	$city_translated = _x( 'city, town, hometown, location', 'Words, separated by commas, that tell that a question of an event asks for the city of the attendee.', 'event-badge-designer' );

	$found = array(
		'job'     => '',
		'city'    => '',
		'country' => '',
	);
	foreach ( $questions as $question ) {
		if ( 'country' === $question['type'] ) {
			$subject = 'country';
		} elseif ( ! in_array( $question['type'], array( 'text', 'select', 'radio' ), true ) ) {
			continue;
		} elseif ( ctbd_question_is_about( $question['title'], $job, $job_translated ) ) {
			$subject = 'job';
		} elseif ( ctbd_question_is_about( $question['title'], $city, $city_translated ) ) {
			$subject = 'city';
		} else {
			continue;
		}
		if ( '' === $found[ $subject ] ) {
			$found[ $subject ] = $question['title'];
		}
	}
	return $found;
}

/**
 * The lines of the white panel of the default badge: the job title and the
 * location of the attendee, when the site has CampTix and the event asks for
 * them. Anywhere else, nothing says those columns exist.
 *
 * @return string[] Contents of the text boxes.
 */
function ctbd_default_badge_lines() {
	if ( ! ctbd_camptix_is_active() ) {
		return array();
	}
	$questions = array();
	foreach ( $GLOBALS['camptix']->get_all_questions() as $question ) {
		$questions[] = array(
			// As in ctbd_read_camptix(), so the variables are the same.
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook, applied as CampTix does.
			'title' => (string) apply_filters( 'the_title', $question->post_title, $question->ID ),
			'type'  => (string) get_post_meta( $question->ID, 'tix_type', true ),
		);
	}
	$variables = array();
	foreach ( ctbd_find_badge_questions( $questions ) as $subject => $title ) {
		if ( '' !== $title && ! in_array( $title, ctbd_excluded_questions(), true ) ) {
			$variables[ $subject ] = '{question:' . sanitize_title( $title ) . '}';
		}
	}

	$lines = array();
	if ( isset( $variables['job'] ) ) {
		$lines['default-job-title'] = $variables['job'];
		unset( $variables['job'] );
	}
	if ( $variables ) {
		$lines['default-location'] = implode( ', ', $variables );
	}
	return $lines;
}

/**
 * The Gravatar a design starts with: where the default badge design has it,
 * or where the editor places it on any other background, for its print size
 * (defaultElements() in src/editor/elements.js).
 *
 * @param array $design Design.
 * @return array Element.
 */
function ctbd_default_gravatar( $design ) {
	$width      = $design['size']['width'];
	$height     = $design['size']['height'];
	$background = absint( $design['background']['id'] ?? 0 );
	$defaults   = array( (int) get_option( 'ctbd_default_background' ), (int) get_option( 'ctbd_default_background_camptix' ) );

	if ( $background && in_array( $background, $defaults, true ) && 100.0 === (float) $width && 150.0 === (float) $height ) {
		$side = 40;
		$y    = 17.8;
	} else {
		$side = round( min( 0.4 * $width, 0.27 * $height ), 1 );
		$y    = round( 0.13 * $height, 1 );
	}
	return array(
		'id'            => 'default-gravatar',
		'type'          => 'gravatar',
		'x'             => round( ( $width - $side ) / 2, 1 ),
		'y'             => $y,
		'width'         => $side,
		'height'        => $side,
		'shape'         => 'round',
		'fallback'      => '404',
		'fallbackImage' => 0,
	);
}

/**
 * The default badge design: 100 × 150 mm with 3 mm bleed, the default
 * background, the Gravatar and the first and last name above its white panel,
 * below the mark for the lanyard hole, and the QR code at the bottom right of
 * the panel. With CampTix, also the job title and the location at the top of
 * the panel, if the event asks for them. Laid out by Nilo.
 *
 * @param int  $background_id Attachment ID of the default background.
 * @param bool $gravatar      Whether it has the Gravatar (ctbd_source_uses_gravatar()).
 * @return array Design.
 */
function ctbd_default_badge_design( $background_id, $gravatar = true ) {
	$design = ctbd_default_design();

	$design['size']['bleed'] = 3;

	$design['background'] = array(
		'id'         => $background_id,
		'type'       => 'pdf',
		'pageWidth'  => 106,
		'pageHeight' => 156,
	);

	$text = array(
		'type'      => 'text',
		'font'      => 'Inter',
		'color'     => '#1e1e1e',
		'uppercase' => false,
	);

	$design['elements'] = array(
		$text + array(
			'id'      => 'default-first-name',
			'content' => '{first_name}',
			'x'       => 5,
			'y'       => 63,
			'width'   => 90,
			'height'  => 12,
			'weight'  => '700',
			'size'    => 28,
			'align'   => 'center',
		),
		$text + array(
			'id'      => 'default-last-name',
			'content' => '{last_name}',
			'x'       => 5,
			'y'       => 75,
			'width'   => 90,
			'height'  => 11,
			'weight'  => '600',
			'size'    => 24,
			'align'   => 'center',
		),
		array(
			'id'          => 'default-qr',
			'type'        => 'qr',
			'x'           => 63,
			'y'           => 112.9,
			'width'       => 28.9,
			'height'      => 28.9,
			'transparent' => true,
		),
	);

	if ( $gravatar ) {
		// First, so below everything else.
		array_unshift( $design['elements'], ctbd_default_gravatar( $design ) );
	}

	$y = 99.5;
	foreach ( ctbd_default_badge_lines() as $id => $content ) {
		$design['elements'][] = $text + array(
			'id'      => $id,
			'content' => $content,
			'x'       => 9.6,
			'y'       => $y,
			'width'   => 80.8,
			'height'  => 5.5,
			'weight'  => '400',
			'size'    => 12,
			'align'   => 'left',
		);

		$y += 6;
	}

	return ctbd_sanitize_design( $design );
}

/**
 * Registers POST /wp-json/ctbd/v1/default-background, for the editor's Use
 * default button.
 */
function ctbd_register_default_background_route() {
	register_rest_route(
		'ctbd/v1',
		'/default-background',
		array(
			// POST: it may copy the background to the Media Library.
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'ctbd_rest_default_background',
			'permission_callback' => 'ctbd_can_edit_badges',
		)
	);
}
add_action( 'rest_api_init', 'ctbd_register_default_background_route' );

/**
 * REST callback: the default badge design, with its background in the Media
 * Library. The editor takes from it the background and the print size, and
 * the elements only if nobody changed its own.
 *
 * @return WP_REST_Response|WP_Error Like the design of a badge.
 */
function ctbd_rest_default_background() {
	$id = ctbd_default_background_id();
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	return rest_ensure_response( ctbd_design_response( ctbd_default_badge_design( $id ) ) );
}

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
 * @return array {file: in default-design/, name: its name in the Media
 *               Library, option: with its attachment ID once it is there}.
 */
function ctbd_default_background_file() {
	if ( ctbd_camptix_is_active() ) {
		return array(
			'file'   => 'background-camptix.pdf',
			'name'   => 'badge-designer-default-background-wordpress.pdf',
			'option' => 'ctbd_default_background_camptix',
		);
	}
	return array(
		'file'   => 'background.pdf',
		'name'   => 'badge-designer-default-background.pdf',
		'option' => 'ctbd_default_background',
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
		return $id;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = wp_tempnam( $default['name'] );
	if ( ! $tmp || ! copy( CTBD_PLUGIN_DIR . 'default-design/' . $default['file'], $tmp ) ) {
		return new WP_Error( 'ctbd_default_background', __( 'The default background could not be copied to the Media Library.', 'event-badge-designer' ), array( 'status' => 500 ) );
	}

	$id = media_handle_sideload(
		array(
			'name'     => $default['name'],
			'tmp_name' => $tmp,
		),
		0,
		__( 'Badge Designer default background', 'event-badge-designer' )
	);
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		$id->add_data( array( 'status' => 500 ) );
		return $id;
	}

	update_option( $default['option'], $id, false );
	return $id;
}

/**
 * The default badge design: 100 × 150 mm with 5 mm bleed, the default
 * background, the Gravatar and the first and last name above its white panel,
 * below the mark for the lanyard hole, and the QR code on the right of the panel, aligned to its 2.5 mm grid, with
 * room to write on the left.
 *
 * @param int $background_id Attachment ID of the default background.
 * @return array Design.
 */
function ctbd_default_badge_design( $background_id ) {
	$design = ctbd_default_design();

	$design['size']['bleed'] = 5;

	$design['background'] = array(
		'id'         => $background_id,
		'type'       => 'pdf',
		'pageWidth'  => 110,
		'pageHeight' => 160,
	);
	$design['elements']   = array(
		array(
			'id'            => 'default-gravatar',
			'type'          => 'gravatar',
			'x'             => 30,
			'y'             => 18,
			'width'         => 40,
			'height'        => 40,
			'shape'         => 'round',
			'fallback'      => '404',
			'fallbackImage' => 0,
		),
		array(
			'id'        => 'default-first-name',
			'type'      => 'text',
			'content'   => '{first_name}',
			'x'         => 5,
			'y'         => 63,
			'width'     => 90,
			'height'    => 12,
			'font'      => 'Inter',
			'weight'    => '700',
			'size'      => 26,
			'color'     => '#1e1e1e',
			'align'     => 'center',
			'uppercase' => false,
		),
		array(
			'id'        => 'default-last-name',
			'type'      => 'text',
			'content'   => '{last_name}',
			'x'         => 5,
			'y'         => 76,
			'width'     => 90,
			'height'    => 9,
			'font'      => 'Inter',
			'weight'    => '600',
			'size'      => 16,
			'color'     => '#1e1e1e',
			'align'     => 'center',
			'uppercase' => false,
		),
		array(
			'id'          => 'default-qr',
			'type'        => 'qr',
			'x'           => 57.5,
			'y'           => 102.5,
			'width'       => 30,
			'height'      => 30,
			'transparent' => false,
		),
	);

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

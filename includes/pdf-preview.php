<?php
/**
 * Preview images of the PDF backgrounds.
 *
 * When the server can read PDF files, WordPress makes a JPG of their first
 * page and its sizes, and records them in the attachment. Many servers
 * cannot, so the PDF only has an icon in the Media Library and in the list of
 * badge designs. The editor, which draws the PDF in the browser anyway, sends
 * that drawing, and it is stored here exactly as WordPress stores its own
 * (wp_generate_attachment_metadata()). The PDF itself is never changed.
 *
 * @package Event_Badge_Designer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether a PDF of the Media Library has a preview image.
 *
 * @param int $attachment_id Attachment.
 * @return bool Whether it has.
 */
function ctbd_has_pdf_preview( $attachment_id ) {
	$metadata = wp_get_attachment_metadata( $attachment_id, true );
	return is_array( $metadata ) && ! empty( $metadata['sizes'] );
}

/**
 * URL of the preview image of a PDF of the Media Library.
 *
 * @param int $attachment_id Attachment.
 * @return string URL, or an empty string without a preview.
 */
function ctbd_pdf_preview_url( $attachment_id ) {
	if ( ! ctbd_has_pdf_preview( $attachment_id ) ) {
		return '';
	}
	// Medium, as in the list of badge designs.
	return (string) wp_get_attachment_image_url( $attachment_id, 'medium' );
}

/**
 * Gives a PDF its preview image and its sizes, unless it already has them or
 * the site turned off the previews of PDF files.
 *
 * @param int    $attachment_id PDF of the Media Library.
 * @param string $image         Path of a JPG with its first page.
 * @return bool|WP_Error Whether the PDF has a preview now.
 */
function ctbd_add_pdf_preview( $attachment_id, $image ) {
	if ( ctbd_has_pdf_preview( $attachment_id ) ) {
		return true;
	}
	$file = get_attached_file( $attachment_id );
	if ( 'application/pdf' !== get_post_mime_type( $attachment_id ) || ! $file || ! is_file( $file ) ) {
		return new WP_Error( 'ctbd_not_a_pdf', __( 'This is not a PDF file of the Media Library.', 'event-badge-designer' ), array( 'status' => 400 ) );
	}

	$metadata = wp_get_attachment_metadata( $attachment_id, true );
	$metadata = is_array( $metadata ) ? $metadata : array();

	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter: a site may have turned off these previews.
	$names = apply_filters( 'fallback_intermediate_image_sizes', array( 'thumbnail', 'medium', 'large' ), $metadata );
	$sizes = array_intersect_key( wp_get_registered_image_subsizes(), array_flip( $names ) );
	if ( ! $sizes ) {
		return false;
	}
	// Like WordPress, the whole page in the thumbnail, not a square of it.
	if ( isset( $sizes['thumbnail'] ) ) {
		$sizes['thumbnail']['crop'] = false;
	}

	// The image is saved again, never stored as it came.
	$editor = wp_get_image_editor( $image );
	if ( is_wp_error( $editor ) ) {
		return $editor;
	}
	$folder  = dirname( $file ) . '/';
	$preview = $folder . wp_unique_filename( $folder, wp_basename( $file, '.' . pathinfo( $file, PATHINFO_EXTENSION ) ) . '-pdf.jpg' );
	$full    = $editor->save( $preview, 'image/jpeg' );
	if ( is_wp_error( $full ) ) {
		return $full;
	}

	$editor = wp_get_image_editor( $full['path'] );
	unset( $full['path'] );
	$metadata['sizes'] = array( 'full' => $full );
	if ( ! is_wp_error( $editor ) ) {
		$metadata['sizes'] += $editor->multi_resize( $sizes );
	}
	wp_update_attachment_metadata( $attachment_id, $metadata );
	return true;
}

/**
 * Registers POST /wp-json/ctbd/v1/pdf-preview/<id>, with a JPG as its body.
 */
function ctbd_register_pdf_preview_route() {
	register_rest_route(
		'ctbd/v1',
		'/pdf-preview/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'ctbd_rest_add_pdf_preview',
			'permission_callback' => 'ctbd_can_add_pdf_preview',
			'args'                => array(
				'id' => array(
					'type'     => 'integer',
					'required' => true,
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'ctbd_register_pdf_preview_route' );

/**
 * REST permission: who can edit badges, upload files and edit this one.
 *
 * @param WP_REST_Request $request Request with the id of the PDF.
 * @return bool Whether the user can.
 */
function ctbd_can_add_pdf_preview( $request ) {
	return ctbd_can_edit_badges() && current_user_can( 'upload_files' ) && current_user_can( 'edit_post', (int) $request['id'] );
}

/**
 * REST callback: stores the preview the editor drew.
 *
 * @param WP_REST_Request $request Request whose body is a JPG.
 * @return WP_REST_Response|WP_Error {preview: URL, empty without one}.
 */
function ctbd_rest_add_pdf_preview( $request ) {
	$body = $request->get_body();
	if ( '' === $body || strlen( $body ) > 5 * MB_IN_BYTES ) {
		return new WP_Error( 'ctbd_invalid_preview', __( 'The preview image is not valid.', 'event-badge-designer' ), array( 'status' => 400 ) );
	}

	// A temporary file, with a name of its own for each request.
	$folder = get_temp_dir();
	$image  = $folder . wp_unique_filename( $folder, 'ctbd-pdf-preview-' . wp_generate_password( 12, false ) . '.jpg' );
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Outside the uploads folder, and deleted below.
	if ( false === file_put_contents( $image, $body ) ) {
		return new WP_Error( 'ctbd_invalid_preview', __( 'The preview image could not be saved.', 'event-badge-designer' ), array( 'status' => 500 ) );
	}

	$info = wp_getimagesize( $image );
	if ( ! $info || 'image/jpeg' !== $info['mime'] ) {
		$result = new WP_Error( 'ctbd_invalid_preview', __( 'The preview image is not valid.', 'event-badge-designer' ), array( 'status' => 400 ) );
	} else {
		$result = ctbd_add_pdf_preview( (int) $request['id'], $image );
	}
	wp_delete_file( $image );

	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return rest_ensure_response( array( 'preview' => ctbd_pdf_preview_url( (int) $request['id'] ) ) );
}

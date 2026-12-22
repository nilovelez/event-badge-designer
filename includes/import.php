<?php
/**
 * Badge designs moved to another site with Tools › Export and the WordPress
 * importer.
 *
 * A badge design points to files of the Media Library by attachment ID: the
 * background, the Gravatar images and the CSV file with the attendees. On
 * another site, that ID may not exist or be another file. So the export
 * carries a fingerprint of each file, and an imported badge design only keeps
 * the files that are the same; the editor asks for the others again (decided
 * by Nilo, milestone 18).
 *
 * @package Event_Badge_Designer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post meta key of the fingerprints, written when the site is exported.
 */
const CTBD_FILES_META = '_ctbd_files';

/**
 * Post meta key of the fingerprints of a badge design that was just imported
 * and is not checked yet.
 */
const CTBD_IMPORTED_FILES_META = '_ctbd_imported_files';

/**
 * Fingerprint of a file of the Media Library.
 *
 * @param int $attachment_id Attachment.
 * @return string Hash of the file's contents, or '' if there is no file.
 */
function ctbd_file_fingerprint( $attachment_id ) {
	if ( 'attachment' !== get_post_type( $attachment_id ) ) {
		return '';
	}
	$path = get_attached_file( $attachment_id );
	if ( ! $path || ! is_file( $path ) ) {
		return '';
	}
	return (string) hash_file( 'sha256', $path );
}

/**
 * The attachments a badge design uses.
 *
 * @param int $post_id Badge design.
 * @return int[] Attachment IDs.
 */
function ctbd_badge_attachments( $post_id ) {
	$design = get_post_meta( $post_id, CTBD_DESIGN_META, true );
	$source = get_post_meta( $post_id, CTBD_SOURCE_META, true );
	$ids    = array(
		absint( $design['background']['id'] ?? 0 ),
		absint( $source['csv'] ?? 0 ),
		absint( get_post_meta( $post_id, CTBD_PENDING_BACKGROUND_META, true ) ),
	);
	foreach ( (array) ( $design['elements'] ?? array() ) as $element ) {
		$ids[] = absint( $element['fallbackImage'] ?? 0 );
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * Stores the fingerprints of every badge design's files right before an
 * export, so they travel with it.
 */
function ctbd_store_fingerprints() {
	$badges = get_posts(
		array(
			'post_type'      => CTBD_BADGE_POST_TYPE,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $badges as $post_id ) {
		$files = array();
		foreach ( ctbd_badge_attachments( $post_id ) as $attachment_id ) {
			$files[ $attachment_id ] = ctbd_file_fingerprint( $attachment_id );
		}
		update_post_meta( $post_id, CTBD_FILES_META, $files );
	}
}
add_action( 'export_wp', 'ctbd_store_fingerprints' );

/**
 * Marks a badge design being imported, to check its files once the import is
 * over: the importer may still have to bring them.
 *
 * @param array $postmeta Post meta in the import file, as {key, value} pairs.
 * @param int   $post_id  Imported post.
 * @return array Post meta to import.
 */
function ctbd_mark_imported_badge( $postmeta, $post_id ) {
	if ( CTBD_BADGE_POST_TYPE !== get_post_type( $post_id ) ) {
		return $postmeta;
	}

	// Without fingerprints (an export made some other way), no file is trusted.
	$files = array(
		'key'   => CTBD_IMPORTED_FILES_META,
		'value' => maybe_serialize( array() ),
	);
	$kept  = array();
	foreach ( (array) $postmeta as $meta ) {
		if ( CTBD_FILES_META === $meta['key'] ) {
			$files['value'] = $meta['value'];
		} else {
			$kept[] = $meta;
		}
	}
	$kept[] = $files;
	return $kept;
}
add_filter( 'wp_import_post_meta', 'ctbd_mark_imported_badge', 10, 2 );

/**
 * Checks the files of an imported badge design, the first time it is used:
 * those that are not the same file on this site are taken out.
 *
 * @param int $post_id Badge design.
 */
function ctbd_check_imported_badge( $post_id ) {
	if ( ! metadata_exists( 'post', $post_id, CTBD_IMPORTED_FILES_META ) ) {
		return;
	}
	$files = get_post_meta( $post_id, CTBD_IMPORTED_FILES_META, true );
	$files = is_array( $files ) ? $files : array();

	$missing = array();
	foreach ( ctbd_badge_attachments( $post_id ) as $attachment_id ) {
		$fingerprint = $files[ $attachment_id ] ?? '';
		if ( '' === $fingerprint || ctbd_file_fingerprint( $attachment_id ) !== $fingerprint ) {
			$missing[] = $attachment_id;
		}
	}

	$design = get_post_meta( $post_id, CTBD_DESIGN_META, true );
	if ( $missing && is_array( $design ) ) {
		update_post_meta( $post_id, CTBD_DESIGN_META, ctbd_design_without_files( $design, $missing ) );
	}
	$source = get_post_meta( $post_id, CTBD_SOURCE_META, true );
	if ( is_array( $source ) && in_array( absint( $source['csv'] ?? 0 ), $missing, true ) ) {
		// The columns stay: a new file with the same names keeps their use.
		$source['csv'] = 0;
		update_post_meta( $post_id, CTBD_SOURCE_META, $source );
	}
	if ( in_array( absint( get_post_meta( $post_id, CTBD_PENDING_BACKGROUND_META, true ) ), $missing, true ) ) {
		delete_post_meta( $post_id, CTBD_PENDING_BACKGROUND_META );
	}

	delete_post_meta( $post_id, CTBD_IMPORTED_FILES_META );
}

/**
 * Takes files out of a design: without its background, the editor asks for
 * one; without its image, a Gravatar box prints nothing for attendees with no
 * Gravatar.
 *
 * @param array $design  Design.
 * @param int[] $missing Attachment IDs to take out.
 * @return array Design.
 */
function ctbd_design_without_files( $design, $missing ) {
	if ( in_array( absint( $design['background']['id'] ?? 0 ), $missing, true ) ) {
		$design['background'] = null;
	}
	foreach ( (array) ( $design['elements'] ?? array() ) as $index => $element ) {
		if ( in_array( absint( $element['fallbackImage'] ?? 0 ), $missing, true ) ) {
			$design['elements'][ $index ]['fallbackImage'] = 0;
			if ( 'image' === ( $element['fallback'] ?? '' ) ) {
				$design['elements'][ $index ]['fallback'] = '404';
			}
		}
	}
	return $design;
}

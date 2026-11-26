<?php
/**
 * Removes the plugin's data when it is uninstalled: the badge designs.
 *
 * The backgrounds and the images they use stay in the Media Library: they
 * belong to the site, not to the plugin.
 *
 * @package CampTix_Badge_Designer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// The badge design posts, with their designs (post meta), in any status.
$ctbd_badges = get_posts(
	array(
		'post_type'   => 'ctbd_badge',
		'post_status' => 'any,trash,auto-draft',
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);
foreach ( $ctbd_badges as $ctbd_badge ) {
	wp_delete_post( $ctbd_badge, true );
}

// Before milestone 14 the design was an option.
delete_option( 'ctbd_design' );

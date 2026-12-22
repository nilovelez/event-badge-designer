<?php
/**
 * Removes the plugin's settings when it is uninstalled.
 *
 * The badge designs are posts and stay, like any other content of the site
 * (decided by Nilo, milestone 14), and so do the backgrounds and images in
 * the Media Library.
 *
 * @package Event_Badge_Designer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Before milestone 14 the design was an option.
delete_option( 'ctbd_design' );

// Which attachment is the default background. The attachment itself stays,
// like the rest of the Media Library: badge designs may use it.
delete_option( 'ctbd_default_background' );
delete_option( 'ctbd_default_background_camptix' );

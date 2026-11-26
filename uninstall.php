<?php
/**
 * Removes the plugin's settings when it is uninstalled.
 *
 * The badge designs are posts and stay, like any other content of the site
 * (decided by Nilo, milestone 14), and so do the backgrounds and images in
 * the Media Library.
 *
 * @package CampTix_Badge_Designer
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Before milestone 14 the design was an option.
delete_option( 'ctbd_design' );

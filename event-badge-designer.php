<?php
/**
 * Plugin Name:       Event Badge Designer
 * Description:       Design printed badges for your event's attendees, from CampTix or a CSV file, and get a print-ready PDF generated in the browser.
 * Version:           1.0.0
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            Nilo Vélez
 * Author URI:        https://profiles.wordpress.org/nilovelez/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       event-badge-designer
 *
 * @package Event_Badge_Designer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CTBD_VERSION', '1.0.0' );
define( 'CTBD_PLUGIN_FILE', __FILE__ );
define( 'CTBD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CTBD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CTBD_PLUGIN_DIR . 'includes/camptix.php';
require_once CTBD_PLUGIN_DIR . 'includes/attendees.php';
require_once CTBD_PLUGIN_DIR . 'includes/csv.php';
require_once CTBD_PLUGIN_DIR . 'includes/design.php';
require_once CTBD_PLUGIN_DIR . 'includes/pdf-preview.php';
require_once CTBD_PLUGIN_DIR . 'includes/default-design.php';
require_once CTBD_PLUGIN_DIR . 'includes/badges.php';
require_once CTBD_PLUGIN_DIR . 'includes/source.php';
require_once CTBD_PLUGIN_DIR . 'includes/import.php';
require_once CTBD_PLUGIN_DIR . 'includes/fonts.php';

if ( is_admin() ) {
	require_once CTBD_PLUGIN_DIR . 'includes/admin.php';
}

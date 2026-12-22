<?php
/**
 * Admin pages: the badge editor of one badge design, and the new badge
 * page. The list of badge designs is the post type's own list
 * (includes/badges.php).
 *
 * @package Event_Badge_Designer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Smallest window the editor works in, in CSS pixels. Keep in step with
 * $min-width and $min-height in src/editor/editor.scss.
 */
const CTBD_EDITOR_MIN_WIDTH  = 960;
const CTBD_EDITOR_MIN_HEIGHT = 560;

/**
 * Menu the badge designs live in: Tickets with CampTix, next to its other
 * tools, and Badges in the main menu otherwise.
 *
 * @return string Parent menu slug.
 */
function ctbd_menu_parent() {
	if ( ctbd_camptix_is_active() ) {
		return 'edit.php?post_type=tix_ticket';
	}
	return 'edit.php?post_type=' . CTBD_BADGE_POST_TYPE;
}

/**
 * Registers the editor, the new badge page and the Data source page. None has its own menu
 * item: the list of badge designs opens them.
 */
function ctbd_register_admin_page() {
	// Registered in the menu of the badge designs, so WordPress opens that
	// menu on these pages; ctbd_hide_admin_pages() takes the items out
	// before the menu prints.
	$parent = ctbd_menu_parent();

	$GLOBALS['ctbd_admin_hook']     = add_submenu_page(
		$parent,
		__( 'Badge editor', 'event-badge-designer' ),
		__( 'Badge editor', 'event-badge-designer' ),
		'manage_options',
		'ctbd-badge',
		'ctbd_render_editor_page'
	);
	$GLOBALS['ctbd_new_badge_hook'] = add_submenu_page(
		$parent,
		__( 'Add new badge design', 'event-badge-designer' ),
		__( 'Add new design', 'event-badge-designer' ),
		'manage_options',
		'ctbd-new-badge',
		'ctbd_render_wizard_page'
	);

	$GLOBALS['ctbd_source_hook'] = add_submenu_page(
		$parent,
		__( 'Data source', 'event-badge-designer' ),
		__( 'Data source', 'event-badge-designer' ),
		'manage_options',
		'ctbd-data-source',
		'ctbd_render_wizard_page'
	);

	add_action( 'load-' . $GLOBALS['ctbd_admin_hook'], 'ctbd_load_editor_page' );
	add_action( 'load-' . $GLOBALS['ctbd_source_hook'], 'ctbd_load_editor_page' );
	add_action( 'load-' . $GLOBALS['ctbd_new_badge_hook'], 'ctbd_load_new_badge_page' );
}
add_action( 'admin_menu', 'ctbd_register_admin_page' );

/**
 * Takes the editor and the new badge page out of the menu. Done after
 * WordPress has checked access to the page, which needs them in the menu,
 * and before the menu prints.
 */
function ctbd_hide_admin_pages() {
	remove_submenu_page( ctbd_menu_parent(), 'ctbd-badge' );
	remove_submenu_page( ctbd_menu_parent(), 'ctbd-new-badge' );
	remove_submenu_page( ctbd_menu_parent(), 'ctbd-data-source' );
}
add_action( 'admin_head', 'ctbd_hide_admin_pages' );

/**
 * Keeps the list of badge designs highlighted in the menu while the editor
 * or the new badge page is open.
 *
 * @param string|null $submenu_file Highlighted submenu item.
 * @return string|null Submenu item.
 */
function ctbd_highlight_submenu( $submenu_file ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which page is open.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	if ( 'ctbd-badge' === $page || 'ctbd-data-source' === $page ) {
		return 'edit.php?post_type=' . CTBD_BADGE_POST_TYPE;
	}
	if ( 'ctbd-new-badge' === $page ) {
		// Without CampTix, the menu has its own Add new design item.
		return ctbd_camptix_is_active() ? 'edit.php?post_type=' . CTBD_BADGE_POST_TYPE : 'post-new.php?post_type=' . CTBD_BADGE_POST_TYPE;
	}
	return $submenu_file;
}
add_filter( 'submenu_file', 'ctbd_highlight_submenu' );

/**
 * The open badge design, from the URL of the editor.
 *
 * @return int Badge design, or 0.
 */
function ctbd_current_badge() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which badge design is open.
	$post_id = isset( $_GET['badge'] ) ? absint( $_GET['badge'] ) : 0;
	return ctbd_is_badge( $post_id ) ? $post_id : 0;
}

/**
 * Before the editor page prints: stops when the badge design does not exist,
 * and names the page after it.
 */
function ctbd_load_editor_page() {
	$post_id = ctbd_current_badge();
	if ( ! $post_id || 'trash' === get_post_status( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die(
			wp_kses_post(
				sprintf(
					/* translators: %s: URL of the list of badge designs. */
					__( 'This badge design does not exist, or is in the Trash. <a href="%s">Go to the badge designs</a>.', 'event-badge-designer' ),
					esc_url( ctbd_badges_list_url() )
				)
			),
			'',
			array( 'response' => 404 )
		);
	}

	// The page has no menu item to take its title from.
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The admin header prints this title.
	$GLOBALS['title'] = ctbd_is_source_page() ? sprintf(
		/* translators: %s: badge design name. */
		__( 'Data source: %s', 'event-badge-designer' ),
		get_the_title( $post_id )
	) : get_the_title( $post_id );
}

/**
 * Before the new badge page prints: its title.
 */
function ctbd_load_new_badge_page() {
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The admin header prints this title.
	$GLOBALS['title'] = __( 'Add new badge design', 'event-badge-designer' );
}

/**
 * Whether the Data source page is open.
 *
 * @return bool Whether it is.
 */
function ctbd_is_source_page() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which page is open.
	return isset( $_GET['page'] ) && 'ctbd-data-source' === $_GET['page'];
}

/**
 * The new badge wizard and the Data source page: a container the wizard
 * script (src/wizard/) renders into.
 */
function ctbd_render_wizard_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	echo '<div class="wrap">';
	if ( ctbd_is_source_page() ) {
		echo '<h1>' . esc_html( $GLOBALS['title'] ) . '</h1>';
	} else {
		echo '<h1>' . esc_html__( 'Add new badge design', 'event-badge-designer' ) . '</h1>';
	}
	if ( ! file_exists( CTBD_PLUGIN_DIR . 'build/wizard.asset.php' ) ) {
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'The JavaScript build is missing. Run "npm install" and "npm run build" in the plugin folder.', 'event-badge-designer' );
		echo '</p></div></div>';
		return;
	}
	echo '<div id="ctbd-wizard"><span class="spinner is-active" style="float: none; margin: 16px 0;"></span></div>';
	echo '</div>';
}
/**
 * Moves Tickets > Badge Designer right after CampTix's Setup, so it sits
 * between Setup and the other badge tools (Profile Badges on WordCamp.org).
 * Runs after every plugin has added its items. Without Setup in the menu
 * nothing moves.
 */
function ctbd_move_submenu_item() {
	global $submenu;

	$parent = 'edit.php?post_type=tix_ticket';
	if ( empty( $submenu[ $parent ] ) || ! is_array( $submenu[ $parent ] ) ) {
		return;
	}

	$ours  = null;
	$items = array();
	foreach ( $submenu[ $parent ] as $item ) {
		if ( isset( $item[2] ) && 'edit.php?post_type=' . CTBD_BADGE_POST_TYPE === $item[2] ) {
			$ours = $item;
		} else {
			$items[] = $item;
		}
	}
	if ( null === $ours ) {
		return;
	}

	$sorted = array();
	$placed = false;
	foreach ( $items as $item ) {
		$sorted[] = $item;
		if ( isset( $item[2] ) && 'camptix_options' === $item[2] ) {
			$sorted[] = $ours;
			$placed   = true;
		}
	}
	if ( ! $placed ) {
		return;
	}

	// The keys set the order WordPress prints the items in.
	// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Reordering the menu is the point.
	$submenu[ $parent ] = $sorted;
}
add_action( 'admin_menu', 'ctbd_move_submenu_item', PHP_INT_MAX );

/**
 * Whether an admin page is the editor.
 *
 * @param string $hook_suffix The admin page.
 * @return bool Whether it is the editor.
 */
function ctbd_is_editor_page( $hook_suffix ) {
	return ! empty( $GLOBALS['ctbd_admin_hook'] ) && $hook_suffix === $GLOBALS['ctbd_admin_hook'];
}

/**
 * Prints the container the editor renders into.
 */
function ctbd_render_editor_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	echo '<h1 class="screen-reader-text">' . esc_html( get_the_title( ctbd_current_badge() ) ) . '</h1>';
	if ( ! file_exists( CTBD_PLUGIN_DIR . 'build/editor.asset.php' ) ) {
		echo '<div class="wrap"><div class="notice notice-error"><p>';
		echo esc_html__( 'The JavaScript build is missing. Run "npm install" and "npm run build" in the plugin folder.', 'event-badge-designer' );
		echo '</p></div></div>';
		return;
	}
	// Shown while the editor script downloads, which can take a few seconds
	// on a slow connection. The editor replaces it with the same bar.
	echo '<div id="ctbd-editor" class="ctbd-editor">';
	echo '<div class="ctbd-editor__loading"><div class="ctbd-loading" role="status">';
	echo '<p>' . esc_html__( 'Loading the badge editor…', 'event-badge-designer' ) . '</p>';
	echo '<div class="ctbd-loading__bar"><div class="ctbd-loading__fill"></div></div>';
	echo '</div></div>';
	echo '</div>';

	// Shown instead of the editor on small screens, by editor.css.
	echo '<div class="ctbd-small-screen"><div class="ctbd-small-screen__box">';
	echo '<h2>' . esc_html__( 'Your screen is too small for the badge editor', 'event-badge-designer' ) . '</h2>';
	echo '<p>' . esc_html(
		sprintf(
			/* translators: 1: minimum width, 2: minimum height, in pixels. */
			__( 'The badge editor needs a window of at least %1$d × %2$d pixels, to show the badge and its settings side by side. Open this page on a computer, or make the window bigger.', 'event-badge-designer' ),
			CTBD_EDITOR_MIN_WIDTH,
			CTBD_EDITOR_MIN_HEIGHT
		)
	) . '</p>';
	echo '</div></div>';
}

/**
 * Adds a body class to the editor page, used by its CSS to fill the
 * space below the admin bar.
 *
 * @param string $classes Space-separated classes.
 * @return string Classes.
 */
function ctbd_admin_body_class( $classes ) {
	$screen = get_current_screen();
	if ( $screen && ctbd_is_editor_page( $screen->id ) ) {
		$classes .= ' ctbd-editor-page';
	}
	return $classes;
}
add_filter( 'admin_body_class', 'ctbd_admin_body_class' );

/**
 * Loads the editor script, its CSS and its settings, on the editor only.
 *
 * @param string $hook_suffix The current admin page.
 */
function ctbd_enqueue_admin_assets( $hook_suffix ) {
	$asset_file = CTBD_PLUGIN_DIR . 'build/editor.asset.php';
	if ( ! ctbd_is_editor_page( $hook_suffix ) || ! file_exists( $asset_file ) ) {
		return;
	}
	$asset = require $asset_file;

	// The Media Library modal, to pick the background and images.
	wp_enqueue_media();
	// fontkit shapes Indic scripts with generator code compiled for
	// regenerator-runtime, which it expects as a global; WordPress ships it
	// but loads it only when a script asks. Without it, a Devanagari font
	// stops the editor (milestone 13).
	$dependencies = array_merge( $asset['dependencies'], array( 'regenerator-runtime' ) );
	wp_enqueue_script( 'ctbd-editor', CTBD_PLUGIN_URL . 'build/editor.js', $dependencies, $asset['version'], true );
	// The editor's strings, translated on translate.wordpress.org like the PHP ones.
	wp_set_script_translations( 'ctbd-editor', 'event-badge-designer' );
	wp_enqueue_style( 'ctbd-editor', CTBD_PLUGIN_URL . 'build/editor.css', array( 'wp-components' ), $asset['version'] );

	$settings = array(
		// The badge design being edited.
		'badge'        => ctbd_current_badge(),
		'pdfWorkerUrl' => CTBD_PLUGIN_URL . 'build/pdf.worker.min.js',
		'documentIcon' => CTBD_PLUGIN_URL . 'images/document.svg',
		'fontFamilies' => ctbd_get_fonts(),
		'palette'      => ctbd_get_palette(),
		// Where to install fonts, or empty when the Font Library is off.
		'fontLibrary'  => ctbd_font_library_url(),
	);
	wp_add_inline_script( 'ctbd-editor', 'window.ctbdSettings = ' . wp_json_encode( $settings ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'ctbd_enqueue_admin_assets' );

/**
 * Loads the wizard script, its CSS and its settings, on the new badge page
 * and the Data source page.
 *
 * @param string $hook_suffix The current admin page.
 */
function ctbd_enqueue_wizard_assets( $hook_suffix ) {
	$pages      = array( $GLOBALS['ctbd_new_badge_hook'] ?? '', $GLOBALS['ctbd_source_hook'] ?? '' );
	$asset_file = CTBD_PLUGIN_DIR . 'build/wizard.asset.php';
	if ( ! in_array( $hook_suffix, $pages, true ) || '' === $hook_suffix || ! file_exists( $asset_file ) ) {
		return;
	}
	$asset = require $asset_file;

	// The Media Library modal, to pick the background.
	wp_enqueue_media();
	wp_enqueue_script( 'ctbd-wizard', CTBD_PLUGIN_URL . 'build/wizard.js', $asset['dependencies'], $asset['version'], true );
	wp_set_script_translations( 'ctbd-wizard', 'event-badge-designer' );
	wp_enqueue_style( 'ctbd-wizard', CTBD_PLUGIN_URL . 'build/wizard.css', array( 'wp-components' ), $asset['version'] );

	$settings = array(
		'mode'      => ctbd_is_source_page() ? 'source' : 'new',
		'badge'     => ctbd_current_badge(),
		'listUrl'   => ctbd_badges_list_url(),
		// Without CampTix, the attendees come from a CSV file, with a sample.
		'camptix'   => ctbd_camptix_is_active(),
		'sampleUrl' => CTBD_PLUGIN_URL . 'sample-data/attendees-sample.csv',
	);
	wp_add_inline_script( 'ctbd-wizard', 'window.ctbdWizard = ' . wp_json_encode( $settings ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'ctbd_enqueue_wizard_assets' );

<?php
/**
 * Badge designs: one post of the ctbd_badge type each, listed in a normal
 * WordPress list table. The design itself is stored as post meta
 * (includes/design.php) and edited in the badge editor (includes/admin.php).
 *
 * @package Event_Badge_Designer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post type of the badge designs.
 */
const CTBD_BADGE_POST_TYPE = 'ctbd_badge';

/**
 * Registers the badge design post type. It has no block editor: the list
 * opens the badge editor instead. Only administrators can see or change
 * badge designs, as before (manage_options).
 */
function ctbd_register_badge_post_type() {
	$labels = array(
		// The name WordPress shows for the post type, as in Tools › Export,
		// and the list's title (decided by Nilo). The menu keeps its own names.
		'name'               => __( 'Badge Designs', 'event-badge-designer' ),
		'singular_name'      => __( 'Badge Design', 'event-badge-designer' ),
		'menu_name'          => __( 'Badge Designer', 'event-badge-designer' ),
		'all_items'          => ctbd_camptix_is_active() ? __( 'Badge Designer', 'event-badge-designer' ) : __( 'All badge designs', 'event-badge-designer' ),
		'add_new'            => __( 'Add new design', 'event-badge-designer' ),
		// WordPress uses it for the menu item and the button next to the title.
		'add_new_item'       => __( 'Add new design', 'event-badge-designer' ),
		'edit_item'          => __( 'Edit badge design', 'event-badge-designer' ),
		'search_items'       => __( 'Search badge designs', 'event-badge-designer' ),
		'not_found'          => __( 'No badge designs found.', 'event-badge-designer' ),
		'not_found_in_trash' => __( 'No badge designs found in the Trash.', 'event-badge-designer' ),
	);

	$capabilities = array();
	foreach ( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'publish_posts', 'read_private_posts', 'create_posts' ) as $cap ) {
		$capabilities[ $cap ] = 'manage_options';
	}

	register_post_type(
		CTBD_BADGE_POST_TYPE,
		array(
			'labels'           => $labels,
			'public'           => false,
			'show_ui'          => true,
			// With CampTix, under Tickets; without it, Badges in the main menu.
			'show_in_menu'     => ctbd_camptix_is_active() ? 'edit.php?post_type=tix_ticket' : true,
			'show_in_rest'     => false,
			'menu_icon'        => 'dashicons-id-alt',
			'supports'         => array( 'title' ),
			'capabilities'     => $capabilities,
			'map_meta_cap'     => false,
			'rewrite'          => false,
			'query_var'        => false,
			'delete_with_user' => false,
		)
	);
}
// After CampTix registers its post types, which tells whether it is active.
add_action( 'init', 'ctbd_register_badge_post_type', 20 );

/**
 * Whether a post is a badge design.
 *
 * @param int $post_id Post ID.
 * @return bool Whether it is.
 */
function ctbd_is_badge( $post_id ) {
	return $post_id > 0 && CTBD_BADGE_POST_TYPE === get_post_type( $post_id );
}

/**
 * URL of the list of badge designs.
 *
 * @return string URL.
 */
function ctbd_badges_list_url() {
	return admin_url( 'edit.php?post_type=' . CTBD_BADGE_POST_TYPE );
}

/**
 * URL of the new badge page.
 *
 * @return string URL.
 */
function ctbd_new_badge_url() {
	return add_query_arg( 'page', 'ctbd-new-badge', admin_url( 'admin.php' ) );
}

/**
 * URL of the Data source page of a badge design.
 *
 * @param int $post_id Badge design.
 * @return string URL.
 */
function ctbd_badge_source_url( $post_id ) {
	return add_query_arg(
		array(
			'page'  => 'ctbd-data-source',
			'badge' => (int) $post_id,
		),
		admin_url( 'admin.php' )
	);
}

/**
 * URL of the editor of a badge design.
 *
 * @param int $post_id Badge design.
 * @return string URL.
 */
function ctbd_badge_editor_url( $post_id ) {
	return add_query_arg(
		array(
			'page'  => 'ctbd-badge',
			'badge' => (int) $post_id,
		),
		admin_url( 'admin.php' )
	);
}

/**
 * Creates a badge design with the default design.
 *
 * @param string     $name   Name shown in the list.
 * @param array|null $design Design to start from, or null for the default one.
 * @return int|WP_Error The new post ID.
 */
function ctbd_create_badge( $name, $design = null ) {
	$name = trim( $name );
	if ( '' === $name ) {
		$name = __( 'Badge design', 'event-badge-designer' );
	}

	$post_id = wp_insert_post(
		array(
			'post_type'   => CTBD_BADGE_POST_TYPE,
			'post_status' => 'publish',
			'post_title'  => $name,
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	update_post_meta( $post_id, CTBD_DESIGN_META, is_array( $design ) ? $design : ctbd_default_design() );
	return $post_id;
}

/*
 * The block editor screens of the post type are never used: adding a badge
 * goes to the new badge page, and editing one to the badge editor.
 */

/**
 * Sends post-new.php for badge designs to the new badge page.
 */
function ctbd_redirect_new_badge() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen was asked for.
	$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
	if ( CTBD_BADGE_POST_TYPE === $post_type ) {
		wp_safe_redirect( ctbd_new_badge_url() );
		exit;
	}
}
add_action( 'load-post-new.php', 'ctbd_redirect_new_badge' );

/**
 * Sends post.php for a badge design to its badge editor.
 */
function ctbd_redirect_edit_badge() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which post was asked for.
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen was asked for.
	$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
	if ( 'edit' === $action && ctbd_is_badge( $post_id ) ) {
		wp_safe_redirect( ctbd_badge_editor_url( $post_id ) );
		exit;
	}
}
add_action( 'load-post.php', 'ctbd_redirect_edit_badge' );

/**
 * Edit links of badge designs open the badge editor.
 *
 * @param string $link    Edit link.
 * @param int    $post_id Post ID.
 * @return string Link.
 */
function ctbd_badge_edit_link( $link, $post_id ) {
	if ( ctbd_is_badge( $post_id ) ) {
		return ctbd_badge_editor_url( $post_id );
	}
	return $link;
}
add_filter( 'get_edit_post_link', 'ctbd_badge_edit_link', 10, 2 );

/*
 * The list of badge designs.
 */

/**
 * Columns of the list: the background, the name and the last change.
 *
 * @param array $columns Columns.
 * @return array Columns.
 */
function ctbd_badge_columns( $columns ) {
	return array(
		'cb'              => $columns['cb'],
		'ctbd_background' => '<span class="screen-reader-text">' . esc_html__( 'Background', 'event-badge-designer' ) . '</span>',
		'title'           => __( 'Title', 'event-badge-designer' ),
		'ctbd_attendees'  => __( 'Attendees', 'event-badge-designer' ),
		'ctbd_count'      => __( 'Badges', 'event-badge-designer' ),
		'ctbd_modified'   => __( 'Last modified', 'event-badge-designer' ),
	);
}
add_filter( 'manage_' . CTBD_BADGE_POST_TYPE . '_posts_columns', 'ctbd_badge_columns' );

/**
 * The last modified column can sort the list.
 *
 * @param array $columns Sortable columns.
 * @return array Sortable columns.
 */
function ctbd_badge_sortable_columns( $columns ) {
	$columns['ctbd_modified'] = 'modified';
	return $columns;
}
add_filter( 'manage_edit-' . CTBD_BADGE_POST_TYPE . '_sortable_columns', 'ctbd_badge_sortable_columns' );

/**
 * Prints the background, attendees, badges and last modified columns.
 *
 * @param string $column  Column.
 * @param int    $post_id Badge design.
 */
function ctbd_badge_column( $column, $post_id ) {
	if ( 'ctbd_background' === $column ) {
		$design = ctbd_get_design( $post_id );
		$image  = '';
		if ( ! empty( $design['background']['id'] ) ) {
			// PNG and JPG backgrounds, and PDFs with a preview (pdf-preview.php).
			// Medium, because smaller sizes give the square thumbnail, already cropped.
			$image = wp_get_attachment_image( $design['background']['id'], 'medium', false, array( 'alt' => '' ) );
		}
		if ( $image ) {
			echo '<span class="ctbd-badge-thumb">' . wp_kses_post( $image ) . '</span>';
		} else {
			echo '<span class="ctbd-badge-thumb ctbd-badge-thumb--empty" aria-hidden="true">';
			if ( 'pdf' === ( $design['background']['type'] ?? '' ) ) {
				echo '<img src="' . esc_url( CTBD_PLUGIN_URL . 'images/document.svg' ) . '" alt="">';
			}
			echo '</span>';
		}
		return;
	}

	if ( 'ctbd_attendees' === $column || 'ctbd_count' === $column ) {
		// CampTix is read once for the whole list; each CSV file once too.
		$source  = ctbd_get_source( $post_id );
		$options = ctbd_source_options( $source );
		if ( is_wp_error( $options ) ) {
			echo '—';
			return;
		}
		if ( 'ctbd_attendees' === $column ) {
			echo esc_html( ctbd_source_summary( $source, $options ) );
			return;
		}
		$count = 0;
		foreach ( $options['matches'] as $match ) {
			$attendee = array(
				'ticket' => $match[0],
				'flags'  => $match[1],
			);
			if ( ctbd_attendee_in_source( $attendee, $source ) ) {
				++$count;
			}
		}
		echo esc_html( number_format_i18n( $count ) );
		return;
	}

	if ( 'ctbd_modified' === $column ) {
		echo esc_html(
			sprintf(
				/* translators: 1: date, 2: time. */
				__( '%1$s at %2$s', 'event-badge-designer' ),
				get_the_modified_date( __( 'Y/m/d', 'event-badge-designer' ), $post_id ),
				get_the_modified_time( __( 'g:i a', 'event-badge-designer' ), $post_id )
			)
		);
	}
}
add_action( 'manage_' . CTBD_BADGE_POST_TYPE . '_posts_custom_column', 'ctbd_badge_column', 10, 2 );

/**
 * Row actions: Edit design, Data source, Duplicate and Trash (approved
 * mockup, milestone 14). In the Trash, WordPress's Restore and Delete
 * Permanently stay.
 *
 * @param array   $actions Actions.
 * @param WP_Post $post    Badge design.
 * @return array Actions.
 */
function ctbd_badge_row_actions( $actions, $post ) {
	if ( CTBD_BADGE_POST_TYPE !== $post->post_type || 'trash' === $post->post_status ) {
		return $actions;
	}

	$title = _draft_or_post_title( $post );
	$row   = array();

	$row['edit'] = sprintf(
		'<a href="%1$s" aria-label="%2$s">%3$s</a>',
		esc_url( ctbd_badge_editor_url( $post->ID ) ),
		/* translators: %s: badge design name. */
		esc_attr( sprintf( __( 'Edit the design of “%s”', 'event-badge-designer' ), $title ) ),
		esc_html__( 'Edit design', 'event-badge-designer' )
	);

	$row['ctbd_source'] = sprintf(
		'<a href="%1$s" aria-label="%2$s">%3$s</a>',
		esc_url( ctbd_badge_source_url( $post->ID ) ),
		/* translators: %s: badge design name. */
		esc_attr( sprintf( __( 'Change the name and attendees of “%s”', 'event-badge-designer' ), $title ) ),
		esc_html__( 'Data source', 'event-badge-designer' )
	);

	$row['ctbd_duplicate'] = sprintf(
		'<a href="%1$s" aria-label="%2$s">%3$s</a>',
		esc_url(
			wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'ctbd_duplicate_badge',
						'badge'  => $post->ID,
					),
					admin_url( 'admin-post.php' )
				),
				'ctbd_duplicate_badge_' . $post->ID
			)
		),
		/* translators: %s: badge design name. */
		esc_attr( sprintf( __( 'Duplicate “%s”', 'event-badge-designer' ), $title ) ),
		esc_html__( 'Duplicate', 'event-badge-designer' )
	);

	if ( isset( $actions['trash'] ) ) {
		$row['trash'] = $actions['trash'];
	}
	return $row;
}
add_filter( 'post_row_actions', 'ctbd_badge_row_actions', 10, 2 );

/**
 * A badge design restored from the Trash is published again. WordPress
 * restores posts as drafts, and badge designs have no drafts.
 *
 * @param string $new_status Status WordPress restores it with.
 * @param int    $post_id    Post ID.
 * @return string Status.
 */
function ctbd_badge_untrash_status( $new_status, $post_id ) {
	return ctbd_is_badge( $post_id ) ? 'publish' : $new_status;
}
add_filter( 'wp_untrash_post_status', 'ctbd_badge_untrash_status', 10, 2 );

/**
 * No bulk Edit: a badge design has nothing to edit in bulk.
 *
 * @param array $actions Bulk actions.
 * @return array Bulk actions.
 */
function ctbd_badge_bulk_actions( $actions ) {
	unset( $actions['edit'] );
	return $actions;
}
add_filter( 'bulk_actions-edit-' . CTBD_BADGE_POST_TYPE, 'ctbd_badge_bulk_actions' );

/**
 * Only All and Trash above the list: every badge design is published.
 *
 * @param array $views Views.
 * @return array Views.
 */
function ctbd_badge_views( $views ) {
	unset( $views['publish'], $views['mine'] );
	return $views;
}
add_filter( 'views_edit-' . CTBD_BADGE_POST_TYPE, 'ctbd_badge_views' );

/**
 * Whether the site has no badge designs at all, not even in the Trash.
 *
 * @return bool Whether it has none.
 */
function ctbd_has_no_badges() {
	$counts = wp_count_posts( CTBD_BADGE_POST_TYPE );
	$total  = 0;
	foreach ( (array) $counts as $status => $count ) {
		if ( 'auto-draft' !== $status ) {
			$total += (int) $count;
		}
	}
	return 0 === $total;
}

/**
 * On the list of badge designs: its styles, the notice after duplicating,
 * and the empty state instead of an empty table.
 */
function ctbd_load_badge_list() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-' . CTBD_BADGE_POST_TYPE !== $screen->id ) {
		return;
	}

	add_action( 'admin_enqueue_scripts', 'ctbd_enqueue_badge_list_styles' );
	add_action( 'admin_notices', 'ctbd_badge_list_notices' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which view is shown.
	$in_trash = isset( $_GET['post_status'] ) && 'trash' === $_GET['post_status'];
	if ( ! $in_trash && ctbd_has_no_badges() ) {
		add_filter( 'admin_body_class', 'ctbd_badge_list_empty_class' );
		add_action( 'all_admin_notices', 'ctbd_render_badge_list_empty' );
	}
}
add_action( 'load-edit.php', 'ctbd_load_badge_list' );

/**
 * Styles of the list: the background thumbnails, the action that does
 * nothing yet and the empty state.
 */
function ctbd_enqueue_badge_list_styles() {
	$css = '
		.column-ctbd_background { width: 64px; }
		.ctbd-badge-thumb { display: flex; align-items: center; justify-content: center; width: 44px; height: 60px; }
		.ctbd-badge-thumb img { box-sizing: border-box; width: auto; height: auto; max-width: 100%; max-height: 100%; border: 1px solid #c3c4c7; border-radius: 3px; }
		.ctbd-badge-thumb--empty { box-sizing: border-box; border: 1px solid #c3c4c7; border-radius: 3px; background: #f6f7f7; }
		.ctbd-badge-thumb--empty img { width: 24px; border: 0; border-radius: 0; }
		.ctbd-no-badges .wp-list-table, .ctbd-no-badges .tablenav, .ctbd-no-badges .subsubsub, .ctbd-no-badges .search-box { display: none; }
		.ctbd-empty { margin: 24px 0 0; padding: 56px 24px; background: #fff; border: 1px solid #c3c4c7; text-align: center; }
		.ctbd-empty svg { display: block; margin: 0 auto 8px; }
		.ctbd-empty h2 { margin: 8px 0; font-size: 20px; }
		.ctbd-empty p { max-width: 520px; margin: 0 auto 16px; font-size: 14px; color: #50575e; }
	';
	wp_register_style( 'ctbd-badge-list', false, array(), CTBD_VERSION );
	wp_enqueue_style( 'ctbd-badge-list' );
	wp_add_inline_style( 'ctbd-badge-list', $css );
}

/**
 * Body class of the list when there are no badge designs.
 *
 * @param string $classes Space-separated classes.
 * @return string Classes.
 */
function ctbd_badge_list_empty_class( $classes ) {
	return $classes . ' ctbd-no-badges';
}

/**
 * The empty state of the list. Printed as a notice so WordPress places it
 * under the page title, like the approved mockup.
 */
function ctbd_render_badge_list_empty() {
	echo '<div class="notice ctbd-empty" style="border-left-width: 1px;">';
	echo '<svg width="64" height="80" viewBox="0 0 64 80" fill="none" stroke="#8c8f94" stroke-width="2" aria-hidden="true"><rect x="4" y="12" width="56" height="64" rx="4"/><circle cx="32" cy="12" r="4"/><circle cx="32" cy="38" r="9"/><line x1="18" y1="58" x2="46" y2="58"/><line x1="22" y1="66" x2="42" y2="66"/></svg>';
	echo '<h2>' . esc_html__( 'No badge designs yet', 'event-badge-designer' ) . '</h2>';
	echo '<p>' . esc_html__( 'A badge design holds the background, the layout and the attendee list of your badges. One is usually enough: add more only if some attendees, such as volunteers or organizers, need a different badge.', 'event-badge-designer' ) . '</p>';
	echo '<a class="button button-primary" href="' . esc_url( ctbd_new_badge_url() ) . '">' . esc_html__( 'Add new design', 'event-badge-designer' ) . '</a>';
	echo '</div>';
}

/**
 * Notices after duplicating a badge design or saving its data source.
 */
function ctbd_badge_list_notices() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only shows a message.
	if ( ! empty( $_GET['ctbd_duplicated'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Badge design duplicated.', 'event-badge-designer' ) . '</p></div>';
	}
	if ( ! empty( $_GET['ctbd_saved'] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Data source saved.', 'event-badge-designer' ) . '</p></div>';
	}
	// phpcs:enable
}

/**
 * Duplicates a badge design, with its design, from the Duplicate action.
 */
function ctbd_handle_duplicate_badge() {
	$post_id = isset( $_GET['badge'] ) ? absint( $_GET['badge'] ) : 0;
	check_admin_referer( 'ctbd_duplicate_badge_' . $post_id );
	if ( ! ctbd_is_badge( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_die( esc_html__( 'You cannot duplicate this badge design.', 'event-badge-designer' ), '', array( 'response' => 403 ) );
	}

	$copy = ctbd_create_badge(
		/* translators: %s: badge design name. */
		sprintf( __( '%s (copy)', 'event-badge-designer' ), get_the_title( $post_id ) ),
		ctbd_get_design( $post_id )
	);
	if ( is_wp_error( $copy ) ) {
		wp_die( esc_html( $copy->get_error_message() ) );
	}
	update_post_meta( $copy, CTBD_SOURCE_META, ctbd_get_source( $post_id ) );

	wp_safe_redirect( add_query_arg( 'ctbd_duplicated', 1, ctbd_badges_list_url() ) );
	exit;
}
add_action( 'admin_post_ctbd_duplicate_badge', 'ctbd_handle_duplicate_badge' );

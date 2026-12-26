<?php
/**
 * Editor dashboard: large shortcuts to everyday jobs.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

function lucena_shortcuts(): array {
	$home = (int) get_option( 'page_on_front' );
	return array(
		array( 'Write a news article', 'post-new.php', 'publish_posts', 'dashicons-edit' ),
		array( 'Draft a news article', 'post-new.php', 'edit_posts', 'dashicons-edit' ),
		array( 'Post an announcement or pop-up', 'post-new.php?post_type=lucena_announcement', 'edit_lucena_announcements', 'dashicons-megaphone' ),
		array( 'Upload a public document', 'post-new.php?post_type=lucena_document', 'edit_lucena_documents', 'dashicons-media-document' ),
		array( 'Add an event', 'post-new.php?post_type=lucena_event', 'edit_lucena_events', 'dashicons-calendar-alt' ),
		array( 'Update officials', 'edit.php?post_type=lucena_official', 'edit_lucena_officials', 'dashicons-businessperson' ),
		array( 'Update offices', 'edit.php?post_type=lucena_office', 'edit_lucena_offices', 'dashicons-building' ),
		array( 'Edit the homepage', "post.php?post=$home&action=edit", 'edit_others_pages', 'dashicons-admin-home' ),
		array( 'Read website messages', 'edit.php?post_type=lucena_message', 'read_lucena_messages', 'dashicons-email' ),
		array( 'Change contact details', 'admin.php?page=lucena-settings', 'manage_lucena_settings', 'dashicons-phone' ),
	);
}

add_action( 'wp_dashboard_setup', static function () {
	foreach ( array( 'dashboard_primary' => 'side', 'dashboard_quick_press' => 'side', 'dashboard_right_now' => 'normal', 'dashboard_activity' => 'normal' ) as $box => $place ) {
		remove_meta_box( $box, 'dashboard', $place );
	}
	remove_action( 'welcome_panel', 'wp_welcome_panel' );
	wp_add_dashboard_widget( 'lucena_shortcuts', 'What would you like to do?', static function () {
		echo '<ul class="lucena-shortcuts">';
		$news = false;
		foreach ( lucena_shortcuts() as list( $label, $link, $cap, $icon ) ) {
			if ( ! current_user_can( $cap ) || ( $news && 'post-new.php' === $link ) ) {
				continue;
			}
			$news = $news || 'post-new.php' === $link;
			echo '<li><a href="' . esc_url( admin_url( $link ) ) . '"><span class="dashicons ' . esc_attr( $icon ) . '" aria-hidden="true"></span>' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul>';
	}, null, null, 'normal', 'high' );
	wp_add_dashboard_widget( 'lucena_drafts', 'Waiting to be published', static function () {
		$types  = array_filter( array_merge( array( 'post', 'page' ), array_map( static fn( $type ) => "lucena_$type", LUCENA_TYPES ) ), static fn( $type ) => current_user_can( get_post_type_object( $type )->cap->edit_posts ) );
		$drafts = get_posts( array( 'post_type' => $types, 'post_status' => array( 'draft', 'pending', 'future' ), 'posts_per_page' => 8, 'orderby' => 'modified', 'perm' => 'editable' ) );
		if ( ! $drafts ) {
			echo '<p>Nothing is waiting.</p>';
			return;
		}
		echo '<ul>';
		foreach ( $drafts as $draft ) {
			$link = get_edit_post_link( $draft );
			echo '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' : '<span>' ) . esc_html( get_the_title( $draft ) ?: '(no title)' ) . ( $link ? '</a>' : '</span>' ) . ', ' . esc_html( get_post_type_object( $draft->post_type )->labels->singular_name ) . ', ' . esc_html( get_post_status_object( $draft->post_status )->label ) . '</li>';
		}
		echo '</ul>';
	}, null, null, 'side', 'high' );
} );
add_action( 'admin_head-index.php', static function () {
	echo '<style>.lucena-shortcuts{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;margin:0}.lucena-shortcuts li{margin:0}.lucena-shortcuts a{display:flex;align-items:center;gap:10px;min-height:56px;padding:8px 14px;border:1px solid #d8deef;border-radius:8px;color:#0c1670;font-weight:600;text-decoration:none}.lucena-shortcuts a:is(:hover,:focus){background:#f1f4fc}</style>';
} );

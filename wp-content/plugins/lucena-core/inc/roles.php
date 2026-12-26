<?php
/**
 * Staff roles. Each role gets only what its job needs.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

const LUCENA_TYPES = array( 'project', 'announcement', 'document', 'official', 'office', 'event', 'place' );

/** Permissions for one content type: "all" to publish and manage, "draft" to write drafts only. */
function lucena_type_caps( string $type, string $level ): array {
	$many  = "lucena_{$type}s";
	$draft = array( "edit_$many", "delete_$many" );
	return 'draft' === $level ? $draft : array_merge( $draft, array( "publish_$many", "edit_others_$many", "edit_published_$many", "edit_private_$many", "read_private_$many", "delete_others_$many", "delete_published_$many", "delete_private_$many" ) );
}

function lucena_role_caps(): array {
	$all = array_merge( ...array_map( static fn( $type ) => lucena_type_caps( $type, 'all' ), LUCENA_TYPES ) );
	$news = array( 'read', 'upload_files', 'edit_posts', 'edit_published_posts', 'edit_others_posts', 'publish_posts', 'delete_posts', 'delete_published_posts' );
	$pages = array( 'edit_pages', 'edit_others_pages', 'edit_published_pages', 'publish_pages', 'delete_pages', 'edit_private_pages', 'read_private_pages' );
	return array(
		'lucena_manager'     => array( 'Website Manager', array_merge( $news, $pages, $all, array( 'delete_others_posts', 'delete_others_pages', 'delete_published_pages', 'manage_categories', 'moderate_comments', 'edit_theme_options', 'manage_lucena_settings', 'read_lucena_messages' ) ) ),
		'lucena_publisher'   => array( 'News Publisher', array_merge( $news, lucena_type_caps( 'event', 'all' ), lucena_type_caps( 'announcement', 'all' ) ) ),
		'lucena_contributor' => array( 'Content Contributor', array_merge( array( 'read', 'upload_files', 'edit_posts', 'delete_posts' ), ...array_map( static fn( $type ) => lucena_type_caps( $type, 'draft' ), array( 'event', 'document', 'project', 'place' ) ) ) ),
	);
}

function lucena_sync_roles(): void {
	foreach ( lucena_role_caps() as $slug => list( $name, $caps ) ) {
		remove_role( $slug );
		add_role( $slug, $name, array_fill_keys( $caps, true ) );
	}
	$content = array_merge( ...array_map( static fn( $type ) => lucena_type_caps( $type, 'all' ), LUCENA_TYPES ) );
	foreach ( array( 'administrator' => array_merge( $content, array( 'manage_lucena_settings', 'read_lucena_messages' ) ), 'editor' => $content ) as $slug => $caps ) {
		$role = get_role( $slug );
		foreach ( $role ? $caps : array() as $cap ) {
			$role->add_cap( $cap );
		}
	}
	update_option( 'lucena_core_version', LUCENA_CORE_VERSION );
}
add_action( 'init', static function () {
	if ( LUCENA_CORE_VERSION !== get_option( 'lucena_core_version' ) ) {
		lucena_sync_roles();
	}
}, 5 );

/** Website Managers may edit menus, but not templates, themes or the Customizer. */
function lucena_is_menu_only_user(): bool {
	return current_user_can( 'edit_theme_options' ) && ! current_user_can( 'switch_themes' );
}
add_action( 'admin_menu', static function () {
	if ( lucena_is_menu_only_user() ) {
		remove_menu_page( 'themes.php' );
		add_menu_page( 'Menus', 'Menus', 'edit_theme_options', 'nav-menus.php', '', 'dashicons-menu', 29 );
	}
}, 99 );
add_action( 'admin_init', static function () {
	global $pagenow;
	if ( lucena_is_menu_only_user() && in_array( $pagenow, array( 'site-editor.php', 'customize.php', 'themes.php', 'widgets.php' ), true ) ) {
		wp_die( 'Your role does not include design changes. Please ask an administrator.', '', array( 'response' => 403, 'back_link' => true ) );
	}
} );
add_filter( 'rest_pre_dispatch', static function ( $result, $server, $request ) {
	$locked = preg_match( '#^/wp/v2/(templates|template-parts|global-styles)#', $request->get_route() );
	return $locked && 'GET' !== $request->get_method() && lucena_is_menu_only_user() ? new WP_Error( 'lucena_forbidden', 'Your role does not include design changes.', array( 'status' => 403 ) ) : $result;
}, 10, 3 );

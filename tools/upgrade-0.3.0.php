<?php
/**
 * Adds the 0.3.0 pages and starting content to a site set up with 0.2.x.
 * Pages that anyone has edited since setup are left alone.
 * Usage: wp eval-file tools/upgrade-0.3.0.php --user=1
 */
defined( 'ABSPATH' ) || exit;
foreach ( require __DIR__ . '/page-content.php' as $path => $content ) {
	$page = get_page_by_path( $path );
	if ( ! $page ) {
		if ( 'events' !== $path ) {
			WP_CLI::warning( "$path: not found, skipped" );
			continue;
		}
		$id    = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Events', 'post_name' => 'events', 'post_content' => $content, 'post_excerpt' => 'Public activities of the City Government.' ) ) );
		$menus = get_theme_mod( 'nav_menu_locations', array() );
		if ( ! empty( $menus['footer'] ) ) {
			wp_update_nav_menu_item( $menus['footer'], 0, array( 'menu-item-object' => 'page', 'menu-item-object-id' => $id, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		}
		WP_CLI::log( 'events: added' );
	} elseif ( $page->post_modified_gmt !== $page->post_date_gmt ) {
		WP_CLI::warning( "$path: edited since setup, left alone" );
	} else {
		wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) + ( 'contact' === $path ? array( 'post_excerpt' => 'Reach the City Government of Lucena.' ) : array() ) ) );
		WP_CLI::log( "$path: updated" );
	}
}
WP_CLI::success( 'Done.' );

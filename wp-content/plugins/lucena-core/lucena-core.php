<?php
/**
 * Plugin Name: Lucena Core
 * Description: Content types, fields, website settings and announcements for the Lucena City Government website.
 * Version: 0.5.0
 * Requires at least: 7.2
 * Requires PHP: 8.1
 * Text Domain: lucena-core
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

define( 'LUCENA_CORE_VERSION', '0.5.0' );
define( 'LUCENA_CORE_DIR', plugin_dir_path( __FILE__ ) );

foreach ( array( 'helpers', 'icons', 'types', 'fields', 'settings', 'announcements', 'documents', 'roles', 'mail', 'messages', 'dashboard', 'seo', 'security' ) as $lucena_file ) {
	require_once LUCENA_CORE_DIR . 'inc/' . $lucena_file . '.php';
}

register_activation_hook(
	__FILE__,
	static function () {
		lucena_register_types();
		lucena_create_document_categories();
		lucena_sync_roles();
		flush_rewrite_rules();
	}
);
register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'lucena_daily' );
		flush_rewrite_rules();
	}
);

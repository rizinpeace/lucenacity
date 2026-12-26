<?php
/**
 * Plugin Name: Lucena Blocks
 * Description: Page-building blocks for the Lucena City Government website.
 * Version: 0.2.1
 * Requires at least: 7.2
 * Requires PHP: 8.1
 * Requires Plugins: lucena-core
 * Text Domain: lucena-blocks
 *
 * @package LucenaBlocks
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
	wp_register_script(
		'lucena-blocks-editor',
		plugins_url( 'editor.js', __FILE__ ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
		(string) filemtime( __DIR__ . '/editor.js' ),
		true
	);
	if ( function_exists( 'lucena_icon_paths' ) ) {
		wp_localize_script( 'lucena-blocks-editor', 'lucenaBlocks', array( 'icons' => array_keys( lucena_icon_paths() ) ) );
		foreach ( glob( __DIR__ . '/blocks/*/block.json' ) as $file ) {
			register_block_type( dirname( $file ) );
		}
	}
} );

add_filter( 'block_categories_all', static function ( $categories ) {
	array_unshift( $categories, array( 'slug' => 'lucena', 'title' => 'Lucena City' ) );
	return $categories;
} );

/** Section heading with optional intro and link. */
function lucena_blocks_heading( string $title, string $text = '', string $id = '' ): string {
	if ( '' === trim( $title . $text ) ) {
		return '';
	}
	return '<div class="lc-head">'
		. ( '' !== trim( $title ) ? '<h2' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>' . esc_html( $title ) . '</h2>' : '' )
		. ( '' !== trim( $text ) ? '<p>' . esc_html( $text ) . '</p>' : '' ) . '</div>';
}

/** Keep only list items that have a label. */
function lucena_blocks_items( $items ): array {
	return array_values( array_filter( is_array( $items ) ? $items : array(), static fn( $item ) => is_array( $item ) && '' !== trim( (string) ( $item['label'] ?? '' ) ) ) );
}

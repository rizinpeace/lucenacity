<?php
/**
 * Plugin Name: Lucena Blocks
 * Description: Page-building blocks for the Lucena City Government website.
 * Version: 0.6.4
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

/** Published items of one content type, in the order set by staff. */
function lucena_blocks_list( string $type, array $extra = array() ): array {
	return get_posts( $extra + array( 'post_type' => $type, 'posts_per_page' => 200, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'no_found_rows' => true ) );
}

/** What visitors see before any items exist. */
function lucena_blocks_waiting( string $needed ): string {
	return '' === trim( $needed ) && lucena_show_placeholders()
		? '<p class="lc-empty">Nothing has been added yet.</p>'
		: render_block( array( 'blockName' => 'lucena/content-needed', 'attrs' => array( 'items' => $needed ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) );
}

/** Lines of a text field. */
function lucena_blocks_lines( string $text ): array {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', $text ) ) ) );
}

function lucena_blocks_tel( string $phone ): string {
	return $phone ? '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>' : '';
}
function lucena_blocks_mail( string $email ): string {
	return is_email( $email ) ? '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>' : '';
}

/** Label and value rows. Empty rows are skipped. Values must already be escaped. */
function lucena_blocks_facts( array $rows ): string {
	$html = '';
	foreach ( array_filter( $rows ) as $label => $value ) {
		$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd></div>';
	}
	return $html ? '<dl class="lc-facts">' . $html . '</dl>' : '';
}

/** Search box that narrows a list on the page. Shown by script, and only for long lists. */
function lucena_blocks_filter( string $label, int $count ): string {
	$id = wp_unique_id( 'lc-filter-' );
	return $count < 8 ? '' : '<div class="lc-field lc-filter" data-filter hidden><label for="' . $id . '">' . esc_html( $label ) . '</label><input type="search" id="' . $id . '" autocomplete="off"><p role="status" class="lc-filter__status"></p></div>';
}

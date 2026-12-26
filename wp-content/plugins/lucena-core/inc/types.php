<?php
/**
 * Content types and taxonomies.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

function lucena_labels( string $one, string $many ): array {
	return array(
		'name'               => $many,
		'singular_name'      => $one,
		'menu_name'          => $many,
		'add_new'            => "Add $one",
		'add_new_item'       => "Add $one",
		'edit_item'          => "Edit $one",
		'new_item'           => "New $one",
		'view_item'          => "View $one",
		'search_items'       => "Search $many",
		'not_found'          => "No $many yet",
		'not_found_in_trash' => "Nothing in the bin",
		'all_items'          => "All $many",
	);
}

function lucena_register_types(): void {
	$shared = array( 'show_ui' => true, 'show_in_rest' => true, 'public' => false, 'publicly_queryable' => false, 'map_meta_cap' => true );

	register_post_type( 'lucena_project', array(
		'labels'      => lucena_labels( 'Flagship Project', 'Flagship Projects' ),
		'menu_icon'   => 'dashicons-star-filled',
		'supports'    => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
		'menu_position' => 21,
	) + $shared );

	register_post_type( 'lucena_announcement', array(
		'labels'      => lucena_labels( 'Announcement', 'Announcements' ),
		'menu_icon'   => 'dashicons-megaphone',
		'supports'    => array( 'title', 'editor', 'thumbnail' ),
		'menu_position' => 22,
		'template'    => array( array( 'core/paragraph', array( 'placeholder' => 'Write a short message, two or three sentences.' ) ) ),
	) + $shared );

	register_post_type( 'lucena_document', array(
		'labels'      => lucena_labels( 'Document', 'Transparency Documents' ),
		'menu_icon'   => 'dashicons-media-document',
		'supports'    => array( 'title', 'excerpt' ),
		'menu_position' => 23,
	) + $shared );

	register_taxonomy( 'lucena_doc_category', 'lucena_document', array(
		'labels'            => array( 'name' => 'Document Categories', 'singular_name' => 'Document Category', 'add_new_item' => 'Add Document Category' ),
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
	) );
}
add_action( 'init', 'lucena_register_types' );

/** Categories taken from the Transparency column of the content document. */
function lucena_create_document_categories(): void {
	$categories = array(
		'full-disclosure-policy'       => 'Full Disclosure Policy',
		'citizens-charter'             => 'Citizen’s Charter',
		'good-financial-housekeeping'  => 'Good Financial Housekeeping',
		'bids-and-awards'              => 'Bids and Awards',
		'budget-and-financial'         => 'Local Budget and Financial Statements',
		'executive-orders'             => 'Executive Orders',
		'ordinances-and-resolutions'   => 'Ordinances and Resolutions',
		'planning-and-development'     => 'Planning and Development Documents',
		'downloadables'                => 'Downloadables',
	);
	foreach ( $categories as $slug => $name ) {
		if ( ! term_exists( $slug, 'lucena_doc_category' ) ) {
			wp_insert_term( $name, 'lucena_doc_category', array( 'slug' => $slug ) );
		}
	}
}

add_filter( 'enter_title_here', static function ( $text, $post ) {
	$hints = array( 'lucena_project' => 'Project name', 'lucena_announcement' => 'Announcement heading', 'lucena_document' => 'Document title, as printed on the document' );
	return $hints[ $post->post_type ] ?? $text;
}, 10, 2 );

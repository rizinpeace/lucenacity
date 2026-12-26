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
	// Each type has its own permissions (see roles.php), for example edit_lucena_documents.
	$shared = static fn( string $type ) => array( 'show_ui' => true, 'show_in_rest' => true, 'public' => false, 'publicly_queryable' => false, 'map_meta_cap' => true, 'capability_type' => array( $type, $type . 's' ) );

	register_post_type( 'lucena_project', array(
		'labels'      => lucena_labels( 'Flagship Project', 'Flagship Projects' ),
		'menu_icon'   => 'dashicons-star-filled',
		'supports'    => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
		'menu_position' => 21,
	) + $shared( 'lucena_project' ) );

	register_post_type( 'lucena_announcement', array(
		'labels'      => lucena_labels( 'Announcement', 'Announcements' ),
		'menu_icon'   => 'dashicons-megaphone',
		'supports'    => array( 'title', 'editor', 'thumbnail' ),
		'menu_position' => 22,
		'template'    => array( array( 'core/paragraph', array( 'placeholder' => 'Write a short message, two or three sentences.' ) ) ),
	) + $shared( 'lucena_announcement' ) );

	register_post_type( 'lucena_document', array(
		'labels'      => lucena_labels( 'Document', 'Transparency Documents' ),
		'menu_icon'   => 'dashicons-media-document',
		'supports'    => array( 'title', 'excerpt' ),
		'menu_position' => 23,
	) + $shared( 'lucena_document' ) );

	register_post_type( 'lucena_official', array(
		'labels'        => lucena_labels( 'Official', 'Officials' ),
		'menu_icon'     => 'dashicons-businessperson',
		'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
		'menu_position' => 25,
	) + $shared( 'lucena_official' ) );

	register_post_type( 'lucena_office', array(
		'labels'        => lucena_labels( 'Office', 'Offices' ),
		'menu_icon'     => 'dashicons-building',
		'supports'      => array( 'title', 'excerpt' ),
		'menu_position' => 26,
	) + $shared( 'lucena_office' ) );

	register_post_type( 'lucena_event', array(
		'labels'        => lucena_labels( 'Event', 'Events' ),
		'menu_icon'     => 'dashicons-calendar-alt',
		'supports'      => array( 'title', 'excerpt', 'thumbnail' ),
		'menu_position' => 27,
	) + $shared( 'lucena_event' ) );

	register_post_type( 'lucena_place', array(
		'labels'        => array( 'menu_name' => 'Barangays & Landmarks' ) + lucena_labels( 'Place', 'Places' ),
		'menu_icon'     => 'dashicons-location',
		'supports'      => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
		'menu_position' => 28,
	) + $shared( 'lucena_place' ) );

	register_taxonomy( 'lucena_doc_category', 'lucena_document', array(
		'labels'            => array( 'name' => 'Document Categories', 'singular_name' => 'Document Category', 'add_new_item' => 'Add Document Category' ),
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'capabilities'      => array( 'manage_terms' => 'publish_lucena_documents', 'edit_terms' => 'publish_lucena_documents', 'delete_terms' => 'publish_lucena_documents', 'assign_terms' => 'edit_lucena_documents' ),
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
	$hints = array( 'lucena_project' => 'Project name', 'lucena_announcement' => 'Announcement heading', 'lucena_document' => 'Document title, as printed on the document', 'lucena_official' => 'Full name, as approved', 'lucena_office' => 'Office name', 'lucena_event' => 'Event name', 'lucena_place' => 'Name of the barangay or landmark' );
	return $hints[ $post->post_type ] ?? $text;
}, 10, 2 );

/** Officials and announcements use the simple form: the block editor hides their fields in a closed drawer. */
add_filter( 'use_block_editor_for_post_type', static fn( $use, $type ) => in_array( $type, array( 'lucena_official', 'lucena_announcement' ), true ) ? false : $use, 10, 2 );
add_action( 'edit_form_after_title', static function ( $post ) {
	if ( 'lucena_official' === $post->post_type ) {
		echo '<h2 style="padding:16px 0 0;font-size:14px">Biography</h2><p class="description">Approved text only. Leave empty to show just the name and position. Biographies appear for the Mayor and Vice Mayor.</p>';
	}
} );

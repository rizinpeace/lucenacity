<?php
/**
 * Transparency document queries.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

/** Filters from the address bar, cleaned. */
function lucena_document_filters(): array {
	// Read-only public filters, so no nonce is needed.
	// phpcs:disable WordPress.Security.NonceVerification
	$text = static fn( string $key ) => isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	return array(
		'q'    => mb_substr( $text( 'doc_q' ), 0, 100 ),
		'cat'  => sanitize_title( $text( 'doc_cat' ) ),
		'year' => absint( $text( 'doc_year' ) ),
		'page' => max( 1, absint( $text( 'doc_page' ) ) ),
	);
	// phpcs:enable
}

function lucena_document_query( array $filters, int $per_page ): WP_Query {
	$args = array(
		'post_type'      => 'lucena_document',
		'post_status'    => 'publish',
		'posts_per_page' => $per_page,
		'paged'          => $filters['page'],
		's'              => $filters['q'],
		'meta_key'       => 'doc_date', // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'        => array( 'meta_value_num' => 'DESC', 'ID' => 'DESC' ),
	);
	if ( $filters['cat'] ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'lucena_doc_category', 'field' => 'slug', 'terms' => $filters['cat'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	if ( $filters['year'] ) {
		$args['meta_query'] = array( array( 'key' => 'doc_year', 'value' => $filters['year'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return new WP_Query( $args );
}

/** Years that have published documents, newest first. Cached until a document changes. */
function lucena_document_years(): array {
	$years = get_transient( 'lucena_doc_years' );
	if ( ! is_array( $years ) ) {
		global $wpdb;
		$years = array_map( 'intval', $wpdb->get_col( "SELECT DISTINCT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = 'doc_year' AND m.meta_value <> '' AND p.post_type = 'lucena_document' AND p.post_status = 'publish'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		rsort( $years );
		set_transient( 'lucena_doc_years', $years, DAY_IN_SECONDS );
	}
	return $years;
}
foreach ( array( 'save_post_lucena_document', 'acf/save_post', 'trashed_post', 'deleted_post' ) as $lucena_hook ) {
	add_action( $lucena_hook, static fn() => delete_transient( 'lucena_doc_years' ), 20 );
}

/** File facts for one document, or null when the file is missing. */
function lucena_document_file( int $post_id ): ?array {
	$id   = (int) get_post_meta( $post_id, 'doc_file', true );
	$url  = $id ? wp_get_attachment_url( $id ) : '';
	$path = $id ? get_attached_file( $id ) : '';
	if ( ! $url || ! $path ) {
		return null;
	}
	return array(
		'url'  => $url,
		'type' => strtoupper( pathinfo( $path, PATHINFO_EXTENSION ) ),
		'size' => is_file( $path ) ? size_format( filesize( $path ) ) : '',
	);
}

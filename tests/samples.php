<?php
/** Local testing only: marked sample documents, announcement bar and pop-up. Run: wp eval-file tests/samples.php */
defined( 'ABSPATH' ) || exit;
if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Samples are for local copies only.' );
}
$terms = get_terms( array( 'taxonomy' => 'lucena_doc_category', 'hide_empty' => false, 'fields' => 'ids' ) );
$file  = wp_upload_bits( 'layout-sample.pdf', null, "%PDF-1.4\n% Layout sample, not a government document\n" . str_repeat( ' ', 24000 ) . "\n%%EOF" );
$att   = wp_insert_attachment( array( 'post_title' => 'Layout sample', 'post_mime_type' => 'application/pdf' ), $file['file'] );
foreach ( range( 1, 23 ) as $n ) {
	$year = 2026 - $n % 3;
	$id   = wp_insert_post( array( 'post_type' => 'lucena_document', 'post_status' => 'publish', 'post_title' => "[Sample] Document title $n" . ( 0 === $n % 5 ? ' with a much longer name, as government documents often have, to check wrapping' : '' ), 'post_excerpt' => $n % 2 ? 'Layout sample, not a government document.' : '' ) );
	foreach ( array( 'doc_file' => 9 === $n ? '' : $att, 'doc_date' => $year . sprintf( '%02d15', 1 + $n % 9 ), 'doc_year' => $year, 'doc_office' => 'Sample office' ) as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}
	wp_set_object_terms( $id, (int) $terms[ $n % count( $terms ) ], 'lucena_doc_category' );
}
delete_transient( 'lucena_doc_years' );
$make = static function ( string $title, string $text, array $meta ) {
	$id = wp_insert_post( array( 'post_type' => 'lucena_announcement', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $text ) );
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}
};
$text = '<!-- wp:paragraph --><p>The approved welcome message goes here. Two or three short sentences work best, so visitors can read it quickly and carry on.</p><!-- /wp:paragraph -->';
$make( '[Sample] Announcement text goes here', '', array( 'ann_display' => 'bar', 'ann_link' => '/news/', 'ann_button' => 'Read the advisory' ) );
$make( '[Sample] Expired announcement', '', array( 'ann_display' => 'bar', 'ann_end' => '20200101' ) );
$make( '[Sample] Welcome heading goes here', $text, array( 'ann_display' => 'popup', 'ann_label' => 'Message from the Mayor', 'ann_signature' => 'Approved name and position', 'ann_link' => '/governance/mayor/', 'ann_button' => 'About the Mayor’s office', 'ann_frequency' => 'week' ) );
WP_CLI::success( 'Samples added.' );

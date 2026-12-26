<?php
/** Local testing only: marked sample officials, offices, events and places. Run: wp eval-file tests/samples-0.3.php */
defined( 'ABSPATH' ) || exit;
if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Samples are for local copies only.' );
}
$add = static function ( string $type, string $title, array $meta, array $post = array() ) {
	$id = wp_insert_post( $post + array( 'post_type' => "lucena_$type", 'post_status' => 'publish', 'post_title' => "[Sample] $title" ) );
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}
};
$add( 'official', 'Mayor’s full name', array( 'off_position' => 'City Mayor', 'off_branch' => 'mayor', 'off_term' => 'Sample term' ), array( 'post_content' => '<!-- wp:paragraph --><p>The approved biography goes here.</p><!-- /wp:paragraph -->' ) );
$add( 'official', 'Vice Mayor’s full name', array( 'off_position' => 'City Vice Mayor', 'off_branch' => 'vice-mayor' ) );
foreach ( range( 1, 6 ) as $n ) {
	$add( 'official', "Councilor $n" . ( 2 === $n ? ' with a very long name to check wrapping' : '' ), array( 'off_position' => 'City Councilor', 'off_branch' => 'sanggunian', 'off_committees' => "Sample committee A\nSample committee B", 'off_email' => 'sample.councilor.with.a.long.address@example.test' ), array( 'menu_order' => $n ) );
}
foreach ( range( 1, 10 ) as $n ) {
	$add( 'office', "Office $n", array( 'ofc_services' => 3 === $n ? "Tricycle franchise\nSample service" : 'Sample service', 'ofc_head' => 'Sample head', 'ofc_location' => 'Sample building', 'ofc_phone' => '(000) 000 0000', 'ofc_email' => 'sample@example.test' ), array( 'post_excerpt' => 'What this office does.' ) );
	$add( 'place', "Barangay $n", array( 'plc_type' => 'barangay', 'plc_address' => 'Sample address', 'plc_phone' => '(000) 000 0000' ) );
}
foreach ( range( 1, 3 ) as $n ) {
	$add( 'place', "Landmark $n", array( 'plc_type' => 'landmark', 'plc_address' => 'Sample address', 'plc_map' => 'https://example.test/' ), array( 'post_excerpt' => 'A short description goes here.' ) );
}
$day = static fn( string $offset ) => wp_date( 'Ymd', strtotime( $offset ) );
$add( 'event', 'Past event', array( 'evt_start' => $day( '-3 days' ) ) );
$add( 'event', 'Event happening now', array( 'evt_start' => $day( '-1 day' ), 'evt_end' => $day( '+1 day' ), 'evt_venue' => 'Sample venue' ) );
$add( 'event', 'Next event', array( 'evt_start' => $day( '+9 days' ), 'evt_time' => '8:00 AM to 12:00 PM', 'evt_venue' => 'Sample venue' ), array( 'post_excerpt' => 'A short description goes here.' ) );
WP_CLI::success( 'Samples added.' );

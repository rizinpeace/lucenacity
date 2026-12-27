<?php
/**
 * Homepage order for 0.5.0: flagship projects right after the hero, quick links where the projects were.
 * Everything else on the page, including edits by staff, stays as it is. WordPress keeps the old version as a revision.
 * Usage: wp eval-file tools/upgrade-0.5.0.php --user=1
 */
defined( 'ABSPATH' ) || exit;
$home     = get_post( (int) get_option( 'page_on_front' ) );
$blocks   = parse_blocks( $home->post_content );
$names    = array_column( $blocks, 'blockName' );
$quick    = array_search( 'lucena/quick-links', $names, true );
$projects = array_search( 'lucena/projects', $names, true );
if ( false === $quick || false === $projects ) {
	WP_CLI::error( 'The homepage no longer has both sections. Nothing was changed.' );
}
if ( serialize_blocks( $blocks ) !== $home->post_content ) {
	WP_CLI::warning( 'Block formatting will be tidied while saving.' );
}
if ( $projects < $quick ) {
	WP_CLI::success( 'Already in the new order. Nothing was changed.' );
	return;
}
list( $blocks[ $quick ], $blocks[ $projects ] ) = array( $blocks[ $projects ], $blocks[ $quick ] );
unset( $blocks[ $quick ]['attrs']['title'] );
wp_update_post( wp_slash( array( 'ID' => $home->ID, 'post_content' => serialize_blocks( $blocks ) ) ) );
WP_CLI::success( 'Homepage sections swapped.' );

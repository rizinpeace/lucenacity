<?php
/**
 * Homepage changes for 0.6.0, from Riz's mockup: news right after the projects, and "(HUC)" in the headline.
 * Only touches the original headline; anything staff have rewritten stays. WordPress keeps the old version as a revision.
 * Usage: wp eval-file tools/upgrade-0.6.0.php --user=1
 */
defined( 'ABSPATH' ) || exit;
$home   = get_post( (int) get_option( 'page_on_front' ) );
$blocks = parse_blocks( $home->post_content );
$names  = array_column( $blocks, 'blockName' );
$quick  = array_search( 'lucena/quick-links', $names, true );
$news   = array_search( 'lucena/news', $names, true );
if ( false !== $quick && false !== $news && $quick < $news ) {
	list( $blocks[ $quick ], $blocks[ $news ] ) = array( $blocks[ $news ], $blocks[ $quick ] );
	WP_CLI::log( 'News moved above the quick links.' );
}
$old = 'The only 1st class highly urbanized city in CALABARZON';
$new = 'The only 1st class highly urbanized city (HUC) in CALABARZON';
foreach ( $blocks as &$block ) {
	if ( 'lucena/hero' === $block['blockName'] ) {
		if ( ( $block['attrs']['heading'] ?? '' ) === $old ) {
			$block['attrs']['heading'] = $new;
			WP_CLI::log( 'First slide headline updated.' );
		}
		foreach ( $block['attrs']['slides'] ?? array() as $i => $slide ) {
			if ( ( $slide['heading'] ?? '' ) === $old ) {
				$block['attrs']['slides'][ $i ]['heading'] = $new;
				WP_CLI::log( 'Slide ' . ( $i + 2 ) . ' headline updated.' );
			}
		}
	}
}
unset( $block );
$content = serialize_blocks( $blocks );
if ( $content === $home->post_content ) {
	WP_CLI::success( 'Nothing to change.' );
	return;
}
wp_update_post( wp_slash( array( 'ID' => $home->ID, 'post_content' => $content ) ) );
WP_CLI::success( 'Homepage updated.' );

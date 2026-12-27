<?php
/** Local testing only: turns the homepage hero into a marked sample slider. Run: wp eval-file tests/samples-0.4.php */
defined( 'ABSPATH' ) || exit;
if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Samples are for local copies only.' );
}
$home   = get_post( (int) get_option( 'page_on_front' ) );
$photos = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'fields' => 'ids', 'posts_per_page' => 3, 'orderby' => 'ID', 'order' => 'ASC' ) );
$blocks = parse_blocks( $home->post_content );
foreach ( $blocks as &$block ) {
	if ( 'lucena/hero' === $block['blockName'] ) {
		$block['attrs']['seconds'] = 5;
		$block['attrs']['slides']  = array(
			array( 'eyebrow' => 'Sample slide', 'heading' => '[Sample] A second headline that is a little longer than the first one', 'text' => 'Supporting text goes here, in one or two short sentences.', 'imageId' => $photos[1], 'focus' => 'top', 'center' => true, 'overlay' => false, 'buttonLabel' => 'Read more', 'buttonUrl' => '/news/' ),
			array( 'imageId' => $photos[2], 'overlay' => false ),
		);
	}
}
unset( $block );
wp_update_post( wp_slash( array( 'ID' => $home->ID, 'post_content' => serialize_blocks( $blocks ) ) ) );
WP_CLI::success( 'Sample slides added.' );

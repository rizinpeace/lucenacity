<?php
/** Document categories. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$terms = get_terms( array( 'taxonomy' => 'lucena_doc_category', 'hide_empty' => false, 'parent' => 0, 'orderby' => 'term_id' ) );
if ( is_wp_error( $terms ) || ! $terms ) {
	return;
}
$base = lucena_url( $attributes['pageUrl'] );
$uid  = wp_unique_id( 'lc-docsearch-' );
// phpcs:disable WordPress.Security.EscapeOutput
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-cats' ) ); ?>>
	<div class="lc-wrap">
		<div class="lc-headrow">
			<?php echo lucena_blocks_heading( $attributes['title'], $attributes['text'] ); ?>
			<?php if ( $attributes['showSearch'] ) : ?>
			<form class="lc-searchbox" role="search" aria-label="Transparency documents" action="<?php echo $base; ?>#documents" method="get">
				<label class="screen-reader-text" for="<?php echo $uid; ?>">Search documents</label>
				<input id="<?php echo $uid; ?>" type="search" name="doc_q" maxlength="100" placeholder="Search documents">
				<button type="submit" class="lc-iconbtn"><?php echo lucena_icon( 'search' ); ?><span class="screen-reader-text">Search</span></button>
			</form>
			<?php endif; ?>
		</div>
		<ul class="lc-cats__grid">
			<?php foreach ( $terms as $term ) : ?>
			<li><a href="<?php echo esc_url( add_query_arg( 'doc_cat', $term->slug, $base ) . '#documents' ); ?>"><strong><?php echo esc_html( $term->name ); ?></strong><span><?php echo esc_html( $term->count ? sprintf( _n( '%s document', '%s documents', $term->count, 'lucena-blocks' ), number_format_i18n( $term->count ) ) : 'None posted yet' ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>

<?php
/** Document library. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$filters = lucena_document_filters();
$query   = lucena_document_query( $filters, max( 1, min( 50, (int) $attributes['perPage'] ) ) );
$terms   = get_terms( array( 'taxonomy' => 'lucena_doc_category', 'hide_empty' => false, 'orderby' => 'term_id' ) );
$years   = lucena_document_years();
$base    = get_permalink() ?: home_url( '/' );
$active  = $filters['q'] || $filters['cat'] || $filters['year'];
$total   = (int) $query->found_posts;
// phpcs:disable WordPress.Security.EscapeOutput
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-docs', 'id' => 'documents' ) ); ?>>
	<div class="lc-wrap">
		<?php echo lucena_blocks_heading( $attributes['title'] ); ?>
		<form class="lc-filters" role="search" aria-label="Filter documents" action="<?php echo esc_url( $base ); ?>#documents" method="get">
			<div class="lc-field lc-field--grow"><label for="doc_q">Search by title</label><input type="search" id="doc_q" name="doc_q" maxlength="100" value="<?php echo esc_attr( $filters['q'] ); ?>"></div>
			<div class="lc-field"><label for="doc_cat">Category</label><select id="doc_cat" name="doc_cat"><option value="">All categories</option><?php foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) { printf( '<option value="%s"%s>%s</option>', esc_attr( $term->slug ), selected( $filters['cat'], $term->slug, false ), esc_html( $term->name ) ); } ?></select></div>
			<div class="lc-field lc-field--year"><label for="doc_year">Year</label><select id="doc_year" name="doc_year"><option value="">All years</option><?php foreach ( $years as $year ) { printf( '<option value="%1$d"%2$s>%1$d</option>', $year, selected( $filters['year'], $year, false ) ); } ?></select></div>
			<button type="submit" class="lc-btn">Search</button>
		</form>
		<div class="lc-docs__status">
			<p role="status"><?php echo esc_html( $total ? sprintf( _n( '%s document found', '%s documents found', $total, 'lucena-blocks' ), number_format_i18n( $total ) ) : ( $active ? 'No documents match your search' : 'No documents have been posted yet' ) ); ?></p>
			<?php if ( $active ) : ?><a href="<?php echo esc_url( $base ); ?>#documents">Clear search</a><?php endif; ?>
		</div>
		<?php if ( $total ) : ?>
		<ul class="lc-docs__list">
			<?php
			foreach ( $query->posts as $doc ) :
				$file   = lucena_document_file( $doc->ID );
				$date   = (string) get_post_meta( $doc->ID, 'doc_date', true );
				$date   = DateTimeImmutable::createFromFormat( '!Ymd', $date, wp_timezone() );
				$office = (string) get_post_meta( $doc->ID, 'doc_office', true );
				$year   = (string) get_post_meta( $doc->ID, 'doc_year', true );
				$cats   = get_the_terms( $doc, 'lucena_doc_category' );
				$title  = get_the_title( $doc );
				?>
			<li class="lc-doc">
				<span class="lc-doc__type" aria-hidden="true"><?php echo esc_html( $file['type'] ?? '–' ); ?></span>
				<div class="lc-doc__main">
					<h3><?php echo esc_html( $title ); ?></h3>
					<?php echo $doc->post_excerpt ? '<p>' . esc_html( $doc->post_excerpt ) . '</p>' : ''; ?>
					<dl>
						<?php
						foreach ( array_filter( array( 'Category' => $cats && ! is_wp_error( $cats ) ? implode( ', ', wp_list_pluck( $cats, 'name' ) ) : '', 'Year' => $year, 'Office' => $office, 'Published' => $date ? wp_date( 'F j, Y', $date->getTimestamp() ) : '' ) ) as $label => $value ) {
							printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $label ), esc_html( $value ) );
						}
						?>
					</dl>
				</div>
				<?php if ( $file ) : ?>
				<a class="lc-btn lc-btn--soft" href="<?php echo esc_url( $file['url'] ); ?>" download><?php echo lucena_icon( 'download', 20 ); ?><span>Download<span class="screen-reader-text"> <?php echo esc_html( $title ); ?></span> <small><?php echo esc_html( trim( $file['type'] . ' ' . $file['size'] ) ); ?></small></span></a>
				<?php else : ?>
				<span class="lc-doc__none">File unavailable</span>
				<?php endif; ?>
			</li>
			<?php endforeach; ?>
		</ul>
			<?php
			$links = paginate_links( array( 'base' => add_query_arg( 'doc_page', '%#%', $base ), 'format' => '', 'current' => $filters['page'], 'total' => $query->max_num_pages, 'add_args' => array_filter( array( 'doc_q' => rawurlencode( $filters['q'] ), 'doc_cat' => $filters['cat'], 'doc_year' => $filters['year'] ) ), 'add_fragment' => '#documents', 'mid_size' => 1, 'prev_text' => 'Previous', 'next_text' => 'Next' ) );
			echo $links ? '<nav class="lc-pages" aria-label="Document pages">' . $links . '</nav>' : '';
			?>
		<?php else : ?>
		<div class="lc-empty"><?php echo lucena_icon( 'document', 32 ); ?><p><?php echo $active ? 'Try a shorter search, or choose a different category or year.' : 'Documents will appear here once the City Government publishes them.'; ?></p></div>
		<?php endif; ?>
	</div>
</section>

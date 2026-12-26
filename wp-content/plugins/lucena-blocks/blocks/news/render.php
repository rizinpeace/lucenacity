<?php
/** Latest news. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$count  = max( 1, min( 7, (int) $attributes['count'] ) );
$sticky = array_slice( get_option( 'sticky_posts', array() ), -1 );
$lead   = $sticky ? get_posts( array( 'post__in' => $sticky, 'posts_per_page' => 1 ) ) : array();
$rest   = get_posts( array( 'posts_per_page' => $count - count( $lead ), 'post__not_in' => wp_list_pluck( $lead, 'ID' ), 'no_found_rows' => true ) );
$news   = array_merge( $lead, $count > count( $lead ) ? $rest : array() );
$page   = (int) get_option( 'page_for_posts' );
// phpcs:disable WordPress.Security.EscapeOutput
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-news' ) ); ?>>
	<div class="lc-wrap">
		<div class="lc-headrow">
			<?php echo lucena_blocks_heading( $attributes['title'] ); ?>
			<?php if ( $page && $news ) : ?><a class="lc-more" href="<?php echo esc_url( get_permalink( $page ) ); ?>">All news<?php echo lucena_icon( 'arrow', 20 ); ?></a><?php endif; ?>
		</div>
		<?php if ( ! $news ) : ?>
			<p class="lc-empty">No news has been published yet.</p>
		<?php else : ?>
		<div class="lc-news__grid<?php echo count( $news ) < 2 ? ' is-single' : ''; ?>">
			<?php
			foreach ( $news as $i => $item ) :
				$cat = get_the_category( $item->ID );
				$pic = get_the_post_thumbnail( $item, 0 === $i ? 'large' : 'medium_large', array( 'alt' => '', 'sizes' => 0 === $i ? '(min-width: 1024px) 680px, 92vw' : '(min-width: 1024px) 200px, 34vw' ) );
				?>
			<article class="lc-story<?php echo 0 === $i ? ' lc-story--lead' : ''; ?>">
				<div class="lc-story__media<?php echo $pic ? '' : ' is-empty'; ?>"><?php echo $pic; ?></div>
				<div class="lc-story__body">
					<p class="lc-meta"><?php echo $cat ? '<span>' . esc_html( $cat[0]->name ) . '</span>' : ''; ?><time datetime="<?php echo esc_attr( get_the_date( 'c', $item ) ); ?>"><?php echo esc_html( get_the_date( 'F j, Y', $item ) ); ?></time></p>
					<h3><a href="<?php echo esc_url( get_permalink( $item ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a></h3>
					<?php echo 0 === $i ? '<p>' . esc_html( wp_trim_words( get_the_excerpt( $item ), 32 ) ) . '</p>' : ''; ?>
				</div>
			</article>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>
</section>

<?php
/** Flagship projects. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$projects = get_posts( array( 'post_type' => 'lucena_project', 'posts_per_page' => max( 1, min( 24, (int) $attributes['count'] ) ), 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'no_found_rows' => true ) );
if ( ! $projects ) {
	return;
}
$uid = wp_unique_id( 'lc-projects-' );
// phpcs:disable WordPress.Security.EscapeOutput
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-projects' ) ); ?> data-slider>
	<div class="lc-wrap lc-headrow">
		<?php echo lucena_blocks_heading( $attributes['title'], $attributes['text'], $uid ); ?>
		<div class="lc-slider__nav" hidden>
			<button type="button" class="lc-iconbtn" data-prev aria-controls="<?php echo $uid; ?>-list"><?php echo lucena_icon( 'back' ); ?><span class="screen-reader-text">Previous projects</span></button>
			<button type="button" class="lc-iconbtn" data-next aria-controls="<?php echo $uid; ?>-list"><?php echo lucena_icon( 'arrow' ); ?><span class="screen-reader-text">Next projects</span></button>
		</div>
	</div>
	<ul class="lc-slider" id="<?php echo $uid; ?>-list" tabindex="0" role="list" aria-label="<?php echo esc_attr( $attributes['title'] ?: 'Projects' ); ?>">
		<?php
		foreach ( $projects as $project ) :
			$photo   = get_the_post_thumbnail( $project, 'medium_large', array( 'sizes' => '(min-width: 768px) 360px, 80vw' ) );
			$summary = $project->post_excerpt;
			?>
		<li class="lc-project<?php echo $photo ? '' : ' lc-project--plain'; ?>">
			<div class="lc-project__media"><?php echo $photo ?: lucena_needed( 'Photo needed' ); ?></div>
			<div class="lc-project__body">
				<h3><?php echo esc_html( get_the_title( $project ) ); ?></h3>
				<?php echo $summary ? '<p>' . esc_html( $summary ) . '</p>' : lucena_needed( 'Description needed' ); ?>
			</div>
		</li>
		<?php endforeach; ?>
	</ul>
</section>

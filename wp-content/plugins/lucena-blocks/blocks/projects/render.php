<?php
/** Flagship projects. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$projects = get_posts( array( 'post_type' => 'lucena_project', 'posts_per_page' => max( 1, min( 24, (int) $attributes['count'] ) ), 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ), 'no_found_rows' => true ) );
if ( ! $projects ) {
	return;
}
$uid = wp_unique_id( 'lc-projects-' );
$title = trim( $attributes['title'] );
// phpcs:disable WordPress.Security.EscapeOutput
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-projects' ) ); ?> data-slider>
	<?php echo $title ? '<div class="lc-wrap lc-headrow">' . lucena_blocks_heading( $title ) . '</div>' : '<h2 class="screen-reader-text">Flagship projects</h2>'; ?>
	<div class="lc-projects__row">
		<ul class="lc-slider" id="<?php echo $uid; ?>-list" tabindex="0" role="list" aria-label="<?php echo esc_attr( $title ?: 'Flagship projects' ); ?>">
			<?php
			foreach ( $projects as $project ) :
				$photo = get_the_post_thumbnail( $project, 'large', array( 'class' => 'lc-project__img', 'sizes' => '(min-width: 768px) 480px, 100vw' ) );
				$text  = $project->post_excerpt;
				?>
			<li class="lc-project<?php echo ( $photo ? ' has-photo' : '' ) . ( $text ? ' has-text' : '' ); ?>">
				<?php echo $photo ? '<div class="lc-project__media">' . $photo . '</div>' : ''; ?>
				<h3><?php echo esc_html( get_the_title( $project ) ); ?></h3>
				<?php echo $photo ? '' : lucena_needed( 'Photo needed' ); ?>
				<?php echo $text ? '<p>' . esc_html( $text ) . '</p>' : ''; ?>
			</li>
			<?php endforeach; ?>
		</ul>
		<div class="lc-slider__nav" hidden>
			<button type="button" class="lc-iconbtn" data-prev aria-controls="<?php echo $uid; ?>-list"><?php echo lucena_icon( 'chevron', 32 ); ?><span class="screen-reader-text">Previous projects</span></button>
			<button type="button" class="lc-iconbtn" data-next aria-controls="<?php echo $uid; ?>-list"><?php echo lucena_icon( 'chevron', 32 ); ?><span class="screen-reader-text">Next projects</span></button>
		</div>
	</div>
</section>

<?php
/** Quick links. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$items = lucena_blocks_items( $attributes['items'] );
if ( ! $items ) {
	return;
}
// phpcs:disable WordPress.Security.EscapeOutput
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-quick' ) ); ?>>
	<div class="lc-wrap"><div class="lc-quick__panel">
		<?php echo $attributes['title'] ? '<h2>' . esc_html( $attributes['title'] ) . '</h2>' : ''; ?>
		<ul class="lc-quick__grid">
			<?php foreach ( $items as $item ) : ?>
			<li><a href="<?php echo lucena_url( (string) ( $item['url'] ?? '' ) ); ?>"><span class="lc-quick__icon"><?php echo lucena_icon( (string) ( $item['icon'] ?? 'arrow' ), 26 ); ?></span><span><?php echo esc_html( $item['label'] ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	</div></div>
</section>

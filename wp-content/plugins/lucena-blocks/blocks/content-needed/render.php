<?php
/** Content needed. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$rows = array_filter( array_map( 'trim', preg_split( '/\R/', $attributes['items'] ) ) );
// phpcs:disable WordPress.Security.EscapeOutput
if ( ! lucena_show_placeholders() ) {
	echo '<p class="lc-empty">This information is being prepared.</p>';
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-todo' ) ); ?>>
	<p class="lc-todo__title"><?php echo lucena_icon( 'pencil' ) . esc_html( $attributes['title'] ); ?></p>
	<?php echo $rows ? '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $rows ) ) . '</li></ul>' : ''; ?>
	<?php echo $attributes['source'] ? '<p>Expected from: ' . esc_html( $attributes['source'] ) . '</p>' : ''; ?>
</div>

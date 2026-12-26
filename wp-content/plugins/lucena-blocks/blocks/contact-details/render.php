<?php
/** Contact details. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput
$rows = array(
	'Address'      => nl2br( esc_html( lucena_setting( 'address' ) ) ) ?: lucena_needed( 'Office address needed' ),
	'Phone'        => lucena_blocks_tel( lucena_setting( 'phone' ) ) ?: lucena_needed( 'Phone number needed' ),
	'Email'        => lucena_blocks_mail( lucena_setting( 'email' ) ) ?: lucena_needed( 'Email address needed' ),
	'Office hours' => esc_html( lucena_setting( 'hours' ) ) ?: lucena_needed( 'Office hours needed' ),
);
$facts = lucena_blocks_facts( $rows );
if ( ! $facts ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-contact' ) ); ?>>
	<div class="lc-wrap"><?php echo lucena_blocks_heading( $attributes['title'] ) . $facts; ?><p>In an emergency, call <a href="tel:911"><strong>911</strong></a>. This page is not monitored for emergencies.</p></div>
</section>

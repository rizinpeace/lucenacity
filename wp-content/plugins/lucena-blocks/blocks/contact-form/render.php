<?php
/** Contact form. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput
if ( ! function_exists( 'lucena_process_message' ) ) {
	return;
}
$result  = $GLOBALS['lucena_message_result'] ?? array( 'errors' => array(), 'values' => array() );
$errors  = $result['errors'];
$values  = $result['values'];
$sent    = lucena_sent_reference();
$privacy = get_page_by_path( 'privacy-notice' );
$field   = static function ( string $name, string $label, string $control, string $hint = '' ) use ( $errors ) {
	$error = $errors[ $name ] ?? '';
	return "<div class=\"lc-field\" data-field=\"$name\"><label for=\"lc-$name\">" . esc_html( $label ) . '</label>' . ( $hint ? "<p class=\"lc-hint\" id=\"lc-$name-hint\">" . esc_html( $hint ) . '</p>' : '' ) . $control . "<p class=\"lc-error\" id=\"lc-$name-error\"" . ( $error ? '' : ' hidden' ) . '>' . esc_html( $error ) . '</p></div>';
};
$attrs = static fn( string $name, bool $required = true, bool $hint = false ) => " id=\"lc-$name\" name=\"lc_$name\"" . ( $required ? ' required' : '' ) . ' aria-describedby="' . ( $hint ? "lc-$name-hint " : '' ) . "lc-$name-error\"" . ( isset( $errors[ $name ] ) ? ' aria-invalid="true"' : '' );
$value = static fn( string $name ) => esc_attr( (string) ( $values[ $name ] ?? '' ) );
$options = '<option value="">Choose one</option>';
foreach ( lucena_message_topics() as $key => $label ) {
	$options .= '<option value="' . esc_attr( $key ) . '"' . selected( $values['topic'] ?? '', $key, false ) . '>' . esc_html( $label ) . '</option>';
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-section--mist lc-message' ) ); ?>>
	<div class="lc-wrap" id="message">
		<?php if ( $sent ) : ?>
		<div class="lc-sent" tabindex="-1" data-focus><?php echo lucena_icon( 'mail', 32 ); ?><h2>Your message was received</h2><p>Your reference number is <strong><?php echo esc_html( $sent ); ?></strong>. Please keep it in case you need to follow up.</p><p><a href="<?php echo esc_url( get_permalink() ); ?>">Send another message</a></p></div>
		<?php else : ?>
		<?php echo lucena_blocks_heading( $attributes['title'], $attributes['text'] ); ?>
		<form method="post" action="<?php echo esc_url( get_permalink() ); ?>#message" class="lc-form" data-message-form novalidate>
			<div class="lc-form__alert" role="alert" tabindex="-1"<?php echo $errors ? ' data-focus' : ' hidden'; ?>><?php echo $errors ? esc_html( $errors['form'] ?? 'Please check the marked fields. Nothing has been sent yet.' ) : ''; ?></div>
			<p class="lc-hint">All fields are required unless marked optional.</p>
			<input type="hidden" name="lucena_message" value="1"><input type="hidden" name="_lcnonce" value="<?php echo esc_attr( wp_create_nonce( 'lucena_message' ) ); ?>"><input type="hidden" name="lc_stamp" value="<?php echo esc_attr( lucena_form_stamp() ); ?>">
			<div class="lc-hp" aria-hidden="true"><label for="lc-website">Leave this empty</label><input type="text" id="lc-website" name="lc_website" tabindex="-1" autocomplete="off"></div>
			<div class="lc-form__two">
				<?php echo $field( 'name', 'Your name', '<input type="text" autocomplete="name" maxlength="100"' . $attrs( 'name' ) . ' value="' . $value( 'name' ) . '">' ); ?>
				<?php echo $field( 'email', 'Email address', '<input type="email" autocomplete="email" maxlength="190"' . $attrs( 'email' ) . ' value="' . $value( 'email' ) . '">' ); ?>
				<?php echo $field( 'phone', 'Phone number (optional)', '<input type="tel" autocomplete="tel" maxlength="25"' . $attrs( 'phone', false ) . ' value="' . $value( 'phone' ) . '">' ); ?>
				<?php echo $field( 'topic', 'What is it about?', '<select' . $attrs( 'topic' ) . '>' . $options . '</select>' ); ?>
			</div>
			<?php echo $field( 'message', 'Your message', '<textarea rows="7" maxlength="3000"' . $attrs( 'message', true, true ) . '>' . esc_textarea( (string) ( $values['message'] ?? '' ) ) . '</textarea>', 'Please don’t include ID numbers, health details or bank details.' ); ?>
			<div class="lc-field" data-field="consent"><label class="lc-check"><input type="checkbox" value="1"<?php echo $attrs( 'consent' ) . checked( ! empty( $values['consent'] ), true, false ); ?>><span>I agree that the City Government of Lucena may use these details to answer my message.</span></label><p class="lc-error" id="lc-consent-error"<?php echo isset( $errors['consent'] ) ? '' : ' hidden'; ?>><?php echo esc_html( $errors['consent'] ?? '' ); ?></p></div>
			<?php echo $privacy ? '<p class="lc-hint">Read the <a href="' . esc_url( get_permalink( $privacy ) ) . '">privacy notice</a> to see how your details are handled.</p>' : ''; ?>
			<button type="submit" class="lc-btn">Send message</button>
		</form>
		<?php endif; ?>
	</div>
</section>

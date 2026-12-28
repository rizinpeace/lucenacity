<?php
/**
 * Website Settings screen: contact details, hotlines, placeholder labels.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

function lucena_settings_fields(): array {
	return array(
		'seal'              => array( 'Official city seal', 'image', 'Square PNG or WebP with a transparent background, at least 512 pixels wide. Used in the header, footer and loading screen.' ),
		'address'           => array( 'Office address', 'textarea', 'Shown in the footer and on the Contact page.' ),
		'phone'             => array( 'Main phone number', 'text', 'Include the area code.' ),
		'email'             => array( 'Public email address', 'email', '' ),
		'hours'             => array( 'Office hours', 'text', 'For example: Monday to Friday, 8:00 AM to 5:00 PM.' ),
		'hotlines'          => array( 'Emergency hotlines', 'textarea', 'One per line, name then number, separated by a line: Fire Station | 000 0000' ),
		'form_to'           => array( 'Send website messages to', 'email', 'The office inbox that receives contact form messages. Messages are also kept under Messages.' ),
		'form_to_business'  => array( 'Send business questions to', 'email', 'Optional. If empty, they go to the address above.' ),
		'form_confirm'      => array( 'Email a receipt to the sender', 'checkbox', 'Turn on only after email sending has been tested.' ),
		'form_days'         => array( 'Delete messages after (days)', 'number', 'Personal data should not be kept longer than needed. Ask your data protection officer. Empty means 365.' ),
		'facebook'          => array( 'Facebook page', 'url', 'Full address, starting with https://' ),
		'show_search'       => array( 'Show the website search', 'checkbox', 'Adds the search icon to the header and a search box to the menu. The search for transparency documents always stays.' ),
		'show_placeholders' => array( 'Show "content needed" labels', 'checkbox', 'Use while the site is being prepared. Turn off before launch.' ),
	);
}

function lucena_sanitize_settings( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$clean = array();
	foreach ( lucena_settings_fields() as $key => $field ) {
		$value         = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
		$clean[ $key ] = match ( $field[1] ) {
			'textarea' => sanitize_textarea_field( $value ),
			'email'    => sanitize_email( $value ),
			'number'   => '' === $value ? '' : (string) min( 3650, max( 1, absint( $value ) ) ),
			'url'      => esc_url_raw( $value, array( 'https' ) ),
			'checkbox' => $value ? '1' : '',
			'image'    => wp_attachment_is_image( absint( $value ) ) ? (string) absint( $value ) : '',
			default    => sanitize_text_field( $value ),
		};
	}
	return $clean;
}

add_action( 'admin_init', static function () {
	register_setting( 'lucena_settings', 'lucena_settings', array( 'type' => 'array', 'sanitize_callback' => 'lucena_sanitize_settings', 'default' => array() ) );
} );

add_action( 'admin_menu', static function () {
	add_menu_page( 'Website Settings', 'Website Settings', 'manage_lucena_settings', 'lucena-settings', 'lucena_settings_page', 'dashicons-admin-settings', 24 );
} );

function lucena_settings_page(): void {
	if ( ! current_user_can( 'manage_lucena_settings' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>Website Settings</h1>';
	settings_errors( 'lucena_settings' );
	echo '<form method="post" action="options.php"><table class="form-table" role="presentation">';
	settings_fields( 'lucena_settings' );
	foreach ( lucena_settings_fields() as $key => list( $label, $type, $help ) ) {
		$value = lucena_setting( $key );
		$attrs = sprintf( 'id="lucena-%1$s" name="lucena_settings[%1$s]"%2$s', esc_attr( $key ), $help ? ' aria-describedby="lucena-' . esc_attr( $key ) . '-help"' : '' );
		printf( '<tr><th scope="row"><label for="lucena-%s">%s</label></th><td>', esc_attr( $key ), esc_html( $label ) );
		// $attrs is escaped above.
		if ( 'textarea' === $type ) {
			echo '<textarea class="large-text" rows="4" ' . $attrs . '>' . esc_textarea( $value ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'image' === $type ) {
			$preview = $value ? wp_get_attachment_image_url( (int) $value, 'thumbnail' ) : '';
			echo '<input type="hidden" ' . $attrs . ' value="' . esc_attr( $value ) . '"><img data-seal src="' . esc_url( $preview ) . '" alt="" width="96" height="96"' . ( $preview ? '' : ' hidden' ) . '><p><button type="button" class="button" data-seal-pick>Choose image</button> <button type="button" class="button-link" data-seal-clear>Remove</button></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'checkbox' === $type ) {
			echo '<input type="checkbox" value="1" ' . $attrs . checked( $value, '1', false ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<input class="regular-text" type="' . esc_attr( $type ) . '" ' . $attrs . ' value="' . esc_attr( $value ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $help ) {
			printf( '<p class="description" id="lucena-%s-help">%s</p>', esc_attr( $key ), esc_html( $help ) );
		}
		echo '</td></tr>';
	}
	echo '</table>';
	submit_button();
	echo '</form>';
	do_action( 'lucena_settings_after' );
	echo '</div>';
}

add_filter( 'option_page_capability_lucena_settings', static fn() => 'manage_lucena_settings' );

/** Media picker for the seal. */
add_action( 'admin_enqueue_scripts', static function ( $hook ) {
	if ( 'toplevel_page_lucena-settings' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_add_inline_script( 'media-editor', "document.addEventListener('DOMContentLoaded',()=>{const input=document.getElementById('lucena-seal'),img=document.querySelector('[data-seal]');const set=(id,url)=>{input.value=id;img.src=url;img.hidden=!url;};document.querySelector('[data-seal-pick]').addEventListener('click',()=>{const frame=wp.media({title:'Choose the official seal',library:{type:'image'},multiple:false});frame.on('select',()=>{const a=frame.state().get('selection').first().toJSON();set(a.id,a.url);});frame.open();});document.querySelector('[data-seal-clear]').addEventListener('click',()=>set('',''));});" );
} );

/** Hotlines as [name, number] pairs. */
function lucena_hotlines(): array {
	$rows = array();
	foreach ( preg_split( '/\R/', lucena_setting( 'hotlines' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( 2 === count( $parts ) && '' !== $parts[0] && '' !== $parts[1] ) {
			$rows[] = $parts;
		}
	}
	return $rows;
}

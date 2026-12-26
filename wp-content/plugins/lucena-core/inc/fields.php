<?php
/**
 * Editing fields (Advanced Custom Fields). Values are read with get_post_meta(),
 * so the public site keeps working if ACF is ever switched off.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

function lucena_register_fields(): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	$group = static function ( string $key, string $title, string $type, array $fields ) {
		acf_add_local_field_group( array(
			'key'      => 'group_' . $key,
			'title'    => $title,
			'fields'   => $fields,
			'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => $type ) ) ),
			'position' => 'acf_after_title',
			'style'    => 'default',
		) );
	};
	$field = static fn( string $name, string $label, string $type, string $help = '', array $extra = array() ) => array_merge(
		array( 'key' => 'field_lucena_' . $name, 'name' => $name, 'label' => $label, 'type' => $type, 'instructions' => $help ),
		$extra
	);
	$popup_only = array( 'conditional_logic' => array( array( array( 'field' => 'field_lucena_ann_display', 'operator' => '==', 'value' => 'popup' ) ) ) );

	$group( 'lucena_document', 'Document details', 'lucena_document', array(
		$field( 'doc_file', 'File', 'file', 'Upload the final signed copy. PDF is best. Maximum 20 MB.', array( 'required' => 1, 'return_format' => 'id', 'mime_types' => 'pdf,doc,docx,xls,xlsx,csv', 'max_size' => 20 ) ),
		$field( 'doc_date', 'Publication date', 'date_picker', 'The date on the document.', array( 'required' => 1, 'display_format' => 'F j, Y', 'return_format' => 'Ymd', 'wrapper' => array( 'width' => 50 ) ) ),
		$field( 'doc_year', 'Document year', 'number', 'The year the document covers.', array( 'required' => 1, 'min' => 1960, 'max' => 2100, 'wrapper' => array( 'width' => 50 ) ) ),
		$field( 'doc_office', 'Issuing office', 'text', 'Full office name.' ),
	) );

	$group( 'lucena_announcement', 'Where and when to show it', 'lucena_announcement', array(
		$field( 'ann_display', 'Show as', 'radio', '', array( 'choices' => array( 'bar' => 'Bar at the top of every page', 'popup' => 'Welcome pop-up on the homepage' ), 'default_value' => 'bar', 'layout' => 'vertical' ) ),
		$field( 'ann_start', 'Start date', 'date_picker', 'Leave empty to start now.', array( 'display_format' => 'F j, Y', 'return_format' => 'Ymd', 'wrapper' => array( 'width' => 50 ) ) ),
		$field( 'ann_end', 'End date', 'date_picker', 'Last day it shows. Leave empty to keep it on.', array( 'display_format' => 'F j, Y', 'return_format' => 'Ymd', 'wrapper' => array( 'width' => 50 ) ) ),
		$field( 'ann_button', 'Button text', 'text', 'Optional, for example "Read the advisory".', array( 'maxlength' => 40, 'wrapper' => array( 'width' => 50 ) ) ),
		$field( 'ann_link', 'Button link', 'text', 'A page on this site (/news/) or a full web address.', array( 'wrapper' => array( 'width' => 50 ) ) ),
		$field( 'ann_label', 'Small label above the heading', 'text', 'For example "Message from the Mayor".', array( 'maxlength' => 60 ) + $popup_only ),
		$field( 'ann_signature', 'Name and position', 'text', 'Shown under the message. Use the approved name and title.', $popup_only ),
		$field( 'ann_frequency', 'How often each visitor sees it', 'select', '', array( 'choices' => array( 'week' => 'Once a week', 'day' => 'Once a day', 'session' => 'Once per visit', 'once' => 'Only once' ), 'default_value' => 'week' ) + $popup_only ),
	) );
}
add_action( 'acf/init', 'lucena_register_fields' );

/** Only accept safe links in the announcement button field. */
add_filter( 'acf/validate_value/name=ann_link', static function ( $valid, $value ) {
	if ( true !== $valid || '' === (string) $value ) {
		return $valid;
	}
	return preg_match( '#^(/(?!/)|https://|tel:|mailto:)#', $value ) ? true : 'Start the link with / or https://';
}, 10, 2 );

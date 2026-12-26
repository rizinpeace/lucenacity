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

	$half = array( 'wrapper' => array( 'width' => 50 ) );
	$group( 'lucena_official', 'Official details', 'lucena_official', array(
		$field( 'off_position', 'Position', 'text', 'For example "City Councilor".', array( 'required' => 1 ) + $half ),
		$field( 'off_branch', 'Where to show', 'select', '', array( 'choices' => lucena_branches(), 'required' => 1 ) + $half ),
		$field( 'off_committees', 'Committees or responsibilities', 'textarea', 'One per line.', array( 'rows' => 4 ) ),
		$field( 'off_term', 'Term of office', 'text', 'For example "2025 to 2028".', $half ),
		$field( 'off_email', 'Official email', 'email', 'A government address, never a personal one.', $half ),
	) );
	$group( 'lucena_office', 'Office details', 'lucena_office', array(
		$field( 'ofc_head', 'Head of office', 'text', 'Approved name.', $half ),
		$field( 'ofc_head_title', 'Position of the head', 'text', '', $half ),
		$field( 'ofc_services', 'Services', 'textarea', 'One per line.', array( 'rows' => 5 ) ),
		$field( 'ofc_location', 'Location', 'text', 'Building, floor and room.' ),
		$field( 'ofc_phone', 'Phone', 'text', '', $half ),
		$field( 'ofc_email', 'Email', 'email', '', $half ),
	) );
	$group( 'lucena_event', 'Event details', 'lucena_event', array(
		$field( 'evt_start', 'First day', 'date_picker', '', array( 'required' => 1, 'display_format' => 'F j, Y', 'return_format' => 'Ymd' ) + $half ),
		$field( 'evt_end', 'Last day', 'date_picker', 'Leave empty for a one-day event.', array( 'display_format' => 'F j, Y', 'return_format' => 'Ymd' ) + $half ),
		$field( 'evt_time', 'Time', 'text', 'For example "8:00 AM to 12:00 PM".', $half ),
		$field( 'evt_venue', 'Venue', 'text', '', $half ),
	) );
	$group( 'lucena_place', 'Place details', 'lucena_place', array(
		$field( 'plc_type', 'Type', 'radio', '', array( 'choices' => array( 'barangay' => 'Barangay', 'landmark' => 'Landmark' ), 'default_value' => 'barangay', 'required' => 1, 'layout' => 'horizontal' ) ),
		$field( 'plc_address', 'Address', 'text', 'For a barangay, the barangay hall.' ),
		$field( 'plc_phone', 'Phone', 'text', '', $half ),
		$field( 'plc_map', 'Map link', 'url', 'Paste the share link from an online map.', $half ),
	) );
}
add_action( 'acf/init', 'lucena_register_fields' );

function lucena_branches(): array {
	return array( 'mayor' => 'City Mayor', 'vice-mayor' => 'City Vice Mayor', 'sanggunian' => 'Sangguniang Panlungsod', 'other' => 'Other officials' );
}

/** Only accept safe links in the announcement button field. */
add_filter( 'acf/validate_value/name=ann_link', static function ( $valid, $value ) {
	if ( true !== $valid || '' === (string) $value ) {
		return $valid;
	}
	return preg_match( '#^(/(?!/)|https://|tel:|mailto:)#', $value ) ? true : 'Start the link with / or https://';
}, 10, 2 );

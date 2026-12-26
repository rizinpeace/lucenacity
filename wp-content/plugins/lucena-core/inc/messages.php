<?php
/**
 * Contact form: validation, safe storage, notification and retention.
 * A message is always stored first, so a mail failure never loses it.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
	register_post_type( 'lucena_message', array(
		'labels'       => array( 'name' => 'Messages', 'singular_name' => 'Message', 'edit_item' => 'Message', 'not_found' => 'No messages yet', 'search_items' => 'Search messages' ),
		'public'       => false,
		'show_ui'      => true,
		'show_in_rest' => false,
		'menu_icon'    => 'dashicons-email',
		'menu_position' => 30,
		'supports'     => array( '' ),
		'map_meta_cap' => false,
		'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'read_private_posts', 'delete_posts' ), 'read_lucena_messages' ) + array( 'publish_posts' => 'do_not_allow', 'create_posts' => 'do_not_allow' ),
	) );
	if ( ! wp_next_scheduled( 'lucena_daily' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lucena_daily' );
	}
} );

function lucena_message_topics(): array {
	return array( 'general' => 'General question', 'business' => 'Business question', 'feedback' => 'Feedback or complaint', 'information' => 'Request for information' );
}

/** Check a submission. Returns [clean values, errors by field]. */
function lucena_validate_message( array $input ): array {
	$get    = static fn( string $key ) => isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? wp_check_invalid_utf8( wp_unslash( $input[ $key ] ) ) : '';
	$clean  = array(
		'name'    => sanitize_text_field( $get( 'lc_name' ) ),
		'email'   => trim( $get( 'lc_email' ) ),
		'phone'   => sanitize_text_field( $get( 'lc_phone' ) ),
		'topic'   => sanitize_key( $get( 'lc_topic' ) ),
		'message' => trim( sanitize_textarea_field( $get( 'lc_message' ) ) ),
		'consent' => '1' === $get( 'lc_consent' ),
	);
	$errors = array();
	if ( '' === $clean['name'] ) {
		$errors['name'] = 'Enter your name.';
	} elseif ( mb_strlen( $clean['name'] ) > 100 ) {
		$errors['name'] = 'Use 100 characters or fewer for your name.';
	}
	if ( '' === $clean['email'] ) {
		$errors['email'] = 'Enter your email address.';
	} elseif ( ! is_email( $clean['email'] ) || mb_strlen( $clean['email'] ) > 190 ) {
		$errors['email'] = 'Enter an email address in the format name@example.com.';
		$clean['email']  = sanitize_text_field( $clean['email'] );
	}
	if ( '' !== $clean['phone'] && ( ! preg_match( '/^\+?[\d\s().-]{7,25}$/', $clean['phone'] ) || strlen( preg_replace( '/\D/', '', $clean['phone'] ) ) < 7 ) ) {
		$errors['phone'] = 'Enter a phone number using digits, such as 0917 000 0000, or leave it empty.';
	}
	if ( ! isset( lucena_message_topics()[ $clean['topic'] ] ) ) {
		$errors['topic'] = 'Choose what your message is about.';
	}
	$length = mb_strlen( $clean['message'] );
	if ( $length < 10 ) {
		$errors['message'] = $length ? 'Add a little more detail, at least 10 characters.' : 'Enter your message.';
	} elseif ( $length > 3000 ) {
		$errors['message'] = sprintf( 'Shorten your message to 3,000 characters. It has %s.', number_format_i18n( $length ) );
	}
	if ( ! $clean['consent'] ) {
		$errors['consent'] = 'Tick the box so we can use your details to reply.';
	}
	return array( $clean, $errors );
}

/** Signed time stamp: rejects forms sent faster than a person could, and forged ones. */
function lucena_form_stamp( ?int $time = null ): string {
	$time = $time ?? time();
	return $time . '.' . substr( wp_hash( 'lucena-form-' . $time ), 0, 20 );
}
function lucena_form_stamp_ok( string $stamp ): bool {
	$time = (int) strtok( $stamp, '.' );
	return hash_equals( lucena_form_stamp( $time ), $stamp ) && time() - $time >= 3 && time() - $time < DAY_IN_SECONDS;
}

/** Process one submission. Returns [ok, reference, errors, values]. */
function lucena_process_message( array $input ): array {
	list( $clean, $errors ) = lucena_validate_message( $input );
	$fail   = static fn( array $errors ) => array( 'ok' => false, 'reference' => '', 'errors' => $errors, 'values' => $clean );
	$string = static fn( string $key ) => isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? wp_unslash( $input[ $key ] ) : '';
	if ( ! wp_verify_nonce( $string( '_lcnonce' ), 'lucena_message' ) ) {
		return $fail( array( 'form' => 'This page was open for too long. Please send your message again.' ) );
	}
	if ( $errors ) {
		return $fail( $errors );
	}
	if ( '' !== $string( 'lc_website' ) || ! lucena_form_stamp_ok( $string( 'lc_stamp' ) ) ) {
		return $fail( array( 'form' => 'We could not accept that message. Please wait a few seconds and try again.' ) );
	}

	// The same message twice in ten minutes counts once.
	$twin = 'lucena_dup_' . substr( wp_hash( strtolower( $clean['email'] ) . '|' . $clean['topic'] . '|' . $clean['message'] ), 0, 24 );
	$old  = get_transient( $twin );
	if ( $old ) {
		return array( 'ok' => true, 'reference' => $old, 'errors' => array(), 'values' => array() );
	}
	// Hourly limits: 5 messages per email address, 30 per connection, because many phones share one internet address.
	// Only one-way hashes are kept.
	$limits = array(
		'lucena_rate_' . substr( wp_hash( 'mail' . strtolower( $clean['email'] ) ), 0, 24 ) => 5,
		'lucena_rate_' . substr( wp_hash( 'ip' . ( $_SERVER['REMOTE_ADDR'] ?? '' ) ), 0, 24 ) => 30, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	);
	foreach ( $limits as $key => $most ) {
		if ( (int) get_transient( $key ) >= $most ) {
			return $fail( array( 'form' => 'Too many messages were sent in a short time. Please try again in an hour.' ) );
		}
	}

	$reference = 'LC-' . wp_date( 'Ymd' ) . '-' . strtoupper( wp_generate_password( 5, false ) );
	$id        = wp_insert_post( array( 'post_type' => 'lucena_message', 'post_status' => 'private', 'post_title' => $reference, 'post_content' => wp_slash( $clean['message'] ) ), true );
	if ( is_wp_error( $id ) || ! $id ) {
		return $fail( array( 'form' => 'Your message could not be saved. Please try again later.' ) );
	}
	foreach ( array( 'name', 'email', 'phone', 'topic' ) as $key ) {
		update_post_meta( $id, "msg_$key", wp_slash( $clean[ $key ] ) );
	}
	set_transient( $twin, $reference, 10 * MINUTE_IN_SECONDS );
	foreach ( array_keys( $limits ) as $key ) {
		set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );
	}
	lucena_notify_message( $id );
	if ( '1' === lucena_setting( 'form_confirm' ) ) {
		lucena_send_mail( $clean['email'], "We received your message ($reference)", 'Thank you for writing to the City Government of Lucena. Keep this reference number in case you need to follow up.', array( 'Reference number' => $reference, 'About' => lucena_message_topics()[ $clean['topic'] ], 'Received' => wp_date( 'F j, Y g:i A' ) ), 'You received this because your address was entered in the contact form on the city website. If that wasn’t you, please ignore it.' );
	}
	return array( 'ok' => true, 'reference' => $reference, 'errors' => array(), 'values' => array() );
}

/** Email a stored message to the right office and record what happened. */
function lucena_notify_message( int $id ): string {
	$post  = get_post( $id );
	$meta  = static fn( string $key ) => (string) get_post_meta( $id, "msg_$key", true );
	$topic = $meta( 'topic' );
	$to    = 'business' === $topic && lucena_setting( 'form_to_business' ) ? lucena_setting( 'form_to_business' ) : lucena_setting( 'form_to' );
	if ( ! is_email( $to ) ) {
		$status = 'none';
	} else {
		$rows   = array_filter( array( 'Reference number' => $post->post_title, 'About' => lucena_message_topics()[ $topic ] ?? $topic, 'Name' => $meta( 'name' ), 'Email' => $meta( 'email' ), 'Phone' => $meta( 'phone' ), 'Message' => $post->post_content, 'Received' => get_the_date( 'F j, Y g:i A', $post ) ) );
		$status = lucena_send_mail( $to, "Website message {$post->post_title}", 'A new message was sent through the city website. Reply to this email to answer the sender.', $rows, 'This email contains personal information. Handle it under the Data Privacy Act of 2012.', $meta( 'email' ) ) ? 'handed' : 'failed';
	}
	update_post_meta( $id, 'msg_status', $status );
	return $status;
}

function lucena_message_status( int $id ): string {
	return array( 'handed' => 'Handed to mail server', 'failed' => 'Email failed', 'none' => 'No inbox set' )[ get_post_meta( $id, 'msg_status', true ) ] ?? 'Unknown';
}

/** Receive the form. Works with and without JavaScript. */
add_action( 'template_redirect', static function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['lucena_message'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked in lucena_process_message().
		return;
	}
	nocache_headers();
	$result = lucena_process_message( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
	$url    = add_query_arg( array( 'sent' => $result['reference'], 'k' => substr( wp_hash( $result['reference'] ), 0, 12 ) ), get_permalink() ) . '#message';
	if ( str_contains( $_SERVER['HTTP_ACCEPT'] ?? '', 'application/json' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		wp_send_json( array( 'ok' => $result['ok'], 'errors' => $result['errors'], 'next' => $result['ok'] ? $url : '' ), $result['ok'] ? 200 : 422 );
	}
	if ( $result['ok'] ) {
		wp_safe_redirect( $url, 303 );
		exit;
	}
	$GLOBALS['lucena_message_result'] = $result;
}, 5 );

/** The reference number to confirm, only if this site issued it. */
function lucena_sent_reference(): string {
	// phpcs:disable WordPress.Security.NonceVerification
	$ref = isset( $_GET['sent'] ) && is_string( $_GET['sent'] ) ? sanitize_text_field( wp_unslash( $_GET['sent'] ) ) : '';
	$key = isset( $_GET['k'] ) && is_string( $_GET['k'] ) ? sanitize_text_field( wp_unslash( $_GET['k'] ) ) : '';
	// phpcs:enable
	return $ref && hash_equals( substr( wp_hash( $ref ), 0, 12 ), $key ) ? $ref : '';
}

/** Delete old messages every day. */
add_action( 'lucena_daily', static function () {
	$days = (int) lucena_setting( 'form_days', '365' );
	$old  = get_posts( array( 'post_type' => 'lucena_message', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 200, 'date_query' => array( array( 'before' => "$days days ago" ) ) ) );
	foreach ( $old as $id ) {
		wp_delete_post( $id, true );
	}
} );

// Messages in the dashboard: read, resend, delete. No editing.
add_filter( 'manage_lucena_message_posts_columns', static fn() => array( 'cb' => '<input type="checkbox">', 'title' => 'Reference', 'from' => 'From', 'topic' => 'About', 'status' => 'Email', 'date' => 'Received' ) );
add_action( 'manage_lucena_message_posts_custom_column', static function ( $column, $id ) {
	echo esc_html( match ( $column ) {
		'from'   => get_post_meta( $id, 'msg_name', true ),
		'topic'  => lucena_message_topics()[ get_post_meta( $id, 'msg_topic', true ) ] ?? '',
		'status' => lucena_message_status( $id ),
		default  => '',
	} );
}, 10, 2 );
add_action( 'add_meta_boxes_lucena_message', static function () {
	remove_meta_box( 'submitdiv', 'lucena_message', 'side' );
	remove_meta_box( 'slugdiv', 'lucena_message', 'normal' );
	add_meta_box( 'lucena-message', 'Message', static function ( $post ) {
		$meta = static fn( string $key ) => (string) get_post_meta( $post->ID, "msg_$key", true );
		echo '<h2 style="padding:0;font-size:1.3em">' . esc_html( $post->post_title ) . '</h2><table class="widefat striped"><tbody>';
		foreach ( array( 'Name' => $meta( 'name' ), 'Email' => $meta( 'email' ), 'Phone' => $meta( 'phone' ), 'About' => lucena_message_topics()[ $meta( 'topic' ) ] ?? '', 'Received' => get_the_date( 'F j, Y g:i A', $post ), 'Email status' => lucena_message_status( $post->ID ), 'Message' => $post->post_content ) as $label => $value ) {
			echo '<tr><th scope="row" style="width:140px">' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( $value ) ) . '</td></tr>';
		}
		echo '</tbody></table><p><a class="button button-primary" href="mailto:' . esc_attr( rawurlencode( $meta( 'email' ) ) . '?subject=' . rawurlencode( 'Re: ' . $post->post_title ) ) . '">Reply by email</a> <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lucena_resend&id=' . $post->ID ), 'lucena_resend_' . $post->ID ) ) . '">Send to the office inbox again</a></p>';
	}, 'lucena_message', 'normal', 'high' );
} );
add_action( 'admin_post_lucena_resend', static function () {
	$id = absint( $_GET['id'] ?? 0 );
	check_admin_referer( 'lucena_resend_' . $id );
	if ( ! current_user_can( 'read_lucena_messages' ) || 'lucena_message' !== get_post_type( $id ) ) {
		wp_die( 'You cannot do this.', '', array( 'response' => 403 ) );
	}
	lucena_notify_message( $id );
	wp_safe_redirect( admin_url( "post.php?post=$id&action=edit" ) );
	exit;
} );
add_action( 'admin_notices', static function () {
	if ( ! current_user_can( 'read_lucena_messages' ) || ! in_array( get_current_screen()->id, array( 'dashboard', 'edit-lucena_message' ), true ) ) {
		return;
	}
	$failed = get_posts( array( 'post_type' => 'lucena_message', 'post_status' => 'private', 'meta_key' => 'msg_status', 'meta_value' => array( 'failed', 'none' ), 'meta_compare' => 'IN', 'fields' => 'ids', 'posts_per_page' => 50 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $failed ) {
		echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( _n( '%d website message has not been emailed to an office.', '%d website messages have not been emailed to an office.', count( $failed ), 'lucena-core' ), count( $failed ) ) ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=lucena_message' ) ) . '">Open Messages</a></p></div>';
	}
} );

// Let people get or remove their own messages through Tools > Export / Erase Personal Data.
function lucena_messages_by_email( string $email ): array {
	return get_posts( array( 'post_type' => 'lucena_message', 'post_status' => 'any', 'posts_per_page' => 100, 'meta_key' => 'msg_email', 'meta_value' => $email ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
}
add_filter( 'wp_privacy_personal_data_exporters', static function ( $list ) {
	$list['lucena-messages'] = array( 'exporter_friendly_name' => 'Website messages', 'callback' => static fn( $email ) => array( 'done' => true, 'data' => array_map( static fn( $post ) => array( 'group_id' => 'lucena-messages', 'group_label' => 'Website messages', 'item_id' => "message-{$post->ID}", 'data' => array( array( 'name' => 'Reference', 'value' => $post->post_title ), array( 'name' => 'Name', 'value' => get_post_meta( $post->ID, 'msg_name', true ) ), array( 'name' => 'Phone', 'value' => get_post_meta( $post->ID, 'msg_phone', true ) ), array( 'name' => 'Message', 'value' => $post->post_content ) ) ), lucena_messages_by_email( $email ) ) ) );
	return $list;
} );
add_filter( 'wp_privacy_personal_data_erasers', static function ( $list ) {
	$list['lucena-messages'] = array( 'eraser_friendly_name' => 'Website messages', 'callback' => static function ( $email ) {
		$posts = lucena_messages_by_email( $email );
		foreach ( $posts as $post ) {
			wp_delete_post( $post->ID, true );
		}
		return array( 'items_removed' => count( $posts ), 'items_retained' => false, 'messages' => array(), 'done' => count( $posts ) < 100 );
	} );
	return $list;
} );

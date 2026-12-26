<?php
/**
 * Email sending. SMTP details are read from wp-config.php only:
 *
 *   define( 'LUCENA_SMTP_HOST', '...' );
 *   define( 'LUCENA_SMTP_PORT', 465 );          // 465 for SSL, 587 for TLS.
 *   define( 'LUCENA_SMTP_USER', '...' );        // Also the From address.
 *   define( 'LUCENA_SMTP_PASS', '...' );
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

function lucena_smtp_ready(): bool {
	foreach ( array( 'HOST', 'PORT', 'USER', 'PASS' ) as $part ) {
		if ( ! defined( "LUCENA_SMTP_$part" ) || ! constant( "LUCENA_SMTP_$part" ) ) {
			return false;
		}
	}
	return true;
}

add_action( 'phpmailer_init', static function ( $mailer ) {
	if ( ! lucena_smtp_ready() ) {
		return;
	}
	$mailer->isSMTP();
	$mailer->Host       = LUCENA_SMTP_HOST;
	$mailer->Port       = (int) LUCENA_SMTP_PORT;
	$mailer->SMTPAuth   = true;
	$mailer->Username   = LUCENA_SMTP_USER;
	$mailer->Password   = LUCENA_SMTP_PASS;
	$mailer->SMTPSecure = 465 === (int) LUCENA_SMTP_PORT ? 'ssl' : 'tls';
	$mailer->Timeout    = 15;
	$mailer->SMTPDebug  = 0;
} );
add_filter( 'wp_mail_from', static fn( $from ) => lucena_smtp_ready() && is_email( LUCENA_SMTP_USER ) ? LUCENA_SMTP_USER : $from );
add_filter( 'wp_mail_from_name', static fn() => 'City Government of Lucena' );

/** Record why sending failed, without addresses or message content. */
add_action( 'wp_mail_failed', static function ( WP_Error $error ) {
	$reason = preg_replace( '/[^\s<>"\']+@[^\s<>"\']+/', '[address]', wp_strip_all_tags( $error->get_error_message() ) );
	update_option( 'lucena_mail_error', array( 'time' => time(), 'reason' => mb_substr( $reason, 0, 200 ) ), false );
} );

/**
 * Send a branded email with HTML and plain-text versions.
 *
 * @param array $rows Label => value pairs. Values are plain text.
 */
function lucena_send_mail( string $to, string $subject, string $intro, array $rows, string $footer, string $reply_to = '' ): bool {
	$html = '';
	$text = $intro . "\n\n";
	foreach ( $rows as $label => $value ) {
		$html .= '<tr><td style="padding:12px 0;border-top:1px solid #D8DEEF"><div style="font-size:13px;color:#525A7A">' . esc_html( $label ) . '</div><div style="font-size:16px;color:#1B2140">' . nl2br( esc_html( $value ) ) . '</div></td></tr>';
		$text .= "$label: $value\n\n";
	}
	$text .= $footer;
	$body  = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( $subject ) . '</title></head><body style="margin:0;background:#F1F4FC;font-family:Poppins,Arial,sans-serif;line-height:1.6"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden"><tr><td style="background:#0C1670;color:#ffffff;padding:20px 28px;font-size:18px;font-weight:bold">City Government of Lucena</td></tr><tr><td style="padding:28px"><p style="margin:0 0 20px;font-size:16px;color:#1B2140">' . esc_html( $intro ) . '</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $html . '</table></td></tr><tr><td style="padding:20px 28px;background:#FBFAEC;font-size:13px;color:#525A7A">' . esc_html( $footer ) . '</td></tr></table></td></tr></table></body></html>';
	$plain = static function ( $mailer ) use ( $text ) {
		$mailer->AltBody = $text;
	};
	add_action( 'phpmailer_init', $plain );
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( $reply_to && is_email( $reply_to ) ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}
	$sent = wp_mail( $to, $subject, $body, $headers );
	remove_action( 'phpmailer_init', $plain );
	return $sent;
}

/** Email status and test button on the Website Settings screen. */
add_action( 'lucena_settings_after', static function () {
	$error = get_option( 'lucena_mail_error' );
	echo '<hr><h2>Email sending</h2><p>' . ( lucena_smtp_ready() ? 'A sending mailbox is set up on the server.' : '<strong>No sending mailbox is set up yet.</strong> Messages are kept under Messages, but emails may not arrive. Ask your administrator to add the mailbox details.' ) . '</p>';
	if ( $error ) {
		echo '<p>Last failure: ' . esc_html( wp_date( 'F j, Y g:i A', $error['time'] ) . '. ' . $error['reason'] ) . '</p>';
	}
	if ( isset( $_GET['lucena_test'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$ok = 'sent' === $_GET['lucena_test']; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice inline notice-' . ( $ok ? 'success' : 'error' ) . '"><p>' . ( $ok ? 'The test was handed to the mail server. Check your inbox and spam folder to confirm that it arrived.' : 'The test could not be sent.' ) . '</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lucena_test_mail">';
	wp_nonce_field( 'lucena_test_mail' );
	submit_button( 'Send a test email to me', 'secondary', 'submit', false );
	echo '</form>';
} );
add_action( 'admin_post_lucena_test_mail', static function () {
	check_admin_referer( 'lucena_test_mail' );
	if ( ! current_user_can( 'manage_lucena_settings' ) ) {
		wp_die( 'You cannot do this.', '', array( 'response' => 403 ) );
	}
	$sent = lucena_send_mail( wp_get_current_user()->user_email, 'Website email test', 'This is a test from the city website.', array( 'Sent' => wp_date( 'F j, Y g:i A' ) ), 'If you can read this, the website can send email to this inbox.' );
	wp_safe_redirect( admin_url( 'admin.php?page=lucena-settings&lucena_test=' . ( $sent ? 'sent' : 'failed' ) ) );
	exit;
} );

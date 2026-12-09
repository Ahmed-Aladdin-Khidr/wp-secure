<?php
/** Brevo transactional email (free plan), with a 280/day cap and log fallback. Key from wp-admin or BREVO_API_KEY. */
defined( 'ABSPATH' ) || exit;

const WPS_MAIL_CAP = 280;

function wps_brevo_key() {
	return defined( 'BREVO_API_KEY' ) ? BREVO_API_KEY : (string) get_option( 'wps_brevo_key', '' );
}

function wps_mail_log( $to, $subject, $status ) {
	$log   = (array) get_option( 'wps_mail_log', array() );
	$log[] = array( current_time( 'mysql' ), md5( strtolower( $to ) ), $subject, $status );
	update_option( 'wps_mail_log', array_slice( $log, -200 ), false );
}

/** Returns 'sent', 'capped', 'no_key' or 'failed'. Never throws. */
function wps_send_mail( $to, $subject, $text ) {
	$day   = gmdate( 'Ymd' );
	$count = get_option( 'wps_mail_count', array( 'day' => $day, 'n' => 0 ) );
	if ( $count['day'] !== $day ) {
		$count = array( 'day' => $day, 'n' => 0 );
	}
	if ( $count['n'] >= WPS_MAIL_CAP ) {
		wps_mail_log( $to, $subject, 'capped' );
		return 'capped';
	}
	$payload = array(
		'sender'      => array( 'name' => 'Aladdin Secure', 'email' => get_option( 'wps_mail_from', get_option( 'admin_email' ) ) ),
		'to'          => array( array( 'email' => $to ) ),
		'subject'     => $subject,
		'textContent' => $text,
		'htmlContent' => wps_mail_html( $subject, $text ),
	);
	$key = wps_brevo_key();
	if ( defined( 'WPS_WORKER_URL' ) && defined( 'WPS_WORKER_SECRET' ) && get_option( 'wps_mail_via_worker' ) ) {
		$res = wp_remote_post( trailingslashit( WPS_WORKER_URL ) . 'mail', array( 'timeout' => 15, 'headers' => array( 'Content-Type' => 'application/json', 'X-WPS-Secret' => WPS_WORKER_SECRET ), 'body' => wp_json_encode( $payload ) ) );
	} elseif ( '' === $key ) {
		wps_mail_log( $to, $subject, 'no_key' );
		return 'no_key';
	} else {
		$res = wp_remote_post( 'https://api.brevo.com/v3/smtp/email', array( 'timeout' => 15, 'headers' => array( 'api-key' => $key, 'Content-Type' => 'application/json', 'accept' => 'application/json' ), 'body' => wp_json_encode( $payload ) ) );
	}
	$ok = ! is_wp_error( $res ) && wp_remote_retrieve_response_code( $res ) < 300;
	if ( $ok ) {
		++$count['n'];
		update_option( 'wps_mail_count', $count, false );
	}
	wps_mail_log( $to, $subject, $ok ? 'sent' : 'failed:' . ( is_wp_error( $res ) ? $res->get_error_code() : wp_remote_retrieve_response_code( $res ) ) );
	return $ok ? 'sent' : 'failed';
}

add_action( 'admin_menu', function () {
	add_options_page( 'Aladdin Secure', 'Aladdin Secure', 'manage_options', 'wps-settings', 'wps_settings_page' );
} );

function wps_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = '';
	if ( isset( $_POST['wps_save'] ) && check_admin_referer( 'wps_settings' ) ) {
		$k = trim( sanitize_text_field( wp_unslash( $_POST['wps_brevo_key'] ?? '' ) ) );
		if ( '' !== $k && false === strpos( $k, '•' ) ) {
			update_option( 'wps_brevo_key', $k, false );
		}
		if ( ! empty( $_POST['wps_clear_key'] ) ) {
			delete_option( 'wps_brevo_key' );
		}
		update_option( 'wps_mail_from', sanitize_email( wp_unslash( $_POST['wps_mail_from'] ?? '' ) ) );
		update_option( 'wps_mail_via_worker', empty( $_POST['wps_mail_via_worker'] ) ? 0 : 1 );
		$msg = 'Saved.';
	}
	if ( isset( $_POST['wps_test'] ) && check_admin_referer( 'wps_settings' ) ) {
		$msg = 'Test email: ' . wps_send_mail( wp_get_current_user()->user_email, 'Aladdin Secure test email', 'Brevo is connected.' );
	}
	$key    = wps_brevo_key();
	$masked = $key ? str_repeat( '•', 8 ) . substr( $key, -4 ) : '';
	$count  = get_option( 'wps_mail_count', array( 'day' => '', 'n' => 0 ) );
	$today  = gmdate( 'Ymd' ) === $count['day'] ? $count['n'] : 0;
	echo '<div class="wrap"><h1>Aladdin Secure</h1>' . ( $msg ? '<div class="notice notice-info"><p>' . esc_html( $msg ) . '</p></div>' : '' ) . '<form method="post">';
	wp_nonce_field( 'wps_settings' );
	echo '<table class="form-table"><tr><th>Brevo API key</th><td>';
	if ( defined( 'BREVO_API_KEY' ) ) {
		echo 'Set in wp-config.php (' . esc_html( $masked ) . ')';
	} else {
		echo '<input type="password" name="wps_brevo_key" class="regular-text" autocomplete="off" placeholder="' . esc_attr( $masked ?: 'paste key' ) . '"> <label><input type="checkbox" name="wps_clear_key"> remove</label>';
	}
	echo '</td></tr><tr><th>From address</th><td><input type="email" name="wps_mail_from" class="regular-text" value="' . esc_attr( get_option( 'wps_mail_from', '' ) ) . '"><p class="description">Must be a sender verified in Brevo.</p></td></tr>';
	echo '<tr><th>Send via Cloudflare Worker</th><td><label><input type="checkbox" name="wps_mail_via_worker" ' . checked( (bool) get_option( 'wps_mail_via_worker' ), true, false ) . '> Use if this host blocks outbound HTTP (key then lives as a Worker secret).</label></td></tr>';
	echo '<tr><th>Sent today</th><td>' . (int) $today . ' / ' . (int) WPS_MAIL_CAP . '</td></tr></table>';
	submit_button( 'Save', 'primary', 'wps_save', false );
	echo ' ';
	submit_button( 'Send test email', 'secondary', 'wps_test', false );
	echo '</form><h2>Recent mail log</h2><table class="widefat"><tr><th>Time</th><th>To (hash)</th><th>Subject</th><th>Status</th></tr>';
	foreach ( array_reverse( (array) get_option( 'wps_mail_log', array() ) ) as $l ) {
		echo '<tr><td>' . esc_html( implode( '</td><td>', array_map( 'strval', $l ) ) ) . '</td></tr>';
	}
	echo '</table></div>';
}

// Themed HTML email (table layout, inline styles): night header with lamp mark, parchment body, gold button for the first link.
function wps_mail_html( $subject, $text ) {
	$body = make_clickable( nl2br( esc_html( $text ) ) );
	$logo = esc_url( home_url( '/wp-content/themes/wp-secure-site/assets/brand/icon-192.png' ) );
	return '<!doctype html><html><body style="margin:0;background:#0b0b2b;padding:24px 0;font-family:Arial,sans-serif">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">'
		. '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%">'
		. '<tr><td align="center" style="padding:24px"><img src="' . $logo . '" width="64" height="64" alt="Aladdin Secure"><div style="font-family:Georgia,serif;font-size:22px;color:#f6d58a;margin-top:8px">Aladdin Secure</div></td></tr>'
		. '<tr><td style="background:#fbf6ea;border-radius:60px 60px 14px 14px;padding:40px 32px 28px;color:#1c1a3a;font-size:15px;line-height:1.6;border-top:3px solid #e7b54a">'
		. '<h1 style="font-family:Georgia,serif;font-size:20px;margin:0 0 16px;color:#1c1a3a">' . esc_html( $subject ) . '</h1>' . $body . '</td></tr>'
		. '<tr><td align="center" style="padding:20px;color:#cfcbe8;font-size:12px"><img src="' . esc_url( home_url( '/wp-content/themes/wp-secure-site/assets/brand/ahmed-96.webp' ) ) . '" width="48" height="48" alt="Ahmed Aladdin" style="border-radius:50%;border:2px solid #e7b54a;vertical-align:middle;margin-right:8px">Built by Ahmed Aladdin · <a href="https://aladdinpop.com/" style="color:#f6d58a">aladdinpop.com</a></td></tr>'
		. '</table></td></tr></table></body></html>';
}

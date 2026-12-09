<?php
/** Simple account signup: subscriber role, separate email opt-in with double opt-in. Shortcode: [wps_signup] */
defined( 'ABSPATH' ) || exit;

add_shortcode( 'wps_signup', function () {
	if ( is_user_logged_in() ) {
		return "<p>You are signed in. Your scans are saved to your account.</p>" . WPS_Scanner::history();
	}
	wp_enqueue_style( 'wps-scanner', plugins_url( 'assets/scanner.css', __FILE__ ), array(), '0.2.0' );
	wp_enqueue_script( 'wps-signup', plugins_url( 'assets/signup.js', __FILE__ ), array(), '0.2.0', true );
	wp_localize_script( 'wps-signup', 'WPSU', array( 'endpoint' => esc_url_raw( rest_url( 'wps/v1/signup' ) ) ) );
	return '<form class="wps-signup wps-card" novalidate><h2 class="wps-form-title">Create a free account</h2><p>Save your scans and get alerts when your score drops.</p>'
		. '<label class="wps-sm" for="wps-su-email">Email</label><input class="wps-email" id="wps-su-email" name="email" type="email" required maxlength="190">'
		. '<label class="wps-sm" for="wps-su-pass">Password (10+ characters)</label><input class="wps-email" id="wps-su-pass" name="password" type="password" required minlength="10" autocomplete="new-password">'
		. '<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>'
		. '<label class="wps-consent"><input type="checkbox" name="optin"> Yes, email me security tips and offers (optional, unsubscribe any time).</label>'
		. '<label class="wps-consent"><input type="checkbox" name="terms" required> I agree to the <a href="' . esc_url( home_url( '/privacy/' ) ) . '">Privacy</a> terms.</label>'
		. '<button type="submit" class="wps-btn">Create account</button><div class="wps-su-out" aria-live="polite"></div></form>';
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'wps/v1', '/signup', array(
		'methods' => 'POST', 'permission_callback' => '__return_true',
		'callback' => 'wps_signup_rest',
	) );
	register_rest_route( 'wps/v1', '/confirm', array(
		'methods' => 'GET', 'permission_callback' => '__return_true',
		'callback' => 'wps_confirm_rest',
	) );
} );

function wps_signup_rest( WP_REST_Request $r ) {
	if ( '' !== trim( (string) $r['website'] ) ) { // honeypot: pretend success
		return array( 'ok' => true, 'message' => 'Account created.' );
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	$key = 'wps_su_' . md5( $ip . wp_salt() );
	$n   = (int) get_transient( $key );
	if ( $n >= 3 ) {
		return new WP_Error( 'rate_limited', 'Too many signups from your network. Try again in an hour.', array( 'status' => 429 ) );
	}
	if ( true !== $r['terms'] ) {
		return new WP_Error( 'no_terms', 'Please accept the privacy terms.', array( 'status' => 400 ) );
	}
	$email = sanitize_email( (string) $r['email'] );
	$pass  = (string) $r['password'];
	if ( ! is_email( $email ) ) {
		return new WP_Error( 'bad_email', 'Enter a valid email.', array( 'status' => 400 ) );
	}
	if ( strlen( $pass ) < 10 ) {
		return new WP_Error( 'weak', 'Use at least 10 characters.', array( 'status' => 400 ) );
	}
	if ( email_exists( $email ) ) {
		return new WP_Error( 'exists', 'That email already has an account. Log in instead.', array( 'status' => 409 ) );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );
	$uid = wp_insert_user( array( 'user_login' => 'u_' . wp_generate_password( 10, false ), 'user_email' => $email, 'user_pass' => $pass, 'role' => 'subscriber', 'display_name' => strstr( $email, '@', true ) ) );
	if ( is_wp_error( $uid ) ) {
		return new WP_Error( 'fail', 'Could not create the account.', array( 'status' => 500 ) );
	}
	$optin = true === $r['optin'];
	update_user_meta( $uid, 'wps_optin', $optin ? 'pending' : 'no' );
	update_user_meta( $uid, 'wps_signup_at', current_time( 'mysql' ) );
	if ( wps_ga_cid( $r ) ) {
		update_user_meta( $uid, 'wps_ga_cid', wps_ga_cid( $r ) );
	}
	$msg = 'Account created. You can log in now.';
	if ( $optin ) {
		$tok = wp_generate_password( 32, false );
		update_user_meta( $uid, 'wps_optin_token', wp_hash( $tok ) );
		$link = add_query_arg( array( 'u' => $uid, 't' => $tok ), rest_url( 'wps/v1/confirm' ) );
		$st   = wps_send_mail( $email, 'Confirm your Aladdin Secure emails', "Click to confirm you want security tips and offers:\n\n$link\n\nIgnore this email if it wasn't you." );
		$sent = 'sent' === $st;
		update_user_meta( $uid, 'wps_optin_mail', $st );
		$msg .= $sent ? ' Check your inbox to confirm email updates.' : ' (We could not send the confirmation email right now; email updates stay off until confirmed.)';
	}
	wp_set_current_user( $uid );
	wp_set_auth_cookie( $uid, true );
	return array( 'ok' => true, 'message' => $msg, 'user_id' => wps_ga_uid( $uid ) );
}

function wps_confirm_rest( WP_REST_Request $r ) {
	$uid = (int) $r['u'];
	$h   = get_user_meta( $uid, 'wps_optin_token', true );
	if ( $h && hash_equals( $h, wp_hash( (string) $r['t'] ) ) ) {
		update_user_meta( $uid, 'wps_optin', 'confirmed' );
		update_user_meta( $uid, 'wps_optin_confirmed_at', current_time( 'mysql' ) );
		delete_user_meta( $uid, 'wps_optin_token' );
		wp_safe_redirect( home_url( '/account/?confirmed=1' ) );
		exit;
	}
	return new WP_Error( 'bad_token', 'This link is invalid or already used.', array( 'status' => 400 ) );
}

// Admin: consent columns on Users list + filter.
add_filter( 'manage_users_columns', function ( $c ) {
	$c['wps_optin']  = 'Email opt-in';
	$c['wps_signup'] = 'Signed up';
	return $c;
} );
add_filter( 'manage_users_custom_column', function ( $v, $col, $uid ) {
	if ( 'wps_optin' === $col ) {
		$s = get_user_meta( $uid, 'wps_optin', true );
		$m = get_user_meta( $uid, 'wps_optin_mail', true );
		return esc_html( ( $s ?: '-' ) . ( 'pending' === $s && $m ? " (mail $m)" : '' ) );
	}
	if ( 'wps_signup' === $col ) {
		return esc_html( get_user_meta( $uid, 'wps_signup_at', true ) ?: '-' );
	}
	return $v;
}, 10, 3 );
add_action( 'admin_menu', function () {
	add_users_page( 'Scanner signups', 'Scanner signups', 'manage_options', 'users.php?role=subscriber' );
} );
// Subscribers stay out of wp-admin.
add_action( 'admin_init', function () {
	if ( ! wp_doing_ajax() && current_user_can( 'subscriber' ) && ! current_user_can( 'edit_posts' ) ) {
		wp_safe_redirect( home_url( '/account/' ) );
		exit;
	}
} );
add_filter( 'show_admin_bar', function ( $s ) { return current_user_can( 'edit_posts' ) ? $s : false; } );

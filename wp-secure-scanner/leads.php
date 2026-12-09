<?php
/** Contact form -> "Lead" CPT. Shortcode: [wps_contact] */
defined( 'ABSPATH' ) || exit;


add_action( 'init', function () {
	register_post_type( 'wps_lead', array(
		'label' => 'Leads', 'labels' => array( 'singular_name' => 'Lead' ), 'public' => false, 'show_ui' => true,
		'menu_icon' => 'dashicons-email-alt', 'supports' => array( 'title', 'editor' ),
		'capabilities' => array( 'edit_post' => 'manage_options', 'read_post' => 'manage_options', 'delete_post' => 'manage_options', 'edit_posts' => 'manage_options', 'edit_others_posts' => 'manage_options', 'delete_posts' => 'manage_options', 'publish_posts' => 'manage_options', 'read_private_posts' => 'manage_options', 'create_posts' => 'do_not_allow' ),
		'map_meta_cap' => false,
	) );
} );

add_shortcode( 'wps_contact', function () {
	wp_enqueue_style( 'wps-scanner', plugins_url( 'assets/scanner.css', __FILE__ ), array(), '0.3.0' );
	wp_enqueue_script( 'wps-contact', plugins_url( 'assets/contact.js', __FILE__ ), array(), '0.3.0', true );
	wp_localize_script( 'wps-contact', 'WPSC', array( 'endpoint' => esc_url_raw( rest_url( 'wps/v1/contact' ) ), 'nonce' => wp_create_nonce( 'wps_contact' ) ) );
	$ico = function ( $i ) { return '<svg class="wps-fico" aria-hidden="true"><use href="' . esc_url( get_theme_file_uri( 'assets/icons.svg' ) ) . '#' . $i . '"/></svg>'; };
	$f = function ( $id, $label, $input, $icon ) use ( $ico ) {
		return '<div class="wps-field wps-float" data-m="carpet">' . $ico( $icon ) . $input . '<label for="wpsc-' . $id . '">' . $label . '</label><p class="wps-ferr" id="wpsc-' . $id . '-err" aria-live="polite"></p></div>';
	};
	$aside = '<aside class="wps-contact-aside" data-m="summon"><img src="' . esc_url( get_theme_file_uri( 'assets/brand/mark.svg' ) ) . '" width="88" height="88" alt="" class="wps-aside-lamp">'
		. '<div class="wps-me"><img class="wps-avatar wps-photo" src="/wp-content/themes/wp-secure-site/assets/brand/ahmed-96.webp" srcset="/wp-content/themes/wp-secure-site/assets/brand/ahmed-96.webp 96w, /wp-content/themes/wp-secure-site/assets/brand/ahmed-192.webp 192w" sizes="56px" width="56" height="56" alt="Ahmed Aladdin" loading="lazy"><div><strong>Built by Ahmed Aladdin</strong><span>WordPress developer</span></div></div>'
		. '<ul class="wps-trust"><li>I reply within one business day.</li><li>Fixed quote before any work starts.</li><li>Your message is used only to reply.</li></ul>'
		. '<p class="wps-aside-links"><a href="https://www.linkedin.com/in/ahmed-aladdin-3b52a81ab/" rel="me noopener" target="_blank">LinkedIn</a> · <a href="https://aladdinpop.com/" rel="me">aladdinpop.com</a></p></aside>';
	return '<div class="wps-contact-wrap wps-wide">' . $aside . '<form class="wps-contact wps-card" novalidate data-m="descend">'
		. '<h2 class="wps-form-title">Make your wish</h2>'
		. $f( 'name', 'Your name', '<input id="wpsc-name" name="name" required maxlength="100" autocomplete="name" placeholder=" " aria-describedby="wpsc-name-err">', 'crescent' )
		. $f( 'email', 'Email', '<input id="wpsc-email" name="email" type="email" required maxlength="190" autocomplete="email" placeholder=" " aria-describedby="wpsc-email-err">', 'key' )
		. $f( 'message', 'How can I help?', '<textarea id="wpsc-message" name="message" rows="6" required minlength="10" maxlength="4000" placeholder=" " aria-describedby="wpsc-message-err wpsc-count"></textarea>', 'lamp' )
		. '<p class="wps-count" id="wpsc-count" aria-live="off">0 / 4000</p>'
		. '<div class="wps-hp" aria-hidden="true"><label>Company<input name="company" tabindex="-1" autocomplete="off"></label></div>'
		. '<button type="submit" class="wps-btn wps-send"><span>Send my wish</span></button><p class="wps-note"><a href="' . esc_url( home_url( '/privacy/' ) ) . '">Privacy</a></p><div class="wps-cout" role="status" aria-live="polite"></div></form></div>';
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'wps/v1', '/contact', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => 'wps_contact_rest' ) );
} );

function wps_contact_validate( $d ) {
	$e = array();
	$name = trim( sanitize_text_field( (string) ( $d['name'] ?? '' ) ) );
	$mail = sanitize_email( (string) ( $d['email'] ?? '' ) );
	$msg  = trim( sanitize_textarea_field( (string) ( $d['message'] ?? '' ) ) );
	if ( strlen( $name ) < 2 || strlen( $name ) > 100 ) { $e['name'] = 'Please enter your name.'; }
	if ( ! is_email( $mail ) ) { $e['email'] = 'Please enter a valid email.'; }
	if ( strlen( $msg ) < 10 || strlen( $msg ) > 4000 ) { $e['message'] = 'Please write at least 10 characters.'; }
	return array( $e, compact( 'name', 'mail', 'msg' ) );
}

function wps_contact_rest( WP_REST_Request $r ) {
	$d = (array) $r->get_json_params();
	if ( ! wp_verify_nonce( (string) ( $d['nonce'] ?? '' ), 'wps_contact' ) ) {
		return new WP_Error( 'bad_nonce', 'Your session expired. Reload the page and try again.', array( 'status' => 403 ) );
	}
	if ( '' !== trim( (string) ( $d['company'] ?? '' ) ) ) {
		return array( 'ok' => true ); // honeypot
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	$key = 'wps_ct_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) ), 0, 40 );
	$n   = (int) get_transient( $key );
	if ( $n >= 3 ) {
		return new WP_Error( 'rate_limited', 'Too many messages. Please try again in an hour.', array( 'status' => 429 ) );
	}
	list( $err, $v ) = wps_contact_validate( $d );
	if ( $err ) {
		return new WP_Error( 'invalid', 'Please fix the highlighted fields.', array( 'status' => 400, 'fields' => $err ) );
	}
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );
	$id = wp_insert_post( array( 'post_type' => 'wps_lead', 'post_status' => 'private', 'post_title' => $v['name'], 'post_content' => $v['msg'] ), true );
	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'fail', 'Could not save your message. Please email us instead.', array( 'status' => 500 ) );
	}
	foreach ( array( 'name' => $v['name'], 'email' => $v['mail'], 'status' => 'new' ) as $k => $val ) {
		update_post_meta( $id, '_wps_' . $k, $val );
	}
	$a = wps_send_mail( get_option( 'admin_email' ), 'New lead: ' . $v['name'], "From: {$v['name']} <{$v['mail']}>\n\n{$v['msg']}\n\n" . admin_url( 'post.php?action=edit&post=' . $id ) );
	$u = wps_send_mail( $v['mail'], 'We got your message', "Hi {$v['name']},\n\nThanks for contacting Aladdin Secure. We reply within one business day.\n\nAladdin Secure" );
	wps_store_cid( $id, $r );
	update_post_meta( $id, '_wps_mail', "admin:$a user:$u" );
	return array( 'ok' => true, 'message' => 'Thanks! Your message is saved and we will reply within one business day.' );
}

add_filter( 'manage_wps_lead_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'date' => 'Date', 'title' => 'Name', 'email' => 'Email', 'lstatus' => 'Status' );
} );
add_action( 'manage_wps_lead_posts_custom_column', function ( $c, $id ) {
	$m = array( 'email' => '_wps_email', 'lstatus' => '_wps_status' );
	if ( isset( $m[ $c ] ) ) {
		$v = (string) get_post_meta( $id, $m[ $c ], true );
		echo esc_html( $v );
	}
}, 10, 2 );
add_action( 'add_meta_boxes_wps_lead', function () {
	add_meta_box( 'wps_lead_meta', 'Lead details', function ( $p ) {
		wp_nonce_field( 'wps_lead_status', 'wps_lead_nonce' );
		foreach ( array( 'email', 'mail' ) as $k ) {
			echo '<p><b>' . esc_html( ucfirst( $k ) ) . ':</b> ' . esc_html( (string) get_post_meta( $p->ID, '_wps_' . $k, true ) ) . '</p>';
		}
		$s = get_post_meta( $p->ID, '_wps_status', true );
		echo '<p><label><b>Status</b> <select name="wps_status">';
		foreach ( array( 'new', 'contacted', 'won', 'lost' ) as $o ) {
			echo '<option' . selected( $s, $o, false ) . '>' . esc_html( $o ) . '</option>';
		}
		echo '</select></label></p>';
	}, 'wps_lead', 'side' );
} );
add_action( 'save_post_wps_lead', function ( $id ) {
	if ( isset( $_POST['wps_status'], $_POST['wps_lead_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['wps_lead_nonce'] ), 'wps_lead_status' ) && current_user_can( 'manage_options' ) ) {
		update_post_meta( $id, '_wps_status', sanitize_key( $_POST['wps_status'] ) );
	}
} );

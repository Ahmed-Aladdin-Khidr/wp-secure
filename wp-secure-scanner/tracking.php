<?php
/**
 * GTM + GA4 tracking (consent mode v2), pseudonymous user_id, GA client_id on records.
 * Container id: option wps_gtm_id or constant WPS_GTM_ID. Nothing is output until it is set.
 * Emails never go to GA: user_id = HMAC of the WP user id; the mapping lives only in wp-admin (Users column).
 */
defined( 'ABSPATH' ) || exit;

function wps_gtm_id() {
	$id = defined( 'WPS_GTM_ID' ) ? WPS_GTM_ID : get_option( 'wps_gtm_id', '' );
	return preg_match( '/^GTM-[A-Z0-9]+$/', $id ) ? $id : '';
}
function wps_ga_uid( $uid = 0 ) {
	$uid = $uid ? $uid : get_current_user_id();
	return $uid ? 'u' . substr( hash_hmac( 'sha256', (string) $uid, wp_salt( 'auth' ) ), 0, 16 ) : '';
}
/** GA client id from the _ga cookie (GA1.1.123.456 -> 123.456), or from the request body ga_cid. */
function wps_tracking_disabled() {
	if ( isset( $_GET['ap_notrack'] ) && in_array( $_GET['ap_notrack'], array( '0', '1' ), true ) ) {
		return '1' === $_GET['ap_notrack'];
	}
	return isset( $_COOKIE['ap_tracking'] ) && is_string( $_COOKIE['ap_tracking'] )
		&& preg_match( '/^0\.(\d+)$/', $_COOKIE['ap_tracking'], $m )
		&& (float) $m[1] > microtime( true ) * 1000;
}
function wps_ga_cid( $r = null ) {
	if ( wps_tracking_disabled() ) { return ''; }
	$v = $r instanceof WP_REST_Request ? (string) $r->get_param( 'ga_cid' ) : '';
	if ( ! $v && isset( $_COOKIE['_ga'] ) && preg_match( '/^GA\d\.\d\.(\d+\.\d+)$/', wp_unslash( $_COOKIE['_ga'] ), $m ) ) {
		$v = $m[1];
	}
	return preg_match( '/^\d+\.\d+$/', $v ) ? $v : '';
}
function wps_store_cid( $post_id, $r = null ) {
	if ( wps_tracking_disabled() ) { return; }
	$c = wps_ga_cid( $r );
	if ( $c ) {
		update_post_meta( $post_id, '_wps_ga_cid', $c );
	}
	if ( get_current_user_id() ) {
		update_post_meta( $post_id, '_wps_ga_uid', wps_ga_uid() );
	}
}

function wps_ga_id() {
	$id = defined( 'WPS_GA_ID' ) ? WPS_GA_ID : get_option( 'wps_ga_id', 'G-EHXT2SKFGH' );
	return preg_match( '/^G-[A-Z0-9]+$/', $id ) ? $id : '';
}

add_action( 'wp_head', function () {
	$gtm = wps_gtm_id();
	$ga  = wps_ga_id();
	if ( ! $gtm && ! $ga ) {
		return;
	}
	$uid = wps_ga_uid();
	echo "<script>(function(){"
		. preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( __DIR__ . '/ap-tracking-preference.js' ) )
		. "if(window.apTrackingDisabled)return;window.dataLayer=window.dataLayer||[];window.gtag=function(){window.dataLayer.push(arguments);};"
		. "gtag('consent','default',{analytics_storage:'granted',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});try{var c=(location.search.match(/[?&]utm_content=(c\\d{1,5})(?:&|\$)/i)||[])[1];if(c)localStorage.setItem('ap_cid',c.toLowerCase());c=localStorage.getItem('ap_cid');if(c)gtag('set','user_properties',{contact_id:c});}catch(e){}"
		. ( $ga ? preg_replace( '#\s*/\*.*?\*/\s*#s', '', (string) file_get_contents( __DIR__ . '/ap-gtag-bridge.js' ) ) : '' )
		. "window.wpsUid='" . esc_js( $uid ) . "';"
		. ( $gtm
			? ( $uid ? "dataLayer.push({user_id:'" . esc_js( $uid ) . "'});" : '' ) . "window.wpsTrack=function(e,p){p=p||{};if(window.wpsUid)p.user_id=window.wpsUid;gtag('event',e,p);};"
			: "gtag('js',new Date());gtag('config','" . esc_js( $ga ) . "'" . ( $uid ? ",{user_id:'" . esc_js( $uid ) . "'}" : '' ) . ");window.wpsTrack=function(e,p){p=p||{};if(window.wpsUid){p.user_id=window.wpsUid;gtag('set',{user_id:window.wpsUid});}gtag('event',e,p);};" )
		. preg_replace( '#\s*/\*.*?\*/\s*#s', '', (string) file_get_contents( __DIR__ . '/ap-session.js' ) )
		. ( $ga ? "gtag('event','page_view',{send_to:'" . esc_js( $ga ) . "'});" : '' )
		. "window.wpsCid=function(){var m=document.cookie.match(/_ga=GA\\d\\.\\d\\.(\\d+\\.\\d+)/);return m?m[1]:'';};"
		. "document.addEventListener('click',function(ev){var a=ev.target.closest&&ev.target.closest('[data-cta],.wp-block-button__link');if(a)wpsTrack('cta_click',{cta_text:(a.dataset.cta||a.textContent||'').trim().slice(0,60),link_url:a.href||''});});";
	if ( $gtm ) {
		echo "(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . esc_js( $gtm ) . "');";
	} else {
		echo "var loader=document.createElement('script');loader.async=true;loader.src='https://www.googletagmanager.com/gtag/js?id=" . esc_js( $ga ) . "';document.head.appendChild(loader);";
	}
	echo "})();</script>\n";
}, 1 );

// Users list: show the GA user_id so Ahmed can map it to the account (mapping stays in wp-admin).
add_filter( 'manage_users_columns', function ( $c ) { $c['wps_ga_uid'] = 'GA user_id'; return $c; } );
add_filter( 'manage_users_custom_column', function ( $v, $col, $uid ) { return 'wps_ga_uid' === $col ? esc_html( wps_ga_uid( $uid ) ) : $v; }, 10, 3 );

// Settings: Settings > Aladdin Secure tracking.
add_action( 'admin_init', function () {
	register_setting( 'general', 'wps_ga_id', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) );
	register_setting( 'general', 'wps_gtm_id', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) );
	add_settings_field( 'wps_gtm_id', 'GTM container id', function () {
		echo '<input name="wps_gtm_id" value="' . esc_attr( get_option( 'wps_gtm_id', '' ) ) . '" placeholder="GTM-XXXXXXX">';
	}, 'general' );
} );

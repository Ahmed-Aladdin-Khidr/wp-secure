<?php
/**
 * Aladdin Secure theme: plans CPT, ACF fields, [wps_plans] shortcode, light hardening.
 */
defined( 'ABSPATH' ) || exit;
require __DIR__ . '/inc-seo.php';

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'wp-secure', get_stylesheet_uri(), array(), filemtime( get_stylesheet_directory() . '/style.css' ) );
	wp_enqueue_script( 'wp-secure-motion', get_theme_file_uri( 'assets/js/motion.js' ), array(), filemtime( get_theme_file_path( 'assets/js/motion.js' ) ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_enqueue_script( 'wp-secure-site', get_theme_file_uri( 'assets/js/site.js' ), array(), filemtime( get_theme_file_path( 'assets/js/site.js' ) ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );

add_action( 'init', function () {
	register_post_type( 'wps_plan', array(
		'label'        => 'Plans',
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-money-alt',
		'supports'     => array( 'title', 'page-attributes' ),
	) );
} );

// ACF local field group (ACF free). Values are stored as normal post meta.
add_action( 'acf/init', function () {
	acf_add_local_field_group( array(
		'key'      => 'group_wps_plan',
		'title'    => 'Plan details',
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'wps_plan' ) ) ),
		'fields'   => array(
			array( 'key' => 'field_wps_price', 'label' => 'Price (USD)', 'name' => 'price', 'type' => 'number', 'required' => 1 ),
			array( 'key' => 'field_wps_period', 'label' => 'Billing', 'name' => 'period', 'type' => 'select', 'choices' => array( 'once' => 'one-time', 'month' => 'per month' ) ),
			array( 'key' => 'field_wps_tagline', 'label' => 'Tagline', 'name' => 'tagline', 'type' => 'text' ),
			array( 'key' => 'field_wps_features', 'label' => 'Features (one per line)', 'name' => 'features', 'type' => 'textarea' ),
			array( 'key' => 'field_wps_featured', 'label' => 'Highlight as popular', 'name' => 'featured', 'type' => 'true_false', 'ui' => 1 ),
			array( 'key' => 'field_wps_cta', 'label' => 'Button text', 'name' => 'cta_label', 'type' => 'text', 'default_value' => 'Get started' ),
		),
	) );
} );

function wps_field( $name, $id ) {
	return function_exists( 'get_field' ) ? get_field( $name, $id ) : get_post_meta( $id, $name, true );
}

add_shortcode( 'wps_plans', function () {
	$plans = get_posts( array( 'post_type' => 'wps_plan', 'numberposts' => 6, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	if ( ! $plans ) {
		return '';
	}
	$h = '<div class="wps-plans">';
	foreach ( $plans as $p ) {
		$feat = (bool) wps_field( 'featured', $p->ID );
		$per  = 'month' === wps_field( 'period', $p->ID ) ? '/month' : ' one-time';
		$h   .= '<div class="wps-card wps-plan' . ( $feat ? ' is-featured' : '' ) . '">' . ( $feat ? '<span class="wps-badge-top">Most popular</span><span class="wps-tassels" aria-hidden="true"></span>' : '' );
		$h   .= '<h3>' . esc_html( get_the_title( $p ) ) . '</h3><p>' . esc_html( wps_field( 'tagline', $p->ID ) ) . '</p>';
		$h   .= '<div class="wps-price"><small>from </small>$' . esc_html( number_format_i18n( (float) wps_field( 'price', $p->ID ) ) ) . '<small>' . esc_html( $per ) . '</small></div><ul>';
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) wps_field( 'features', $p->ID ) ) ) ) as $f ) {
			$h .= '<li>' . esc_html( $f ) . '</li>';
		}
		$cta = wps_field( 'cta_label', $p->ID ) ?: 'Get started';
		$h  .= '</ul><a class="wps-go" href="' . esc_url( home_url( '/contact/?plan=' . $p->post_name ) ) . '">' . esc_html( $cta ) . '</a></div>';
	}
	return $h . '</div>';
} );

// Practice what we preach.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'xmlrpc_enabled', '__return_false' );
add_action( 'send_headers', function () {
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
} );
add_filter( 'rest_endpoints', function ( $e ) {
	if ( ! is_user_logged_in() ) {
		unset( $e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $e;
} );
add_action( 'template_redirect', function () {
	if ( isset( $_GET['author'] ) && ! is_user_logged_in() ) { // phpcs:ignore
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
} );

// Login page in the brand style.
add_action( 'login_enqueue_scripts', function () {
	$m = get_theme_file_uri( 'assets/brand/mark.svg' );
	echo '<style>body.login{background:#0b0b2b radial-gradient(700px 400px at 70% 10%,#2a237088,transparent 60%);font-family:Inter,system-ui,sans-serif}
	#login h1 a{background:url(' . esc_url( $m ) . ') center/contain no-repeat;width:96px;height:96px}
	.login form{background:#fbf6ea;border:1px solid #e7b54a;border-radius:16px;box-shadow:0 30px 60px -30px #000}
	.login .button-primary{background:linear-gradient(135deg,#f6d58a,#e7b54a);border:0;color:#1a1300;font-weight:700;border-radius:10px;text-shadow:none}
	.login #nav a,.login #backtoblog a,.login .privacy-policy-link{color:#e6e3f7!important}
	.login label{color:#1c1a3a}
	.login form{border-radius:50% 50% 16px 16px/30px 30px 16px 16px!important;padding-top:40px!important}
	.wp-core-ui .button-primary{background:linear-gradient(135deg,#f6d58a,#e7b54a)!important;border:0!important;color:#1a1300!important;font-weight:700;border-radius:10px!important;box-shadow:0 6px 18px -8px #e7b54a!important}
	.login input[type=text],.login input[type=password]{background:#fffdf7!important;border:1px solid #e8dcc0!important;border-radius:12px!important}
	.login input:focus{border-color:#e7b54a!important;box-shadow:0 0 0 3px #e7b54a40,0 0 18px #2dd4bf55!important;outline:none}
	.login .button.wp-hide-pw .dashicons{color:#8a5a00}.login input[type=checkbox]{accent-color:#b8860b}</style>';
} );
add_filter( 'login_headerurl', function () { return home_url( '/' ); } );
add_filter( 'login_headertext', function () { return 'Aladdin Secure'; } );
// Site Icon (set in Customizer) drives wp-admin/login; theme prints its own set on the front end.
add_action( 'wp', function () { if ( ! is_admin() ) { remove_action( 'wp_head', 'wp_site_icon', 99 ); } } );
add_action( 'init', function () { add_post_type_support( 'page', 'excerpt' ); } );

// Blog helpers: reading time, table of contents (auto ids on h2), author box, related posts.
add_shortcode( 'wps_readtime', function () {
	$w = str_word_count( wp_strip_all_tags( get_post_field( 'post_content', get_the_ID() ) ) );
	return '<span class="wps-readtime">' . max( 1, (int) ceil( $w / 220 ) ) . ' min read</span>';
} );
add_filter( 'the_content', function ( $c ) {
	if ( ! is_singular( 'post' ) ) { return $c; }
	return preg_replace_callback( '/<h2([^>]*)>(.*?)<\/h2>/s', function ( $m ) {
		if ( false !== strpos( $m[1], 'id=' ) ) { return $m[0]; }
		return '<h2' . $m[1] . ' id="' . esc_attr( sanitize_title( wp_strip_all_tags( $m[2] ) ) ) . '">' . $m[2] . '</h2>';
	}, $c );
}, 20 );
add_shortcode( 'wps_toc', function () {
	preg_match_all( '/<h2[^>]*>(.*?)<\/h2>/s', get_post_field( 'post_content', get_the_ID() ), $m );
	if ( count( $m[1] ) < 2 ) { return ''; }
	$h = '<nav class="wps-toc wps-card" aria-label="Contents"><strong>In this guide</strong><ol>';
	foreach ( $m[1] as $t ) { $t = wp_strip_all_tags( $t ); $h .= '<li><a href="#' . esc_attr( sanitize_title( $t ) ) . '">' . esc_html( $t ) . '</a></li>'; }
	return $h . '</ol></nav>';
} );
add_shortcode( 'wps_author', function () {
	return '<aside class="wps-author wps-card"><img class="wps-avatar wps-photo" src="/wp-content/themes/wp-secure-site/assets/brand/ahmed-96.webp" srcset="/wp-content/themes/wp-secure-site/assets/brand/ahmed-96.webp 96w, /wp-content/themes/wp-secure-site/assets/brand/ahmed-192.webp 192w" sizes="56px" width="56" height="56" alt="Ahmed Aladdin" loading="lazy"><div><strong>Ahmed Aladdin</strong><p>WordPress developer. I build and harden WordPress sites and wrote this scanner.</p><a href="https://www.linkedin.com/in/ahmed-aladdin-3b52a81ab/" rel="me noopener" target="_blank">LinkedIn</a> · <a href="https://aladdinpop.com/" rel="me">aladdinpop.com</a></div></aside>';
} );
add_shortcode( 'wps_related', function () {
	$q = get_posts( array( 'post_type' => 'post', 'numberposts' => 2, 'post__not_in' => array( get_the_ID() ) ) );
	if ( ! $q ) { return ''; }
	$h = '<section class="wps-related"><h2>Keep reading</h2><div class="wps-related-grid">';
	foreach ( $q as $p ) {
		$h .= '<a class="wps-card wps-post-card" href="' . esc_url( get_permalink( $p ) ) . '">' . get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy' ) ) . '<span class="wps-post-card-body"><strong>' . esc_html( get_the_title( $p ) ) . '</strong></span></a>';
	}
	return $h . '</div></section>';
} );

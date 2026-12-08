<?php
/**
 * WP Secure theme: plans CPT, ACF fields, [wps_plans] shortcode, light hardening.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'wp-secure', get_stylesheet_uri(), array(), filemtime( get_stylesheet_directory() . '/style.css' ) );
	wp_register_script( 'wp-secure-reveal', '', array(), '1', true );
	wp_enqueue_script( 'wp-secure-reveal' );
	wp_add_inline_script( 'wp-secure-reveal', "(function(){if(!('IntersectionObserver' in window))return;var o=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('is-in');o.unobserve(e.target);}});},{threshold:.12});document.querySelectorAll('.wps-card,.wps-sec-title').forEach(function(el){el.classList.add('wps-reveal');o.observe(el);});})();" );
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
		$h   .= '<div class="wps-card wps-plan' . ( $feat ? ' is-featured' : '' ) . '">' . ( $feat ? '<span class="wps-badge-top">Most popular</span>' : '' );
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

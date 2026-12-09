<?php
/** SEO: meta description, canonical, OG/Twitter, JSON-LD, favicons, sitemap/robots tweaks, GTM slot. */
defined( 'ABSPATH' ) || exit;

function wps_seo_map() {
	return array(
		'home'     => array( 'Aladdin Secure: free WordPress security scanner, audits and hardening', 'Scan your WordPress site for free: HTTPS, security headers, exposed versions, XML-RPC, user enumeration and leaked files. Then fix them with an audit or monthly care.', 'home' ),
		'scanner'  => array( 'Free WordPress security scanner | Aladdin Secure', 'Check any WordPress site you own in seconds: 9 public checks with a severity and a fix for every finding. Free, open source.', 'scanner' ),
		'services' => array( 'WordPress security services: audit, hardening, care | Aladdin Secure', 'Security audits, hands-on hardening and monthly care for WordPress business sites, with clear reports and before/after re-scans.', 'services' ),
		'pricing'  => array( 'Pricing: WordPress security audit, hardening and care | Aladdin Secure', 'Starting prices for a WordPress security audit, one-off hardening and monthly care. Fixed quote before any work starts.', 'pricing' ),
		'about'    => array( 'About Aladdin Secure, built by Ahmed Aladdin', 'Aladdin Secure is a WordPress security project built by Ahmed Aladdin: an open-source scanner plus audits, hardening and care.', 'about' ),
		'contact'  => array( 'Contact Aladdin Secure', 'Tell us about your WordPress site. We reply within one business day.', 'contact' ),
		'blog'     => array( 'WordPress security blog | Aladdin Secure', 'Practical WordPress security guides: headers, user enumeration, exposed files and more.', 'home' ),
		'privacy'  => array( 'Privacy | Aladdin Secure', 'What the Aladdin Secure scanner, contact form and accounts store, why, and how to have it deleted.', 'home' ),
		'account'  => array( 'Create a free account | Aladdin Secure', 'Save your scans and get alerts when your WordPress security score drops.', 'scanner' ),
		'wordpress-security-headers-guide'  => array( null, null, 'post-headers' ),
		'stop-wordpress-user-enumeration'   => array( null, null, 'post-users' ),
		'exposed-wordpress-files-checklist' => array( null, null, 'post-files' ),
	);
}

function wps_seo_ctx() {
	$map  = wps_seo_map();
	$slug = is_front_page() ? 'home' : ( is_home() ? 'blog' : ( is_singular() ? get_post_field( 'post_name', get_queried_object_id() ) : '' ) );
	$m    = $map[ $slug ] ?? array( null, null, 'home' );
	$desc = $m[1];
	if ( ! $desc && is_singular() ) {
		$desc = wp_trim_words( wp_strip_all_tags( get_the_excerpt( get_queried_object_id() ) ?: get_post_field( 'post_content', get_queried_object_id() ) ), 28, '...' );
	}
	$url = is_front_page() ? home_url( '/' ) : ( is_home() ? get_permalink( get_option( 'page_for_posts' ) ) : ( is_singular() ? get_permalink() : home_url( add_query_arg( array() ) ) ) );
	$img = get_theme_file_uri( 'assets/og/' . $m[2] . '.jpg' ); $iw = 1200; $ih = 630;
	return array( 'slug' => $slug, 'title' => $m[0], 'desc' => $desc ?: get_bloginfo( 'description' ), 'img' => $img, 'iw' => $iw, 'ih' => $ih, 'url' => $url );
}

add_filter( 'pre_get_document_title', function ( $t ) {
	$c = wps_seo_ctx();
	return $c['title'] ?: $t;
} );

add_action( 'wp_head', function () {
	$c  = wps_seo_ctx();
	$ti = wp_get_document_title();
	$u  = get_theme_file_uri( 'assets/brand/' );
	echo "\n<meta name=\"description\" content=\"" . esc_attr( $c['desc'] ) . "\">\n";
	if ( is_front_page() || is_home() ) {
		echo '<link rel="canonical" href="' . esc_url( $c['url'] ) . "\">\n";
	}
	$og = array(
		'og:type' => is_single() ? 'article' : 'website', 'og:site_name' => 'Aladdin Secure', 'og:title' => $ti, 'og:description' => $c['desc'],
		'og:url' => $c['url'], 'og:image' => $c['img'], 'og:image:width' => (string) $c['iw'], 'og:image:height' => (string) $c['ih'], 'og:image:alt' => $ti, 'og:locale' => 'en_US',
	);
	foreach ( $og as $k => $v ) {
		echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . "\">\n";
	}
	foreach ( array( 'twitter:card' => 'summary_large_image', 'twitter:title' => $ti, 'twitter:description' => $c['desc'], 'twitter:image' => $c['img'] ) as $k => $v ) {
		echo '<meta name="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . "\">\n";
	}
	echo '<link rel="icon" href="' . esc_url( $u . 'favicon.ico' ) . '" sizes="any">' . "\n" . '<link rel="icon" href="' . esc_url( $u . 'favicon.svg' ) . '" type="image/svg+xml">' . "\n" . '<link rel="apple-touch-icon" href="' . esc_url( $u . 'apple-touch-icon.png' ) . "\">\n<link rel=\"manifest\" href=\"" . esc_url( $u . 'site.webmanifest' ) . "\">\n<meta name=\"theme-color\" content=\"#0b0b2b\">\n";
	// JSON-LD
	$org   = array( '@type' => 'Organization', '@id' => home_url( '/#org' ), 'name' => 'Aladdin Secure', 'url' => home_url( '/' ), 'logo' => $u . 'icon-192.png', 'founder' => array( '@type' => 'Person', 'name' => 'Ahmed Aladdin', 'url' => 'https://aladdinpop.com/', 'sameAs' => array( 'https://www.linkedin.com/in/ahmed-aladdin-3b52a81ab/', 'https://github.com/Ahmed-Aladdin-Khidr' ) ) );
	$graph = array( $org );
	if ( in_array( $c['slug'], array( 'services', 'pricing', 'home' ), true ) ) {
		foreach ( get_posts( array( 'post_type' => 'wps_plan', 'numberposts' => 6, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $p ) {
			$graph[] = array( '@type' => 'Service', 'name' => 'WordPress ' . get_the_title( $p ), 'serviceType' => 'WordPress security', 'provider' => array( '@id' => home_url( '/#org' ) ), 'areaServed' => 'Worldwide',
				'offers' => array( '@type' => 'Offer', 'priceCurrency' => 'USD', 'price' => (string) wps_field( 'price', $p->ID ), 'description' => 'Starting price' ) );
		}
	}
	if ( 'pricing' === $c['slug'] ) {
		$faq = array();
		foreach ( wps_faq() as $q ) {
			$faq[] = array( '@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $q[1] ) );
		}
		$graph[] = array( '@type' => 'FAQPage', 'mainEntity' => $faq );
	}
	if ( is_single() ) {
		$graph[] = array( '@type' => 'Article', 'headline' => get_the_title(), 'description' => $c['desc'], 'image' => $c['img'], 'datePublished' => get_the_date( 'c' ), 'dateModified' => get_the_modified_date( 'c' ),
			'author' => array( '@type' => 'Person', 'name' => 'Ahmed Aladdin', 'url' => 'https://aladdinpop.com/' ), 'publisher' => array( '@id' => home_url( '/#org' ) ), 'mainEntityOfPage' => get_permalink() );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES ) . "</script>\n";
	// GTM is output once by the scanner plugin (tracking.php).
}, 1 );

add_shortcode( 'wps_faq', function () {
	$h = '<div class="wps-genie-search"><label for="wps-wish">Make a wish (search the questions)</label><input id="wps-wish" type="search" placeholder="e.g. price, login, backups" autocomplete="off"><span class="wps-genie-count" aria-live="polite"></span></div><div class="wps-faq">';
	$lamp = '<svg class="wps-faq-lamp" aria-hidden="true"><use href="' . esc_url( get_theme_file_uri( 'assets/icons.svg' ) ) . '#lamp"/></svg>';
	foreach ( wps_faq() as $q ) {
		$h .= '<details><summary>' . $lamp . '<span>' . esc_html( $q[0] ) . '</span></summary><div class="wps-ans"><i class="wps-puff" aria-hidden="true"></i><p>' . esc_html( $q[1] ) . '</p></div></details>';
	}
	return $h . '</div>';
} );

function wps_faq() {
	return array(
		array( 'Is the scanner really free?', 'Yes. Anonymous visitors get 3 scans a day, free accounts get 20. It only reads public signals.' ),
		array( 'Do you need my WordPress login for an audit?', 'For the full audit, yes: a temporary admin account that you remove afterwards. The free scan needs nothing.' ),
		array( 'Are these final prices?', 'They are starting prices. You get a fixed quote based on your site before any work starts.' ),
		array( 'What does monthly care include?', 'Tested core, plugin and theme updates, daily off-site backups, uptime checks, a monthly re-scan and a short report.' ),
	);
}

// Never list users in the core sitemap (it would leak usernames).
add_filter( 'wp_sitemaps_add_provider', function ( $p, $name ) { return 'users' === $name ? false : $p; }, 10, 2 );
add_filter( 'wp_sitemaps_taxonomies', '__return_empty_array' );
add_filter( 'robots_txt', function ( $o ) {
	return "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /account/\n\nSitemap: " . home_url( '/wp-sitemap.xml' ) . "\n";
}, 99 );
add_filter( 'wp_robots', function ( $r ) {
	if ( is_page( 'account' ) || is_search() || is_404() ) {
		$r['noindex'] = true;
	}
	return $r;
} );

// Hero chips under the scanner page subline.
add_filter( 'render_block_core/post-excerpt', function ( $html ) {
	if ( ! is_page( 'scanner' ) ) {
		return $html;
	}
	$u = esc_url( get_theme_file_uri( 'assets/icons.svg' ) );
	$c = '';
	foreach ( array( 'HTTPS' => 'shield', 'Headers' => 'key', 'Versions' => 'lamp', 'Exposed files' => 'scan', 'XML-RPC' => 'lantern', 'Users' => 'crescent', 'Login' => 'key' ) as $l => $i ) {
		$c .= '<span><svg aria-hidden="true"><use href="' . $u . '#' . $i . '"/></svg>' . esc_html( $l ) . '</span>';
	}
	return $html . '<div class="wps-chips">' . $c . '</div>';
} );

// Canonical for archives/search (core only prints it on singular views); search limited to posts.
add_action( 'wp_head', function () {
	if ( is_singular() || is_404() || is_front_page() || is_home() ) { return; }
	$u = is_search() ? home_url( '/?s=' . rawurlencode( get_search_query() ) ) : ( is_home() ? get_permalink( get_option( 'page_for_posts' ) ) : get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) ) );
	echo '<link rel="canonical" href="' . esc_url( $u ) . '">' . "\n";
}, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) { $q->set( 'post_type', 'post' ); }
} );

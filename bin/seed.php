<?php
// Seeds pages, posts, plans and menu. Run: wp eval-file /seed/seed.php
function wps_page( $slug, $title, $content ) {
	$p = get_page_by_path( $slug );
	$a = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content );
	if ( $p ) { $a['ID'] = $p->ID; return wp_update_post( $a ); }
	return wp_insert_post( $a );
}
function wps_section( $inner, $bg = '', $cls = '' ) {
	$style = 'padding-top:5rem;padding-right:1.5rem;padding-bottom:5rem;padding-left:1.5rem';
	$attrs = array( 'align' => 'full', 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '5rem', 'bottom' => '5rem', 'left' => '1.5rem', 'right' => '1.5rem' ) ) ), 'layout' => array( 'type' => 'constrained', 'contentSize' => '1180px' ) );
	$c = 'wp-block-group alignfull';
	if ( $bg ) { $attrs['backgroundColor'] = $bg; $c .= " has-$bg-background-color has-background"; }
	if ( $cls ) { $attrs['className'] = $cls; $c .= " $cls"; }
	return '<!-- wp:group ' . wp_json_encode( $attrs ) . " -->\n<div class=\"$c\" style=\"$style\">$inner</div>\n<!-- /wp:group -->\n";
}
function wps_p( $t, $cls = '' ) { return '<!-- wp:paragraph' . ( $cls ? ' {"className":"' . $cls . '"}' : '' ) . ' --><p' . ( $cls ? ' class="' . $cls . '"' : '' ) . ">$t</p><!-- /wp:paragraph -->\n"; }
function wps_h( $t, $l = 2 ) { return '<!-- wp:heading' . ( 2 === $l ? '' : ' {"level":' . $l . '}' ) . " --><h$l class=\"wp-block-heading\">$t</h$l><!-- /wp:heading -->\n"; }
function wps_html( $h ) { return "<!-- wp:html -->$h<!-- /wp:html -->\n"; }
function wps_btn( $label, $url ) { return '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . $url . '">' . $label . '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->' . "\n"; }
function wps_cards( $items ) {
	$h = '<div class="wps-plans">';
	foreach ( $items as $i ) { $h .= '<div class="wps-card"><h3>' . $i[0] . '</h3><p>' . $i[1] . '</p></div>'; }
	return wps_html( $h . '</div>' );
}

$testimonials = wps_p( 'Sample testimonials (illustrative, not real clients)', 'wps-sample' ) . wps_cards( array(
	array( '"Found 4 issues in 10 minutes"', '<span class="wps-quote">"The scan flagged our open user list and an old config backup. Fixed the same day."</span><br><small>Sample: owner, local bakery</small>' ),
	array( '"Finally sleep at night"', '<span class="wps-quote">"Monthly care means updates, backups and a report I can actually read."</span><br><small>Sample: director, small agency</small>' ),
	array( '"Clear, no jargon"', '<span class="wps-quote">"Every fix came with a why and a how. Our developer finished the list in an afternoon."</span><br><small>Sample: founder, online shop</small>' ),
) );

$home = wps_section(
	wps_p( 'WordPress security for small businesses', 'wps-kicker' )
	. '<!-- wp:heading {"level":1,"style":{"typography":{"fontSize":"clamp(2.4rem,6vw,4.2rem)"},"color":{"text":"#ffffff"}}} --><h1 class="wp-block-heading has-text-color" style="color:#ffffff;font-size:clamp(2.4rem,6vw,4.2rem)">Your WordPress site is a target.<br>Let\'s make it a hard one.</h1><!-- /wp:heading -->' . "\n"
	. '<!-- wp:paragraph {"style":{"typography":{"fontSize":"1.25rem"},"color":{"text":"#c9d4ec"}}} --><p class="has-text-color" style="color:#c9d4ec;font-size:1.25rem">Audits, hardening and monthly care. Start with a free scan of what attackers can already see.</p><!-- /wp:paragraph -->' . "\n"
	. wps_btn( 'Run a free scan', '/scanner/' )
	. wps_html( '<div class="wps-trust"><span>Public-signal scan in 20 seconds</span><span>Clear fix list, no jargon</span><span>No access needed to start</span><span>Open-source scanner</span></div>' ),
	'', 'wps-hero'
)
. wps_section( wps_h( 'What we check, fix and watch' ) . wps_cards( array(
	array( 'Security audit', 'Headers, TLS, exposed files, user enumeration, plugin risk and admin accounts, with a prioritised report.' ),
	array( 'Hardening', 'We apply the fixes: headers, XML-RPC, login limits, 2FA, file permissions and least-privilege roles.' ),
	array( 'Monthly care', 'Updates, off-site backups, uptime and malware monitoring, plus a plain-English monthly report.' ),
) ) )
. wps_section( wps_h( 'How it works' ) . wps_cards( array(
	array( '1. Scan', 'Run the free scanner on your site. It reads only public signals.' ),
	array( '2. Plan', 'Pick an audit, a one-off hardening or monthly care.' ),
	array( '3. Fixed', 'We fix, verify with a re-scan and send you the before/after.' ),
) ), 'mist' )
. wps_section( wps_h( 'Plans' ) . "<!-- wp:shortcode -->[wps_plans]<!-- /wp:shortcode -->\n" )
. wps_section( wps_h( 'What owners say' ) . $testimonials, 'mist' )
. wps_section( wps_h( 'See your score now' ) . wps_p( 'Free, no sign-up. Only checks sites you own or may test.' ) . wps_btn( 'Scan my site', '/scanner/' ) );
$home_id = wps_page( 'home', 'Home', $home );

wps_page( 'services', 'Services',
	wps_p( 'Three ways to get your site safe and keep it that way.' )
	. wps_h( 'Security audit' ) . wps_p( 'A full inside-and-out review: public surface (the same checks as our scanner, done by hand), plugin and theme risk against known vulnerabilities, admin users and roles, file permissions, backups and recovery. You get a report ranked by severity, with a fix for each item.' )
	. wps_h( 'Hardening' ) . wps_p( 'We apply the fixes: security headers, HTTPS and HSTS, XML-RPC off, user enumeration blocked, login rate limits and 2FA, removal of exposed files, least-privilege roles and a clean re-scan to prove it.' )
	. wps_h( 'Monthly care' ) . wps_p( 'Core, plugin and theme updates tested on staging, daily off-site backups, uptime and malware monitoring, and a short monthly report.' )
	. wps_btn( 'Compare plans', '/pricing/' )
);
wps_page( 'pricing', 'Pricing', wps_p( 'Simple, fixed prices. Demo plans for this showcase site.' ) . "<!-- wp:shortcode -->[wps_plans]<!-- /wp:shortcode -->\n" . wps_h( 'Sample feedback' ) . $testimonials );
wps_page( 'scanner', 'Free WordPress security scanner', wps_p( 'Enter a site you own or are authorised to test. We check only public signals: HTTPS, security headers, exposed versions and files, XML-RPC, user enumeration, directory listing and the login page.' ) . "<!-- wp:shortcode -->[wps_scanner]<!-- /wp:shortcode -->\n" );
wps_page( 'about', 'About',
	wps_p( 'WP Secure is a small WordPress security practice: audits, hardening and monthly care for business sites that cannot afford a breach or a week offline.' )
	. wps_p( 'We believe security advice should be specific and checkable. That is why the scanner is free and its code is public: you can see exactly what it looks at.' )
	. wps_p( 'This site is a showcase project built with a custom block theme, a custom scanner plugin and ACF-powered plans.' )
);
wps_page( 'contact', 'Contact',
	wps_p( 'Tell us about your site and which plan you are interested in. We reply within one business day.' )
	. wps_p( 'Email: <a href="mailto:hello@aladdinpop.com">hello@aladdinpop.com</a>' )
	. wps_p( 'Prefer to start right away? <a href="/scanner/">Run the free scan</a> and include your email for a copy of the report.' )
);
wps_page( 'privacy', 'Privacy',
	wps_h( 'What the scanner stores' ) . wps_p( 'When you run a scan we store: the site address you entered, the date, the findings and score, a one-way hash of your IP address (used only for rate limiting and abuse prevention, not reversible to your IP), and your email address only if you choose to give it.' )
	. wps_h( 'Why' ) . wps_p( 'To show you the result, stop abuse, improve the scanner, and, if you gave an email, to send the report and contact you about fixing the issues. We never sell or share this data.' )
	. wps_h( 'What we scan' ) . wps_p( 'Only public pages and files any visitor can request. We do not log in, guess passwords, or test for exploits. You must own or be authorised to test the site you enter.' )
	. wps_h( 'Delete on request' ) . wps_p( 'Email <a href="mailto:hello@aladdinpop.com">hello@aladdinpop.com</a> with the site address or email you used and we will delete the matching scan records within 7 days.' )
	. wps_h( 'Accounts' ) . wps_p( 'If you create an account we store your email, a hashed password and the signup date. Marketing emails are off unless you tick the separate opt-in box and then confirm it from the email we send (double opt-in). You can unsubscribe or ask us to delete your account at any time using the address above.' )
	. wps_h( 'Analytics' ) . wps_p( 'We use cookie-free, privacy-friendly analytics (no personal profiles, no ad tracking).' )
);
wps_page( 'account', 'Your account', "<!-- wp:shortcode -->[wps_signup]<!-- /wp:shortcode -->\n" . wps_p( 'Already have one? <a href="/wp-login.php">Log in</a>.' ) );
$blog_id = wps_page( 'blog', 'Blog', '' );

$posts = array(
	array( 'wordpress-security-headers-guide', 'The 6 security headers every WordPress site should send', "Security headers are one-line instructions your server sends with every page. They cost nothing, break almost nothing, and close whole classes of attacks.\n\n<h2>The six</h2>\n<ul><li><strong>Strict-Transport-Security</strong>: tells browsers to use HTTPS only. Start with <code>max-age=31536000</code>.</li><li><strong>X-Content-Type-Options: nosniff</strong>: stops browsers guessing file types (a classic upload attack).</li><li><strong>X-Frame-Options: SAMEORIGIN</strong> (or CSP <code>frame-ancestors</code>): blocks clickjacking.</li><li><strong>Referrer-Policy: strict-origin-when-cross-origin</strong>: stops leaking full URLs to other sites.</li><li><strong>Permissions-Policy</strong>: turns off camera, mic and location you never use.</li><li><strong>Content-Security-Policy</strong>: the strongest and the hardest. Start in <code>Report-Only</code> mode and tighten over a few weeks.</li></ul>\n<h2>How to add them</h2>\nOn Apache, use <code>Header always set</code> in .htaccess. On nginx, <code>add_header ... always;</code>. Behind Cloudflare, a Transform Rule sets them without touching the server. In WordPress itself, the <code>send_headers</code> hook works in a tiny mu-plugin.\n\n<h2>Check</h2>\nRun our <a href=\"/scanner/\">free scanner</a> or <code>curl -sI https://yoursite.com</code> and look for each header." ),
	array( 'stop-wordpress-user-enumeration', 'Stop WordPress user enumeration in 10 minutes', "Most WordPress brute-force attacks start with a list of real usernames. WordPress hands them out in two places by default.\n\n<h2>1. The REST API</h2>\n<code>/wp-json/wp/v2/users</code> lists every author with a slug, which is usually the login name. Remove the route for visitors with the <code>rest_endpoints</code> filter, or limit it with your security plugin.\n\n<h2>2. ?author=1</h2>\nVisiting <code>/?author=1</code> redirects to <code>/author/admin/</code>, revealing the login. Redirect those requests to the home page for logged-out visitors in <code>template_redirect</code>.\n\n<h2>3. Make the leak worthless</h2>\nSet a display name that differs from the login, turn on 2FA for every admin, and rate-limit <code>wp-login.php</code>. Then even a leaked name gets the attacker nowhere.\n\n<h2>Verify</h2>\nOpen both URLs in a private window, or run the <a href=\"/scanner/\">scanner</a>: both checks should pass." ),
	array( 'exposed-wordpress-files-checklist', 'Exposed files: the WordPress leaks hiding in plain sight', "Some of the worst WordPress breaches start with a file nobody remembered.\n\n<h2>Config backups</h2>\nEditors and FTP clients leave <code>wp-config.php.bak</code>, <code>wp-config.php~</code>, <code>.save</code> or <code>.swp</code> copies. Unlike the real file, the server sends them as plain text, database password included. Delete them, block those extensions at the server, and rotate the DB password if one was ever public.\n\n<h2>Directory listing</h2>\nIf <code>/wp-content/uploads/</code> shows an \"Index of\" page, anyone can browse every file you ever uploaded, including private PDFs. Add <code>Options -Indexes</code> (Apache) or <code>autoindex off</code> (nginx).\n\n<h2>readme.html and license.txt</h2>\nThey reveal that you run WordPress and often which version. Low risk alone, but they help attackers pick targets. Remove them after each update.\n\n<h2>XML-RPC</h2>\n<code>xmlrpc.php</code> allows hundreds of password guesses in one request. Turn it off unless Jetpack or the mobile app needs it.\n\nOur <a href=\"/scanner/\">free scanner</a> checks all of these in one go." ),
);
foreach ( $posts as $p ) {
	$e = get_page_by_path( $p[0], OBJECT, 'post' );
	$a = array( 'post_type' => 'post', 'post_status' => 'publish', 'post_name' => $p[0], 'post_title' => $p[1], 'post_content' => $p[2] );
	if ( $e ) { $a['ID'] = $e->ID; }
	wp_insert_post( $a );
}
if ( $hw = get_page_by_path( 'hello-world', OBJECT, 'post' ) ) { wp_delete_post( $hw->ID, true ); }
if ( $sp = get_page_by_path( 'sample-page' ) ) { wp_delete_post( $sp->ID, true ); }

$plans = array(
	array( 'basic-audit', 'Basic audit', 1, 149, 'once', 'Know exactly where you stand.', "Full public-surface review\nPlugin and theme risk check\nAdmin users and roles review\nPrioritised PDF report\n30-minute walkthrough call", 0, 'Book an audit' ),
	array( 'hardening', 'Hardening', 2, 349, 'once', 'We fix it all, then prove it.', "Everything in Basic audit\nSecurity headers and HSTS\nXML-RPC and user enumeration blocked\nLogin rate limit and 2FA\nExposed files removed\nBefore/after re-scan", 1, 'Harden my site' ),
	array( 'monthly-care', 'Monthly care', 3, 59, 'month', 'Stay safe without thinking about it.', "Tested core and plugin updates\nDaily off-site backups\nUptime and malware monitoring\nMonthly re-scan and report\nPriority fixes", 0, 'Start care' ),
);
foreach ( $plans as $pl ) {
	$e  = get_page_by_path( $pl[0], OBJECT, 'wps_plan' );
	$id = wp_insert_post( array( 'ID' => $e ? $e->ID : 0, 'post_type' => 'wps_plan', 'post_status' => 'publish', 'post_name' => $pl[0], 'post_title' => $pl[1], 'menu_order' => $pl[2] ) );
	$f  = array( 'price' => $pl[3], 'period' => $pl[4], 'tagline' => $pl[5], 'features' => $pl[6], 'featured' => $pl[7], 'cta_label' => $pl[8] );
	foreach ( $f as $k => $v ) {
		function_exists( 'update_field' ) ? update_field( $k, $v, $id ) : update_post_meta( $id, $k, $v );
	}
}

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home_id );
update_option( 'page_for_posts', $blog_id );
update_option( 'blogname', 'WP Secure' );
update_option( 'blogdescription', 'WordPress security audits, hardening and care' );
update_option( 'permalink_structure', '/%postname%/' );

$nav = '';
foreach ( array( 'services' => 'Services', 'pricing' => 'Pricing', 'scanner' => 'Free scan', 'blog' => 'Blog', 'about' => 'About', 'contact' => 'Contact', 'account' => 'Sign up' ) as $s => $l ) {
	$nav .= '<!-- wp:navigation-link {"label":"' . $l . '","url":"/' . $s . '/"} /-->';
}
$navs = get_posts( array( 'post_type' => 'wp_navigation', 'numberposts' => -1 ) );
foreach ( $navs as $n ) { wp_delete_post( $n->ID, true ); }
wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => 'Main', 'post_content' => $nav ) );
echo "seeded\n";

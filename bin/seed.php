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

function wps_icards( $items ) {
	$h = '<div class="wps-plans">';
	foreach ( $items as $i ) { $h .= '<div class="wps-card"><span class="wps-ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' . $i[2] . '</svg></span><h3>' . $i[0] . '</h3><p>' . $i[1] . '</p></div>'; }
	return wps_html( $h . '</div>' );
}
$I = array( 'search' => '<path d="M11 4a7 7 0 1 0 4.4 12.4l4.1 4.1 1.4-1.4-4.1-4.1A7 7 0 0 0 11 4zm0 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10z"/>', 'lock' => '<path d="M12 2a5 5 0 0 0-5 5v3H5v12h14V10h-2V7a5 5 0 0 0-5-5zm-3 8V7a3 3 0 1 1 6 0v3H9z"/>', 'pulse' => '<path d="M3 12h4l2-5 4 10 2-5h6v2h-4.7L13 19 9 9l-.7 3H3z"/>' );
$check = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>';
$sample = '<aside class="wps-sample-card" aria-label="Sample scan result"><header><div><div class="wps-sample">Sample result</div><strong>example-shop.com</strong></div><div class="wps-score" aria-label="Score 61 of 100">61</div></header><ul>'
	. '<li><span>REST API lists 3 usernames</span><span class="wps-pill hi">Fail · medium</span></li>'
	. '<li><span>xmlrpc.php answers requests</span><span class="wps-pill hi">Fail · medium</span></li>'
	. '<li><span>4 security headers missing</span><span class="wps-pill hi">Fail · medium</span></li>'
	. '<li><span>WordPress version in meta tag</span><span class="wps-pill med">Warn · low</span></li>'
	. '<li><span>HTTPS + redirect</span><span class="wps-pill ok">Pass</span></li></ul></aside>';
$home = wps_section(
	wps_html( '<div class="wps-hero-grid"><div><span class="wps-kicker">Free WordPress security scan</span><h1>Your WordPress site is a target. Let\'s make it a hard one.</h1><p class="wps-lead">See what attackers can already see, with a fix for every finding. Then let us harden it, or do it yourself.</p>' )
	. "<!-- wp:shortcode -->[wps_scanner]<!-- /wp:shortcode -->\n"
	. wps_html( '<div class="wps-trust"><span>' . $check . 'Public signals only</span><span>' . $check . 'A fix for every finding</span><span>' . $check . 'Open-source scanner</span></div></div>' . $sample . '</div>' ),
	'', 'wps-hero'
)
. wps_section( wps_html( '<div class="wps-sec-title"><h2>What we check, fix and watch</h2><p>Three services, one goal: fewer ways in.</p></div>' ) . wps_icards( array(
	array( 'Security audit', 'Headers, TLS, exposed files, user enumeration, plugin risk and admin accounts, with a report ranked by severity.', $I['search'] ),
	array( 'Hardening', 'We apply the fixes: headers, XML-RPC, login limits, 2FA, file permissions and least-privilege roles.', $I['lock'] ),
	array( 'Monthly care', 'Updates, off-site backups, uptime checks and a short monthly report in plain English.', $I['pulse'] ),
) ) )
. wps_section( wps_html( '<div class="wps-sec-title"><h2>How it works</h2></div>' ) . wps_icards( array(
	array( '1. Scan', 'Run the free scanner on a site you own. It reads only public signals.', $I['search'] ),
	array( '2. Plan', 'Pick an audit, a one-off hardening or monthly care.', $I['lock'] ),
	array( '3. Fixed', 'We fix, then re-scan so you can see the before and after.', $I['pulse'] ),
) ), 'mist' )
. wps_section( wps_html( '<div class="wps-sec-title"><h2>Plans</h2><p>Starting prices. Final quote depends on site size.</p></div>' ) . "<!-- wp:shortcode -->[wps_plans]<!-- /wp:shortcode -->\n" )
. wps_section( wps_html( '<div class="wps-sec-title"><h2>See your score now</h2><p>Free, no sign-up. Only scan sites you own or may test.</p></div>' ) . '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/scanner/">Scan my site</a></div><!-- /wp:button --></div><!-- /wp:buttons -->', 'mist' );
$home_id = wps_page( 'home', 'Home', $home );

wps_page( 'services', 'Services',
	wps_p( 'Three ways to get your site safe and keep it that way.' )
	. wps_h( 'Security audit' ) . wps_p( 'A full inside-and-out review: public surface (the same checks as our scanner, done by hand), plugin and theme risk against known vulnerabilities, admin users and roles, file permissions, backups and recovery. You get a report ranked by severity, with a fix for each item.' )
	. wps_h( 'Hardening' ) . wps_p( 'We apply the fixes: security headers, HTTPS and HSTS, XML-RPC off, user enumeration blocked, login rate limits and 2FA, removal of exposed files, least-privilege roles and a clean re-scan to prove it.' )
	. wps_h( 'Monthly care' ) . wps_p( 'Core, plugin and theme updates tested on staging, daily off-site backups, uptime and malware monitoring, and a short monthly report.' )
	. wps_btn( 'Compare plans', '/pricing/' )
);
wps_page( 'pricing', 'Pricing', wps_p( 'Starting prices. The final quote depends on site size and plugins; you get it before any work starts.' ) . "<!-- wp:shortcode -->[wps_plans]<!-- /wp:shortcode -->\n" );
wps_page( 'scanner', 'Free WordPress security scanner', wps_p( 'Enter a site you own or are authorised to test. We check only public signals: HTTPS, security headers, exposed versions and files, XML-RPC, user enumeration, directory listing and the login page.' ) . "<!-- wp:shortcode -->[wps_scanner]<!-- /wp:shortcode -->\n" );
wps_page( 'about', 'About',
	wps_p( 'WP Secure is a small WordPress security practice: audits, hardening and monthly care for business sites that cannot afford a breach or a week offline.' )
	. wps_p( 'We believe security advice should be specific and checkable. That is why the scanner is free and its code is public: you can see exactly what it looks at.' )
	. wps_p( 'This site is a showcase project built with a custom block theme, a custom scanner plugin and ACF-powered plans.' )
);
wps_page( 'contact', 'Contact', wps_p( 'Tell us about your site. We reply within one business day.' ) . "<!-- wp:shortcode -->[wps_contact]<!-- /wp:shortcode -->\n" );
wps_page( 'privacy', 'Privacy',
	wps_h( 'What the scanner stores' ) . wps_p( 'When you run a scan we store: the site address you entered, the date, the findings and score, a one-way hash of your IP address (used only for rate limiting and abuse prevention, not reversible to your IP), and your email address only if you choose to give it.' )
	. wps_h( 'Why' ) . wps_p( 'To show you the result, stop abuse, improve the scanner, and, if you gave an email, to send the report and contact you about fixing the issues. We never sell or share this data.' )
	. wps_h( 'What we scan' ) . wps_p( 'Only public pages and files any visitor can request. We do not log in, guess passwords, or test for exploits. You must own or be authorised to test the site you enter.' )
	. wps_h( 'Delete on request' ) . wps_p( 'Email <a href="mailto:hello@aladdinpop.com">hello@aladdinpop.com</a> with the site address or email you used and we will delete the matching scan records within 7 days.' )
	. wps_h( 'Contact form' ) . wps_p( 'Messages you send (name, email, message) are stored so we can reply, and deleted on request.' )
	. wps_h( 'Accounts' ) . wps_p( 'If you create an account we store your email, a hashed password and the signup date. Marketing emails are off unless you tick the separate opt-in box and then confirm it from the email we send (double opt-in). You can unsubscribe or ask us to delete your account at any time using the address above.' )
	. wps_h( 'Analytics' ) . wps_p( 'We use Google Analytics 4 through Google Tag Manager to see which pages are visited, from where (country, city, device, referring site, landing page) and which actions are taken. Ad storage and ad personalisation are off.' ) . wps_p( 'Accounts, scans, contact form submissions and tracked links are logged with analytics: when you are logged in we send a pseudonymous account id (never your email), and scan, contact and account records in our admin store your Google Analytics client id so your visits can be linked to that record. Links we send you personally may carry a contact code (utm_content) so we know the link was opened. We never sell this data, never use fingerprinting and never buy third-party data to identify visitors. Block cookies or use a tracker blocker to opt out, or email us to have your records deleted.' )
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

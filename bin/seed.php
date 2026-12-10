<?php
// Seeds pages, posts, plans and menu. Run: wp eval-file /seed/seed.php
// Content has inline SVG (icons, hero lamp): without this, kses strips it when no admin user is set (live run, 10 Dec).
kses_remove_filters();
function wps_page( $slug, $title, $content ) {
	$ex = array( 'services' => 'Audit, hardening and monthly care: three ways to get your site safe and keep it that way.', 'pricing' => 'Starting prices. You get a fixed quote before any work starts.', 'scanner' => 'Passive checks across 12 areas, a grade and the top fixes for your site. Free, no login.', 'about' => 'A WordPress security service built by Ahmed Aladdin.', 'contact' => 'Tell me about your site. I reply within one business day.', 'privacy' => 'What we store, why, and how to have it deleted.', 'account' => 'Save your scans and get alerts when your score drops.', 'methodology' => 'Every check, how it works and where its limits are.', 'blog' => 'Practical WordPress security guides.' );
	add_post_type_support( 'page', 'excerpt' );
	$p = get_page_by_path( $slug );
	$a = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content, 'post_excerpt' => $ex[ $slug ] ?? '' );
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

function wps_icards( $items, $cls = '' ) {
	$h = '<div class="wps-plans">';
	foreach ( $items as $i ) { $h .= '<div class="wps-card wps-tilt ' . $cls . '"><span class="wps-ico"><svg class="wps-icon" aria-hidden="true"><use href="/wp-content/themes/wp-secure-site/assets/icons.svg#' . $i[2] . '"/></svg></span><h3>' . $i[0] . '</h3><p>' . $i[1] . '</p></div>'; }
	return wps_html( $h . '</div>' );
}
function wps_title( $h, $p = '' ) { return wps_html( '<div class="wps-sec-title"><h2>' . $h . '</h2><div class="wps-orn" aria-hidden="true"><i></i></div>' . ( $p ? '<p>' . $p . '</p>' : '' ) . '</div>' ); }
$I = array(
	'search' => '<path d="M11 4a7 7 0 1 0 4.4 12.4l4.1 4.1 1.4-1.4-4.1-4.1A7 7 0 0 0 11 4zm0 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10z"/>',
	'lock'   => '<path d="M12 2a5 5 0 0 0-5 5v3H5v12h14V10h-2V7a5 5 0 0 0-5-5zm-3 8V7a3 3 0 1 1 6 0v3H9z"/>',
	'lamp'   => '<path d="M2 15c1.5 0 3-1 5-1h7c1 0 2-1 3.5-1.5 1.2-.3 1.7.3 1.1.9L17 16c-.6 1.1-1.7 2-3.4 2H9c-1.7 0-2.3-.6-3.4-.6H3c-1 0-1.6-.5-1-2.4zM8 20h8v1.6H8zM12 11c-1.6-1.5-.8-3 .8-3.8s1.6-2.3 0-3.2" /><path d="M12 11c-1.6-1.5-.8-3 .8-3.8s1.6-2.3 0-3.2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
);
$star = '<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2l2.6 7.4L22 12l-7.4 2.6L12 22l-2.6-7.4L2 12l7.4-2.6z"/></svg>';
$lamp = '<svg class="wps-lamp3d" viewBox="0 0 64 64" role="img" aria-label="Lamp-shield emblem"><defs><linearGradient id="hs" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#4a3bb8"/><stop offset=".6" stop-color="#211c63"/><stop offset="1" stop-color="#0e0c33"/></linearGradient><linearGradient id="hg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff1c4"/><stop offset=".45" stop-color="#e7b54a"/><stop offset="1" stop-color="#a8721a"/></linearGradient><linearGradient id="ht" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#2dd4bf"/><stop offset="1" stop-color="#ccfbf1"/></linearGradient><radialGradient id="hl" cx=".35" cy=".2" r=".8"><stop offset="0" stop-color="#fff" stop-opacity=".35"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/></radialGradient></defs>'
	. '<path d="M32 3 8 12v17c0 15.5 10.2 28 24 32 13.8-4 24-16.5 24-32V12L32 3z" fill="url(#hs)" stroke="url(#hg)" stroke-width="2.2"/><path d="M32 3 8 12v17c0 15.5 10.2 28 24 32z" fill="url(#hl)"/><path d="M32 3v58c13.8-4 24-16.5 24-32V12z" fill="#000" opacity=".18"/>'
	. '<path class="smoke" d="M33 40c-6-3-8-8-4-12 3-3 9-2 9-7 0-3-3-5-6-5 5-1 10 2 10 7 0 6-7 6-8 10-1 3 1 5 3 6" fill="none" stroke="url(#ht)" stroke-width="2.6" stroke-linecap="round"/><circle cx="41" cy="12.5" r="1.6" fill="#f6d58a"/><circle cx="22" cy="20" r=".9" fill="#fff"/><circle cx="45" cy="26" r=".7" fill="#fff"/>'
	. '<path d="M17 44c3 0 5-2 9-2h13c2 0 3-2 6-3 2-.6 3 .5 2 1.6L44 44c-1 2-3 4-6 4H28c-3 0-4-1-6-1h-3c-1.5 0-3-.8-2-3z" fill="url(#hg)"/><path d="M27 42c0-2 3-3 6-3s5 1 5 3" fill="none" stroke="url(#hg)" stroke-width="2"/><rect x="26" y="48" width="12" height="3" rx="1.5" fill="url(#hg)"/></svg>';
$art = '<div class="wps-art"><div class="wps-halo"></div><div class="wps-wind" aria-hidden="true"></div>' . $lamp . '<svg class="wps-carpet wps-carpet-hero" viewBox="0 0 200 60" aria-hidden="true"><use href="/wp-content/themes/wp-secure-site/assets/icons.svg#carpet"/></svg>'
	. '<div class="wps-chip wps-glass c1"><span class="wps-gem emerald"></span>HTTPS + redirect</div>'
	. '<div class="wps-chip wps-glass c2"><span class="wps-gem ruby"></span>Users exposed via REST</div>'
	. '<div class="wps-chip wps-glass c3"><span class="wps-gem amber"></span>Version in meta tag</div></div>';
$home = wps_section(
	wps_html( '<div class="wps-stars"></div><div class="wps-stars s2"></div><div class="wps-moon"></div><div class="wps-tent-bottom" aria-hidden="true"></div><div class="wps-hero-grid"><div><span class="wps-kicker">' . $star . ' Free WordPress security scanner</span><h1>Check your site&#8217;s <span class="wps-gt">WordPress security</span> in a minute.</h1><p class="wps-lead">Free, passive WordPress security check: HTTPS, headers, versions, exposed files and logins. Get a grade and clear fixes.</p>' )
	. "<!-- wp:shortcode -->[wps_scanner]<!-- /wp:shortcode -->\n"
	. wps_html( '<div class="wps-trust"><span>' . $star . 'Public signals only</span><span>' . $star . 'A fix for every finding</span><span>' . $star . 'Open-source scanner</span></div></div>' . $art . '</div>' ),
	'', 'wps-hero'
)
. wps_section( wps_title( 'Three wishes for a safer site', 'Audit, hardening and care: what I check, fix and watch.' ) . wps_icards( array(
	array( 'Security audit', 'Headers, TLS, exposed files, user enumeration, plugin risk and admin accounts, in a report ranked by severity.', 'scan' ),
	array( 'Hardening', 'The fixes applied: headers, XML-RPC, login limits, 2FA, file permissions and least-privilege roles.', 'key' ),
	array( 'Monthly care', 'Updates, off-site backups, uptime checks and a short plain-English report every month.', 'lantern' ),
) ), '', 'wps-arch-top' )
. wps_section( wps_title( 'How it works' ) . wps_html( '<div class="wps-plans"><div class="wps-step wps-card"><div class="n">I</div><h3>Rub the lamp</h3><p>Run the free scan on a site you own.</p></div><div class="wps-step wps-card"><div class="n">II</div><h3>Pick a plan</h3><p>Audit, one-off hardening or monthly care.</p></div><div class="wps-step wps-card"><div class="n">III</div><h3>Wish granted</h3><p>Fixes applied, then a re-scan shows the before and after.</p></div></div>' ), 'mist', 'wps-arch-top' )
. wps_section( wps_title( 'Plans', 'Starting prices. You get a fixed quote before any work starts.' ) . "<!-- wp:shortcode -->[wps_plans]<!-- /wp:shortcode -->\n", '', 'wps-arch-top' )
. wps_section( wps_title( 'Questions' ) . "<!-- wp:shortcode -->[wps_faq]<!-- /wp:shortcode -->\n" . wps_html( '<div class="wps-cta-band" style="margin-top:3rem"><h2>Ready to rub the lamp?</h2><p>Free, no sign-up. Only scan sites you own or may test.</p><div class="wp-block-buttons is-content-justification-center is-layout-flex" style="justify-content:center"><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/scanner/">Scan my site</a></div></div></div>' ), 'mist', 'wps-arch-top' );
$home_id = wps_page( 'home', 'Home', $home );

wps_page( 'services', 'Services',
	wps_p( 'Three ways to get your site safe and keep it that way.' )
	. wps_h( 'Security audit' ) . wps_p( 'A full inside-and-out review: public surface (the same checks as our scanner, done by hand), plugin and theme risk against known vulnerabilities, admin users and roles, file permissions, backups and recovery. You get a report ranked by severity, with a fix for each item.' )
	. wps_h( 'Hardening' ) . wps_p( 'We apply the fixes: security headers, HTTPS and HSTS, XML-RPC off, user enumeration blocked, login rate limits and 2FA, removal of exposed files, least-privilege roles and a clean re-scan to prove it.' )
	. wps_h( 'Monthly care' ) . wps_p( 'Core, plugin and theme updates tested on staging, daily off-site backups, uptime and malware monitoring, and a short monthly report.' )
	. wps_btn( 'Compare plans', '/pricing/' )
);
wps_page( 'pricing', 'Pricing', wps_p( 'Starting prices. The final quote depends on site size and plugins; you get it before any work starts.' ) . "<!-- wp:shortcode -->[wps_plans]<!-- /wp:shortcode -->\n" . wps_h( 'Questions' ) . "<!-- wp:shortcode -->[wps_faq]<!-- /wp:shortcode -->\n" );
wps_page( 'scanner', 'Free WordPress security scanner', "<!-- wp:shortcode -->[wps_scanner]<!-- /wp:shortcode -->\n" . wps_p( 'Curious how it works? Read the <a href="/methodology/">methodology</a>.' ) );
wps_page( 'about', 'About',
	wps_p( 'Aladdin Secure is a WordPress security service built by <strong>Ahmed Aladdin</strong>, a WordPress developer. It offers audits, hardening and monthly care for business sites that cannot afford a breach or a week offline.' )
	. wps_p( 'Security advice should be specific and checkable. That is why the scanner is free and its code is public: you can see exactly what it looks at.' )
	. wps_h( 'Built by Ahmed Aladdin' ) . wps_html( '<figure class="wps-portrait"><img src="/wp-content/themes/wp-secure-site/assets/brand/ahmed-400.webp" srcset="/wp-content/themes/wp-secure-site/assets/brand/ahmed-192.webp 192w, /wp-content/themes/wp-secure-site/assets/brand/ahmed-400.webp 400w" sizes="220px" width="220" height="220" alt="Ahmed Aladdin" loading="lazy"></figure>' ) . wps_p( 'I build and harden WordPress sites: custom themes and plugins, performance and security. This site itself is a custom block theme, a scanner plugin I wrote and ACF-powered plans.' )
	. wps_p( '<a href="https://www.linkedin.com/in/ahmed-aladdin-3b52a81ab/" rel="me">LinkedIn</a> · <a href="https://aladdinpop.com/" rel="me">Portfolio: aladdinpop.com</a> · <a href="https://github.com/Ahmed-Aladdin-Khidr/wp-secure">Source on GitHub</a>' )
);
wps_page( 'contact', 'Summon help', "<!-- wp:shortcode -->[wps_contact]<!-- /wp:shortcode -->\n" );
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

$m_rows = array(
	array( 'HTTPS / TLS', 'HTTP→HTTPS redirect; HSTS (max-age, includeSubDomains, preload); mixed content on the home page; certificate expiry from Certificate Transparency logs (crt.sh).', 'Certificate expiry comes from public CT logs, not from a live TLS handshake, and shows "could not check" when crt.sh is down.' ),
	array( 'Security headers', 'Content-Security-Policy (present, unsafe-inline/eval), X-Frame-Options or frame-ancestors, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, Server/X-Powered-By version leaks and PHP end-of-life.', 'Only the home page response is read.' ),
	array( 'Cookies', 'Secure, HttpOnly and SameSite flags on cookies set by the home page.', 'Cookies set later (after login, on other pages) are not seen.' ),
	array( 'WordPress core', 'Version from the generator tag, RSS feed, readme.html and ?ver= on wp-includes assets, compared with the latest release from api.wordpress.org.', 'A hidden version is reported as good; we cannot see versions that are not exposed.' ),
	array( 'Plugins and themes', 'Plugins/themes referenced in the home page HTML, versions from ?ver= and readme.txt "Stable tag", compared with wordpress.org (outdated, closed, not updated for 2+ years). Known-vulnerability lookup runs only when a WPScan key is configured.', 'Plugins that load nothing on the home page are invisible from outside. Premium plugins are not on wordpress.org.' ),
	array( 'Exposed files', 'wp-config backups (.bak/.old/.save/~), .env, .git/HEAD, .svn, wp-content/debug.log, error_log, phpinfo.php, backup.zip/backup.sql, installer.php, searchreplacedb2.php, adminer.php; directory listing in uploads and plugins. Only the first 4 KB of each file is read; passwords are masked in the evidence.', 'Only common names are tried; a backup named differently will not be found.' ),
	array( 'User exposure', 'REST /wp/v2/users, ?author=1 redirect, oEmbed author name, users in wp-sitemap-users-1.xml.', '' ),
	array( 'Login surface', 'Whether wp-login.php is public, and signatures of rate-limit/CAPTCHA/2FA plugins; XML-RPC enabled and system.multicall available (one system.listMethods call).', 'Protection is detected from page signatures only. No login attempt is ever made.' ),
	array( 'Info leaks', 'readme.html, license.txt, REST API namespaces of backup/file-manager plugins, PHP notices shown in the HTML.', '' ),
	array( 'Email and DNS', 'SPF, DMARC policy, DKIM at common selectors, CAA and DNSSEC via DNS-over-HTTPS (Cloudflare).', 'DKIM with a custom selector cannot be found from outside.' ),
	array( 'Reputation hints', 'Known crypto-miner script hosts, hidden spam links (hidden elements with pharma/casino links); Google Safe Browsing when an API key is configured.', 'This is not a malware scan of your files.' ),
	array( 'WAF / CDN', 'Cloudflare, Sucuri, Wordfence and Akamai signatures (noted as a positive).', '' ),
);
$m_html = '<div class="wps-table"><table class="wps-hist"><tr><th>Area</th><th>What we check</th><th>Limits</th></tr>';
foreach ( $m_rows as $r ) { $m_html .= '<tr><td><strong>' . $r[0] . '</strong></td><td>' . $r[1] . '</td><td>' . ( $r[2] ?: '-' ) . '</td></tr>'; }
$m_html .= '</table></div>';
wps_page( 'methodology', 'Scanner methodology',
	wps_p( 'Every check is passive: only the requests a normal visitor could make (GET/HEAD, plus one XML-RPC <code>system.listMethods</code> call). No logins, no password guessing, no exploit payloads. At most 40 requests go to your site per scan; scans are rate-limited and need your confirmation that you own or may test the site.' )
	. wps_h( 'Scoring' ) . wps_p( 'Each failed or warning finding subtracts points by severity: critical 25, high 15, medium 8, low 3, info 0. Grade A is 90+, B 80+, C 70+, D 60+, E 45+, F below. "Could not check" never counts as a pass and does not change the score.' )
	. wps_h( 'Checks and their limits' ) . wps_html( $m_html )
	. wps_h( 'Data sources' ) . wps_p( 'api.wordpress.org (core and plugin versions), Cloudflare DNS-over-HTTPS, crt.sh (Certificate Transparency), and optionally WPScan and Google Safe Browsing when keys are set. Lookups are cached for 24 hours.' )
	. wps_p( 'A public scan cannot see your plugins list, users, file permissions or backups. That is what the <a href="/services/">audit</a> is for.' )
);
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
update_option( 'blogname', 'Aladdin Secure' );
update_option( 'blogdescription', 'Your WordPress security genie' );
update_option( 'permalink_structure', '/%postname%/' );

$nav = '<!-- wp:navigation-submenu {"label":"Services","url":"/services/"} --><!-- wp:navigation-link {"label":"Services","url":"/services/"} /--><!-- wp:navigation-link {"label":"Pricing","url":"/pricing/"} /--><!-- wp:navigation-link {"label":"Methodology","url":"/methodology/"} /--><!-- /wp:navigation-submenu -->'
	. '<!-- wp:navigation-link {"label":"Free scan","url":"/scanner/"} /--><!-- wp:navigation-link {"label":"Blog","url":"/blog/"} /--><!-- wp:navigation-link {"label":"About","url":"/about/"} /--><!-- wp:navigation-link {"label":"Contact","url":"/contact/"} /-->'
	. '<!-- wp:navigation-link {"label":"Sign in / up","url":"/account/","className":"wps-nav-signin"} /-->';
$navs = get_posts( array( 'post_type' => 'wp_navigation', 'numberposts' => -1 ) );
foreach ( $navs as $n ) { wp_delete_post( $n->ID, true ); }
wp_insert_post( array( 'post_type' => 'wp_navigation', 'post_status' => 'publish', 'post_title' => 'Main', 'post_content' => $nav ) );
echo "seeded\n";

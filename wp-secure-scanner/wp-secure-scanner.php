<?php
/**
 * Plugin Name: Aladdin Secure Scanner
 * Description: Free public-signal security check for WordPress sites. Shortcode: [wps_scanner]
 * Version: 0.1.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

final class WPS_Scanner {
	const ANON_LIMIT = 3;   // scans per 24h per hashed IP
	const USER_LIMIT = 20;  // scans per 24h per account
	const BURST      = 5;   // max scans per 10 min per IP, everyone
	const UA     = 'Aladdin-Secure-Scanner/0.1 (+https://secure.aladdinpop.com/scanner/)';

	/** @var array host => pinned IP for the current scan */
	private $pins = array();
	/** @var string reason the last request could not be checked */
	private $why = '';

	public static function boot() {
		$s = new self();
		add_shortcode( 'wps_scanner', array( $s, 'shortcode' ) );
		add_shortcode( 'wps_history', array( __CLASS__, 'history' ) );
		add_action( 'rest_api_init', array( $s, 'routes' ) );
		add_action( 'http_api_curl', array( $s, 'pin_curl' ), 10, 3 );
		add_action( 'init', array( __CLASS__, 'cpt' ) );
		add_filter( 'manage_wps_scan_posts_columns', array( __CLASS__, 'cols' ) );
		add_action( 'manage_wps_scan_posts_custom_column', array( __CLASS__, 'col' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filter_ui' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_q' ) );
		add_action( 'add_meta_boxes_wps_scan', array( __CLASS__, 'box' ) );
	}

	public static function cpt() {
		register_post_type(
			'wps_scan',
			array(
				'label'           => 'Scans',
				'labels'          => array( 'singular_name' => 'Scan', 'name' => 'Scans' ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-shield',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array(
					'edit_post' => 'manage_options', 'read_post' => 'manage_options', 'delete_post' => 'manage_options',
					'edit_posts' => 'manage_options', 'edit_others_posts' => 'manage_options', 'delete_posts' => 'manage_options',
					'publish_posts' => 'manage_options', 'read_private_posts' => 'manage_options', 'create_posts' => 'do_not_allow',
				),
				'map_meta_cap'    => false,
			)
		);
	}

	private static function save( $url, $out, $email, $ip ) {
		$fails = 0;
		foreach ( $out['checks'] as $c ) {
			$fails += 'fail' === $c['status'] ? 1 : 0;
		}
		$id = wp_insert_post( array( 'post_type' => 'wps_scan', 'post_status' => 'private', 'post_title' => $url, 'post_author' => get_current_user_id() ), true );
		if ( is_wp_error( $id ) ) {
			return;
		}
		update_post_meta( $id, '_wps_url', $url );
		update_post_meta( $id, '_wps_score', (int) $out['score'] );
		update_post_meta( $id, '_wps_fails', $fails );
		update_post_meta( $id, '_wps_findings', wp_slash( wp_json_encode( $out['checks'] ) ) );
		update_post_meta( $id, '_wps_report', wp_slash( wp_json_encode( $out ) ) );
		update_post_meta( $id, '_wps_grade', isset( $out['grade'] ) ? $out['grade'] : '' );
		update_post_meta( $id, '_wps_ip_hash', $ip );
		if ( $email ) {
			update_post_meta( $id, '_wps_email', $email );
		}
		update_post_meta( $id, '_wps_consent', current_time( 'mysql' ) );
		wps_store_cid( $id );
	}

	public static function cols( $c ) {
		return array( 'cb' => $c['cb'], 'title' => 'Site', 'grade' => 'Grade', 'score' => 'Score', 'fails' => 'Fails', 'email' => 'Email', 'date' => 'Date' );
	}

	public static function col( $col, $id ) {
		$map = array( 'score' => '_wps_score', 'fails' => '_wps_fails', 'email' => '_wps_email', 'grade' => '_wps_grade' );
		if ( isset( $map[ $col ] ) ) {
			echo esc_html( (string) get_post_meta( $id, $map[ $col ], true ) );
		}
	}

	public static function filter_ui( $type ) {
		if ( 'wps_scan' !== $type ) {
			return;
		}
		$v = isset( $_GET['wps_band'] ) ? sanitize_key( $_GET['wps_band'] ) : ''; // phpcs:ignore
		echo '<select name="wps_band"><option value="">All scores</option>';
		foreach ( array( 'low' => 'Score under 50', 'mid' => '50-79', 'high' => '80+', 'lead' => 'Has email' ) as $k => $l ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $v, $k, false ), esc_html( $l ) );
		}
		echo '</select>';
	}

	public static function filter_q( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'wps_scan' !== $q->get( 'post_type' ) || empty( $_GET['wps_band'] ) ) { // phpcs:ignore
			return;
		}
		$b = sanitize_key( $_GET['wps_band'] ); // phpcs:ignore
		$m = array(
			'low'  => array( 'key' => '_wps_score', 'value' => 50, 'compare' => '<', 'type' => 'NUMERIC' ),
			'mid'  => array( 'key' => '_wps_score', 'value' => array( 50, 79 ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ),
			'high' => array( 'key' => '_wps_score', 'value' => 80, 'compare' => '>=', 'type' => 'NUMERIC' ),
			'lead' => array( 'key' => '_wps_email', 'compare' => 'EXISTS' ),
		);
		if ( isset( $m[ $b ] ) ) {
			$q->set( 'meta_query', array( $m[ $b ] ) );
		}
	}

	public static function box() {
		add_meta_box( 'wps_findings', 'Findings', function ( $p ) {
			$f = json_decode( (string) get_post_meta( $p->ID, '_wps_findings', true ), true );
			echo '<p>Score: <b>' . esc_html( get_post_meta( $p->ID, '_wps_score', true ) ) . '</b> · Email: ' . esc_html( get_post_meta( $p->ID, '_wps_email', true ) ?: '-' ) . ' · Consent: ' . esc_html( get_post_meta( $p->ID, '_wps_consent', true ) ) . '</p><table class="widefat"><tr><th>Check</th><th>Status</th><th>Severity</th><th>Detail</th></tr>';
			foreach ( (array) $f as $c ) {
				printf( '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', esc_html( $c['label'] ), esc_html( $c['status'] ), esc_html( $c['severity'] ), esc_html( $c['detail'] ) );
			}
			echo '</table><h4>Full JSON report</h4><textarea readonly style="width:100%;height:220px;font-family:monospace">' . esc_textarea( (string) get_post_meta( $p->ID, '_wps_report', true ) ) . '</textarea>';
		}, 'wps_scan', 'normal' );
	}

	public function routes() {
		register_rest_route(
			'wps/v1',
			'/scan',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'args'                => array(
					'url'     => array( 'required' => true, 'type' => 'string' ),
					'consent' => array( 'required' => true, 'type' => 'boolean' ),
					'email'   => array( 'required' => false, 'type' => 'string' ),
				),
				'callback'            => array( $this, 'rest_scan' ),
			)
		);
		register_rest_route( 'wps/v1', '/quota', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => array( $this, 'rest_quota' ) ) );
	}

	public function rest_quota() {
		$q = self::quota();
		return array( 'user' => $q['user'], 'limit' => $q['limit'], 'remaining' => $q['remaining'] );
	}

	public static function history() {
		if ( ! is_user_logged_in() ) {
			return '';
		}
		$scans = get_posts( array( 'post_type' => 'wps_scan', 'post_status' => 'private', 'author' => get_current_user_id(), 'numberposts' => 50 ) );
		if ( ! $scans ) {
			return '<p>No scans yet. <a href="/scanner/">Run one</a>.</p>';
		}
		$h = '<h3>Your scans</h3><div class="wps-table"><table class="wps-hist"><tr><th>Site</th><th>Score</th><th>Fails</th><th>Date</th></tr>';
		foreach ( $scans as $p ) {
			$h .= sprintf( '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', esc_html( $p->post_title ), esc_html( get_post_meta( $p->ID, '_wps_score', true ) ), esc_html( get_post_meta( $p->ID, '_wps_fails', true ) ), esc_html( get_the_date( 'j M Y H:i', $p ) ) );
		}
		return $h . '</table></div>';
	}

	public function rest_scan( WP_REST_Request $r ) {
		if ( true !== $r['consent'] ) {
			return new WP_Error( 'no_consent', 'Please confirm you own or are authorised to test this site and agree to the privacy terms.', array( 'status' => 400 ) );
		}
		$email = trim( (string) $r['email'] );
		if ( '' !== $email && ! is_email( $email ) ) {
			return new WP_Error( 'bad_email', 'That email address is not valid (it is optional).', array( 'status' => 400 ) );
		}
		$email = $email ? sanitize_email( $email ) : '';
		if ( ! $email && is_user_logged_in() ) {
			$email = wp_get_current_user()->user_email;
		}
		$q = self::quota();
		if ( $q['remaining'] < 1 ) {
			return new WP_Error( 'quota', $q['user'] ? 'Daily limit reached (' . self::USER_LIMIT . ' scans). Try again tomorrow.' : 'Free limit reached. Create a free account to keep scanning.', array( 'status' => 429, 'signup' => ! $q['user'], 'remaining' => 0 ) );
		}
		$burst = 'wps_b_' . $q['ip_hash'];
		$b     = (int) get_transient( $burst );
		if ( $b >= self::BURST ) {
			return new WP_Error( 'rate_limited', 'Too many scans in a short time. Wait 10 minutes.', array( 'status' => 429 ) );
		}
		$ip = $q['ip_hash'];

		$worker = defined( 'WPS_WORKER_URL' ) && defined( 'WPS_WORKER_SECRET' );
		$target = self::validate( (string) $r['url'], ! $worker );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		set_transient( $burst, $b + 1, 10 * MINUTE_IN_SECONDS );
		set_transient( $q['key'], $q['used'] + 1, DAY_IN_SECONDS );
		$cache = 'wps_res_' . md5( $target['base'] );
		$hit   = get_transient( $cache );
		if ( $hit && ! is_user_logged_in() ) {
			self::save( $target['base'], $hit, $email, $ip );
			$hit['remaining'] = $q['remaining'] - 1;
			return $hit;
		}
		if ( $worker ) {
			$res = wp_remote_post( WPS_WORKER_URL, array( 'timeout' => 60, 'headers' => array( 'Content-Type' => 'application/json', 'X-WPS-Secret' => WPS_WORKER_SECRET ), 'body' => wp_json_encode( array( 'url' => $target['host'] ) ) ) );
			$out = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
			if ( ! is_array( $out ) || ! empty( $out['error'] ) ) {
				return new WP_Error( 'scan_failed', is_array( $out ) && ! empty( $out['error'] ) ? $out['error'] : 'The scanner service is not reachable right now.', array( 'status' => 400 ) );
			}
		} else {
			$this->pins = array( $target['host'] => $target['ip'] );
			$out        = $this->scan( $target );
		}
		set_transient( $cache, $out, 15 * MINUTE_IN_SECONDS );
		self::save( $target['base'], $out, $email, $ip );
		if ( is_user_logged_in() && function_exists( 'wps_send_mail' ) ) {
			$lines = array();
			foreach ( (array) ( $out['top5'] ?? array() ) as $t ) {
				$lines[] = '- [' . $t['severity'] . '] ' . $t['label'] . ': ' . $t['fix'];
			}
			$out['emailed'] = wps_send_mail( wp_get_current_user()->user_email, 'Your Aladdin Secure report: ' . $target['host'] . ' (' . ( $out['grade'] ?? '?' ) . ')', 'Site: ' . $out['site'] . "\nGrade: " . ( $out['grade'] ?? '?' ) . ' (' . (int) $out['score'] . "/100)\n\nTop fixes:\n" . implode( "\n", $lines ) . "\n\nFull report: " . home_url( '/account/' ) . "\n\nAladdin Secure, built by Ahmed Aladdin" );
		}
		$out['remaining'] = $q['remaining'] - 1;
		return $out;
	}

	/** Server-side quota for the current visitor. IPs are stored only as HMAC hashes. */
	public static function quota() {
		$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
		$hash = hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) );
		$uid  = get_current_user_id();
		$key  = $uid ? 'wps_qu_' . $uid : 'wps_qa_' . substr( $hash, 0, 40 );
		$lim  = $uid ? self::USER_LIMIT : self::ANON_LIMIT;
		$used = (int) get_transient( $key );
		return array( 'user' => (bool) $uid, 'limit' => $lim, 'used' => $used, 'remaining' => max( 0, $lim - $used ), 'key' => $key, 'ip_hash' => substr( $hash, 0, 40 ) );
	}

	/** Normalise + SSRF checks. Returns array(base, host, ip, scheme) or WP_Error. */
	public static function validate( $raw, $dns = true ) {
		$raw = trim( $raw );
		if ( strlen( $raw ) > 253 || '' === $raw ) {
			return new WP_Error( 'bad_url', 'Enter a site address like example.com.', array( 'status' => 400 ) );
		}
		if ( ! preg_match( '#^https?://#i', $raw ) ) {
			$raw = 'https://' . $raw;
		}
		$p = wp_parse_url( $raw );
		if ( empty( $p['host'] ) || isset( $p['user'] ) || isset( $p['pass'] ) ) {
			return new WP_Error( 'bad_url', 'That does not look like a public site address.', array( 'status' => 400 ) );
		}
		if ( isset( $p['port'] ) && ! in_array( (int) $p['port'], array( 80, 443 ), true ) ) {
			return new WP_Error( 'bad_port', 'Only standard ports (80/443) are scanned.', array( 'status' => 400 ) );
		}
		$host = strtolower( rtrim( $p['host'], '.' ) );
		if ( filter_var( $host, FILTER_VALIDATE_IP ) || ! preg_match( '/^([a-z0-9-]{1,63}\.)+[a-z]{2,63}$/', $host )
			|| preg_match( '/(^|\.)(localhost|local|internal|lan|home|corp|test|invalid)$/', $host ) ) {
			return new WP_Error( 'bad_host', 'Use a public domain name, not an IP or internal host.', array( 'status' => 400 ) );
		}
		$scheme = strtolower( $p['scheme'] );
		if ( ! $dns ) { // remote worker resolves and checks IPs itself.
			return array( 'base' => $scheme . '://' . $host, 'host' => $host, 'ip' => '', 'scheme' => $scheme );
		}
		$ips = self::resolve( $host );
		if ( ! $ips ) {
			return new WP_Error( 'no_dns', 'That domain does not resolve.', array( 'status' => 400 ) );
		}
		foreach ( $ips as $ip ) {
			if ( ! self::is_public_ip( $ip ) ) {
				return new WP_Error( 'private_ip', 'That domain points to a private or reserved address.', array( 'status' => 400 ) );
			}
		}
		$scheme = strtolower( $p['scheme'] );
		return array( 'base' => $scheme . '://' . $host, 'host' => $host, 'ip' => $ips[0], 'scheme' => $scheme );
	}

	private static function resolve( $host ) {
		$ips = array();
		$a   = @dns_get_record( $host, DNS_A + DNS_AAAA ); // phpcs:ignore
		foreach ( (array) $a as $rec ) {
			if ( ! empty( $rec['ip'] ) ) {
				$ips[] = $rec['ip'];
			}
			if ( ! empty( $rec['ipv6'] ) ) {
				$ips[] = $rec['ipv6'];
			}
		}
		if ( ! $ips ) {
			$v4 = gethostbynamel( $host );
			$ips = $v4 ? $v4 : array();
		}
		return array_values( array_unique( $ips ) );
	}

	public static function is_public_ip( $ip ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}
		// Ranges PHP's flags miss: CGNAT, benchmarking, IPv6 ULA/link-local, v4-mapped.
		$bad = array( '100.64.0.0/10', '198.18.0.0/15', '192.0.0.0/24', '192.0.2.0/24', '198.51.100.0/24', '203.0.113.0/24', '0.0.0.0/8' );
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$l = ip2long( $ip );
			foreach ( $bad as $cidr ) {
				list( $net, $bits ) = explode( '/', $cidr );
				$mask = -1 << ( 32 - (int) $bits );
				if ( ( $l & $mask ) === ( ip2long( $net ) & $mask ) ) {
					return false;
				}
			}
			return true;
		}
		$ip = strtolower( $ip );
		return ! preg_match( '/^(fc|fd|fe8|fe9|fea|feb|::ffff:|64:ff9b:|2001:db8)/', $ip );
	}

	/** Pin cURL to the validated IP so DNS rebinding cannot swap it mid-scan. */
	public function pin_curl( $h, $args, $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( $host && isset( $this->pins[ $host ] ) ) {
			$ip   = $this->pins[ $host ];
			$ip   = false !== strpos( $ip, ':' ) ? '[' . $ip . ']' : $ip;
			$port = 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) ? 443 : 80;
			curl_setopt( $h, CURLOPT_RESOLVE, array( "$host:$port:$ip" ) ); // phpcs:ignore
			curl_setopt( $h, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS ); // phpcs:ignore
		}
	}

	private function get( $url, $method = 'GET' ) {
		$res = wp_safe_remote_request(
			$url,
			array(
				'method'              => $method,
				'timeout'             => 6,
				'redirection'         => 0, // never follow: a redirect could point inside.
				'user-agent'          => self::UA,
				'limit_response_size' => 300 * KB_IN_BYTES,
				'reject_unsafe_urls'  => true,
			)
		);
		if ( is_wp_error( $res ) ) {
			$this->why = 'request failed (' . $res->get_error_message() . ').';
			return null;
		}
		$b = (string) wp_remote_retrieve_body( $res );
		if ( preg_match( '#/aes\.js|slowAES|Just a moment\.\.\.|cf-chl|challenge-platform|captcha#i', substr( $b, 0, 20000 ) ) ) {
			$this->why = 'the site answered with a bot-check / challenge page, so the real response was not visible.';
			return null;
		}
		return $res;
	}

	private function scan( array $t ) {
		$checks = array();
		$https  = 'https://' . $t['host'];
		$home   = $this->get( $https . '/' );

		// 1. HTTPS
		$plain = $this->get( 'http://' . $t['host'] . '/' );
		$loc   = $plain ? (string) wp_remote_retrieve_header( $plain, 'location' ) : '';
		$ok    = (bool) $home;
		$redir = $plain && in_array( wp_remote_retrieve_response_code( $plain ), array( 301, 302, 307, 308 ), true ) && 0 === stripos( $loc, 'https://' );
		$checks[] = self::c( 'https', 'HTTPS', $ok && $redir ? 'pass' : ( $ok ? 'warn' : 'fail' ),
			$ok ? ( $redir ? 'HTTPS works and HTTP redirects to it.' : 'HTTPS works, but plain HTTP does not redirect to it.' ) : 'The site did not answer over HTTPS.',
			'Install a free certificate (Let\'s Encrypt or Cloudflare) and force a 301 redirect from http:// to https://.', $ok ? 'medium' : 'high' );
		if ( $plain === null && $ok ) {
			$checks[0]['detail'] = 'HTTPS works; plain HTTP did not answer (port 80 closed or blocked), which is fine.';
			$checks[0]['status'] = 'pass';
			$checks[0]['severity'] = 'none';
		}

		if ( ! $home ) {
			if ( false !== strpos( $this->why, 'bot-check' ) ) {
				$checks = array( $this->na( 'all', 'All checks', $this->why . ' Try again later or test from a browser.' ) );
			}
			return array( 'site' => $https, 'checks' => $checks, 'score' => null );
		}

		// 2. Security headers
		$want = array(
			'strict-transport-security' => 'Strict-Transport-Security',
			'x-content-type-options'    => 'X-Content-Type-Options',
			'x-frame-options'           => 'X-Frame-Options (or CSP frame-ancestors)',
			'referrer-policy'           => 'Referrer-Policy',
			'content-security-policy'   => 'Content-Security-Policy',
			'permissions-policy'        => 'Permissions-Policy',
		);
		$missing = array();
		foreach ( $want as $h => $label ) {
			if ( '' === (string) wp_remote_retrieve_header( $home, $h ) ) {
				if ( 'x-frame-options' === $h && false !== stripos( (string) wp_remote_retrieve_header( $home, 'content-security-policy' ), 'frame-ancestors' ) ) {
					continue;
				}
				$missing[] = $label;
			}
		}
		$checks[] = self::c( 'headers', 'Security headers', ! $missing ? 'pass' : ( count( $missing ) > 3 ? 'fail' : 'warn' ),
			$missing ? 'Missing: ' . implode( ', ', $missing ) . '.' : 'All six recommended headers are set.',
			'Send the missing headers from the server, Cloudflare Transform Rules, or a small mu-plugin using the send_headers hook.', count( $missing ) > 3 ? 'medium' : 'low' );

		// 3. Exposed WordPress version
		$body  = (string) wp_remote_retrieve_body( $home );
		$found = array();
		if ( preg_match( '/<meta[^>]+name=["\']generator["\'][^>]+content=["\']WordPress\s*([\d.]+)/i', $body, $m ) ) {
			$found[] = 'generator meta tag (' . $m[1] . ')';
		}
		if ( preg_match( '/[?&]ver=(\d+\.\d+(?:\.\d+)?)["\'&]/', $body ) && false !== strpos( $body, 'wp-includes' ) ) {
			$found[] = '?ver= on core assets';
		}
		if ( preg_match_all( '#/wp-content/plugins/([a-z0-9_-]+)/[^"\'\s]*?\?ver=([\d.]+)#i', $body, $pm, PREG_SET_ORDER ) ) {
			$pl = array();
			foreach ( $pm as $x ) {
				$pl[ $x[1] ] = $x[1] . ' ' . $x[2];
			}
			$found[] = 'plugin asset versions (' . implode( ', ', array_slice( $pl, 0, 8 ) ) . ')';
		}
		$readme = $this->get( $https . '/readme.html' );
		if ( $readme && 200 === wp_remote_retrieve_response_code( $readme ) && false !== stripos( wp_remote_retrieve_body( $readme ), 'wordpress' ) ) {
			$found[] = '/readme.html';
		}
		$is_wp = false !== strpos( $body, '/wp-content/' ) || false !== strpos( $body, '/wp-includes/' ) || $found;
		$checks[] = self::c( 'version', 'WordPress version exposure', $found ? 'warn' : 'pass',
			$found ? 'Version hints found in: ' . implode( ', ', $found ) . '.' : ( $is_wp ? 'No version found in meta tags or readme.' : 'No WordPress fingerprints found.' ),
			'Remove the generator tag (remove_action wp_head wp_generator), delete readme.html, strip ?ver= from asset URLs, and keep core and plugins updated.', 'low' );

		// 4. XML-RPC
		$x    = $this->get( $https . '/xmlrpc.php', 'POST' );
		$code = $x ? wp_remote_retrieve_response_code( $x ) : 0;
		if ( ! $x ) {
			$checks[] = $this->na( 'xmlrpc', 'XML-RPC (xmlrpc.php)', $this->why );
		}
		$open = $x && 200 === $code && false !== stripos( wp_remote_retrieve_body( $x ), 'methodResponse' );
		if ( $x ) $checks[] = self::c( 'xmlrpc', 'XML-RPC (xmlrpc.php)', $open ? 'fail' : 'pass',
			$open ? 'xmlrpc.php answers requests. It is a common brute-force and pingback target.' : 'xmlrpc.php is blocked or absent (HTTP ' . $code . ').',
			'Block xmlrpc.php at the server or with add_filter( \'xmlrpc_enabled\', \'__return_false\' ) unless Jetpack or the mobile app needs it.', 'medium' );

		// 5. Directory listing
		$u    = $this->get( $https . '/wp-content/uploads/' );
		if ( ! $u ) {
			$checks[] = $this->na( 'listing', 'Directory listing (/wp-content/uploads/)', $this->why );
		}
		$list = $u && 200 === wp_remote_retrieve_response_code( $u ) && preg_match( '/<title>\s*Index of|Parent Directory/i', wp_remote_retrieve_body( $u ) );
		if ( $u ) $checks[] = self::c( 'listing', 'Directory listing (/wp-content/uploads/)', $list ? 'fail' : 'pass',
			$list ? 'The uploads folder lists its files to anyone.' : 'No directory listing on the uploads folder.',
			'Add "Options -Indexes" to .htaccess (Apache) or autoindex off (nginx), or drop an empty index.php in the folder.', 'medium' );

		// 6. REST users endpoint
		$r     = $this->get( $https . '/wp-json/wp/v2/users' );
		$users = array();
		if ( $r && 200 === wp_remote_retrieve_response_code( $r ) ) {
			$j = json_decode( wp_remote_retrieve_body( $r ), true );
			if ( is_array( $j ) ) {
				foreach ( array_slice( $j, 0, 20 ) as $usr ) {
					if ( is_array( $usr ) && isset( $usr['slug'] ) ) {
						$users[] = $usr['slug'];
					}
				}
			}
		}
		if ( ! $r ) {
			$checks[] = $this->na( 'users', 'REST API user list', $this->why );
		} else $checks[] = self::c( 'users', 'REST API user list', $users ? 'fail' : 'pass',
			$users ? count( $users ) . ' username(s) are listed at /wp-json/wp/v2/users. Attackers use them for login guessing.' : 'The public REST user list is not exposed.',
			'Restrict the users endpoint to logged-in users (rest_endpoints filter or a security plugin) and use display names that differ from logins.', 'medium' );

		// 7. ?author= enumeration
		$au = $this->get( $https . '/?author=1' );
		if ( ! $au ) {
			$checks[] = $this->na( 'author', '?author= enumeration', $this->why );
		} else {
			$al   = (string) wp_remote_retrieve_header( $au, 'location' );
			$slug = preg_match( '#/author/([^/?]+)#', $al, $am ) ? $am[1] : ( preg_match( '#<body[^>]+author-([a-z0-9_-]+)#i', (string) wp_remote_retrieve_body( $au ), $am2 ) && ! ctype_digit( $am2[1] ) ? $am2[1] : '' );
			$checks[] = self::c( 'author', '?author= enumeration', $slug ? 'fail' : 'pass',
				$slug ? '/?author=1 reveals the username "' . $slug . '".' : '/?author=1 does not reveal a username.',
				'Redirect ?author= requests to the home page for visitors (template_redirect hook) or block them at the firewall.', 'medium' );
		}

		// 8. Exposed files
		$exposed = array();
		$probe   = array( '/license.txt' => 'license.txt', '/wp-config.php.bak' => 'wp-config.php.bak', '/wp-config.php~' => 'wp-config.php~', '/wp-config.old' => 'wp-config.old', '/wp-config.php.save' => 'wp-config.php.save', '/.wp-config.php.swp' => '.wp-config.php.swp' );
		$secret  = false;
		$reached = 0;
		foreach ( $probe as $path => $name ) {
			$f = $this->get( $https . $path );
			$reached += $f ? 1 : 0;
			if ( $f && 200 === wp_remote_retrieve_response_code( $f ) ) {
				$b = (string) wp_remote_retrieve_body( $f );
				if ( 'license.txt' === $name ? false !== stripos( $b, 'WordPress' ) : ( false !== strpos( $b, 'DB_PASSWORD' ) || false !== strpos( $b, 'DB_NAME' ) ) ) {
					$exposed[] = $name;
					$secret    = $secret || 'license.txt' !== $name;
				}
			}
		}
		if ( $reached < 1 ) {
			$checks[] = $this->na( 'files', 'Exposed files (license.txt, wp-config backups)', $this->why );
		} else $checks[] = self::c( 'files', 'Exposed files (license.txt, wp-config backups)', $secret ? 'fail' : ( $exposed ? 'warn' : 'pass' ),
			$exposed ? 'Publicly readable: ' . implode( ', ', $exposed ) . ( $secret ? '. A config backup leaks database credentials: rotate them now.' : '.' ) : 'No license.txt or wp-config backup files found.',
			'Delete backup copies of wp-config.php, block *.bak/*.old/*.save/*.swp at the server, and remove license.txt.', $secret ? 'critical' : 'low' );

		// 9. Login page
		$lg = $this->get( $https . '/wp-login.php' );
		if ( ! $lg ) {
			$checks[] = $this->na( 'login', 'Login page (/wp-login.php)', $this->why );
		} else {
			$lc   = wp_remote_retrieve_response_code( $lg );
			$open = 200 === $lc && false !== stripos( (string) wp_remote_retrieve_body( $lg ), 'user_login' );
			$checks[] = self::c( 'login', 'Login page (/wp-login.php)', $open ? 'warn' : 'pass',
				$open ? 'The default login form is public (HTTP 200). That is normal, but it needs brute-force protection.' : 'Default login is not publicly served (HTTP ' . $lc . ').',
				'Add login rate limiting and 2FA; optionally restrict /wp-login.php by IP or put it behind a challenge.', 'low' );
		}

		$pts = array( 'pass' => 2, 'warn' => 1, 'fail' => 0 );
		$sum = 0;
		$cnt = 0;
		foreach ( $checks as $c ) {
			if ( isset( $pts[ $c['status'] ] ) ) {
				$sum += $pts[ $c['status'] ];
				++$cnt;
			}
		}
		return array(
			'site'   => $https,
			'is_wp'  => (bool) $is_wp,
			'score'  => (int) round( 100 * $sum / ( 2 * max( 1, $cnt ) ) ),
			'checks' => $checks,
		);
	}

	private static function c( $id, $label, $status, $detail, $fix, $severity = 'medium' ) {
		if ( 'pass' === $status ) {
			$severity = 'none';
		}
		return compact( 'id', 'label', 'status', 'severity', 'detail', 'fix' );
	}

	private function na( $id, $label, $why ) {
		return array( 'id' => $id, 'label' => $label, 'status' => 'unknown', 'severity' => 'none', 'detail' => 'Could not check: ' . $why, 'fix' => '' );
	}

	public function shortcode( $atts ) {
		$a = shortcode_atts( array( 'cta' => '/pricing/', 'privacy' => '/privacy/' ), $atts );
		wp_enqueue_style( 'wps-scanner', plugins_url( 'assets/scanner.css', __FILE__ ), array(), '0.1.0' );
		wp_enqueue_script( 'wps-scanner', plugins_url( 'assets/scanner.js', __FILE__ ), array(), '0.4.0', true );
		wp_localize_script( 'wps-scanner', 'WPS', array( 'endpoint' => esc_url_raw( rest_url( 'wps/v1/scan' ) ), 'cta' => esc_url( $a['cta'] ), 'quota' => esc_url_raw( rest_url( 'wps/v1/quota' ) ), 'nonce' => wp_create_nonce( 'wp_rest' ) ) );
		$ic = esc_url( get_theme_file_uri( 'assets/icons.svg' ) );
		return '<div class="wps-scan wps-wide"><form class="wps-form wps-card wps-scan-card" novalidate data-m="descend">'
			. '<label for="wps-url" class="screen-reader-text">Your site address</label>'
			. '<div class="wps-pill"><svg class="wps-fico" aria-hidden="true"><use href="' . $ic . '#lamp"/></svg><input id="wps-url" name="url" type="text" inputmode="url" placeholder="yoursite.com" maxlength="253" required>'
			. '<button type="submit" class="wps-btn" disabled>Scan my site</button></div>'
			. '<div class="wps-field wps-float wps-email-row"><svg class="wps-fico" aria-hidden="true"><use href="' . $ic . '#key"/></svg><input id="wps-email" name="email" type="email" maxlength="190" placeholder=" "><label for="wps-email">Email for the report <em class="wps-tag">optional</em></label></div>'
			. '<label class="wps-consent"><input type="checkbox" name="consent" required><span class="wps-tick" aria-hidden="true"></span><span>I own this site or may test it.<br>The result is stored. <a href="' . esc_url( $a['privacy'] ) . '">Privacy</a></span></label>'
			. '<p class="wps-hint" aria-live="polite">Tick the box to start the scan.</p>'
			. '<p class="wps-quota"><span class="wps-left wps-badge-pill"></span> <a href="/account/" class="wps-more">Get 20/day free</a></p></form>'
			. '<div class="wps-out" aria-live="polite"></div></div>';
	}
}

require __DIR__ . '/mail.php';
require __DIR__ . '/signup.php';
require __DIR__ . '/leads.php';
require __DIR__ . '/tracking.php';
WPS_Scanner::boot();

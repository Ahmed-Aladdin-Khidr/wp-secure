# Aladdin Secure

A WordPress security-agency site with a free public scanner. Block theme + custom scanner plugin + ACF-powered plans.
Live: https://secure.aladdinpop.com (pending hosting) · Scan API: https://scan.aladdinpop.com (Cloudflare Worker)

## What's inside
- `wp-secure-site/` block theme: hero, services, sticky blurred header with mobile menu, multi-column footer, hero with live scanner + labelled sample result, starting-price cards from an ACF "Plans" CPT (`[wps_plans]`), blog, and its own hardening (headers, XML-RPC off, user enumeration blocked).
- `wp-secure-scanner/` plugin:
  - `[wps_scanner]` checks only public signals: HTTPS + redirect, 6 security headers, WP/plugin versions (generator, readme.html, `?ver=`), xmlrpc.php, `/wp/v2/users`, `?author=` enumeration, uploads directory listing, license.txt and wp-config backups, `/wp-login.php`. Each finding has a severity and a fix; anything blocked shows "could not check" with the reason.
  - SSRF-safe: public domains only, ports 80/443, all A/AAAA records must be public, IP pinned through cURL (no DNS rebinding), redirects never followed, 300 KB cap.
  - Limits (server-side): 3 scans/24h per hashed IP, 20/day per account, 5 per 10 min burst. Required authorisation/privacy consent.
  - Every scan is stored as a private "Scan" post (admins only): URL, score, findings JSON, HMAC'd IP, optional email; columns and score/lead filters.
  - `[wps_signup]`: email + password subscriber accounts, separate unticked email opt-in, double opt-in link, honeypot + rate limit, consent columns on Users.
  - `[wps_contact]`: name, email, message; nonce, honeypot, 3/hour limit, client + server validation; saved as private "Lead" posts (date, name, email, status).
  - Email via Brevo (Settings → Aladdin Secure): key from that masked field or `BREVO_API_KEY` in wp-config.php, test button, 280/day cap, failures logged and never break signup. No key ships in this repo.
- `scan-worker/` Cloudflare Worker running the same checks for hosts that block outbound HTTP. Plugin uses it when `WPS_WORKER_URL` and `WPS_WORKER_SECRET` are defined in wp-config.php. Optional `/mail` route sends via Brevo with a Worker secret.

## Run locally
    docker compose up -d db wp
    docker compose run --rm cli wp core install --url=http://localhost:8089 --title="Aladdin Secure" --admin_user=admin --admin_email=you@example.com --prompt=admin_password
    docker compose run --rm cli wp plugin install advanced-custom-fields --activate
    docker compose run --rm cli wp theme activate wp-secure-site
    docker compose run --rm cli wp plugin activate wp-secure-scanner
    docker compose run --rm cli wp eval-file /seed/seed.php

## Notes
- Free hosts without PHP mail: signups are still logged; opt-in stays "pending" until an email key is set.
- Only scan sites you own or may test.

License: GPL-2.0-or-later.

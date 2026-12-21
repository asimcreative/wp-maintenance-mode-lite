=== WP Maintenance Mode Lite ===
Contributors: asimcreative
Tags: maintenance mode, coming soon, under construction, 503, maintenance
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight maintenance and coming-soon mode: 503 with Retry-After, secret bypass link, capability bypass and a custom page with no external assets.

== Description ==

WP Maintenance Mode Lite closes your site to visitors with a clean, customisable page while you and your team keep working on the real site. It sends the HTTP status search engines expect, never blocks the login page, dashboard or REST API, and loads nothing from third parties.

= Features =

* **Maintenance mode** sends 503 Service Unavailable with a Retry-After header. **Coming soon mode** sends 200 OK with noindex.
* **Retry-After** uses the time left on the countdown, or a value you choose.
* **Bypass by capability**: administrators, editors, authors, contributors or any logged-in user.
* **Secret bypass link** for clients and testers, with a signed cookie that lasts as long as you choose. Regenerate it to revoke access.
* **Always open**: wp-login.php, wp-admin, admin-ajax.php, REST API, WP-Cron, robots.txt, plus your own paths with * wildcards.
* **Custom page**: title, heading, message, logo, colours and a live countdown.
* **No external assets**: inline CSS and JavaScript, system fonts, your own logo.
* **End automatically** when the countdown reaches zero.
* **Admin bar indicator** while the site is closed, and an administrator preview.
* **Cache aware**: no-cache headers and DONOTCACHEPAGE.
* **Theme override** with a wpmml-page.php template.

= For developers =

Hooks: `wpmml_settings`, `wpmml_is_active`, `wpmml_can_bypass`, `wpmml_page_data`, `wpmml_template_file`, `wpmml_before_page`. See the README on GitHub for examples.

= Privacy =

No external requests, no tracking, no telemetry. The bypass cookie is a functional cookie containing a signature, not personal data.

== Installation ==

1. Upload the `wp-maintenance-mode-lite` folder to `/wp-content/plugins/`, or install the zip via Plugins > Add New > Upload Plugin.
2. Activate the plugin. Nothing changes for visitors until you enable the mode.
3. Go to Settings > Maintenance Mode, design the page, preview it, then enable maintenance mode.

== Frequently Asked Questions ==

= Is WP Maintenance Mode Lite free? =

Yes. It is free, open-source software licensed GPL-2.0-or-later.

= Will maintenance mode hurt my SEO? =

Short maintenance windows with 503 + Retry-After are what search engines recommend. Do not leave a live site on 503 for days; for a site that has not launched, use coming-soon mode (200 + noindex) instead.

= Can I still log in while maintenance mode is on? =

Yes. /wp-login.php and /wp-admin/ are never blocked. After logging in with a bypassing role you see the real site.

= Does the REST API stay open? =

Yes, so the block editor, WooCommerce, the mobile apps and webhooks keep working. Content that is public through the REST API stays public. If that matters, restrict the REST API separately.

= Why does a visitor still see the old site? =

A page cache, CDN or the browser cache served a copy made before you enabled the mode. Purge the cache. The plugin sends no-cache headers and DONOTCACHEPAGE, but cannot clear caches that already exist.

= How do I revoke access for someone who has the bypass link? =

Click Regenerate link. Every cookie signed for the old key stops working immediately.

= Does the plugin make external requests or collect data? =

No. The page uses only inline CSS and JavaScript and your own logo. No tracking, no telemetry.

== Changelog ==

= 1.0.1 =
* Fix: The countdown used the visitor's own clock. On a device whose clock runs ahead it showed too little time, and once it reached zero early the page reloaded itself every 5 seconds until the real end. It now counts from the time left on the server.
* Fix: Always-open paths typed with letters outside ASCII lost those letters when saved: `/café-menu/` became `/caf-menu/` and an Urdu path disappeared from the list. They are now stored percent-encoded, as in the browser's address, and match the page.
* Fix: Always-open paths with non-ASCII characters never matched. A URL pasted from the browser (for example a page with an Urdu or accented slug) is saved percent-encoded, such as `/%d8%b1%d8%a7%d8%a8%d8%b7%db%81/`, while the request path is decoded before matching, so the page stayed behind maintenance mode. Patterns are now decoded before they are compared.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.1 =
Bug fixes, see the changelog.

= 1.0.0 =
Initial release.

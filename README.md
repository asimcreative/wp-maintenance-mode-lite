# WP Maintenance Mode Lite: WordPress maintenance mode and coming soon page with a proper 503

WP Maintenance Mode Lite is a free, open-source WordPress plugin for site owners and developers that puts a site into maintenance or coming-soon mode with a clean page, a proper `503 Service Unavailable` and `Retry-After` header, and a secret bypass link. You, your team and anyone with the link keep seeing the real site. Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

```bash
cd wp-content/plugins && git clone https://github.com/asimcreative/wp-maintenance-mode-lite.git
```

[![CI](https://github.com/asimcreative/wp-maintenance-mode-lite/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/wp-maintenance-mode-lite/actions/workflows/ci.yml) [![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE) [![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/) [![WordPress 6.4+](https://img.shields.io/badge/WordPress-6.4%2B-21759b.svg)](https://wordpress.org/)

![The maintenance page shown to visitors by WP Maintenance Mode Lite: site logo, "We will be back soon" heading, message, live countdown and expected back time](docs/screenshot.png)

Most maintenance plugins ship a page builder, a template marketplace, Google Fonts and a subscription form. Usually you need something much simpler: close the site for an hour, tell search engines it is temporary, let the client preview the work, and not forget to reopen it. This plugin does that and nothing more.

## Features

- **Correct HTTP semantics.** Maintenance mode sends `503 Service Unavailable` with `Retry-After`, so search engines keep your rankings during short outages. Coming-soon mode sends `200 OK` with `noindex` for sites that have not launched.
- **Smart Retry-After.** With a countdown set, Retry-After is the time left; otherwise a value you choose (default one hour).
- **Bypass by capability.** Pick who sees the real site when logged in: administrators, editors, authors, contributors or any logged-in user.
- **Secret bypass link.** Share `https://example.com/?wpmml_bypass=<key>` with clients or testers. Opening it sets an HttpOnly, SameSite=Lax cookie (HMAC-signed, never the raw key) and redirects to the clean URL. Regenerate the link to revoke every cookie at once.
- **Never locks you out.** wp-login.php, wp-admin, admin-ajax.php, the REST API, WP-Cron, WP-CLI, `robots.txt` and the favicon are never blocked. Add your own always-open paths (webhooks, a landing page) with optional `*` wildcards.
- **Customisable page.** Browser title, heading, message (basic HTML), logo from the media library, background / text / accent colours and a live countdown. Defaults are translated when fields are empty.
- **No external assets.** Inline CSS, system font stack, a few lines of inline JavaScript for the countdown. The visitor's browser makes no request to any third party.
- **End automatically.** Optionally reopen the site when the countdown reaches zero; the page reloads itself when time is up.
- **Admin bar indicator.** A red "Maintenance mode" item in the toolbar while the site is closed, with a preview link.
- **Preview.** Administrators can preview the page at any time (`?wpmml_preview=1`), even while the mode is off.
- **Cache aware.** Sends no-cache headers and defines `DONOTCACHEPAGE` for page-cache plugins.
- **Theme override.** Drop a `wpmml-page.php` into your theme to replace the built-in page.

## Requirements

- WordPress 6.4 or later
- PHP 7.4 or later (8.x supported)
- No other dependencies. Single sites and multisite (settings are per site).

## Installation

1. Download the latest release zip from the [GitHub repository](https://github.com/asimcreative/wp-maintenance-mode-lite), or clone it into `wp-content/plugins/wp-maintenance-mode-lite`.
2. Upload it via **Plugins → Add New → Upload Plugin** and activate **WP Maintenance Mode Lite**. Nothing changes for visitors yet.
3. Open **Settings → Maintenance Mode**, design the page, click **Preview page**, then tick **Maintenance mode** and save.
4. If you use a page cache or CDN, purge it after switching the mode on or off.

```bash
cd wp-content/plugins
git clone https://github.com/asimcreative/wp-maintenance-mode-lite.git
```

## Settings reference

Settings are stored in the `wpmml_settings` option (array) and edited under **Settings → Maintenance Mode** (requires `manage_options`). The secret key lives in its own option, `wpmml_bypass_key`.

| Setting | Key | Values | Default |
| --- | --- | --- | --- |
| Maintenance mode | `enabled` | bool | `false` |
| Mode | `mode` | `maintenance` (503), `coming_soon` (200 + noindex) | `maintenance` |
| Retry-After (seconds) | `retry_after` | 60–604800 | `3600` |
| Logged-in users who bypass | `bypass_capability` | `manage_options`, `edit_others_posts`, `publish_posts`, `edit_posts`, `read` | `manage_options` |
| Bypass link lasts (days) | `bypass_days` | 1–365 | `7` |
| Always open paths | `excluded_paths` | list of paths, `*` suffix for prefixes, max 50 | empty |
| Browser title | `page_title` | text, max 200 chars | site name + heading |
| Heading | `heading` | text, max 200 chars | "We will be back soon" / "Coming soon" |
| Message | `message` | basic HTML (`wp_kses_post`), max 5000 chars | translated default |
| Logo | `logo_id` | image attachment ID | `0` (none) |
| Background / text / accent colour | `background_color`, `text_color`, `accent_color` | `#rgb` or `#rrggbb` | `#f5f5f4`, `#1c1917`, `#2563eb` |
| Back online at | `countdown_end` | `Y-m-d H:i` in the site time zone | empty |
| Show countdown | `show_countdown` | bool | `true` |
| End automatically | `auto_end` | bool | `false` |

### Excluded path examples

```
/webhook/payments     exact path (trailing slash ignored)
/landing/*            /landing/ and everything below it
https://example.com/thank-you/   full URLs are reduced to their path
```

Paths are relative to the site's home URL, so on a site installed at `example.com/blog`, `/landing/*` means `example.com/blog/landing/...`.

## Hooks

| Hook | Type | Arguments | Use it to |
| --- | --- | --- | --- |
| `wpmml_settings` | filter | `array $settings` | Force settings from code. The result is sanitized again. |
| `wpmml_is_active` | filter | `bool $active, array $settings` | Turn maintenance on or off for specific requests. |
| `wpmml_can_bypass` | filter | `bool $can, array $settings` | Let specific visitors through (e.g. an office IP). |
| `wpmml_page_data` | filter | `array $data` | Change texts, logo HTML or countdown before rendering. |
| `wpmml_template_file` | filter | `string $file` | Use your own template file (defaults to the theme's `wpmml-page.php`). |
| `wpmml_before_page` | action | `array $settings` | Run code (logging, extra headers) right before the page is printed. |

```php
// Let the office network through without logging in.
add_filter( 'wpmml_can_bypass', function ( $can ) {
	return $can || ( isset( $_SERVER['REMOTE_ADDR'] ) && '203.0.113.10' === $_SERVER['REMOTE_ADDR'] );
} );

// Keep the WooCommerce cart and checkout open during a content freeze.
add_filter( 'wpmml_is_active', function ( $active ) {
	return $active && ! ( function_exists( 'is_checkout' ) && ( is_cart() || is_checkout() ) );
} );
```

### Theme template

Create `wpmml-page.php` in your (child) theme. It receives `$wpmml`, an array with `settings`, `texts` (`title`, `heading`, `message`), `site_name`, `logo_html` and `countdown_end` (Unix timestamp or `null`). Status codes and headers are already sent; just print a full HTML document and escape your output.

## FAQ

### Is WP Maintenance Mode Lite free?

Yes. It is free, open-source software licensed GPL-2.0-or-later.

### Will maintenance mode hurt my SEO?

Short maintenance windows with `503` + `Retry-After` are what search engines recommend. Do not leave a live site on 503 for days; for a site that has not launched, use coming-soon mode (200 + noindex) instead.

### Can I still log in while maintenance mode is on?

Yes. `/wp-login.php` and `/wp-admin/` are never blocked. After logging in with a bypassing role you see the real site.

### Does the REST API stay open?

Yes, so the block editor, WooCommerce, the mobile apps and webhooks keep working. Content that is public through the REST API stays public. If that matters, restrict the REST API separately.

### Why does a visitor still see the old site?

A page cache, CDN or the browser cache served a copy made before you enabled the mode. Purge the cache. The plugin sends no-cache headers and `DONOTCACHEPAGE`, but cannot clear caches that already exist.

### How do I revoke access for someone who has the bypass link?

Click **Regenerate link**. Every cookie signed for the old key stops working immediately.

### Does the plugin make external requests or collect data?

No. The page uses only inline CSS and JavaScript and your own logo. No tracking, no telemetry.

## Development

```bash
composer install
composer test    # PHPUnit unit tests: settings sanitizer, bypass cookie, request rules, uninstall
composer phpcs   # WordPress coding standards
```

`Settings`, `Bypass` and `Rules` do not call WordPress functions and are tested with plain PHPUnit. `Gate` wires them to `template_redirect`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

---

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

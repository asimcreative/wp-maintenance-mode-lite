# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## [1.0.1] - 2026-12-21

### Fixed

- The countdown used the visitor's own clock. On a device whose clock runs ahead it showed too little time, and once it reached zero early the page reloaded itself every 5 seconds until the real end. It now counts from the time left on the server.
- Always-open paths typed with letters outside ASCII lost those letters when saved: `/café-menu/` became `/caf-menu/` and an Urdu path disappeared from the list. They are now stored percent-encoded, as in the browser's address, and match the page.
- Always-open paths with non-ASCII characters never matched. A URL pasted from the browser (for example a page with an Urdu or accented slug) is saved percent-encoded, such as `/%d8%b1%d8%a7%d8%a8%d8%b7%db%81/`, while the request path is decoded before matching, so the page stayed behind maintenance mode. Patterns are now decoded before they are compared.

## [1.0.0] - 2026-12-16

### Added

- Maintenance mode with `503 Service Unavailable` and `Retry-After`, and coming-soon mode with `200 OK` and `noindex`.
- Retry-After based on the countdown when one is set, otherwise a configurable value.
- Bypass for logged-in users with a chosen capability.
- Secret bypass link that sets an HMAC-signed, HttpOnly, SameSite=Lax cookie and redirects to the clean URL; regenerating the link revokes all cookies.
- Never blocks wp-login.php, wp-admin, admin-ajax.php, the REST API, WP-Cron, WP-CLI, robots.txt or the favicon; custom always-open paths with `*` wildcards.
- Customisable page: browser title, heading, message, logo, colours and a live countdown, with no external assets.
- Optional automatic end when the countdown reaches zero.
- Admin bar indicator with a preview link, and an administrator preview at `?wpmml_preview=1`.
- No-cache headers and `DONOTCACHEPAGE` for page-cache plugins.
- Theme override through `wpmml-page.php`.
- Filters and actions: `wpmml_settings`, `wpmml_is_active`, `wpmml_can_bypass`, `wpmml_page_data`, `wpmml_template_file`, `wpmml_before_page`.
- Uninstall cleanup for single sites and multisite.
- PHPUnit tests for the settings sanitizer, bypass key and cookie, request and schedule rules, and uninstall.

[1.0.1]: https://github.com/asimcreative/wp-maintenance-mode-lite/releases/tag/v1.0.1
[1.0.0]: https://github.com/asimcreative/wp-maintenance-mode-lite/releases/tag/v1.0.0

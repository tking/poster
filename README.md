# Poster

**Poster** is a lightweight, database-free blog engine written in PHP. Unlike traditional blogging platforms, Poster stores posts, comments, trackbacks, categories, and users as plain files—requiring no database server (such as MySQL or PostgreSQL), only web hosting with PHP support.

This repository is a modernized continuation of **Poster 1.0.12** (originally created by [Andrea Bolognani](https://kiyuko.org/) and maintained at [kiyuko.org/software/poster](https://kiyuko.org/software/poster)), updated for **PHP 8.3–8.5**, hardened against common web vulnerabilities, optimized for low filesystem I/O, and refreshed with a responsive HTML5/CSS3 design.

---

## Original Project & Credits

* **Original Homepage:** https://kiyuko.org/software/poster
* **Original Releases Archive:** https://kiyuko.org/software/poster/releases (up to version `1.0.12`, released 2009-10-31)
* **Original Author:** Andrea Bolognani (`<eof@kiyuko.org>`)
* **Original Contributors:** See [`documentation/CREDITS`](documentation/CREDITS) (including Thomas King `<king@t-king.de>` for the original CAPTCHA filter and bugfixes, and Marv Boyes for documentation editing)
* **License:** GNU General Public License v2 or later ([`documentation/COPYING.gz`](documentation/COPYING.gz))

---

## Features

Based on the original Poster feature set and modernized for current web hosting environments:

* **Zero Database Required:** Stores all blog content in a simple directory hierarchy (`data/`), making backups, migrations, and hosting effortless.
* **Multi-User & Role Capabilities:** Supports personal or collaborative blogs with multiple user accounts and fine-grained per-user permissions (`create/edit/delete` posts, comments, trackbacks, categories, users, and configuration).
* **Lightweight, JavaScript-Free Admin Interface:** Standard-compliant HTML admin panel (`admin/`) usable from any browser without client-side JavaScript dependencies.
* **Categories, Archives & Authors:** Organize posts by category, browse monthly archives, and filter by author.
* **Flexible Templating System:** Modular `<$Tag$>` templates (`template/`) allow full visual customization or seamless integration into an existing site—even without writing PHP code.
* **RSS 2.0 Syndication:** Dynamic RSS 2.0 feeds (`feed/rss.php`) for the entire blog, individual categories, or specific authors.
* **Comments, Trackbacks & Spam Protection:** Built-in comment and trackback support with per-post enable/disable toggles, regex blacklist filtering, and a self-contained GD TTF CAPTCHA filter.

---

## What's Improved in 1.1.0

### Modern PHP (8.3 / 8.4 / 8.5) Compatibility
* Replaced removed `ext/mcrypt` (`mcrypt_*`) CAPTCHA encryption with authenticated `openssl_encrypt` / `openssl_decrypt` (`AES-256-GCM`, with `AES-256-CBC` + HMAC-SHA256 fallback).
* Replaced deprecated `strftime()` calls with `date()`.
* Fixed fatal PHP 8 `TypeError` bugs (`count($Comments > 0)` / `count($Trackbacks > 0)`), integer/null parameter warnings, float-to-int GD coordinate deprecations, and a syntax error in `admin/template/trackback.php`.
* Removed legacy `stripslashes()` calls (`magic_quotes_gpc` remnants) that corrupted backslashes.

### Security Hardening
* **Authentication & Sessions:** Fixed login password verification in `admin/index.php`, added `session_regenerate_id(true)`, hardened cookies (`HttpOnly`, `SameSite=Lax`, `Secure` over HTTPS, `session.use_strict_mode=1`), and added transparent **MD5 → `password_hash()`** upgrades on login.
* **CSRF Protection:** Added per-session CSRF tokens (`hash_equals`) across all state-changing admin forms.
* **Config RCE Prevention:** Replaced raw string interpolation of `config.php` values with strict allowlist/type validation and `var_export()`.
* **Path Traversal & Input Validation:** Enforced strict 14-digit timestamp IDs (`^\d{14}$`) and safe slugs across parsers and admin handlers, and fixed missing directory cleanup when deleting users.
* **XSS & SSRF Defenses:** Added `DOMDocument`-based HTML/URL sanitization for comments (`PosterSanitizeHtml()`), escaped admin/template/RSS outputs, prevented body metadata header injection, added 30-minute CAPTCHA token expiry with CSPRNG (`random_bytes()` / `random_int()`), and added SSRF IP/scheme checks to trackback pings (`SendPing()`).
* **Setup & File Protection:** Locked `setup/index.php` once `config.php` and `users` exist, and added `.htaccess` deny rules for `users`, `categories`, `blacklist`, `include/`, and `data/`.

### Performance Improvements
* **Post Metadata Index Cache:** Caches post IDs, authors, categories, and comment/trackback counts in `data/.poster_index.json` (validated via directory `mtime` + 300s TTL and invalidated on writes), avoiding thousands of redundant file reads per page load.
* **Header-Only Parsing & Lazy Loading:** Reads only the first few header lines when indexing/filtering and loads comments/trackbacks lazily only for the viewed post.
* **Single-Pass Template Rendering:** Consolidated sequential `str_replace()` calls in `TagsReplace()` into a single `strtr()` pass.
* **HTTP Caching:** Added `ETag` / `304 Not Modified` responses for anonymous blog views and `feed/rss.php`.

### Modern Responsive Look & Feel
* Updated `template/` markup to semantic HTML5 with a responsive viewport and CSS Grid layout (`template/blog.css`).
* Modern sans-serif/monospace typography (`16px` base font, `1.7` line-height), automatic light/dark mode (`prefers-color-scheme: dark`), clear card separation for posts, comments, and trackbacks, a scrollable archive sidebar for long blogs, and styled pagination/comment forms.

---

## Installation & Upgrading

### Fresh Installation
1. Upload this repository to your PHP 8.x web host.
2. Temporarily ensure the installation root is writable by PHP, then open `setup/index.php` in your browser.
3. **Delete the `setup/` directory** immediately after installation completes.

### Upgrading an Existing Poster 1.0.x Blog
See [`UPGRADE.md`](UPGRADE.md) for step-by-step instructions (including updating `$BlogUrl` to `https://` and preserving your existing `data/`, `users`, `categories`, and `blacklist` files).

---

## Verification

Run the PHP syntax check and standalone test suite on any PHP 8.x machine:

```bash
php -l index.php feed/rss.php admin/*.php include/*.php setup/index.php
php -d error_reporting=E_ALL tests/run_tests.php
```

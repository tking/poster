# Upgrading Poster to 1.1.0 (PHP 8.x, Security & Performance Edition)

This release modernizes Poster 1.0.12 (and earlier 1.0.x installations such as 1.0.9) for **PHP 8.3 / 8.4 / 8.5**, closes critical security vulnerabilities, and dramatically reduces per-request filesystem I/O.

## Upgrading an Existing Blog (including `t-king.de/blog/` from 1.0.9)

1. **Back up everything first** (`data/`, `config.php`, `users`, `categories`, `blacklist`, `template/`).
2. **Replace engine files** with the files from this release:
   - `index.php`
   - `include/`
   - `admin/` (code + `admin/template/`)
   - `feed/`
   - `template/` (recommended to deploy the updated HTML5 templates + `blog.css` for modern responsive styling, clear post/comment card separation, and updated typography; if keeping a custom theme, still update `template/captcha_image.php` and `template/pager.php`)
   - `.htaccess`, `include/.htaccess`, and copy `data/.htaccess` into your existing `data/` directory (**do not overwrite `data/` itself!**).
3. **Remove `setup/`** if present on the server.
4. **Update `config.php`** if upgrading from Poster < 1.0.12:
   - Ensure `$TimeOffset = '+0';` (or your timezone hour offset) is present.
   - Ensure `$BlogUrl` uses `https://` if your site is served over HTTPS (for example, on `https://www.t-king.de/blog/`, change `$BlogUrl = 'http://www.t-king.de/blog/index.php';` to `'https://www.t-king.de/blog/index.php'`).
   - Optionally ensure `$CaptchaSecretKey` is at least 32 random characters.
5. **Tighten file permissions** on the server:
   - `chmod 0640 config.php users categories blacklist` (or `0600` if PHP runs as the file owner).
6. **Log into `/admin/` once**:
   - Existing MD5 password hashes in `users` are verified and **automatically migrated** to `password_hash()` (`PASSWORD_DEFAULT`) on first successful login.

## Verifying on PHP 8.x

```bash
php -l index.php feed/rss.php admin/*.php include/*.php setup/index.php
php -d error_reporting=E_ALL tests/run_tests.php
```

# Changelog

All notable changes to this theme are documented here.
Format based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/);
the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] — Unreleased

Security and stability release following a full code audit. No template markup
was removed, so existing child themes keep working.

### Removed
- **`inc/admin/RTL_License_a8a91f9370d0e954.php`** — obfuscated ionCube payload.
  Shipping unreviewable code is not acceptable and it made the theme depend on
  the proprietary `ionCube Loader` PHP extension.
- `inc/modules/includes/ion-checker.php` (same reason).
- Commented-out licence bootstrapping in `inc/admin/settings.php`.

### Security
- **Privilege escalation on self-registration** — the new-user role was read from
  Elementor widget settings referenced by client-supplied `page_id`/`widget_id`,
  and the widget offered every role including *Administrator*. The role is now
  resolved server-side against a whitelist
  (`petrona_allowed_self_registration_roles`) and only lowered, never raised.
  Same fix applied to social sign-up.
- **Unauthenticated file download** — `Techt_Download_Handler` served any
  attachment by ID. Now requires a nonce and honours the visibility and password
  protection of the parent post; unattached media requires `upload_files`.
  Response headers no longer allow CR/LF injection through the file name.
- **Meta boxes** — added nonce and `edit_post` capability checks; only whitelisted
  keys are persisted (previously every `techt_*` POST parameter of any request
  that reached `save_post` was written to post meta); values are sanitised by type.
- **Elementor AJAX** — `get_posts_title_by_id`, `get_posts_by_query` and
  `get_techt_template_content` now require a nonce and a capability;
  `nopriv` removed from the template endpoint. A valid nonce is no longer printed
  to every front-end visitor on `wp_head`.
- **Open redirect** in the custom password-reset handler — `forgoturl` /
  `redirecturl` are validated with `wp_validate_redirect()` + `wp_safe_redirect()`.
- `$_GET['template_type']` on the templates list screen is sanitised.

### Fixed
- **Hard-coded theme path** — `TECHT_MADULES_PATH` used
  `ABSPATH . 'wp-content/themes/petrona/...'` and broke the whole theme when the
  folder was renamed (e.g. `petrona-main` from a GitHub ZIP), in a child theme, or
  with a custom `WP_CONTENT_DIR`. Now uses `get_template_directory()`.
- `if ( $page_type = 'archive' )` — assignment instead of comparison in
  `template-parts/post/content-post.php` (3 occurrences).
- Metabox `repeater()` lost stored values and produced broken markup because the
  ternary was concatenated before being evaluated.
- `FILTER_SANITIZE_STRING` (removed in PHP 8.2) in the Google sign-in handler.
- **Google Sign-In was fatal** — `new \Google_Client()` was called while the
  library was never bundled. Verification now falls back to Google's
  `tokeninfo` endpoint over the WP HTTP API, and the display name is no longer
  compared strictly (Google may return a different spelling).
- reCAPTCHA verification used `file_get_contents()` (needs `allow_url_fopen`,
  no timeout). Now `wp_remote_post()` with a timeout and error handling.
- `custom-background` default colour was `fff` (missing `#`).
- `get_option( 'page_comments' )` (deprecated) in `comments.php`.

### Improved
- 16 links with `target="_blank"` now carry `rel="noopener noreferrer"`.
- Removed `maximum-scale=1` from the viewport meta so mobile users can zoom
  (WCAG 1.4.4).
- Escaped `get_search_query()`, `get_the_title()` and the WooCommerce orderby
  dropdown output.
- 107 invalid text domains (`powerpack`, `elementor-iran-map`, `plugin-name`,
  `plugin-domain`, `pixel-gallery`) unified to `petrona`.
- Theme header: correct `Tested up to`, added `License`, `License URI`,
  `Domain Path`; removed the `post-formats` tag (support was never declared);
  added the missing `LICENSE` file and a real `README.md`.

### Added
- `FIXES.md` — remediation notes for the audit.
- GitHub Actions CI: PHP lint + WordPress coding standards.
- `.distignore` for clean release archives.

## [1.0.0] — 2026-11-25

Initial public repository snapshot.

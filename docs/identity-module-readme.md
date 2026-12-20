# HerTech Bridge

Connect with purpose. A professional volunteering network (STEM outreach for girls first, SDG 5 and 17).
Plain PHP 8.1+, MySQL or MariaDB with PDO, HTML, CSS and vanilla JavaScript. No framework, Composer, Node or CDN.

This README is owned by Ronald and reviewed by the team. The master guide (`docs/master-implementation-guide.md`) is the single source of truth.

## Set up on your computer (XAMPP)

1. Put this folder in XAMPP's `htdocs` as `htdocs/hertech-bridge`.
2. Copy `config/local.example.php` to `config/local.php` and fill in your own values.
   `config/local.php` is ignored by Git. Never commit it and never put real passwords in the example file.
3. Create the database `hertech_bridge` (utf8mb4) and import `database/schema.sql` (Jamal's file).
4. Run the seed from the project folder, with a demo password that only you know:
   ```bash
   DEMO_PASSWORD="choose-your-own-password" php database/seed.php
   ```
   The seed refuses to run unless `app_env` is `local`. Never run it on a shared or deployed database.
5. Open `http://localhost/hertech-bridge/` and log in with one of the seeded emails (for example `volunteer1@test.example`) and the password you chose.

## Settings in `config/local.php`

The array has exactly these keys: `db_host`, `db_port`, `db_name`, `db_user`, `db_password`, `base_url`, `upload_dir`, `app_env`.
`base_url` is `/hertech-bridge` locally (no slash at the end). `app_env` is `local` or `production`.
`upload_dir` should be an absolute path outside the web root that PHP can write to.

## How a page starts

Pages in the project root:

```php
<?php
require_once __DIR__ . '/includes/bootstrap.php';
$viewer = require_adult();          // or require_login(), require_role([...])
$page_title = 'My page';
$active_nav = 'network';            // home, discover, network, activity, profile, admin or ''
require __DIR__ . '/includes/header.php';
?>
... page content, always printed with e() ...
<?php require __DIR__ . '/includes/footer.php'; ?>
```

Action files in `actions/<module>/` use `require_once __DIR__ . '/../../includes/bootstrap.php';`, then
`require_post(); verify_csrf();`, then a guard, validation, the query, a `flash()` and a `redirect()`.
Every form needs `<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">`.

## Shared helpers (all in `includes/functions.php`)

`db`, `e`, `url`, `redirect`, `current_user`, `require_login`, `require_adult`, `require_role`, `require_post`,
`csrf_token`, `verify_csrf`, `flash`, `get_flash`, `is_blocked`, `can_view_profile`, `can_manage_organization`, `audit_log`.
They follow the signatures in the master guide, section 06. Do not declare them again in your own include file.

`current_user()` returns the row without `password_hash`.

### Extra helpers (not in the master list, need the team's OK)

| Helper | File | Why it exists |
|---|---|---|
| `show_error_page(int $status, string $message)` | functions.php | Shows a proper 403, 404 or 405 page with the shared layout. Used by the guards. |
| `user_initials(?string $name)` | functions.php | Two letters for the avatar circle (we have no profile photos). |
| `format_display_date(?string $date_time)` | functions.php | Shows a stored UTC date as `6 Dec 2026, 14:30`. |
| `flash_error_with_input()`, `old_input_values()` | identity.php | Keeps what a person typed after a validation error. It lives inside the flash, so it is gone after one page view. |
| search, follow and block helpers, `print_follow_button()`, `print_block_button()` | identity.php | Used by the network and profile pages. |

If any name clashes with a function in your module, tell Ronald and we will rename one.

## Look and feel

All colours come from CSS variables in `assets/css/app.css` (master guide, section 16). **Use `var(--color-...)` for every colour**, never a hard-coded colour, or your page will stay light in dark mode.
**Write font sizes in `rem`, not `px`**, or the text size choice in the header will not change your page.
Use the shared classes: `.card`, `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-danger`, `.form-group`, `.badge`, `.alert`, `.empty-state`, `.layout-3col`, `.stat-grid`, `.stat-card`.
Put your own styles in your own file (`community.css`, `opportunities.css`, `impact.css`) with your own class prefix. The header loads these files and `community.js`, `opportunities.js` and `impact.js` automatically when they exist.

New token added for dark mode: `--color-on-primary` (text on a primary-coloured button). Also `--color-accent-text`, `--color-accent-soft` and `--color-danger-soft`.

The header has a dark mode button, a font choice (default, serif, rounded, mono) and a text size choice. The choice is saved in the browser (localStorage). `assets/js/app.js` must be loaded in the `<head>` without `defer`, so the saved choice is applied before the page is drawn.

## Module include files

`includes/bootstrap.php` loads `identity.php` (Ronald) and then `community.php`, `opportunities.php` and `impact.php` if they exist.
Each owner creates their own file. Until Jamal's `get_user_impact()` and `get_platform_impact()` exist, the profile and home page show a clear "not available yet" message instead of invented numbers.

## Git

Work on your own branch, open small pull requests into `main`, no force pushes, no `git add .` without checking `git status`.
Ronald's branch: `feature/identity-network`.

## Security notes

- Every change is a POST with a CSRF token, prepared statements, and a server-side check of who is asking.
- Sessions are cookie-only, HttpOnly, SameSite=Lax and Secure on HTTPS (strict mode on, ID regenerated at login).
  If the server sits behind a proxy that hides HTTPS, check that the cookie still gets the Secure flag.
- `config/` and `includes/` have an `.htaccess` that denies direct web access. `database/` and `docs/` should get the same file from their owners. If the host is not Apache, or ignores `.htaccess`, move these folders outside the public root. Check that a direct request is refused on the real server.
- In production set `app_env` to `production` so errors are logged and hidden, not shown.

## Known limits of this demo

- The login throttle (5 failures in 15 minutes) lives in the session. A person can clear cookies to reset it. A real site needs IP and account limits.
- There is no email sending, so no email verification or password recovery.
- The registration form says when an email is already used. This helps users, but it also shows which emails are registered.
- Seeded youth accounts are fictional. No real minors are supported.

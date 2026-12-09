# Identity and networking: test record (Ronald)

Jamal consolidates this into `docs/test-matrix.md`. Only things that were really run are marked PASS.

**Environment used:** PHP 8.5.12 built-in server, MariaDB 12.2.2 (throwaway local database), seed users 1 to 7 and organizations 1 to 2 as in the master guide, a made-up demo password. First runs (6 and 8 December) used a scratch copy of the six identity tables written from the master guide. The 9 December runs used Jamal's real 14-table `database/schema.sql` from `feature/impact-admin` (see "Runs on 9 December").
**Not the environment of the final site:** not XAMPP/Apache, not PHP 8.1, not MySQL 8, not the school server.

## Result summary

| ID | Scenario | Result | What was run |
|---|---|---|---|
| T01 | Register adult, duplicate email, under 18, forged role | PASS | Scripted HTTP requests plus database checks |
| T02 | Login, logout, suspended account, missing CSRF, block and unblock | PASS | Scripted HTTP requests plus database checks |
| T03 | Youth login, profile, search and follow attempts | PASS | Scripted HTTP requests plus database checks |
| T13 | SQL injection, XSS, CSRF, guessed IDs, role bypass | PASS for the identity module only | Scripted. Other modules NOT RUN |
| T14 | Desktop and mobile, keyboard, empty lists, deployed config | PARTLY RUN | See below |

208 scripted checks were run in total (HTTP requests, database state and the shared helper functions called from the command line): 208 passed, 0 failed, and the server log had no PHP warnings or notices. The same 208 checks were run again on 9 December on Jamal's real schema and also passed (208 passed, 0 failed).

## Evidence by area

**T01 registration.** A valid adult is saved as `adult` / `member` / `active` with a bcrypt hash. Rejected, with no row saved: duplicate email (also in a different letter case), age 17, one day before the 18th birthday, a future date, an impossible date (30 Feb), terms not ticked, invalid email, 101-character name, 7-character password, 73-byte password, mismatched confirmation. Exactly 18 today is accepted. A form that also sends `role=super_admin`, `account_type=youth`, `status=suspended` and `id=1` creates a normal adult member with a new id. A request without a CSRF token gets 403 and a GET gets 405. The typed name is kept in the form after an error.

**T02 login and sessions.** A wrong password and an unknown email give the same generic message. Login changes the session id and the CSRF token. After 5 failed attempts, even the correct password is refused (throttle). Cookie has HttpOnly and SameSite=Lax. A suspended account cannot log in, and an already logged-in session is cleared on its next request. Logout works only as POST with a token (GET gives 405, no token gives 403) and the session is gone afterwards. Guests are redirected to the login page from `network.php`, `profile.php` and `profile-edit.php`.

**T02 block and unblock.** Block needs a CSRF token. Blocking removes follows in both directions. The blocked pair cannot open each other's profile (404), cannot find each other in search, cannot follow each other, and an organization owned by the blocked person is hidden and cannot be followed. Only the blocker can unblock. Unblocking does not bring the follows back. Self-block, blocking a youth and blocking an unknown id are refused.

**Follow rules.** Double follow stays one row. Self-follow, youth, suspended user, unknown id, pending organization and an organization with a suspended owner are refused. Bad `target_type`, `intent` or id is refused with a message. Unfollow works even if the other side was suspended in the meantime.

**Profile.** Saving works and ignores a forged `role`, `user_id` and `email`. Too long bio (1001), headline (121) and an empty name are rejected and nothing is saved. Output is escaped (a script tag in the bio is shown as text). Email, birth date and password hash never appear. Ids `abc`, `0`, `-1`, `99999` and `1 OR 1=1` give 404.

**T03 youth.** The youth account can open only its own profile (name and initials, no edit button, no bio or skills). `network.php` and `profile-edit.php` give 403, and POSTs to follow, block and update-profile give 403 with no row changed. Adult profiles and other ids give 404. Youth do not appear in any adult's search, and adults get 404 for the youth profile and when trying to follow. The youth menu has no Network or Discover link and no bottom navigation.

**T13 for this module.** SQL text in the search box is treated as plain text (no rows, no error). `%` is treated as a normal character, not "match everything". Script text in the search box, bio and headline is escaped. Every action rejects a missing token (403) and GET (405). Staff links show only for the matching role (moderator: Moderation; admin: plus Admin; super admin: plus Audit log).

**Helpers.** Called directly: `e`, `url`, `is_blocked` (both directions, same id), `can_manage_organization` (verified owner only, no admin override, suspended owner refused, pending org refused), `audit_log` (row written, details cut to 500), `can_view_profile`, `flash` and `get_flash`, `csrf_token`, `current_user` (no password hash in the row, suspended session cleared), `user_initials`, `format_display_date`.

**T14 partly run.** Looked at the home, login, network and profile pages in a browser in dark and light mode, at about 800 px and at 375 px wide. At 375 px there is no sideways scroll, the bottom navigation (Home, Discover, Network, Activity, Profile) shows, the top menu is hidden, and every button and select is 44 px high.

## Runs on 9 December: real schema and the other branches

These were run in a scratch folder on my computer, not in the merged repository. The folder held my branch (`feature/identity-network`), Jamal's `database/seed.php`, `includes/impact.php` and `database/schema.sql` (`feature/impact-admin`) and Precious's files (`feature/community`).

**Jamal's schema.** All 14 tables were imported into a fresh database. The columns, types and defaults of the six tables my module uses (`users`, `organizations`, `follows`, `organization_follows`, `blocks`, `audit_logs`) are identical to the copy used before. Only the name of the unique index on `users.email` differs, and my code does not depend on the name. The full set of 208 scripted checks was then run on this database (my own test users, because the checks expect those names): 208 passed, 0 failed.

**Jamal's seed script.** `database/seed.php` ran with my `includes/bootstrap.php` and created 7 users, 2 organizations, 3 opportunities, 2 applications, 3 posts, 2 survey rounds and 10 responses. Exit code 0.

**Function names.** The function names in `includes/` were compared across the three branches: no function is declared twice. All PHP files pass `php -l`.

**Login to feed.** Logging in as a seeded demo volunteer redirects to Precious's `feed.php`, which loads (200) and shows the seeded posts. `network.php`, `profile.php`, `profile.php?id=6` and `index.php` give 200. The youth profile gives 404 for an adult and `moderation.php` gives 403 for a normal member. The server log had no PHP warnings, notices or errors.

**Block and Precious's feed (one case).** Demo Volunteer One blocked Demo Organizer. The row was saved, the organizer's post disappeared from the feed, and the organizer's profile gave 404. After unblocking, the post was back.

**Profile impact box.** Jamal's `includes/impact.php` is empty on his branch, so the profile page shows "Volunteer impact is not available yet". That message is correct for now. The real numbers were not checked.

## NOT RUN (do not claim these)

- Keyboard-only walkthrough and a screen reader check.
- XAMPP/Apache, including whether `config/.htaccess` and `includes/.htaccess` really deny direct requests. The PHP built-in server ignores `.htaccess`.
- PHP 8.1 and MySQL 8 (only PHP 8.5 and MariaDB were used).
- The school server (cookie `Secure` flag behind HTTPS, error settings, `config` and `includes` denied).
- A real race between two registrations with the same email. The catch for the database duplicate-key error (code 1062) is written and the code was confirmed on MariaDB, but it was not triggered through the page.
- Pairing checks with Precious beyond the one case above: the blocked person looking at the blocker's posts, comments and like counts, hidden or pending posts, the youth feed, reports.
- Pairing checks with Francis (discovery and opportunities): no branch from Francis was looked at.
- Any of the 9 December runs in the merged repository. They were run in a scratch folder that combined three branches.
- `get_user_impact()` and `get_platform_impact()` from Jamal: his `includes/impact.php` is still empty, so the profile and home pages show a "not available yet" message. That message was checked, the real numbers were not.
- T13 and T14 for the other three modules.

## Things to tell the team

- Added helpers (`show_error_page`, `user_initials`, `format_display_date`) and new CSS tokens (`--color-on-primary`, `--color-accent-text`, `--color-accent-soft`, `--color-danger-soft`) need the team's agreement.
- A new session cookie name `hertech_session` is used. Extra session keys: `login_failures` (throttle) and, inside the flash, `old` (typed values after an error).

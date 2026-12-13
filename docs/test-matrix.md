# Test record for the combined platform

Run on 13 December 2026, macOS, PHP 8.5.12, MariaDB 12.2.2, PHP built-in server.

- `php tests/run.php`: **136 passed, 0 failed**
- Older identity checks (Ronald's, kept outside the repository) against the combined code: 207 passed, 1 expected failure (it looks for the "impact not available yet" message, and impact now exists)
- Screens looked at in a browser: feed, discover, activity, applications, attendance, organisation, profile, impact, admin, moderation, survey and youth feed, at desktop or phone width

| ID | Scenario (master guide, section 18) | Result | Not covered |
|---|---|---|---|
| T01 | Register, duplicate email, under 18, forged role | Pass | |
| T02 | Login, suspended account, missing CSRF, block | Pass | |
| T03 | Youth account cannot browse, follow or apply | Pass | |
| T04 | Post, like twice, comment, edit, remove | Pass | |
| T05 | Fake and oversize images, waiting image hidden | Pass | Very large pixel sizes |
| T06 | Report, approve, reject, remove, blocked comment, non-staff refused | Pass | |
| T07 | Request organisation, verify, publish, others refused | Pass | |
| T08 | Duplicate apply, capacity, two acceptances at once, withdraw | Pass | |
| T09 | Attendance timing, unmarked volunteers, girls above total | Pass | |
| T10 | Claim hours, excess claim, self verification | Pass | |
| T11 | Valid and expired code, bad answer, shared device | Pass | |
| T12 | Seeded comparison, suspend member and organisation, roles, audit | Pass | |
| T13 | SQL characters in search, typed HTML, CSRF, guessed ids, role bypass | Pass on the cases tried | Not a full security audit |
| T14 | Desktop and phone layout, empty lists, private folders | Partly | Keyboard only use, screen reader, deployed server |

## Still not run

- XAMPP with Apache, Windows, MySQL 8, PHP 8.1, the school server
- Checking that the `.htaccess` rules really block folders on Apache
- Each owner testing their own area by hand, and a partner re-running it

`docs/test-matrix-ronald.md` is the earlier record for the identity module on its own.

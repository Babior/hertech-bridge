# Test record for the combined platform

Run on 13 December 2026, macOS, PHP 8.5.12, MariaDB 12.2.2, PHP built-in server.

- `php tests/run.php`: **154 passed, 0 failed**
- A link crawl (script kept outside the repository) as a visitor and as seven test accounts: 528 pages and files, no broken links, PHP errors, repeated ids, unlabelled fields, unnamed buttons or images without alt text
- Text colours checked for contrast in light and dark mode: none below 4.5:1. Outlines of fields and buttons: none below 3:1
- Screens looked at in a browser on a desktop width: home, sign in, join, about, policies, error page, feed, post, discover, activity, organisations, organisation, profile, edit profile, network, search, my activity, volunteer record, impact, survey, the organiser's forms, moderation, admin, audit log and the youth view
- A layout check (script kept outside the repository) as a visitor, volunteer, organiser, moderator, admin, youth account and super admin: at 375, 768, 1024 and 1440px wide (the visitor also at 320px), no page scrolled sideways or had content spilling out of its box, and no button, text field or filter was under 44px
- The visitor, volunteer, organiser, youth account and super admin at 320 and 375px, in all four fonts with large text: the same three checks passed
- The dark mode button was pressed in the browser: the colours changed, and the choice was still there on the next page. It sits in the header at every width checked
- Looked at by eye at phone width: home, feed, discover, my activity, organisation, impact, admin and moderation. At tablet width: feed. In dark mode: home, feed, discover, my activity, impact, admin, moderation, audit log and the youth view
- Older identity checks (Ronald's, kept outside the repository) passed 207 with 1 expected failure on an earlier look. They read the old page markup and were not run again after the redesigns. Form targets and field names are the same as in the version before it, apart from a new search box in the header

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
- How it looks on Windows (text uses the computer's own system font, which there is Segoe UI)
- Checking that the `.htaccess` rules really block folders on Apache
- Each owner testing their own area by hand, and a partner re-running it

`docs/test-matrix-ronald.md` is the earlier record for the identity module on its own.

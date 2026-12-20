<h1>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/brand/hertech-logo-for-dark-slides.png">
    <img src="docs/brand/hertech-logo.png" alt="HerTech Bridge" width="460">
  </picture>
</h1>

**Connect with purpose.** A professional network for volunteers, starting with STEM outreach for girls.

Team Umodzi (Team 03), Ashesi University, Web Technologies 2026: Francis Commey, Jamal Gbana, Precious Nyirenda, Ronald Ocloo.
Supports UN Sustainable Development Goals 5 (gender equality) and 17 (partnerships).

![The home page](docs/screenshots/home.jpg)

| Community feed | Finding activities | Measuring impact |
|---|---|---|
| ![Community feed](docs/screenshots/feed.jpg) | ![Discover page](docs/screenshots/discover.jpg) | ![Impact dashboard](docs/screenshots/impact.jpg) |

## What it does

| Area | Features |
|---|---|
| Accounts and network | Adult sign up, login, profiles, people and organisation search, follow, block |
| Community | Feed, text and image posts, likes, comments, reports, moderation queue |
| Organisations and volunteering | Organisation pages with admin verification, activities (draft, publish, close, cancel), search, apply, accept up to capacity |
| Impact | Attendance, completion, hour claims and verification, anonymous before and after surveys, impact dashboard |
| Safety and administration | Protected read-only youth accounts, account suspension, roles, escalated reports, audit log |

Built with plain PHP, MySQL or MariaDB (PDO), HTML, CSS and vanilla JavaScript. No framework, no Composer, no build step.

## The look

The design is kept quiet: warm white, dark ink, one green for actions, thin lines and room to breathe.

- One idea, used sparingly: a woven bridge. The logo is an H whose crossbar is a bridge, and the drawing on the home and sign-in pages has a woven deck, after Ghana's strip-woven cloth.
- Each kind of activity has a small colour mark, so it can be spotted at a glance.
- The dark mode button is in the header. Font and text size are in the menu beside it. Dark mode uses the same colour names with new values.
- Copies of the logo for slides are in `docs/brand/`.

The master guide (section 16) suggested purple `#6941C6` and teal `#0D9488`. This branch does not use them.
To go back, change the `--color-primary` and `--color-accent` values in `assets/css/app.css`. The logo has its own colours.

## Run it on your computer

You need PHP 8.1 or newer with the `pdo_mysql`, `mbstring`, `fileinfo`, `gd` and `curl` extensions, and MySQL or MariaDB.
XAMPP has all of these (check that `extension=gd` is switched on in `php.ini`).

1. Copy `config/local.example.php` to `config/local.php` and fill in your database details.
   Set `upload_dir` to a folder outside the website folder.
2. Create the database with demo content. You choose the password for the demo accounts (8 characters or more).

   macOS or Linux:

   ```bash
   DEMO_PASSWORD=choose-a-password php database/setup.php
   ```

   Windows PowerShell:

   ```powershell
   $env:DEMO_PASSWORD="choose-a-password"; php database/setup.php
   ```

3. Start the site, either way:
   - PHP's own server: set `base_url` to `''`, run `php -S localhost:8000 router.php`, open http://localhost:8000
   - XAMPP: put the folder in `htdocs/hertech-bridge`, set `base_url` to `'/hertech-bridge'`, open http://localhost/hertech-bridge

## Demo accounts

All fictional. They use the password you chose.

| Email | Who | Try |
|---|---|---|
| `volunteer1@test.example` | Kojo, volunteer | Feed, Discover, apply, Activity |
| `owner@test.example` | Ama, runs Demo Bridge School | Accept applicants, attendance, survey codes |
| `mod@test.example` | Moderator | Approve the waiting post |
| `admin@test.example` | Admin | Verify the waiting organisation |
| `super@test.example` | Super admin | Roles and audit log |
| `youth@test.example` | Protected youth | Read-only curated feed |

## A short demo

1. As the volunteer, open **Discover** and apply for **Intro to coding**.
2. As the organiser, open the activity, choose **Applications** and accept.
3. Still as the organiser, choose **Attendance, hours and surveys**, create a survey code and open `survey.php` in a private window.
4. As the admin, verify the waiting organisation. As the moderator, approve the waiting post.
5. Open **Impact** to see the totals and the before and after survey comparison (from seeded demo data).

Attendance can only be recorded after an activity has ended, so the demo data already includes finished ones.

## Tests

```bash
php tests/run.php
```

It builds a separate database named after yours with `_test` on the end (dropped and rebuilt each run), starts the site and checks the main journeys and rules over HTTP. See [docs/test-matrix.md](docs/test-matrix.md) for what is and is not tested.

## Security

- Every change is a POST with a CSRF token, then a redirect.
- All SQL values are bound parameters. All output is escaped.
- Permissions are checked on the server for every page and action.
- Places are given out inside a transaction with a row lock, so an activity cannot be overbooked.
- Uploaded images are checked, re-encoded and stored outside the web root.
- Survey codes are stored only as a hash. Answers carry no identity.

## Folders

```text
*.php              pages
actions/           form handlers, one folder per area
includes/          shared helpers, one file per area
assets/            styles, scripts, icon
database/          schema, seed, demo data, setup
tests/             end to end tests
docs/              test records and screenshots
config/            local.example.php (your local.php is never committed)
```

## Team work and ownership

| Area | Owner |
|---|---|
| Accounts, network, shared layout | Ronald |
| Community feed, images, moderation | Precious |
| Organisations and volunteering | Francis |
| Impact, administration, database | Jamal (schema and seed already written) |

The organisation, volunteering, impact and admin pages on this branch are a first version added by Ronald so the whole journey can be shown. Francis and Jamal should review, change or replace them before anything is merged into `main`.
The redesign also changed how the feed, post and moderation pages look, so Precious should check those.

## Known limits

- A student demonstration. No email verification or password recovery.
- The survey guessing limit is per browser session.
- Not yet tested on the school server, on XAMPP or Windows, or on MySQL 8.
- A real launch with children would need safeguarding checks and partner and guardian approval first.

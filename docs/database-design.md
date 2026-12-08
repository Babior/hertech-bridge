# HerTech Bridge — shared database contract (v1)

Team Umodzi | Web Technologies | PHP + MySQL/MariaDB

## Local setup

Each developer imports `database/schema.sql` then `database/seed.sql` into their own local MySQL/MariaDB server. Database: `hertech_bridge`. These scripts initialize a **fresh** database once; do not rerun against an existing database or delete existing data. Later changes should use agreed migrations. The seed contains reference values only; no accounts, passwords or actual minors' data. The PHP connection and test-account creation will be supplied separately. Use UTF-8 and consistent UTC timestamps.

## Tables and owners

| Table | Key / purpose | Primary module |
|---|---|---|
| users | id; role and status; password_hash | Auth / admin |
| schools | id; name + location | Auth / teacher |
| teacher_profiles | user_id; school_id | Auth / teacher |
| volunteer_profiles | user_id; major, year, skills | Auth / volunteer |
| session_types | id; active types | Admin |
| survey_question_sets | id; versioned set | Survey / admin |
| survey_questions | id; question_set_id | Survey / admin |
| visits | id; school, requester, schedule, status, attendance, survey code | Teacher / coordinator |
| visit_signups | visit_id + volunteer_id | Volunteer |
| volunteer_hours | visit_id + volunteer_id | Volunteer / impact |
| visit_reports | id; unique visit_id + volunteer_id | Volunteer / coordinator |
| visit_photos | id; report_id; private storage_key | Volunteer / coordinator |
| survey_submissions | id; visit_id and phase | Survey |
| survey_answers | submission_id + question_id | Survey |
| visit_ratings | visit_id; teacher_id, rating | Teacher |
| audit_logs | id; actor, action, entity | Admin / auth |

## Workflow contract (all modules must follow)

1. Public registration can create only `teacher` or `volunteer` accounts with status `pending`. Coordinators approve them; administrators provision privileged accounts. Never trust a role from a submitted form. Validate Ashesi email for volunteers against the agreed institutional domain. Hash passwords with PHP `password_hash()`; verify with `password_verify()`.
2. Teacher creates a `visits` row with status `pending`. Derive `school_id` and `requested_by` from their authenticated profile. Choose an active session type and survey question set. Do not accept another teacher's ID from a form.
3. Coordinator moves `pending` to `approved` or `rejected`, sets the schedule and capacity, and publishes (`published`). Set review metadata. On publication generate an unpredictable unique survey code (e.g. `bin2hex(random_bytes(8))`) and survey windows. Validate all status transitions on the server.
4. Active volunteers see published visits. Sign up using a transaction that locks the visit row (`SELECT ... FOR UPDATE`), checks that the visit is open and future, and checks capacity by counting `joined` signups. Insert or reactivate their own signup. Use the same lock for cancellations or capacity edits. The composite key prevents duplicate rows. Never trust a volunteer ID sent by a client.
5. After the session, a teacher from that school confirms the visit, sets status `completed`, `confirmed_by`, `confirmed_at`, and `actual_girls` in the same transaction. Count attendance once per completed visit, not by summing volunteers' reports. Only a joined volunteer may log their own positive hours and submit a report for a completed visit. A teacher-confirmed visit is not independent verification of the exact hours: validate plausible hours and resolve discrepancies before reporting. Count only hours for joined signups on confirmed completed visits.
6. Stories and photos start `pending`. Coordinator reviews each separately. Teachers see authorized reports for their own school; public display requires approved content. Store uploads outside the web root and serve via authorized PHP handlers. Require documented consent, validate file type/size, strip metadata, avoid identifiable close-ups and names, and delete files when consent is withdrawn. Never commit photos to GitHub. The database stores metadata, not images or consent documents.
7. Girls have no accounts. The survey code maps to a visit; enforce the pre/follow-up windows server-side, accept answers only from the visit's question set and validate one answer per question, using a single transaction for a submission. Scale: 1 strongly disagree, 2 disagree, 3 neutral, 4 agree, 5 strongly agree. The five seeded questions are draft questions for team approval. Create new question sets rather than changing questions already in use. Keep age/form categories optional and broad. No names, emails or tracking identifiers. Use supervised administration and privacy-preserving abuse prevention; a visit code alone cannot guarantee one response per girl. Do not claim individually matched outcomes.
8. One teacher rating per completed visit (1–5). Teacher must belong to the visit's school. Record privileged changes in audit logs without sensitive payloads.

## Impact metrics

- Schools reached: distinct `school_id` among completed, teacher-confirmed visits.
- Girls taught: sum `actual_girls` on those visits (attendance instances, not unique girls across visits).
- Volunteer hours: sum `volunteer_hours.hours` joined to active (`joined`) signups and confirmed completed visits.
- Repeat schools: distinct schools with two or more requests (or report completed repeat visits separately).
- Interest in studying technology: percentage of answers 4 or 5 to the first question within each phase and question set; show response counts. Compare group-level pre/follow-up results, not matched individuals or causal impact. Avoid publishing small groups or identifying details.

## Shared application requirements

- PHP PDO prepared statements; server-side authentication, role checks, account status checks, school ownership checks and input validation for every action.
- Escape HTML output, use CSRF tokens for state-changing forms, and regenerate sessions on login.
- Keep local DB credentials in ignored `config/database.php`, not in Git. Use fictional data for tests. Do not upload actual participant data to GitHub.
- SQL foreign keys and basic checks are not substitutes for the PHP workflow checks above. The database schema is a starting contract, not a working application.
- Coordinate any table or column changes with Jamal before merging into `develop`.

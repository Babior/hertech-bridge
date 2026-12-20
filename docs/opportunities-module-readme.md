# Organisations and volunteering

Owner: Francis. Rules come from his implementation guide and the master guide.
This first version was added on `demo/full-platform` on 13 December 2026 so the whole journey could be shown.
Francis should review it and change anything he wants. This page lists each rule, where the code enforces it and which automatic check covers it.

## Pages

| Page | Who can open it | What it does |
|---|---|---|
| `organizations.php?q=` | adults | Verified organisations with active owners, with search. Your own pages in any state, with a status badge. |
| `organization.php?id=` | adults; the owner can preview their own pending page | Details and upcoming activities. |
| `organization-edit.php?id=` | adults (new page); the owner (edit) | Request a new page or edit your own. |
| `discover.php?q=&category=` | adults | Open activities that have not started, from verified organisations, with search, category filter and places left. |
| `opportunity.php?id=` | adults; the owner can preview a draft | Details, apply and withdraw. |
| `opportunity-edit.php?id=&organization_id=` | owner of a verified organisation | Create a draft or edit a draft or open activity. |
| `manage-applications.php?id=` | owner of a verified organisation | Every application with its status. Accept or reject the pending ones. |

## Form handlers (`actions/opportunities/`)

Every handler is POST only, checks the CSRF token, uses prepared statements and redirects after saving.

| File | Rules |
|---|---|
| `save-organization.php` | A new page starts as pending. A rejected page goes back to pending when saved. A verified page keeps its status, and a changed name or type is refused rather than ignored. A suspended page cannot be edited. Only the owner can edit. |
| `save-opportunity.php` | Only the owner of a verified organisation. New activities are drafts. Title 1 to 120 characters, description 1 to 2000, location 1 to 120 (empty location on a remote activity becomes "Remote"), end after start, at most 24 hours, 1 to 100 places, category and mode from fixed lists. Completed and cancelled activities cannot be edited. After the first application only the description can change. |
| `change-opportunity-status.php` | Publish: only a draft that starts in the future. Close: only an open activity, and every pending application is rejected in the same transaction. Cancel: pending and accepted applications are rejected in the same transaction, and it is refused once attendance is recorded. A closed activity cannot reopen. |
| `apply.php` | Adults only. Not your own activity. Only while open and before the start, with a free place. One application per person, and you can apply again only after withdrawing. |
| `withdraw.php` | Only your own pending or accepted application, before the start, and not after the activity is completed or cancelled. |
| `review-application.php` | Only the owner, only pending applications, only while open and before the start. Accept needs an active adult who has not blocked or been blocked by the owner, and a free place. |

## Capacity and locking

`apply`, `withdraw`, `review-application`, `save-opportunity` and `change-opportunity-status` all start a transaction and lock the activity row first (`opp_lock_opportunity()`, `SELECT ... FOR UPDATE`). The handlers that touch one application then lock that row too. Apply and review count the accepted places only after the lock, and each handler commits or rolls back as one step. Two "accept" clicks sent at the same moment therefore queue, and the last place can only be taken once.

## Shared helpers this module provides

`get_opportunity()`, `can_view_opportunity()` and `get_open_opportunities()` (in `includes/opportunities.php`), with the names and behaviour from the master guide.

## Tests

`php tests/run.php` covers this area in the sections "Organisation and activity", "Applications and capacity", "Accepting" and "Two acceptances at the same moment". Examples of what they check:

- a pending organisation is hidden from others and cannot create activities, until an admin verifies it
- a verified name cannot be changed
- an end before the start, and too many places, are refused
- someone else cannot create activities for the organisation
- a draft is hidden from others until the owner publishes it
- typed HTML is shown as text, and search survives SQL characters
- an owner cannot apply to their own activity, and each person applies once
- a volunteer can withdraw and apply again, but cannot withdraw someone else
- a stranger cannot accept
- capacity is never exceeded, details freeze after the first application, and closing rejects the waiting ones
- two acceptances sent at the same moment wait for the activity lock, and only one gets the last place

These are T07 and T08 in `docs/test-matrix.md`.

## Left out on purpose

The guide rules out messaging, notifications, certificates, mail and recommendations. Real safeguarding checks for activities with children are outside this demo.

## For Francis to check

- The wording on the pages and in the error messages.
- That the rules above match what the team agreed.
- Anything you would build differently. Change it on a branch and open a pull request into `main`.

# University of Baguio Lost &amp; Found

**Theme:** a campus lost and found office.

A Laravel and Blade application for reporting items lost or found on campus,
submitting a claim with proof of ownership, and having an administrator decide
the claim and record the handover. Anyone may browse what has been handed in.
Only the person who filed a report may change it, and only an administrator
decides claims and manages the lookup lists.

## Entity relationship diagram

![Entity relationship diagram](docs/erd.png)

The source is at `docs/erd.svg`.

### Relationships

**One-to-many**

- `categories` 1 → * `items`. An item belongs to one category.
- `users` 1 → * `items`. The reporter of an item, always taken from the logged-in account.
- `items` 1 → * `claims`. A found item collects the claims made on it.
- `users` 1 → * `claims`. The claimant.
- `items` 1 → * `item_status_histories`. Every status change, with the administrator who made it.

**Many-to-many, through a pivot with extra columns**

- `items` * ↔ * `tags`, through `item_tag`.
- Pivot columns: `tag_note` (how that tag applies to that item) and `is_primary` (the main distinguishing feature).
- Composite unique key on `(item_id, tag_id)`, so one tag cannot be attached to the same item twice.

**Has-many-through**

- `categories` → `items` → `claims`, as `Category::claims()`.
- Used by the category claims page, which reaches the claims through the items rather than querying once per item.

## What each kind of user can do

**Guest**

- Browse the home page, the lost and found directories, the about page, and any item page.
- Search and filter the directories by text, category and status.
- See the tags on an item and the note on each one.
- Open the categories list and the claims reached through a category.
- Cannot report an item or submit a claim. Opening a protected URL sends them to login.

**Registered user**

- Everything a guest can do.
- Report a lost or found item, with an optional photo.
- Claim an open found item they did not report, describing their proof of ownership.
- Hold one active claim per item. A rejected claim keeps its history and allows a new attempt.
- See their own claims and their own reports.

**Owner of a record**

- Edit and delete their own report. Deleting archives it, so the claim history survives.
- Attach tags to their item, change the note on a tag, and remove tags.
- Mark their own open lost report resolved once it is recovered.

**Administrator**

- Everything above, on any record.
- Approve or reject a claim, with a reason. Approving moves the item to `claimed`.
- Cancel an approval, reopen an item, archive and restore reports, and read the item history.
- Resolve a found item once a claim on it has been approved, which records the handover.
- Manage the lookup lists: add, rename and delete categories.
- Cannot submit claims.

## Setup

Someone starting from a clone needs PHP 8.4.1 or newer with the GD extension,
Composer, and Node.js with npm.

```powershell
composer install
```

```powershell
npm install
```

```powershell
Copy-Item .env.example .env
```

```powershell
php artisan key:generate
```

```powershell
php artisan migrate:fresh --seed
```

```powershell
composer run dev
```

`migrate:fresh --seed` creates the SQLite database file if it is missing and
fills it with demo data: 12 users, 20 reports, 12 claims across all three
decision states, 7 categories, 10 tags and 24 pivot rows.

Run `php artisan storage:link` once if you want uploaded photos to be served.

## Demo accounts

Both are created by the seeder, and both use the password `password`.

| Role | Email | Password |
| --- | --- | --- |
| Administrator | `admin@example.com` | `password` |
| Registered user | `user@example.com` | `password` |

These are development accounts. For a real deployment, create accounts through
registration and promote one with the CLI command described under
[Administrator accounts](#administrator-accounts); do not seed demo passwords
into a live database.

## Screenshots

| Home | Found items directory |
| --- | --- |
| ![Home](docs/screenshots/01-home.png) | ![Found items](docs/screenshots/02-found-items-directory.png) |

**Item page, with the pivot data.** Each tag is shown with its note, and the
tag marked primary is labelled.

![Item page with pivot tags](docs/screenshots/03-item-page-with-pivot-tags.png)

**Category claims page, through the has-many-through relationship.** The claims
are reached through the items in the category.

![Category claims](docs/screenshots/04-category-claims-has-many-through.png)

**Categories, with item and claim counts.**

![Categories](docs/screenshots/05-categories-index.png)

## CSS approach

Tailwind CSS, loaded through Vite with `@vite(['resources/css/app.css',
'resources/js/app.js'])` in the shared layout. Pico CSS is not used, and the two
are not mixed. Pages are readable at a phone-width screen; at a 375 px viewport
the found items directory has no horizontal overflow.

## Tests

```powershell
php artisan test
```

74 tests, 249 assertions, on commit `d64d3d9`.

The completed test log is at [docs/TEST_LOG.md](docs/TEST_LOG.md). Every case in
it was run against the application over real HTTP on a freshly seeded database.

Format changed PHP files with:

```powershell
vendor/bin/pint --dirty --format agent
```

Feature tests use in-memory SQLite. They verify application behavior, but SQLite
tests do not prove production database locking or concurrency behavior. A
disposable PostgreSQL or MySQL integration environment with concurrent workers is
still required before launch; do not treat SQLite results as concurrency evidence.

The separate concurrency suite is in `tests/Integration` and uses independent PHP
processes. It is opt-in and skipped by default. Run it only against an explicitly
provisioned disposable database whose name ends in `_test`, after applying
migrations:

```powershell
$env:APP_ENV = 'testing'; $env:LOSTANDFOUND_CONCURRENCY_TESTS = '1'; php artisan migrate --force; vendor/bin/phpunit --configuration=phpunit.concurrency.xml
```

The integration suite refuses to run unless the opt-in flag is set, the app
environment is `testing`, the PDO driver is PostgreSQL or MySQL, and the database
name ends with `_test`. Never point it at production or a shared database.

## How the workflows behave

- Visitors browse open lost and found items. The directories support search, category and status filters.
- A registered, active, non-administrator user may claim an open found item if they did not report it. Administrators cannot submit claims.
- A user may hold one active claim per item. Rejection preserves the historical claim and permits a new submission.
- An administrator approves or rejects a claim. Approval moves the found item to `claimed`, rejects the other pending claims, and records the decision atomically. `claimed` means handover is pending; `resolved` means the handover is complete.
- Approvals, rejections and cancellations create item-history events attributed to the administrator who made them.
- A lost item reporter may mark their own open report resolved. Reopening is administrator-only, requires a reason, and preserves prior claim decisions.
- Administrators archive reports instead of deleting them. Archived reports and their claim history stay available in the admin dashboard and the item history view.
- Claim proof and contact details are visible to the claimant and administrators only. Public listings do not display the reporter's identity.
- Item photos are validated and re-encoded before storage, which removes embedded metadata. Upload photos of the object only, never IDs, cards, documents or faces.

## Administrator accounts

The seeder creates a demo administrator for local use. For any real deployment,
create the account through normal registration and then promote it from an
interactive terminal:

```powershell
php artisan app:administrator admin@example.edu promote --operator="Operator Name"
```

The supported actions are `promote`, `demote`, `deactivate` and `reactivate`.
Each change is written to `admin_audits`, and the command refuses to demote or
deactivate the last active administrator. Public registration cannot grant
administrator access.

## Known issues

These are open and tracked, and are listed here so a reader is not surprised by them:

- The item page names the reporter, while the directories deliberately do not.
- Saving an item edit without ticking any tag detaches every tag on the item, along with the notes on them.
- There is no automated CI, so test results are whatever the last person ran locally.

Items refer to categories through `category_id` as the single source of truth.
Categories assigned to an item cannot be deleted, preserving the category
context of the report and its claim history.

## Data and release policy

- Archiving an item does not purge the report, its claims, or the photo.
- Deactivating an account blocks future login and protected actions while preserving its reports and claim history.
- There is no automatic purge or anonymization job. Confirm the University retention schedule before adding permanent deletion.
- Production use requires University approval for hosting, data privacy and retention. Require HTTPS, production debug disabled, secure session cookies, restricted credentials, daily encrypted database and upload backups, a restore rehearsal, and an assigned operations owner.
- Prefer PostgreSQL for production unless University IT requires MySQL. Do not use SQLite for a multi-user production service without explicit IT approval.

See `AUDIT_PLAN.md` for audit procedures and `PROJECT_CONTEXT.md` for the
observed architecture and remaining planning notes.

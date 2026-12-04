# University of Baguio Lost & Found

A Laravel and Blade application for reporting lost or found campus items, submitting ownership claims, and administering claim decisions.

## Requirements

- PHP `^8.4.1` (the Composer platform requirement and locked Symfony dependencies now agree).
- PHP GD with JPEG, PNG, and WEBP support for item photo uploads (`ext-gd` is required by Composer).
- Composer
- Node.js and npm
- `pdo_sqlite` for local development and the default in-memory feature-test suite.
- `pdo_pgsql` or `pdo_mysql` for the University-approved production database.
- SQLite for local development; PostgreSQL is preferred for production unless University IT requires MySQL.

## Local setup

From the application root:

```powershell
composer install
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan storage:link
```

If `.env` already exists, keep it and confirm its local database and application key settings. Never commit `.env` or production secrets. Run the app with `php artisan serve` and open the local URL printed by Artisan.

The frontend build downloads the configured Instrument Sans font on its first build, so the build environment needs access to the font host.

## Tests and code style

Run the automated suite with:

```powershell
php artisan test
```

Format changed PHP files with:

```powershell
vendor/bin/pint --dirty --format agent
```

Feature tests use in-memory SQLite. They verify application behavior, but SQLite tests do not prove production database locking or concurrency behavior. A disposable PostgreSQL/MySQL integration environment with concurrent workers is still required before launch; do not treat SQLite results as concurrency evidence.

The separate concurrency suite is in `tests/Integration` and uses independent PHP processes. Run it only against an explicitly provisioned disposable PostgreSQL/MySQL database whose name ends in `_test`, after applying migrations. Set the connection variables through your local secret/environment manager, then run:

```powershell
$env:APP_ENV = 'testing'
$env:LOSTANDFOUND_CONCURRENCY_TESTS = '1'
# Set DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, and DB_PASSWORD for the disposable test database.
php artisan migrate --force
vendor/bin/phpunit --configuration=phpunit.concurrency.xml
```

The integration suite refuses to run unless the opt-in flag is set, the app environment is `testing`, the PDO driver is PostgreSQL or MySQL, and the database name ends with `_test`. Never point it at production or a shared database. Do not use `migrate:fresh` for this workflow.

## Main workflows

- Visitors can browse open lost and found items. The directories support search, category, and status filters.
- Registered, active, non-administrator users may claim an open found item if they did not report it. Administrators cannot submit claims.
- A user may have one active claim per item. Rejection preserves the historical claim and permits a new submission.
- An administrator approves or rejects claims. Approval changes the found item to `claimed`, rejects other pending claims, and records the decision atomically. `claimed` means handover is pending; `resolved` means the handover is complete.
- Manual and automatic claim rejections, approvals, and cancellations create actor-attributed item-history events. Archived pending claims can be rejected, but cannot be approved until the item is restored.
- A lost item reporter may mark their open report resolved when recovered. Reopening is administrator-only, requires a reason, and preserves prior claim decisions.
- Administrators archive reports instead of deleting them. Archived reports and claim history remain available in the admin dashboard and item history view.
- Claim proof and contact details are visible to the claimant and administrators only. Public listings do not display reporter identity.
- Item photos are validated and re-encoded before storage to remove embedded metadata. Users should upload ordinary object photos only, never IDs, cards, documents, faces, or other identifying material.

## Administrator accounts

Create the account through normal registration, then run the controlled CLI command from an interactive terminal. It requires an operator identity and asks for confirmation before changing the account:

```powershell
php artisan app:administrator admin@example.edu promote --operator="Operator Name"
```

The supported actions are `promote`, `demote`, `deactivate`, and `reactivate`. Each change is written to `admin_audits`; the command prevents demoting or deactivating the final active administrator. Public registration cannot grant administrator access. No default administrator or password is seeded.

## Data and release policy

- Item removal in the admin UI archives the item; it does not purge the report, claims, or photo.
- Deactivating an account blocks future login and protected actions while preserving its reports and claim history.
- There is no automatic purge or anonymization job. Confirm the University retention schedule before adding permanent deletion behavior.
- Production use requires University approval for hosting, data privacy, and retention. Require HTTPS, production debug disabled, secure session cookies, restricted credentials, daily encrypted database and upload backups, a restore rehearsal, and an assigned operations owner. The proposed 30-day rolling retention, 24-hour recovery point, and one-business-day recovery time are planning defaults pending institutional approval.
- Prefer PostgreSQL for production unless University IT requires MySQL. Do not use SQLite for a multi-user production service without explicit IT approval.
- The tracked credential-like account note has been removed from the current tree. Historical Git commits were not rewritten. If any value in that file was real or reused, rotate it before deployment.

See `AUDIT_PLAN.md` for audit procedures and `PROJECT_CONTEXT.md` for the observed architecture and remaining planning notes.

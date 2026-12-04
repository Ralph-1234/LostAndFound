# Post-Implementation Audit and Release Plan

**Status date:** 4 December 2026
**Scope:** corrective implementation review on `codex/lostandfound-review`
**Requirements:** preserve the accepted ten-decision baseline in `LostAndFound_Recommended_Decisions.md`. This plan distinguishes completed code work from checks and institutional approvals that remain open.

## Status summary

| Area | Status | Evidence or remaining work |
|---|---|---|
| Archived claim handling | Implemented | Pending archived claims can be rejected; approval returns 409; cancellation works without restoring or changing item state; restore and reopen remain separate. Focused feature tests added. |
| Claim decision history | Implemented | Manual rejection, approval, per-sibling automatic rejection, and cancellation record actor, claim, state transition, and reason where supplied. |
| PHP and image platform | Implemented | Composer requires PHP `^8.4.1` and `ext-gd`; lock metadata refreshed without package version changes. Runtime/platform checks recorded below. |
| Dormant profile controller | Implemented | The leading HTML comment was moved into PHP; profile routes remain disabled. The dormant hard-delete action must not be reactivated without retention-safe redesign. |
| Form feedback and navigation | Implemented | Report fields restore ordinary inputs and show associated errors. Claim errors are scoped to the submitted item form; private contact/proof input is not flashed back into every form. Authenticated navigation includes Report Item. |
| Dashboard metrics | Implemented | Total and resolved counts include retained archived rows; a separate Archived count is displayed. |
| Documentation | Updated | README and project context now describe current code and limitations; this plan records release gates. |
| Production database concurrency | **Open release gate** | A separate PHPUnit integration path now starts concurrent PHP worker processes for competing approvals, duplicate submissions, approval/rejection, and approval/archive. SQLite coverage is not concurrency evidence. Configure the selected disposable production engine and run this suite; no engine-level result is claimed yet. |
| Dependency advisories | **Open release gate** | `composer audit --locked` reported six advisories across four locked packages, including a high-severity Laravel framework advisory. This corrective pass did not update dependency versions. Patch and re-audit before public deployment. |
| University and operations approval | **Open release gate** | Obtain hosting, privacy, retention, database, backup/restore, monitoring, and operations-owner approvals and retain evidence. |

## Verified behavior

Keep these fast application checks in the suite:

- Archived item rejection preserves the claim row, clears the active key, and records administrator attribution.
- Approval of an archived item's pending claim fails with HTTP 409 and leaves claim, item, and history unchanged.
- Cancellation of an approved claim on an archived item preserves the archive and item status.
- Restoring an archived item does not reopen it; reopening is a separate reason-required action.
- The admin claim queue marks archived items and omits approval controls while retaining rejection.
- Manual and automatic rejection events preserve actor, claim ID, state transition, and reason without changing previously rejected claims.
- Public pages do not gain access to private claim details; claim validation errors render only beside the originating item's form and do not echo private input.
- The dashboard's retained-report, resolved, and archived metrics match archived and active fixture data.
- Report form values/errors and authenticated navigation behave as documented.

## Verification commands and evidence

Run in a dedicated development/CI environment. Never direct destructive migration setup at a live or shared database.

```powershell
composer validate --strict
composer check-platform-reqs
npm ci
npm run build
php artisan test --compact
vendor/bin/pint --dirty --format agent
```

Run PHP syntax lint over all tracked PHP source, test, migration, factory, seeder, and route files. Also run migrations and the concurrency integration suite against a disposable copy of the selected production database. Record runtime/database versions, exact commands, and results; do not count a sequential request test as a race test.

### Workstation environment notes

- Implementation runtime: PHP 8.4.26 with GD JPEG, PNG, and WEBP support; Composer 2.9.5.
- PDO drivers available include SQLite, PostgreSQL, and MySQL.
- `php artisan test --compact`: **passed**, 53 tests and 209 assertions; feature suite uses in-memory SQLite.
- `vendor/bin/pint --dirty --format agent`: **passed**.
- Repository-wide `php -l`: **passed**, 60 PHP files.
- `composer validate --strict` and `composer check-platform-reqs`: **passed**.
- `npm run build`: **passed**; Vite reports the optional `fontaine` package is absent, so optimized font fallbacks are not enabled.
- `vendor/bin/phpunit --configuration=phpunit.concurrency.xml`: **4 skipped** because the explicit database concurrency opt-in was not set. This checks the suite's default safety gate, not database concurrency.
- `git diff --check`: **passed** after the final documentation edits.
- A local PostgreSQL 17 service is installed/running, but no disposable test database credentials were configured for this pass. Production-database migration/concurrency checks remain unverified; the opt-in concurrent integration suite is implemented but has not been run against PostgreSQL/MySQL.
- Vite's first build may need access to the configured font host.
- The final lockfile changes only its content hash and root platform requirements; no package versions or package metadata were changed. `composer audit --locked` found six advisories across four packages. Resolve using narrowly scoped patched versions and rerun the full suite and audit.

## Production release gates

Before production use, obtain and record:

1. University approval for the application owner, hosting, data classification, privacy, and records retention.
2. University IT approval for the production database and host. Prefer PostgreSQL unless the University standard requires MySQL; do not use SQLite for multi-user production without explicit approval.
3. HTTPS, debug disabled, secure session cookies, trusted-host configuration, and secrets stored outside Git.
4. Daily encrypted database and upload backups stored separately from the application host.
5. A successful full restore rehearsal and a documented migration recovery strategy.
6. A named operations owner and monitoring for availability, exceptions, storage capacity, backup failures, and repeated authentication failures. Avoid logging claim proof and contact data.
7. Approval or revision of provisional targets: 30-day backup retention, 24-hour RPO, and one-business-day RTO.
8. Confirmation that any real or reused value from the removed account note has been rotated. Git history was not rewritten and rotation has not been verified.
9. A clean dependency audit after advisory remediation.

## Completion standard

The code corrective pass is complete only when focused feature tests, the full suite, formatting, PHP lint, Composer platform validation, and frontend build all pass. The production readiness decision remains **not established** until concurrency testing uses the selected database with independent workers and every institutional/operational gate above has evidence.

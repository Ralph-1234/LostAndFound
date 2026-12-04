# Project Context: Lost and Found

**Current-state reference, reviewed 4 December 2026.** The approved decision baseline is recorded in `LostAndFound_Recommended_Decisions.md` and the implementation hand-offs. This file describes the current repository state and verification limits; it does not replace University policy approval.

## Product rules

- Visitors may browse open lost and found reports. Active, authenticated, non-administrator users may claim eligible open found items they did not report.
- A claimant may have one active claim per item. Rejected claims remain in history and can be resubmitted. Only one active approved claimant is permitted per item.
- Claim approval changes a found item from `open` to `claimed`; confirmed handover changes it to `resolved`. A lost-item reporter may resolve an open lost report after recovery.
- Reopening is administrator-only and requires a reason. It preserves past claim decisions; it does not silently undo them.
- Administrators archive reports. Public queries omit archived records; the administrator dashboard, claim queue, and item history retain access to them. Restore and reopen are separate actions.
- Claim proof and contact details are private to the claimant and administrators. Public listings do not expose reporter identity.
- Administrator access is provisioned and changed through the confirmed CLI workflow. Registration cannot grant administrator status.
- Categories are defined in `config/items.php`. Photo uploads are limited, decoded, re-encoded, and assigned generated filenames to remove embedded metadata.
- The operational baseline calls for University approval, HTTPS, restricted secrets, encrypted separate backups, restore rehearsal, and a named operations owner. The proposed 30-day backup retention, 24-hour RPO, and one-business-day RTO remain subject to institutional approval.

## Runtime and repository

- Laravel 13, PHP `^8.4.1`, Composer, Vite 8, Tailwind CSS 4, PHPUnit 12.
- `composer.json` declares `ext-gd`; JPEG, PNG, and WEBP support is required for photo uploads.
- Local development and fast feature tests use `pdo_sqlite`; production requires the selected engine's PDO extension (`pdo_pgsql` or `pdo_mysql`).
- `routes/web.php` maps public browse pages, authenticated report/claim/status pages, and admin-only claim, archive, restore, reopen, and history actions. Authentication routes are in `routes/auth.php`.
- `bootstrap/app.php` aliases the `active` and `admin` middleware. Inactive accounts cannot use protected actions.
- Controllers: `ItemController`, `ClaimController`, `AdminController`, and `AuthController`. `ProfileController` remains dormant and its routes remain commented out; do not reactivate its hard-delete action without an approved retention-safe replacement.
- Models: `User`, `Item` (soft deletes), `Claim`, `AdminAudit`, and `ItemStatusHistory`. Migrations define user activation/admin audit, active-claim uniqueness and history, and item soft deletion.
- `app:administrator {email} {action} --operator=...` supports promote, demote, deactivate, and reactivate with interactive confirmation and audit records.
- Blade pages are under `resources/views`; shared navigation, flash messages, and validation summary are in `resources/views/components/layout.blade.php`.

## Claim and item consistency

Claim submission checks authentication, active status, non-admin role, reporter exclusion, item type/state, and the active-claim invariant. A unique nullable `active_key` protects the one-active-claim rule. Admin decisions lock the parent item before changing claims. Approval and sibling rejections are written atomically with per-claim history events. Archived pending claims may be rejected; approval is explicitly denied with HTTP 409 until the item is restored. Approved claims attached to archived items may be cancelled with a reason without restoring or changing the item. Restoration does not itself reopen the item.

## Tests and verification state

- Feature tests cover page rendering, reporting and uploads, claim eligibility/workflow/privacy, item transitions, archiving/history, registration security, account activation, and administrator management.
- On 4 December 2026, `php artisan test --compact` passed 53 tests and 209 assertions against in-memory SQLite. `vendor/bin/pint --dirty --format agent`, repository-wide `php -l` (60 files), `composer validate --strict`, `composer check-platform-reqs`, and `npm run build` also passed. The Vite build emitted only the optional `fontaine` fallback-optimization warning.
- A separate opt-in PHPUnit suite now launches concurrent PHP worker processes against PostgreSQL/MySQL. Invoked without its explicit opt-in flag, all four tests safely skipped. These results are not evidence for PostgreSQL/MySQL locking or multi-process race behavior. A local PostgreSQL 17 service is available, but no disposable test database credentials were configured for this pass; no concurrency integration result is claimed.
- Historical rejected claims created before actor-attributed rejection events were added are not assigned fabricated actors or backfilled with unverifiable decision details.
- A dependency audit on 4 December 2026 reported six advisories across four locked packages, including a high-severity Laravel advisory. The dependency versions were not changed in this focused pass; resolve and re-audit before public deployment.

## Known release limits

- Production database selection and concurrency verification are open. PostgreSQL is preferred; use MySQL only if required by University IT.
- University hosting, privacy, retention, backup, restore, monitoring, and operations approvals remain release gates.
- The credential-like account note was removed from the current tree, but Git history was not rewritten. Rotation status is unknown; rotate any real or reused value before deployment.
- No automatic purge/anonymization job exists. Confirm the institutional retention schedule before adding permanent deletion behavior.

See `AUDIT_PLAN.md` for the corrective-pass status and remaining evidence required for release.

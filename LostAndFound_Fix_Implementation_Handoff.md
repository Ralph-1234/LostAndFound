# Lost & Found — Fix Implementation Hand-off

**Prepared:** 4 December 2026  
**Repository:** `LostAndFound/`  
**Audited Git HEAD:** `2aa3e84d12bd903bd204c66c6b02fb440fd40977`  
**Purpose:** Give the next developer or coding agent an actionable, evidence-based plan for stabilizing the existing University of Baguio Lost & Found Management System.

---

## 1. Mission

Stabilize the existing Laravel application without replacing its architecture or inventing product rules. Fix the confirmed rendering and security-hygiene issues first, then make the item/claim workflows internally consistent, enforce authorization on direct HTTP requests, add meaningful automated tests, and document the steps required before deployment.

The current application is a server-rendered Laravel Blade application. Keep that architecture unless the project owner explicitly changes scope. Prefer focused changes to the existing controllers, models, migrations, routes, Blade views, and PHPUnit tests over an unnecessary rewrite.

**Important:** `PROJECT_CONTEXT.md` explicitly records observed behavior and is not a final requirements specification. `AUDIT_PLAN.md` contains a decision register. Do not silently turn an unresolved decision into a requirement. The implementation may proceed on fixes that do not depend on those decisions; claim eligibility, state transitions, data retention, privacy, and administrator provisioning must follow owner-approved decisions.

## 2. Product and current architecture

The application supports three user-facing roles/workflows:

- **Public visitor:** browse the home page, lost-item directory, found-item directory, and about page; search and filter listings.
- **Registered user:** submit a lost/found report, submit claims, and view their own claim requests.
- **Administrator:** view the dashboard, review claims, and delete item reports.

Current stack and repository shape:

- Laravel `^13.17`, PHP `^8.3`, Laravel Boost `^2.10`, PHPUnit `^12.5`, Vite `^8`, Tailwind CSS `^4`.
- Routes: `routes/web.php`, `routes/auth.php`.
- Controllers: `ItemController`, `ClaimController`, `AdminController`, `AuthController`.
- Models: `User`, `Item`, `Claim`.
- Main views: `resources/views/`, with shared component `resources/views/components/layout.blade.php`.
- Database: users, items, claims, sessions, cache, and jobs migrations.
- Tests currently consist of a basic homepage response test and a trivial unit assertion; they do not establish workflow or authorization correctness.

### Current domain fields

**User**

- `name`, unique `email`, `password`, boolean `is_admin`.
- Registration signs the user in immediately.
- Registration currently creates the user from explicitly selected validated fields; the request is not passed wholesale to `User::create()`.
- `User.php` has both a class-level `#[Fillable(['name', 'email', 'password'])]` attribute and a `$fillable` property that also includes `is_admin`. Resolve this duplicate/inconsistent declaration after confirming how the installed framework version applies the attribute. Do not broaden registration input to include `is_admin`.

**Item**

- `user_id`, `title`, `category`, `description`, `location`, `date_reported`, `type`, `status`, optional `image_path`.
- `type`: `lost` or `found`.
- `status`: `open`, `claimed`, or `resolved`; defaults to `open`.
- The category options shown by the form are Electronics, ID/Cards, Books, Bags, Keys, Clothing, and Other, but the database column accepts arbitrary strings.

**Claim**

- `item_id`, `user_id`, `proof_description`, `contact_info`, `status`.
- `status`: `pending`, `approved`, or `rejected`; defaults to `pending`.
- No database uniqueness constraint currently prevents duplicate claims or multiple approved claims for one item.

## 3. Confirmed repository findings

Treat these as findings from the uploaded repository snapshot. Reproduce them with tests once dependencies are installed; do not represent an unexecuted test as verified runtime behavior.

### 3.1 Blade component/section mismatch — fix first

`resources/views/components/layout.blade.php` is a Blade component layout and renders its page body using `{{ $slot }}`. It does not render `@yield('content')`.

The following views start with `<x-layout>` but also wrap their page body in `@section('content')`:

- `resources/views/home.blade.php`
- `resources/views/items/found.blade.php`
- `resources/views/items/create.blade.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`
- `resources/views/claims/index.blade.php`

This mixes component slots with template-inheritance sections. Correct these views to use the existing component-slot pattern: remove the unnecessary `@section('content')` and matching `@endsection` wrappers while keeping the page markup inside `<x-layout> ... </x-layout>`.

Do **not** globally replace the shared layout with `@yield()` merely to accommodate the mismatched pages. The following views already place their content directly inside the component and should not be changed for this defect:

- `resources/views/about.blade.php`
- `resources/views/items/lost.blade.php`
- `resources/views/admin/claims.blade.php`

`resources/views/profile/edit.blade.php` is commented out and its routes are commented out; do not treat it as a live workflow without an owner-approved scope change.

**Acceptance:** request each affected route and assert that its page-specific heading and key content are present in the response. Also inspect the rendered pages in a browser after assets are built.

### 3.2 Claim submission trusts the view instead of enforcing eligibility

`routes/web.php` protects `POST /items/{item}/claim` with `auth`, but `ClaimController::store()` currently validates only `proof_description` and `contact_info` before inserting a pending claim.

The found-items Blade view hides the form unless the item is open and the current user is not the reporter. Those view conditions are not authorization. A caller can send the request directly.

The controller currently does not enforce the intended rules for:

- whether an item is `found`;
- whether it is `open`;
- whether the claimant is the reporter;
- whether the claimant already has a claim for that item;
- whether a special role, such as an administrator, may submit a claim.

Implement server-side checks only after the owner confirms Decision Register items D1 and D2 below. Ensure a rejected request makes no database change.

### 3.3 Claim approval and item status changes can conflict

`AdminController::updateClaim()` currently:

1. validates `status` as `approved` or `rejected`;
2. updates the selected claim;
3. on approval, marks the related item `resolved`;
4. rejects sibling pending claims for the same item.

These operations are not inside a database transaction and the method does not explicitly require the claim to still be pending or the item to remain eligible at decision time.

`ItemController::updateStatus()` currently:

- allows an administrator or the owner of a `lost` item to update its status;
- denies an ordinary owner of a `found` item;
- accepts `open`, `claimed`, or `resolved`;
- when the new item status is `claimed` or `resolved`, approves **all** pending claims for that item;
- when the new item status is `open`, changes all approved claims back to pending.

This behavior can create multiple approvals, undo an earlier decision, or make the claim queue disagree with the item state. The dashboard also uses the general item-status endpoint. Do not leave two independent code paths with separate rules for approving claims and changing item states.

### 3.4 Credential-like file tracked in the repository

`resources/views/auth/account.txt` is tracked by Git and contains account/credential-like material. The actual values are intentionally not copied into this hand-off.

- Confirm with the project owner whether these are real, active credentials or obsolete sample accounts.
- If any credential is real or may have been used, rotate it before deployment and review where it may have been reused.
- Remove the file from the application repository and prevent reintroduction. Deleting it in a new commit does not remove it from previous Git history.
- Do not rewrite shared Git history without authorization and coordination.
- Do not assume this file is directly web-accessible: it is under `resources/`, not `public/`, and no route serving it was found. It is still a repository hygiene and potential source-control exposure issue.

### 3.5 Other observed risks

- Public lost-item cards render `{{ $item->user->name }}`. Decide whether reporter names should be public (D7). The lost-items query does not eager-load `user`, so the current access can also create an N+1 query pattern.
- The admin claims view displays claimant name, email, contact information, and proof description. The claimant's own claims page displays their proof and contact information. Keep these audiences restricted according to D7.
- Item images are stored on the `public` disk. Confirm that public image access is intended and that no private details are embedded in uploaded images.
- Admin item deletion cascades item/claim rows at the database level, but the stored image file is not removed in `AdminController::destroyItem()`.
- User deletion currently cascades to owned items and claims in the schema. There is no documented retention/audit workflow.
- The admin role is checked by `AdminMiddleware` for `/admin/*`. The general status endpoint is in the authenticated group, not the admin group; its controller performs its own role/ownership check.
- The report-item link in the shared navigation is commented out, although the home page has a report CTA.
- `README.md` is mostly the stock Laravel skeleton and ends with an incomplete `LostAndFound` fragment and apparent merge-marker residue.
- `AUDIT_PLAN.md` and `PROJECT_CONTEXT.md` are untracked in the inspected Git working tree. Preserve them unless the owner directs otherwise.

## 4. Execution rules for the implementer

1. Work on a branch or otherwise preserve the starting snapshot. Record the starting commit and working-tree state before edits.
2. Read `AGENTS.md` and `CLAUDE.md` before code changes. Follow project-specific instructions where they do not conflict with explicit owner decisions or security requirements.
3. Install dependencies in an isolated development environment before claiming that Laravel, migrations, or tests work. Do not use production data or real claimant contact information in fixtures.
4. Do not run destructive migrations, database resets, or seeders against a live/non-test database.
5. Keep the diff focused. Do not upgrade Laravel, replace Blade with a JavaScript SPA, change the database engine, or redesign the UI unless separately approved.
6. Add tests as part of each functional slice. A controller change without a test for the corresponding direct HTTP request is incomplete.
7. For any unresolved business rule, label dependent work as blocked or use a clearly documented temporary behavior. Do not bury a guess in code.
8. Never put passwords, student IDs, contact information, proof details, or real user data in tests, screenshots, logs, commits, or this hand-off.

## 5. Required owner decisions before domain fixes

Complete the following decision register with the owner's answer, date, and source. The IDs match `AUDIT_PLAN.md`.

| ID | Required decision | Implementation affected |
|---|---|---|
| D1 | Who may claim? Is a claim limited to an authenticated user claiming an open `found` item? May the reporter or an administrator claim? | Claim eligibility, policies, form visibility, feature tests. |
| D2 | Are repeat claims allowed? If not, is the restriction one claim ever, one pending claim at a time, or one active claim with resubmission after rejection? | Validation, database uniqueness design, duplicate-submit behavior. |
| D3 | Can an item have more than one approved claim? | Approval flow, transaction/locking, database constraint, concurrency tests. |
| D4 | What do `claimed` and `resolved` mean? Which transitions are allowed for lost and found items? | Item state machine, controller actions, button labels, dashboard metrics. |
| D5 | Who may reopen an item, and what happens to approved, pending, and rejected claims on reopen? | Transition rules, claim history, reopen UI and tests. |
| D6 | When a user or item is deleted, should associated reports, claims, and uploaded images be erased, retained, or anonymized? Is an audit record required? | FK behavior, soft deletes/retention design, file cleanup, migrations. |
| D7 | Which item/report/profile details may be public? Who can see reporter identity, claimant email, contact details, and claim proof? Are item images public? | Queries, Blade rendering, storage disk/access route, privacy tests. |
| D8 | How are the first administrator and later administrators provisioned, demoted, and removed? | Seeder/command/runbook, model fillable policy, admin lifecycle. |
| D9 | Is the category list fixed? If so, what are the canonical values and how should old/unrecognized values be handled? | Form options, validation, filters, possible migration. |
| D10 | What operational protections are required: backup frequency, retention, monitoring, recovery target, and deployment target? | Production configuration, backup/restore and release plan. |

If the owner cannot decide all items immediately, fixes independent of those decisions may proceed. Do not implement irreversible schema constraints or destructive retention behavior until the relevant decision is recorded.

## 6. Detailed implementation sequence

### Phase 0 — Establish a safe baseline

**Goal:** make the repository reproducible and ensure later results can be attributed to this change set.

Tasks:

1. Record `git rev-parse HEAD`, `git status --short`, PHP, Composer, Node, and npm versions.
2. Confirm the intended development database and make a disposable test database available.
3. Install Composer dependencies from the committed lockfile. Install Node dependencies from the lockfile. Do not casually run dependency updates.
4. Complete the Laravel Boost setup required by repository instructions only after the environment is ready; the repository already declares Laravel Boost in `composer.json` and `composer.lock`.
5. Inspect `.env.example` and `phpunit.xml`; confirm PHPUnit uses an isolated/in-memory test database and array/sync drivers as expected.
6. Run baseline `php artisan test` and the frontend build, recording failures before editing.
7. Run the migrations against a fresh disposable database. Record the result; do not reset any non-test database.
8. Save the initial route list (`php artisan route:list`) and the baseline test inventory.

**Environment note from this inspection:** PHP 8.4.24 is available and satisfies `^8.3`; Composer is unavailable; `vendor/` and `node_modules/` are absent. Tests and application boot have therefore not been verified in this environment. The current environment differs from the older PHP 8.2.12 observation in the project context.

**Exit criteria:** dependencies can be installed reproducibly, a clean test database can be migrated, the route list is captured, and baseline test/build results are recorded. If setup is blocked, record the blocker rather than claiming success.

### Phase 1 — Repair the Blade page rendering

**Goal:** restore page content while retaining the current component layout.

Files:

- `resources/views/home.blade.php`
- `resources/views/items/found.blade.php`
- `resources/views/items/create.blade.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`
- `resources/views/claims/index.blade.php`
- Tests under `tests/Feature/`

Tasks:

1. Remove the `@section('content')` and matching `@endsection` wrappers from the seven component-based views listed above.
2. Keep each view's page markup as direct content within its existing `<x-layout>` component invocation.
3. Do not edit the working direct-slot views solely to normalize formatting.
4. Add a feature test for each affected GET route. Assert a distinguishing heading and at least one meaningful page element, not just HTTP 200.
5. Add authenticated/role-specific fixtures where needed for report, claims, and admin pages.
6. Build frontend assets and manually inspect the pages at desktop and mobile widths. Verify that the layout still displays navigation, flash messages, validation errors, page content, and footer.

**Acceptance criteria:** all affected pages render the intended page body; no content is silently captured in a section that the component never yields; existing direct-slot views remain intact; test failures are attributable and documented.

### Phase 2 — Remove repository credential material and clarify admin provisioning

**Goal:** ensure no real login credential is kept in source control and provide a controlled admin lifecycle.

Files to inspect/update:

- `resources/views/auth/account.txt`
- `.gitignore`
- `app/Models/User.php`
- `app/Http/Controllers/AuthController.php`
- `database/seeders/DatabaseSeeder.php`
- `database/factories/UserFactory.php`
- New artisan command or documented provisioning procedure, depending on D8
- `README.md`

Tasks:

1. Confirm what `account.txt` contains with the owner without reproducing the values in logs or a commit message.
2. If any values are real or reused, rotate them. Remove `account.txt` from the repository and verify it is not exposed through a route or copied into build output. Do not rewrite Git history without approval.
3. Add an ignore rule only if the project genuinely needs a local credential note; preferably do not store credentials in repository paths at all.
4. Review the dual mass-assignment declarations in `User.php`. Establish one clear fillable policy. Do not allow registration to set `is_admin` from request input.
5. Preserve `AuthController::register()`'s explicit use of validated `name`, `email`, and `password`. Add a regression test that submits `is_admin=1` and proves the resulting user is not an administrator.
6. Confirm that `DatabaseSeeder` currently creates a regular test account and that the factory does not create admins by default. Do not turn the default test seed into a production admin.
7. Based on D8, implement a controlled provisioning approach. A one-time artisan command or deployment procedure is preferable to a public registration field or route. Require explicit target email and operator confirmation; do not hardcode an admin password or silently promote an arbitrary account.
8. Document promotion/demotion and emergency access procedures without embedding secrets.

**Acceptance criteria:** no real credentials remain in tracked application files; registration cannot grant admin status; an owner-approved method exists to provision and remove administrators; no unauthenticated or ordinary-user endpoint can alter `is_admin`.

### Phase 3 — Make authorization explicit on every write endpoint

**Goal:** the server, not the UI, is the source of truth for access decisions.

Routes and controllers:

- `routes/web.php`
- `routes/auth.php`
- `app/Http/Controllers/ItemController.php`
- `app/Http/Controllers/ClaimController.php`
- `app/Http/Controllers/AdminController.php`
- `app/Http/Middleware/AdminMiddleware.php`
- Optional policy classes under `app/Policies/`

Build a role/action matrix from D1, D5, D6, and D8. At minimum exercise:

| Operation | Guest | Ordinary user: owner | Ordinary user: unrelated | Admin |
|---|---|---|---|---|
| Browse public listings | Allowed | Allowed | Allowed | Allowed |
| Submit item report | Denied | Allowed when authenticated | Allowed when authenticated | Confirm whether admin is treated as ordinary reporter |
| Submit claim | Denied | Apply D1 (reporter case) | Apply D1/D2 | Apply D1 (admin case) |
| View own claims | Denied | Own records only | Own records only | Own records only unless a separate admin view is used |
| View admin claims queue | Denied | Denied | Denied | Allowed |
| Approve/reject claim | Denied | Denied | Denied | Allowed subject to state rules |
| Change item status | Denied | Apply D4/D5 and ownership rules | Denied unless D4 says otherwise | Apply D4/D5 |
| Delete item | Denied | Denied unless D6 explicitly changes this | Denied | Allowed subject to D6 |

Tasks:

1. Review route middleware for every state-changing endpoint. Keep admin decisions and deletion admin-only.
2. Add policies or focused authorization methods where they clarify `Item` ownership/type/state and `Claim` ownership/decision access. Avoid duplicating access logic in Blade and controllers.
3. Keep UI controls consistent with policies, but do not count hidden buttons as protection.
4. Protect claim detail visibility: a user must not access another user's claims by changing a URL or request ID. The current own-claims page scopes by `Auth::id()`; maintain that guarantee if individual claim routes are added.
5. Verify item deletion and claim decisions by direct HTTP request using guest, ordinary, owner, unrelated, and admin accounts.
6. Ensure denied requests do not mutate rows or delete files.

**Acceptance criteria:** every protected action is denied at the HTTP boundary for unauthorized identities; each denial leaves database and filesystem state unchanged; view visibility agrees with server-side permissions.

### Phase 4 — Define the item/claim state machine, then implement it atomically

**This phase is blocked on D1–D5.** Do not guess what `claimed` or `resolved` means.

**Goal:** make all item and claim changes go through one domain rule set.

Suggested files:

- `app/Http/Controllers/ClaimController.php`
- `app/Http/Controllers/AdminController.php`
- `app/Http/Controllers/ItemController.php`
- New focused service/action classes, for example `app/Actions/ApproveClaim.php`, `app/Actions/RejectClaim.php`, or `app/Services/ItemStatusService.php`
- `app/Models/Item.php`
- `app/Models/Claim.php`
- `resources/views/items/found.blade.php`
- `resources/views/admin/claims.blade.php`
- `resources/views/admin/dashboard.blade.php`
- Feature tests

Before coding, add an approved transition table to the project's decision record. It must specify:

- which item types may be claimed;
- who may claim and when;
- whether repeat/pending/rejected claims are allowed;
- the maximum number of approved claims per item;
- what approving one claim does to the item and sibling claims;
- what rejecting a claim does to the item;
- who may set an item to `claimed`, `resolved`, or `open`;
- what reopening does to every claim state;
- what happens when a stale form is submitted after another administrator has changed the item or claim.

Implementation direction after approval:

1. Put claim eligibility and transition checks in a controller-independent policy/domain layer. Controllers should validate request shape, authorize, invoke the operation, and return a response.
2. For claim submission, load and check the item at request time; do not trust a hidden form. If the item is not eligible under D1/D4, reject the request and create no claim.
3. For approval/rejection, require the claim to be in an allowed starting state (normally pending, if D1–D5 confirm that rule). Re-check its item state inside the operation, not only when rendering the admin queue.
4. Wrap all related writes in `DB::transaction()`. Lock the item/claim rows where supported and required by the chosen database. The item row is the natural serialization point for competing approvals on the same item.
5. Do not first update a claim and then separately update its item/sibling claims outside the same transaction.
6. Remove the current bulk behavior that approves every pending claim when an item is set to `claimed` or `resolved`, unless an owner-approved rule explicitly requires that exact behavior. A decision on one claim should not accidentally approve unrelated claimants.
7. Remove the current reopen behavior that automatically turns every approved claim back into pending unless D5 explicitly approves it. Reopening should not erase decision history by default.
8. Give stale/repeated decisions an explicit result (validation error, conflict response, or safe idempotent response) and verify no unintended state changes occur.
9. Keep one authoritative route/service for approval and rejection. If admins can also change item status manually, that action must call the same domain transition logic instead of maintaining separate claim side effects.
10. Preserve a useful admin message explaining why an action could not be completed (for example, another administrator already processed the claim).

**Concurrency and constraints:**

- If D3 limits an item to one approved claim, enforce that invariant under concurrent approval attempts. A transaction and row lock are necessary but may not be enough on every database. Evaluate an appropriate database constraint or schema representation for the actual production database.
- If D2 permits one pending claim at a time but preserves rejected history, a simple unique `(user_id, item_id)` index would prohibit future re-claims too. Do not add that index unless D2 chooses one claim ever. Choose a schema strategy that matches the approved rule and the actual database engine.
- The project example configuration uses SQLite, but production DB is unknown. Check lock and index behavior on the intended engine; do not claim that an SQLite test proves production concurrency behavior.

**Acceptance criteria:** the transition table is approved and checked into project documentation; controllers cannot bypass it; related writes are atomic; invalid/stale requests make no partial changes; no duplicate or multiple-approved state can be created contrary to D2/D3, including concurrent requests on the intended database.

### Phase 5 — Data integrity, privacy, and file lifecycle

**Goal:** make database and file behavior match D6/D7/D9.

Files:

- `database/migrations/`
- `app/Models/User.php`
- `app/Models/Item.php`
- `app/Models/Claim.php`
- `app/Http/Controllers/ItemController.php`
- `app/Http/Controllers/AdminController.php`
- `resources/views/items/lost.blade.php`
- `resources/views/items/found.blade.php`
- `resources/views/claims/index.blade.php`
- `resources/views/admin/claims.blade.php`
- `config/filesystems.php`
- Tests using `Storage::fake()`

Tasks:

1. Review existing data before adding constraints. Produce a diagnostic query/report for duplicate claims, multiple approved claims, invalid status values, and orphaned/missing images. Do not automatically delete or rewrite records to make a migration pass.
2. Choose database constraints only after D2/D3/D9 are recorded. Add a new migration rather than editing an already-applied migration. Test both migration up and rollback on a disposable database.
3. If D6 says item deletion removes the image, delete the database record and related rows according to the approved transaction strategy, then remove the image only after the database deletion commits. Handle storage deletion failure (log/retry or provide a cleanup command) so a failed filesystem operation does not silently corrupt the transaction.
4. If D6 requires retention or audit history, do not use hard-delete cascades without redesign. Consider soft deletion, anonymization, or immutable audit records based on owner requirements. This is a product/data policy decision, not a convenience refactor.
5. Review public item fields against D7. In particular, decide whether `items.lost` should show the reporter name. Public visitors must not receive claim proof, claimant contact, claimant email, or other private claimant data through pages or JSON/debug output.
6. The current report images use the public disk. Keep this only if public image access is approved. If images need access control, use private storage and a controller/authorized route to stream them; do not merely hide the `<img>` tag while leaving public files accessible.
7. Keep generated storage paths; do not accept client-supplied file paths. Test image MIME/size validation, rejected file types, path generation, display, and cleanup.
8. If D9 fixes categories to a controlled list, share one canonical source between create-form options and request validation. Decide how existing categories outside the final list are displayed or migrated.
9. Validate query parameters explicitly. For example, `status` should accept only allowed status values; malformed values should receive a controlled validation response or be safely ignored according to a documented UI rule. Do not allow arbitrary values to leak into unrelated behavior.
10. Add/verify suitable database indexes for common filters and relationships only after measuring likely query patterns and considering migration cost.

**Acceptance criteria:** database constraints reflect approved policy; no sensitive claim data is rendered to unauthorized users; image storage matches the public/private decision; item/user deletion behaves as specified; no silent orphaning or loss of records/files occurs.

### Phase 6 — Usability, accessibility, and query behavior

**Goal:** make the existing workflows understandable and avoid unnecessary performance costs without redesigning the product.

Tasks:

1. Decide whether to restore the authenticated report-item link in `resources/views/components/layout.blade.php`; it is currently commented out. The home page has a report CTA, so this is a navigation consistency improvement rather than a missing route.
2. Ensure all forms preserve valid old input after validation failures, except sensitive fields such as passwords. Add field-level validation messages and associate inputs with labels/error IDs where practical. The shared layout currently shows a general error list.
3. Add clear empty states for listings, claims, and admin queues; verify pagination preserves search/filter query strings.
4. Ensure destructive/admin actions have clear labels and confirmation affordances. Do not rely on color alone for approval/rejection or status.
5. Review keyboard navigation, label/description relationships, focus visibility, semantic headings, and screen-reader status/error feedback.
6. Eager-load relationships used in loops. At minimum, evaluate `Item::with('user')` for the lost-items page if reporter identity remains visible. Check all listing/dashboard/claim screens for N+1 queries rather than adding eager loads blindly.
7. Remove obsolete commented-out controller implementations after the working replacement has tests. Keep history in Git; do not leave multiple conflicting status algorithms in the same controller.

**Acceptance criteria:** core forms and lists work at mobile and desktop widths; users receive understandable validation and empty-state feedback; common listing queries do not grow linearly in query count with displayed rows.

### Phase 7 — Documentation and production readiness

**Goal:** make setup and release steps repeatable and avoid treating development defaults as production security.

Files:

- `README.md`
- `.env.example`
- `phpunit.xml`
- deployment and operations documentation (new file if needed)
- relevant migrations and test configuration

Tasks:

1. Replace the stock README ending and merge-marker residue with project-specific purpose, prerequisites, local setup, database initialization, asset build, test commands, and role/workflow overview.
2. Document the approved administrator provisioning process. Do not put admin credentials in README or seed data.
3. Identify the intended deployment platform and production database. Do not assume SQLite is the production database just because `.env.example` uses it.
4. Confirm `APP_ENV`, `APP_DEBUG`, `APP_KEY`, secure session cookies, HTTPS, trusted proxy behavior, and secret management. Production secrets must not be committed.
5. Confirm session/cache/queue drivers are appropriate for the deployment target. The example environment is development-oriented and uses database-backed session/cache/queue settings.
6. Confirm `php artisan storage:link` or the equivalent deployment storage setup if public uploads remain in use. Set appropriate file permissions and backup/restore coverage.
7. Configure mail only if a workflow requires it; document whether password reset/notifications are operational or not in scope.
8. Define backup frequency, retention, restore procedure, and recovery target under D10. Test a restore to a non-production environment.
9. Document forward migration and rollback/backout steps. For data migrations, include preflight checks and a recovery snapshot.
10. Rehearse deployment on a staging environment with synthetic accounts and representative data. Confirm migrations, asset build, storage, admin login, public browsing, claim workflow, and rollback/forward-fix procedure.

**Acceptance criteria:** a new developer can follow the README to set up the app; a staging release can be reproduced; the production configuration, administrator procedure, backup/restore, and rollback approach are documented and tested.

## 7. Route-to-test matrix

Use feature tests for observable HTTP behavior and add lower-level tests for focused domain transitions where helpful. Use factories and synthetic data. The following route names/paths are present in the inspected snapshot.

| Route | Access in current routing | Required coverage |
|---|---|---|
| `GET /` (`home`) | Public | Content renders; open recent lost/found cards and summary values are correct. |
| `GET /lost-items` (`items.lost`) | Public | Page renders; lost-only filter; open default; valid status/category/search; pagination; D7 reporter visibility. |
| `GET /found-items` (`items.found`) | Public | Page renders; found-only filter; open default; valid filters; guest vs authenticated claim-form visibility. |
| `GET /about` (`about`) | Public | Direct component slot renders. |
| `GET /register` (`register`) | Guest middleware | Registration page renders after Blade fix. |
| `POST /register` | Guest middleware | Validation, email uniqueness, password hashing, session login, forged `is_admin` ignored. |
| `GET /login` (`login`) | Guest middleware | Page renders after Blade fix. |
| `POST /login` | Guest middleware | Valid/invalid credentials, session regeneration, intended redirect. |
| `POST /logout` | Auth | Logout, session invalidation, CSRF/session behavior. |
| `GET /report-item` (`items.create`) | Auth | Guest denied; page renders for user/admin as decided. |
| `POST /report-item` (`items.store`) | Auth | Valid lost/found reports; validation boundaries; owner set server-side; image valid/invalid; storage behavior. |
| `POST /items/{item}/claim` (`claims.store`) | Auth | D1/D2 eligibility matrix; duplicate/stale/concurrent behavior; no mutation when denied. |
| `PATCH /items/{item}/status` (`items.status`) | Auth + controller checks | Role/ownership/type/state transition matrix under D4/D5; claim side effects are atomic. |
| `GET /my-claims` (`claims.my`) | Auth | Own claims only; no cross-user records; page renders after Blade fix; D7 visibility. |
| `GET /admin/dashboard` (`admin.dashboard`) | Auth + admin | Guest and ordinary-user denial; admin page content; metrics; items. |
| `GET /admin/claims` (`admin.claims`) | Auth + admin | Guest and ordinary-user denial; claimant details restricted; list and empty states. |
| `PATCH /admin/claims/{claim}` (`admin.claims.update`) | Auth + admin | D1–D5 decision rules; stale/repeated requests; concurrency; transaction rollback/no partial writes. |
| `DELETE /admin/items/{item}` (`admin.items.destroy`) | Auth + admin | Guest and ordinary-user denial; approved D6 database/file retention behavior. |

### Minimum additional test scenarios

**Public listing and rendering**

- Every public page returns the expected page-specific content, not merely HTTP 200.
- Lost listing never includes found items; found listing never includes lost items.
- Listings default to `open` and status filters behave only according to accepted values.
- Search spans the intended title/location/description fields and pagination keeps query parameters.

**Authentication and roles**

- Registration rejects invalid name/email/password, duplicate email, and mismatched confirmation.
- A forged `is_admin` field during registration cannot create an administrator.
- Admin routes reject guests and ordinary users; admin middleware accepts only a user whose persisted role is admin.
- Item ownership and user identity cannot be forged in report/claim submissions.

**Claims and state integrity**

- All D1/D2 eligibility combinations are tested, including reporter, unrelated claimant, admin, lost item, found item, open item, non-open item, and duplicate claim cases.
- Approve and reject actions are restricted to the admin role.
- Only allowed starting states can be processed; repeated/stale decisions are safe.
- Approval updates only the records prescribed by the approved transition table.
- A failed transaction leaves all claim/item rows in their pre-request state.
- If D3 requires one approved claim, exercise competing approvals against the production database engine or a representative integration environment, not SQLite alone.

**Privacy and uploads**

- User A cannot access User B's claims.
- Public pages do not render claim proof/contact/email.
- Reporter identity and image availability match D7.
- Uploads accept only approved image formats and size boundaries; rejected files are not stored.
- Deleting/replacing records cleans up files only as specified by D6 and handles storage failures.

**Admin and operations**

- Admin item deletion is unavailable to ordinary users.
- Admin provisioning cannot be performed through public registration.
- Migration up/down works on a disposable database; backup/restore is rehearsed before release.

For each test/audit check, record the fixture identity, request, expected result, observed result, test output/artifact, and pass/fail/inconclusive status.

## 8. Migration and data-safety requirements

Before adding a uniqueness constraint or changing delete behavior:

1. Take a database snapshot from a non-production copy or prepare a fresh synthetic database.
2. Run read-only diagnostics for duplicate `(item_id, user_id)` claims, multiple approved claims per item, claim/item state mismatches, and item records whose image files are absent.
3. Review anomalies with the owner. Do not automatically reject claims, delete duplicates, reopen items, or erase history as a migration side effect.
4. Add a new migration. Do not edit historical migrations that may already have run elsewhere.
5. Test the migration on a fresh database and on a copy shaped like the existing data.
6. Verify rollback where rollback is safe. If a migration is intentionally irreversible (for example, data anonymization), document why and define a backup/forward-fix plan.
7. Confirm behavior on the intended production database engine. SQLite-specific test success is not proof of identical locking/index behavior on MySQL or PostgreSQL.

## 9. Suggested implementation boundaries

Keep the design proportional to this application. A reasonable target is:

- Controllers handle HTTP input, authorization entry points, and responses.
- Policies or dedicated authorization methods express who may perform an action.
- One domain action/service owns each multi-record claim decision or item-state transition.
- Eloquent models express relationships and basic casts; avoid burying complicated transitions in Blade or ad-hoc model observers.
- Migrations encode only confirmed database invariants.
- Blade views display state and permitted controls; they do not define access rules.
- Feature tests prove direct-request behavior; domain tests prove transition rules and edge cases.

Avoid introducing a generic repository layer, event bus, API, queue system, frontend framework, or broad architecture rewrite without a concrete requirement.

## 10. Completion checklist and release gate

The work is not complete merely because the homepage loads.

- [ ] Baseline commit, working tree, runtime, and dependencies recorded.
- [ ] Repository instructions reviewed; dependencies installed from lockfiles.
- [ ] All seven component/section-mismatch views render their page content.
- [ ] Credential-like tracked file reviewed, removed as appropriate, and any live credentials rotated.
- [ ] Admin provisioning is documented and cannot be self-assigned through registration.
- [ ] D1–D10 decisions are recorded, or unresolved decisions are explicitly listed as blockers.
- [ ] Every write endpoint has direct-request authorization tests.
- [ ] Claim and item state transition table is implemented consistently in every route/UI path.
- [ ] Related updates are atomic and concurrency behavior is verified on the intended database.
- [ ] Database constraints match D2/D3/D6/D9; data anomalies are handled explicitly.
- [ ] Privacy checks cover reporter identity, claimant proof/contact/email, and images.
- [ ] Upload/deletion lifecycle matches D6/D7.
- [ ] Public listing, forms, empty states, pagination, accessibility, and query behavior are tested.
- [ ] README and operations runbook are project-specific and reproducible.
- [ ] Full feature/unit suite passes; frontend build passes; migration up/rollback is exercised safely.
- [ ] Staging deployment and backup/restore rehearsal are complete.
- [ ] Audit report maps each confirmed rule to implementation and test evidence.

**Release recommendation until these gates are met:** not ready for production. This is a preliminary recommendation based on the current repository evidence and unverified runtime setup, not a claim that a production deployment has been attempted.

## 11. Handoff instructions to the next coding agent

Start with Phase 0, then implement Phase 1 and the credential hygiene work because they do not depend on unresolved business rules. In parallel, request owner answers for D1–D10. Do not block visible, decision-independent repairs while waiting for product decisions.

Once the decisions are recorded, implement authorization and the state machine as one coherent vertical slice: controller behavior, domain operation, database invariants, Blade controls, and feature tests should land together. Avoid partially fixing approval logic while leaving the status endpoint able to mutate all pending claims independently.

At the end, report:

1. what changed and why;
2. which owner decisions were applied;
3. migrations added and any data preflight findings;
4. tests/builds run with exact commands and results;
5. tests or deployment checks not run and why;
6. remaining risks and release recommendation.

Do not claim success for a command that was not run. Do not mark a business decision as settled unless the project owner actually approved it.

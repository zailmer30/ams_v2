# ams_v2 Test Plan (Phase 0–4)

This plan is the QA drop-in for the `ams_v2` repo (Laravel 13 + Inertia + React/TypeScript + Tailwind 4, official React starter kit, Pest 4, `spatie/laravel-permission` for dynamic roles). It is written against decisions already agreed in the Software Development room and against a read-only review of the old AMS snapshot at `/workspace/ams/AMS`. The old app must not be modified.

These documents live in `docs/qa/`. The Pest files are merged into the starter kit’s `tests/` directory. Do not place any of this under folders named `dist`, `build`, `out`, `target`, or `coverage`.

Field-for-field checks against the old app are in `PARITY_REFERENCE.md`. Permission rules and the generated allow/deny matrix are in `PERMISSION_MATRIX.md`. Exact CI commands are in `CI_TESTS.md`.

---

## 1. Scope

### In scope

- New ams_v2 application only (greenfield). The old Filament app is a reference, not a regression target to clone bug-for-bug.
- Authentication (starter kit login, logout, guest redirects, login rate limiting).
- Dynamic roles and permissions (`{module}.{action}`), including Super Admin protections and audit logging.
- Intake lifecycle once the schema exists: Draft → For review → Approved → Released, plus Returned, with delete and remark rules.
- Yearly fund-source totals, control numbers, and printed reports (intake, guarantee, certificate, cash, OBR, composite), checked field-for-field against `PARITY_REFERENCE.md`.
- Queuing (kiosk, counter, TV display, floating widget, services, device health, backup-video sync) once Phase 3Q starts.
- CI on every PR; staging checks that need MySQL/Postgres, Redis, and several Octane workers.
- Data-privacy expectations under the Philippine Data Privacy Act: tests must use factories/fakes only, never real client records from the old snapshot.

### Out of scope (this plan)

- Changing or re-testing the old AMS codebase at `/workspace/ams/AMS`.
- Production hosting cutover, DNS, and office-vs-cloud hardware procurement (tracked as go-live questions, not Phase 0 exit criteria).
- Import of old AMS rows, until the “import vs empty database” decision is made and an import job exists.
- Load/performance testing beyond the queue concurrency cases listed in Phase 3Q.
- Browser/E2E suites in Phase 0–1 CI. Those come later (Laravel Dusk or Playwright) after the Inertia pages are stable.

### Test levels

| Level                   | Tooling                                                      | What it covers                                                                                                                                   | When it runs                                                   |
| ----------------------- | ------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------- |
| Unit                    | Pest 4                                                       | Pure domain rules: status transition table, control-number uniqueness, fund-total query scope, permission helpers.                               | Every PR (CI, SQLite in-memory).                               |
| Feature                 | Pest 4 + Laravel HTTP kernel                                 | Routes, middleware, policies, form requests, audit log writes, Redis idempotency (when Redis is available).                                      | Every PR on SQLite; Redis-backed cases also on staging.        |
| Inertia page assertions | Pest 4 + `assertInertia` / `Inertia::assert`                 | Component name, shared auth/permissions props, page props for dashboard, intake wizard, roles, settings. No browser required.                    | Every PR once the page exists.                                 |
| Browser / E2E           | Playwright or Laravel Dusk (decide at the start of Phase 4)  | Wizard flows, floating widget vs sticky footers, TV reconnect/offline video, kiosk ticket issue, two-tab counter races that need a real browser. | Staging / nightly in Phase 4; not required to merge Phase 0–1. |
| Staging integration     | Manual + Pest feature tags (`@staging`, `@octane`, `@redis`) | Several Octane workers, shared Redis, permission cache reset, two-tab call of the same ticket, backup-video hash sync.                           | Staging after deploy; not on SQLite CI.                        |

Skeletons for Phase 0/1 (and stubs for intake transitions and queue concurrency) live in `tests/`. Cases that depend on code not yet built are marked `->todo()` with a comment naming the blocking phase. They are syntactically valid Pest 4 PHP and must stay that way so CI can collect them.

---

## 2. Environments

| Environment | Application stack                                                                                                         | Data store                                                               | Notes for QA                                                                                                                                                                                                                                                              |
| ----------- | ------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Local / CI  | PHP 8.3 (pinned in `.github/workflows/tests.yml`; `composer.json` allows `^8.3`), `php artisan test` / Pest 4, Vite build | SQLite **in-memory** (`:memory:`), as in the starter kit’s `phpunit.xml` | Fast, isolated, no Redis. Do not rely on MySQL-only SQL. v2 stores amounts (`assistance_amount`, `beneficiary_earnings`, and other money fields) as `decimal(12,2)` so `SUM` is correct on SQLite and MySQL/Postgres. The old app stored `assistance_amount` as a string. |
| Staging     | Laravel Octane, **several workers**, Inertia/React build                                                                  | MySQL or Postgres (to be confirmed by DevOps) **plus Redis**             | Redis holds one-minute idempotency keys and is the shared cache for `spatie/laravel-permission`. Per-ticket “two counters cannot call the same ticket” must still be enforced with a **database row lock**, so it holds if Redis restarts.                                |
| Production  | Same as staging once hosting is chosen                                                                                    | Same family as staging                                                   | Out of scope for Phase 0 entry. Backup-video files are stored on each TV device; an internet outage must not prevent playback of the already-synced file.                                                                                                                 |

CI does not start Octane and does not require Redis. Any test that needs Redis, Octane workers, or a real TV/kiosk is tagged and skipped in CI (`->skip()` or `->todo()` until staging jobs exist).

---

## 3. Entry and exit criteria by phase

Sprint lengths in the product plan are estimates until the team confirms them. The criteria below are quality gates, not a calendar.

### Phase 0 — Setup, authentication, and roles

**Entry**

- Private `ams_v2` repo exists and the starter kit is the app root.
- CI is wired to the commands in `CI_TESTS.md`.
- `spatie/laravel-permission` is installed, with `register_octane_reset_listener` enabled for Octane.
- A seed Super Admin role exists and cannot be used as a stand-in for permission checks on ordinary routes (routes check **permission names**, not role names).

**Exit**

- Login, logout, guest redirect, and login rate limiting tests pass (see `tests/Feature/Auth`).
- Role CRUD, Super Admin protections, and audit-log tests pass or, if a named gap remains, it is logged as a ticket — not an untracked skip.
- `PermissionMatrixTest` is generated from the permission list in `tests/Support/PermissionMap.php`. Adding a permission without a route mapping fails CI.
- Users with no role receive 403 on every protected route in the map.
- Permission changes take effect without a redeploy. On staging this is verified against **more than one Octane worker** (shared cache + Octane reset listener).
- No real client data from the old snapshot is seeded.

**Does not block Phase 0:** button color (black vs blue), production hosting, data import, control-number format, fund-total rule, priority lane, printed-ticket vs on-screen, OBR/certificate copy-or-fix.

### Phase 1 — Foundation (app shell, shared components, intake screens)

**Entry**

- Phase 0 exit is met, or remaining Phase 0 items are explicitly waived in writing.
- Front-end app shell and shared components are on `main` or the working branch.
- Inertia page names for dashboard, intake list, intake wizard, and roles are stable enough to assert.

**Exit**

- Inertia assertions cover the shell, dashboard, intake list, and wizard steps (including the floating widget slots once those screens land: collapsed pill, expanded card above sticky footers, mobile bar/sheet). The widget is hidden on the Counter page.
- Forms validate required client fields documented in `PARITY_REFERENCE.md` (no PII from the snapshot).
- Role and permission UI matches the matrix (a user without `roles.view` cannot open the roles page).
- Typecheck, lint, and `npm run build` are green in CI.

**Does not block Phase 1:** queuing hardware, TV sync, report pixel-parity.

### Phase 2 — Schema and intake status flow

**Entry**

- Decisions that change the schema are answered, or a documented default is accepted for the first migration:
    - import old intakes vs start empty;
    - control-number format (must be unique across intake types);
    - fund totals: Released only vs Approved + Released (current default below);
    - copy vs fix the OBR governor field and the hardcoded certificate barangay text.
- Backend migrations for intakes, status columns, fund sources, and audit tables are available to testers.

**Exit**

- `IntakeStatusTransitionTest` is no longer `todo()` and passes, including: only Draft can be deleted; Return requires a remark; illegal transitions are rejected even if the caller has the permission.
- Control numbers follow Planner’s proposed format (pending Elmer’s ok): a **per-type prefix series**, e.g. `MED-2026-00001`, unique across types. Tests lock uniqueness and the prefix-year-sequence pattern; the official prefix list is confirmed when Elmer signs off.
- Fund-total tests lock Planner’s proposed rule (pending Elmer’s ok): **Approved + Released, counted by approval year**.
- Amounts are stored as `decimal(12,2)`, not strings.
- Beneficiary earnings persist to `beneficiary_earnings` (v2 name; the old column was `beneficiary_earning` while the form posted `beneficiary_earnings`).
- Report routes are authenticated and authorized with `reports.print`. The six old unauthenticated routes must not return in v2.

### Phase 3 — Modules (reports, users/roles admin already started, reference data, dashboards)

**Entry**

- Phase 2 status flow is in place.
- Report templates exist for intake, guarantee, certificate, cash, OBR, and composite.

**Exit**

- Each printed report is checked field-for-field against `PARITY_REFERENCE.md`.
- Known old bugs are either fixed (preferred) or explicitly re-accepted; see open decisions for OBR/certificate text.
- Dashboard fund totals and municipality/type breakdowns use the agreed status and year rule.
- `reports.print` allow/deny coverage is in the matrix.

### Phase 3Q — Queuing

**Entry**

- Priority-lane tests use Planner’s proposed rule (pending Elmer’s ok): **seniors, PWD, and pregnant clients are called first within each service**. Daily number reset time, printed vs on-screen tickets, and whether an intake requires a ticket are still open, or a test default is written down.
- Redis is on staging; several Octane workers are running.
- Device health checks report a backup-video file hash; backend stores the current upload’s SHA-256 and last-seen time on `queue_devices`.

**Exit**

- Queue concurrency tests are no longer stubs:
    - parallel issue does not create duplicate ticket numbers;
    - two counters cannot call the same ticket (database row lock, still holds if Redis restarts);
    - a repeated press with the same one-minute idempotency key returns the same result across workers;
    - a stale tab cannot change a ticket that has already moved (state checks on the ticket).
- Settings page shows each TV’s backup-video sync as Synced, Syncing, or Not synced yet. A new upload returns every TV to Not synced until it reports the new hash. A missed health check is alerted.
- Widget cooldown (“Calling…”, 2 seconds) is covered by a page or E2E test. Widget is hidden on the Counter page and sits above sticky form footers on the wizard.

### Phase 4 — QA / UAT

**Entry**

- Phases 0–3Q exits are met, or waived with a written defect list.
- Staging represents production closely enough for UAT (hosting may still be undecided, but the app is deployable).
- UAT accounts exist for the seeded roles (not only Super Admin).

**Exit**

- All Critical and High defects are closed or deferred in writing by the product owner.
- UAT script covers intake create → submit → approve → release, return with remark, report print, role edits without redeploy, and the happy path plus the two-tab counter case.
- Go-live questions (hosting, import, go-live date) are answered before production release. They do not block earlier phases.

---

## 4. Defect severity

| Severity | Meaning                                                                           | Examples                                                                                                                                                                                                                                                                    | Release rule                                                                                                   |
| -------- | --------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------- |
| Critical | Data loss, wrong money, security hole, or the core intake/queue path is unusable. | Duplicate or colliding control numbers issued to clients; two counters serving the same ticket; unauthenticated report URLs; a user without `intakes.approve` can approve; fund totals include Drafts when the rule says otherwise; real client PII in logs or CI fixtures. | Must fix before the phase exits and before go-live.                                                            |
| High     | Major feature wrong or blocked, with a painful workaround.                        | Return without a remark succeeds; permission change does not apply on other Octane workers until restart; only Draft should be deletable but Approved can be deleted; TV never leaves “Not synced yet” after a successful hash match.                                       | Must fix before go-live; should fix before the phase exits.                                                    |
| Medium   | Feature works incorrectly in a narrower case, or a parity field is wrong.         | Certificate still hardcodes a barangay if the decision was to fix it; family table prints the wrong column; earnings field does not persist; widget covers the Next button on one breakpoint.                                                                               | Fix in the current or next sprint; do not accumulate into UAT unmarked.                                        |
| Low      | Minor functional or copy issue with a clear workaround.                           | Confusing helper text; sort order on a list; missing optional empty-state.                                                                                                                                                                                                  | Fix when it is cheap; not a phase-exit blocker.                                                                |
| Cosmetic | Visual only, no data or access impact.                                            | Spacing, unused typography, icon alignment.                                                                                                                                                                                                                                 | Batch in UI polish; not a phase-exit blocker unless it breaks the agreed theme (once black vs blue is chosen). |

Duplicates, environment issues, and “works as decided” items are closed as such; they do not keep a severity open.

---

## 5. Open decisions that block expected results

These do not block Phase 0. They **do** block the expected result of later tests. **Planner has proposed the defaults below; they are pending Elmer’s ok.** Testers will use these proposed defaults and mark cases as “Planner default, pending Elmer’s ok.” If Elmer chooses differently, update this table and the matching stubs in the same change.

| Decision                                                                                                | Why it blocks expected results                                                                                                                                                                                                                                                                                                                                                                  | Planner’s proposed default (pending Elmer’s ok)                                                                                                                                                                       |
| ------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Fund totals: Released only vs Approved + Released**                                                   | The dashboard and yearly fund-source totals will fail or pass depending on the rule. The old widgets sum **every** intake’s `assistance_amount` with no status and filter by `created_at` (`app/Filament/Admin/Widgets/Amount.php`). v2 introduces statuses, so the old behavior cannot be the expected result.                                                                                 | **Approved + Released, counted by approval year.** Draft, For review, and Returned are not counted. Amounts are `decimal(12,2)`.                                                                                      |
| **Control-number format**                                                                               | Uniqueness, display, and search tests need a single format. The number **must be unique across types**. The old app scopes the increment by `intake_type` and writes `YYYY-MM-` plus five digits **without** a type prefix (`app/Models/GeneralIntake.php`), so different types can generate the same value.                                                                                    | **Per-type prefix series, unique**, e.g. `MED-2026-00001`. Tests assert uniqueness and a `PREFIX-YEAR-#####` pattern. The official prefix list is confirmed when Elmer signs off.                                     |
| **Priority-lane rule**                                                                                  | Queue call-order tests cannot assert who is next.                                                                                                                                                                                                                                                                                                                                               | **Seniors, PWD, and pregnant clients are called first within each service.** Regular-lane tickets follow in issue order for that service.                                                                             |
| **Copy or fix the OBR governor field, and the hardcoded “Barangay Matti, Digos City” certificate text** | Report parity expected results change. Old OBR reads `settings('governor')->setting_value` / `setting_name` in a commented block and `->value` / `->key` in the live block (`resources/views/report/obr.blade.php`), while `settings` rows only have `key` and `value`. The certificate hardcodes `Barangay Matti, Digos City, Davao del Sur` (`resources/views/report/certificate.blade.php`). | **Fix both.** The OBR governor (name and title) comes from an **admin setting** (`settings.manage`). The certificate barangay/address comes from the **client (or beneficiary) address**, not a hardcoded place name. |
| **Import old AMS data or start with an empty database**                                                 | Fixtures, unique-constraint tests, and UAT data volume change. An import would also have to map the old `beneficiary_earning` typo and string amounts onto v2’s `beneficiary_earnings` and `decimal(12,2)`.                                                                                                                                                                                     | **Start empty.** An optional **one-way import** may be added later; it gets its own test suite and is not mixed into happy-path seeds.                                                                                |

Related questions that affect later phases but are not required to write Phase 0/1 expected results: printed tickets vs on-screen only; number of counters and kiosks; TV/kiosk hardware; where videos come from; whether each site has steady internet; daily ticket reset time; whether a client needs a ticket before an intake; production hosting; go-live date; primary button color (black vs blue).

---

## 6. Traceability

| Area                                                      | Artefact                                                                                                                                                      |
| --------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Permissions, allow/deny, Super Admin, audit, Octane cache | `PERMISSION_MATRIX.md`, `tests/Support/PermissionMap.php`, `tests/Feature/Permissions/PermissionMatrixTest.php`, `tests/Feature/Roles/RoleManagementTest.php` |
| Auth                                                      | `tests/Feature/Auth/AuthenticationTest.php`                                                                                                                   |
| Intake status, fund totals, control-number format         | `tests/Feature/Intakes/IntakeStatusTransitionTest.php`                                                                                                        |
| Users deactivated not deleted; restrict FKs               | `tests/Feature/Users/UserDeactivationTest.php`                                                                                                                |
| Queue concurrency, priority-lane order                    | `tests/Feature/Queue/QueueConcurrencyTest.php`                                                                                                                |
| Old-app field lists and known bugs                        | `PARITY_REFERENCE.md`                                                                                                                                         |
| CI commands                                               | `CI_TESTS.md`                                                                                                                                                 |

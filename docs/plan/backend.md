# AMS v2 — Backend build plan (Cursor IDE)

Planner owns `.cursor/plans/ams_v2_build.plan.md`. This file is the **server-side** section (tables, routes, validation, rules, audit, tests). Pages live in `docs/plan/frontend.md`. Work one to-do at a time. Already on `main`: RBAC (#1), QA foundation, CI — do not rebuild or regress them.

## Rules (every backend PR)

- Small branch and PR that passes CI: PHP (SQLite), PHP (MySQL 8), Frontend, and the security audit.
- Never commit `.env`, keys, or database dumps. Secrets live only in the server's `.env` and GitHub Actions secrets. Never paste them into the Cursor chat. Production runs with `APP_DEBUG=false`.
- Never edit the old AMS. Except for `p4-printouts`, never touch generated reports: `resources/views/pdf/*`, print views, exports, or old `resources/views/report`.
- The 37 `{module}.{action}` keys in `config/permissions.php` (via `App\Authorization\PermissionCatalog`) are always checked on the server. `can()` only hides UI. Do not add permissions without the seeder and `docs/qa/PERMISSION_MATRIX.md`. Super Admin violations stay **422** (PR #1). Users are deactivated (**302**), never `DELETE`d. Keep `PUT /users/{user}/roles`. `GET /audit` is `audit.index`. Audit names stay in the PR #1 style (`role.permissions_updated`, `user.roles_updated`).
- Philippine Data Privacy Act: encrypt contact numbers and birthdates (names stay plain for search). Intake exports use `intakes.export` only, separate from `reports.print`. Treat any audit export as personal data under `audit.view` (no new permission). Kiosk and TV payloads never include names or personal data. Tests use factories/fakes only, never real client records.
- Amounts are `decimal(12,2)`. Real FKs and soft deletes. Column/field name is `beneficiary_earnings`. `processed_by` / `reviewed_by` are **restrict** FKs. No budget table or budget columns.
- Every intake status change, and every queue action (issue, call next, recall, skip, transfer, complete, pause), writes `audit_logs` with `actor_id` (the user, or the kiosk **device id** when a ticket is issued at the kiosk).
- Write Pest tests and turn matching QA `->todo()` cases in `tests/Feature/` live. Finish lines: `docs/qa/TEST_PLAN.md`, `PERMISSION_MATRIX.md`, `PARITY_REFERENCE.md`.
- Items still waiting on Elmer are **Default if approved** — store each as one config value. Do not invent settings keys, a payments table, or extra permissions.

---

## `p1-filters-backend`

**Goal.** Server-side search, filters, and `per_page` for Users and Audit (plan section 4.1). No new tables.
**Routes.** `GET /users` (`users.index`, `users.view`) — `search` (name or email), `role` (role key), `status` (`active`|`deactivated`), `per_page` (10|15|25|50|100, default **15**), `page`. Props: paginator, `filters` (applied values), `roles` for the dropdown. `GET /audit` (`audit.index`, `audit.view`) — `search`, `action`, `actor` (user id), `subject_type`, `from`, `to` (Manila calendar dates; `to` includes through 11:59 PM), `per_page` (default **25**), `page`. Props: paginator, `filters`, `actions`, `actors`.
**Validation.** Any other `per_page` falls back to the page default. Unknown `role`, `action`, or `subject_type` → empty list, not an error. Pagination links keep the filters.
**Tests.** Invalid `per_page` fallback; unknown filter → empty list; `to=2026-12-01` includes 11:59 PM Manila; missing `users.view` / `audit.view` → 403.
**Done when:** both indexes honour the contract, return a `filters` prop, and tests pass on SQLite and MySQL 8.

## `p1-small-fixes`

**Goal.** Two Phase 1 leftovers. **Default if approved:** disable public sign-up in Fortify features and registration routes; add a factory state for deactivated users. No new tables or audit events; do not change login.
**Tests.** Guest registration is unreachable; a deactivated factory state exists (`tests/Feature/Users/UserDeactivationTest.php`).
**Done when:** after Elmer's ok, sign-up is off, the factory state exists, and Pest covers both.

## `p2-schema`

**Goal.** Core migrations. No budget table. No routes or audit in this PR.
**Tables.**
- `clients`: names, suffix, `barangay_id`, street, contact (encrypted), birthdate (encrypted), civil status, gender, occupation, earning `decimal(12,2)`, soft deletes.
- `beneficiaries`: same personal fields, plus relationship and `beneficiary_earnings` `decimal(12,2)`, soft deletes.
- `family_members`: `intake_id` (cascade), name, gender, civil status, relationship, education, occupation, income `decimal(12,2)`.
- `intakes`: `control_number` (unique, nullable until assigned), `client_id`, `beneficiary_id`, `assistance_id`, `fund_source_id`, `payee_id`, `barangay_id`, `assistance_amount` `decimal(12,2)`, `status`, `approved_at`, `intake_type`, `intake_source`, material assistance, psychosocial support, referral, disability, `sub_category` / `intake_record` / `details` (JSON), `processed_by` and `reviewed_by` (restrict FKs to users), soft deletes.
- `intake_status_histories`: from status, to status, `changed_by`, remark.
- Lookups: `assistances`, `payees`, `fund_sources` (title and code unique, **no budget columns**), `municipalities`, `barangays`, `settings`. Soft-delete lookups that can be deactivated.

**Tests.** Migrations run up and down on SQLite and MySQL 8; amounts are decimal; the earnings column is `beneficiary_earnings`.
**Done when:** migrations are reversible, FKs and unique indexes are in place, and there are no budget columns.

## `p2-seed`

**Goal.** Seed municipalities and barangays (PSGC), assistances with text templates, and only settings keys already agreed. Do not invent keys. A later known need (name TBD) is the governor's name for OBR/certificates (`p4-printouts`).
**Tests.** Seeders run in tests; a fresh database has those lookup rows.
**Done when:** a migrated database can be seeded and lookups are usable by `p3-lookups`.

## `p2-status-service`

**Goal.** `IntakeStatusService` with per-transition permissions and history rows. HTTP verbs land in `p3-intake-list`.
**Rules.** Only these transitions: Draft → For review (`intakes.submit`); For review → Approved (`intakes.approve`, sets `approved_at`); Approved → Released (`intakes.release`); For review → Returned and Approved → Returned (`intakes.return`, remark required). Released is **final** and cannot be Returned — a correction after release is a **separate audited step**, not a status change. Only a Draft can be deleted (`intakes.delete`), even by a Super Admin; otherwise **403**. Invalid transitions are rejected even when the caller has the permission. Each valid change writes exactly one history row.
**Audit.** `intake.submitted`, `intake.approved`, `intake.returned`, `intake.released`, `intake.deleted`, plus a distinct action for a post-release correction. All with `actor_id`.
**Tests.** Allowed and denied case per transition; return without remark fails; Draft-only delete; Released cannot be returned. Turn `tests/Feature/Intakes/IntakeStatusTransitionTest.php` live.
**Done when:** the service enforces the table above, writes one history row and one audit row per change, and those tests pass.

## `p2-control-number`

**Goal.** Unique control numbers, one series per intake type, assigned inside a lock on submit (not on first draft save). **Default if approved:** `MED-2026-00001` (prefix + year + sequence) as one config value. Unique index already on `intakes.control_number`.
**Tests.** Uniqueness under concurrency; recommended prefix-year-sequence pattern until Elmer signs off.
**Done when:** concurrent submits never collide, the unique index holds, and the format is one config value.

## `p2-fund-totals`

**Goal.** Yearly accumulated totals per fund source, as a query/service (no new table, no budget columns). **Default if approved:** sum `assistance_amount` of **Approved** and **Released** intakes by the year of `approved_at`. Draft and Returned never count. Counted statuses are one config value.
**Tests.** Totals match a hand-computed sample; Draft/Returned excluded; year follows `approved_at`.
**Done when:** the query matches the sample, the status set is configurable, and no budget column exists.

## `p2-assessment-text`

**Goal.** Assessment text service matching the old AMS wording, with `$gender`, `$relationship`, and `$bill` tokens. No routes; used by the wizard and later printouts. Compare to `docs/qa/PARITY_REFERENCE.md`.
**Tests.** Tokens expand correctly for sample intakes.
**Done when:** generated text matches the old AMS wording for the documented tokens.

## `p3-lookups`

**Goal.** Server side for Fund Sources, Payees, Assistances, Municipalities (barangays + PSGC fetch), and Settings. Each has a Form Request and a policy. Confirm Wayfinder names with Front end.
**Routes.** `GET|POST /fund-sources` (`fund-sources.index|store`), `PUT /fund-sources/{fund_source}` (`fund-sources.update`) — `fund_sources.view` / `fund_sources.manage`. Index props include read-only yearly totals from `p2-fund-totals`. Same pattern for `/assistances` and `/payees` with `assistances.*` and `payees.*`. `/municipalities` plus nested barangay store/update; `municipalities.manage` also covers barangays and PSGC fetch. `GET|PUT /admin/settings` (`settings.show|update`, `settings.manage`) — not the account pages in `routes/settings.php`. Persist only keys that already exist.
**Validation.** Unique fund-source title/code. Deactivate lookups in use rather than hard-delete.
**Audit.** `{module}.created|updated|deactivated` with `actor_id`.
**Tests.** View-only users 403 on mutate; unique code conflict; fund-source totals match `p2-fund-totals`; settings cannot invent keys.
**Done when:** each lookup is policy-guarded, Fund Sources totals are read-only and budget-free, and PSGC fetch is permissioned.

## `p3-intake-wizard`

**Goal.** Server side for the 6-step form (Client, Beneficiary, Family, Sector & Assistance, Intake info, Review): Save as Draft and Submit.
**Routes.** `GET /intakes/create` (`intakes.create`, `intakes.create`); `POST /intakes` (`intakes.store`, `intakes.create`); `GET /intakes/{intake}/edit` (`intakes.edit`, `intakes.edit`); `PUT /intakes/{intake}` (`intakes.update`, `intakes.edit`).
**Validation.** Per-field Form Request errors. Barangay must belong to the chosen municipality. Family members are a row list. Amounts `decimal(12,2)`. Contact and birthdate encrypted at rest. Request and column name is `beneficiary_earnings`. Submit runs `IntakeStatusService` and assigns the control number; Save as Draft does not.
**Audit.** `intake.created` / `intake.updated` on save; `intake.submitted` on submit.
**Tests.** Draft vs submit; control number only after submit; municipality/barangay mismatch fails; encrypted fields stored encrypted; old-AMS fields in `PARITY_REFERENCE.md` persist; unauthorized create/edit → 403.
**Done when:** store/update capture the old AMS fields, submit assigns a unique control number and moves to For review, and policies hold.

## `p3-intake-list`

**Goal.** Server side for the list, status actions, history, export, and print hooks.
**Routes.** `GET /intakes` (`intakes.index`, `intakes.view`) — paginated; at least a status filter (plus search and the filter set agreed with Front end). Props: rows (control number, client, amount, type, status) and `filters`. `GET /intakes/{intake}` (`intakes.show`, `intakes.view`) — detail + history (user and remark). `POST /intakes/{intake}/submit|approve|return|release` — route names `intakes.submit|approve|return|release`, same permission keys; return remark required. `DELETE /intakes/{intake}` (`intakes.destroy`, `intakes.delete`) — Draft only, else 403. Export uses `intakes.export` (not `reports.print`). Print/PDF hooks use `reports.print` and must not edit Blade views (see `p4-printouts`).
**Rules / audit.** Same transition table and audit actions as `p2-status-service`. Released is final.
**Tests.** List filters; each action allowed/denied; remark required; Released cannot be returned; export vs print permissions. Turn matching intake todos live.
**Done when:** list and actions are policy-guarded, history is complete, export is separate from print, and illegal transitions are rejected.

## `p3-dashboard`

**Goal.** Props on the existing dashboard route (`dashboard.view`). KPIs (total amount, intake count, average amount), amount series over time, totals by type and by municipality, fund-source yearly bars with a year picker. All money figures use `p2-fund-totals`. No budget or percent-used fields. Read-only, no audit.
**Tests.** Sums match a hand-computed / QA sample; missing `dashboard.view` → 403; Draft/Returned do not inflate totals.
**Done when:** dashboard props are permissioned, follow the fund-total rule, and contain no budget fields.

## `pq-schema`

**Goal.** Queue migrations. The database is the source of truth. No routes or audit in this PR.
**Tables.** `queue_services`: name, unique prefix, color, priority flag, display order, active/soft deletes. `counters`: name, active/soft deletes. `counter_service` pivot (services a counter serves). `queue_tickets`: `queue_service_id`, business date, sequence, public number (e.g. `MED-014`), status, priority flag, counter id when called; unique (`queue_service_id`, date, sequence). `queue_ticket_events`: ticket, action, actor, metadata. `queue_devices`: type (kiosk|TV), hashed token, revoked flag, `last_seen`, reported media hash, soft deletes. `queue_media`: YouTube links, loop, shuffle, backup file, SHA-256 of the current backup, announcements.
**Tests.** Up/down migrations; ticket unique key; no personal-data columns on tickets or devices.
**Done when:** schema is reversible and tickets are uniquely numbered per service per day.

## `pq-services`

**Goal.** Ticket issue and counter actions. **Default if approved:** seniors, PWDs, and pregnant clients are called first within each service (one config value). Confirm route names with Front end.
**Routes.** Staff session. Every mutation takes an idempotency key (`request_id`) kept in Redis for about one minute, then rechecks state (stale tab is refused). Issue ticket: `POST`, `queue.issue`. Call next on a counter: `POST`, `queue.serve` — oldest Waiting ticket across that counter's services, **priority first**, with a **database row lock**. Two counters at the same moment never get the same ticket; Redis restart must not weaken the lock. Recall, skip, transfer, complete on a ticket, and pause on a counter: `POST`, `queue.serve`. Transfer needs a valid target. Pause uses `queue.serve` (no new permission).
**Audit.** `queue.ticket_issued`, `queue.called`, `queue.recalled`, `queue.skipped`, `queue.transferred`, `queue.completed`, `queue.paused`, all with `actor_id` (device id for kiosk-issued tickets).
**Tests.** Turn `tests/Feature/Queue/QueueConcurrencyTest.php` live: no duplicate numbers under parallel issue; two counters cannot call the same ticket (holds if Redis is down); the same one-minute key returns the same result; a stale tab cannot move an already-changed ticket; priority order follows the default.
**Done when:** concurrency, idempotency, state recheck, priority, and audit tests pass.

## `pq-devices`

**Goal.** Kiosk/TV device tokens: hashed, revocable, rate limited, plus a health check.
**Routes.** Staff register/revoke: `devices.manage`. Health check: device token (not a user login); updates `last_seen` and the reported backup-video hash. Store only the token hash; revoked tokens fail; rate-limit issue and use.
**Audit.** `device.registered`, `device.revoked` with staff `actor_id`. Health checks are not audit events.
**Tests.** Valid token works; revoked/unknown fails; rate limit trips; hash and `last_seen` persist; no PII in device payloads.
**Done when:** tokens are hashed and revocable, health updates the reported hash, and rate limits are tested.

## `pq-broadcast`

**Goal.** Laravel Reverb events after each queue action. DB is the source of truth. Private per-counter channel, plus per-staff and TV channels; authorise so a client cannot subscribe to another counter. TV polling fallback returns the same now-serving state. No new audit beyond `pq-services`.
**Tests.** Call next reaches only the right channel; unauthorised subscribe is denied; polling matches the last event and contains no PII.
**Done when:** events fire after each action, channel auth holds, and TV can poll the same state.

## `pq-admin`

**Goal.** Server side for services, counters, and devices. Pages are Front end's.
**Routes.** Index/store/update/deactivate for `/queue/services` (`queue_services.manage`) and `/queue/counters` (`counters.manage`); staff device management (`devices.manage`). Unique service prefix; reorder persisted; a counter's services are an explicit list. Adding or deactivating a service must show on the kiosk with no code change.
**Audit.** `queue_service.*`, `counter.*`, plus device audits from `pq-devices`.
**Tests.** Allow/deny; unique prefix; deactivated service disappears from the kiosk payload.
**Done when:** admin routes are policy-guarded and the kiosk list follows the database.

## `pq-kiosk`

**Goal.** Public kiosk API: device-token auth, no user login, no PII. Service list + issue (same numbering and lock as `pq-services`). Return buttons, optional priority flags, and the public ticket number only.
**Audit.** `queue.ticket_issued` with `actor_id` = device id.
**Tests.** No PII in the payload; revoked token fails; numbers stay unique.
**Done when:** a kiosk token can list services and issue a unique daily number, with an audit row and no personal data.

## `pq-tv`

**Goal.** TV display payload: device-token auth, no PII. Now serving, next numbers, counter names, announcements, media pointers, plus the polling fallback from `pq-broadcast`.
**Tests.** No PII; polling matches last broadcast; bad token fails.
**Done when:** TV can load and poll a PII-free now-serving payload.

## `pq-tv-media`

**Goal.** YouTube links, loop/shuffle, backup upload (SHA-256 stored on `queue_media`), announcements, and per-TV sync status.
**Routes.** Staff media/announcements: `queue_media.manage`. Per-TV sync list may use `devices.manage`. Status is computed: **Synced** when the device's reported hash matches current `queue_media` SHA-256; **Syncing** only if progress is exposed; otherwise **Not synced yet**. A new upload sets every TV to Not synced until it reports the new hash. Playlist URLs must be YouTube.
**Audit.** `queue_media.updated`, `queue_media.backup_uploaded`, announcement create/update, with `actor_id`.
**Tests.** New upload invalidates previous sync; a matching health hash becomes Synced; still no PII on TV/kiosk.
**Done when:** media settings persist, hashes drive sync status, and announcements are permissioned.

## `pq-counter`

**Goal.** GET props for the Counter screen. Open with `queue.view` or `queue.serve` or `queue.issue`. Props: current ticket, waiting list, recent, paused flag, available counters. Mutations stay on `pq-services` (`queue.serve`; hand-issue `queue.issue`). Start intake is `intakes.create` and must not add PII onto queue tickets. Audit via `pq-services` only.
**Tests.** Props scoped to the counter; missing permission → 403; waiting order is priority then age.
**Done when:** the counter payload is permissioned and uses the same action endpoints and channel as `pq-services` / `pq-broadcast`.

## `pq-widget`

**Goal.** Server support for the floating widget. **No new mutation routes** — reuse `pq-services` (`queue.serve`) and the private per-counter channel from `pq-broadcast`.
**Tests.** Widget calls are authorised like the counter; idempotency and stale-tab rules still hold from two clients.
**Done when:** the widget can use the existing endpoints and channel with no extra privileges.

## `pq-reports`

**Goal.** Wait and serve time aggregates per service, counter, and day. Authenticated routes under `queue.view` (do not invent a new permission). Aggregates only — no client names. Read path is not audited.
**Tests.** Aggregates match sample events; 403 without permission; no PII.
**Done when:** those reports can be queried by service, counter, and day, and are permissioned.

## `p4-printouts`

**Goal.** Rebuild the six printouts as Blade + spatie/laravel-pdf: intake, guarantee, certificate, cash, OBR, composite. **Default if approved:** fix rather than copy old bugs — governor's name from a setting; barangay from the client's address. 8.5×13 in, portrait, zero margins. Compare field-by-field to `docs/qa/PARITY_REFERENCE.md`. This is the only to-do that writes the new PDF/print Blade views; still never edit the old AMS.
**Routes.** Logged-in print/report routes, `reports.print` (`reports.view` to list if a list page exists). The six old unauthenticated report routes must not return in v2.
**Audit.** Optional `report.printed` with `actor_id` and intake id; do not log document contents.
**Tests.** Allow/deny for `reports.print`; unauthenticated access fails; parity field checks.
**Done when:** all six render on the specified paper, match the parity fields (or the approved fixes), and are permissioned.

## `p5-import`

**Goal.** Optional one-way import of old AMS history. **Default if approved:** start clean; do not build this until Elmer asks. If built later: one-way, tests use fakes only, never point CI at real dumps, never write into the old AMS.
**Done when:** Elmer has confirmed it is skipped, or a one-way import has tests, a runbook, and acceptance.

---

## Left to other roles (not detailed here)

- Front end: `p1-filters-frontend`, `p1-datatable`, `p1-mockup-updates`, and the page/UI work inside the shared to-dos above.
- QA: `p6-tests` (wrap-up that all 186 todos are live). Every backend PR still turns its own matching todos live.
- DevOps: `ops-staging`, `ops-branch-protection`, `ops-devices`, `p7-release`.

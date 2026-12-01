# ams_v2 Permission Matrix

Permissions use the `{module}.{action}` name format and are stored and checked through `spatie/laravel-permission`. **Every protected route must authorize a permission name, never a role name.** A Super Admin is a seeded role that is granted all permissions (or is checked only as a last-resort bypass inside a dedicated gate); ordinary application code must still be testable by attaching a single permission to a role-less user.

This matrix matches **Backend’s final seeder permission list**. No other permission names are in scope. The machine-readable copy used by tests is `tests/Support/PermissionMap.php`. When a permission is added to the seeder, it must be added there (and a route mapping provided) so `PermissionMatrixTest` fails until an allow/deny pair exists.

Removed from the earlier draft (do not use them): `users.manage`, `roles.manage`, `queue.call`, `queue.manage`.

Route names in the map are the intended v2 names. Update the map when Backend publishes the real routes; do not skip the test.

**Kiosk and TV use device tokens, not user permissions.** Device-facing endpoints are not in this matrix. Staff pages that configure those devices use `devices.manage`, `queue_media.manage`, `queue_services.manage`, and `counters.manage`.

---

## 1. Seeded permissions (complete list)

### Dashboard

| Permission       | Intended use              |
| ---------------- | ------------------------- |
| `dashboard.view` | Open the staff dashboard. |

### Users

Users are **deactivated, never deleted**. `users.delete` means deactivate (the row remains). A hard delete is rejected. `processed_by` and `reviewed_by` are **RESTRICT** foreign keys.

| Permission     | Intended use                                                                        |
| -------------- | ----------------------------------------------------------------------------------- |
| `users.view`   | List and open user records.                                                         |
| `users.create` | Create a user and assign roles.                                                     |
| `users.edit`   | Update a user and their roles. Cannot demote the last Super Admin.                  |
| `users.delete` | Deactivate a user. Cannot deactivate the last Super Admin. Does not remove the row. |

### Roles

| Permission     | Intended use                                                                 |
| -------------- | ---------------------------------------------------------------------------- |
| `roles.view`   | List and open roles.                                                         |
| `roles.create` | Create a role and its permission set.                                        |
| `roles.edit`   | Update a role and its permissions. Cannot strip the seeded Super Admin role. |
| `roles.delete` | Delete a non-protected role. Cannot delete the seeded Super Admin role.      |

### Intakes

| Permission        | Intended use                                                                                                                                                              |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `intakes.view`    | List and open intakes (including read-only detail).                                                                                                                       |
| `intakes.create`  | Start and save a Draft intake (wizard).                                                                                                                                   |
| `intakes.edit`    | Change a Draft (and any other editable state Backend defines).                                                                                                            |
| `intakes.delete`  | Delete an intake. **Business rule:** only **Draft** intakes can be deleted, even if the user has this permission.                                                         |
| `intakes.submit`  | Draft → For review.                                                                                                                                                       |
| `intakes.approve` | For review → Approved.                                                                                                                                                    |
| `intakes.return`  | Send an intake back (to Draft or a Returned status, as implemented). **Business rule:** a **remark is required**.                                                         |
| `intakes.release` | Approved → Released.                                                                                                                                                      |
| `intakes.export`  | Bulk export of intakes. **Separate from `intakes.view`** because an export holds personal data in bulk (Philippine Data Privacy Act). `intakes.view` alone is not enough. |

Money fields on an intake (`assistance_amount`, `beneficiary_earnings`, and other amounts) are `decimal(12,2)`. The earnings column is `beneficiary_earnings`.

### Reference data

| Permission              | Intended use                                                                    |
| ----------------------- | ------------------------------------------------------------------------------- |
| `fund_sources.view`     | List and open fund sources.                                                     |
| `fund_sources.manage`   | Create, update, or retire fund sources.                                         |
| `assistances.view`      | List and open assistance types.                                                 |
| `assistances.manage`    | Create, update, or retire assistance types.                                     |
| `payees.view`           | List and open payees.                                                           |
| `payees.manage`         | Create, update, or retire payees.                                               |
| `municipalities.view`   | List and open municipalities and their barangays.                               |
| `municipalities.manage` | Create or update municipalities **and barangays** (one permission covers both). |

### Reports

| Permission      | Intended use                                                                                                                                                                                                    |
| --------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `reports.view`  | Open or preview a printed report for a record the user may view.                                                                                                                                                |
| `reports.print` | Generate or download intake, guarantee, certificate, cash, OBR, and composite documents. The intake list **Generate PDF** action uses this permission (not `intakes.view` alone, and not `reports.view` alone). |

**Every report route requires a login plus `reports.view` or `reports.print`** (whichever the route is mapped to). The old app exposes six report URLs with **no authentication** (`/intake`, `/guarantee`, `/certificate`, `/cash`, `/obr`, `/composite` in `/workspace/ams/AMS/routes/web.php`). v2 must not repeat that. Explicit guest and no-permission deny cases cover those six paths, whether they remain as aliases or are removed (they must not return another client’s document).

### Queue (staff UI)

| Permission              | Intended use                                                                                                                                                                                                                 |
| ----------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `queue.view`            | See queue boards and the floating queue widget (staff UI).                                                                                                                                                                   |
| `queue.serve`           | Counter actions: **call next, recall, skip, complete, transfer, and pause the counter**. Subject to the per-ticket database lock, idempotency keys, and stale-state checks.                                                  |
| `queue.issue`           | Staff issuing a ticket **by hand** (not the kiosk). Kiosks use a device token.                                                                                                                                               |
| `queue_services.manage` | Maintain queue services and lane configuration.                                                                                                                                                                              |
| `counters.manage`       | Maintain counter records and assignments.                                                                                                                                                                                    |
| `devices.manage`        | TV / kiosk device records, health, and the TV display settings page (backup-video sync: Synced, Syncing, Not synced yet).                                                                                                    |
| `queue_media.manage`    | Upload and replace the TV playlist and the backup video, **and the Announcements tab on TV settings**. A new backup-video upload stores a SHA-256 hash and resets every TV to Not synced until the device reports that hash. |

### Settings and audit

| Permission        | Intended use                                                                                                                          |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| `settings.manage` | Application settings, including the OBR governor name and title (Planner’s proposed fix, pending Elmer’s ok).                         |
| `audit.view`      | Read the audit log. Role, permission, and user-role changes must still be written to the log even if the actor lacks this permission. |

---

## 2. Rules that must be tested

1. **Permission, not role name.** Every route in the map is asserted twice: once as a user whose only grant is the required permission (allowed), and once as an authenticated user who lacks it (403). A test user must not be assigned a role named “Admin” or “Super Admin” to pass an allow case, except for the dedicated Super Admin protection tests.
2. **Generated allow + deny.** `PermissionMatrixTest` iterates `PermissionMap.php`. A new permission with no route mapping fails. A mapped route without an allow and a deny case fails. Do not hand-write one-off copies that can drift, except the explicit deny cases for the six legacy report paths.
3. **User with no role gets 403** on every protected route in the map (and must not see privileged Inertia props). `dashboard.view` is required to open the dashboard.
4. **Seeded Super Admin role cannot be deleted or stripped** of its permissions (`roles.delete` / `roles.edit` are not enough).
5. **The last Super Admin user cannot be deactivated or demoted** (`users.delete` / `users.edit` are not enough). Additional Super Admins may be demoted or deactivated only while at least one remains. Users are never hard-deleted.
6. **Every role or permission change is audit-logged** (who, what, before/after or equivalent, timestamp). This includes role CRUD, permission sync, and user-role assignment. Reading the log requires `audit.view`.
7. **Permission edits take effect without a redeploy.** After a grant is removed, the next request is 403. This must also hold on **staging with multiple Octane workers**: `spatie/laravel-permission` must use a **shared cache** (Redis) and `register_octane_reset_listener` so a worker does not keep a stale in-memory copy.
8. **Only Draft intakes can be deleted.** `intakes.delete` on For review, Approved, Released, or Returned is rejected.
9. **Return requires a remark.** `intakes.return` without a remark is a validation error, not a status change.
10. **Status transitions** are only: Draft → For review (`intakes.submit`); For review → Approved (`intakes.approve`); Approved → Released (`intakes.release`); and Return from the states Backend documents, always with a remark (`intakes.return`). All other jumps fail even when the user has every intake permission.
11. **Bulk export requires `intakes.export`.** A user who has only `intakes.view` (or any intake permission other than `intakes.export`) is denied. This is a Data Privacy Act control: exports hold personal data in bulk.
12. **`processed_by` and `reviewed_by` are RESTRICT.** A user who is referenced by an intake cannot be hard-deleted (and v2 does not hard-delete users anyway). Deactivation is allowed except for the last Super Admin.

---

## 3. Allow / deny matrix (expected HTTP result)

Unless noted, “Allow” means 2xx (or a redirect/Inertia location that is not the login or 403 page). “Deny” means **403** for an authenticated user without the permission, and **redirect to login** (or 401 for API/token routes) for a guest.

| Permission                                                                                 | Typical routes (update names to match Backend)                                                          | Has permission                                                         | Authenticated, missing permission                     | Guest | No role |
| ------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------- | ----------------------------------------------------- | ----- | ------- |
| `dashboard.view`                                                                           | `GET /dashboard`                                                                                        | Allow                                                                  | 403                                                   | Login | 403     |
| `users.view`                                                                               | `GET /users`                                                                                            | Allow                                                                  | 403                                                   | Login | 403     |
| `users.create`                                                                             | `GET /users/create`, `POST /users`                                                                      | Allow                                                                  | 403                                                   | Login | 403     |
| `users.edit`                                                                               | `GET /users/{user}/edit`, `PUT /users/{user}`                                                           | Allow, except last Super Admin demotion                                | 403                                                   | Login | 403     |
| `users.delete`                                                                             | `POST /users/{user}/deactivate` (or equivalent)                                                         | Deactivates the row; never hard-deletes. Last Super Admin rejected.    | 403                                                   | Login | 403     |
| `roles.view`                                                                               | `GET /roles`                                                                                            | Allow                                                                  | 403                                                   | Login | 403     |
| `roles.create`                                                                             | `POST /roles`                                                                                           | Allow                                                                  | 403                                                   | Login | 403     |
| `roles.edit`                                                                               | `PUT /roles/{role}`                                                                                     | Allow, except stripping Super Admin                                    | 403                                                   | Login | 403     |
| `roles.delete`                                                                             | `DELETE /roles/{role}`                                                                                  | Allow, except Super Admin role                                         | 403                                                   | Login | 403     |
| `intakes.view`                                                                             | `GET /intakes`, `GET /intakes/{intake}`                                                                 | Allow                                                                  | 403                                                   | Login | 403     |
| `intakes.create`                                                                           | `POST /intakes`, `GET /intakes/create`                                                                  | Allow                                                                  | 403                                                   | Login | 403     |
| `intakes.edit`                                                                             | `GET /intakes/{intake}/edit`, `PUT /intakes/{intake}`                                                   | Allow on an editable Draft                                             | 403                                                   | Login | 403     |
| `intakes.delete`                                                                           | `DELETE /intakes/{intake}`                                                                              | Allow **only if Draft**; otherwise 422/403                             | 403                                                   | Login | 403     |
| `intakes.submit`                                                                           | `POST /intakes/{intake}/submit`                                                                         | Allow from Draft                                                       | 403                                                   | Login | 403     |
| `intakes.approve`                                                                          | `POST /intakes/{intake}/approve`                                                                        | Allow from For review                                                  | 403                                                   | Login | 403     |
| `intakes.return`                                                                           | `POST /intakes/{intake}/return`                                                                         | Allow with remark; 422 without                                         | 403                                                   | Login | 403     |
| `intakes.release`                                                                          | `POST /intakes/{intake}/release`                                                                        | Allow from Approved                                                    | 403                                                   | Login | 403     |
| `intakes.export`                                                                           | `POST /intakes/export` (or agreed export URL)                                                           | Allow                                                                  | 403, including a user who has only `intakes.view`     | Login | 403     |
| `fund_sources.view`                                                                        | `GET /fund-sources`                                                                                     | Allow                                                                  | 403                                                   | Login | 403     |
| `fund_sources.manage`                                                                      | `POST /fund-sources`                                                                                    | Allow                                                                  | 403                                                   | Login | 403     |
| `assistances.view`                                                                         | `GET /assistances`                                                                                      | Allow                                                                  | 403                                                   | Login | 403     |
| `assistances.manage`                                                                       | `POST /assistances`                                                                                     | Allow                                                                  | 403                                                   | Login | 403     |
| `payees.view`                                                                              | `GET /payees`                                                                                           | Allow                                                                  | 403                                                   | Login | 403     |
| `payees.manage`                                                                            | `POST /payees`                                                                                          | Allow                                                                  | 403                                                   | Login | 403     |
| `municipalities.view`                                                                      | `GET /municipalities` (barangays included)                                                              | Allow                                                                  | 403                                                   | Login | 403     |
| `municipalities.manage`                                                                    | `POST /municipalities`, barangay write routes                                                           | Allow                                                                  | 403                                                   | Login | 403     |
| `reports.view`                                                                             | `GET /intakes/{intake}/reports/{type}`                                                                  | Allow                                                                  | 403                                                   | Login | 403     |
| `reports.print`                                                                            | `GET /intakes/{intake}/reports/{type}/print`, intake **Generate PDF**                                   | Allow                                                                  | 403, including `intakes.view` or `reports.view` alone | Login | 403     |
| Legacy report paths `/intake`, `/guarantee`, `/certificate`, `/cash`, `/obr`, `/composite` | Must require login plus `reports.view` or `reports.print`. Must never be public.                        | Allow only with the mapped report permission, if the path still exists | 403                                                   | Login | 403     |
| `queue.view`                                                                               | `GET /queue`                                                                                            | Allow                                                                  | 403                                                   | Login | 403     |
| `queue.serve`                                                                              | `POST /queue/tickets/{ticket}/call` (also recall, skip, complete, transfer, **pause counter**)          | Allow, subject to lock/idempotency/state                               | 403                                                   | Login | 403     |
| `queue.issue`                                                                              | `POST /queue/tickets`                                                                                   | Allow (staff hand-issue)                                               | 403                                                   | Login | 403     |
| `queue_services.manage`                                                                    | `GET/PUT /queue/services`                                                                               | Allow                                                                  | 403                                                   | Login | 403     |
| `counters.manage`                                                                          | `GET/PUT /counters`                                                                                     | Allow                                                                  | 403                                                   | Login | 403     |
| `devices.manage`                                                                           | `GET/PUT /devices`, TV settings sync status                                                             | Allow                                                                  | 403                                                   | Login | 403     |
| `queue_media.manage`                                                                       | `POST /queue-media`, TV settings **Announcements** tab                                                  | Allow                                                                  | 403                                                   | Login | 403     |
| `settings.manage`                                                                          | Gated settings route is not built. `GET /settings` redirects to `/settings/profile` and is not checked. | —                                                                      | —                                                     | Login | —       |
| `audit.view`                                                                               | `GET /audit`                                                                                            | Allow                                                                  | 403                                                   | Login | 403     |

Device endpoints used by the TV and kiosk themselves are not user-permission routes. They need their own device-token tests in Phase 3Q (invalid token rejected; health check can report a file hash).

---

## 4. Super Admin, users, audit, and Octane

| Case                                                                                                                                    | Expected result                                             | Phase                                     |
| --------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------- | ----------------------------------------- |
| Seeded Super Admin role deleted (`roles.delete`)                                                                                        | Rejected; role remains                                      | 0                                         |
| All permissions removed from Super Admin (`roles.edit`)                                                                                 | Rejected; grants remain                                     | 0                                         |
| Last user with Super Admin deactivated (`users.delete`) or demoted (`users.edit`)                                                       | Rejected                                                    | 0                                         |
| Second Super Admin demoted or deactivated while one remains                                                                             | Allowed and audit-logged                                    | 0                                         |
| `users.delete` on a normal user                                                                                                         | User is **deactivated**; the row remains; login is rejected | 0                                         |
| Hard `DELETE` of a user row                                                                                                             | Rejected. `processed_by` / `reviewed_by` are **RESTRICT**   | 0 / 2                                     |
| Role created, updated, or permission set changed                                                                                        | Audit row written                                           | 0                                         |
| User granted or revoked a role                                                                                                          | Audit row written                                           | 0                                         |
| Permission revoked, then a request hits a **different** Octane worker                                                                   | 403, no restart or redeploy                                 | 0 (assert on staging; CI may stay `todo`) |
| User with no roles opens `/dashboard` or any mapped route                                                                               | 403 (`dashboard.view` required for the dashboard)           | 0                                         |
| Guest or a user without `reports.view` / `reports.print` hits `/intake`, `/guarantee`, `/certificate`, `/cash`, `/obr`, or `/composite` | Login redirect (guest) or 403 (authenticated)               | 0 / 3                                     |

---

## 5. Intake status vs permission (Phase 2)

Having the permission is not enough if the status is wrong.

| Action                                   | From status                              | Permission             | Other input    | Expected                                                                                          |
| ---------------------------------------- | ---------------------------------------- | ---------------------- | -------------- | ------------------------------------------------------------------------------------------------- |
| Delete                                   | Draft                                    | `intakes.delete`       | —              | Soft-deleted. **403** for non-Draft even with this permission, including Super Admin.             |
| Delete                                   | For review, Approved, Released, Returned | `intakes.delete`       | —              | **403** (IntakePolicy; Super Admin `Gate::before` does not bypass)                                |
| Submit                                   | Draft                                    | `intakes.submit`       | —              | For review                                                                                        |
| Submit                                   | Returned                                 | `intakes.submit`       | —              | For review (encoder edits then resubmits; Returned is not a dead end)                             |
| Submit                                   | Any other                                | `intakes.submit`       | —              | **422** `InvalidIntakeTransitionException`                                                        |
| Approve                                  | For review                               | `intakes.approve`      | —              | Approved; sets `approved_at` and `reviewed_by`                                                    |
| Approve                                  | Any other                                | `intakes.approve`      | —              | **422**                                                                                           |
| Release                                  | Approved                                 | `intakes.release`      | —              | Released (final)                                                                                  |
| Release                                  | Any other                                | `intakes.release`      | —              | **422**                                                                                           |
| Return                                   | For review, Approved                     | `intakes.return`       | Remark present | Returned. Remark is stored on `intake_status_histories`, not a column on `intakes`.               |
| Return                                   | Released, Draft, Returned                | `intakes.return`       | Remark present | **422**. Released cannot be returned; use the audited post-release correction (not a status change). |
| Return                                   | Any                                      | `intakes.return`       | Empty remark   | Validation error on `remark`; status unchanged                                                    |
| Any illegal jump (e.g. Draft → Released) | —                                        | All intake permissions | —              | **422** even when the caller has every intake permission. Missing permission is **403**.          |
| Edit                                     | Draft, Returned                          | `intakes.edit`         | —              | Allowed (IntakePolicy `update`)                                                                   |
| Edit                                     | For review, Approved, Released           | `intakes.edit`         | —              | Denied                                                                                            |

---

## 6. Maintenance

- Edit `tests/Support/PermissionMap.php` in the same change as a new permission or route. The `permissions` array must match the seeder **exactly** — no extras, no omissions.
- `PermissionMatrixTest` must fail if a permission in the list has no mapping, or if a mapping points at a permission that is not in the list.
- Do not assert on role names such as `processor` or `approver`. Those are old-app user `type` values (`app/Filament/Admin/Resources/Users/Schemas/UserForm.php`) and are not v2 permissions.
- Do not reintroduce `users.manage`, `roles.manage`, `queue.call`, or `queue.manage`.

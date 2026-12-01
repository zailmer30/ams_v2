# AMS v2 — pages

Inertia pages live under `resources/js/pages/` (Laravel 13 React starter kit). Route names below follow Laravel conventions and are **not yet confirmed** — confirm with Backend before locking Wayfinder names. Permissions below are confirmed (Backend seeder).

PNG paths are relative to `/workspace/ams/design/mockups/png/`. Most screenshots were captured with **black** primary buttons (the HTML default in `common.py`). The agreed default for this build is **blue** `#1F64E0`. Use `png/dashboard-blue.png` (and any HTML file with `?accent=blue`) as the reference for primary-button colour. Layout, typography, and status colours still match the listed PNGs.

Shared layout: `AppShell`, unless noted as public / `no-shell`.

Permissions are `{module}.{action}` from Backend’s seeder (see the full table in `COMPONENTS.md`). The backend still enforces them; the shell and action buttons check the same keys with `can()`, which reads only the flat string list `auth.permissions`. `auth.roles` is role names for display only.

**Cross-cutting decisions**

- Intake flow: Draft → (submit) For review → (approve) Approved → (release) Released. From For review, (return) → Returned (remark required), then the encoder can edit and resubmit.
- Yearly fund-source totals: accumulated amount of **Approved + Released** intakes, grouped by **approved year** (dashboard fund-sources card copy: “Approved and released intakes, Jan 1 – Nov 30, 2026”).
- Kiosk and TV never show client names. Those two public pages authenticate with **device tokens**, not user permissions.
- The Roles matrix in the mockup is stale; build and save the matrix from the seeder list (including `intakes.export`, `queue.*`, `queue_services.manage`, `counters.manage`, `devices.manage`, `queue_media.manage`, `settings.manage`, `audit.view`, and `view`/`manage` on records modules).

---

## No access (403)

| | |
|---|---|
| Route name | Unconfirmed — `errors.forbidden`, or Inertia’s error page for HTTP 403 |
| Page path | `resources/js/pages/errors/403.tsx` |
| Permission | None — this is what a signed-in user sees when they lack the target page’s permission. `can()` still uses `auth.permissions` to filter the shell. |
| PNG | **None.** There is no 403 mockup. Follow `EmptyState` (neutral, shield or lock icon) and the staff typography in `theme.css`. Treat the copy and actions below as **unspecified by a mockup**. |

**Layout.** Render inside `AppShell` when the user is authenticated so the sidebar only shows links they can open. Center an `EmptyState` in the main column (no `PageHeader` title beyond the empty state itself).

**Suggested copy.** Title: “No access”. Description: “You don’t have permission to view this page. If you think that’s a mistake, ask an administrator to review your roles.” Primary action: “Go to dashboard” when `can('dashboard.view')`; otherwise a quiet “Sign out”. Optional (if the backend sends it): the missing permission key in muted mono, e.g. `intakes.approve`.

**Props.** `permission?: string` (the key that failed — optional), `message?: string`. Shared `auth.permissions` and `auth.roles` must still be present so the shell can filter the nav and show role names.

---

## Dashboard

| | |
|---|---|
| Route name | `dashboard` (already in the starter kit) |
| Page path | `resources/js/pages/dashboard.tsx` |
| Permission | `dashboard.view` |
| PNG | `dashboard.png` (black primary), `dashboard-blue.png` (**target** primary colour), `dashboard-mobile.png` (390), `dashboard-mobile-drawer.png` (390, drawer open) |

**Layout.** `AppShell` + `PageHeader` title “Dashboard”, subtitle “Good morning, {first name}. Here’s how assistance is moving across Davao del Sur this month.” Actions: date-range button (no extra permission), Export (`reports.print`), **New intake** (`btn-primary`, `intakes.create`). Main padding `px-4 lg:px-8`.

Blocks, in order:

1. Four `StatCard`s: Total assistance amount, Intakes, Avg. amount per intake, Awaiting approval. 2 columns on 390, 4 on `xl`.
2. “Assistance amount approved” area chart (2 cols on `xl`) with range pills 1D / 1W / 1M / 3M / 1Y / ALL, plus “By intake type” donut (Guarantee Letter / Cash Advance / Cheque — colours `--brand`, zinc-800, zinc-300).
3. “Intakes by municipality” (zinc-900 bars), “Fund sources” (year select; **Approved + Released** for that year; bars use `--brand`; total row), “Intakes this week by source” (Walk-in = `--brand`, Referral = zinc-800).
4. “Recent intakes” table (`md+`) / stacked list (mobile), link to the intakes list.

The area-chart title and tooltip in the mockup say “Approved” only. **Assumed**, unless Backend says otherwise: the same Approved + Released / approved-year rule as the fund-sources card. Flag this if the series should be narrower.

**Props (from the mockup data).** `greetingName`, `period`, `kpis[]`, `approvedSeries: { month, year, amount }[]` (Dec 2025–Nov 2026 in the mockup), `byType[]`, `byMunicipality[]`, `fundSources: { year, items: { name, amount, share }[], total }`, `weekBySource[]`, `recentIntakes[]`, `awaitingReviewCount` (also used as the sidebar badge). “View intake type report” requires `reports.view`. “View all municipalities” requires `municipalities.view`. “View all” on recent intakes requires `intakes.view`.

---

## Intakes list

| | |
|---|---|
| Route name | Unconfirmed — `intakes.index` |
| Page path | `resources/js/pages/intakes/index.tsx` |
| Permission | `intakes.view` to open the page. Row/bulk actions: `intakes.edit`, `intakes.submit`, `intakes.approve`, `intakes.return`, `intakes.release`, `intakes.delete`. Header and bulk Export require `intakes.export`. Generate PDFs requires `reports.print` (existing report routes only; do not redesign PDF or print layouts). |
| PNG | `intakes-list.png` (1440; includes loading, empty, error demos and the Return dialog) |

**Layout.** `PageHeader` “General Intakes”, “Every assistance request encoded by the office, newest first.” Actions: Export, **New intake**. One card wraps the `DataTable`.

Status tabs and counts in the mockup: All 1,284; Draft 18; For review 37; Approved 52; Released 1,171; Returned 6. Columns: Control no., Client (avatar initials + name), Beneficiary, Assistance, Amount · Type, Status, Encoded, Actions. `/` focuses search.

The Return dialog is part of this page (not a separate route), shown only with `intakes.return`. Remark is required (max 500); show the empty-remark error as in the PNG. Header “New intake” requires `intakes.create`. Header Export and bulk “Export selected” require `intakes.export` (bulk exports hold personal data). “Generate PDFs” requires `reports.print` and only calls the existing report routes — do not redesign or touch PDF or print layouts.

**Props.** Paginated `intakes` (control number, client, beneficiary, municipality, barangay, assistance, type, amount, status, encoded_at, encoded_by, remark? for Returned). `tabCounts`. `filters` (date, type, municipality, assistance, fund source, encoded by, search, status, sort, page, perPage). `flash`. Filter option lists. Barangay options are covered by the municipalities module (`municipalities.view` / `municipalities.manage`).

Sample control numbers look like `2026-11-1284`. The official format is still an open product question — do not hard-code a format in the UI beyond what the API returns.

---

## Intake wizard (6 steps)

| | |
|---|---|
| Route name | Unconfirmed — `intakes.create` and `intakes.edit` (same page, edit receives an existing draft / returned intake) |
| Page path | `resources/js/pages/intakes/create.tsx` (and `edit.tsx` re-exporting it, or a shared `intakes/wizard.tsx` pointed at by both) |
| Permission | `intakes.create` for new; `intakes.edit` for a Draft or Returned record. Submit needs `intakes.submit`. A For review / Approved / Released intake is read-only unless returned. |
| PNG | `intake-wizard.png` (step 1, Client, with a mobile-number error), `intake-wizard-review.png` (step 6). Widget overlays: `queue-widget-expanded.png`, `queue-widget-cooldown.png` (1440), `queue-widget-mobile.png`, `queue-widget-mobile-sheet.png` (390). |

**Layout.** `AppShell` + breadcrumbs `General Intakes / New intake`. Header: “New intake”, “Control number is assigned when the intake is submitted.”, “Draft saved {time}”, Cancel. `Wizard` with a sticky footer (`data-sticky-footer`). Two-column on `lg` (form + summary sidebar).

**Step 1 — Client** (designed): Personal details (last / first / middle / suffix, birth date + age, sex segmented control, civil status, mobile with `+63`, email), Address (Province locked to Davao del Sur, City / Municipality, Barangay, street), Livelihood (occupation, monthly income), “Who is the assistance for?” (client vs someone else; relationship required if someone else), “Returning client?” search. See `wizard.py` for the exact fields and the mobile error.

**Steps 2–5 — Beneficiary, Family, Sector & Assistance, Intake info:** names and review-step summaries exist (beneficiary personal fields; 4P's sector, disability, assistance, payee, diagnosis, bill, fund source; intake type, reviewer, amount, material assistance). **No full form mockup.** Reuse `FormField`, section cards, and the summary sidebar; field-level layout is still unspecified by a PNG until those screens are drawn.

**Step 6 — Review** (designed): read-only sections with Edit links back to a step, a confirmation checkbox, “Save as draft” + “Submit for review”. After submit the status becomes For review and a control number is assigned (example in the sidebar: `2026-12-0001`).

**Props.** `intake?` (id, status, saved_at, fields…), `lookups` (municipalities, barangays, assistances, fund sources, payees, sectors, intake types, relationships), `reviewer?`, `errors` (Inertia validation). For edit, include any return remark so the encoder can see it. Lookups for municipalities and barangays come from the municipalities module; assistances / payees / fund sources from their `view` (or `manage`) grants when those records are listed.

---

## Roles & Permissions

| | |
|---|---|
| Route name | Unconfirmed — `roles.index` (editing happens on this page, not a separate route in the mockup) |
| Page path | `resources/js/pages/roles/index.tsx` |
| Permission | `roles.view` to open; `roles.create` (New role), `roles.edit` (Save changes), `roles.delete` (Delete, never for Super Admin). The Audit log button requires `audit.view`. |
| PNG | `roles.png` (Social Worker, unsaved changes), `roles-superadmin.png` (locked system role) |

**Layout.** `PageHeader` “Roles & Permissions”, “Decide what each role can see and do. Users get the permissions of every role they hold.” Breadcrumbs `Administration / Roles & Permissions`. Actions: Audit log. Two columns from `lg`: 340px sticky role list (search, “New role”, user counts, Super Admin “System role” chip) + editor (name, description, key, members, Delete, permission matrix).

Build the matrix from the **seeder list**, not from the mockup’s old module set (the mockup still shows `print` on intakes, CRUD on records modules, and no queue / audit / `manage` keys). Columns are the union of seeder actions (`view`, `create`, `edit`, `delete`, `submit`, `approve`, `return`, `release`, `export`, `manage`, `serve`, `issue`, `print`) plus All. Cells that don’t apply to a module are “—”. Workflow action columns are lightly tinted. Filter modules by name or key. “keys follow `module.action`”. A granted counter, e.g. “11 of 32”. Intake flow reminder above the table: Draft → submit → For review → approve → Approved → release → Released, and For review → return → Returned · a remark is required.

Sticky unsaved-changes bar (`data-sticky-footer`): change count, Discard, Save changes, “Changes are logged in the audit trail.” Hidden when clean. Super Admin: all checkboxes checked and disabled, name/description disabled, Delete disabled, lock banner “Super Admin always has all permissions and cannot be edited or deleted.”

**Props.** `roles: { id, key, name, description, user_count, system: boolean }[]`, `selectedRoleId`, `modules: { label, key, actions: string[] }[]` (seeder list), `granted: string[]` for the selected role. Sample role keys in the mockup: `super-admin`, `administrator`, `social-worker`, `encoder`, `reviewer`, `finance`.

---

## Queue kiosk (public)

| | |
|---|---|
| Route name | Unconfirmed — `queue.kiosk` |
| Page path | `resources/js/pages/queue/kiosk.tsx` |
| Permission | None of the user seeder keys. Public device page: authenticate with a **device token**, not `can()`. No AppShell. |
| PNG | `queue-kiosk.png` (landscape choose), `queue-kiosk-portrait.png` (portrait choose), `queue-kiosk-ticket.png` (issued ticket) |

**Layout.** Full-viewport, `overflow-hidden`, `no-shell`. Header 120px: wordmark, office name, language (English / Filipino), clock. Two states: **choose** (priority lane + service grid, 3 columns landscape / 2 portrait) and **ticket** (number, wait, print, countdown). See COMPONENTS.md → Kiosk.

**Props.** `device`, `services[]` (name, prefix, description, colour, waiting, estimate, active, priority_allowed, filipino_name), `issuedTicket?`, `clock`. Do not send client names.

---

## TV display (public)

| | |
|---|---|
| Route name | Unconfirmed — `queue.display` |
| Page path | `resources/js/pages/queue/display.tsx` |
| Permission | None of the user seeder keys. Public device page: authenticate with a **device token**, not `can()`. No AppShell. Root: `data-theme="tv"`. |
| PNG | `queue-display.png` (live + video), `queue-display-calling.png` (banner + muted + pulse), `queue-display-video-offline.png` (local fallback), `queue-display-reconnecting.png` (connection chip) |

**Layout.** See COMPONENTS.md → TV. Designed at 1920×1080. Left: video + three-step “How the queue works”. Right: Now calling, Now serving (one row per counter), Next in line (priority `P`). Footer ticker + Live / Reconnecting chip.

When a number is called: mute the video if that setting is on, show the in-video banner and the right-hand calling card for a few seconds, play chime + voice if enabled (“Now calling MED-015, at Counter 3.”). If YouTube / the internet is down, play the local fallback and show “Playing offline video”. If the server is unreachable, keep the last payload on screen and show “Reconnecting… showing last update {time}”.

**Props (keep updated over a socket or poll — transport is Backend/DevOps).** `nowCalling?: { ticket, counter, priority }`, `serving: { counter, ticket, state: 'Calling' \| 'Serving' }[]`, `next: { ticket, service, priority }[]`, `announcements[]`, `media: { mode: 'youtube' \| 'offline', title, playlistLabel?, progress }`, `connection: { state: 'live' \| 'reconnecting', lastUpdate? }`, `clock`, `settings: { muteDuringCall, chime, voice, voiceLanguage }`. No client names.

---

## Counter

| | |
|---|---|
| Route name | Unconfirmed — `queue.counter` |
| Page path | `resources/js/pages/queue/counter.tsx` |
| Permission | Open the page with `queue.view` or `queue.serve` or `queue.issue`. Call next, Recall, Skip, Complete, Transfer, and Pause counter require `queue.serve`. Issuing a ticket by hand requires `queue.issue` (add that action on this page; it is not on the mockup). “Start intake” requires `intakes.create`. Hide `QueueWidget` on this page. |
| PNG | `queue-counter.png` (1440), `queue-counter-mobile.png` (390) |

**Layout.** `PageHeader` “Counter 3”, “Serving Medical Assistance and Burial Assistance. Only ticket numbers are shown on public screens.” Breadcrumbs `Queuing / Counter`. Actions: counter switcher, Pause counter. Main + 340px aside from `xl`.

Current ticket card: status Serving, open/paused chip, priority, service, huge number, issued / waited / serving-for timer, “Start intake” (opens the wizard linked to the ticket — client details are entered there, not here). Actions: Call next (N), Complete (C), Recall (R), Skip (no-show) (S), Transfer. Copy: “Call next completes {current} and calls the next ticket.” Apply the same 2-second Calling… cooldown as the widget.

Waiting list: “Priority first, then by time issued”, service filter chips, table on `md+` / list on mobile. Wait ≥ 30 minutes is `text-red-700`. Skipped rows show “No-show … · can be recalled” and a Recall button. Transferred rows show a note such as “From Counter 2 · Financial”.

Aside: Served today, Waiting, Avg. wait, Avg. service; Recent at this counter; shortcut legend.

**Props.** `counters[]`, `currentCounter`, `currentTicket?`, `waiting[]`, `recent[]`, `stats`, `paused`.

---

## Queue services

| | |
|---|---|
| Route name | Unconfirmed — `queue.services` |
| Page path | `resources/js/pages/queue/services.tsx` |
| Permission | Open if the user has any of `queue_services.manage`, `counters.manage`, `queue_media.manage`, or `devices.manage`. Services tab and its actions (New / Save / Deactivate / reorder / toggles, Preview kiosk): `queue_services.manage`. Counters tab: `counters.manage` (label exists in the mockup; **no screen designed** — do not invent the UI). Announcements tab: `queue_media.manage`. TV display tab is documented below. |
| PNG | `queue-services.png` (list + Financial Assistance editor with a prefix error) |

**Layout.** `PageHeader` “Queue services”, “Services clients can pick at the kiosk. The order here is the order on the kiosk.” Actions: Preview kiosk, New service (disabled while the editor is dirty, with that reason as a title). Tabs: Services (count), Counters (count), Announcements, TV display. Banner: “Numbers reset to 001 for each service at 12:00 AM daily.” Drag to reorder.

Columns: order handle, service (colour tile, name, waiting now), prefix, counters, Priority toggle, Active toggle, Edit. Inactive “Calamity Relief” (CAL) is shown dimmed, “hidden on kiosk”.

Edit drawer (Financial Assistance in the PNG): name, prefix (unique, 2–4 letters; error “MED is already used…”), Filipino name, kiosk description (60 char), colour, counters, avg. service time (kiosk estimates), optional daily ticket limit, Allow priority lane, Active, Deactivate / Cancel / Save. “Numbers restart at 001 every day at 12:00 AM. Today’s FIN tickets keep their numbers if you change the prefix.”

Priority-lane help text in the drawer: “Senior citizens, PWD and pregnant clients go first.” Who is eligible is still an open product question; the UI already assumes these three groups.

**Props.** `services[]`, `counters[]`, `editingService?`, `errors`.

---

## TV display settings

| | |
|---|---|
| Route name | Unconfirmed — `queue.display-settings`, or `queue.services` with a `tab=display` query (the mockup is the same HTML file, `?tab=display`) |
| Page path | `resources/js/pages/queue/display-settings.tsx` (or the services page switching tabs). Prefer a real page or a tab the URL can deep-link. |
| Permission | `queue_media.manage` for the TV display settings tab (playlist, fallback video, loop/shuffle, call sounds, Save, Test on TV, Open TV view). `devices.manage` for the per-TV health and sync list. A user with only one of those should still open the tab and see the section they can use. |
| PNG | `queue-display-settings.png` |

**Layout.** Same shell and tab bar as Queue services. Header becomes “TV display” / “What the waiting-area TVs play between calls, and how calls sound.” Actions: Open TV view, Save changes. Banner: “Changes go to the TVs live. No reload needed on the TVs.” plus each TV’s online/offline chip (Lobby / Waiting area / Training room in the mockup).

Sections:

1. **YouTube videos and playlists** — ordered list (drag), type chip (playlist / video), “Now playing”, paste + Add. Error if the URL is not YouTube (the mockup uses a Vimeo link). Loop (on) and Shuffle (off) toggles.
2. **Offline fallback video** — current file (`pswo-welcome-loop.mp4`, 184 MB, 4:32, uploaded date, “downloaded to each TV for offline play”), Replace, “MP4, up to 500 MB.” **Copy on each TV:** Synced {time} (green), Syncing {n}% with a progress bar (amber), Not synced yet (zinc). A new upload returns every TV to Not synced until it reports the new hash (Backend). If a TV missed its health check, show it offline as well (Training room in the mockup: “Offline since 8:15 AM” + Not synced yet).
3. **Sound during calls** — Mute video during calls, Chime, Voice announcement + language (English / Filipino / English, then Filipino). Sample line and “Test on {TV}”.

**Sample data note:** “Training room TV” was invented to show the offline / not-synced state and can be removed if that device does not exist.

**Props.** `playlist[]`, `loop`, `shuffle`, `fallbackVideo?`, `devices: { id, name, online, lastSeenAt, sync: 'synced' \| 'syncing' \| 'not_synced', lastSyncedAt?, progress? }[]`, `sound: { muteDuringCall, chime, voice, language }`.

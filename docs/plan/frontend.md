# AMS v2 — Front-end section (Cursor plan IDs)

Front end only. Merge into Planner’s plan (`.cursor/plans/ams_v2_build.plan.md`). Headings use Planner’s exact to-do IDs. Two proposed new IDs are flagged below.

**Repo:** https://github.com/zailmer30/ams_v2 (`main`). **Stack (confirmed on main):** Laravel 13, Inertia 3, React 19, TypeScript 7, Tailwind 4, shadcn/ui, Spatie permissions, Pest. Design kit: `docs/design/frontend-kit/`. Mockups: `docs/design/mockups/png/` (colour reference `dashboard-blue.png`, accent `#1F64E0` / hover `#1A55C0`). Sidebar 240px from 1024px; drawer below. Check 390 / 768 / 1440.

**Already on main:** app shell, `can()` / `useCan()` (`resources/js/lib/can.ts` — reads only `auth.permissions`), `DataTable`, `StatusBadge`, `FormField`, `PageHeader`, `EmptyState`, 403 page, restyled Roles / Users / Audit (#18), CI green. Dashboard is still the starter-kit placeholder. Users only echoes `filters.search`. Audit still filters the loaded page in the browser.

**Every PR:** branch off latest `main`, one ID per PR, keep it small. Types, lint, build, and Pest green. Screenshots at 390 and 1440. `useCan()` gates every action; the server still enforces the same keys. No page-level horizontal overflow. **Never edit** `resources/views/pdf/*`, `resources/views/report/*`, or any print Blade (`p4-printouts` is Backend only). Do not change server behaviour from a front-end PR. Secrets: follow `.cursor/rules/ams-v2.mdc` (never commit or paste `.env` or keys).

Wayfinder names below follow `resources/js/lib/navigation.ts`; confirm with Backend before locking.

---

## p1-filters-frontend

**Goal.** Wire Users and Audit filter controls and Rows per page to Backend’s query params and the echoed `filters` prop. Do not start until `p1-filters-backend` is on `main`.

**Files:** `resources/js/pages/users/index.tsx`, `resources/js/pages/audit/index.tsx`. Optionally align page-size options in `resources/js/components/data-table.tsx` (see `p1-datatable`).

**Reuse:** `DataTable`, `PageHeader`, `useSlashFocus`, `useCan`, `paginatorMeta`, `formatManilaDateTime`.

**Permissions:** open with `users.view` / `audit.view`. Existing row actions unchanged (`users.create`, `users.edit`, `users.delete`).

**Backend:** `p1-filters-backend`. `GET /users` (`users.index`): `search`, `role`, `status` (`active` | `deactivated`), `per_page` (10/15/25/50/100, default 15), `page`; `filters` echoes applied values; a `roles` (or equivalent) list for the Role dropdown. `GET /audit` (`audit.index`): `search`, `action`, `actor`, `subject_type`, `from`, `to` (Manila dates; `to` includes the whole day), `per_page` (default 25), `page`; `filters` echoes applied filters; `actions` and `actors` fill the dropdowns. Unknown filter values return an empty list, not an error.

**Done when:** Controls initialize from `filters`, survive a refresh, and every change including Rows per page visits the index with those query params (`preserveState`, `preserveScroll`); Audit no longer filters only the current page; empty unknown-filter results show the empty state; Standard AC above hold.

---

## p1-datatable

**Goal.** One reusable server-side `DataTable` (search, sort, filters, pagination via Inertia partial reloads) used on Users and Audit first, then every later list. A `DataTable` already exists on `main` (`resources/js/components/data-table.tsx`) with page sizes 12 / 25 / 50 — align it, do not rebuild from scratch.

**Files:** `resources/js/components/data-table.tsx`; adopt it on Users, Audit, and later list pages.

**Reuse:** existing `DataTable`, `EmptyState`, `useServerLoading`, `paginatorMeta`, `useCan` (draft-only delete).

**Permissions:** none new. Delete in the shared table stays behind the caller’s key (default `intakes.delete`, drafts only).

**Backend:** depends on `p1-filters-frontend` (and `p1-filters-backend` for Users/Audit). Lists must accept `per_page` 10/15/25/50/100 and echo `filters`.

**Done when:** Allowed page sizes are 10 / 15 / 25 / 50 / 100; Users (default 15) and Audit (default 25) pass `onPerPageChange`; sort, filter, and page changes use Inertia (partial reload where the API supports it); later list screens reuse this component; Standard AC hold.

---

## p3-lookups

**Goal.** List and manage Fund Sources (read-only yearly accumulated totals, **no budget**), Payees, Assistances, Municipalities with barangays (and a Fetch from PSGC control if Backend provides it), and app **Settings** at `/admin/settings`. No dedicated mockups — follow Users typography and the gray + `#1F64E0` rules. Flip `available: true` in `lib/navigation.ts` as each page ships. Split the PR if the diff is large.

**Files:** `resources/js/pages/fund-sources/index.tsx` (plus form/edit as needed), `assistances/…`, `payees/…`, `municipalities/…` (barangays nested or a child panel), `pages/admin/settings.tsx` (or `pages/settings/application.tsx` routed at `/admin/settings`). Settings is not the existing account pages in `routes/settings.php`.

**Reuse:** `DataTable`, `FormField`, `PageHeader`, `EmptyState`, `StatusBadge`, `useCan`.

**Permissions:** open lookups with `fund_sources.view`, `payees.view`, `assistances.view`, `municipalities.view`; mutate with the matching `*.manage` (`municipalities.manage` also covers barangays). Settings page and save: `settings.manage`.

**Backend:** `p2-seed`, `p2-fund-totals`, and the lookup / settings Inertia routes (not on `main` yet). Confirm names. Props: paginated rows, `filters`, fund-source `{ year, items[], total }`. Do not invent Settings keys — consume Backend’s prop shape.

**Done when:** View-only users can open each list and cannot mutate; Fund Sources shows yearly accumulated totals only (no budget or percent used); Settings at `/admin/settings` saves Backend’s keys; nav “Soon” tags come off for shipped pages; Standard AC hold.

---

## p3-intake-wizard

**Goal.** 6-step General Intake wizard: Client, Beneficiary, Family members, Sector & Assistance / Assistance, Fund source / Intake info, Review. Save as Draft and Submit. Display control numbers only as the API returns them (suggested `MED-2026-00001`, pending Elmer).

**Files:** `resources/js/pages/intakes/wizard.tsx` (create/edit), `resources/js/components/wizard.tsx`. Mockups: `intake-wizard.png` (step 1, +63 mobile error), `intake-wizard-review.png` (step 6). Steps 2–5 have no PNG — reuse `FormField` and section cards; note any invented fields in the PR.

**Reuse:** `FormField`, `PageHeader`, `Wizard` (new), `EmptyState`, `useCan`, Inertia `useForm`.

**Permissions:** new intake `intakes.create`; edit Draft or Returned `intakes.edit`; Submit `intakes.submit`. For review / Approved / Released are not edited here.

**Backend:** `p3-lookups`, `p2-status-service`, `p2-control-number`. Expected `intakes.create` / `store` / `edit` / `update` plus submit. Props: `intake?`, `lookups` (municipalities, barangays, assistances, fund sources, payees, sectors, types, relationships), `errors`, return remark on Returned records. Barangay options depend on the chosen municipality. Control number appears only after submit.

**Done when:** All six steps persist, Laravel errors show per field, the footer is sticky (`data-sticky-footer`), 390 collapses the stepper to “Step N of 6”, Cancel returns to the list, and Standard AC hold.

---

## p3-intake-list

**Goal.** Intakes list with status filters and pills, a detail page, and workflow actions. Statuses: Draft, For review, Approved, Released, Returned. **Backend rule:** only **For review** and **Approved** can move to Returned (remark required); **Released is final** and never shows Return. Only Drafts can be deleted.

**Files:** `resources/js/pages/intakes/index.tsx`, `resources/js/pages/intakes/show.tsx`, Return-intake `Dialog`. Mockup: `intakes-list.png` (tabs, chips, bulk bar, pagination, loading/empty/error, Return dialog). Set nav `available: true`.

**Reuse:** `DataTable` (delete drafts only), `StatusBadge`, `PageHeader`, `EmptyState`, `FormField`, `useCan`, `useSlashFocus`.

**Permissions:** open list/detail `intakes.view`. Submit `intakes.submit` (Draft). Approve `intakes.approve` (For review). Return `intakes.return` (For review and Approved only, never Released; dialog blocks an empty remark, max 500). Release `intakes.release` (Approved). Delete drafts `intakes.delete`. Header and bulk Export `intakes.export` (short Data Privacy Act hint — bulk exports hold personal data). Print and Generate PDFs `reports.print` (call existing report routes only; **do not edit print/PDF Blade**).

**Backend:** depends on `p3-intake-wizard`. Expected index/show plus `submit` / `approve` / `return` / `release` / `destroy` / `export`. Props: paginated `intakes`, `tabCounts`, `filters`, option lists, history rows (user + remark) for the detail/history panel.

**Done when:** The 1440 list matches `intakes-list.png`; `/` focuses search; row and detail actions follow status + keys above (detail: Submit on Draft; Approve and Return on For review; Release and Return on Approved; Released is View only, no Return; Delete only on Draft); Standard AC hold.

---

## p3-dashboard

**Goal.** Replace the starter-kit placeholder with the designed dashboard: KPI cards, amount charts, fund-source yearly bars with a year picker (no budget, no percent used).

**Files:** `resources/js/pages/dashboard.tsx`; add `resources/js/components/stat-card.tsx`. Mockups: `dashboard.png`, `dashboard-blue.png` (colour), `dashboard-mobile.png`, `dashboard-mobile-drawer.png`.

**Reuse:** `AppShell`, `PageHeader`, `StatCard` (new), `StatusBadge`.

**Permissions:** page `dashboard.view`. New intake `intakes.create`. **Export `intakes.export`** (Data Privacy Act — every export of intake data uses this key; `reports.print` is PDFs and printing only). View intake type report `reports.view`. View all municipalities `municipalities.view`. Recent intakes “View all” `intakes.view`.

**Backend:** depends on `p3-intake-list` and `p2-fund-totals`. Route `dashboard` exists; needs props: `greetingName`, `period`, `kpis[]`, `approvedSeries[]`, `byType[]`, `byMunicipality[]`, `fundSources: { year, items, total }`, `weekBySource[]`, `recentIntakes[]`, `awaitingReviewCount` (same count as the sidebar badge). Blocked on Elmer’s fund-total rule (Planner recommends Approved + Released, approval year).

**Done when:** Layout matches the PNGs (4 KPIs, area chart + donut, municipality / fund sources / week-by-source, recent intakes as a table from `md` and a list at 390); Export is hidden without `intakes.export`; fund-source copy and totals follow the confirmed rule; Standard AC hold.

---

## p3-fe-reports (proposed new ID)

**Flag:** Planner has `p4-printouts` (Blade + spatie/laravel-pdf — Backend only, off-limits to front end) and `pq-reports` (queue wait/serve times). There is no ID for the Workspace **Reports** screens (`reports.view`). Propose `p3-fe-reports`.

**Goal.** In-app Reports list/filters and a Generate PDF action for intake, guarantee, certificate, cash, OBR, and composite. **Do not restyle or edit** `resources/views/pdf/*`, `resources/views/report/*`, or any print Blade.

**Files:** `resources/js/pages/reports/index.tsx` (a preview page only if Backend sends an Inertia prop, never a Blade rewrite). Nav `/reports`, `available: true`. No report mockup — match Users.

**Reuse:** `PageHeader`, `FormField`, `DataTable` / `EmptyState`, `useCan`.

**Permissions:** open `reports.view`. Generate PDF `reports.print`.

**Backend:** report index + print routes (confirm names). Front end only visits those routes.

**Done when:** View-only users can open reports and cannot generate PDFs; Generate PDF does not require changing any print view; Standard AC hold.

---

## pq-admin

**Goal.** Admin pages for queue services (add, rename, reorder, prefix, colour, priority, counters), counters, and devices. Adding or deactivating a service shows on the kiosk immediately.

**Files:** `resources/js/pages/queue/services.tsx` (tabs, deep-link `?tab=`). Mockup: `queue-services.png`. Counters and devices tabs have no mockup — keep a simple list/form. Open if the user has any of the manage keys; land on the first tab they can use.

**Reuse:** `PageHeader`, `DataTable`, `FormField`, `EmptyState`, `useCan`.

**Permissions:** open with any of `queue_services.manage`, `counters.manage`, `queue_media.manage`, `devices.manage`. Services tab actions and Preview kiosk: `queue_services.manage`. Counters tab: `counters.manage`. Devices tab: `devices.manage`. (Announcements and TV media belong in `pq-tv-media`.)

**Backend:** `pq-schema`, `p1-datatable`. Services / counters / devices Inertia routes and props (`services[]`, `counters[]`, `devices[]`, `editingService?`, `errors`).

**Done when:** Unique prefix validation works; kiosk order follows this list; each tab is gated by the keys above; Standard AC hold.

---

## pq-kiosk

**Goal.** Public full-screen kiosk: dynamic service buttons, priority lane, ticket confirmation and print, language toggle, auto-reset. No login, no PII, no client names. Device-token auth, not `can()`.

**Files:** `resources/js/pages/queue/kiosk.tsx`, `resources/js/components/queue/*`. Mockups: `queue-kiosk.png`, `queue-kiosk-portrait.png`, `queue-kiosk-ticket.png`. No AppShell.

**Reuse:** queue kiosk pieces in `components/queue/`. Do not mount `QueueWidget`.

**Permissions:** none of the user seeder keys. Authenticate with a device token.

**Backend:** `pq-services`, `pq-devices`. Props: `device`, `services[]` (no names), `issuedTicket?`, `clock`. Priority-lane eligibility is pending Elmer (kit assumes seniors, PWD, and pregnant). Ticket printer can ship as `window.print` ahead of hardware (`ops-devices`).

**Done when:** Landscape and portrait match the PNGs; no personal data is rendered; a ticket can be issued and shown; Standard AC for a public no-shell page hold.

---

## pq-tv

**Goal.** Public TV display: now serving per counter, next numbers, chime, announcements ticker, big YouTube video that ducks or mutes on each call, offline backup video, Live / Reconnecting chip. No PII. Device-token auth. Root: `data-theme="tv"` on this page only. Designed at 1920×1080. Live updates via Reverb, with polling fallback.

**Files:** `resources/js/pages/queue/display.tsx`, `resources/js/components/queue/*`. Mockups: `queue-display.png`, `queue-display-calling.png`, `queue-display-video-offline.png`, `queue-display-reconnecting.png`. No AppShell.

**Reuse:** TV pieces in `components/queue/` (NowCallingCard, NowServingList, ConnectionChip).

**Permissions:** none of the user seeder keys. Device token only. A staff shortcut in the shell may use `queue.view`.

**Backend:** `pq-broadcast`, `pq-devices`. Props: `nowCalling?`, `serving[]`, `next[]`, `announcements[]`, `media`, `connection`, `clock`, `settings` — no client names.

**Done when:** The four TV PNG states are covered (live, calling, video offline, reconnecting); the video never covers the numbers; `prefers-reduced-motion` disables pulse; no personal data is rendered; Standard AC for a public no-shell page hold.

---

## pq-tv-media

**Goal.** TV media settings: YouTube links (YouTube-only URL validation), loop, shuffle, backup upload, announcements, per-TV sync status (Synced / Syncing {n}% / Not synced yet).

**Files:** TV display and Announcements tabs on `resources/js/pages/queue/services.tsx` (or `pages/queue/display-settings.tsx` with `?tab=`). Mockup: `queue-display-settings.png`. Announcements tab has no mockup — simple list/form.

**Reuse:** `PageHeader`, `FormField`, `EmptyState`, sync-status chips, `useCan`.

**Permissions:** playlist, fallback video, loop/shuffle, call sounds, Save, Test on TV, Open TV view, and Announcements: `queue_media.manage`. Per-TV online and sync list: `devices.manage`. A user with only one of those should still open the tab and see the section they can use.

**Backend:** depends on `pq-tv`. Props: `playlist[]`, `loop`, `shuffle`, `fallbackVideo?`, `devices[]` (online, sync, lastSyncedAt, progress), `sound`, announcements list.

**Done when:** Non-YouTube URLs show the error from the mockup; sync chips match the API status; announcements are gated by `queue_media.manage`; Standard AC hold.

---

## pq-counter

**Goal.** Staff Counter screen: Call next, Recall, Skip, Transfer, Complete/Done, Pause, waiting list, Start intake (opens the wizard). Hide `QueueWidget` on this page. Same 2s Calling… cooldown as the widget.

**Files:** `resources/js/pages/queue/counter.tsx`. Mockups: `queue-counter.png`, `queue-counter-mobile.png`.

**Reuse:** `PageHeader`, `StatCard`, `StatusBadge`, `useCan`.

**Permissions:** open with `queue.view` or `queue.serve` or `queue.issue`. Call / Recall / Skip / Transfer / Complete / Pause: `queue.serve`. Hand-issued ticket: `queue.issue`. Start intake: `intakes.create`.

**Backend:** `pq-broadcast`, `p3-intake-wizard`. Props: `counters[]`, `currentCounter`, `currentTicket?`, `waiting[]`, `recent[]`, `stats`, `paused`. No client names on anything that could leak to a public screen.

**Done when:** 1440 and 390 match the PNGs; waits of 30+ minutes read as red; cooldown blocks a double Call next; actions are hidden without `queue.serve`; Standard AC hold.

---

## pq-widget

**Goal.** Floating queue widget on every shell page except Counter, for staff with `queue.serve` and a counter. Collapsed pill and expanded card; 2s cooldown; shortcuts off while typing; never covers a sticky footer (`data-sticky-footer`).

**Files:** `resources/js/components/queue-widget.tsx` (or `components/queue/QueueWidget.tsx`), mounted in the app shell. Mockups: `queue-widget-collapsed.png`, `queue-widget-expanded.png`, `queue-widget-cooldown.png`, `queue-widget-mobile.png`, `queue-widget-mobile-sheet.png`.

**Reuse:** shell layout, `useCan`, the same queue actions as Counter.

**Permissions:** show widget `queue.serve`. Call next / Recall / Skip / Transfer / Complete: `queue.serve`. Start intake: `intakes.create`.

**Backend:** depends on `pq-counter`. Same action routes and Reverb / per-counter channel as the Counter page.

**Done when:** The five widget PNGs are covered; it is hidden on Counter and without `queue.serve`; it sits above sticky footers; a double-activate during cooldown does not skip a ticket; Standard AC hold.

---

## pq-reports

**Goal.** Queue wait and serve time reports per service, counter, and day (Inertia screens). This is not the Workspace Reports page (`p3-fe-reports`) and not the PDF printouts (`p4-printouts`).

**Files:** `resources/js/pages/queue/reports.tsx` (Planner’s folder layout). No dedicated mockup — match other admin lists.

**Reuse:** `PageHeader`, `DataTable`, `FormField`, `EmptyState`, `useCan`.

**Permissions:** confirm with Backend (likely `queue.view` to open; export of these stats is not intake personal data — do not reuse `intakes.export` unless the payload includes PII).

**Backend:** `pq-services`. Report routes and props per service, counter, and day.

**Done when:** A permitted user can filter by service, counter, and day and see wait/serve times; Standard AC hold.

---

## p6-fe-polish (proposed new ID)

**Flag:** Planner has no ID for a dedicated front-end polish pass (accessibility, consistent empty/loading/error states, removing the foundation preview). UX checks in `p6-tests` are related but owned by QA. Propose `p6-fe-polish`.

**Goal.** Accessibility pass (skip link, focus rings `--brand`, labels, `prefers-reduced-motion` stops skeleton/pulse). Consistent empty / loading / error states on every new list. Remove `/design/foundation` from production (`pages/design/foundation.tsx`, `Design/FoundationController` — already local/testing-only; confirm it cannot be reached in production and drop leftover nav/docs).

**Files:** shell and shared components as needed; `resources/js/pages/design/foundation.tsx` only to verify it is gone in production.

**Reuse:** `EmptyState`, existing focus-ring tokens in `theme.css`.

**Permissions:** none new.

**Backend:** none, aside from keeping the foundation route out of production.

**Done when:** Keyboard paths work on the shell, tables, wizard, and queue widget; no foundation preview is reachable outside local/testing; Standard AC hold.

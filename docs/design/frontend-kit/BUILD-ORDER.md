# AMS v2 — front-end PR sequence

Target: a fresh **Laravel 13 React starter kit** (Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/ui). Copy `theme.css` into `resources/css/app.css` as described in that file (keep the kit `@import` / `@source` lines, load Inter, do not turn on a site-wide dark theme).

Compare layouts to `/workspace/ams/design/mockups/png/`. Check **390, 768, 1024, and 1440** wide (the mockup PNGs are 1440 desktop and 390 mobile; 768 is `md`, 1024 is `lg` where the sidebar becomes persistent). Primary buttons are **blue `#1F64E0`**. Most PNGs show black buttons; `dashboard-blue.png` and any page with `?accent=blue` are the colour reference.

Do not block Phase 0 / PR1 on open product questions (hosting, data import, control-number format, ticket printing, hardware). Those belong to later phases as listed by Planner.

---

## PR1 — Theme, AppShell, `can()`, DataTable, No access (403)

**Scope**

- Merge `theme.css`. Load Inter 400/500/600/700. `--primary` defaults to `#1F64E0` / `#1A55C0`; document the two-line switch to black. `--brand` stays `#1F64E0`.
- `can()` helper: the only input is the flat string list `auth.permissions`. `auth.roles` is display-only (sidebar subtitle). Never infer access from role names.
- `AppShell`: groups Workspace / Records / Queuing / Administration, filtered with the seeder keys in `COMPONENTS.md` (sidebar table). Mobile drawer `< 1024`, desktop 240px sidebar, search + bell + user card. Replace the starter kit’s default sidebar items and wordmark. No Davsurians branding; the mark is the AMS v2 logo from the mockups.
- `PageHeader`, `StatusBadge`, `EmptyState`, `FormField` (enough for later PRs).
- `DataTable` with server-side sort / filter / paginate, bulk actions, and Delete enabled only for drafts — can be exercised with fixture rows if the intakes API is not ready, but the behaviour must be real.
- No access page: `resources/js/pages/errors/403.tsx`, wired so a missing permission (or a forced `/403` in dev) renders it inside `AppShell`.

**Acceptance**

- [ ] At **1440** and **1024**, the shell matches `dashboard.png` / `dashboard-blue.png` chrome: 240px white sidebar, 1px divider, `bg-[#F4F4F5]` canvas, Inter, zinc type scale, current-page row `bg-zinc-100` with a **blue** nav icon.
- [ ] At **390**, the sidebar is a drawer; `?drawer=open` equivalent is the open state in `dashboard-mobile-drawer.png`. The `h-14` top bar matches `dashboard-mobile.png`. At **768**, the drawer still hides (breakpoint is `lg` / 1024, not `md`).
- [ ] A user without `intakes.view` does not see General Intakes; a user with only `dashboard.view` sees Dashboard and Help / account, and hitting a forbidden URL shows the **No access** empty state, not a blank page or the kit’s default error. The sidebar on that 403 page only lists allowed links. Settings appears only with `settings.manage`. Counter appears with `queue.view` or `queue.serve` or `queue.issue`. Services appears with any of `queue_services.manage`, `counters.manage`, `queue_media.manage`, `devices.manage`.
- [ ] Primary buttons are `#1F64E0` (hover `#1A55C0`). Tabs, pagination, toggles, and the logo tile stay zinc/black, as in `dashboard-blue.png`.
- [ ] DataTable: sort and page changes request server state (or a mocked Inertia visit). Selecting a non-draft disables Delete with the tooltip “Only drafts can be deleted”. Loading / empty / error states match the three examples on `intakes-list.png`.
- [ ] Focus rings are brand blue; invalid fields use the red ring in `theme.css`. `prefers-reduced-motion` stops skeleton animation.
- [ ] No `.dark` or `prefers-color-scheme` restyles the staff app.

---

## PR2 — Dashboard

**Depends on PR1.** Route `dashboard`, page `resources/js/pages/dashboard.tsx`, permission `dashboard.view`.

**Acceptance**

- [ ] At **1440**, the page matches `dashboard.png` structure (and `dashboard-blue.png` for the New intake / Export placement and primary colour): 4 KPIs, area chart + donut, municipality / fund sources / week-by-source, recent intakes.
- [ ] At **1024**, KPIs may wrap to 2×2; the chart stacks above the donut (`xl` is 3-col). At **768**, municipality and fund sources are 2-col; the week chart spans both. At **390**, matches `dashboard-mobile.png`: 2-col KPIs, stacked cards, recent intakes as a list (no table).
- [ ] Fund sources card states “Approved and released” for the selected year and shows the year’s total. Year select is present.
- [ ] Donut segments use brand blue, zinc-800, and zinc-300. Area chart stroke / fill uses `--brand`. Municipality bars stay zinc-900.
- [ ] “New intake” is hidden without `intakes.create`. “Export” is hidden without `reports.print`. “View intake type report” is hidden without `reports.view`. “View all” on recent intakes goes to the intakes list when `intakes.view` (or is hidden until PR3).
- [ ] Awaiting-approval KPI and the sidebar badge use the same count from props.

---

## PR3 — Intakes list + wizard

**Depends on PR1** (DataTable, FormField, Wizard footer). Route `intakes.index` / `intakes.create` / `intakes.edit`.

**Acceptance — list**

- [ ] At **1440**, matches `intakes-list.png`: status tabs with counts, search + `/`, chips, bulk bar, table, pagination. Return dialog (with the empty-remark error) is available from a For review row when `can('intakes.return')`.
- [ ] At **768**, the table may scroll horizontally; filters wrap. At **390**, prefer a stacked list if the list page grows a mobile treatment; if not built in this PR, the table must remain usable (horizontal scroll, no clipped primary actions).
- [ ] Row actions follow status and seeder keys: Draft = Edit (`intakes.edit`) + Submit (`intakes.submit`); For review = Approve (`intakes.approve`) + Return (`intakes.return`); Approved = Release (`intakes.release`); Returned = remark + Edit (`intakes.edit`); Released = View (`intakes.view`). Delete in bulk only for drafts, and only with `intakes.delete`. Header and bulk Export require `intakes.export`. Generate PDFs requires `reports.print` (existing report routes only; do not redesign PDF or print layouts).
- [ ] Empty, loading, and error states match the three cards on the same PNG.

**Acceptance — wizard**

- [ ] Six-step stepper labels match the mockup. Step 1 at **1440** matches `intake-wizard.png` (including the +63 mobile field and the 10-digit error). Step 6 matches `intake-wizard-review.png`.
- [ ] At **390**, the stepper collapses to “Step N of 6” + a bar; the footer stays sticky and usable; the summary sidebar stacks below or collapses. At **768** / **1024**, the footer stays on one row where possible; the sidebar becomes sticky from `lg`.
- [ ] Footer has `data-sticky-footer`. Save draft and Next / Submit work; Ctrl S / Ctrl ↵ are documented and disabled while a field is focused.
- [ ] Control number is not shown as assigned until after submit. Cancel returns to the list.
- [ ] Steps 2–5 are reachable and persist data even without dedicated PNGs; they use the same field / section styling. Note any invented fields in the PR.

---

## PR4 — Roles & Permissions

**Depends on PR1.** Route `roles.index`, permission `roles.view`.

**Acceptance**

- [ ] At **1440**, matches `roles.png`: 340px role list + matrix, intake-flow legend, unsaved-changes bar with `data-sticky-footer`.
- [ ] Super Admin matches `roles-superadmin.png`: locked, all grants, no edit/delete.
- [ ] At **1024**, the list stays beside the matrix if space allows, or stacks cleanly. At **768** / **390**, the role list is above the matrix; the matrix scrolls horizontally (`min-w-[740px]`); the save bar remains fully tappable and is not covered by anything.
- [ ] Permission keys displayed and submitted are exactly the Backend seeder list in `COMPONENTS.md` (`{module}.{action}`), including `intakes.export`, `manage`, `queue.serve`, `queue.issue`, `queue_media.manage`, `devices.manage`, `settings.manage`, and `audit.view`. Do not keep the mockup’s stale keys (records CRUD, `settings.view` / `settings.edit`). Changing a box marks the cell unsaved (blue accent dot) until Save or Discard. The “All” checkbox supports indeterminate.
- [ ] Users without `roles.edit` can view but not change grants. `roles.create` is required for New role. `roles.delete` is required to delete a non-system role. The Audit log button is hidden without `audit.view`.

---

## Later — queuing pages

Start these after the queue API and remaining product answers (printers, priority-lane policy, hardware, video source, site internet) are clear enough to build against. Suggested split:

### PR5 — QueueWidget

Staff overlay on every shell page except Counter, and only when `can('queue.serve')`. 2s Calling… cooldown; shortcuts off while typing; sits above `data-sticky-footer` (24px gap on desktop, flush bar on mobile). Call next / Recall / Skip / Complete / Transfer require `queue.serve`. Start intake requires `intakes.create`.

**Acceptance.** `queue-widget-collapsed.png` (pill on the dashboard at 1440), `queue-widget-expanded.png` and `queue-widget-cooldown.png` (open card on the wizard, above Save draft / Next), `queue-widget-mobile.png` and `queue-widget-mobile-sheet.png` (390). Hidden on the Counter page and without `queue.serve`. Double-activate during the cooldown does not skip a ticket.

### PR6 — Counter

`queue-counter.png` at 1440, `queue-counter-mobile.png` at 390. Current ticket, waiting list (priority then time; 30+ min in red), stats, shortcuts N/R/C/S, Start intake, same 2s cooldown. Page opens with `queue.view` or `queue.serve` or `queue.issue`. Call / Recall / Skip / Complete / Transfer / Pause require `queue.serve`. Hand-issued tickets require `queue.issue`. Start intake requires `intakes.create`. No client names. Check 768 (list vs table at `md`) and 1024 (sidebar on, aside may still stack until `xl`).

### PR7 — Queue services + TV display settings

`queue-services.png` and `queue-display-settings.png`. Services order = kiosk order; unique prefix validation; live “changes go to the TVs” banner. Services tab actions use `queue_services.manage`. Counters tab uses `counters.manage` (no mockup — do not invent the UI). Announcements tab uses `queue_media.manage`. Offline fallback list shows Synced / Syncing {n}% / Not synced yet and last sync time (`devices.manage`). YouTube-only URL error, loop/shuffle, call-sound settings (`queue_media.manage`). Training room is sample data and may be omitted.

### PR8 — Kiosk + TV display

Public, `no-shell`, authenticated with **device tokens** (not `can()` or `auth.permissions`). Kiosk: `queue-kiosk.png`, `queue-kiosk-portrait.png`, `queue-kiosk-ticket.png` — no client names, language toggle, priority lane, auto-reset countdown. TV: `data-theme="tv"` only on this page; `queue-display.png`, `queue-display-calling.png` (banner, mute, pulse; reduced-motion safe), `queue-display-video-offline.png`, `queue-display-reconnecting.png`. Designed at 1920×1080; also sanity-check a narrower window so the right column does not collide with the video. Announcements ticker + Live / Reconnecting chip.

---

## Breakpoint cheat sheet

| Width | Role in the mockups |
|---|---|
| 390 | Mobile PNGs (`*-mobile.png`, kiosk portrait is 1080×1920). Drawer nav, stacked cards, widget bar / sheet, `h-14` top bar. |
| 768 | Tailwind `md`. Steppers expand; some tables appear; 2-col secondary dashboard cards. Sidebar still hidden. |
| 1024 | Tailwind `lg`. Persistent 240px sidebar, desktop top search, widget switches from bar to pill. |
| 1440 | Desktop PNG width for shell pages. Compare spacing and type here. |

---

## Out of scope for the front-end kit (do not invent in these PRs)

- Control-number format (sample data uses `YYYY-MM-NNNN`, but the format is still an open question).
- Whether v1 intakes are imported.
- Ticket printers, kiosk/TV hardware, and production hosting.
- Reports, Assistances, Payees, Fund Sources, Municipalities, Users, and Settings **pages** (the nav links exist; the screens do not).
- Counters **tab** (the label exists on Queue services; no mockup). The Announcements tab is in scope and is gated on `queue_media.manage`; there is still no announcements mockup, so do not invent its layout.
- A site-wide dark mode.

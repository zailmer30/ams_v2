# AMS v2 — shared component inventory

Build these on top of the Laravel 13 React starter kit’s shadcn/ui primitives (`resources/js/components/ui/…`, added with `npx shadcn@latest add …`). Tokens live in `theme.css`. Visual reference: `/workspace/ams/design/mockups/` (generators in `src/`, screenshots in `png/`).

Suggested homes (Laravel 13 React starter kit conventions):

| Component | Path |
|---|---|
| `can()` | `resources/js/lib/can.ts` |
| AppShell | adapt `resources/js/layouts/app-layout.tsx` + `resources/js/components/app-sidebar.tsx` |
| PageHeader, StatCard, StatusBadge, EmptyState, FormField, Wizard, QueueWidget | `resources/js/components/…` |
| DataTable | `resources/js/components/data-table.tsx` |
| Kiosk / TV pieces | `resources/js/components/queue/…` |

Icons in the mockups are 24×24 Lucide-style strokes at 1.75px. Use `lucide-react` at a similar weight. The wordmark is a white “A” on a `zinc-950` 32×32 rounded square, with “AMS” plus a `v2` border chip and the subtitle “Assistance Management”.

---

## `can(permission: string): boolean`

Not a visual component. Reads the signed-in user’s grants from Inertia shared props and is the only way the shell and page actions decide what to show. Never infer access from role names.

Shared prop shape (Backend):

```ts
auth: {
  user: { id: number; name: string; initials: string }
  permissions: string[] // flat list, e.g. ['dashboard.view', 'intakes.create'] — the only input to can()
  roles: string[]       // role names for display only (sidebar subtitle, etc.)
}
```

Permissions are `{module}.{action}` via `spatie/laravel-permission`. Use **exactly** this seeder list — no other keys (the Roles mockup is stale wherever it differs; the seeder wins, including on the Roles matrix):

| Module (label) | Key | Actions |
|---|---|---|
| Dashboard | `dashboard` | `view` |
| Users | `users` | `view`, `create`, `edit`, `delete` |
| Roles | `roles` | `view`, `create`, `edit`, `delete` |
| General Intakes | `intakes` | `view`, `create`, `edit`, `delete`, `submit`, `approve`, `return`, `release`, `export` |
| Fund Sources | `fund_sources` | `view`, `manage` |
| Assistances | `assistances` | `view`, `manage` |
| Payees | `payees` | `view`, `manage` |
| Municipalities | `municipalities` | `view`, `manage` (this also covers barangays) |
| Reports | `reports` | `view`, `print` |
| Queue | `queue` | `view`, `serve`, `issue` |
| Queue services | `queue_services` | `manage` |
| Counters | `counters` | `manage` |
| Devices | `devices` | `manage` |
| Queue media | `queue_media` | `manage` |
| Settings | `settings` | `manage` |
| Audit | `audit` | `view` |

`queue.serve` is Call next, Recall, Skip, Complete, Transfer, and Pause counter — on the Counter page and on the floating `QueueWidget` (Pause is on the Counter page). `queue.issue` is a staff member issuing a ticket by hand. `queue_media.manage` is the TV display settings tab (playlist, fallback video, loop/shuffle, call sounds) and the Announcements tab. The public kiosk and TV pages use **device tokens**, not `can()`.

`intakes.return` requires a remark — the permission only unlocks the action; the dialog still blocks submit without one.

`intakes.export` gates Export on the intakes list (header and bulk “Export selected”), because bulk exports hold personal data (Data Privacy Act). “Generate PDFs” on the intakes list is gated on `reports.print` and only calls the existing report routes — do not redesign or touch PDF or print layouts.

Super Admin is a locked system role that always has every permission and cannot be edited or deleted (see `roles-superadmin.png`).

---

## AppShell

Staff chrome for every authenticated page except the public kiosk and TV display (those use `body.no-shell` and have no sidebar).

**Builds on:** `Sidebar` / `SidebarProvider` (or a custom `<aside>` if the kit sidebar’s inset/floating variants fight the 240px flush white bar), `Sheet` (mobile drawer), `Button`, `Input`, `Avatar`, `DropdownMenu`, `Badge`, `Separator`.

**Layout (from `sidebar()` + `topbar()` in `common.py`):**

- Desktop (`lg`, 1024px+): fixed left sidebar `lg:w-60` (240px), `border-r border-zinc-200 bg-white`. Main column is `lg:pl-60`. A 1px `#e4e4e7` divider is painted by the body gradient in `theme.css`.
- Below `lg`: hide the sidebar off-canvas (`-translate-x-full`); a sticky `h-14` top bar with menu, wordmark, search, bell (red unread dot) and avatar opens it. Scrim is `bg-zinc-950/30`.
- Sidebar header: logo, “AMS” + `v2` chip, “Assistance Management”.
- Nav is grouped. Hide a link when the user has none of the permissions in “Show when”. Hide a whole group if every item in it is hidden. `can()` reads only `auth.permissions`.

| Group | Item | Icon | Show when | Notes |
|---|---|---|---|---|
| Workspace | Dashboard | dashboard | `dashboard.view` | |
| Workspace | General Intakes | fileuser | `intakes.view` | Optional count badge (“37 awaiting review”) when the backend sends an awaiting-review count |
| Workspace | Reports | reports | `reports.view` | Mockup href is `#` — page not designed yet. `reports.print` also gates “Generate PDFs” on the intakes list (existing report routes only) and Export on the dashboard. |
| Records | Assistances | handshake | `assistances.view` | Page not designed yet. Mutations use `assistances.manage`. |
| Records | Payees | coins | `payees.view` | Page not designed yet. Mutations use `payees.manage`. |
| Records | Fund Sources | banknote | `fund_sources.view` | Page not designed yet. Mutations use `fund_sources.manage`. |
| Records | Municipalities | landmark | `municipalities.view` | Page not designed yet. `municipalities.manage` covers municipalities **and barangays**. |
| Queuing | Counter | ticket | `queue.view` **or** `queue.serve` **or** `queue.issue` | Staff counter page. Public screens never appear here. |
| Queuing | Queue display | monitor | `queue.view` | Staff shortcut only. The public TV route itself is device-token gated and does not use `can()`. |
| Queuing | Services | clip | `queue_services.manage` **or** `counters.manage` **or** `queue_media.manage` **or** `devices.manage` | Opens Queue services; land on the first tab the user can manage. TV display settings is a tab of this page. |
| Administration | Users | users | `users.view` | Page not designed yet. |
| Administration | Roles & Permissions | shield | `roles.view` | |
| Administration | Settings | settings | `settings.manage` | Page not designed yet. There is no `settings.view`. |

Group labels: 11px, medium, uppercase, tracking `[.08em]`, `text-zinc-400`. Links are `h-9`, 13px, `text-zinc-600`, `rounded-lg`, hover `bg-zinc-50`. The current page (`aria-current="page"`) is `bg-zinc-100` / `text-zinc-950` / semibold; its icon uses `--brand` (`#1F64E0`).

Footer of the sidebar: “Help center” (always shown in the mockup; no permission), then a card with the user’s initials avatar (`bg-zinc-900 text-white`), name, role names from `auth.roles` (display only), and an account menu button.

**Desktop top bar** (`hidden lg:flex`, `h-16`, `px-8`, white, bottom border): a 340px search field (“Search clients, control no., payees…”) with a `Ctrl K` hint; on the right, a “Synced 9:04 AM” status (`xl` and up, emerald) and the notifications bell. Below that, the `PageHeader` block.

Skip link: “Skip to content”, visible on focus.

### Action buttons and `can()`

Hide or disable a control when the user lacks the key. The backend still enforces the same keys.

| Location | Control | Permission |
|---|---|---|
| Dashboard header | New intake | `intakes.create` |
| Dashboard header | Export | `reports.print` |
| Dashboard | View intake type report | `reports.view` |
| Dashboard | View all municipalities | `municipalities.view` |
| Dashboard | Recent intakes “View all” | `intakes.view` |
| Intakes header / empty state | New intake | `intakes.create` |
| Intakes header | Export | `intakes.export` |
| Intakes row | Edit (Draft / Returned) | `intakes.edit` |
| Intakes row | Submit | `intakes.submit` |
| Intakes row | Approve | `intakes.approve` |
| Intakes row | Return (and the Return dialog) | `intakes.return` |
| Intakes row | Release | `intakes.release` |
| Intakes row | View (Released) | `intakes.view` |
| Intakes bulk | Delete (drafts only) | `intakes.delete` |
| Intakes header / bulk | Export, Export selected | `intakes.export` |
| Intakes bulk / row | Generate PDFs | `reports.print` (existing report routes only; do not redesign PDF or print layouts) |
| Wizard | Save draft, Next, field edits | `intakes.create` (new) or `intakes.edit` (existing Draft / Returned) |
| Wizard | Submit for review | `intakes.submit` |
| Roles header | Audit log | `audit.view` |
| Roles | New role | `roles.create` |
| Roles | Save changes (permission matrix / name) | `roles.edit` |
| Roles | Delete role | `roles.delete` (never for Super Admin) |
| Counter / QueueWidget | Call next, Recall, Skip, Complete, Transfer | `queue.serve` |
| Counter | Issue a ticket by hand | `queue.issue` (not drawn on the mockup; add the action on this page, do not invent a new key) |
| Counter | Pause counter | `queue.serve` |
| Counter / QueueWidget | Start intake | `intakes.create` |
| Queue services | New service, Save service, Deactivate, reorder, priority/active toggles | `queue_services.manage` |
| Queue services | Preview kiosk | `queue_services.manage` |
| Queue services → Counters tab | (future tab; no mockup) | `counters.manage` |
| Queue services → TV display tab | Playlist, fallback video, loop/shuffle, call sounds, Save, Test on TV, Open TV view | `queue_media.manage` |
| Queue services → TV display tab | Per-TV online/sync list | `devices.manage` |
| Queue services | Announcements tab | `queue_media.manage` |

`QueueWidget` itself is shown only when `can('queue.serve')`, and never on the Counter page.

---

## PageHeader

**Builds on:** `Breadcrumb`, `Button`.

**Props (suggested):** `title`, `subtitle?`, `crumbs?: string[]`, `actions?: ReactNode`.

- Title: 22px (`lg:text-2xl`), semibold, tracking-tight, `text-zinc-950`.
- Subtitle: 13px, `text-zinc-500`, `mt-1`.
- Breadcrumbs (when provided): 12px, separators are chevrons in `text-zinc-300`, last crumb `text-zinc-900 font-medium`.
- Actions sit on the right from `sm` up; stack under the title on 390px. Padding: `px-4 lg:px-8`, `pt-6 lg:pt-7`.

Reference: every shell page header in the mockups, e.g. `png/dashboard.png`, `png/intakes-list.png`.

---

## StatCard

**Builds on:** `Card`.

**Props:** `label`, `value` (tabular nums), `icon?`, `trend?: { value: string; good: boolean }`, `hint?: string`.

Layout (`kpi()` in `dashboard.py`): 32×32 icon in a bordered square, 13px muted label, 20px / `sm:26px` value, then a trend chip + hint. Up/good is `bg-emerald-50 text-emerald-700`; down/bad is `bg-red-50 text-red-700`. Card padding `p-4 sm:p-5`.

Used on the dashboard (2-col on 390, 4-col on `xl`) and the counter page stats.

---

## DataTable

**Builds on:** `Table`, `Checkbox`, `Button`, `DropdownMenu`, `Select`, `Tooltip`, `Badge`, `Skeleton`, plus Inertia visits (or `router.reload`) for server-driven state. TanStack Table is optional; the mockup is a plain HTML table.

**Behaviour (from `intakes.py` — this is the reference implementation):**

- **Server-side** sort, filter, and paginate. Column headers that sort are buttons; the active sort shows a down arrow and `aria-sort`. Do not sort in the browser.
- **Filters:** status tabs with counts (All + each status); a search field (keyboard `/` focuses it when not typing); removable filter chips (Date, Intake type, Municipality, Assistance, Fund source, Encoded by in the intakes mockup); “Clear all”; “Columns” and “Saved views”.
- **Bulk actions** appear when any row is selected: “N selected”, “Generate PDFs”, “Export selected”, “Delete”, “Clear selection”. The selection bar is `bg-zinc-50` with a top and bottom border.
- **Delete is only for drafts.** If the selection includes a non-draft, Delete is `disabled` with tooltip “Only drafts can be deleted”.
- **Pagination:** “Showing 1–12 of 1,284”, a rows-per-page select (12 / 25 / 50), Prev / numbered pages / Next. The current page is `bg-zinc-900 text-white` (zinc, not `--primary`).
- **States** (all shown on `intakes-list.png`): skeleton rows that keep the table layout; empty (`EmptyState`); error (`EmptyState` with a red icon, “Try again”, and an error reference like `AMS-504-7F2K`).
- Row actions depend on status **and** `can()` (intakes): Draft → Edit (`intakes.edit`), Submit (`intakes.submit`); For review → Approve (`intakes.approve`), Return (`intakes.return`); Approved → Release (`intakes.release`); Returned → remark hint + Edit (`intakes.edit`); Released → View (`intakes.view`). “Generate PDF” (row or bulk) requires `reports.print` and only calls existing report routes. Bulk “Export selected” and header Export require `intakes.export`.

**Props (suggested):** `columns`, `rows`, `meta: { from, to, total, currentPage, lastPage, perPage }`, `sort`, `filters`, `selected`, `onSelectedChange`, `bulkActions`, `canDelete?: (row) => boolean` (default: only `status === 'Draft'` **and** `can('intakes.delete')`), plus loading / empty / error slots.

Horizontal scroll below ~1000px table min-width. On `md` and down, intakes and the counter waiting list switch to a stacked list (`md:hidden` cards / rows).

---

## StatusBadge

**Builds on:** `Badge` (or a `<span>` styled as the mockup — the mockup is a pill, not the default shadcn badge).

**Props:** `status: IntakeStatus | QueueStatus`.

Pill: `rounded-full px-2 py-0.5 text-[11.5px] font-medium ring-1 ring-inset`, leading 6px colour dot.

| Status | Background / text / ring / dot |
|---|---|
| Draft, Waiting | zinc-100 / zinc-700 / zinc-200 / zinc-400 |
| For review, Called | amber-50 / amber-800 / amber-200 / amber-500 |
| Approved, Serving | sky-50 / sky-800 / sky-200 / sky-500 |
| Released, Done | emerald-50 / emerald-800 / emerald-200 / emerald-500 |
| Returned, Skipped | red-50 / red-700 / red-200 / red-500 |
| Transferred | violet-50 / violet-800 / violet-200 / violet-500 |

A separate **priority** chip (`Priority · Senior citizen`, etc.) is amber (`bg-amber-50 text-amber-800 ring-amber-200`), used on the counter, widget, kiosk, and TV — not a queue status.

Intake type chips (Guarantee Letter / Cash Advance / Cheque) are `rounded-md border border-zinc-200 bg-white` — not status colours.

---

## Wizard

**Builds on:** `Button`, plus `FormField`. No shadcn Stepper — build the bar from the mockup.

**Props:** `steps: { id, label, description }[]`, `current`, `onStepChange?` (review step may jump back via “Edit”), `footer: { onBack?, onSaveDraft, onNext, nextLabel, primaryLabel? }`, `sidebar?: ReactNode`.

Six intake steps, in order: **Client** · **Beneficiary** · **Family** · **Sector & Assistance** · **Intake info** · **Review**. Only Client and Review have full mockups (`png/intake-wizard.png`, `png/intake-wizard-review.png`). Steps 2–5 are listed in the stepper and the summary sidebar but have no dedicated PNG — field layouts are still unspecified by a mockup until those screens are drawn; keep typography, section cards, and the footer identical.

- Desktop stepper (`md+`): numbered circles in a card. Current step is `bg-zinc-950 text-white` with a soft ring (zinc, not `--primary`). Completed steps on Review show a check and a `zinc-900` connector line.
- Mobile (`< md`): “Step 1 of 6 · Client” plus a thin progress bar.
- Sticky footer **must** set `data-sticky-footer` so `QueueWidget` can sit above it. White / 95% blur, top border, Back on the left (hidden on step 1), “Step N of 6 · Name”, then “Save draft” (outline) and the primary action (“Next: Beneficiary”, or “Submit for review” on the last step). Shortcuts: Ctrl ↵ next, Ctrl S save draft — off while a field is focused (same rule as the queue widget).
- “Draft saved {time}” appears in the page header actions when a draft exists. Cancel returns to the intakes list.
- Sidebar (Client): intake summary, progress checklist, keyboard shortcuts, and a Data Privacy Act (RA 10173) note. Sidebar (Review): amount, type, fund source, per-step completeness, and “What happens next” (status becomes For review, a control number is assigned, the reviewer is notified, the record is locked until returned).
- Control number is assigned on submit, not while drafting (header copy on the Client step).

---

## FormField

**Builds on:** `Label`, `Input`, `Textarea`, `Select`, `Checkbox`, `RadioGroup`.

**Props:** `name`, `label`, `required?`, `optionalLabel?` (mockup shows a literal “Optional” when not required), `hint?`, `error?`, `children` or the usual input props.

- Label: 13px medium `text-zinc-800`. Required = red `*`. Optional = 11px `text-zinc-400`.
- Error: `aria-invalid` on the control, `aria-describedby` pointing at a 12px medium `text-red-600` message with an alert icon. Invalid field uses the error ring in `theme.css`. Example copy: “Enter all 10 digits after +63, e.g. 917 123 4567.” (`intake-wizard.png`).
- Disabled fields: `bg-zinc-50 text-zinc-400` plus a hint (Province is fixed to “Davao del Sur”).

---

## EmptyState

**Builds on:** none required; `Button` for actions.

**Props:** `icon?`, `title`, `description`, `actions?: ReactNode`, `tone?: 'neutral' | 'danger'`, `reference?: string`.

Centered in a card: 44×44 icon well, 14px semibold title, 13px muted description (`max-w-[260px]`), action buttons. Danger tone (load error) uses a red well and may show a reference such as `Error ref. AMS-504-7F2K`. Also used as the starting point for the No access (403) page.

---

## QueueWidget

Floating overlay for staff who can serve a counter (`can('queue.serve')`). Hidden on the Counter page itself (that page already has the same actions). Hidden when `queue.serve` is missing.

**Builds on:** `Button`, `Badge` / `StatusBadge`, `Sheet` (mobile bottom sheet), `Tooltip`.

**Props (suggested):** `counter: { id, name, services[] }`, `current?: Ticket`, `waitingCount`, `next: Ticket[]` (three in the mockup), `cooldownUntil?: number`, `onCallNext`, `onComplete`, `onRecall`, `onSkip`, `onTransfer`, `onStartIntake`. Call next / Complete / Recall / Skip / Transfer require `queue.serve`. “Start intake” requires `intakes.create`.

**States / placement (see `png/queue-widget-*.png` and `README.md`):**

- Desktop (`lg+`): collapsed **pill** at `right-6`, or expanded **card** (`w-[360px]`, `rounded-2xl`). Bottom is `calc(var(--qw-bottom) + 24px)`.
- Mobile: a **bar** flush with the bottom, or a **bottom sheet** (`rounded-t-2xl`) plus `bg-zinc-950/30` scrim. The bar stacks directly above a sticky footer (no 24px gap).
- Pages with a sticky footer (wizard, roles save bar) mark it `data-sticky-footer`. The widget measures that height into `--qw-bottom` and never covers it. If there is no footer, add body padding (88px desktop / 64px mobile) so content is not hidden behind the pill/bar.
- Pill shows: Counter name, current ticket, waiting count, a Serving timer chip, and **Call next**.
- Card / sheet body: priority + service, huge ticket number, “Serving for” timer, Call next, Complete / Recall / Skip / Transfer, “Start intake for {ticket}”, “Next in line · N waiting” (three rows), shortcuts, “Open counter page”.
- After **Call next**, a 2-second **Calling…** cooldown (disabled button, spinner, “2s”). A second click during the cooldown must not fire another call.
- Shortcuts N / R / C (and S on the Counter page) are **off while typing** (focus on `input`, `textarea`, `select`, contenteditable, or a focused `.field`). The hint switches to “Shortcuts off while you’re typing”.

“Call next” is `btn-primary`. On the intake wizard it can sit near the form’s “Next” button; both may be filled. The form’s Next stays the wizard primary; do not restyle Call next to outline unless Elmer asks (that question was left open).

---

## Kiosk components

Public, `no-shell`, no client names — ticket number, service, and wait only. Access is by **device token**, not `auth.permissions`. Large touch targets. English / Filipino language toggle in the header. Clock and “Provincial Social Welfare Office · Davao del Sur · Queue kiosk”.

**Builds on:** `Button` (restyled to the large kiosk radii), `ToggleGroup` or radio roles for language and priority. Most of this is custom markup.

- **ServiceCard:** colour tile (service colour from the services list), prefix, name, description, “N waiting”, “about N min”. 28px radius, 2px zinc-200 border, hover/focus `border-zinc-900`. Focus-visible outline is 4px `--brand`.
- **PriorityLane:** Regular (default), Senior citizen, PWD, Pregnant. Selected is `bg-zinc-950 text-white` (zinc, not `--primary`). Caption: “ID will be checked at the counter”.
- **TicketPanel:** huge ticket (`MED-021`, ~184px), people ahead, estimate, “Please watch the screen for your number.” Print ticket (`btn-primary`) and Done. Auto-reset countdown (“Back to start in 12 s”). Copy: “Numbers reset every day. Missed your call? Ask the counter staff to recall your number.”
- “Not sure which one?” dashed card points people to Inquiry & Follow-up or the help desk.

Reference: `png/queue-kiosk.png`, `queue-kiosk-portrait.png`, `queue-kiosk-ticket.png`.

---

## TV display components

Public, `no-shell`, root has `data-theme="tv"`. Access is by **device token**, not `auth.permissions`. Never show client names. Landscape 1920×1080 in the fixed screenshots.

**Builds on:** almost none — custom dark layout. `Button` is not used on the live display.

- **TvShell:** dark header (office name, “Please proceed to the counter when your number is called”, date + large clock); left column = video + “How the queue works” (Get a number at the kiosk → Watch for your number → Go to the counter shown); right column = Now calling card, Now serving list, Next in line; footer = announcements ticker + connection chip.
- **TvVideo:** YouTube / playlist (title bar “Office playlist · 2 of 8”, progress) or **offline fallback** (“Playing offline video”, amber chip, local file title). Volume / mute icon. When a number is called and “Mute video during calls” is on, video sound mutes and a bottom **Now calling** banner covers the lower 30% of the video (`MED-015 · Counter 3`, Priority chip, amber bar). States: default (`png/queue-display.png`), calling (`queue-display-calling.png`), video offline (`queue-display-video-offline.png`).
- **NowCallingCard:** white card on the dark page, huge ticket, “Go to Counter N”, optional Priority. A 4px amber ring and a pulse (`prefers-reduced-motion` = static ring) while calling.
- **NowServingList / NextInLine:** counters with Calling (amber) or Serving (emerald) dots; next tickets in a 2-col grid; a `P` chip marks priority.
- **ConnectionChip:** “Live” (emerald) or “Reconnecting… showing last update {time}” (amber, pulsing). Ticker keeps the last announcements. See `png/queue-display-reconnecting.png`.

---

## Other primitives to reuse (not full components above)

- **Toggle** (services / TV settings): 36×20 track, on = `bg-zinc-900` (not `--primary`), thumb 16px, travel 18px. `Switch` from shadcn, restyled.
- **Return intake dialog** (`Dialog`): shown from a For review row. Common-reason chips, required remark (max 500), empty-remark error, “Notify the encoder by SMS and in-app”, audit-trail note, Cancel / Return intake. See the dialog section of `intakes-list.png`.
- **Synced / Syncing / Not synced yet** chips for each TV’s local backup-video copy (emerald / amber + progress bar / zinc). Used on TV display settings (`devices.manage` to see this list; `queue_media.manage` to replace the file). Hash comparison is a backend concern; the UI only renders the status the API returns, plus “last synced” time and a download percent while Syncing.

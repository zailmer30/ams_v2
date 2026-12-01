# AMS v2 front-end build kit

Hand this folder to a Cursor cloud agent working in a fresh **Laravel 13 React starter kit** (Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/ui). It turns the static mockups in `../mockups/` into tokens, a component inventory, page contracts, and a PR sequence.

| File | What it is |
|---|---|
| `theme.css` | Tailwind 4 `@theme` tokens + shadcn CSS variables. Light mode for the staff app and kiosk. Dark tokens only under `[data-theme="tv"]`. `--primary` defaults to `#1F64E0`; black is a two-line switch documented at the top of the file. |
| `COMPONENTS.md` | Shared components, props, and the shadcn primitives they build on, including `can()`, AppShell, DataTable, Wizard, QueueWidget, kiosk, and TV. Permissions are Backend’s seeder list only; sidebar items and action buttons are mapped to those keys. `auth.permissions` is the only input to `can()`; `auth.roles` is display-only. |
| `PAGES.md` | Each screen: route name (unconfirmed), Inertia path, seeder permission, backend props, layout notes, and the matching PNG. Includes the No access (403) page (no mockup). Kiosk and TV use device tokens, not user permissions. |
| `BUILD-ORDER.md` | Front-end PR order: PR1 theme + shell + `can()` + DataTable + 403, PR2 dashboard, PR3 intakes, PR4 roles (seeder matrix), then queuing. Acceptance criteria are tied to the mockups and to 390 / 768 / 1024 / 1440. |

Use exactly the seeder permission keys in `COMPONENTS.md` (including `intakes.export`). Visual source of truth remains `../mockups/src/common.py` and `../mockups/png/`, except where the seeder supersedes the Roles mockup’s module list.

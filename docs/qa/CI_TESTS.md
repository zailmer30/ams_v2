# ams_v2 CI tests (every pull request)

Run these on every PR. This repository is the official Laravel 13 React starter kit (Pest 4). Confirm script names against the kit’s `package.json` and `composer.json` when those files change. If a script name differs, change this file in the same PR that changes the kit, not the pipeline alone.

CI uses **SQLite in-memory** (starter kit `phpunit.xml`). Do not require MySQL, Postgres, Redis, or Octane in the PR job. Tag those cases `@staging`, `@redis`, or `@octane` and skip them in CI.

Pest cases marked `->todo()` are collected and reported as todos. They must not be deleted to “make CI green.” They should start failing or passing (no longer todo) when the named phase lands.

---

## 1. Commands the PR job must run

The workflow in `.github/workflows/tests.yml` installs PHP and Node, then runs `composer setup` (`composer install`, copy `.env`, generate the key, migrate, `npm install`, and `npm run build`) and `composer ci:check`.

`.env.example` defaults to MySQL. The PR job has no MySQL server, so the setup step exports `DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:` (plus array cache, array session, and sync queue) before `composer setup`. Pest still uses the SQLite memory settings in `phpunit.xml`. Do not point that migrate at MySQL.

`composer ci:check` is:

```bash
npm run check
npm run types:check
composer test
```

`composer test` is:

```bash
php artisan config:clear --ansi
composer lint:check          # pint --parallel --test
composer types:check         # phpstan analyse
php artisan test
```

Equivalent direct commands, from the application root:

```bash
# 1. PHP feature/unit tests (Pest 4 via Artisan)
php artisan test

# Equivalent if the project exposes the Pest binary directly:
# vendor/bin/pest

# 2. TypeScript typecheck — this kit’s script is "types:check" (there is no "types" script)
npm run types:check

# 3. Front-end check — this kit has no "lint" script. `npm run check` is `vp check`.
# PHP style is Pint via `composer lint:check`, already part of `composer test`.
npm run check

# 4. Production front-end build (catches Vite / Tailwind 4 errors Pest will not)
npm run build
```

Do not replace the existing `composer test` script with only `php artisan test --parallel --coverage --min=70`. That would drop Pint and PHPStan, which this kit already runs on every PR.

`--parallel --coverage --min=70` is the intended later PHP coverage gate (see §2). It is not the current PR command: the workflow installs PHP with coverage disabled, and most permission, intake, and queue cases are still `todo()`.

Suggested order, which matches the current workflow after install: `npm run check` → `npm run types:check` → Pint → PHPStan → `php artisan test` → (`npm run build` already runs inside `composer setup`). Fail the job on the first non-zero exit. Do not ignore lint or typecheck.

---

## 2. Coverage threshold

- **`--min=70`** is the starting gate for `app/` (as configured in `phpunit.xml` coverage include) once Phase 2 status transitions and the permission matrix are no longer `todo()`. Raise toward **80** after that. Do not turn the gate on while those cases are still todo.
- Include `app/` only. Exclude `vendor/`, `bootstrap/cache/`, `storage/`, `resources/js/` (JS is covered by `types:check`, `check`, and `build`), and generated files.
- Do not lower the threshold to hide a gap. If a new untested permission or status branch would drop coverage, add the allow/deny or transition case instead.
- SQLite CI will not execute Redis/Octane branches; those stay tagged and are not counted against the min until a staging job exists.

To keep coverage output out of a folder named `coverage` at the workspace root (that name is not retained on this box’s `/workspace` snapshot), either disable HTML coverage in CI or write it under a name such as `test-coverage-html/` if an artefact is needed.

---

## 3. What the PHP run must include

- All Pest files under `tests/`.
- `PermissionMatrixTest` generated from `tests/Support/PermissionMap.php` (config completeness can already fail; HTTP allow/deny stays `todo()` until routes exist).
- Auth tests in `tests/Feature/Auth/AuthenticationTest.php` (starter kit login cases plus the QA cases that do not depend on `dashboard.view` or deactivation). The dashboard permission and deactivated-user cases stay `todo()` until those rules exist.
- No test may read the old AMS snapshot or any real client data.

Useful filters for a developer, not a substitute for the full PR job:

```bash
php artisan test --filter=AuthenticationTest
php artisan test --filter=PermissionMatrixTest
php artisan test --group=staging   # expected to skip in CI
```

---

## 4. Staging job (not required on every PR)

When DevOps has staging with MySQL or Postgres, Redis, and several Octane workers, add a separate workflow or post-deploy job:

```bash
php artisan test --group=redis --group=octane --group=staging
```

That job should cover: permission cache reset across workers (`register_octane_reset_listener` + shared Redis cache), one-minute idempotency key replay on a different worker, two-tab / two-counter call of the same ticket, and TV backup-video hash comparison. It is not a replacement for the PR commands in §1.

---

## 5. Local pre-push (recommended)

```bash
php artisan test
npm run types:check
npm run check
npm run build
```

Use the same PHP and Node versions as CI (PHP 8.3 and Node 22 in `.github/workflows/tests.yml`; `composer.json` allows PHP `^8.3`).

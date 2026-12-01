# ams_v2 QA (Phase 0 / 1)

These documents live in `docs/qa/`. The Pest files are merged into the Laravel 13 React starter kit `tests/` directory. `tests/Pest.php` loads `tests/Support/helpers.php` (`require_once`), and that file loads `tests/Support/PermissionMap.php`. The kit’s `tests/Pest.php` and `tests/TestCase.php` were not replaced. The kit’s cases in `tests/Feature/Auth/AuthenticationTest.php` are still there; the QA auth cases were added to the same file.

| Document          | Path                           |
| ----------------- | ------------------------------ |
| Test plan         | `docs/qa/TEST_PLAN.md`         |
| Permission matrix | `docs/qa/PERMISSION_MATRIX.md` |
| Parity reference  | `docs/qa/PARITY_REFERENCE.md`  |
| CI tests          | `docs/qa/CI_TESTS.md`          |
| This note         | `docs/qa/README.md`            |
| Pest skeletons    | `tests/` (merged)              |

`tests/Pest.php` contains:

```php
require_once __DIR__.'/Support/helpers.php';
```

This repo is the Laravel 13 React starter kit (Pest 4). Script names in `CI_TESTS.md` match this kit’s `package.json` and `composer.json`.

Do not put these files under directories named `dist`, `build`, `out`, `target`, or `coverage`. Do not modify the old AMS snapshot at `/workspace/ams/AMS`.

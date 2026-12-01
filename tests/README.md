# Pest skeletons (Phase 0 / 1)

These files are merged into the Laravel 13 React starter kit `tests/` tree. The kit’s `tests/Pest.php`, `tests/TestCase.php`, and starter Auth tests are kept. `tests/Pest.php` loads `tests/Support/helpers.php`, which loads `tests/Support/PermissionMap.php`.

- PHP, Pest 4 syntax (`it()`, `->todo()`, `->with()` datasets, `uses(RefreshDatabase::class)`). The same calls were valid on Pest 3.
- Cases that need code not yet built are marked `->todo()` with a comment naming the phase or open decision. They are valid PHP and must remain collectable by `php artisan test`.
- `Support/PermissionMap.php` is the permission list and route map. `PermissionMatrixTest` reads only that file.
- Do not point these tests at `/workspace/ams/AMS` or any snapshot database.

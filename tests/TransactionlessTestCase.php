<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * On MySQL, skip wrapping the test in a transaction so child processes can
 * see committed rows. On SQLite, keep the usual in-memory transaction so
 * this case does not poison the rest of the suite.
 */
abstract class TransactionlessTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<string|null>
     */
    protected function connectionsToTransact()
    {
        if (config('database.default') !== 'mysql') {
            return [config('database.default')];
        }

        return [];
    }
}

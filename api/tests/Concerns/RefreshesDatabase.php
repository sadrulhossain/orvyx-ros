<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;

/**
 * RefreshDatabase, but the production floor tests start from a database seeded once per run instead of
 * seeding in every test. Each test still runs in a transaction that rolls back to that seeded state; any
 * other test gets a clean migrated database, so seeded rows never leak into it.
 */
trait RefreshesDatabase
{
    use RefreshDatabase {
        refreshTestDatabase as private refreshWithoutSeeding;
    }

    /** Whether the migrated database currently holds the seeded data. */
    private static bool $databaseSeeded = false;

    protected function refreshTestDatabase(): void
    {
        if (self::$databaseSeeded !== $this->wantsSeededDatabase()) {
            RefreshDatabaseState::$migrated = false;
        }

        $this->refreshWithoutSeeding();

        self::$databaseSeeded = $this->wantsSeededDatabase();
    }

    protected function shouldSeed(): bool
    {
        return $this->wantsSeededDatabase();
    }

    public function databaseIsSeeded(): bool
    {
        return self::$databaseSeeded;
    }

    private function wantsSeededDatabase(): bool
    {
        return str_contains(static::class, '\\Feature\\Production\\');
    }
}

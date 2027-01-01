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

    protected function refreshTestDatabase(): void
    {
        if (SeededDatabase::$seeded !== $this->wantsSeededDatabase()) {
            RefreshDatabaseState::$migrated = false;
        }

        $this->refreshWithoutSeeding();

        SeededDatabase::$seeded = $this->wantsSeededDatabase();
    }

    protected function shouldSeed(): bool
    {
        return $this->wantsSeededDatabase();
    }

    public function databaseIsSeeded(): bool
    {
        return SeededDatabase::$seeded;
    }

    private function wantsSeededDatabase(): bool
    {
        return str_contains(static::class, '\\Feature\\Production\\');
    }
}

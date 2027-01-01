<?php

namespace Tests\Concerns;

/** Held outside the trait: a static property of a trait is separate for every test class that uses it. */
final class SeededDatabase
{
    /** Whether the migrated database currently holds the seeded data. */
    public static bool $seeded = false;
}

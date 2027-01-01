<?php

namespace App\Support;

/** Which licensed modules this installation runs (config/licence.php). */
final class Licence
{
    public static function has(string $module): bool
    {
        $needs = config("licence.requires.{$module}");

        if ($needs !== null) {
            return array_filter((array) $needs, fn (string $m) => ! self::has($m)) === [];
        }

        return (bool) config("licence.enabled.{$module}");
    }

    /** Whether a permission's module is switched on. */
    public static function allows(string $permission): bool
    {
        $group = explode('.', $permission)[0];

        foreach ((array) config('licence.permissions') as $module => $groups) {
            if (in_array($group, (array) $groups, true)) {
                return self::has((string) $module);
            }
        }

        return true;
    }
}

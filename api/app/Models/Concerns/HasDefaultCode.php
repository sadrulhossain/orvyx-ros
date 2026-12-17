<?php

namespace App\Models\Concerns;

/** A record saved without a code takes its name, so every size, colour and category can be named by code. */
trait HasDefaultCode
{
    public static function bootHasDefaultCode(): void
    {
        static::saving(function (self $model): void {
            if (blank($model->getAttribute('code'))) {
                $model->setAttribute('code', mb_substr((string) $model->getAttribute('name'), 0, 30));
            }
        });
    }
}

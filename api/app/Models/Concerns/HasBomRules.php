<?php

namespace App\Models\Concerns;

/** How a bill of materials line is counted and rounded. */
trait HasBomRules
{
    protected function initializeHasBomRules(): void
    {
        $this->mergeFillable(['basis', 'rounding', 'by_colour_set', 'notes']);
        $this->mergeCasts(['by_colour_set' => 'boolean']);
    }
}

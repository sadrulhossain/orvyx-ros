<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Shared by a style's bill of materials and an order's planned materials. */
final class Bom
{
    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'lines' => ['present', 'array', 'max:300'],
            'lines.*.material_id' => ['required', 'integer', 'exists:materials,id'],
            'lines.*.colour_id' => ['nullable', 'integer', 'exists:colours,id'],
            'lines.*.size_id' => ['nullable', 'integer', 'exists:sizes,id'],
            'lines.*.consumption' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'lt:1000000'],
            'lines.*.wastage_percent' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'lines.*.basis' => ['nullable', Rule::in(array_keys((array) config('orders.bom_bases')))],
            'lines.*.rounding' => ['nullable', Rule::in(array_keys((array) config('orders.roundings')))],
            'lines.*.by_colour_set' => ['nullable', 'boolean'],
            'lines.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** A material appears once per colour and size. */
    public static function noRepeats(Validator $validator): void
    {
        $seen = [];

        foreach ((array) ($validator->getData()['lines'] ?? []) as $i => $line) {
            $key = self::key((array) $line);

            if (isset($seen[$key])) {
                $validator->errors()->add("lines.{$i}.material_id", 'This material is already listed for the same colour and size.');
            }

            $seen[$key] = true;
        }
    }

    /**
     * Makes the stored lines match the given ones. Each add, change and removal is audited.
     *
     * @param  HasMany<covariant Model, covariant Model>  $relation
     * @param  list<array<string, mixed>>  $lines
     */
    public static function sync(HasMany $relation, array $lines): void
    {
        DB::transaction(function () use ($relation, $lines): void {
            $existing = $relation->get()->keyBy(fn (Model $row) => self::key($row->getAttributes()));
            $wanted = [];
            $hasRules = $relation->getRelated()->isFillable('basis');

            foreach ($lines as $line) {
                $wanted[self::key($line)] = [
                    'material_id' => (int) $line['material_id'],
                    'colour_id' => isset($line['colour_id']) ? (int) $line['colour_id'] : null,
                    'size_id' => isset($line['size_id']) ? (int) $line['size_id'] : null,
                    'consumption' => (string) $line['consumption'],
                    'wastage_percent' => (string) ($line['wastage_percent'] ?? '0'),
                    ...($hasRules ? [
                        'basis' => $line['basis'] ?? 'per_piece',
                        'rounding' => $line['rounding'] ?? 'none',
                        'by_colour_set' => (bool) ($line['by_colour_set'] ?? false),
                        'notes' => $line['notes'] ?? null,
                    ] : []),
                ];
            }

            $existing->diffKeys($wanted)->each->delete();

            foreach ($wanted as $key => $attributes) {
                $row = $existing->get($key);
                $row ? $row->update($attributes) : $relation->create($attributes);
            }
        });
    }

    /** @param  array<string, mixed>  $line */
    private static function key(array $line): string
    {
        return ($line['material_id'] ?? '').'-'.($line['colour_id'] ?? '').'-'.($line['size_id'] ?? '');
    }
}

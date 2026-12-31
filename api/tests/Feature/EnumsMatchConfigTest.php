<?php

use App\Enums\DefectAction;
use App\Enums\MachineStatus;
use App\Enums\StageType;
use App\Enums\StockMovement;

function keysOf(string $enum): array
{
    return collect($enum::cases())->map->value->sort()->values()->all();
}

function sorted(array $keys): array
{
    return collect($keys)->sort()->values()->all();
}

// An enum and the config that labels its keys must not drift apart.
it('has a case for every configured key', function (string $enum, string $config) {
    expect(keysOf($enum))->toBe(sorted(array_keys(config($config))));
})->with([
    [StockMovement::class, 'inventory.movements'],
    [StageType::class, 'process_templates.stage_types'],
    [DefectAction::class, 'production.defect_actions'],
    [MachineStatus::class, 'production.machine_statuses'],
]);

it('has a case for every status of each configured flow', function (string $config) {
    $enum = 'App\\Enums\\'.str(basename(str_replace('.', '/', $config)))->studly().'Status';

    expect(keysOf($enum))->toBe(sorted(array_keys(config($config.(str_starts_with($config, 'statuses.') ? '.states' : '')))));
})->with([
    'statuses.order', 'statuses.quotation', 'statuses.lay', 'statuses.outsourced_job', 'statuses.rework_job', 'statuses.inspection',
    'inventory.flows.requisition', 'inventory.flows.purchase_order', 'inventory.flows.delivery', 'inventory.flows.issue_request',
    'inventory.flows.payment', 'inventory.flows.stock_count', 'inventory.flows.adjustment',
]);

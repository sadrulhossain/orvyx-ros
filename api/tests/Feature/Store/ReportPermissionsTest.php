<?php

use App\Models\Menu;
use Database\Seeders\ReportModuleSeeder;

it('gives every stock report its own permission', function (): void {
    actingAsRole('age-only', ['reports.stock_age']);

    $this->getJson('/api/v1/reports/stock-age')->assertOk();
    $this->getJson('/api/v1/reports/movement')->assertForbidden();
    $this->getJson('/api/v1/reports/valuation')->assertForbidden();
    $this->get('/api/v1/reports/valuation/export')->assertForbidden();
    $this->getJson('/api/v1/reports/nonsense')->assertNotFound();
});

it('gives every production report its own permission', function (): void {
    actingAsRole('quality-only', ['floor_reports.quality']);

    $this->getJson('/api/v1/floor-reports/quality')->assertOk();
    $this->getJson('/api/v1/floor-reports/production')->assertForbidden();
    $this->getJson('/api/v1/floor-reports/nonsense')->assertNotFound();
});

it('seeds one menu entry per report, each behind its own permission', function (): void {
    $this->seed(ReportModuleSeeder::class);

    expect(Menu::query()->whereIn('path', ['/reports/stock-movement', '/reports/stock-age', '/reports/valuation'])->pluck('permission_name')->sort()->values()->all())
        ->toBe(['reports.stock_age', 'reports.stock_movement', 'reports.valuation'])
        ->and(Menu::query()->whereIn('key', ['reports.view', 'floor_reports.view'])->exists())->toBeFalse();
});

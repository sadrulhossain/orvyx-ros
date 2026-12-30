<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Csv;
use App\Support\Money;
use App\Support\OrderOrGeneral;
use App\Support\Reports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /** report => the permission it needs. */
    private const PERMISSIONS = ['movement' => 'reports.stock_movement', 'stock-age' => 'reports.stock_age', 'valuation' => 'reports.valuation'];

    /** report => its columns, also the CSV header. */
    private const COLUMNS = [
        'movement' => ['code', 'material', 'unit', 'opening', 'received', 'issued', 'closing'],
        'stock-age' => ['code', 'material', 'unit', 'days_30', 'days_90', 'days_180', 'older', 'total'],
        'valuation' => ['division', 'ownership', 'value'],
    ];

    /**
     * Stock movement, stock age or valuation
     *
     * `order` (an order id, or `general`) narrows any of them to that stock. `movement` takes `from` and `to` (the current month by default). `valuation` is in stored money units; each report has its own permission (`reports.stock_movement`, `reports.stock_age`, `reports.valuation`).
     *
     * @return array{data: list<array<string, string>>}
     */
    public function show(Request $request, string $report): array
    {
        abort_unless(array_key_exists($report, self::COLUMNS), 404);
        Gate::authorize(self::PERMISSIONS[$report]);

        return ['data' => $this->rows($request, $report)];
    }

    /** Export a report as CSV */
    public function export(Request $request, string $report): StreamedResponse
    {
        abort_unless(array_key_exists($report, self::COLUMNS), 404);
        Gate::authorize(self::PERMISSIONS[$report]);

        $rows = $this->rows($request, $report);
        $columns = array_map(fn (string $c) => $report === 'valuation' && $c === 'value' ? 'value_taka' : $c, self::COLUMNS[$report]);

        if ($report === 'valuation') {
            $rows = array_map(fn (array $row) => [...$row, 'value' => Money::format((int) $row['value'])], $rows);
        }

        return Csv::download("{$report}.csv", $columns, array_map(fn (array $row) => array_values($row), $rows));
    }

    /** @return list<array<string, string>> */
    private function rows(Request $request, string $report): array
    {
        abort_unless(array_key_exists($report, self::COLUMNS), 404);
        $today = now((string) config('inventory.timezone'));
        $scope = OrderOrGeneral::scope($request);

        if ($report === 'valuation') {
            return Reports::valuation($scope);
        }

        if ($report === 'stock-age') {
            return Reports::stockAge($today->toDateString(), $scope);
        }

        $dates = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);

        return Reports::movement($dates['from'] ?? $today->copy()->startOfMonth()->toDateString(), $dates['to'] ?? $today->toDateString(), $scope);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Analytics;
use App\Support\Csv;
use App\Support\FloorReports;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FloorReportController extends Controller
{
    private const MAX_DAYS = 92;

    public function __construct(private readonly FloorReports $reports) {}

    /**
     * A report for a period
     *
     * `report` is `production`, `quality`, `fabric`, `stations` or `rework`; each has its own permission (`floor_reports.<report>`). Without dates: the last 30 days. `order` (an order id) narrows it to that order.
     */
    public function show(Request $request, string $report): JsonResponse
    {
        abort_unless(in_array($report, FloorReports::NAMES, true), 404);
        Gate::authorize("floor_reports.{$report}");
        [$from, $to] = $this->period($request, $report);

        return response()->json(['data' => ['from' => $from, 'to' => $to, ...$this->reports->build($report, $from, $to, $this->order($request))]]);
    }

    /** The same report as CSV */
    public function export(Request $request, string $report): StreamedResponse
    {
        abort_unless(in_array($report, FloorReports::NAMES, true), 404);
        Gate::authorize("floor_reports.{$report}");
        [$from, $to] = $this->period($request, $report);
        $table = $this->reports->build($report, $from, $to, $this->order($request));

        return Csv::download("{$report}-{$from}-{$to}.csv", $table['columns'], $table['rows']);
    }

    private function order(Request $request): ?int
    {
        $data = $request->validate(['order' => ['nullable', 'integer', 'min:1']]);

        return isset($data['order']) ? (int) $data['order'] : null;
    }

    /**
     * Checks the report's name, then reads the period.
     *
     * @return array{string, string}
     */
    private function period(Request $request, string $report): array
    {
        abort_unless(in_array($report, FloorReports::NAMES, true), 404);

        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $to = $data['to'] ?? Analytics::today();
        $from = $data['from'] ?? now()->parse($to)->subDays(29)->format('Y-m-d');
        $days = now()->parse($from)->diffInDays(now()->parse($to), false);

        if ($days < 0 || $days >= self::MAX_DAYS) {
            throw ValidationException::withMessages(['from' => 'Choose a period of up to '.self::MAX_DAYS.' days.']);
        }

        return [$from, $to];
    }
}

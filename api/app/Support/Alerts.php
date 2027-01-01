<?php

namespace App\Support;

use App\Models\Line;
use App\Models\LineStaff;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Tells the people concerned about lines behind target and materials running short. Each matter is told once. */
class Alerts
{
    public function __construct(private readonly Analytics $analytics, private readonly PlannerList $planner) {}

    /** @return int new alerts */
    public function send(): int
    {
        $today = Analytics::today();
        $users = User::query()->whereNull('suspended_at')->get()->filter(fn (User $u) => $u->can('notifications.view'));
        $new = 0;

        $tell = function (Collection $to, string $key, string $template, array $data, string $path) use (&$new): void {
            foreach ($to as $user) {
                if (DB::table('alerts_sent')->insertOrIgnore(['user_id' => $user->id, 'key' => $key, 'created_at' => now()]) === 1) {
                    Notify::send([$user], $template, $data, $path);
                    $new++;
                }
            }
        };

        $lines = Line::query()->with(['section', 'machines'])->where('active', true)->get();
        $staff = LineStaff::query()->get()->groupBy('line_id');
        $everywhere = $users->filter(fn (User $u) => $u->can('analytics.view') && $u->can('floor_tracking.all_lines'));

        foreach ($this->analytics->lines($lines, $today) as $line) {
            if (! $line['behind'] || $line['hours_worked'] < (int) config('production.alert_after_hours')) {
                continue;
            }

            $assigned = $users->whereIn('id', $staff->get($line['id'])?->pluck('user_id')->all() ?? []);
            $tell($everywhere->merge($assigned)->unique('id'), "behind:{$today}:{$line['id']}", 'alert.behind',
                ['line' => $line['code'], 'percent' => $line['attainment']], '/live');
        }

        $buyers = $users->filter(fn (User $u) => $u->can('issue_requests.create'));

        foreach ($this->planner->shortages($today) as $short) {
            $tell($buyers, "shortage:{$short->order_id}:{$short->material_id}:{$short->need_by}", 'alert.shortage',
                ['order' => $short->order_number, 'material' => $short->material, 'quantity' => "{$short->short} {$short->unit}", 'date' => $short->need_by], '/shortages');
        }

        if (Licence::has('sampling')) {
            $watchers = User::query()->whereNull('suspended_at')->get()->filter(fn (User $u) => $u->can('sampling.lc'));

            foreach (Sampling::dueCredits() as $credit) {
                $date = $credit->getAttribute('shipment_deadline')->format('Y-m-d');
                $tell($watchers, "lc:{$credit->id}:{$date}", 'alert.lc_deadline',
                    ['lc' => (string) $credit->getAttribute('number'), 'order' => (string) Order::query()->find($credit->getAttribute('order_id'))?->getAttribute('number'), 'date' => $date], "/sampling/{$credit->getAttribute('order_id')}");
            }
        }

        return $new;
    }
}

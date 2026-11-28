<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReportProConversion extends Command
{
    protected $signature = 'pro:conversion-report {--days=30 : Rolling reporting window in days}';

    protected $description = 'Report Pro checkout activity and compare the free application test groups';

    public function handle(): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($days === false) {
            $this->error('The reporting window must be a positive whole number of days.');

            return self::FAILURE;
        }

        $since = now()->subDays($days);
        $events = DB::table('pro_conversion_events')->where('created_at', '>=', $since);

        $this->info("Pro conversion over the last {$days} days");
        $this->table(['Event', 'Events', 'Distinct visitors'], (clone $events)
            ->selectRaw('event, COUNT(*) as events, COUNT(DISTINCT visitor) as visitors')
            ->groupBy('event')->orderBy('event')->get()->map(fn ($row) => (array) $row)->all());

        $payments = Payment::query()->where('purpose', 'subscription')->where('gateway', 'mpesa')
            ->where('created_at', '>=', $since);
        $statuses = (clone $payments)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $this->table(['M-Pesa subscription attempts', 'Count'], [
            ['Pending', $statuses['pending'] ?? 0],
            ['Failed', $statuses['failed'] ?? 0],
            ['Completed', $statuses['completed'] ?? 0],
        ]);

        $exposures = (clone $events)->where('event', 'experiment_view')
            ->selectRaw('variant, visitor, MIN(created_at) as first_view')
            ->groupBy('variant', 'visitor')->get()->groupBy('variant');
        $completions = (clone $payments)->where('status', 'completed')
            ->get(['payload', 'created_at'])->groupBy('payload.conversion_variant');

        $rows = [];
        foreach (['control', 'free'] as $variant) {
            $visitors = $exposures->get($variant, collect())->pluck('first_view', 'visitor');
            $clickers = (clone $events)->where('variant', $variant)->where('event', 'experiment_click')
                ->distinct()->pluck('visitor')->filter(fn ($visitor) => $visitors->has($visitor))->count();
            $buyers = $completions->get($variant, collect())
                ->filter(fn (Payment $payment) => $visitors->has($payment->payload['conversion_visitor'])
                    && $payment->created_at->gte($visitors[$payment->payload['conversion_visitor']]))
                ->unique('payload.conversion_visitor')->count();

            $total = $visitors->count();
            $rows[] = [
                $variant,
                $total,
                $clickers,
                $total ? number_format(100 * $clickers / $total, 2).'%' : '—',
                $buyers,
                $total ? number_format(100 * $buyers / $total, 2).'%' : '—',
            ];
        }

        $this->table(['Group', 'Exposed visitors', 'Application clickers', 'Click rate', 'Paid visitors', 'Paid rate'], $rows);

        return self::SUCCESS;
    }
}

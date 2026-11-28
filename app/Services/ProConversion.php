<?php

namespace App\Services;

use App\Models\JobListing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProConversion
{
    public function eligible(JobListing $job): bool
    {
        return $job->kenya_friendly
            && $job->origin !== 'employer'
            && filled($job->company)
            && $job->posted_at?->betweenIncluded(now()->subDays(7), now())
            && $job->isDirectAts();
    }

    public function variant(bool $assign = false): ?string
    {
        $percentage = (int) config('jobs.free_application_test_percentage');
        if ($percentage <= 0) {
            return null;
        }

        if ($assign && ! session()->has('pro_conversion.variant')) {
            session()->put('pro_conversion.variant', random_int(1, 100) <= $percentage ? 'free' : 'control');
        }

        return session('pro_conversion.variant');
    }

    public function visitor(): string
    {
        if (! session()->has('pro_conversion.visitor')) {
            session()->put('pro_conversion.visitor', (string) Str::uuid());
        }

        return session('pro_conversion.visitor');
    }

    public function record(string $event): void
    {
        if (auth()->user()?->isAdmin()) {
            return;
        }

        rescue(fn () => DB::table('pro_conversion_events')->insert([
            'visitor' => $this->visitor(),
            'variant' => $this->variant(),
            'event' => $event,
            'created_at' => now(),
        ]));
    }
}

<?php

use App\Services\GoogleIndexingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Replaces the Next.js version's lazy "sync on request if stale" pattern —
// cPanel's Cron Jobs tool runs `php artisan schedule:run` every minute.
// Uses Schedule::call() to run in-process via Artisan::call() because cPanel/shared
// hosting environments disable `proc_open`, which crashes Symfony's Process component.
Schedule::call(function () {
    Artisan::call('jobs:sync', ['--notify-pro' => true]);
})
    ->name('jobs:sync')
    ->hourly()
    ->onOneServer()
    ->withoutOverlapping();

// Automatically sends daily personalized job matches digest to all registered users every morning
// at 8:00 AM East Africa Time (05:00 UTC)
Schedule::call(function () {
    Artisan::call('jobs:send-digest');
})
    ->name('jobs:send-digest')
    ->dailyAt('05:00')
    ->onOneServer()
    ->withoutOverlapping();

// Automatically sends FlexJobs-style follow-up emails ("Still thinking about finding a remote job?")
// to non-subscribed users who registered or completed their trial
Schedule::call(function () {
    Artisan::call('email:send-follow-ups');
})
    ->name('email:send-follow-ups')
    ->dailyAt('06:00')
    ->onOneServer()
    ->withoutOverlapping();

// Process queued jobs (like broadcast emails) in background without blocking web requests
Schedule::call(function () {
    Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 50]);
})
    ->name('queue:work')
    ->everyMinute()
    ->withoutOverlapping();

// Automatically pushes latest job URLs directly to Google Indexing API daily
Schedule::call(function () {
    if (app(GoogleIndexingService::class)->isConfigured()) {
        Artisan::call('seo:google-index', ['--limit' => 150]);
    }
})
    ->name('seo:google-index')
    ->dailyAt('04:00')
    ->onOneServer()
    ->withoutOverlapping();

// Automatically submits updated URLs to IndexNow (Bing, Yahoo, Naver, Seznam) daily
Schedule::call(function () {
    Artisan::call('seo:indexnow', ['--limit' => 100]);
})
    ->name('seo:indexnow')
    ->dailyAt('04:30')
    ->onOneServer()
    ->withoutOverlapping();

// Automatically verifies paid survey platforms and pings Google/IndexNow for fresh indexing
Schedule::call(function () {
    Artisan::call('surveys:sync', ['--notify' => true]);
})
    ->name('surveys:sync')
    ->dailyAt('05:30')
    ->onOneServer()
    ->withoutOverlapping();

// Automatically publishes 3 weekly high-yield SEO/AEO/GEO journal articles
// on Monday, Wednesday, and Friday at 10:00 AM East Africa Time (07:00 UTC)
Schedule::call(function () {
    Artisan::call('journal:publish-scheduled');
})
    ->name('journal:publish-scheduled')
    ->days([1, 3, 5])
    ->at('07:00')
    ->onOneServer()
    ->withoutOverlapping();

// Automatically broadcasts top verified remote jobs to the Telegram channel/group
// 5 times daily at peak East Africa Time (UTC+3) engagement hours:
// 1. 08:00 AM EAT (05:00 UTC) - Morning Commute Drop
// 2. 11:00 AM EAT (08:00 UTC) - Mid-Morning Workday Drop
// 3. 02:00 PM EAT (11:00 UTC) - Afternoon Lunch Break Drop
// 4. 05:00 PM EAT (14:00 UTC) - Evening Rush Hour Drop
// 5. 08:00 PM EAT (17:00 UTC) - Prime Time Evening Drop
$telegramBroadcastHoursUtc = ['05:00', '08:00', '11:00', '14:00', '17:00'];
foreach ($telegramBroadcastHoursUtc as $utcTime) {
    Schedule::call(function () {
        Artisan::call('telegram:broadcast-jobs', ['--limit' => 5]);
    })
        ->name("telegram:broadcast-jobs-{$utcTime}")
        ->dailyAt($utcTime)
        ->onOneServer()
        ->withoutOverlapping();
}

Schedule::call(function (): bool {
    $exitCode = Artisan::call('seo:gsc-report', ['--compare' => true, '--days' => 7]);
    Log::log($exitCode === 0 ? 'info' : 'warning', 'Weekly Google Search Console comparison', [
        'report' => Artisan::output(),
    ]);

    return $exitCode === 0;
})
    ->name('seo:gsc-weekly')
    ->weeklyOn(1, '06:30')
    ->onOneServer()
    ->withoutOverlapping();

<?php

namespace App\Jobs;

use App\Models\JobListing;
use App\Services\GoogleIndexingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class NotifyGoogleOfRemovedJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [120, 900, 3600, 86400];

    public function __construct(public string $listingId) {}

    public function handle(GoogleIndexingService $indexing): void
    {
        if (! $indexing->isConfigured() || JobListing::whereKey($this->listingId)->exists()) {
            return;
        }

        $baseUrl = rtrim(config('site.url'), '/');
        $result = $indexing->publishUrl("{$baseUrl}/jobs/{$this->listingId}", 'URL_DELETED');

        if ($result['success']) {
            return;
        }

        if ($result['status'] === 0 || $result['status'] === 429 || $result['status'] >= 500) {
            throw new RuntimeException('Google Indexing API removal request failed: '.$result['message']);
        }

        Log::warning('Google rejected a job removal notification', [
            'id' => $this->listingId,
            'status' => $result['status'],
            'message' => $result['message'],
        ]);
    }
}

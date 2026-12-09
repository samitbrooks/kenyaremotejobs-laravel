<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Services\ProConversion;
use App\Support\Audience;
use App\Support\JobCategorySeo;
use App\Support\Matching;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JobsController extends Controller
{
    private const PAGE_SIZE = 20;

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $tag = trim((string) $request->query('tag', ''));
        $remoteType = trim((string) $request->query('remoteType', ''));
        $kenyaFriendly = $request->query('kenyaFriendly') === 'true';
        $freeOnly = $request->query('freeOnly') === 'true';
        $onlineWorkOnly = $request->query('onlineWork') === 'true';
        $directApplyOnly = $request->query('directApply') === 'true';
        $audience = in_array($request->query('audience'), Audience::ORDER, true)
            ? $request->query('audience')
            : null;
        $page = filter_var($request->query('page', 1), FILTER_VALIDATE_INT);
        abort_if($page === false || $page < 1, 404);

        // 301 permanent redirect category queries to their dedicated programmatic SEO landing page
        // (Transfers search impressions, resolves canonical clash, and boosts organic rankings)
        if ($q !== '' && $tag === '' && $remoteType === '' && ! $kenyaFriendly && ! $freeOnly && ! $audience && ! $onlineWorkOnly && ! $directApplyOnly && $page === 1) {
            $matchedCategorySlug = JobCategorySeo::findSlugForQuery($q);
            if ($matchedCategorySlug) {
                return redirect()->route('jobs.category', ['slug' => $matchedCategorySlug], 301);
            }
        }

        $profile = Matching::profileFor($request->cookie(Matching::COOKIE_NAME), $request->user());
        $sortByMatch = $request->query('sort') === 'match' && $profile !== null;

        $query = JobListing::visible();

        $totalKenyaFriendly = (clone $query)->where('kenya_friendly', true)->count();
        $totalFree = (clone $query)->where('origin', 'employer')->count();

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('title', 'like', "%{$q}%")
                    ->orWhere('company', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
                    ->orWhere('tags', 'like', "%{$q}%");
            });
        }

        if ($tag !== '') {
            $query->whereJsonContains('tags', $tag);
        }

        if ($remoteType !== '') {
            $query->where('remote_type', 'like', "%{$remoteType}%");
        }

        if ($kenyaFriendly) {
            $query->where('kenya_friendly', true);
        }

        if ($freeOnly) {
            $query->where('origin', 'employer');
        }

        if ($audience) {
            $query->whereJsonContains('audience_segments', $audience);
        }

        $candidates = $query->get();
        if ($onlineWorkOnly) {
            $candidates = $candidates->filter(fn (JobListing $job): bool => $job->isAccessibleOnlineWork());
        }
        if ($directApplyOnly) {
            $candidates = $candidates->filter(fn (JobListing $job): bool => $job->isDirectAts());
        }
        $total = $candidates->count();
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        abort_if($page > $totalPages, 404);

        $ranked = $sortByMatch
            ? $candidates->sortByDesc(fn (JobListing $job): int => Matching::computeMatchPercent($profile, $job->only(['tags', 'title', 'description'])))
            : $candidates->sortByDesc(fn (JobListing $job): array => [
                $job->accessibilityScore(),
                $job->posted_at?->timestamp ?? 0,
            ]);
        $jobs = $ranked->slice(($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE)->values();

        $tags = JobListing::pluck('tags')
            ->flatten()
            ->filter(fn ($t) => trim((string) $t) !== '')
            ->map(fn ($t) => trim($t))
            ->unique()
            ->sort()
            ->values();

        $user = $request->user();
        $unlockedIds = $user && ! $user->hasActiveAccess()
            ? $user->jobUnlocks()->pluck('job_listing_id')->flip()
            : null;

        $isUnlocked = fn (JobListing $job) => (bool) (
            $user?->hasActiveAccess()
            || ($unlockedIds && $unlockedIds->has($job->id))
        );

        $matchPercent = $profile
            ? fn (JobListing $job) => Matching::computeMatchPercent($profile, $job->only(['tags', 'title', 'description']))
            : fn () => null;

        return view('jobs.index', [
            'jobs' => $jobs,
            'tags' => $tags,
            'total' => $total,
            'totalKenyaFriendly' => $totalKenyaFriendly,
            'totalFree' => $totalFree,
            'page' => $page,
            'totalPages' => $totalPages,
            'q' => $q,
            'tag' => $tag,
            'remoteType' => $remoteType,
            'kenyaFriendly' => $kenyaFriendly,
            'freeOnly' => $freeOnly,
            'onlineWorkOnly' => $onlineWorkOnly,
            'directApplyOnly' => $directApplyOnly,
            'audience' => $audience,
            'sortByMatch' => $sortByMatch,
            'noindex' => $q !== '' || $tag !== '' || $remoteType !== '' || $kenyaFriendly
                || $freeOnly || $onlineWorkOnly || $directApplyOnly || $request->query('sort') === 'match',
            'hasProfile' => (bool) $profile,
            'isUnlocked' => $isUnlocked,
            'matchPercent' => $matchPercent,
        ]);
    }

    public function show(Request $request, string $id, ProConversion $conversion)
    {
        $user = $request->user();
        $admin = (bool) $user?->isAdmin();

        $job = JobListing::find($id);

        if (! $job) {
            $activeJobs = JobListing::visible()->latest('posted_at')->take(6)->get();

            return response()->view('jobs.expired', [
                'activeJobs' => $activeJobs,
                'requestedId' => $id,
            ], 410);
        }

        $isExpired = ! $admin && ! $job->isCurrentlyVisible();

        $isEarlyAccess = ! $isExpired && $job->isEarlyAccess();
        $hasAccess = $this->hasApplicationAccess($request, $job);
        $isExperimentListing = ! $isExpired && $conversion->eligible($job);
        $variant = $isExperimentListing ? $conversion->variant(! $hasAccess && ! $admin) : null;
        $isFreeApplication = $variant === 'free';
        $canApply = ! $isExpired && ($hasAccess || $isFreeApplication);

        if (! $isExpired) {
            $conversion->record('job_view');
        }
        if ($variant && ! $hasAccess) {
            $conversion->record('experiment_view');
        }

        $profile = Matching::profileFor($request->cookie(Matching::COOKIE_NAME), $request->user());
        $matchPercent = $profile ? Matching::computeMatchPercent($profile, $job->only(['tags', 'title', 'description'])) : null;

        $firstTag = is_array($job->tags) && ! empty($job->tags) ? $job->tags[0] : null;
        $relatedQuery = JobListing::visible()->where('id', '!=', $job->id);

        $relatedJobs = $firstTag
            ? (clone $relatedQuery)->whereJsonContains('tags', $firstTag)->latest('posted_at')->take(3)->get()
            : collect();

        if ($relatedJobs->isEmpty()) {
            $relatedJobs = (clone $relatedQuery)->latest('posted_at')->take(3)->get();
        }

        $unlockedIds = $user && ! $user->hasActiveAccess()
            ? $user->jobUnlocks()->pluck('job_listing_id')->flip()
            : null;

        $isUnlocked = fn (JobListing $j) => (bool) (
            $user?->hasActiveAccess()
            || ($unlockedIds && $unlockedIds->has($j->id))
        );

        return view('jobs.show', [
            'job' => $job,
            'canApply' => $canApply,
            'isFreeApplication' => $isFreeApplication,
            'isEarlyAccess' => $isEarlyAccess,
            'isExpired' => $isExpired,
            'matchPercent' => $matchPercent,
            'relatedJobs' => $relatedJobs,
            'isUnlocked' => $isUnlocked,
        ]);
    }

    public function apply(Request $request, string $id, ProConversion $conversion): RedirectResponse
    {
        $job = JobListing::findOrFail($id);
        abort_unless($job->isCurrentlyVisible() || $request->user()?->isAdmin(), 404);

        $isExperimentListing = $conversion->eligible($job) && $conversion->variant() !== null;
        abort_unless(
            $this->hasApplicationAccess($request, $job)
                || ($isExperimentListing && $conversion->variant() === 'free'),
            403,
        );

        $url = $job->directApplyUrl();
        abort_unless(in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true), 404);

        $conversion->record('application_click');
        if ($isExperimentListing) {
            $conversion->record('experiment_click');
        }

        return redirect()->away($url, 302, ['Cache-Control' => 'private, no-store']);
    }

    private function hasApplicationAccess(Request $request, JobListing $job): bool
    {
        $user = $request->user();

        return (bool) ($user?->hasActiveAccess()
            || ($user && $user->jobUnlocks()->where('job_listing_id', $job->id)->exists()));
    }
}

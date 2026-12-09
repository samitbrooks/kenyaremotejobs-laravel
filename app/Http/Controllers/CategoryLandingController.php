<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Support\JobCategorySeo;
use App\Support\Matching;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryLandingController extends Controller
{
    private const PAGE_SIZE = 20;

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        if ($slug === 'online-jobs-for-students-kenya') {
            return redirect()->route('jobs.category', [...$request->query(), 'slug' => 'student-jobs-kenya'], 301);
        }

        $category = JobCategorySeo::find($slug);

        if (! $category) {
            abort(404);
        }

        $query = JobListing::visible()->where('kenya_friendly', true);

        if ($slug === 'student-jobs-kenya') {
            $query->whereJsonContains('audience_segments', 'students');
        } else {
            $searchTerms = $category['search_terms'];
            $searchDescriptions = ! in_array($slug, [
                'ai-training-annotation-kenya', 'entry-level-kenya', 'customer-support-kenya',
            ], true);

            $query->where(function (Builder $query) use ($searchTerms, $searchDescriptions): void {
                foreach ($searchTerms as $term) {
                    $query->orWhere('title', 'like', "%{$term}%")
                        ->orWhere('tags', 'like', "%{$term}%");

                    if ($searchDescriptions) {
                        $query->orWhere('description', 'like', "%{$term}%");
                    }
                }
            });
        }

        $totalJobs = (clone $query)->count();

        $page = filter_var($request->query('page', 1), FILTER_VALIDATE_INT);
        $totalPages = max(1, (int) ceil($totalJobs / self::PAGE_SIZE));
        abort_if($page === false || $page < 1 || $page > $totalPages, 404);

        $jobs = (clone $query)->latest('posted_at')->get()
            ->sortByDesc(fn (JobListing $job): int => $job->accessibilityScore())
            ->slice(($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE)->values();

        $allCategories = collect(JobCategorySeo::all())->except([$slug, 'online-jobs-for-students-kenya'])->values()->all();

        $user = $request->user();
        $unlockedIds = $user && ! $user->hasActiveAccess()
            ? $user->jobUnlocks()->pluck('job_listing_id')->flip()
            : null;

        $isUnlocked = fn (JobListing $job) => (bool) (
            $user?->hasActiveAccess()
            || ($unlockedIds && $unlockedIds->has($job->id))
        );

        $profile = Matching::profileFor($request->cookie(Matching::COOKIE_NAME), $request->user());
        $matchPercent = $profile
            ? fn (JobListing $job) => Matching::computeMatchPercent($profile, $job->only(['tags', 'title', 'description']))
            : fn () => null;

        return view('jobs.category', [
            'category' => $category,
            'jobs' => $jobs,
            'totalJobs' => $totalJobs,
            'page' => $page,
            'totalPages' => $totalPages,
            'allCategories' => $allCategories,
            'isUnlocked' => $isUnlocked,
            'matchPercent' => $matchPercent,
        ]);
    }
}

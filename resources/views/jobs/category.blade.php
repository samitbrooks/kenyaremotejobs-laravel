@php
    $page = $page ?? 1;
    $totalPages = $totalPages ?? 1;
    $canonicalUrl = $page > 1 ? url('/remote-jobs/'.$category['slug']).'?page='.$page : url('/remote-jobs/'.$category['slug']);

    $buildPageHref = function (int $targetPage) use ($category) {
        return $targetPage > 1
            ? url('/remote-jobs/'.$category['slug']).'?page='.$targetPage
            : url('/remote-jobs/'.$category['slug']);
    };

    $pageItems = [];
    $window = 1;
    $prevShown = null;
    for ($p = 1; $p <= $totalPages; $p++) {
        if ($p === 1 || $p === $totalPages || abs($p - $page) <= $window) {
            if ($prevShown !== null && $p - $prevShown > 1) {
                $pageItems[] = '…';
            }
            $pageItems[] = $p;
            $prevShown = $p;
        }
    }
@endphp

<x-layouts.app
    :title="$category['title']"
    :description="$category['meta_description']"
    :canonical="$canonicalUrl"
>
    <script type="application/ld+json">{!! \App\Support\Seo::categoryPageJsonLd($category['title'], $category['meta_description'], $canonicalUrl, $category['faqs'], $jobs) !!}</script>

    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-xs text-foreground/50">
            <a href="{{ url('/') }}" class="hover:text-foreground">Home</a>
            <span>&rsaquo;</span>
            <a href="{{ url('/jobs') }}" class="hover:text-foreground">Remote Jobs</a>
            <span>&rsaquo;</span>
            <span class="font-medium text-foreground/80">{{ $category['name'] }}</span>
        </nav>

        {{-- Category Hero --}}
        <x-reveal class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-10 shadow-sm">
            <div class="max-w-3xl">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#eef0fe] border border-[#c7ccfb] px-3.5 py-1 text-xs font-bold text-[#3444da]">
                        <x-icon name="sparkle" class="h-3.5 w-3.5 text-[#3444da]" />
                        {{ $category['badge'] }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#eef0fe] border border-[#c7ccfb] px-3.5 py-1 text-xs font-semibold text-[#3444da]">
                        <x-icon name="check" class="h-3.5 w-3.5 text-[#3444da]" />
                        Verified for Kenya &amp; EAT Timezone
                    </span>
                </div>

                <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    {{ $category['h1'] }}
                </h1>

                <p class="mt-4 text-base leading-relaxed text-slate-600 sm:text-lg font-normal">
                    {{ $category['intro'] }}
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-4 text-sm">
                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 px-5 py-3 shadow-2xs">
                        <span class="block text-xs font-medium text-slate-500">Typical Compensation</span>
                        <strong class="font-bold text-[#3444da]">{{ $category['salary_range'] }}</strong>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 px-5 py-3 shadow-2xs">
                        <span class="block text-xs font-medium text-slate-500">Open Positions</span>
                        <strong class="font-bold text-slate-900">{{ $totalJobs }} Active Listings</strong>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/60 px-5 py-3 shadow-2xs">
                        <span class="block text-xs font-medium text-slate-500">Location Reality</span>
                        <strong class="font-bold text-slate-900">No US/EU Visa Needed</strong>
                    </div>
                </div>
            </div>
        </x-reveal>

        {{-- Matching Jobs Section --}}
        <section class="mt-12">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-900 sm:text-2xl">
                        Open {{ $category['name'] }} Positions
                    </h2>
                    <p class="mt-0.5 text-sm text-slate-600">
                        Real-time listings from global companies that hire remote talent living in Kenya.
                    </p>
                </div>
                <a href="{{ route('jobs.index', ['kenyaFriendly' => 'true']) }}" class="text-sm font-semibold text-[#3444da] hover:underline">
                    Browse jobs open to Kenya &rarr;
                </a>
            </div>

            @if ($jobs->isEmpty())
                <p class="mt-8 rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500">
                    There are no open {{ $category['name'] }} listings right now. Explore related categories below.
                </p>
            @else
                <div class="mt-6 space-y-3">
                    @foreach ($jobs as $i => $job)
                        <x-reveal :delay="min($i, 8) * 40">
                            <x-job-card :job="$job" :unlocked="$isUnlocked($job)" :match-percent="$matchPercent($job)" />
                        </x-reveal>
                    @endforeach
                </div>
            @endif

            @if ($totalPages > 1)
                <div class="mt-10 flex flex-wrap items-center justify-center gap-2">
                    @if ($page > 1)
                        <a href="{{ $buildPageHref($page - 1) }}" class="btn-pop rounded-full border border-slate-200/80 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-2xs hover:bg-[#eef0fe] hover:border-[#3444da] hover:text-[#3444da] transition" aria-label="Previous page">
                            &larr; Prev
                        </a>
                    @endif

                    @foreach ($pageItems as $item)
                        @if ($item === '…')
                            <span class="px-2 text-sm text-slate-400" aria-hidden="true">&hellip;</span>
                        @else
                            <a
                                href="{{ $buildPageHref($item) }}"
                                @if ($item === $page) aria-current="page" @endif
                                class="btn-pop rounded-full px-4 py-2 text-sm font-bold transition {{ $item === $page ? 'bg-[#3444da] text-white shadow-sm shadow-[#3444da]/20' : 'border border-slate-200/80 bg-white text-slate-700 shadow-2xs hover:bg-[#eef0fe] hover:border-[#3444da] hover:text-[#3444da]' }}"
                            >
                                {{ $item }}
                            </a>
                        @endif
                    @endforeach

                    @if ($page < $totalPages)
                        <a href="{{ $buildPageHref($page + 1) }}" class="btn-pop rounded-full border border-slate-200/80 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-2xs hover:bg-[#eef0fe] hover:border-[#3444da] hover:text-[#3444da] transition" aria-label="Next page">
                            Next &rarr;
                        </a>
                    @endif
                </div>
            @endif
        </section>

        {{-- Frequently Asked Questions for this category (SEO Anchor + User Help) --}}
        @if (! empty($category['faqs']))
            <section class="mt-16 rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 shadow-sm">
                <div class="max-w-3xl">
                    <span class="text-xs font-bold uppercase tracking-wider text-[#3444da]">Got Questions?</span>
                    <h2 class="mt-1 text-2xl font-bold text-slate-900 sm:text-3xl">Frequently Asked Questions</h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Common questions about finding and working in remote {{ strtolower($category['name']) }} roles from Kenya.
                    </p>

                    <div class="mt-8 space-y-6">
                        @foreach ($category['faqs'] as $faq)
                            <div class="border-b border-slate-100 pb-6 last:border-b-0 last:pb-0">
                                <h3 class="text-base font-bold text-slate-900 sm:text-lg">
                                    {{ $faq['question'] }}
                                </h3>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                    {{ $faq['answer'] }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Cross-Linking: Explore Other Popular Remote Roles in Kenya --}}
        <section class="mt-14">
            <h2 class="text-xl font-bold text-slate-900">Explore Other Remote Roles in Kenya</h2>
            <p class="mt-1 text-sm text-slate-600">Browse other high-demand remote job categories hiring East African talent.</p>

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($allCategories as $cat)
                    <a
                        href="{{ url('/remote-jobs/'.$cat['slug']) }}"
                        class="group rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs transition duration-200 hover:-translate-y-0.5 hover:border-[#3444da]/50 hover:shadow-md"
                    >
                        <span class="text-xs font-semibold text-[#3444da]">{{ $cat['badge'] }}</span>
                        <h3 class="mt-1 text-sm font-bold text-slate-900 group-hover:text-[#3444da]">
                            {{ $cat['name'] }} Jobs
                        </h3>
                        <p class="mt-1 text-xs text-slate-500 line-clamp-2">
                            {{ $cat['meta_description'] }}
                        </p>
                    </a>
                @endforeach
            </div>
        </section>
    </div>
</x-layouts.app>

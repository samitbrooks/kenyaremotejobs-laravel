@php
    $redactor = app(\App\Services\Redactor::class);
    $plainDescription = \App\Support\Format::stripHtml($job->description ?? '');
    $visibleTags = $job->tags ?? [];
    $rawDescriptionBlocks = \App\Support\DescriptionBlocks::parse($job->description ?? '');
    $descriptionBlocks = $rawDescriptionBlocks
        ? \App\Support\DescriptionBlocks::redact($rawDescriptionBlocks, $job->company)
        : null;
    $displayPlainDescription = $redactor->redactEmployerIdentity($plainDescription, $job->company);
    $hourly = \App\Support\SalaryEstimate::estimateHourlyUsd($job->annual_salary_usd, $job->salary);
    $hourlyFormatted = \App\Support\SalaryEstimate::formatHourly($hourly);
    $displayCompany = $isFreeApplication ? $job->company : '';
    $title = $job->title." — Remote Job".($job->kenya_friendly ? ' (Kenya-Friendly)' : '');
    $jobPosting = $isExpired ? null : \App\Support\Seo::jobPostingJsonLd($job, $isFreeApplication);
    $preview = \App\Support\Format::truncate($plainDescription, 155);
@endphp

<x-layouts.app :title="$title" :description="$preview" :canonical="url('/jobs/'.$job->id)" :noindex="$isExpired">
    @if ($jobPosting !== null)
        <script type="application/ld+json">{!! $jobPosting !!}</script>
    @endif
    <script type="application/ld+json">{!! \App\Support\Seo::breadcrumbJsonLd($job) !!}</script>

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        @if ($isExpired)
            <div class="mb-5 rounded-2xl border border-amber-300 bg-amber-50/95 p-4 text-amber-950 shadow-xs flex items-start gap-3">
                <x-icon name="warning" class="h-5 w-5 text-amber-600 shrink-0" />
                <div>
                    <h2 class="text-sm font-bold text-amber-900">This job posting has reached its deadline and is closed</h2>
                    <p class="mt-0.5 text-xs text-amber-800 leading-relaxed">
                        This role was listed over 30 days ago and is no longer accepting new applications. Browse active opportunities open to Kenyan candidates below.
                    </p>
                </div>
            </div>
        @endif

        @if (! $isExpired && auth()->user()?->onTrial())
            <div class="mb-4 rounded-2xl border border-[#c7ccfb] bg-[#eef0fe]/80 p-3.5 shadow-xs flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 text-xs text-slate-800 font-semibold">
                    <span class="inline-flex h-2 w-2 rounded-full bg-[#3444da] animate-pulse shrink-0"></span>
                    <span><strong>24-Hour Free Pass Active:</strong> Access to application links and career tools. Expires in {{ auth()->user()->trialRemainingHuman() }}.</span>
                </div>
                <a href="{{ route('pricing') }}" class="btn-pop rounded-lg bg-[#3444da] px-3.5 py-1 text-xs font-bold text-white hover:bg-[#2633bf] shadow-2xs transition">
                    Keep Access with Pro &rarr;
                </a>
            </div>
        @endif

        <a href="{{ url('/jobs') }}" class="text-sm font-semibold text-[#3444da] hover:underline">&larr; Back to all jobs</a>

        <x-reveal>
            <div class="mt-4 flex items-start gap-4">
                <x-company-logo :company="$displayCompany" :size="64" />
                <div class="min-w-0 flex-1">
                    <h1 class="text-2xl font-semibold sm:text-3xl text-slate-900 tracking-tight">{{ $job->title }}</h1>
                    @if ($isFreeApplication)
                        <p class="mt-1 font-semibold text-slate-700">{{ $displayCompany }}</p>
                    @endif
                    <div class="flex items-center gap-2 mt-1.5 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                            <x-icon name="shield" class="h-4 w-4 text-[#3444da]" />
                            <span>Verified Direct Employer</span>
                            <span class="rounded bg-[#eef0fe] border border-[#c7ccfb] px-1.5 py-0.2 text-[9px] font-semibold uppercase tracking-wider text-[#3444da]">Vetted</span>
                        </span>
                        @if ($isExpired)
                            <span>&middot; <span class="text-amber-800 font-semibold">Archived Posting</span></span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                @if ($isExpired)
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 border border-slate-300 px-3.5 py-1 text-xs font-semibold text-slate-600">
                        Position Closed
                    </span>
                @elseif ($isEarlyAccess)
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200/80 px-3.5 py-1 text-xs font-semibold text-amber-900">
                        <x-icon name="sparkle" class="h-3.5 w-3.5 text-amber-600" /> Recently posted
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100/90 border border-slate-200/70 px-3.5 py-1 text-xs font-medium text-slate-700">
                        <x-icon name="check" class="h-3.5 w-3.5 text-[#3444da]" /> Open to Apply
                    </span>
                @endif
                @if (is_int($matchPercent))
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#eef0fe] border border-[#c7ccfb] px-3.5 py-1 text-xs font-bold text-[#3444da]">
                        <x-icon name="sparkle" class="h-3.5 w-3.5 text-[#3444da]" /> {{ $matchPercent }}% match for you
                    </span>
                @endif
                @if ($hourlyFormatted)
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#eef0fe] border border-[#c7ccfb] px-3.5 py-1 text-xs font-semibold text-slate-900" title="Estimated rate per hour in USD">
                        <x-icon name="coin" class="h-3.5 w-3.5 text-[#3444da]" /> {{ $hourlyFormatted }}
                    </span>
                @endif
                @if ($job->kenya_friendly)
                    <x-kenya-badge />
                @endif
                @if ($job->origin === 'employer')
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#eef0fe] border border-[#c7ccfb] px-3.5 py-1 text-xs font-bold text-[#3444da]">
                        <x-icon name="announce" class="h-3.5 w-3.5 text-[#3444da]" /> Direct employer listing
                    </span>
                @endif
                <span class="text-sm font-medium text-slate-500">{{ $job->remote_type }}</span>
                <span class="text-sm font-medium text-slate-500">&middot; {{ $redactor->redactEmployerIdentity($job->location, $job->company) }}</span>
                @if ($job->salary)
                    <span class="text-sm font-medium text-slate-500">&middot; {{ $job->salary }}</span>
                @endif
                <span class="text-sm font-medium text-slate-400">&middot; Posted {{ \App\Support\Format::timeAgo($job->posted_at) }}</span>
            </div>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($visibleTags as $i => $tag)
                    <x-tag-chip :label="$tag" :index="$i" />
                @endforeach
            </div>

            @if (! empty($job->audience_segments))
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($job->audience_segments as $segment)
                        <a href="{{ url('/jobs') }}?audience={{ $segment }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100/90 border border-slate-200/80 px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-[#eef0fe] hover:text-[#3444da] hover:border-[#c7ccfb]">
                            <x-icon :name="\App\Support\Audience::ICONS[$segment] ?? 'globe'" class="h-3.5 w-3.5 text-[#3444da]" /> {{ \App\Support\Audience::LABELS[$segment] ?? $segment }}
                        </a>
                    @endforeach
                </div>
            @endif

            <x-job-eligibility :job="$job" />
            @if (! $isExpired)
                <div class="mt-5 rounded-2xl border border-[#c7ccfb] bg-[#eef0fe] p-5 text-sm text-slate-700">
                    <h2 class="font-bold text-slate-900">Your application workflow</h2>
                    <ol class="mt-2 flex flex-wrap gap-4"><li>1. Check requirements</li><li>2. Tailor your CV below</li><li>3. Apply through the portal</li><li>4. Track your progress</li></ol>
                    @if (! auth()->user()?->hasActiveAccess() && ! auth()->user()?->hasUsedTrial())
                        <a href="{{ route('trial.activate', ['next' => route('jobs.show', ['id' => $job->id], false)]) }}" class="mt-3 inline-block font-bold text-[#3444da]">Try all four steps with a 24-hour free pass &rarr;</a>
                    @elseif (auth()->user()?->onTrial())
                        <a href="{{ route('pricing') }}" class="mt-3 inline-block font-bold text-[#3444da]">Keep these tools after your trial — see Pro plans &rarr;</a>
                    @endif
                </div>
            @endif

            {{-- Smart Career Tools Bar: AI CV Tailoring & Application Tracker --}}
            <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-sm">
                <div class="flex items-center gap-3.5">
                    <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#eef0fe] text-[#3444da] border border-[#c7ccfb] shadow-2xs">
                        <x-icon name="sparkle" class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-900">AI Application Copilot</p>
                        <p class="text-xs text-slate-500 mt-0.5">Prepare role-focused CV bullets and a cover letter to review</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <livewire:ai-tailor-modal :job-id="$job->id" />
                    <livewire:track-application-button :job-id="$job->id" />
                </div>
            </div>

            <div class="mt-6">
                <x-job-at-a-glance :job="$job" :can-apply="$canApply" />
            </div>

            {{-- Full Role Description --}}
            <div class="mt-8 rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
                <h2 class="mb-4 font-bold text-slate-900 text-lg sm:text-xl">
                    About this role
                </h2>
                @if (\App\Support\Language::looksNonEnglish($plainDescription))
                    <livewire:translate-toggle :text="$displayPlainDescription" :blocks="$descriptionBlocks" />
                @elseif ($descriptionBlocks)
                    <x-description-blocks :blocks="$descriptionBlocks" />
                @else
                    <div class="whitespace-pre-line text-sm leading-relaxed text-slate-700 font-normal">{!! nl2br(e($displayPlainDescription)) !!}</div>
                @endif
            </div>

            {{-- Application Section --}}
            <div class="mt-8">
                @if ($isExpired)
                    <div class="rounded-3xl border border-slate-200/80 bg-slate-50 p-6 sm:p-10 text-center shadow-xs">
                        <div class="inline-flex items-center gap-2 rounded-full bg-amber-100 border border-amber-300 px-4 py-1.5 text-xs font-bold text-amber-900 mb-4">
                            <x-icon name="warning" class="h-3.5 w-3.5 text-amber-700 inline" /> Application Window Closed
                        </div>
                        <h3 class="text-2xl font-semibold text-slate-900">This position has expired or been filled</h3>
                        <p class="mt-2 text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
                            This vacancy was listed over 30 days ago. The hiring team is no longer reviewing applications for this cycle.
                        </p>
                        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                            <a href="{{ url('/jobs') }}" class="btn-pop rounded-lg bg-[#3444da] px-7 py-3 text-sm font-bold text-white hover:bg-[#2633bf] shadow-xs transition">
                                Browse Current Live Remote Jobs &rarr;
                            </a>
                            <a href="{{ url('/collections') }}" class="rounded-lg bg-white border border-slate-200/80 px-5 py-3 text-sm font-semibold text-slate-700 hover:border-[#3444da] hover:text-[#3444da] transition shadow-2xs">
                                Curated Collections
                            </a>
                        </div>
                    </div>
                @elseif ($canApply)
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-10 text-center shadow-sm">
                        @if ($isFreeApplication)
                            <p class="mb-4 font-semibold text-[#3444da]">Free application</p>
                        @elseif ($job->origin === 'employer')
                            <p class="mb-4 inline-flex items-center gap-1.5 rounded-full bg-[#eef0fe] border border-[#c7ccfb] px-4 py-1 text-xs font-bold text-[#3444da]">
                                <x-icon.kenya-flag class="h-3.5 w-3.5 inline" /> Verified Direct Employer &middot; Pro Access Active
                            </p>
                        @elseif ($job->isDirectAts())
                            <p class="mb-4 inline-flex items-center gap-1.5 rounded-full bg-[#eef0fe] border border-[#c7ccfb] px-4 py-1 text-xs font-bold text-[#3444da]">
                                <x-icon name="check" class="h-4 w-4 text-[#3444da]" /> Employer Application Page
                            </p>
                        @elseif ($isEarlyAccess)
                            <p class="mb-4 inline-flex items-center gap-1.5 rounded-full bg-[#eef0fe] border border-[#c7ccfb] px-4 py-1 text-xs font-bold text-[#3444da]">
                                <x-icon name="check" class="h-4 w-4 text-[#3444da]" /> Pro Membership Active
                            </p>
                        @endif
                        <h3 class="text-2xl font-semibold text-slate-900">Ready to submit your application?</h3>
                        <p class="mt-1.5 text-sm text-slate-500 max-w-md mx-auto leading-relaxed">
                            {{ $job->isDirectAts() ? 'Continue to the employer’s application page. The employer may require an account or assessment.' : 'This opportunity uses a hiring platform or another listing site. You may need a separate account or further application steps.' }}
                        </p>
                        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                            <a
                                href="{{ route('jobs.apply', $job->id) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn-pop inline-flex items-center justify-center gap-2 rounded-full bg-[#3444da] hover:bg-[#2633bf] px-8 py-3.5 text-center font-bold text-white shadow-md shadow-[#3444da]/20 transition"
                            >
                                {{ $job->isDirectAts() ? 'Apply Directly' : 'Continue to application site' }} &#8599;
                            </a>

                            @if ($isFreeApplication && ! auth()->user()?->hasActiveAccess())
                                <a href="{{ route('pricing') }}" class="text-sm font-bold text-[#3444da] underline">See Pro career tools</a>
                            @else
                                <livewire:track-application-button :job-id="$job->id" />
                            @endif
                        </div>
                        <p class="mt-4 text-xs text-slate-400">
                            Verified for remote applicants in Kenya &middot; Remember to tailor your CV with our AI Copilot before submitting!
                        </p>
                    </div>
                @elseif ($job->origin === 'employer')
                    {{-- Direct Employer Listing Seeking Kenyan Talent (Pro Exclusive) --}}
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-10 text-center shadow-sm">
                        <div class="inline-flex items-center gap-2 rounded-full bg-[#eef0fe] border border-[#c7ccfb] px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-[#3444da] mb-4">
                            <x-icon.kenya-flag class="h-3.5 w-3.5 inline" /> Verified Employer Actively Seeking Kenyan Talent &middot; Full Access with Pro
                        </div>
                        <h3 class="text-2xl sm:text-3xl font-semibold text-slate-900">
                            Verified Direct Employer is Exclusively Hiring in Kenya
                        </h3>
                        <p class="mt-2.5 text-sm text-slate-600 max-w-lg mx-auto leading-relaxed">
                            This employer is specifically recruiting Kenyan talent. <strong class="text-slate-900">Pro Membership gives you access to application links and career tools</strong> across the site.
                        </p>

                        <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-3.5 max-w-lg mx-auto text-left text-xs font-medium text-slate-700">
                            <div class="rounded-2xl bg-slate-50/80 p-4 border border-slate-200/70 shadow-2xs">
                                <p class="font-bold text-slate-900 flex items-center gap-1.5"><x-icon name="check" class="h-4 w-4 text-[#3444da]" /> No Visa Hurdles</p>
                                <p class="text-slate-500 mt-1 leading-relaxed">Employer is already set up to hire Kenyan remote contractors.</p>
                            </div>
                            <div class="rounded-2xl bg-slate-50/80 p-4 border border-slate-200/70 shadow-2xs">
                                <p class="font-bold text-slate-900 flex items-center gap-1.5"><x-icon name="target" class="h-4 w-4 text-[#3444da]" /> Direct Hiring Manager</p>
                                <p class="text-slate-500 mt-1 leading-relaxed">Your application is delivered directly to their hiring inbox.</p>
                            </div>
                            <div class="rounded-2xl bg-slate-50/80 p-4 border border-slate-200/70 shadow-2xs">
                                <p class="font-bold text-slate-900 flex items-center gap-1.5"><x-icon name="sparkle" class="h-4 w-4 text-[#3444da]" /> AI CV Copilot</p>
                                <p class="text-slate-500 mt-1 leading-relaxed">Tailor your CV with our AI Copilot in 1 click.</p>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                            <a
                                href="{{ url('/pricing') }}"
                                class="btn-pop w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-[#3444da] hover:bg-[#2633bf] px-8 py-3.5 text-sm font-bold text-white shadow-sm transition"
                            >
                                Get Full Access to All Jobs (KES 250/mo)
                            </a>
                            @if (auth()->guest() || ! auth()->user()->hasUsedTrial())
                                <a
                                    href="{{ route('trial.activate', ['next' => route('jobs.show', ['id' => $job->id], false)]) }}"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-full border border-[#c7ccfb] bg-[#eef0fe] px-6 py-3.5 text-sm font-bold text-[#3444da] hover:bg-[#e0e4fd] transition"
                                >
                                    Start 24-Hour Free Pass &rarr;
                                </a>
                            @endif
                            <livewire:ai-tailor-modal :job-id="$job->id" />
                        </div>
                        <p class="mt-3.5 text-xs text-slate-400">
                            Instant M-Pesa STK push &middot; Cancel anytime &middot; 7-day money-back guarantee
                        </p>
                    </div>
                @else
                    {{-- Pro Access High-Converting Box --}}
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-10 text-center shadow-sm">
                        <div class="inline-flex items-center gap-2 rounded-full bg-amber-50 border border-amber-200 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-amber-900 mb-4">
                            <x-icon name="sparkle" class="h-4 w-4 text-amber-600" /> Pro Access &middot; Application Access & Career Tools
                        </div>
                        <h3 class="text-2xl sm:text-3xl font-semibold text-slate-900">
                            {{ $canApply ? 'Beat 500+ Applicants & 0-Second Direct Apply' : 'Unlock 0-Second Direct Apply' }}
                        </h3>
                        <p class="mt-2.5 text-sm text-slate-600 max-w-lg mx-auto leading-relaxed">
                            This role was published {{ \App\Support\Format::timeAgo($job->posted_at) }}. <strong class="text-slate-900">Global recruiters typically freeze applications after receiving the first 50 CVs.</strong> Pro members and Free Pass holders reveal the employer identity and get immediate 0-second direct apply access before positions fill.
                        </p>

                        <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-3.5 max-w-lg mx-auto text-left text-xs font-medium text-slate-700">
                            <div class="rounded-2xl bg-slate-50/80 p-4 border border-slate-200/70 shadow-2xs">
                                <p class="font-bold text-slate-900 flex items-center gap-1.5"><x-icon name="lightning" class="h-4 w-4 text-amber-500" /> Top of Recruiter Inbox</p>
                                <p class="text-slate-500 mt-1 leading-relaxed">First 20 applicants receive 80% of recruiter interviews.</p>
                            </div>
                            <div class="rounded-2xl bg-slate-50/80 p-4 border border-slate-200/70 shadow-2xs">
                                <p class="font-bold text-slate-900 flex items-center gap-1.5"><x-icon name="target" class="h-4 w-4 text-[#3444da]" /> AI ATS Match Tailoring</p>
                                <p class="text-slate-500 mt-1 leading-relaxed">Instant role-targeted bullets & cover letters.</p>
                            </div>
                            <div class="rounded-2xl bg-slate-50/80 p-4 border border-slate-200/70 shadow-2xs">
                                <p class="font-bold text-slate-900 flex items-center gap-1.5"><x-icon name="briefcase" class="h-4 w-4 text-[#3444da]" /> Remote Contractor Toolkit</p>
                                <p class="text-slate-500 mt-1 leading-relaxed">USD invoices, W-8BEN guide & CRM pipeline.</p>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                            <a
                                href="{{ url('/pricing') }}"
                                class="btn-pop w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-[#3444da] hover:bg-[#2633bf] px-8 py-3.5 text-sm font-bold text-white shadow-sm transition"
                            >
                                Unlock Immediate Apply Access (KES 250) &rarr;
                            </a>
                            @if (auth()->guest() || ! auth()->user()->hasUsedTrial())
                                <a
                                    href="{{ route('trial.activate', ['next' => route('jobs.show', ['id' => $job->id], false)]) }}"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-full border border-[#c7ccfb] bg-[#eef0fe] px-6 py-3.5 text-sm font-bold text-[#3444da] hover:bg-[#e0e4fd] transition shadow-2xs"
                                >
                                    Start 24-Hour Free Pass &rarr;
                                </a>
                            @endif
                            <livewire:ai-tailor-modal :job-id="$job->id" />
                        </div>
                        <p class="mt-3.5 text-xs text-slate-400">
                            Instant M-Pesa STK push &middot; 7-Day Money-Back Guarantee &middot; Be in the first 20 applicants
                        </p>
                    </div>
                @endif
            </div>
        </x-reveal>

        @if (isset($relatedJobs) && $relatedJobs->isNotEmpty())
            <section class="mt-14 border-t border-slate-200 pt-10">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900">Related Remote Jobs Open to Kenya</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Explore similar international remote opportunities</p>
                    </div>
                    <a href="{{ url('/jobs') }}" class="text-xs font-bold text-[#3444da] hover:underline">
                        See all jobs &rarr;
                    </a>
                </div>
                <div class="mt-6 space-y-3">
                    @foreach ($relatedJobs as $relJob)
                        <x-job-card :job="$relJob" :unlocked="$isUnlocked($relJob)" :match-percent="$matchPercent ? $matchPercent($relJob) : null" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>

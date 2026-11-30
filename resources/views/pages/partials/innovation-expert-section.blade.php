@php
    [$icon, $title, $state] = match ($page) {
        'requests' => ['mail', 'innovation_expert.director_requests', 'innovation_expert.no_requests'],
        'reviews' => ['lightbulb', 'innovation_expert.reviews', 'innovation_expert.no_reviews'],
        'projects' => ['cog', 'innovation_expert.guided', 'innovation_expert.no_projects'],
        'messages' => ['chat', 'innovation_expert.director_messages', 'innovation_expert.no_messages'],
        'agreements' => ['document', 'innovation_expert.agreements', 'innovation_expert.no_agreements'],
        'earnings' => ['chart', 'innovation_expert.earnings', 'innovation_expert.no_earnings'],
        'profile' => ['users', 'innovator.workspace.profile', null],
    };
@endphp

<section @class(['innovator-panel expert-dashboard-panel', 'expert-requests' => $page === 'requests'])>
    <div class="innovator-panel-heading">
        <div class="flex items-center gap-3">
            <span class="expert-dashboard-icon"><x-ui-icon :name="$icon" class="size-[18px]" /></span>
            @if ($summary)
                <h2>{{ __($title) }}</h2>
            @else
                <h1 class="font-display text-xl font-bold text-navy-900 sm:text-2xl">{{ __($title) }}</h1>
            @endif
        </div>
        @if ($summary)
            <a class="text-sm font-semibold text-brand-700 underline" href="{{ route('innovation.experts.section', $page) }}">{{ __('innovation_expert.open_section') }}</a>
        @endif
    </div>

    @if ($page === 'profile')
        <dl class="expert-dashboard-profile">
            <div><dt>{{ __('site.ideas.name_label') }}</dt><dd>{{ $application->name }}</dd></div>
            <div><dt>{{ __('researcher.auth.email') }}</dt><dd>{{ auth()->user()->email }}</dd></div>
            @if ($areaNames->isNotEmpty())
                <div><dt>{{ __('innovation_expert.areas') }}</dt><dd>{{ $areaNames->join(', ') }}</dd></div>
            @endif
            @if (filled($details['designation'] ?? null))
                <div><dt>{{ __('innovation_expert.designation') }}</dt><dd>{{ $details['designation'] }}</dd></div>
            @endif
            @if (filled($details['skills'] ?? null))
                <div><dt>{{ __('innovation_expert.skills') }}</dt><dd>{{ $details['skills'] }}</dd></div>
            @endif
        </dl>
    @elseif ($page === 'agreements' && $application->engagement)
        @include('pages.partials.innovation-expert-agreement', ['engagement' => $application->engagement])
    @elseif ($page === 'reviews' && $assignedIdeas->isNotEmpty())
        <ul class="mt-4 divide-y divide-ink-200">
            @foreach ($summary ? $assignedIdeas->take(3) : $assignedIdeas as $idea)
                <li class="py-3">
                    <p class="text-xs font-semibold text-brand-700">{{ $idea->reference }} · {{ $idea->stage_label }}</p>
                    <p class="mt-1 font-semibold text-navy-900">{{ $idea->title }}</p>
                    @unless ($summary)
                        @if (filled($idea->problem))<p class="mt-2 whitespace-pre-wrap text-sm text-ink-700"><strong>{{ __('innovation_expert.problem') }}</strong> {{ $idea->problem }}</p>@endif
                        @if (filled($idea->solution))<p class="mt-2 whitespace-pre-wrap text-sm text-ink-700"><strong>{{ __('innovation_expert.solution') }}</strong> {{ $idea->solution }}</p>@endif
                    @endunless
                </li>
            @endforeach
        </ul>
    @else
        <p class="expert-dashboard-state">{{ __($state) }}</p>
    @endif
</section>

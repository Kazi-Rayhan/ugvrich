@php
    $home = route('innovation.experts.dashboard');
    $details = $application->details ?? [];
    $areaNames = collect($details['areas'] ?? [])->map(fn ($area) => $details['area_names'][$area] ?? config('rich.idea_areas.'.$area, str($area)->replace('-', ' ')->headline()->toString()));
    $sections = [
        ['home', $home, 'grid', __('innovation_expert.home')],
        ['requests', route('innovation.experts.section', 'requests'), 'mail', __('innovation_expert.requests')],
        ['reviews', route('innovation.experts.section', 'reviews'), 'lightbulb', __('innovation_expert.reviews')],
        ['projects', route('innovation.experts.section', 'projects'), 'cog', __('innovation_expert.projects')],
        ['messages', route('innovation.experts.section', 'messages'), 'chat', __('innovation_expert.messages')],
        ['agreements', route('innovation.experts.section', 'agreements'), 'document', __('innovation_expert.agreements')],
        ['earnings', route('innovation.experts.section', 'earnings'), 'chart', __('innovation_expert.earnings')],
        ['profile', route('innovation.experts.section', 'profile'), 'users', __('innovator.workspace.profile')],
    ];
    $metrics = [
        [route('innovation.experts.section', 'requests'), 'mail', __('innovation_expert.requests')],
        [route('innovation.experts.section', 'reviews'), 'lightbulb', __('innovation_expert.reviews'), \App\Support\Numerals::localize((string) $assignedIdeas->count())],
        [route('innovation.experts.section', 'projects'), 'cog', __('innovation_expert.guided')],
        [route('innovation.experts.section', 'earnings'), 'chart', __('innovation_expert.earned_this_year')],
    ];
@endphp

<x-innovator-workspace :user="auth()->user()" :section="$section" :title="__('innovation_expert.title')" :home="$home" :navigation="$sections" :profile-url="route('innovation.experts.section', 'profile')" :submit-idea="false">
    <div class="expert-dashboard">
        @if ($section === 'home')
        <header class="expert-dashboard-header">
            <div class="expert-dashboard-intro">
                <div class="expert-dashboard-meta">
                    <span class="innovator-status">{{ __('innovation_expert.approved') }}</span>
                    <span>{{ $application->reference }}</span>
                </div>
                <h1>{{ __('innovation_expert.welcome', ['name' => $application->name]) }}</h1>
                @if ($areaNames->isNotEmpty())
                    <ul class="expert-dashboard-areas" aria-label="{{ __('innovation_expert.areas') }}">
                        @foreach ($areaNames as $area)<li>{{ $area }}</li>@endforeach
                    </ul>
                @endif
            </div>
            <div class="expert-dashboard-art" aria-hidden="true">
                @include('pages.partials.expert-dashboard-art')
            </div>
        </header>

        @if ($application->engagement && ! $application->engagement->signed_at)
            <p class="rounded-xl border border-brand-200 bg-brand-50 p-4 text-sm text-brand-800">
                {{ __('innovation_expert.agreement_required') }}
                <a class="font-bold underline" href="{{ route('innovation.experts.section', 'agreements') }}">{{ __('innovation_expert.open_agreement') }}</a>
            </p>
        @endif

        <ul class="expert-dashboard-metrics" aria-label="{{ __('innovation_expert.title') }}">
            @foreach ($metrics as $metric)
                @php([$url, $icon, $label] = $metric)
                <li><a href="{{ $url }}" class="expert-metric">
                    <span class="expert-dashboard-icon"><x-ui-icon :name="$icon" class="size-[18px]" /></span>
                    <span><span class="expert-metric-label">{{ $label }}</span><strong>{{ $metric[3] ?? '—' }}</strong></span>
                    <x-ui-icon name="arrow-up-right" class="expert-metric-arrow size-4" />
                </a></li>
            @endforeach
        </ul>

            @include('pages.partials.innovation-expert-section', ['page' => 'requests', 'summary' => true])
            <div class="expert-dashboard-grid expert-dashboard-grid-priority">
                @include('pages.partials.innovation-expert-section', ['page' => 'reviews', 'summary' => true])
                @include('pages.partials.innovation-expert-section', ['page' => 'projects', 'summary' => true])
            </div>
            <div class="expert-dashboard-grid">
                @include('pages.partials.innovation-expert-section', ['page' => 'messages', 'summary' => true])
                @include('pages.partials.innovation-expert-section', ['page' => 'agreements', 'summary' => true])
            </div>
        @else
            @include('pages.partials.innovation-expert-section', ['page' => $section, 'summary' => false])
        @endif
    </div>
</x-innovator-workspace>

<x-innovator-workspace :user="$user" section="dashboard" :notification-count="$unreadTeamNotifications" :submit-idea="false">
    @php
        $number = fn ($value) => \App\Support\Numerals::localize((string) $value);
        $canSubmit = $user->canSubmitInnovatorIdea() && $site->ideasOpen();
    @endphp
    <header @class(['innovator-overview-hero', 'innovator-overview-hero-submit' => $canSubmit])>
        <div>
            <h1>{{ __('innovator.overview.heading') }}</h1>
            <p>{{ __('innovator.overview.subtitle') }}</p>
            <div class="innovator-overview-actions">
                @if ($canSubmit)
                    <a href="{{ route('innovator.ideas.create') }}" class="innovator-overview-submit">
                        <x-ui-icon name="lightbulb" width="20" height="20" />
                        {{ __('site.actions.submit_idea') }}
                        <x-ui-icon name="arrow-right" width="18" height="18" />
                    </a>
                @endif
                <a href="{{ route('innovator.ideas.index') }}" class="innovator-overview-jump">{{ __('innovator.overview.browse_ideas') }} <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        @if ($canSubmit)
            @include('innovator.submit-idea-art')
        @else
            @include('innovator.overview-art')
        @endif
    </header>

    <x-portal-access :show-dashboards="false" />

    @include('innovator.notification-alert')

    <section class="innovator-overview-metrics" aria-label="{{ __('innovator.overview.metrics') }}">
        @foreach ([
            ['lightbulb', 'total_ideas', $number($ideaCount), null],
            ['document', 'agreements', $number($signedCount), null],
            ['check', 'phases_completed', $number($completedPhases), __('innovator.overview.out_of', ['total' => $number($phaseCount)])],
        ] as [$icon, $label, $value, $context])
            <div class="innovator-overview-metric">
                <span class="innovator-overview-icon"><x-ui-icon :name="$icon" class="size-5" /></span>
                <div>
                    <h2>{{ __('innovator.overview.'.$label) }}</h2>
                    <p>{{ $value }} @if ($context)<small>{{ $context }}</small>@endif</p>
                </div>
            </div>
        @endforeach
    </section>

    @if ($ideaCount)
        <section class="innovator-panel innovator-stage-summary" aria-labelledby="idea-distribution-heading">
            <div class="innovator-panel-heading">
                <h2 id="idea-distribution-heading">{{ __('innovator.overview.by_stage') }}</h2>
                <x-ui-icon name="chart" class="size-5 text-brand-700" />
            </div>
            <ul>
                @foreach ($stages as $stage => $label)
                    @php
                        $count = $stageCounts->get($stage, 0);
                    @endphp
                    <li>
                        <span>{{ $label }}</span>
                        <span class="innovator-overview-bar" aria-hidden="true"><span style="--stage-share: {{ 100 * $count / $ideaCount }}%"></span></span>
                        <strong>{{ $number($count) }}</strong>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @include('innovator.membership-notice')
</x-innovator-workspace>

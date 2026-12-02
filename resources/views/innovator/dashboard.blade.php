<x-innovator-workspace :user="$user" section="dashboard" :notification-count="$unreadTeamNotifications">
    @php
        $number = fn ($value) => \App\Support\Numerals::localize((string) $value);
    @endphp
    <header class="innovator-overview-hero">
        <div>
            <h1>{{ __('innovator.overview.heading') }}</h1>
            <p>{{ __('innovator.overview.subtitle') }}</p>
            <a href="{{ route('innovator.ideas.index') }}" class="innovator-overview-jump">{{ __('innovator.overview.browse_ideas') }} <span aria-hidden="true">↗</span></a>
        </div>
        @include('innovator.overview-art')
    </header>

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

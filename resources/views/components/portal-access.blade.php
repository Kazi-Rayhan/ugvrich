@props(['dropdown' => false, 'showDashboards' => true, 'dashboardsOnly' => false])

@auth
    @php
        $account = auth()->user();
        $membership = $account->innovatorMembership;
        $application = $account->consultancyApplication;
        $dashboards = array_filter([
            'client' => $account->role === \App\Models\User::CLIENT ? 'client.dashboard' : null,
            'researcher' => $account->isResearcher() ? 'researcher.dashboard' : null,
            'innovator' => $account->isInnovator() ? 'innovator.dashboard' : null,
            'expert' => $application?->status === \App\Models\ConsultancyApplication::APPROVED ? 'expert.dashboard' : null,
            'affiliate' => $account->isAffiliate() ? 'affiliate.dashboard' : null,
        ]);
        $offers = array_filter([
            'join_researcher' => $account->isResearcher() ? null : 'researcher.register.account',
            'join_innovator' => $account->isInnovator() ? null : 'innovator.register',
            'join_supervisor' => $membership ? null : 'innovator.register',
            'join_expert' => $application ? null : 'consultancy.registration.register',
            'join_affiliate' => $account->isAffiliate() ? null : 'affiliate.join',
        ]);
        $extraRole = $membership && ! $account->canSuperviseInnovatorIdea()
            ? ['supervisor', 'join_supervisor']
            : null;
        $hasOffers = $offers || $extraRole;
        $applicationStatus = match ($application?->status) {
            null, \App\Models\ConsultancyApplication::APPROVED => null,
            \App\Models\ConsultancyApplication::DECLINED => 'declined',
            default => 'pending',
        };
        $offerIcons = [
            'join_researcher' => 'academic',
            'join_innovator' => 'lightbulb',
            'join_supervisor' => 'shield',
            'lead_ideas' => 'lightbulb',
            'join_expert' => 'briefcase',
            'join_affiliate' => 'handshake',
        ];
    @endphp

    @if ($dashboardsOnly)
        @if ($dashboards)
            <details class="relative">
                <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded-lg border border-ink-200 px-3 py-1.5 text-[13px] font-semibold text-ink-700 hover:bg-ink-50 focus-visible:outline-2 focus-visible:outline-teal-600 [&::-webkit-details-marker]:hidden">
                    {{ __('portals.dashboards') }}
                    <x-ui-icon name="chevron-down" class="size-4" />
                </summary>
                <nav aria-label="{{ __('portals.dashboards') }}" class="absolute right-0 z-20 mt-2 grid min-w-48 gap-1 rounded-xl border border-ink-200 bg-white p-2 shadow-lg">
                    @foreach ($dashboards as $label => $route)
                        <a href="{{ route($route) }}" @if (request()->routeIs($route, 'en.'.$route)) aria-current="page" @endif
                            class="rounded-lg px-3 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-50 aria-[current=page]:bg-teal-50 aria-[current=page]:text-teal-900">
                            {{ __('portals.'.$label) }}
                        </a>
                    @endforeach
                </nav>
            </details>
        @endif
    @elseif ($hasOffers || $applicationStatus || ($showDashboards && $dashboards))
        @once
            <style>
                .portal-access-panel {
                    --portal-ink: #19332b;
                    --portal-muted: #536960;
                    --portal-border: #d6e3dc;
                    --portal-surface: #fff;
                    --portal-tint: #eef6f1;
                    --portal-accent: #11654e;
                    color: var(--portal-ink);
                }
                .dark .portal-access-panel {
                    --portal-ink: #e0eee5;
                    --portal-muted: #afc3b8;
                    --portal-border: #375247;
                    --portal-surface: #172821;
                    --portal-tint: #20382e;
                    --portal-accent: #8cdbbd;
                }
                .portal-access-notice {
                    background: var(--portal-surface);
                    border: 1px solid var(--portal-border);
                    border-radius: .875rem;
                    padding: .375rem .875rem;
                }
                .portal-access-summary {
                    display: flex; align-items: center; gap: .625rem;
                    min-height: 2.5rem; cursor: pointer; list-style: none;
                    font-size: .875rem; font-weight: 700;
                }
                .portal-access-summary::-webkit-details-marker { display: none; }
                .portal-access-summary .portal-access-chevron { margin-inline-start: auto; }
                details[open] > .portal-access-summary .portal-access-chevron { transform: rotate(180deg); }
                .portal-access-actions { display: flex; flex-wrap: wrap; gap: .5rem; padding-block-end: .625rem; }
                .portal-access-menu .portal-access-actions { flex-direction: column; }
                .portal-access-actions form { margin: 0; }
                .portal-access-action {
                    display: inline-flex; align-items: center; gap: .5rem; min-height: 2.5rem; padding: .375rem .625rem;
                    background: var(--portal-surface); border: 1px solid var(--portal-border); border-radius: .625rem;
                    color: var(--portal-ink); font: inherit; font-size: .8125rem; font-weight: 600;
                    text-align: start; text-decoration: none; cursor: pointer;
                }
                .portal-access-menu .portal-access-action { width: 100%; }
                .portal-access-action:hover { background: var(--portal-tint); color: var(--portal-accent); }
                .portal-access-panel :focus-visible { outline: 2px solid var(--portal-accent); outline-offset: 2px; }
                .portal-access-panel svg { width: 1rem; height: 1rem; color: var(--portal-accent); flex: none; }
                .portal-access-switcher { display: flex; flex-wrap: wrap; align-items: center; gap: .375rem .875rem; }
                .portal-access-switcher, .portal-access-status { padding-block: .5rem; font-size: .8125rem; color: var(--portal-muted); }
                .portal-access-switcher a { color: var(--portal-ink); font-weight: 600; text-underline-offset: .2em; }
                .portal-access-switcher a:hover, .portal-access-switcher a[aria-current="page"] { text-decoration: underline; }
                .portal-access-panel > div > * + * { border-block-start: 1px solid var(--portal-border); }
                .portal-access-status { display: flex; align-items: center; gap: .375rem; margin: 0; }
            </style>
        @endonce

        <div class="portal-access-panel">
        <div class="{{ $dropdown ? 'portal-access-menu mt-1 border-t border-ink-100 px-3 pt-2 pb-1' : 'portal-access-notice' }}">
        @if ($dropdown && $showDashboards && $dashboards)
            <nav class="flex flex-col gap-y-2" aria-label="{{ __('portals.dashboards') }}">
                <span class="text-xs font-semibold text-ink-500">{{ __('portals.dashboards') }}</span>
                @foreach ($dashboards as $label => $route)
                    <a class="font-semibold text-brand-700 underline-offset-4 hover:underline" href="{{ route($route) }}"
                        @if (request()->routeIs($route, 'en.'.$route)) aria-current="page" @endif>
                        <x-ui-icon :name="match ($label) { 'researcher' => 'academic', 'innovator' => 'lightbulb', 'expert' => 'briefcase', 'affiliate' => 'handshake', default => 'grid' }" class="size-4" />
                        {{ __('portals.'.$label) }}
                    </a>
                @endforeach
            </nav>
        @endif
        @if ($hasOffers)
            <details>
                <summary class="portal-access-summary">
                    <x-ui-icon name="sparkles" />
                    {{ __($dropdown ? 'portals.explore_roles' : 'portals.role_invitation') }}
                    <x-ui-icon name="chevron-down" class="portal-access-chevron" />
                </summary>
                <div class="portal-access-actions">
                    @foreach ($offers as $label => $route)
                        <a class="portal-access-action"
                            href="{{ route($route, $label === 'join_supervisor' ? ['team_role' => 'supervisor'] : []) }}">
                            <x-ui-icon :name="$offerIcons[$label]" />
                            {{ __('portals.'.$label) }}
                        </a>
                    @endforeach
                    @if ($extraRole)
                        <form method="POST" action="{{ route('innovator.register.supervisor') }}">
                            @csrf
                            <input type="hidden" name="team_role" value="{{ $extraRole[0] }}">
                            <button class="portal-access-action" type="submit">
                                <x-ui-icon :name="$offerIcons[$extraRole[1]]" />
                                {{ __('portals.'.$extraRole[1]) }}
                            </button>
                        </form>
                    @endif
                </div>
            </details>
        @endif
        @if (! $dropdown && $showDashboards && $dashboards)
            <nav class="portal-access-switcher" aria-label="{{ __('portals.dashboards') }}">
                <span>{{ __('portals.dashboards') }}</span>
                @foreach ($dashboards as $label => $route)
                    <a href="{{ route($route) }}"
                        @if (request()->routeIs($route, 'en.'.$route)) aria-current="page" @endif>{{ __('portals.'.$label) }}</a>
                @endforeach
            </nav>
        @endif
        @if ($applicationStatus)
            <p class="portal-access-status">
                @unless ($dropdown)<x-ui-icon :name="$applicationStatus === 'pending' ? 'clock' : 'document'" />@endunless
                {{ __('portals.application_'.$applicationStatus) }}
            </p>
        @endif
        </div>
        </div>
    @endif
@endauth

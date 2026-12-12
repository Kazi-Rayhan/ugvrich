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
        @unless ($dropdown)
            @once
                <style>
                    .portal-access-notice {
                        --portal-ink: #192738;
                        --portal-muted: #465768;
                        --portal-border: #e9dcc3;
                        --portal-surface: #fff;
                        --portal-accent: #805018;
                        --portal-tint: #f9ead0;
                        color: var(--portal-ink);
                        background: linear-gradient(120deg, #fff7e7, var(--portal-surface) 72%);
                        border: 1px solid var(--portal-border);
                        border-radius: 1rem;
                        padding: clamp(.875rem, 2.5vw, 1.5rem);
                        margin-block-end: 1rem;
                    }
                    .dark .portal-access-notice {
                        --portal-ink: #f4ede4;
                        --portal-muted: #d7cbbb;
                        --portal-border: #524333;
                        --portal-surface: #222121;
                        --portal-accent: #f2c481;
                        --portal-tint: #493721;
                        background: linear-gradient(120deg, #35291f, var(--portal-surface) 72%);
                    }
                    .portal-access-heading { display: flex; align-items: center; gap: .75rem; }
                    .portal-access-heading h2 { margin: 0; color: inherit; font-size: 1.0625rem; font-weight: 700; line-height: 1.35; }
                    .portal-access-heading p { margin: .25rem 0 0; color: var(--portal-muted); font-size: .875rem; }
                    .portal-access-icon {
                        display: grid; place-items: center; flex: 0 0 2.5rem; height: 2.5rem;
                        background: var(--portal-tint); color: var(--portal-accent); border-radius: .75rem;
                    }
                    .portal-access-actions, .portal-access-switcher { display: flex; flex-wrap: wrap; gap: .5rem; }
                    .portal-access-actions { margin-block-start: .875rem; }
                    .portal-access-actions form { margin: 0; }
                    .portal-access-action {
                        display: inline-flex; align-items: center; gap: .5rem; min-height: 2.5rem; padding: .5rem .75rem;
                        background: var(--portal-surface); border: 1px solid var(--portal-border); border-radius: .625rem;
                        color: var(--portal-ink); font: inherit; font-size: .8125rem; font-weight: 650;
                        text-align: start; text-decoration: none; cursor: pointer;
                    }
                    .portal-access-action:hover { background: var(--portal-tint); color: var(--portal-accent); }
                    .portal-access-action:focus-visible { outline: 2px solid var(--portal-accent); outline-offset: 2px; }
                    .portal-access-notice svg { width: 1rem; height: 1rem; flex: none; }
                    .portal-access-icon svg { width: 1.25rem; height: 1.25rem; }
                    .portal-access-switcher, .portal-access-status { font-size: .8125rem; color: var(--portal-muted); }
                    .portal-access-switcher { align-items: center; gap: .5rem 1rem; }
                    .portal-access-switcher a { color: var(--portal-ink); font-weight: 600; text-underline-offset: .2em; }
                    .portal-access-switcher a:hover, .portal-access-switcher a[aria-current="page"] { text-decoration: underline; }
                    .portal-access-heading + .portal-access-switcher,
                    .portal-access-actions + .portal-access-switcher { margin-block-start: 1rem; padding-block-start: .75rem; border-block-start: 1px solid var(--portal-border); }
                    .portal-access-status { display: flex; align-items: center; gap: .375rem; margin: .75rem 0 0; }
                    .portal-access-status svg { color: var(--portal-accent); }
                </style>
            @endonce
        @endunless

        <div @class(['mt-1 space-y-2 border-t border-ink-100 px-3 pt-2 pb-1 text-sm text-ink-700' => $dropdown, 'portal-access-notice' => ! $dropdown])>
        @if ($dropdown && $showDashboards && $dashboards)
            <nav class="flex flex-col gap-y-2" aria-label="{{ __('portals.dashboards') }}">
                <span class="text-xs font-semibold text-ink-500">{{ __('portals.dashboards') }}</span>
                @foreach ($dashboards as $label => $route)
                    <a class="font-semibold text-brand-700 underline-offset-4 hover:underline" href="{{ route($route) }}"
                        @if (request()->routeIs($route, 'en.'.$route)) aria-current="page" @endif>{{ __('portals.'.$label) }}</a>
                @endforeach
            </nav>
        @endif
        @if ($hasOffers)
            @if ($dropdown)
                <details>
                    <summary class="cursor-pointer font-semibold">{{ __('portals.explore') }}</summary>
            @else
                <div class="portal-access-heading">
                    <span class="portal-access-icon"><x-ui-icon name="sparkles" /></span>
                    <div>
                        <h2>{{ __('portals.explore') }}</h2>
                        <p>{{ __('portals.explore_lead') }}</p>
                    </div>
                </div>
            @endif
            <div @class(['mt-2 flex flex-col gap-y-2' => $dropdown, 'portal-access-actions' => ! $dropdown])>
                @foreach ($offers as $label => $route)
                    <a @class(['text-brand-700 underline underline-offset-4' => $dropdown, 'portal-access-action' => ! $dropdown])
                        href="{{ route($route, $label === 'join_supervisor' ? ['team_role' => 'supervisor'] : []) }}">
                        @unless ($dropdown)<x-ui-icon :name="$offerIcons[$label]" />@endunless
                        {{ __('portals.'.$label) }}
                    </a>
                @endforeach
                @if ($extraRole)
                    <form method="POST" action="{{ route('innovator.register.supervisor') }}">
                        @csrf
                        <input type="hidden" name="team_role" value="{{ $extraRole[0] }}">
                        <button @class(['cursor-pointer text-brand-700 underline underline-offset-4' => $dropdown, 'portal-access-action' => ! $dropdown]) type="submit">
                            @unless ($dropdown)<x-ui-icon :name="$offerIcons[$extraRole[1]]" />@endunless
                            {{ __('portals.'.$extraRole[1]) }}
                        </button>
                    </form>
                @endif
            </div>
            @if ($dropdown)
                </details>
            @endif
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
            <p @class(['portal-access-status' => ! $dropdown])>
                @unless ($dropdown)<x-ui-icon :name="$applicationStatus === 'pending' ? 'clock' : 'document'" />@endunless
                {{ __('portals.application_'.$applicationStatus) }}
            </p>
        @endif
        </div>
    @endif
@endauth

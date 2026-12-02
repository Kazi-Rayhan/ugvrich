@if ($membership = $user->innovatorMembership)
    <section class="innovator-panel flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <span class="innovator-roster-avatar">
                <x-ui-icon :name="$membership->team_role === 'supervisor' ? 'shield' : 'user'" class="size-5" />
            </span>
            <div>
                <h2 class="font-display text-lg font-bold text-navy-900">{{ __('innovator.membership.roles.'.$membership->team_role) }}</h2>
                <p class="mt-1 text-sm text-ink-600">{{ __('innovator.membership.notices.'.$membership->team_role) }}</p>
                @if ($membership->team_role === 'leader' && $site->ideasOpen())
                    <a href="{{ route('ideas.create') }}" class="mt-3 inline-flex text-sm font-bold text-brand-700 underline">{{ __('site.actions.submit_idea') }}</a>
                @endif
            </div>
        </div>
        @if (in_array($membership->team_role, ['member', 'supervisor'], true))
            @include('innovator.member-id')
        @endif
    </section>
@endif

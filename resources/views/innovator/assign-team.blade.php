<x-innovator-workspace :user="$user">
    <header>
        @if ($idea)
            <a href="{{ route('innovator.ideas.show', $idea) }}" class="text-sm font-semibold text-brand-700 underline">
                {{ __('innovator.membership.back_to_idea') }}
            </a>
        @endif
        <h1 class="mt-2 font-display text-2xl font-bold text-navy-900">{{ __($idea ? 'innovator.membership.manage_team' : 'innovator.membership.choose_supervisor') }}</h1>
        @if ($idea)
        <p class="mt-1 text-sm text-ink-600">{{ $idea->reference }} · {{ $idea->title }}</p>
        @endif
    </header>

    @if ($notice = session('idea_account_notice'))
        <p class="innovator-panel text-sm text-ink-700">{{ $notice }}</p>
    @endif

    @if ($idea)
        @include('innovator.idea-team', ['showAssignmentForm' => true])
    @else
        <section class="innovator-panel">
            @php($selfSupervises = $user->canSuperviseInnovatorIdea())
            @include('innovator.team-assignment-form', [
                'action' => route('innovator.ideas.supervisors.store'),
                'fields' => ($selfSupervises ? [] : ['supervisor_ids' => 'scan_supervisor']) + ['team_member_ids' => 'scan_member'],
                'fieldLabels' => ['supervisor_ids' => 'required_supervisor_ids', 'team_member_ids' => 'optional_team_member_ids'],
                'hint' => __($selfSupervises ? 'innovator.membership.self_supervised_team_hint' : 'innovator.membership.submission_team_hint'),
                'button' => __('innovator.membership.continue_to_idea'),
            ])
        </section>
    @endif

</x-innovator-workspace>

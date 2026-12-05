<section id="idea-team" class="innovator-panel scroll-mt-20">
    <div class="innovator-roster-heading">
        <h2><x-ui-icon name="users" class="size-5 text-brand-700" />{{ __('innovator.membership.idea_team') }}</h2>
        @if (! ($showAssignmentForm ?? false) && $ownsIdea && $user->canLeadInnovatorIdea())
            <a href="{{ route('innovator.ideas.team.show', $idea) }}" class="innovator-roster-action">
                <x-ui-icon name="plus" class="size-4" />{{ __('innovator.membership.manage_team') }}
            </a>
        @endif
    </div>
    <ul class="innovator-roster">
        @foreach (collect([$idea->user])->filter()->concat($team) as $teammate)
            @php($role = $teammate->pivot?->team_role ?? ($teammate->innovatorMembership?->team_role === 'supervisor' ? 'supervisor' : 'leader'))
            <li class="innovator-roster-row" data-role="{{ $role }}">
                <span class="innovator-roster-avatar">
                    <x-ui-icon :name="$role === 'supervisor' ? 'shield' : 'user'" class="size-5" />
                </span>
                <span class="innovator-roster-name">{{ $teammate->name }}</span>
                <span class="innovator-roster-role">{{ __('innovator.membership.roles.'.$role) }}</span>
            </li>
        @endforeach
    </ul>
    @if ($showAssignmentForm ?? false)
        @include('innovator.team-assignment-form', [
            'action' => route('innovator.ideas.team', $idea),
            'fields' => ['team_member_ids' => 'scan_member', 'supervisor_ids' => 'scan_supervisor'],
            'hint' => __('innovator.membership.ids_hint'),
            'button' => __('innovator.membership.add_team'),
        ])
    @endif
</section>

<section id="idea-team" class="innovator-panel scroll-mt-20">
    <div class="innovator-roster-heading">
        <h2><x-ui-icon name="users" class="size-5 text-brand-700" />{{ __('innovator.membership.idea_team') }}</h2>
        @if (! ($showAssignmentForm ?? false) && $leadsIdea)
            <a href="{{ route('innovator.ideas.team.show', $idea) }}" class="innovator-roster-action">
                <x-ui-icon name="plus" class="size-4" />{{ __('innovator.membership.manage_team') }}
            </a>
        @endif
    </div>
    <ul class="innovator-roster">
        @foreach ($team->concat([$idea->user])->filter()->unique('id') as $teammate)
            @php($role = $idea->isLedBy($teammate) ? 'leader' : ($teammate->pivot?->team_role ?? 'member'))
            <li class="innovator-roster-row" data-role="{{ $role }}">
                <span class="innovator-roster-avatar">
                    <x-ui-icon :name="$role === 'supervisor' ? 'shield' : 'user'" class="size-5" />
                </span>
                <span class="innovator-roster-name">{{ $teammate->name }}</span>
                <span class="innovator-roster-role">
                    {{ __($role === 'leader' && $teammate->pivot?->team_role === 'supervisor'
                        ? 'innovator.membership.leader_and_supervisor'
                        : 'innovator.membership.roles.'.$role) }}
                </span>
            </li>
        @endforeach
    </ul>
    @if ($showAssignmentForm ?? false)
        @include('innovator.team-assignment-form', [
            'action' => route('innovator.ideas.team', $idea),
            'fields' => ['team_member_ids' => 'scan_member'] + ($team->contains(fn ($member) => $member->pivot->team_role === 'supervisor') ? [] : ['supervisor_ids' => 'scan_supervisor']),
            'hint' => __('innovator.membership.ids_hint'),
            'button' => __('innovator.membership.add_team'),
        ])
        @php($successors = $team->filter(fn ($member) => $member->pivot->team_role === 'member' && ! $idea->isLedBy($member)))
        @if ($successors->isNotEmpty())
            <form method="POST" action="{{ route('innovator.ideas.team.leader', $idea) }}" class="mt-6 flex flex-wrap items-end gap-3 border-t border-ink-200 pt-5">
                @csrf
                <label for="leader-id" class="grid flex-1 gap-2 text-sm font-semibold text-ink-700">
                    {{ __('innovator.membership.new_leader') }}
                    <select id="leader-id" name="leader_id" required>
                        <option value="">{{ __('innovator.membership.choose_member') }}</option>
                        @foreach ($successors as $member)
                            <option value="{{ $member->id }}" @selected((string) old('leader_id') === (string) $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="btn-primary">{{ __('innovator.membership.transfer_leadership') }}</button>
                <p class="w-full text-sm text-ink-600">{{ __('innovator.membership.transfer_hint') }}</p>
                @error('leader_id')<p role="alert" class="w-full text-sm text-red-700">{{ $message }}</p>@enderror
            </form>
        @endif
    @endif
</section>

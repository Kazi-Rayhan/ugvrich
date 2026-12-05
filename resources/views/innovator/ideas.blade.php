<x-innovator-workspace :user="$user" :notification-count="$unreadTeamNotifications">
    @php
        $number = fn ($value) => \App\Support\Numerals::localize((string) $value);
    @endphp

    <section id="idea-table" class="innovator-panel innovator-idea-index" aria-labelledby="idea-table-heading">
        <div class="innovator-panel-heading">
            <h1 id="idea-table-heading">{{ __('innovator.ideas_title') }}</h1>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <span class="innovator-overview-count">{{ $number($ideas->total()) }}</span>
                @if ($user->canSubmitInnovatorIdea() && $site->ideasOpen())
                    <a href="{{ route('innovator.ideas.create') }}" class="btn-primary">{{ __('rich.startup_stages.idea') }}</a>
                @endif
            </div>
        </div>
        @if ($ideas->isNotEmpty())
            <div class="innovator-idea-table-scroll" role="region" aria-labelledby="idea-table-heading" tabindex="0">
                <table class="innovator-idea-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('innovator.overview.idea') }}</th>
                            <th scope="col">{{ __('innovator.overview.role') }}</th>
                            <th scope="col">{{ __('innovator.timeline.current_stage') }}</th>
                            <th scope="col">{{ __('innovator.overview.progress') }}</th>
                            <th scope="col">{{ __('innovator.overview.submitted') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('innovator.overview.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ideas as $idea)
                            @php
                                $stage = $idea->boardStage();
                                $ownerRole = $user->innovatorMembership?->team_role === 'supervisor' ? 'supervisor' : 'leader';
                                $role = (int) $idea->user_id === (int) $user->id ? $ownerRole : $idea->team->first()?->pivot->team_role;
                                $phases = count($idea->timelinePhases());
                                $completed = $idea->completedPhaseCount();
                                $url = route('innovator.ideas.show', $idea);
                            @endphp
                            <tr>
                                <th scope="row">
                                    <a href="{{ $url }}">{{ $idea->title }}</a>
                                    <small>{{ $idea->reference }}</small>
                                </th>
                                <td>{{ $role ? __('innovator.membership.roles.'.$role) : '—' }}</td>
                                <td><span class="innovator-idea-stage" data-stage="{{ $stage }}">{{ $stages[$stage] }}</span></td>
                                <td>
                                    @if ($phases)
                                        <div class="innovator-idea-progress">
                                            <progress max="{{ $phases }}" value="{{ $completed }}" aria-label="{{ __('innovator.overview.progress_for', ['title' => $idea->title]) }}"></progress>
                                            <span>{{ $number($completed) }}/{{ $number($phases) }}</span>
                                        </div>
                                    @else
                                        <span class="text-ink-500">—</span>
                                    @endif
                                </td>
                                <td><time datetime="{{ $idea->created_at->toAtomString() }}">{{ $idea->created_at->timezone('Asia/Dhaka')->translatedFormat('j M Y') }}</time></td>
                                <td>
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        @if ($idea->hasTimelineAccess() && $idea->timelineReviewStatus() === 'awaiting_team')
                                            <a class="innovator-idea-view" href="{{ $url }}#project-timeline">{{ __('innovator.timeline.confirm_revision') }}</a>
                                        @endif
                                        <a class="innovator-idea-view" href="{{ $url }}" aria-label="{{ __('innovator.overview.view_title', ['title' => $idea->title]) }}">{{ __('innovator.overview.view') }} <span aria-hidden="true">↗</span></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $ideas->fragment('idea-table')->links() }}
        @else
            <div class="innovator-overview-empty">
                <h3>{{ __('innovator.empty_title') }}</h3>
                <p>{{ __($user->canSubmitInnovatorIdea() ? 'innovator.empty_body' : 'innovator.membership.no_assigned_ideas') }}</p>
            </div>
        @endif
    </section>

</x-innovator-workspace>

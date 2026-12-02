<x-innovator-workspace :user="$user">
    <header>
        <a href="{{ route('innovator.ideas.show', $idea) }}" class="text-sm font-semibold text-brand-700 underline">
            {{ __('innovator.membership.back_to_idea') }}
        </a>
        <h1 class="mt-2 font-display text-2xl font-bold text-navy-900">{{ __('innovator.membership.manage_team') }}</h1>
        <p class="mt-1 text-sm text-ink-600">{{ $idea->reference }} · {{ $idea->title }}</p>
    </header>

    @if ($notice = session('idea_account_notice'))
        <p class="innovator-panel text-sm text-ink-700">{{ $notice }}</p>
    @endif

    @include('innovator.idea-team', ['showAssignmentForm' => true])

</x-innovator-workspace>

@isset($adminTeamToken)
    <x-admin-idea-layout>
        @include('pages.partials.idea-submission-wizard', [
            'teamUrl' => route('filament.admin.resources.idea-submissions.create.team'),
            'storeUrl' => route('filament.admin.resources.idea-submissions.create.store'),
            'draftKey' => 'admin.'.auth()->id().'.'.$innovator->id,
        ])
    </x-admin-idea-layout>
@else
    <x-innovator-workspace :user="$innovator" section="submit">
        @include('pages.partials.idea-submission-wizard', [
            'teamUrl' => route('innovator.ideas.supervisors'),
            'storeUrl' => route('ideas.store'),
            'draftKey' => $innovator->id,
        ])
    </x-innovator-workspace>
@endisset

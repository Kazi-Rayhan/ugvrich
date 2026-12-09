<x-layouts.app title="Create Idea Submission" workspace>
    <div class="mx-auto max-w-5xl space-y-4 px-4 py-6">
        <a href="{{ $returnUrl }}" class="idea-button">Back to Idea Submissions</a>
        <section class="innovator-panel">
            <h1 class="font-display text-2xl font-bold text-navy-900">Choose the idea submission team</h1>
            @include('innovator.team-assignment-form', [
                'action' => route('admin.ideas.create.team.store'),
                'fields' => ['leader_code' => 'scan_member', 'supervisor_ids' => 'scan_supervisor', 'team_member_ids' => 'scan_member'],
                'fieldLabels' => ['supervisor_ids' => 'supervisor_ids', 'team_member_ids' => 'optional_team_member_ids'],
                'labelOverrides' => ['leader_code' => 'Team leader membership ID'],
                'scanLabelOverrides' => ['leader_code' => 'Scan team leader ID'],
                'requiredFields' => ['leader_code'],
                'hint' => 'Enter or scan the innovator membership IDs. A team leader who is eligible to supervise will also serve as the supervisor.',
                'button' => __('innovator.membership.continue_to_idea'),
            ])
        </section>
    </div>
</x-layouts.app>

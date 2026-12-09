<x-admin-idea-layout heading="Choose the idea submission team">
        <section class="innovator-panel">
            @include('innovator.team-assignment-form', [
                'action' => route('filament.admin.resources.idea-submissions.create.team.store'),
                'fields' => ['leader_code' => 'scan_member', 'supervisor_ids' => 'scan_supervisor', 'team_member_ids' => 'scan_member'],
                'fieldLabels' => ['supervisor_ids' => 'supervisor_ids', 'team_member_ids' => 'optional_team_member_ids'],
                'labelOverrides' => ['leader_code' => 'Team leader membership ID'],
                'scanLabelOverrides' => ['leader_code' => 'Scan team leader ID'],
                'requiredFields' => ['leader_code'],
                'hint' => 'Enter or scan the innovator membership IDs. A team leader who is eligible to supervise will also serve as the supervisor.',
                'accountForm' => auth()->user()->can('create', \App\Models\User::class),
                'button' => __('innovator.membership.continue_to_idea'),
            ])
        </section>
</x-admin-idea-layout>

<?php

namespace App\Filament\Resources\InnovationExpertApplications\Pages;

use App\Filament\Resources\InnovationExpertApplications\InnovationExpertApplicationResource;
use App\Models\InnovationExpertPolicy;
use App\Services\InnovationExpertEngagements;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\Rule;

class ViewInnovationExpertApplication extends ViewRecord
{
    protected static string $resource = InnovationExpertApplicationResource::class;

    protected function getHeaderActions(): array
    {
        $statuses = [
            'received' => 'Received',
            'in_review' => 'In review',
            'interview' => 'Interview',
            'declined' => 'Declined',
        ];

        return [
            InnovationExpertApplicationResource::approveAction(),
            Action::make('assignEngagement')
                ->label(fn () => $this->getRecord()->engagement ? 'Replace unsigned agreement' : 'Set engagement')
                ->visible(fn () => $this->getRecord()->status === 'approved' && $this->getRecord()->user_id && ! $this->getRecord()->engagement?->signed_at)
                ->authorize(fn () => InnovationExpertApplicationResource::canView($this->getRecord()))
                ->schema([
                    Select::make('policy_id')->label('Innovation Expert policy')
                        ->options(fn () => InnovationExpertPolicy::orderBy('title')->pluck('title', 'id'))
                        ->required()->rule(Rule::exists('innovation_expert_policies', 'id')),
                ])
                ->action(function (array $data, Action $action) {
                    app(InnovationExpertEngagements::class)->assign($this->getRecord(), auth()->user(), (int) $data['policy_id']);
                    $this->getRecord()->refresh();
                    $action->success();
                })
                ->successNotificationTitle('Engagement assigned'),
            Action::make('review')
                ->label('Update review status')
                ->authorize(fn () => InnovationExpertApplicationResource::canView($this->getRecord()))
                ->fillForm(fn () => ['status' => $this->getRecord()->status === 'approved' ? null : $this->getRecord()->status])
                ->schema([Select::make('status')->options($statuses)->required()->rules([Rule::in(array_keys($statuses))])])
                ->action(function (array $data, Action $action) {
                    $this->getRecord()->update(['status' => $data['status']]);
                    $action->success();
                })
                ->successNotificationTitle('Review status updated'),
        ];
    }
}

<?php

namespace App\Filament\Resources\ConsultancyEngagements;

use App\Filament\Resources\ConsultancyApplications\ConsultancyApplicationResource;
use App\Filament\Resources\ConsultancyEngagements\Pages\ListConsultancyEngagements;
use App\Filament\Resources\Experts\ExpertResource;
use App\Models\ConsultancyApplication as Application;
use App\Services\ConsultancyEngagement;
use Filament\Actions\Action;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ConsultancyEngagementResource extends Resource
{
    protected static ?string $model = Application::class;

    protected static ?string $slug = 'consultancy-engagements';

    protected static ?string $modelLabel = 'Consultancy engagement';

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        return $user?->can('viewEngagement', Application::class) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('status', Application::APPROVED)->with('expert');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('name')->label(__('consultancy_engagement.expert'))->searchable(),
                TextColumn::make('category.name')->label(__('consultancy_engagement.category')),
                TextColumn::make('contract_type')->label(__('consultancy_engagement.engagement_type'))
                    ->badge()->placeholder(__('consultancy_engagement.awaiting'))
                    ->formatStateUsing(fn (string $state) => Application::contractLabel($state)),
                TextColumn::make('agreement_status')->label(__('consultancy_engagement.agreement_status'))
                    ->state(fn (Application $record) => match (true) {
                        $record->signed_at !== null => 'signed',
                        $record->contract_type !== null => 'pending',
                        default => 'unassigned',
                    })
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'signed' => 'success',
                        'pending' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => __('consultancy_engagement.agreement_statuses.'.$state)),
                TextColumn::make('signed_at')->label(__('consultancy_engagement.signed_at'))->dateTime()->sortable(),
                TextColumn::make('directory_status')->label('Expert directory')
                    ->state(fn (Application $record): ?string => match (true) {
                        $record->signed_at === null => null,
                        $record->expert === null => 'Profile missing',
                        $record->expert->type !== 'expert' => 'Profile type: Administration',
                        $record->expert->is_active => 'Visible',
                        default => 'Hidden',
                    }),
                TextColumn::make('engagement_percentage')->label(__('consultancy_engagement.percentage'))->suffix('%')->placeholder(__('consultancy_engagement.not_set')),
                TextColumn::make('engagement_term_years')->label(__('consultancy_engagement.term_years'))
                    ->placeholder(__('consultancy_engagement.not_set'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('agreement_status')->label(__('consultancy_engagement.agreement_status'))
                    ->options(__('consultancy_engagement.agreement_statuses'))
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'signed' => $query->whereNotNull('signed_at'),
                        'pending' => $query->whereNull('signed_at')->whereNotNull('contract_type'),
                        'unassigned' => $query->whereNull('signed_at')->whereNull('contract_type'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('application')->label(__('consultancy_engagement.view_application'))->color('gray')
                    ->visible(fn (Application $record) => auth()->user()->can('view', $record))
                    ->url(fn (Application $record) => ConsultancyApplicationResource::getUrl('view', ['record' => $record])),
                Action::make('expertProfile')->label('View expert profile')
                    ->visible(fn (Application $record): bool => $record->expert !== null && ExpertResource::canView($record->expert))
                    ->url(fn (Application $record): ?string => $record->expert
                        ? ExpertResource::getUrl('view', ['record' => $record->expert])
                        : null),
                Action::make('restoreExpertProfile')->label('Restore expert profile')
                    ->authorize(fn () => ConsultancyEngagement::canAssign(auth()->user()))
                    ->visible(fn (Application $record): bool => $record->signed_at !== null && $record->expert_id === null)
                    ->requiresConfirmation()
                    ->modalDescription('Create a public expert profile using the signed application.')
                    ->action(function (Application $record): void {
                        app(ConsultancyEngagement::class)->restoreExpertProfile($record, auth()->user());
                        $record->refresh();
                    })
                    ->successNotificationTitle('Expert profile restored'),
                Action::make('assign')
                    ->label(__('consultancy_engagement.assign'))->icon('heroicon-o-briefcase')
                    ->modalHeading(fn (Application $record) => __('consultancy_engagement.assign_heading', ['name' => $record->name]))
                    ->modalDescription(__('consultancy_engagement.assign_hint'))
                    ->authorize(fn () => ConsultancyEngagement::canAssign(auth()->user()))
                    ->visible(fn (Application $record) => $record->contract_type === null && ! $record->signed_at)
                    ->schema([
                        Select::make('contract')->label(__('consultancy_engagement.engagement_type'))
                            ->options(['long_term' => Application::contractLabel('long_term')])->default('long_term')->required(),
                        TextInput::make('percentage')->label(__('consultancy_engagement.second_party_percentage'))->required()->numeric()
                            ->helperText(__('consultancy_engagement.rich_percentage_hint'))
                            ->minValue(0)->maxValue(100)->step(0.01)->suffix('%')->rule('decimal:0,2'),
                        TextInput::make('term_years')->label(__('consultancy_engagement.term_years'))->required()->integer()
                            ->minValue(1)->maxValue(ConsultancyEngagement::MAX_TERM_YEARS),
                    ])
                    ->action(function (Application $record, array $data): void {
                        app(ConsultancyEngagement::class)->assign($record, auth()->user(), $data['contract'], $data['percentage'] ?? null, $data['term_years'] ?? null);
                        $record->refresh();
                    })
                    ->successNotificationTitle(__('consultancy_engagement.assigned')),
                ConsultancyApplicationResource::deleteAction(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->authorizeIndividualRecords()
                    ->databaseTransaction()
                    ->modalDescription('Remove the selected applications and their engagements from active use. Existing order and wallet history will be retained.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListConsultancyEngagements::route('/')];
    }
}

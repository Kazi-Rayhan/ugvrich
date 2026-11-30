<?php

namespace App\Filament\Resources\InnovationExpertApplications;

use App\Filament\Resources\InnovationExpertApplications\Pages\ListInnovationExpertApplications;
use App\Filament\Resources\InnovationExpertApplications\Pages\ViewInnovationExpertApplication;
use App\Models\InnovationExpertApplication;
use App\Services\InnovationExpertReview;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InnovationExpertApplicationResource extends Resource
{
    protected static ?string $model = InnovationExpertApplication::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Requests';

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function canView(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return static::canViewAny();
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('reference'),
            TextColumn::make('name')->searchable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => str($state)->replace('_', ' ')->title()),
            TextColumn::make('engagement_state')->label('Agreement')->badge()
                ->state(fn (InnovationExpertApplication $record) => $record->engagement?->signed_at
                    ? 'Signed' : ($record->engagement ? 'Awaiting signature' : 'Not assigned')),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ])->modifyQueryUsing(fn ($query) => $query->with('engagement'))->defaultSort('created_at', 'desc')->recordActions([ViewAction::make(), self::approveAction()]);
    }

    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->label(fn (InnovationExpertApplication $record) => $record->status === 'approved' ? 'Retry approval email' : 'Approve')
            ->color('success')
            ->icon('heroicon-o-check-circle')
            ->visible(fn (InnovationExpertApplication $record) => $record->status !== 'approved' || ! $record->approval_email_sent_at)
            ->authorize(fn (InnovationExpertApplication $record) => self::canView($record))
            ->requiresConfirmation()
            ->modalHeading(fn (InnovationExpertApplication $record) => $record->status === 'approved' ? 'Retry approval email' : 'Approve Innovation Expert application')
            ->modalDescription('The applicant will receive an approval email with sign-in instructions.')
            ->action(function (InnovationExpertApplication $record, Action $action) {
                $sent = app(InnovationExpertReview::class)->approve($record);
                $record->refresh();

                if (! $sent) {
                    Notification::make()->warning()->title('Approved, but the email could not be sent')
                        ->body('Use Retry approval email to try again.')->send();

                    return;
                }

                $action->success();
            })
            ->successNotificationTitle('Application approved and email sent');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Engagement')->columns(2)->schema([
                TextEntry::make('engagement.terms.title')->label('Assigned policy')->placeholder('Not assigned'),
                TextEntry::make('engagement.signed_at')->label('Signed at')->dateTime()->placeholder('Pending'),
                TextEntry::make('engagement.signature_name')->label('Signed by')->placeholder('Pending'),
            ]),
            Section::make('About the applicant')->columns(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('email'),
                TextEntry::make('phone'),
                TextEntry::make('details.city')->label('City'),
                TextEntry::make('details.employer')->label('Employer'),
                TextEntry::make('details.designation')->label('Designation'),
                TextEntry::make('details.affiliation')->label('Affiliation'),
                TextEntry::make('details.linkedin')->label('LinkedIn')->placeholder('Not provided'),
            ]),
            Section::make('Skills, study and work')->columns(2)->schema([
                TextEntry::make('details.areas')->label('Areas')->listWithLineBreaks()
                    ->formatStateUsing(fn (string $state, InnovationExpertApplication $record) => $record->details['area_names'][$state] ?? config('rich.idea_areas.'.$state, $state)),
                TextEntry::make('details.support')->label('How they can help')->listWithLineBreaks(),
                TextEntry::make('details.experience')->label('Years of experience'),
                TextEntry::make('details.hours')->label('Hours per month'),
                TextEntry::make('details.skills')->label('Main skills')->columnSpanFull(),
                ...array_map(fn (string $group) => TextEntry::make($group)->label($group === 'studies' ? 'Study' : 'Work')
                    ->listWithLineBreaks()->state(fn (InnovationExpertApplication $record) => array_map(
                        fn (array $row) => implode(' / ', [$row['title'], $row['organization'], $row['period']]),
                        $record->details[$group] ?? [],
                    )), ['studies', 'jobs']),
                TextEntry::make('details.projects')->label('Products and projects')->columnSpanFull(),
            ]),
            Section::make('Private proof')->schema(
                array_map(fn (int $index) => TextEntry::make('proof_'.$index)
                    ->label(fn (InnovationExpertApplication $record) => ucfirst($record->proof[$index]['kind'] ?? 'file'))
                    ->visible(fn (InnovationExpertApplication $record) => isset($record->proof[$index]))
                    ->state(fn (InnovationExpertApplication $record) => $record->proof[$index]['name'] ?? null)
                    ->url(fn (InnovationExpertApplication $record) => route('admin.innovation-expert-proof', [$record, $index])), range(0, 7))
            ),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInnovationExpertApplications::route('/'),
            'view' => ViewInnovationExpertApplication::route('/{record}'),
        ];
    }
}

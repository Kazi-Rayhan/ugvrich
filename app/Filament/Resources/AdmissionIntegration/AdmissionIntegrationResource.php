<?php

namespace App\Filament\Resources\AdmissionIntegration;

use App\Filament\Resources\AdmissionIntegration\Pages\ListAdmissions;
use App\Filament\Resources\AdmissionIntegration\Pages\ViewAdmission;
use App\Filament\Resources\AffiliateLeads\AffiliateLeadResource;
use App\Models\AdmissionMatchEvent;
use App\Models\AdmissionMatchReview;
use App\Models\AffiliateLead;
use App\Models\UgvosAdmissionRecord as Record;
use App\Services\Ugvos\AdmissionAttribution;
use App\Services\Ugvos\AdmissionMatcher;
use App\Support\BangladeshPhone;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Admissions read from UGVOS and the PR lead each came from. Only for staff
 * with these permissions: it shows applicants across every PR.
 */
class AdmissionIntegrationResource extends Resource
{
    protected static ?string $model = Record::class;

    protected static ?string $slug = 'admission-integration';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $navigationLabel = 'Admission Integration';

    protected static ?string $modelLabel = 'admission';

    protected static ?string $pluralModelLabel = 'Admission Integration';

    protected static bool $isGloballySearchable = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Record::class);
    }

    public static function canView(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canReview(Record $record): bool
    {
        return (bool) auth()->user()?->can('update', $record);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /** Admissions waiting for a person. */
    public static function getNavigationBadge(): ?string
    {
        $waiting = Record::whereIn('match_status', [Record::PENDING, Record::CONFLICT])->count();

        return $waiting ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            Record::MATCHED => 'success',
            Record::PENDING => 'warning',
            Record::CONFLICT => 'danger',
            default => 'gray',
        };
    }

    public static function rewardColor(string $status): string
    {
        return match ($status) {
            'sent' => 'success',
            'ready' => 'info',
            'reversed', 'stopped' => 'danger',
            default => 'warning',
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['mapping.lead.affiliate.user', 'review']))
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('applicant_name')->label('Applicant')->searchable()->weight('semibold')->placeholder('No name'),
                TextColumn::make('normalized_phone')->label('Phone')->fontFamily('mono')->placeholder('Not valid')
                    ->formatStateUsing(fn (?string $state) => BangladeshPhone::mask($state))
                    // The whole number only: a part of one must not list other people's.
                    ->searchable(query: fn (Builder $query, string $search) => $query->orWhere('normalized_phone', BangladeshPhone::normalize($search) ?? '-')),
                TextColumn::make('department')->wrap()->placeholder('—')->description(fn (Record $record) => $record->program),
                TextColumn::make('ugvos_application_id')->label('Application ID')->fontFamily('mono')->searchable()
                    ->description(fn (Record $record) => $record->submitted_at?->timezone('Asia/Dhaka')->format('j M Y')),
                TextColumn::make('ugvos_student_id')->label('Student ID')->fontFamily('mono')->searchable()->placeholder('Not yet'),
                TextColumn::make('mapping.lead.affiliate.user.name')->label('Matched PR')->placeholder('—')->wrap()
                    ->state(fn (Record $record) => $record->mapping ? $record->mapping->lead?->affiliate?->user?->name : static::suggestedPr($record))
                    ->description(fn (Record $record) => $record->mapping
                        ? $record->mapping->lead?->reference
                        : (static::suggestedLeads($record)->pluck('reference')->implode(', ') ?: null)),
                TextColumn::make('mapping.match_method')->label('Match method')->placeholder('—')->wrap()
                    ->state(fn (Record $record) => $record->mapping?->match_method ?? (static::isWaiting($record) ? 'Needs review' : null))
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->description(fn (Record $record) => static::isWaiting($record) ? AdmissionMatchReview::REASONS[$record->review?->review_reason] ?? null : null),
                TextColumn::make('match_status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => Record::MATCH_STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => static::statusColor($state))
                    ->description(fn (Record $record) => $record->mapping ? 'PR reward: '.AffiliateLead::REWARD_STATUSES[$record->mapping->rewardStatus()] : null),
            ])
            ->filters([
                SelectFilter::make('application_status')->label('Admission')
                    ->options(collect(Record::APPLICATION_STATUSES)->mapWithKeys(fn (string $status) => [$status => ucfirst($status)])->all()),
                SelectFilter::make('attribution')->label('PR reward')->options(Arr::only(AffiliateLead::REWARD_STATUSES, ['incomplete', 'ready', 'sent', 'reversed']))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null,
                        fn (Builder $query, string $status) => $query->whereHas('mapping', fn (Builder $mapping) => $mapping->withRewardStatus($status)))),
            ])
            ->recordUrl(fn (Record $record) => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()->button()->size('sm')
                    ->label(fn (Record $record) => static::canReview($record) && in_array($record->match_status, [Record::PENDING, Record::CONFLICT], true) ? 'Review' : 'View details'),
            ])
            ->emptyStateHeading('No admissions here')
            ->emptyStateDescription('Admissions with the phone number of an open PR lead appear after a synchronization with UGVOS.');
    }

    public static function infolist(Schema $schema): Schema
    {
        $time = fn (TextEntry $entry) => $entry->dateTime('j M Y, g:i a', 'Asia/Dhaka');

        return $schema->components([
            Section::make('Match')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('match_status')->label('Status')->badge()
                    ->formatStateUsing(fn (string $state) => Record::MATCH_STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => static::statusColor($state)),
                TextEntry::make('why')->label('Why')->columnSpan(3)
                    ->visible(fn (Record $record) => $record->mapping === null)
                    ->state(fn (Record $record) => in_array($record->match_status, [Record::PENDING, Record::CONFLICT], true)
                        ? AdmissionMatchReview::REASONS[$record->review?->review_reason] ?? null
                        : ($record->match_note ?? 'No PR lead matches this applicant.')),
                TextEntry::make('mapping.lead.affiliate.user.name')->label('PR')
                    ->visible(fn (Record $record) => $record->mapping !== null)
                    ->formatStateUsing(fn (string $state, Record $record) => $state.' ('.$record->mapping->lead->affiliate->code.')'),
                TextEntry::make('mapping.lead.reference')->label('Lead')->fontFamily('mono')
                    ->visible(fn (Record $record) => $record->mapping !== null)
                    ->url(fn (Record $record) => $record->mapping && AffiliateLeadResource::canEdit($record->mapping->lead)
                        ? AffiliateLeadResource::getUrl('edit', ['record' => $record->mapping->lead]) : null),
                TextEntry::make('mapping.match_method')->label('Match method')
                    ->visible(fn (Record $record) => $record->mapping !== null)
                    ->formatStateUsing(fn (string $state, Record $record) => $record->mapping->verified_at
                        ? 'Confirmed'.($record->mapping->verifier ? ' by '.$record->mapping->verifier->name : '').' on '.$record->mapping->verified_at->format('j M Y')
                        : 'Exact, linked automatically'),
                TextEntry::make('reward')->label('PR reward')->badge()
                    ->state(fn (Record $record) => $record->mapping?->rewardStatus())
                    ->visible(fn (Record $record) => $record->mapping !== null)
                    ->formatStateUsing(fn (string $state) => AffiliateLead::REWARD_STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => static::rewardColor($state)),
            ]),

            Section::make('Before the PR gets the reward')->columnSpanFull()
                ->description(fn (Record $record) => match ($record->mapping?->rewardStatus()) {
                    'sent' => 'The reward was added to the PR’s wallet on '.$record->mapping->lead->paid_at?->format('j M Y').'. It does not change any more.',
                    'ready' => 'Everything is complete. Next: “Confirm to verify” under PR leads sends the reward to the PR’s wallet.',
                    'reversed' => 'The admission was rejected, cancelled or removed in UGVOS, or is no longer approved. Check it there.',
                    default => 'Read again from UGVOS at every synchronization. Payments are not needed. When all are complete, the lead can be verified under PR leads.',
                })
                ->visible(fn (Record $record) => $record->mapping !== null)
                ->schema([
                    RepeatableEntry::make('conditions')->hiddenLabel()
                        ->state(fn (Record $record) => static::conditionRows($record))
                        ->table([TableColumn::make('What is needed'), TableColumn::make('In UGVOS now'), TableColumn::make('Result')])
                        ->schema([
                            TextEntry::make('need'), TextEntry::make('now'),
                            TextEntry::make('result')->badge()->color(fn (string $state) => match ($state) {
                                'Complete' => 'success', 'Not yet' => 'warning', default => 'gray'
                            }),
                        ]),
                ]),

            Section::make('Applicant in UGVOS')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('applicant_name')->label('Name')->placeholder('Not given'),
                TextEntry::make('normalized_phone')->label('Phone')->fontFamily('mono')->placeholder('Not a valid mobile number')
                    ->formatStateUsing(fn (?string $state, Record $record) => static::canReview($record) ? $state : BangladeshPhone::mask($state)),
                TextEntry::make('father_name')->label('Father’s name')->placeholder('Not given'),
                TextEntry::make('department')->placeholder('Not given'),
                TextEntry::make('program')->placeholder('Not given'),
                TextEntry::make('ugvos_application_id')->label('Application ID')->fontFamily('mono')
                    ->formatStateUsing(fn (string $state, Record $record) => $state.($record->application_code ? ' (code '.$record->application_code.')' : '')),
                $time(TextEntry::make('submitted_at')->label('Application submitted')->placeholder('Not known')),
                TextEntry::make('application_status')->label('Admission')
                    ->formatStateUsing(fn (string $state, Record $record) => $record->missing_at ? 'No longer in UGVOS' : ucfirst($state).($record->admitted_on ? ' on '.$record->admitted_on->format('j M Y') : '')),
                TextEntry::make('payment')->label('Admission fee')
                    ->state(fn (Record $record) => ($record->payment_status ? ucfirst($record->payment_status) : 'Not known')
                        .($record->first_installment_paid === null ? '' : ($record->first_installment_paid ? '; first instalment paid' : '; first instalment not paid'))),
                TextEntry::make('ugvos_student_id')->label('Student ID')->fontFamily('mono')->placeholder('Not assigned yet'),
                $time(TextEntry::make('last_synced_at')->label('Last read from UGVOS')),
            ]),

            Section::make('Possible PR leads')->columnSpanFull()
                ->description('Each lead compared with the applicant above.')
                ->visible(fn (Record $record) => $record->mapping === null && static::canReview($record))
                ->schema([
                    RepeatableEntry::make('candidates')->hiddenLabel()->placeholder('No PR lead matches this applicant.')
                        ->state(fn (Record $record) => static::candidateRows($record))
                        ->table([
                            TableColumn::make('Lead'), TableColumn::make('PR'), TableColumn::make('Name'), TableColumn::make('Phone'),
                            TableColumn::make('Father’s name'), TableColumn::make('Program'), TableColumn::make('Registered'), TableColumn::make('Confidence'),
                        ])
                        ->schema([
                            TextEntry::make('lead')->fontFamily('mono'), TextEntry::make('pr'), TextEntry::make('name'), TextEntry::make('phone'),
                            TextEntry::make('father'), TextEntry::make('program'), TextEntry::make('registered'), TextEntry::make('confidence'),
                        ]),
                ]),

            Section::make('Audit log')->columnSpanFull()->collapsible()->schema([
                RepeatableEntry::make('events')->hiddenLabel()->placeholder('Nothing has been decided yet.')
                    ->table([TableColumn::make('When'), TableColumn::make('What'), TableColumn::make('Lead'), TableColumn::make('By'), TableColumn::make('Remark')])
                    ->schema([
                        $time(TextEntry::make('created_at')),
                        TextEntry::make('action')->formatStateUsing(fn (string $state) => AdmissionMatchEvent::ACTIONS[$state] ?? $state),
                        TextEntry::make('lead.reference')->fontFamily('mono')->placeholder('—'),
                        TextEntry::make('user.name')->placeholder('System'),
                        TextEntry::make('remarks')->placeholder('—'),
                    ]),
            ]),
        ]);
    }

    /** @return list<array<string, string>> */
    private static function candidateRows(Record $record): array
    {
        $words = ['exact' => 'same', 'same' => 'same', 'near' => 'nearly the same', 'different' => 'different', 'missing' => 'not given'];
        $cell = fn (?string $value, string $result) => filled($value) ? $value.' ('.$words[$result].')' : ucfirst($words['missing']);

        return app(AdmissionMatcher::class)->candidates($record)->map(fn (array $candidate) => [
            'lead' => $candidate['lead']->reference,
            'pr' => $candidate['lead']->affiliate->user->name.' ('.$candidate['lead']->affiliate->code.')',
            'name' => $cell($candidate['lead']->name, $candidate['compared']['name']),
            'phone' => $cell($candidate['lead']->phone, $candidate['compared']['phone']),
            'father' => $cell(AdmissionMatcher::fatherName($candidate['lead']), $candidate['compared']['father']),
            'program' => $cell($candidate['lead']->interest, $candidate['compared']['program']),
            'registered' => $candidate['lead']->created_at->timezone('Asia/Dhaka')->format('j M Y, g:i a')
                .match ($candidate['timing']) {
                    'before' => ' (at least '.AffiliateLead::HOURS_BEFORE_APPLICATION.' hours before the application)', 'late' => ' (not '.AffiliateLead::HOURS_BEFORE_APPLICATION.' hours before the application: cannot be credited)', default => ''
                },
            'confidence' => ucfirst($candidate['confidence']).($candidate['taken'] ? '; linked to another admission' : ''),
        ])->all();
    }

    /** @return list<array{need: string, now: string, result: string}> */
    private static function conditionRows(Record $record): array
    {
        return array_map(fn (array $condition) => [
            'need' => $condition['need'],
            'now' => $condition['now'],
            'result' => match ($condition['met']) {
                true => 'Complete', false => 'Not yet', null => 'Cannot be checked yet'
            },
        ], app(AdmissionAttribution::class)->conditions($record, $record->mapping->lead));
    }

    /** Not linked yet: a person has to decide. */
    private static function isWaiting(Record $record): bool
    {
        return $record->mapping === null && in_array($record->match_status, [Record::PENDING, Record::CONFLICT], true);
    }

    /**
     * The leads suggested for an admission that waits for a person, best first.
     * Only for reviewers, like the candidates on the details page.
     *
     * @return Collection<int, AffiliateLead>
     */
    private static function suggestedLeads(Record $record): Collection
    {
        if (! static::isWaiting($record) || ! static::canReview($record)) {
            return collect();
        }

        // Kept on the record: two columns of the row need it.
        if (! $record->relationLoaded('suggestedLeads')) {
            $ids = $record->review?->candidate_lead_ids ?? [];
            $record->setRelation('suggestedLeads', AffiliateLead::with('affiliate.user')->findMany($ids)
                ->sortBy(fn (AffiliateLead $lead) => array_search($lead->id, $ids))->values());
        }

        return $record->getRelation('suggestedLeads');
    }

    /** Marked as a suggestion, so it does not read as a confirmed match. */
    private static function suggestedPr(Record $record): ?string
    {
        $names = static::suggestedLeads($record)->pluck('affiliate.user.name', 'affiliate_id')->filter();

        return $names->isEmpty() ? null : $names->implode(', ').' (suggested)';
    }

    /** The leads a person may still choose for this admission. One registered too late is listed, and refused with the reason. */
    public static function leadOptions(Record $record, bool $linkable): array
    {
        return app(AdmissionMatcher::class)->candidates($record)
            ->reject(fn (array $candidate) => $linkable && $candidate['taken'])
            ->mapWithKeys(fn (array $candidate) => [$candidate['lead']->id => $candidate['lead']->reference.' · '.$candidate['lead']->name.' · '.$candidate['lead']->affiliate->user->name
                .($linkable && $candidate['timing'] === 'late' ? ' (registered too late)' : '')])
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdmissions::route('/'),
            'view' => ViewAdmission::route('/{record}'),
        ];
    }
}

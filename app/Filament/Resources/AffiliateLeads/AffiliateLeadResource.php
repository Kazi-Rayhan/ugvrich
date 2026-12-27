<?php

namespace App\Filament\Resources\AffiliateLeads;

use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AffiliateLeads\Pages\EditAffiliateLead;
use App\Filament\Resources\AffiliateLeads\Pages\ListAffiliateLeads;
use App\Models\AdmissionMatchEvent;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Services\Ugvos\AdmissionAttribution;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Where the Cell checks what partners refer. A lead only adds to a partner's
 * wallet once it is marked paid with a reward, so the money moves here.
 */
class AffiliateLeadResource extends Resource
{
    protected static ?string $model = AffiliateLead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|\UnitEnum|null $navigationGroup = 'People & Partners';

    protected static ?string $navigationLabel = 'PR leads';

    protected static ?string $modelLabel = 'PR lead';

    protected static ?string $recordTitleAttribute = 'name';

    /** Partner money: only roles given the PR lead permissions (Roles in the admin). */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->allowedTo('viewAny', AffiliateLead::class);
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) auth()->user()?->allowedTo('update', AffiliateLead::class);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function statusOptions(): array
    {
        return collect(AffiliateLead::STATUSES)
            ->mapWithKeys(fn (string $s) => [$s => __('affiliate.leads.statuses.'.$s, [], 'en')])
            ->all();
    }

    public static function programmeOptions(): array
    {
        return once(fn () => AffiliateProgramme::ordered()->get()
            ->mapWithKeys(fn (AffiliateProgramme $p) => [$p->slug => $p->inLocale('title', 'en')])
            ->all());
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            AffiliateLead::REVIEW, AffiliateLead::ADMITTED => 'info',
            AffiliateLead::CONFIRMED => 'primary',
            AffiliateLead::PAID => 'success',
            AffiliateLead::NOT_CONFIRMED, AffiliateLead::CANCELLED => 'danger',
            default => 'warning',
        };
    }

    /** Admissions the office has confirmed and RICH has yet to verify. */
    public static function getNavigationBadge(): ?string
    {
        $waiting = AffiliateLead::where('status', AffiliateLead::ADMITTED)->count();

        return $waiting ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return AffiliateLead::where('status', AffiliateLead::ADMITTED)->where('admitted_at', '<', now()->subDays(AffiliateLead::VERIFY_DAYS))->exists() ? 'danger' : 'warning';
    }

    /**
     * Verify, mark invalid and cancel: the steps of proposal 6.3 after the
     * Admission Office, shared by the table and the edit page.
     *
     * @return array<int, Action>
     */
    public static function stageActions(): array
    {
        $done = fn (string $title) => Notification::make()->success()->title($title)->send();
        $move = function (AffiliateLead $record, array $from, array $changes, ?string $force = null): bool {
            return DB::transaction(function () use ($record, $from, $changes, $force) {
                $lead = AffiliateLead::lockForUpdate()->findOrFail($record->id);
                if (! in_array($lead->status, $from, true)) {
                    return false;
                }
                if ($changes['status'] === AffiliateLead::PAID && $force === null && $problems = app(AdmissionAttribution::class)->rewardProblems($lead)) {
                    Notification::make()->danger()->title('Not verified: no reward was added')->body(implode(' ', $problems))->persistent()->send();

                    return false;
                }
                $lead->update($changes);
                if ($changes['status'] === AffiliateLead::PAID) {
                    app(AdmissionAttribution::class)->rewarded($lead, auth()->user(), $force);
                }

                return true;
            });
        };

        // The same step twice: for a lead that is ready, and by hand for one that is not.
        $verify = fn (string $name, bool $force) => Action::make($name)->icon(Heroicon::OutlinedCheckBadge)
            ->modalHeading('Confirm and send the reward')
            ->modalSubmitActionLabel('Confirm and send reward')
            ->modalDescription(fn (AffiliateLead $record) => 'Adds '.($record->points !== null ? $record->points.' points and ' : '').'the reward below to '.$record->affiliate->user->name.'’s PR dashboard and wallet.')
            ->fillForm(fn (AffiliateLead $record) => [
                'confirmed_on' => $record->confirmed_on?->toDateString() ?? now()->toDateString(),
                'reward' => $record->reward_minor !== null ? $record->reward_minor / 100 : (($due = $record->rewardDueMinor()) === null ? null : $due / 100),
            ])
            ->schema(fn (AffiliateLead $record) => [
                DatePicker::make('confirmed_on')
                    ->label($record->programmeRecord?->confirmLabel() ?? 'Confirmation date')
                    ->native(false)->displayFormat('j M Y')->required()
                    ->maxDate(now()->toDateString())
                    ->helperText('The admission or deal date. The lead was registered on '.$record->created_at->format('j M Y').'.'),
                TextInput::make('reward')->label('Reward (BDT)')->numeric()->minValue(0)->step(0.01)->required()
                    ->helperText($record->rewardDueMinor() === null ? 'This programme has no fixed reward: enter one.' : 'The programme\'s reward for this lead; change it if needed.'),
                ...($force ? [Textarea::make('remarks')->label('Why verify it by hand? (audit log)')->required()->maxLength(1000)->rows(2)] : []),
            ])
            ->action(function (AffiliateLead $record, array $data) use ($done, $move, $force) {
                if (! $record->affiliate->isVerified()) {
                    Notification::make()->danger()->title('Verify the PR first')
                        ->body('Their ID and age have not been checked yet, or they are blocked. Open PR partners.')->send();

                    return;
                }
                $paid = rescue(fn () => $move($record, AffiliateLead::OPEN, [
                    'status' => AffiliateLead::PAID,
                    'reward_minor' => (int) round(((float) $data['reward']) * 100),
                    'confirmed_on' => $data['confirmed_on'],
                    'verified_by' => auth()->id(),
                    'reason' => null,
                ], $force ? $data['remarks'] : null), function (): null {
                    // Rolled back as a whole: neither verified nor paid.
                    Notification::make()->danger()->title('Something went wrong: nothing was verified and no reward was added')->persistent()->send();

                    return null;
                });
                if ($paid) {
                    $done('Reward sent to '.$record->affiliate->user->name.'’s wallet: BDT '.number_format((float) $data['reward'], 2));
                }
            });

        return array_map(fn (Action $action) => $action->authorize(fn () => (bool) auth()->user()?->allowedTo('update', AffiliateLead::class)), [
            // Any lead that is ready: one matched and eligible in UGVOS, or one RICH checks itself (services, other universities).
            $verify('verify', false)->label('Confirm to verify')->color('success')
                ->visible(fn (AffiliateLead $record) => $record->rewardStatus() === 'ready'),
            // Staff may overrule UGVOS: the missing conditions are shown, and who did it and why is kept.
            $verify('forceVerify', true)->label('Mark verified')->color('warning')
                ->visible(fn (AffiliateLead $record) => in_array($record->rewardStatus(), ['unmatched', 'incomplete', 'reversed'], true))
                ->modalHeading('Verify by hand and send the reward')
                ->modalDescription(fn (AffiliateLead $record) => 'Not complete: '.implode(' ', app(AdmissionAttribution::class)->rewardProblems($record))
                    .' If you go on, the reward below is added to '.$record->affiliate->user->name.'’s wallet all the same.'),
            Action::make('invalid')->label('Mark invalid')->icon(Heroicon::OutlinedXCircle)->color('danger')
                ->visible(fn (AffiliateLead $record) => in_array($record->status, [AffiliateLead::PENDING, AffiliateLead::REVIEW, AffiliateLead::ADMITTED], true))
                ->schema([TextInput::make('reason')->label('Reason shown to the PR')->required()->maxLength(255)])
                ->action(function (AffiliateLead $record, array $data) use ($done, $move) {
                    if ($move($record, [AffiliateLead::PENDING, AffiliateLead::REVIEW, AffiliateLead::ADMITTED], [
                        'status' => AffiliateLead::NOT_CONFIRMED, 'reason' => $data['reason'], 'verified_by' => auth()->id(),
                    ])) {
                        $done('Marked invalid');
                    }
                }),
            Action::make('cancel')->label('Admission cancelled')->icon(Heroicon::OutlinedArrowUturnLeft)->color('danger')
                ->visible(fn (AffiliateLead $record) => $record->canBeCancelled())
                ->modalDescription('The student cancelled or withdrew within '.AffiliateLead::CANCEL_DAYS.' days of admission. The reward leaves the wallet; anything already paid out is set against later earnings.')
                ->schema([TextInput::make('reason')->label('Reason shown to the PR')->required()->maxLength(255)])
                ->action(function (AffiliateLead $record, array $data) use ($done, $move) {
                    if ($move($record, [AffiliateLead::CONFIRMED, AffiliateLead::PAID], [
                        'status' => AffiliateLead::CANCELLED, 'reason' => $data['reason'], 'cancelled_at' => now(),
                    ])) {
                        $done('Admission cancelled; reward taken back');
                    }
                }),
        ]);
    }

    /**
     * A row shows the one step most leads need, verifying; the rarer ones
     * (invalid, cancelled, open) sit in its menu.
     *
     * @return array<int, Action|ActionGroup>
     */
    public static function tableActions(): array
    {
        [$verify, $force, $invalid, $cancel] = static::stageActions();

        return [
            $verify->button()->size('sm'),
            $force->button()->size('sm'),
            ActionGroup::make([EditAction::make()->label('Open'), $invalid, $cancel])
                ->tooltip('More'),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('PR lead')->columns(2)->schema([
                TextEntry::make('affiliate.user.name')->label('Partner')
                    ->state(fn (AffiliateLead $record) => $record->affiliate->user->name.' ('.$record->affiliate->code.')'),
                TextEntry::make('programme')->formatStateUsing(fn (string $state) => static::programmeOptions()[$state] ?? $state),
                TextEntry::make('reference')->label('Lead ID')->fontFamily('mono')->copyable(),
                TextEntry::make('created_at')->label('Registered')->dateTime('j M Y, g:i a'),
                TextEntry::make('name')->label('Lead'),
                TextEntry::make('phone'),
                TextEntry::make('level')->label('Level')->visible(fn (AffiliateLead $record) => filled($record->level))
                    ->formatStateUsing(fn (AffiliateLead $record) => $record->levelLabel().($record->points !== null ? ' ('.$record->points.' points)' : '')),
                TextEntry::make('affiliate_state')->label('PR check')->badge()
                    ->state(fn (AffiliateLead $record) => $record->affiliate->verificationLabel())
                    ->color(fn (AffiliateLead $record) => $record->affiliate->isVerified() ? 'success' : ($record->affiliate->isBlocked() ? 'danger' : 'warning')),
                TextEntry::make('admitted_at')->label('Admission confirmed')->visible(fn (AffiliateLead $record) => $record->admitted_at !== null)
                    ->formatStateUsing(fn (AffiliateLead $record) => $record->admitted_at->format('j M Y').($record->admitter ? ' by '.$record->admitter->name : '').'; verify by '.$record->verifyBy()->format('j M Y')),
                TextEntry::make('forced')->label('Verified by hand')->columnSpanFull()
                    ->state(fn (AffiliateLead $record) => ($event = AdmissionMatchEvent::with('user')->where('affiliate_lead_id', $record->id)->where('action', 'forced')->latest('id')->first())
                        ? $event->created_at->format('j M Y, g:i a').' by '.$event->user?->name.': '.$event->remarks : null)
                    ->visible(fn (?string $state) => filled($state)),
                TextEntry::make('interest')->label(fn (AffiliateLead $record) => $record->programmeRecord?->asks_course ? 'Department' : 'What they need')
                    ->visible(fn (AffiliateLead $record) => filled($record->interest)),
                TextEntry::make('expected_on')->label('Expected date')->date()
                    ->visible(fn (AffiliateLead $record) => filled($record->expected_on)),
            ]),
            Section::make('Answers')->columns(2)
                ->visible(fn (AffiliateLead $record) => filled($record->answers))
                ->schema(fn (AffiliateLead $record) => collect($record->answerList())->map(fn (array $answer) => TextEntry::make('answer_'.$answer['id'])
                    ->label($answer['label'])
                    ->state($answer['text'])
                    ->url($answer['url'], shouldOpenInNewTab: true)
                    ->color($answer['url'] ? 'primary' : null)
                    ->columnSpan($answer['type'] === 'textarea' ? 2 : 1)
                )->all()),
            Section::make('Decision')->columns(2)->schema([
                Select::make('status')->options(static::statusOptions())->required()->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set, AffiliateLead $record) {
                        // Offer the programme's fixed reward when a lead is confirmed.
                        if (in_array($state, [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true) && blank($get('reward_minor'))) {
                            $fixed = $record->rewardDueMinor();
                            $set('reward_minor', $fixed === null ? null : $fixed / 100);
                        }
                    }),
                TextInput::make('reward_minor')->label('Reward (BDT)')->numeric()->minValue(0)->step(0.01)
                    ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
                    ->dehydrateStateUsing(fn ($state) => blank($state) ? null : (int) round(((float) $state) * 100))
                    ->required(fn (Get $get) => in_array($get('status'), [AffiliateLead::CONFIRMED, AffiliateLead::PAID], true))
                    ->helperText('Added to the partner\'s wallet once the status is Paid.'),
                DatePicker::make('confirmed_on')
                    ->label(fn (AffiliateLead $record) => $record->programmeRecord?->confirmLabel() ?? 'Confirmation date')
                    ->native(false)->displayFormat('j M Y')
                    ->required(fn (Get $get) => in_array($get('status'), AffiliateLead::DATED, true))
                    ->visible(fn (Get $get) => in_array($get('status'), AffiliateLead::DATED, true))
                    ->helperText('The date that confirms this lead, such as the admission or deal closing date.'),
                TextInput::make('reason')->label('Reason shown to the partner')->maxLength(255)->columnSpanFull()
                    ->required(fn (Get $get) => in_array($get('status'), [AffiliateLead::NOT_CONFIRMED, AffiliateLead::CANCELLED], true))
                    ->visible(fn (Get $get) => in_array($get('status'), [AffiliateLead::NOT_CONFIRMED, AffiliateLead::CANCELLED], true)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['affiliate.user', 'programmeRecord', 'admissionMapping']))
            ->recordClasses(fn (AffiliateLead $record) => $record->isVerifyOverdue() ? 'bg-danger-50/60' : null)
            ->defaultSort('created_at', 'desc')
            ->columns([
                // Who was referred: the name, then the reference and phone to quote.
                TextColumn::make('name')->label('Lead')->searchable(['name', 'reference', 'phone'])->weight('semibold')
                    ->description(fn (AffiliateLead $record) => collect([$record->reference, $record->phone])->filter()->implode(' · ') ?: null),
                TextColumn::make('programme')->wrap()
                    ->formatStateUsing(fn (string $state) => static::programmeOptions()[$state] ?? $state)
                    ->description(fn (AffiliateLead $record) => collect([
                        $record->levelLabel().($record->points !== null ? ' · '.$record->points.' pts' : ''),
                        $record->interest,
                    ])->filter()->implode(', ') ?: null),
                TextColumn::make('affiliate.user.name')->label('PR')->searchable()
                    ->description(fn (AffiliateLead $record) => $record->affiliate->code),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => static::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state) => static::statusColor($state))
                    // Under the badge: when RICH must verify by, or why it stopped.
                    ->description(fn (AffiliateLead $record) => match (true) {
                        $record->status === AffiliateLead::ADMITTED => ($record->isVerifyOverdue() ? 'Overdue: ' : 'Verify by ').$record->verifyBy()->format('j M'),
                        filled($record->reason) => str($record->reason)->limit(40)->toString(),
                        default => null,
                    }),
                TextColumn::make('reward_status')->label('PR reward')->badge()
                    ->state(fn (AffiliateLead $record) => $record->rewardStatus())
                    ->formatStateUsing(fn (string $state) => AffiliateLead::REWARD_STATUSES[$state])
                    ->color(fn (string $state) => AdmissionIntegrationResource::rewardColor($state)),
                TextColumn::make('reward_minor')->label('Reward')->alignEnd()
                    ->formatStateUsing(fn ($state) => $state === null ? null : 'BDT '.number_format($state / 100))
                    ->description(fn (AffiliateLead $record) => $record->confirmed_on?->format('j M Y'))
                    ->placeholder('—')->sortable(),
                TextColumn::make('created_at')->label('Registered')->since()->sortable()
                    ->tooltip(fn (AffiliateLead $record) => $record->created_at->format('j M Y, g:i a')),
            ])
            ->filters([
                SelectFilter::make('programme')->options(static::programmeOptions()),
                SelectFilter::make('status')->options(static::statusOptions()),
            ])
            ->recordUrl(fn (AffiliateLead $record) => static::canEdit($record) ? static::getUrl('edit', ['record' => $record]) : null)
            ->recordActions(static::tableActions())
            ->emptyStateHeading('No leads here')
            ->emptyStateDescription('Leads PRs send appear here for verification.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAffiliateLeads::route('/'),
            'edit' => EditAffiliateLead::route('/{record}/edit'),
        ];
    }
}

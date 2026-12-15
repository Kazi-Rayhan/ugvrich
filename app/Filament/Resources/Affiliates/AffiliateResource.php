<?php

namespace App\Filament\Resources\Affiliates;

use App\Filament\Resources\Affiliates\Pages\ListAffiliates;
use App\Filament\Resources\Affiliates\Pages\ViewAffiliate;
use App\Models\Affiliate;
use App\Models\AffiliateWithdrawal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * PR partners: what each gave at sign-up (proposal 6.1) and where their
 * check stands. Staff verify a PR's ID and age here, and block one who
 * breaks the code of conduct.
 */
class AffiliateResource extends Resource
{
    protected static ?string $model = Affiliate::class;

    protected static ?string $slug = 'pr-partners';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'PR partners';

    protected static ?string $modelLabel = 'PR partner';

    protected static ?string $recordTitleAttribute = 'code';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->allowedTo('viewAny', Affiliate::class);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Verifying and blocking. */
    public static function canDecide(): bool
    {
        return (bool) auth()->user()?->allowedTo('update', Affiliate::class);
    }

    /** PRs whose details are in and who are waiting to be checked. */
    public static function getNavigationBadge(): ?string
    {
        $waiting = static::waiting(Affiliate::query())->count();

        return $waiting ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function waiting(Builder $query): Builder
    {
        return $query->whereNotNull('agreed_at')->whereNull('verified_at')->whereNull('blocked_at');
    }

    /** @return array<int, Action> verify, undo, block and unblock: shared by the table and the record page */
    public static function decisionActions(): array
    {
        $done = fn (string $title) => Notification::make()->success()->title($title)->send();

        return array_map(fn (Action $action) => $action->authorize(fn () => static::canDecide()), [
            Action::make('verify')->label('Verify')->icon(Heroicon::OutlinedCheckBadge)->color('success')
                ->visible(fn (Affiliate $record) => $record->isComplete() && $record->verified_at === null && ! $record->isBlocked())
                ->requiresConfirmation()
                ->modalDescription(fn (Affiliate $record) => 'Confirm you have checked the '.mb_strtolower($record->identityLabel()).' and that this PR is 18 or over.')
                ->action(function (Affiliate $record) use ($done) {
                    $record->update(['verified_at' => now(), 'verified_by' => auth()->id()]);
                    $done('PR verified');
                }),
            Action::make('unverify')->label('Undo verification')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                ->visible(fn (Affiliate $record) => $record->verified_at !== null && ! $record->isBlocked())
                ->requiresConfirmation()
                ->action(function (Affiliate $record) use ($done) {
                    $record->update(['verified_at' => null, 'verified_by' => null]);
                    $done('Verification removed');
                }),
            Action::make('block')->label('Block')->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                ->visible(fn (Affiliate $record) => ! $record->isBlocked())
                ->modalDescription('The PR can no longer send leads. Their existing leads and wallet stay as they are.')
                ->schema([Textarea::make('reason')->label('Reason (the PR sees this)')->required()->maxLength(1000)->rows(3)])
                ->action(function (Affiliate $record, array $data) use ($done) {
                    $record->update(['blocked_at' => now(), 'block_reason' => $data['reason']]);
                    $done('PR blocked');
                }),
            Action::make('unblock')->label('Unblock')->icon(Heroicon::OutlinedLockOpen)->color('gray')
                ->visible(fn (Affiliate $record) => $record->isBlocked())
                ->requiresConfirmation()
                ->action(function (Affiliate $record) use ($done) {
                    $record->update(['blocked_at' => null, 'block_reason' => null]);
                    $done('PR unblocked');
                }),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('user.name')->label('Name'),
                TextEntry::make('user.email')->label('Email')->copyable(),
                TextEntry::make('code')->label('PR ID')->copyable()->fontFamily('mono'),
                TextEntry::make('phone'),
                TextEntry::make('created_at')->label('Joined')->date('j M Y'),
                TextEntry::make('state')->label('Status')->badge()
                    ->state(fn (Affiliate $record) => $record->verificationLabel())
                    ->color(fn (Affiliate $record) => $record->isBlocked() ? 'danger' : ($record->verified_at ? 'success' : 'warning')),
            ]),
            Section::make('PR details')->columns(3)->columnSpanFull()
                ->description('What the PR gave at sign-up. Check the ID and age before verifying.')
                ->schema([
                    TextEntry::make('participant_type')->label('Participant')
                        ->formatStateUsing(fn (?string $state) => $state ? __('affiliate.pr.types.'.$state, [], 'en') : null)->placeholder('Not given'),
                    TextEntry::make('identity_number')->label(fn (Affiliate $record) => __('affiliate.pr.identity.'.($record->participant_type ?? 'outsider'), [], 'en'))
                        ->copyable()->placeholder('Not given'),
                    TextEntry::make('date_of_birth')->label('Date of birth')->placeholder('Not given')
                        ->formatStateUsing(fn ($state) => $state ? $state->format('j M Y').' (age '.$state->age.')' : null),
                    TextEntry::make('address')->columnSpan(2)->placeholder('Not given'),
                    TextEntry::make('payout')->label('Payouts to')->placeholder('Not given')
                        ->state(fn (Affiliate $record) => $record->payout_number ? (AffiliateWithdrawal::LABELS[$record->payout_method] ?? $record->payout_method).' '.$record->payout_number : null),
                    TextEntry::make('agreed_at')->label('Terms agreed')->dateTime('j M Y, g:i a')->placeholder('Not yet'),
                    TextEntry::make('verified_at')->label('Verified')->placeholder('Not yet')
                        ->formatStateUsing(fn ($state, Affiliate $record) => $state->format('j M Y').($record->verifier ? ' by '.$record->verifier->name : '')),
                    TextEntry::make('block_reason')->label('Blocked because')->visible(fn (Affiliate $record) => $record->isBlocked()),
                ]),
            Section::make('Activity')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('programmes')->label('Programmes joined')->placeholder('None')
                    ->state(fn (Affiliate $record) => $record->enrolments()->with('programmeRecord')->get()
                        ->map(fn ($enrolment) => $enrolment->programmeRecord?->inLocale('title', 'en') ?? $enrolment->programme)->implode(', ')),
                TextEntry::make('leads_count')->label('Leads')->state(fn (Affiliate $record) => $record->leads()->count()),
                TextEntry::make('balance')->label('Wallet balance')
                    ->state(fn (Affiliate $record) => 'BDT '.number_format($record->balanceMinor() / 100)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user')->withCount('leads'))
            ->columns([
                TextColumn::make('user.name')->label('Name')->searchable()->weight('semibold')
                    ->description(fn (Affiliate $record) => $record->user?->email),
                TextColumn::make('code')->label('PR ID')->searchable()->fontFamily('mono'),
                TextColumn::make('participant_type')->label('Participant')
                    ->formatStateUsing(fn (?string $state) => $state ? __('affiliate.pr.types.'.$state, [], 'en') : null)->placeholder('Not given'),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('payout_number')->label('Payouts to')->placeholder('Not given')
                    ->formatStateUsing(fn (?string $state, Affiliate $record) => (AffiliateWithdrawal::LABELS[$record->payout_method] ?? '').' '.$state),
                TextColumn::make('leads_count')->label('Leads')->sortable(),
                TextColumn::make('state')->label('Status')->badge()
                    ->state(fn (Affiliate $record) => $record->isComplete() || $record->isBlocked() ? $record->verificationLabel() : 'Details missing')
                    ->color(fn (Affiliate $record) => match (true) {
                        $record->isBlocked() => 'danger',
                        $record->verified_at !== null => 'success',
                        $record->isComplete() => 'warning',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('state')->label('Status')
                    ->options(['waiting' => 'Waiting for verification', 'verified' => 'Verified', 'blocked' => 'Blocked', 'missing' => 'Details missing'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'waiting' => static::waiting($query),
                        'verified' => $query->whereNotNull('verified_at')->whereNull('blocked_at'),
                        'blocked' => $query->whereNotNull('blocked_at'),
                        'missing' => $query->whereNull('agreed_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([ViewAction::make(), ...static::decisionActions()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAffiliates::route('/'),
            'view' => ViewAffiliate::route('/{record}'),
        ];
    }
}

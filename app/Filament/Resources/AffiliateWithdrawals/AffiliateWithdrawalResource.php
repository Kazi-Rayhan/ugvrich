<?php

namespace App\Filament\Resources\AffiliateWithdrawals;

use App\Filament\Resources\AffiliateWithdrawals\Pages\EditAffiliateWithdrawal;
use App\Filament\Resources\AffiliateWithdrawals\Pages\ListAffiliateWithdrawals;
use App\Models\AffiliateWithdrawal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * PR redemption requests (proposal 6.4): the RICH Director certifies each
 * request, then Accounts pays it within seven days and records the
 * transaction ID. Rejecting returns the amount to the PR's balance.
 */
class AffiliateWithdrawalResource extends Resource
{
    protected static ?string $model = AffiliateWithdrawal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'People & Partners';

    protected static ?string $navigationLabel = 'PR withdrawals';

    protected static ?string $modelLabel = 'PR withdrawal';

    /** Partner payouts: only roles given the PR withdrawal permissions. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->allowedTo('viewAny', AffiliateWithdrawal::class);
    }

    /** Paying or refusing a request (Accounts). */
    public static function canEdit(Model $record): bool
    {
        return (bool) auth()->user()?->allowedTo('update', AffiliateWithdrawal::class);
    }

    /** Certifying requests for payment (the RICH Director). */
    public static function canCertify(): bool
    {
        return (bool) auth()->user()?->allowedTo('certify', AffiliateWithdrawal::class);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Requests waiting on this person: to certify for the Director, to pay for Accounts. */
    public static function waiting(): Builder
    {
        $query = AffiliateWithdrawal::where('status', AffiliateWithdrawal::PROCESSING);
        $user = auth()->user();
        $pays = (bool) $user?->allowedTo('update', AffiliateWithdrawal::class);
        $certifies = (bool) $user?->allowedTo('certify', AffiliateWithdrawal::class);

        return match (true) {
            $pays && ! $certifies => $query->whereNotNull('certified_at'),
            $certifies && ! $pays => $query->whereNull('certified_at'),
            default => $query,
        };
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = static::waiting()->count();

        return $waiting ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $overdue = static::waiting()->where('created_at', '<', now()->subDays(AffiliateWithdrawal::PAY_DAYS))->exists();

        return $overdue ? 'danger' : 'warning';
    }

    /** The stage a request is at, for staff. */
    public static function stageLabel(AffiliateWithdrawal $record): string
    {
        return match (true) {
            $record->status !== AffiliateWithdrawal::PROCESSING => static::statusOptions()[$record->status] ?? $record->status,
            $record->isCertified() => 'Certified, awaiting payment',
            default => 'Awaiting certification',
        };
    }

    /** Certify one or more requests; returns how many were certified. */
    public static function certify(iterable $records): int
    {
        $count = 0;
        foreach ($records as $record) {
            $count += DB::transaction(function () use ($record) {
                $locked = AffiliateWithdrawal::lockForUpdate()->find($record->id);
                if (! $locked || $locked->status !== AffiliateWithdrawal::PROCESSING || $locked->isCertified()) {
                    return 0;
                }
                $locked->update(['certified_at' => now(), 'certified_by' => auth()->id()]);

                return 1;
            });
        }

        return $count;
    }

    public static function certifyAction(): Action
    {
        return Action::make('certify')->label('Certify for payment')->icon(Heroicon::OutlinedCheckBadge)->color('success')
            ->visible(fn (AffiliateWithdrawal $record) => $record->status === AffiliateWithdrawal::PROCESSING && ! $record->isCertified())
            ->authorize(fn () => static::canCertify())
            ->requiresConfirmation()
            ->modalDescription(fn (AffiliateWithdrawal $record) => 'Certify BDT '.number_format($record->amount_minor / 100)
                .' to '.$record->affiliate->user->name.' for payment. Accounts then pays it within '.AffiliateWithdrawal::PAY_DAYS.' days.')
            ->action(function (AffiliateWithdrawal $record) {
                static::certify([$record]);
                Notification::make()->success()->title('Certified for payment')->send();
            });
    }

    public static function statusOptions(): array
    {
        return collect(AffiliateWithdrawal::STATUSES)
            ->mapWithKeys(fn (string $s) => [$s => __('affiliate.wallet.statuses.'.$s, [], 'en')])
            ->all();
    }

    /** The full account, for whoever sends the money; lists show it masked. */
    public static function destinationText(AffiliateWithdrawal $record): string
    {
        $d = $record->destination ?? [];

        return $record->isMobile()
            ? trim($record->methodLabel().' '.($d['number'] ?? '').(filled($d['name'] ?? null) ? ', '.$d['name'] : ''))
            : collect([
                $d['bank'] ?? null, $d['branch'] ?? null, $d['account_name'] ?? null, $d['account_number'] ?? null,
                filled($d['routing_number'] ?? null) ? 'routing '.$d['routing_number'] : null,
            ])->filter()->implode(', ');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Request')->columns(2)->schema([
                TextEntry::make('partner')->label('Partner')
                    ->state(fn (AffiliateWithdrawal $record) => $record->affiliate->user->name.' ('.$record->affiliate->code.')'),
                TextEntry::make('amount_minor')->label('Amount')
                    ->formatStateUsing(fn ($state) => 'BDT '.number_format($state / 100)),
                TextEntry::make('pay_to')->label('Pay to')->columnSpanFull()->copyable()
                    ->state(fn (AffiliateWithdrawal $record) => static::destinationText($record)),
                TextEntry::make('stage')->label('Stage')->badge()
                    ->state(fn (AffiliateWithdrawal $record) => static::stageLabel($record)),
                TextEntry::make('pay_by')->label('Pay by')
                    ->state(fn (AffiliateWithdrawal $record) => $record->payBy()->format('j M Y'))
                    ->color(fn (AffiliateWithdrawal $record) => $record->isPayOverdue() ? 'danger' : null),
                TextEntry::make('certified')->label('Certified')
                    ->state(fn (AffiliateWithdrawal $record) => $record->isCertified()
                        ? $record->certified_at->format('j M Y, g:i a').' by '.($record->certifier?->name ?? 'staff')
                        : 'Not yet: the RICH Director certifies requests before Accounts pays them.'),
            ]),
            Section::make('Payment')->columns(2)->schema([
                Select::make('status')->required()->live()
                    // Only a certified request can be paid.
                    ->options(fn (AffiliateWithdrawal $record) => $record->isCertified() || $record->status === AffiliateWithdrawal::PAID
                        ? static::statusOptions()
                        : collect(static::statusOptions())->except(AffiliateWithdrawal::PAID)->all())
                    ->in(fn (AffiliateWithdrawal $record) => $record->isCertified() || $record->status !== AffiliateWithdrawal::PROCESSING
                        ? AffiliateWithdrawal::STATUSES
                        : [AffiliateWithdrawal::PROCESSING, AffiliateWithdrawal::REJECTED])
                    // Paid and rejected are final: money has moved, or gone back to the balance.
                    ->disabled(fn (AffiliateWithdrawal $record) => $record->status !== AffiliateWithdrawal::PROCESSING)
                    ->helperText(fn (AffiliateWithdrawal $record) => ($record->isCertified() || $record->status !== AffiliateWithdrawal::PROCESSING
                        ? '' : 'It can be marked paid once the RICH Director certifies it. ')
                        .'Rejected returns the amount to the partner\'s balance. Paid and rejected cannot be changed afterwards.'),
                TextInput::make('note')->maxLength(255)
                    ->label(fn (Get $get) => match ($get('status')) {
                        AffiliateWithdrawal::PAID => 'Transaction ID',
                        AffiliateWithdrawal::REJECTED => 'Reason shown to the partner',
                        default => 'Note to the partner',
                    })
                    ->required(fn (Get $get, AffiliateWithdrawal $record) => $record->status === AffiliateWithdrawal::PROCESSING
                        && in_array($get('status'), [AffiliateWithdrawal::PAID, AffiliateWithdrawal::REJECTED], true)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('affiliate.user'))
            ->recordClasses(fn (AffiliateWithdrawal $record) => $record->isPayOverdue() ? 'bg-danger-50 dark:bg-danger-950/30' : null)
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('affiliate.user.name')->label('Partner')->searchable()
                    ->description(fn (AffiliateWithdrawal $record) => $record->affiliate->code),
                TextColumn::make('amount_minor')->label('Amount')->sortable()
                    ->formatStateUsing(fn ($state) => 'BDT '.number_format($state / 100)),
                TextColumn::make('method')->formatStateUsing(fn (string $state) => AffiliateWithdrawal::LABELS[$state] ?? $state),
                TextColumn::make('account')->label('Account')
                    ->state(fn (AffiliateWithdrawal $record) => $record->destinationLabel()),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (AffiliateWithdrawal $record) => static::stageLabel($record))
                    ->color(fn (AffiliateWithdrawal $record) => match (true) {
                        $record->status === AffiliateWithdrawal::PAID => 'success',
                        $record->status === AffiliateWithdrawal::REJECTED => 'danger',
                        $record->isCertified() => 'info',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')->label('Requested')->since()->sortable(),
                TextColumn::make('pay_by')->label('Pay by')
                    ->state(fn (AffiliateWithdrawal $record) => $record->status === AffiliateWithdrawal::PROCESSING ? $record->payBy()->format('j M Y') : null)
                    ->color(fn (AffiliateWithdrawal $record) => $record->isPayOverdue() ? 'danger' : null)
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('stage')->label('Stage')
                    ->options([
                        'uncertified' => 'Awaiting certification',
                        'certified' => 'Certified, awaiting payment',
                    ] + collect(static::statusOptions())->except(AffiliateWithdrawal::PROCESSING)->all())
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'uncertified' => $query->where('status', AffiliateWithdrawal::PROCESSING)->whereNull('certified_at'),
                        'certified' => $query->where('status', AffiliateWithdrawal::PROCESSING)->whereNotNull('certified_at'),
                        null, '' => $query,
                        default => $query->where('status', $data['value']),
                    }),
                SelectFilter::make('method')->options(AffiliateWithdrawal::LABELS),
            ])
            ->recordActions([static::certifyAction(), EditAction::make()->label('Process')])
            ->toolbarActions([
                BulkAction::make('certifyAll')->label('Certify selected for payment')->icon(Heroicon::OutlinedCheckBadge)
                    ->authorize(fn () => static::canCertify())
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $count = static::certify($records);
                        Notification::make()->success()->title($count.' '.str('request')->plural($count).' certified for payment')->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAffiliateWithdrawals::route('/'),
            'edit' => EditAffiliateWithdrawal::route('/{record}/edit'),
        ];
    }
}

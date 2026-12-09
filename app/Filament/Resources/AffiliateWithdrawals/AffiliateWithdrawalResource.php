<?php

namespace App\Filament\Resources\AffiliateWithdrawals;

use App\Filament\Resources\AffiliateWithdrawals\Pages\EditAffiliateWithdrawal;
use App\Filament\Resources\AffiliateWithdrawals\Pages\ListAffiliateWithdrawals;
use App\Models\AffiliateWithdrawal;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Partners' requests to move wallet money out; staff pay them and mark them here. */
class AffiliateWithdrawalResource extends Resource
{
    protected static ?string $model = AffiliateWithdrawal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'People & Partners';

    protected static ?string $navigationLabel = 'Affiliate withdrawals';

    protected static ?string $modelLabel = 'affiliate withdrawal';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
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

        return $record->method === AffiliateWithdrawal::BKASH
            ? 'bKash '.($d['number'] ?? '')
            : collect([$d['bank'] ?? null, $d['branch'] ?? null, $d['account_name'] ?? null, $d['account_number'] ?? null])->filter()->implode(', ');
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
            ]),
            Section::make('Payment')->columns(2)->schema([
                Select::make('status')->options(static::statusOptions())->required()
                    ->helperText('Rejected returns the amount to the partner\'s balance.'),
                TextInput::make('note')->label('Note to the partner')->maxLength(255)
                    ->placeholder('Transaction ID or reason'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('affiliate.user'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('affiliate.user.name')->label('Partner')->searchable()
                    ->description(fn (AffiliateWithdrawal $record) => $record->affiliate->code),
                TextColumn::make('amount_minor')->label('Amount')->sortable()
                    ->formatStateUsing(fn ($state) => 'BDT '.number_format($state / 100)),
                TextColumn::make('method')->formatStateUsing(fn (string $state) => $state === AffiliateWithdrawal::BKASH ? 'bKash' : 'Bank'),
                TextColumn::make('account')->label('Account')
                    ->state(fn (AffiliateWithdrawal $record) => $record->destinationLabel()),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => static::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        AffiliateWithdrawal::PAID => 'success',
                        AffiliateWithdrawal::REJECTED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')->label('Requested')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(static::statusOptions()),
                SelectFilter::make('method')->options([AffiliateWithdrawal::BKASH => 'bKash', AffiliateWithdrawal::BANK => 'Bank']),
            ])
            ->recordActions([EditAction::make()->label('Process')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAffiliateWithdrawals::route('/'),
            'edit' => EditAffiliateWithdrawal::route('/{record}/edit'),
        ];
    }
}

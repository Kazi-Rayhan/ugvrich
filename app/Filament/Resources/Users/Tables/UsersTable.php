<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\Role;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold'),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('created_at')->label('Added')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('assigned_role')
                    ->label('Role')
                    ->options(fn () => Role::query()->orderBy('display_name')->pluck('display_name', 'id'))
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->where(
                            fn (Builder $query): Builder => $query
                                ->where('role_id', $data['value'])
                                ->orWhereHas('roles', fn (Builder $roles): Builder => $roles->whereKey($data['value'])),
                        ),
                    )),
                SelectFilter::make('role')
                    ->label('Account type')
                    ->options([
                        User::ADMIN => 'Staff',
                        User::RESEARCHER => 'Researcher',
                        User::INNOVATOR => 'Innovator',
                        User::EXPERT => 'Consultancy expert',
                        User::INNOVATION_EXPERT => 'Innovation expert',
                        User::CLIENT => 'Client',
                    ]),
            ])
            ->recordActions([
                Action::make('login_as')
                    ->label('Login as')
                    ->icon('heroicon-m-arrow-right-on-rectangle')
                    ->color('warning')
                    ->url(fn (User $record): string => route('impersonate.start', $record))
                    ->visible(fn (User $record): bool => auth()->user()?->can('impersonate', $record) ?? false),
                EditAction::make(),
                Action::make('sendPasswordLink')
                    ->label('Send password link')
                    ->icon('heroicon-o-envelope')
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription(fn (User $record) => "Email a secure password setup link to {$record->email}.")
                    ->action(function (User $record): void {
                        try {
                            $status = Password::sendResetLink(['email' => $record->email]);
                        } catch (TransportExceptionInterface $exception) {
                            report($exception);
                            Notification::make()->title('Password link could not be emailed')->danger()->send();

                            return;
                        }

                        if ($status === Password::RESET_LINK_SENT) {
                            Notification::make()->title('Password link emailed')->success()->send();

                            return;
                        }

                        Notification::make()->title(__($status))->warning()->send();
                    }),
                // Nobody can delete their own account from here and lock themselves out.
                DeleteAction::make()->hidden(fn ($record) => $record->is(auth()->user())),
            ]);
    }
}

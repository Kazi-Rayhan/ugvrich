<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\Role;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        $showMembership = fn (HasTable $livewire): bool => filled($livewire->getTableFilterState('innovator_membership')['value'] ?? null);

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['primaryRole', 'roles', 'innovatorMembership'])
                ->withExists([
                    'ledIdeaSubmissions',
                    'ideaSubmissions as leads_original_idea' => fn (Builder $ideas) => $ideas->whereNull('team_leader_id'),
                ]))
            ->defaultSort('name')
            ->checkIfRecordIsSelectableUsing(fn (User $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold'),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('innovatorMembership.member_code')->label('Member ID')->searchable()->visible($showMembership),
                TextColumn::make('innovatorMembership.member_type')->label('Member type')
                    ->formatStateUsing(fn (string $state): string => $state === 'lecturer' ? 'Faculty member' : ucfirst($state))
                    ->visible($showMembership),
                TextColumn::make('innovatorMembership.designation')->label('Designation')->visible($showMembership),
                TextColumn::make('innovatorMembership.affiliation')->label('Affiliation')->visible($showMembership),
                TextColumn::make('researcherProfile.phone')->label('Phone')->visible($showMembership),
                TextColumn::make('innovator_team_role')->label('Team role')
                    ->state(fn (User $record): string => match (true) {
                        $record->led_idea_submissions_exists || $record->leads_original_idea => 'Team leader',
                        $record->canSuperviseInnovatorIdea() => 'Supervisor',
                        default => 'Team member',
                    })
                    ->badge()->visible($showMembership),
                TextColumn::make('role_labels')
                    ->label('Roles')
                    ->hidden($showMembership)
                    ->state(fn (User $record): array => $record->roles
                        ->pluck('display_name')
                        ->prepend($record->primaryRole?->display_name)
                        ->prepend(User::ACCOUNT_TYPES[$record->role] ?? $record->role)
                        ->filter()
                        ->unique()
                        ->values()
                        ->all())
                    ->badge()
                    ->wrap(),
                TextColumn::make('created_at')->label('Added')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('innovator_membership')
                    ->label('Innovator membership')
                    ->options(['registered' => 'Registered innovators'])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        ($data['value'] ?? null) === 'registered',
                        fn (Builder $query): Builder => $query->whereHas('innovatorMembership'),
                    )),
                SelectFilter::make('assigned_role')
                    ->label('Role')
                    ->options(fn (): array => [
                        'Account types' => User::ACCOUNT_TYPES,
                        'Assigned roles' => Role::query()->orderBy('display_name')->pluck('display_name', 'id')->all(),
                    ])
                    ->searchable()
                    ->optionsLimit(fn (): int => count(User::ACCOUNT_TYPES) + Role::query()->count())
                    ->query(function (Builder $query, array $data): Builder {
                        $role = $data['value'] ?? null;

                        if (blank($role)) {
                            return $query;
                        }

                        if (isset(User::ACCOUNT_TYPES[$role])) {
                            return $query->where('role', $role);
                        }

                        return $query->where(
                            fn (Builder $query): Builder => $query
                                ->where('role_id', $role)
                                ->orWhereHas('roles', fn (Builder $roles): Builder => $roles->whereKey($role)),
                        );
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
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
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label('Bulk delete')
                    ->authorize('deleteAny')
                    ->authorizeIndividualRecords('delete')
                    ->modalDescription('Permanently delete the selected user accounts?'),
            ]);
    }
}

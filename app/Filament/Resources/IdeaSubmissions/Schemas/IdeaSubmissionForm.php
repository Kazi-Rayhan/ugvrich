<?php

namespace App\Filament\Resources\IdeaSubmissions\Schemas;

use App\Models\IdeaSubmission;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class IdeaSubmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Who submitted it')
                    ->columns(3)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(150),
                        TextInput::make('phone')->tel()->maxLength(40),
                        TextInput::make('email')->required()->email()->maxLength(180),

                        Select::make('role')->required()->options(
                            fn (IdeaSubmission $record) => self::optionsWithStoredValue(config('rich.idea_roles'), $record->role),
                        ),

                        Select::make('department')->searchable()->options(
                            fn (IdeaSubmission $record) => self::optionsWithStoredValue(config('rich.departments'), $record->department),
                        ),

                        TextInput::make('programme')->label('Programme / designation')->maxLength(150),
                    ]),

                Section::make('The idea')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')->required()->maxLength(200)->columnSpanFull(),

                        Select::make('category')
                            ->options(fn (IdeaSubmission $record) => self::optionsWithStoredValue(config('rich.idea_categories'), $record->category))
                            ->placeholder('Not given'),

                        Select::make('user_id')
                            ->label('Innovator account')
                            ->searchable()
                            ->exists(User::class, 'id')
                            ->getSearchResultsUsing(fn (string $search): array => User::query()
                                ->where(fn ($users) => $users->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                                ->orderBy('name')->limit(30)->get()
                                ->mapWithKeys(fn (User $user) => [$user->id => self::accountLabel($user)])->all())
                            ->getOptionLabelUsing(fn ($value): ?string => ($user = User::find($value)) ? self::accountLabel($user) : null)
                            ->placeholder('No account'),
                        Textarea::make('problem')->rows(5)->maxLength(10000)->columnSpanFull(),
                        Textarea::make('solution')->rows(5)->maxLength(10000)->columnSpanFull(),
                        Textarea::make('beneficiaries')->rows(3)->maxLength(2000)->columnSpanFull(),
                        Textarea::make('resources_needed')->label('Support needed')->rows(3)->maxLength(2000)->columnSpanFull(),
                        TextInput::make('team_size')->maxLength(40),
                        FileUpload::make('document')
                            ->label('Attached file')
                            ->disk('public')
                            ->directory('idea-submissions')
                            ->visibility('public')
                            ->acceptedFileTypes([
                                'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                'application/zip', 'image/jpeg', 'image/png', 'image/webp',
                            ])
                            ->maxSize(20480)
                            ->preventFilePathTampering()
                            ->openable(),
                    ]),

                Section::make('Prototype gallery')
                    ->schema([
                        FileUpload::make('prototype_photos')
                            ->label('Prototype photos')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->multiple()
                            ->reorderable()
                            ->maxFiles(12)
                            ->maxSize(5120)
                            ->disk('local')
                            ->visibility('private')
                            ->directory(fn (IdeaSubmission $record): string => 'prototype-photos/'.$record->getKey())
                            ->preventFilePathTampering()
                            ->helperText('Save up to 12 JPG, PNG, or WebP photos to show this approved idea on the public Innovation page. If the attached file is an image, it appears first.'),
                    ]),

                Section::make('Handling')
                    ->columns(2)
                    ->schema([
                        Select::make('stage')
                            ->label('Journey stage')
                            ->required()
                            ->default('idea')
                            ->native(false)
                            ->options(fn (IdeaSubmission $record) => self::optionsWithStoredValue(
                                config('rich.idea_stages') + config('rich.startup_stages'), $record->stage,
                            ))
                            ->helperText('Approval, timeline verification, and agreement signing follow the Idea Board workflow.'),

                        Select::make('status')
                            ->required()
                            ->default('new')
                            ->native(false)
                            ->options([
                                'new' => 'New',
                                'in_review' => 'In review',
                                'primary_selected' => 'Approved',
                                'final_selected' => 'Final selected',
                                'on_hold' => 'On hold',
                                'declined' => 'Declined',
                            ]),

                        DateTimePicker::make('reviewed_at')->label('Reviewed at')->seconds(false),

                        Textarea::make('admin_notes')->label('Internal notes')->rows(4)->columnSpanFull(),
                    ]),
            ]);
    }

    private static function optionsWithStoredValue(array $options, ?string $value): array
    {
        return filled($value) ? $options + [$value => $value] : $options;
    }

    private static function accountLabel(User $user): string
    {
        return $user->name.' ('.$user->email.')';
    }
}

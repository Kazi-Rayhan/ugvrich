<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Filament\Resources\Signatures\SignatureResource;
use App\Filament\Support\Bilingual;
use App\Models\Service;
use App\Models\Signature;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Bilingual::tabs(Service::class, [
                    Section::make('Service')
                        ->columns(2)
                        ->schema([
                            Select::make('service_category_id')
                                ->label('Area of consultancy')
                                ->relationship('category', 'name')
                                ->required()
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('parent_id', null))
                                ->columnSpanFull(),

                            Select::make('parent_id')
                                ->label('Listed under')
                                ->placeholder('Nothing: a service of its own in this area')
                                ->options(fn (Get $get, ?Service $record) => Service::main()
                                    ->where('service_category_id', $get('service_category_id'))
                                    ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                                    ->orderBy('sort_order')
                                    ->pluck('name', 'id')
                                    ->all())
                                ->disabled(fn (?Service $record) => $record?->children()->exists())
                                ->searchable()
                                ->helperText(fn (?Service $record) => $record?->children()->exists()
                                    ? 'Other services are listed under this one, so it cannot sit under another.'
                                    : 'Optional. Choose one of the services you have already made in this area to show this one on that service\'s page instead of on the area page. Leave empty for a service of its own.')
                                ->columnSpanFull(),

                            TextInput::make('name')
                                ->required()
                                ->maxLength(150)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn ($state, $set, $context) => $context === 'create' ? $set('slug', Str::slug($state)) : null),

                            TextInput::make('slug')->required()->maxLength(150),

                            Toggle::make('course_type')
                                ->label('Course with admissions')
                                ->live()
                                ->helperText('Adds this service to the course picker on new work orders.'),

                            Select::make('provider_signature_id')
                                ->label('Second-party signature')
                                ->options(fn () => Signature::orderBy('title')->pluck('title', 'id')->all())
                                ->searchable()
                                ->placeholder('Use the default consultancy signature')
                                ->visible(fn (Get $get) => $get('course_type') && SignatureResource::canViewAny()),

                            Select::make('department')
                                ->label('Delivered by')
                                ->native(false)
                                ->searchable()
                                ->options(config('rich.departments'))
                                ->helperText('Groups the service under a department on the consultancy page.'),

                            TextInput::make('price')
                                ->label('Default price')
                                ->numeric()
                                ->minValue(0)
                                ->step('0.01')
                                ->prefix('BDT')
                                ->helperText('Filled in when this service is added to a proposal, where it can be negotiated. Never shown on the site. Changing it does not alter existing proposals or orders.'),

                            Textarea::make('description')
                                ->rows(3)
                                ->columnSpanFull()
                                ->helperText('One or two lines. This is the card text on the listing pages.'),

                            Textarea::make('body')
                                ->label('Full description')
                                ->rows(8)
                                ->columnSpanFull()
                                ->helperText('The service page. Leave a blank line between paragraphs. Empty means the page shows the short description alone.'),

                            TagsInput::make('highlights')
                                ->label('What the client gets')
                                ->placeholder('Add a point and press Enter')
                                ->columnSpanFull()
                                ->helperText('Listed beside the description on the service page.'),

                            FileUpload::make('image')
                                ->label('Image (optional)')
                                ->image()
                                ->disk('public')
                                ->directory('services')
                                ->imageEditor()
                                ->columnSpanFull(),

                            FileUpload::make('video')
                                ->label('Video (optional)')
                                ->disk('public')
                                ->directory('services/videos')
                                ->acceptedFileTypes(['video/mp4', 'video/webm'])
                                ->maxSize(204800)
                                ->columnSpanFull()
                                ->helperText('MP4 or WebM, up to 200 MB. Plays muted and looped in the hero of the service page, in place of the image.'),

                            TextInput::make('sort_order')->numeric()->default(0)->required(),

                            Toggle::make('is_active')->label('Visible on the site')->default(true),
                        ]),
                ]),
            ]);
    }
}

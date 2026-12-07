<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Clients\ClientResource;
use App\Filament\Resources\ConsultancyApplications\ConsultancyApplicationResource;
use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Filament\Resources\ResearchIdeas\ResearchIdeaResource;
use App\Filament\Resources\ResearchManuscripts\ResearchManuscriptResource;
use App\Filament\Resources\ResearchProposals\ResearchProposalResource;
use App\Filament\Resources\ResearchSupports\ResearchSupportResource;
use App\Models\Permission;
use App\Models\User;
use Closure;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('User details')->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('Account')->schema(self::accountTabs()),
                Tab::make('Researcher')->schema(self::researcherTab()),
                Tab::make('Innovator')->schema(self::innovatorTab()),
                Tab::make('Consultancy Expert')->schema(self::consultancyTab()),
                Tab::make('Client')->schema(self::clientTab()),
            ]),
        ]);
    }

    private static function accountTabs(): array
    {
        return [
            Section::make('Account')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('id')->label('User ID'),
                TextEntry::make('name'),
                TextEntry::make('email')->copyable(),
                TextEntry::make('role')->label('Account type')->badge()
                    ->formatStateUsing(fn (string $state): string => User::ACCOUNT_TYPES[$state] ?? $state),
                TextEntry::make('email_verified_at')->label('Email verified')->dateTime()->placeholder('Unverified'),
                TextEntry::make('email_notifications')->formatStateUsing(fn ($state): string => $state ? 'Enabled' : 'Disabled'),
                TextEntry::make('created_at')->label('Joined')->dateTime(),
                TextEntry::make('updated_at')->label('Last updated')->dateTime(),
                TextEntry::make('researcher_access')->label('Researcher portal')
                    ->state(fn (User $record): string => $record->isResearcher() ? 'Enrolled' : 'Not enrolled'),
            ]),
            Section::make('Roles and permissions')->columns(2)->columnSpanFull()->schema([
                TextEntry::make('primaryRole.display_name')->label('Primary role')->badge()->placeholder('None'),
                TextEntry::make('roles.display_name')->label('Additional roles')->badge()->placeholder('None'),
                TextEntry::make('permissions')->state(fn (User $record): array => $record->isAdmin()
                    ? Permission::query()->orderBy('name')->pluck('name')->all()
                    : $record->permissionNames()->sort()->values()->all())
                    ->badge()->placeholder('None')->columnSpanFull(),
            ]),
        ];
    }

    private static function researcherTab(): array
    {
        return [
            Section::make('Researcher profile')->columns(3)->columnSpanFull()->collapsible()
                ->description(fn (User $record): ?string => $record->researcherProfile ? null : 'No researcher profile on file.')
                ->schema([
                    ...self::profileEntries('researcherProfile', [
                        'member_type', 'affiliation', 'student_id', 'gender', 'nationality', 'country',
                        'researcher_scope', 'profession', 'designation', 'organization', 'department', 'faculty',
                        'highest_degree', 'qualifications', 'research_experience', 'phone', 'alternative_phone',
                        'city', 'address', 'orcid', 'google_scholar', 'scopus', 'researchgate', 'linkedin',
                        'website', 'research_interests', 'research_fields', 'expertise', 'languages',
                        'awards', 'publications', 'biography', 'research_profile',
                    ]),
                    TextEntry::make('researcherProfile.date_of_birth')->label('Date of birth')->date()->placeholder('—'),
                    self::history('researcherProfile.education', 'Education'),
                    self::history('researcherProfile.occupations', 'Occupations'),
                    self::history('researcherProfile.experience', 'Experience'),
                ]),
            Section::make('Research records')->columnSpanFull()->schema([
                self::records('research_ideas', 'Research ideas', ResearchIdeaResource::class),
                self::records('research_proposals', 'Research proposals', ResearchProposalResource::class),
                self::records('research_manuscripts', 'Research manuscripts', ResearchManuscriptResource::class),
                self::records('research_projects', 'Research projects', ProjectResource::class),
                self::records('research_support', 'Research support requests', ResearchSupportResource::class),
            ]),
        ];
    }

    private static function innovatorTab(): array
    {
        return [
            Section::make('Innovator membership')->columns(3)->columnSpanFull()
                ->description(fn (User $record): ?string => $record->innovatorMembership ? null : 'No innovator membership on file.')
                ->schema([
                    ...self::profileEntries('innovatorMembership', [
                        'member_code', 'member_type', 'affiliation', 'team_role', 'student_id', 'designation',
                    ]),
                    TextEntry::make('innovator_supervision')->label('Can supervise')
                        ->state(fn (User $record): string => $record->canSuperviseInnovatorIdea() ? 'Yes' : 'No'),
                    TextEntry::make('researcherProfile.phone')->label('Phone')->placeholder('—'),
                    TextEntry::make('innovatorMembership.created_at')->label('Registered')->dateTime()->placeholder('—'),
                ]),
            Section::make('Innovation records')->columnSpanFull()->schema([
                self::records('idea_submissions', 'Innovation submissions and team entries', IdeaSubmissionResource::class, 'title',
                    fn (Builder $query, User $user): Builder => $query->visibleToInnovator($user)),
                RepeatableEntry::make('innovatorPolicySignatures')->label('Policy signatures')->columns(2)
                    ->placeholder('No policy signatures')
                    ->schema([
                        TextEntry::make('version')->label('Policy version'),
                        TextEntry::make('signed_at')->label('Signed')->dateTime(),
                    ]),
            ]),
        ];
    }

    private static function consultancyTab(): array
    {
        return [
            Section::make('Consultancy expert profile')->columns(3)->columnSpanFull()
                ->visible(fn (User $record): bool => $record->consultancyApplication !== null
                    && ConsultancyApplicationResource::canViewAny()
                    && ConsultancyApplicationResource::canView($record->consultancyApplication))
                ->schema([
                    ...self::profileEntries('consultancyApplication', [
                        'name', 'email', 'phone', 'location', 'occupation', 'status', 'contract_type',
                        'policy_version', 'engagement_percentage', 'engagement_term_years', 'bio',
                    ]),
                    TextEntry::make('consultancyApplication.skills')->label('Skills')->columnSpanFull()->badge()->placeholder('—')
                        ->state(fn (User $record): array => collect($record->consultancyApplication?->skills ?? [])
                            ->map(fn ($skill) => is_array($skill) ? ($skill['name'] ?? null) : $skill)
                            ->filter(fn ($name): bool => is_string($name) && filled($name))
                            ->values()->all()),
                    TextEntry::make('consultancyApplication.category.name')->label('Service category')->placeholder('—'),
                    TextEntry::make('consultancyApplication.engagement_assigned_at')->label('Engagement assigned')->dateTime()->placeholder('—'),
                    TextEntry::make('consultancyApplication.signed_at')->label('Signed')->dateTime()->placeholder('—'),
                    self::history('consultancyApplication.education', 'Education'),
                    self::history('consultancyApplication.occupations', 'Occupations'),
                    self::history('consultancyApplication.experience', 'Experience'),
                ]),
            Section::make('Consultancy records')->columnSpanFull()->schema([
                self::records('consultancy_applications', 'Consultancy expert applications', ConsultancyApplicationResource::class, 'name'),
                self::records('expert_orders', 'Expert order assignments', OrderResource::class, 'number',
                    self::throughUser('expertAssignments.application')),
            ]),
        ];
    }

    private static function clientTab(): array
    {
        return [
            Section::make('Client profile')->columns(3)->columnSpanFull()
                ->visible(fn (User $record): bool => $record->client !== null
                    && ClientResource::canViewAny() && ClientResource::canView($record->client))
                ->schema(self::profileEntries('client', [
                    'name', 'organization', 'organization_type', 'email', 'phone', 'address', 'notes',
                ])),
            Section::make('Client records')->columnSpanFull()->schema([
                self::records('clients', 'Client profiles', ClientResource::class, 'name'),
                self::records('client_orders', 'Client orders', OrderResource::class, 'number',
                    self::throughUser('client')),
                self::records('client_proposals', 'Client proposals', ProposalResource::class, 'number',
                    self::throughUser('client')),
            ]),
        ];
    }

    private static function history(string $path, string $label): TextEntry
    {
        return TextEntry::make($path)->label($label)->columnSpanFull()->listWithLineBreaks()->placeholder('—')
            ->state(fn (User $record): array => collect(data_get($record, $path, []) ?? [])
                ->map(fn ($item): string => is_array($item)
                    ? collect($item)->filter(fn ($value): bool => is_scalar($value) && filled($value))
                        ->map(fn ($value, $key): string => str($key)->headline().': '.$value)->implode(' · ')
                    : (string) $item)
                ->filter()->values()->all());
    }

    private static function throughUser(string $relationship): Closure
    {
        return fn (Builder $query, User $user): Builder => $query->whereHas(
            $relationship,
            fn (Builder $related): Builder => $related->where('user_id', $user->getKey()),
        );
    }

    private static function profileEntries(string $relationship, array $fields): array
    {
        return array_map(
            fn (string $field): TextEntry => TextEntry::make("{$relationship}.{$field}")
                ->label(str($field)->headline()->toString())->placeholder('—'),
            $fields,
        );
    }

    private static function records(string $name, string $label, string $resource, string $title = 'title', ?Closure $scope = null): RepeatableEntry
    {
        return RepeatableEntry::make($name)
            ->label($label)
            ->visible(fn (): bool => $resource::canViewAny())
            ->placeholder('No records')
            ->state(function (User $record) use ($resource, $title, $scope): array {
                $query = $resource::getEloquentQuery();
                $query = $scope ? $scope($query, $record) : $query->where('user_id', $record->getKey());

                return $query->latest()->get()
                    ->filter(fn (Model $related): bool => $resource::canView($related))
                    ->map(function (Model $related) use ($resource, $title): array {
                        $page = match (true) {
                            $resource::hasPage('view') => 'view',
                            $resource::hasPage('edit') && $resource::canEdit($related) => 'edit',
                            default => null,
                        };

                        return [
                            'title' => $related->{$title} ?: '#'.$related->getKey(),
                            'status' => $related->status,
                            'created_at' => $related->created_at,
                            'url' => $page ? $resource::getUrl($page, ['record' => $related]) : null,
                        ];
                    })->values()->all();
            })
            ->columns(3)
            ->schema([
                TextEntry::make('title')->label('Record')
                    ->url(fn (TextEntry $component): ?string => data_get($component->getContainer()->getConstantState(), 'url')),
                TextEntry::make('status')->badge()->placeholder('—'),
                TextEntry::make('created_at')->label('Created')->dateTime()->placeholder('—'),
            ]);
    }
}

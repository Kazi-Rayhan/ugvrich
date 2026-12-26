<?php

namespace App\Providers\Filament;

use App\Filament\Pages\AdmissionMatching;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\IdeaBoard;
use App\Filament\Pages\ManageSiteSettings;
use App\Filament\Pages\ReportsAnalytics;
use App\Filament\Resources\AdmissionIntegration\AdmissionIntegrationResource;
use App\Filament\Resources\AffiliateLeads\AffiliateLeadResource;
use App\Filament\Resources\AffiliateProgrammes\AffiliateProgrammeResource;
use App\Filament\Resources\Affiliates\AffiliateResource;
use App\Filament\Resources\AffiliateWithdrawals\AffiliateWithdrawalResource;
use App\Filament\Resources\Clients\ClientResource;
use App\Filament\Resources\ConsultancyApplications\ConsultancyApplicationResource;
use App\Filament\Resources\ConsultancyEngagementPolicies\ConsultancyEngagementPolicyResource;
use App\Filament\Resources\ConsultancyEngagements\ConsultancyEngagementResource;
use App\Filament\Resources\ConsultancyRequests\ConsultancyRequestResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\CoreAreas\CoreAreaResource;
use App\Filament\Resources\CourseBatches\CourseBatchResource;
use App\Filament\Resources\Experts\ExpertResource;
use App\Filament\Resources\ExpertWallets\ExpertWalletResource;
use App\Filament\Resources\Facilities\FacilityResource;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\FinanceAccounts\FinanceAccountResource;
use App\Filament\Resources\FinanceTransactions\FinanceTransactionResource;
use App\Filament\Resources\FundingOpportunities\FundingOpportunityResource;
use App\Filament\Resources\IdeaSubmissions\IdeaSubmissionResource;
use App\Filament\Resources\InnovationAreas\InnovationAreaResource;
use App\Filament\Resources\Innovations\InnovationResource;
use App\Filament\Resources\InnovatorRegistrationPolicies\InnovatorRegistrationPolicyResource;
use App\Filament\Resources\Innovators\InnovatorResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Proposals\ProposalResource;
use App\Filament\Resources\Publications\PublicationResource;
use App\Filament\Resources\ResearcherUsers\ResearcherUserResource;
use App\Filament\Resources\ResearchFundings\ResearchFundingResource;
use App\Filament\Resources\ResearchIdeas\ResearchIdeaResource;
use App\Filament\Resources\ResearchManuscripts\ResearchManuscriptResource;
use App\Filament\Resources\ResearchProposals\ResearchProposalResource;
use App\Filament\Resources\ResearchSupports\ResearchSupportResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\ServiceCategories\ServiceCategoryResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Settings\SettingResource;
use App\Filament\Resources\Signatures\SignatureResource;
use App\Filament\Resources\Stats\StatResource;
use App\Filament\Resources\StudentMemberships\StudentMembershipResource;
use App\Filament\Resources\StudentTeams\StudentTeamResource;
use App\Filament\Resources\Subscribers\SubscriberResource;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\WalletWithdrawals\WalletWithdrawalResource;
use App\Filament\Resources\WorkOrders\WorkOrderResource;
use App\Models\ConsultancyRequest;
use App\Models\ContactMessage;
use App\Models\IdeaSubmission;
use App\Models\ResearchFunding;
use App\Models\ResearchIdea;
use App\Models\ResearchManuscript;
use App\Models\ResearchProposal;
use App\Models\ResearchSupport;
use App\Models\StudentMembership;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Support\Icons\Heroicon;

/**
 * The management dashboard's left menu, in the order the RICH office works.
 *
 * Several entries open the same resource pre-filtered — Research, Innovation
 * and Consultancy projects are all Projects, Funding is a kind of Publication,
 * Events are Posts — so each item decides for itself when it is the active one.
 */
class AdminNavigation
{
    public function __invoke(NavigationBuilder $builder): NavigationBuilder
    {
        return $builder->groups([
            NavigationGroup::make()->items([
                NavigationItem::make('Dashboard')
                    ->icon(Heroicon::OutlinedHome)
                    ->url(fn () => Dashboard::getUrl())
                    ->isActiveWhen(fn () => request()->routeIs(Dashboard::getRouteName())),

                NavigationItem::make('Reports & Analytics')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->url(fn () => ReportsAnalytics::getUrl())
                    ->visible(fn () => ReportsAnalytics::canAccess())
                    ->isActiveWhen(fn () => request()->routeIs(ReportsAnalytics::getRouteName())),
            ]),

            NavigationGroup::make('Research Deputy Director')
                ->icon(Heroicon::OutlinedBeaker)
                ->collapsible()
                ->items([
                    $this->resource(__('researcher.users_menu'), null, ResearcherUserResource::class),
                    $this->filtered('Research Projects', null, ProjectResource::class, 'type', 'research'),
                    $this->resource('Research Ideas', null, ResearchIdeaResource::class)
                        ->badge(fn () => ($n = ResearchIdea::whereIn('status', ['submitted', 'under_review'])->count()) ? (string) $n : null, 'warning'),
                    $this->resource('Research Proposals', null, ResearchProposalResource::class)
                        ->badge(fn () => ($n = ResearchProposal::whereIn('status', ['submitted', 'under_review'])->count()) ? (string) $n : null, 'warning'),
                    $this->resource('Manuscripts', null, ResearchManuscriptResource::class)
                        ->badge(fn () => ($n = ResearchManuscript::whereIn('status', ['submitted', 'internal_review'])->count()) ? (string) $n : null, 'warning'),
                    $this->resource('Research Support', null, ResearchSupportResource::class)
                        ->badge(fn () => ($n = ResearchSupport::where('status', 'new')->count()) ? (string) $n : null, 'warning'),
                    $this->resource('Funding Decisions', null, ResearchFundingResource::class)
                        ->badge(fn () => ($n = ResearchFunding::where('status', 'pending')->count()) ? (string) $n : null, 'warning'),
                    $this->resource('Funding Opportunities', null, FundingOpportunityResource::class),
                ]),

            NavigationGroup::make('Innovation Deputy Director')
                ->icon(Heroicon::OutlinedLightBulb)
                ->collapsible()
                ->items([
                    $this->resource('Idea Submissions', null, IdeaSubmissionResource::class)
                        ->badge(fn () => ($n = IdeaSubmission::where('status', 'new')->count()) ? (string) $n : null, 'warning'),
                    $this->resource('Innovator Policies', null, InnovatorRegistrationPolicyResource::class),
                    $this->resource('Innovator', null, InnovatorResource::class),
                    NavigationItem::make('Idea Board')
                        ->url(fn () => IdeaBoard::getUrl())
                        ->visible(fn () => IdeaBoard::canAccess())
                        ->isActiveWhen(fn () => request()->routeIs(IdeaBoard::getRouteName())),
                    $this->filtered('Innovation Projects', null, ProjectResource::class, 'type', 'innovation'),
                    $this->resource('Students / Teams', null, StudentTeamResource::class),
                    $this->filtered('Patent & IP', null, ProjectResource::class, 'ip', 'protected'),
                    $this->filtered('Prototype Management', null, ProjectResource::class, 'stage', 'prototype'),
                    $this->filtered('Startup & Incubation', null, ProjectResource::class, 'commercialization_status', 'incubating'),
                ]),

            NavigationGroup::make('Consultancy Deputy Director')
                ->icon(Heroicon::OutlinedBriefcase)
                ->collapsible()
                ->items([
                    $this->resource('Consultancy Requests', null, ConsultancyRequestResource::class)
                        ->badge(fn () => ($n = ConsultancyRequest::where('status', 'new')->count()) ? (string) $n : null, 'warning'),
                    $this->filtered('Consultancy Projects', null, ProjectResource::class, 'type', 'consultancy'),
                    $this->resource('Consultancy Expert Applications', null, ConsultancyApplicationResource::class),
                    $this->resource('Experts', null, ExpertResource::class)
                        ->url(fn () => ExpertResource::getUrl('index', ['filters' => [
                            'type' => ['value' => 'expert'],
                            'signed_agreement' => ['isActive' => true],
                        ]]))
                        ->isActiveWhen(fn () => request()->routeIs(ExpertResource::getRouteBaseName().'.*')
                            && request()->boolean('filters.signed_agreement.isActive')),
                    $this->resource(__('consultancy_engagement.expert_agreements'), null, ConsultancyEngagementResource::class),
                    $this->resource(__('consultancy_engagement.policies'), null, ConsultancyEngagementPolicyResource::class),
                    $this->resource(__('expert_wallet.wallet_admin'), null, ExpertWalletResource::class),
                    $this->resource(__('expert_wallet.withdrawal_admin'), null, WalletWithdrawalResource::class),
                ]),

            // Proposal → order → payments, for the consultancy services.
            NavigationGroup::make('Consultancy Sales')
                ->icon(Heroicon::OutlinedBanknotes)
                ->collapsible()
                ->items([
                    $this->resource('Work Orders', null, WorkOrderResource::class)
                        ->isActiveWhen(fn () => request()->routeIs(
                            ProposalResource::getRouteBaseName().'.*',
                            WorkOrderResource::getRouteBaseName().'.*',
                        )),
                    $this->resource('Orders', null, OrderResource::class),
                    $this->resource('Clients', null, ClientResource::class),
                    $this->resource('Batches', null, CourseBatchResource::class),
                ]),

            NavigationGroup::make('Finance')
                ->icon(Heroicon::OutlinedWallet)
                ->collapsible()
                ->items([
                    $this->resource('Accounts', null, FinanceAccountResource::class),
                    NavigationItem::make('Transactions')
                        ->url(fn () => FinanceTransactionResource::getUrl('index'))
                        ->visible(fn () => FinanceTransactionResource::canViewAny())
                        ->isActiveWhen(fn () => request()->routeIs(FinanceTransactionResource::getRouteBaseName().'.index')),
                    NavigationItem::make('Transfers')
                        ->url(fn () => FinanceTransactionResource::getUrl('transfers'))
                        ->visible(fn () => FinanceTransactionResource::canViewAny())
                        ->isActiveWhen(fn () => request()->routeIs(FinanceTransactionResource::getRouteBaseName().'.transfers')),
                ]),

            // Earn with us: programmes and their review, partners' leads, payouts.
            NavigationGroup::make('PR Programme')
                ->icon(Heroicon::OutlinedMegaphone)
                ->collapsible()
                ->items([
                    $this->admin('PR programmes', AffiliateProgrammeResource::class),
                    $this->admin('PR partners', AffiliateResource::class),
                    NavigationItem::make('Admission matching')
                        ->url(fn () => AdmissionMatching::getUrl())
                        ->visible(fn () => AdmissionMatching::canAccess())
                        ->isActiveWhen(fn () => request()->routeIs(AdmissionMatching::getRouteName())),
                    $this->admin('PR leads', AffiliateLeadResource::class),
                    $this->admin('Admission Integration', AdmissionIntegrationResource::class),
                    $this->admin('PR withdrawals', AffiliateWithdrawalResource::class),
                ]),

            NavigationGroup::make('Research Frontend')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->collapsible()
                ->collapsed()
                ->items([
                    $this->filtered('Publications', null, PublicationResource::class, 'kind', null),
                    $this->filtered('Funding & Grants', null, PublicationResource::class, 'kind', 'funded-project'),
                ]),

            NavigationGroup::make('Innovation Frontend')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->collapsible()
                ->collapsed()
                ->items([
                    $this->resource('Innovation Areas', null, InnovationAreaResource::class),
                    $this->resource('Innovations', null, InnovationResource::class),
                ]),

            NavigationGroup::make('Consultancy Frontend')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->collapsible()
                ->collapsed()
                ->items([
                    $this->resource('Service Categories', null, ServiceCategoryResource::class),
                    $this->resource('Services', null, ServiceResource::class),
                ]),

            NavigationGroup::make('Shared Website Content')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->collapsible()
                ->collapsed()
                ->items([
                    $this->resource('Experts & Administration', null, ExpertResource::class)
                        ->isActiveWhen(fn () => request()->routeIs(ExpertResource::getRouteBaseName().'.*')
                            && ! request()->boolean('filters.signed_agreement.isActive')),
                    $this->resource('Industry Partners', null, PartnerResource::class),
                    $this->resource('Labs & Equipment', null, FacilityResource::class),
                    $this->filtered('News', null, PostResource::class, 'type', 'news'),
                    $this->filtered('Events & Training', null, PostResource::class, 'type', 'event'),
                    $this->resource('Core Areas', null, CoreAreaResource::class),
                    $this->resource('Testimonials', null, TestimonialResource::class),
                    $this->resource('FAQs', null, FaqResource::class),
                    $this->resource('Homepage Figures', null, StatResource::class),
                ]),

            NavigationGroup::make('Users & Permissions')->items([
                $this->resource('Users', Heroicon::OutlinedUsers, UserResource::class),
                $this->resource('Roles', Heroicon::OutlinedShieldCheck, RoleResource::class),
                $this->resource('Permissions', Heroicon::OutlinedKey, PermissionResource::class),
                $this->resource('Signatures', Heroicon::OutlinedPencilSquare, SignatureResource::class),
                NavigationItem::make('Settings')
                    ->icon(Heroicon::OutlinedCog8Tooth)
                    ->url(fn () => ManageSiteSettings::getUrl())
                    ->visible(fn () => ManageSiteSettings::canAccess())
                    ->isActiveWhen(fn () => request()->routeIs(ManageSiteSettings::getRouteName())
                        || request()->routeIs(SettingResource::getRouteBaseName().'.*')),
            ]),

            // Submissions from the public site that are not ideas.
            NavigationGroup::make('Inbox')
                ->icon(Heroicon::OutlinedInbox)
                ->collapsible()
                ->items([
                    $this->resource('Contact Messages', null, ContactMessageResource::class)
                        ->badge(fn () => ($n = ContactMessage::where('status', 'new')->count()) ? (string) $n : null, 'warning'),
                    // The /apprenticeship form (formerly "membership") files its applications here.
                    $this->resource('Apprenticeship Applications', null, StudentMembershipResource::class)
                        ->badge(fn () => ($n = StudentMembership::where('status', 'new')->count()) ? (string) $n : null, 'warning'),
                    $this->resource('Subscribers', null, SubscriberResource::class),
                ]),
        ]);
    }

    /**
     * A link to a PR page, shown to whoever its permissions let in, carrying
     * the page's own badge (what is waiting for review, checking or payment).
     */
    protected function admin(string $label, string $resource): NavigationItem
    {
        return NavigationItem::make($label)
            ->url(fn () => $resource::getUrl('index'))
            ->visible(fn () => $resource::canAccess())
            ->badge(fn () => $resource::getNavigationBadge(), fn () => $resource::getNavigationBadgeColor())
            ->isActiveWhen(fn () => request()->routeIs($resource::getRouteBaseName().'.*'));
    }

    /** A plain link to a resource's list, active anywhere inside that resource. */
    protected function resource(string $label, $icon, string $resource): NavigationItem
    {
        return NavigationItem::make($label)
            ->icon($icon)
            ->url(fn () => $resource::getUrl('index'))
            ->visible(fn () => $resource::canViewAny())
            ->isActiveWhen(fn () => request()->routeIs($resource::getRouteBaseName().'.*'));
    }

    /**
     * A link to a resource's list with one filter applied. It is active only
     * while that filter is the one in the address, so sibling items that open
     * the same resource do not all light up together.
     */
    protected function filtered(string $label, $icon, string $resource, string $filter, ?string $value): NavigationItem
    {
        return NavigationItem::make($label)
            ->icon($icon)
            ->url(fn () => $resource::getUrl('index', $value === null ? [] : ['filters' => [$filter => ['value' => $value]]]))
            ->visible(fn () => $resource::canViewAny())
            ->isActiveWhen(fn () => request()->routeIs($resource::getRouteBaseName().'.*')
                && request()->input("filters.{$filter}.value") === $value);
    }
}

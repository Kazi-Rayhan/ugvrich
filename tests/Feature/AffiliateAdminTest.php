<?php

namespace Tests\Feature;

use App\Filament\Pages\AdmissionMatching;
use App\Filament\Resources\AffiliateLeads\Pages\EditAffiliateLead;
use App\Filament\Resources\AffiliateLeads\Pages\ListAffiliateLeads;
use App\Filament\Resources\AffiliateProgrammes\AffiliateProgrammeResource;
use App\Filament\Resources\AffiliateProgrammes\Pages\EditAffiliateProgramme;
use App\Filament\Resources\AffiliateProgrammes\Pages\ListAffiliateProgrammes;
use App\Filament\Resources\Affiliates\Pages\ListAffiliates;
use App\Filament\Resources\Affiliates\Pages\ViewAffiliate;
use App\Filament\Resources\AffiliateWithdrawals\Pages\EditAffiliateWithdrawal;
use App\Filament\Resources\AffiliateWithdrawals\Pages\ListAffiliateWithdrawals;
use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateWithdrawal;
use App\Models\ConsultancyApplication;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AffiliateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_menu_has_a_pr_programme_group(): void
    {
        AffiliateProgramme::create(['title' => 'Hospital Referral', 'summary' => 'Refer patients.',
            'category' => 'health', 'status' => AffiliateProgramme::PENDING, 'position' => 9]);
        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));

        $this->get('/admin')->assertOk()
            ->assertSeeInOrder(['PR Programme', 'PR programmes', '1', 'PR leads', 'PR withdrawals'])
            ->assertSee('/admin/affiliate-programmes', escape: false)
            ->assertSee('/admin/affiliate-leads', escape: false)
            ->assertSee('/admin/affiliate-withdrawals', escape: false);
    }

    public function test_the_dashboard_home_shows_pr_partner_and_lead_figures(): void
    {
        $affiliate = Affiliate::enrol(User::factory()->create(['role' => User::AFFILIATE]));
        $affiliate->leads()->create(['programme' => 'ambassador', 'name' => 'Rafi', 'phone' => '01811223344', 'status' => AffiliateLead::PENDING]);
        $affiliate->leads()->create(['programme' => 'ambassador', 'name' => 'Mita', 'phone' => '01811223355', 'status' => AffiliateLead::PAID, 'reward_minor' => 150000]);

        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));
        $this->get('/admin')->assertOk()
            ->assertSeeInOrder(['affiliate-leads?tab=all', '>2</span>', 'PR leads', '/admin/pr-partners', '>1</span>', 'PR partners', 'Active Projects'], escape: false)
            ->assertSee('/admin/affiliate-leads?tab=all', escape: false)
            ->assertDontSee('PRs waiting for verification')->assertDontSee('PR rewards paid');

        // Roles without the PR permissions see no PR figures.
        $role = Role::create(['name' => 'desk', 'display_name' => 'Desk', 'group' => Role::DASHBOARD]);
        $role->permissions()->sync(Permission::where('name', User::ACCESS_PANEL)->pluck('id'));
        $this->actingAs(User::factory()->create(['role' => User::ADMIN, 'role_id' => $role->id]));
        $this->get('/admin')->assertOk()->assertDontSee('affiliate-leads?tab=all', escape: false);
    }

    public function test_staff_confirm_a_lead_and_pay_its_reward_into_the_wallet(): void
    {
        $affiliate = Affiliate::enrol(User::factory()->create(['role' => User::AFFILIATE]));
        $affiliate->update(['verified_at' => now()]);
        $lead = $affiliate->leads()->create(['programme' => 'kingston-ambassador', 'name' => 'Rafi', 'phone' => '01811223344', 'status' => AffiliateLead::PENDING]);
        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));

        $this->get('/admin/affiliate-leads')->assertOk()->assertSee('Rafi');
        $this->get('/admin/affiliate-withdrawals')->assertOk();

        Livewire::test(EditAffiliateLead::class, ['record' => $lead->id])
            ->assertDontSee('Admission date')
            ->fillForm(['status' => AffiliateLead::PAID, 'reward_minor' => null, 'confirmed_on' => null])
            ->assertSee('Admission date')
            ->call('save')
            ->assertHasFormErrors(['reward_minor' => 'required', 'confirmed_on' => 'required']);

        Livewire::test(EditAffiliateLead::class, ['record' => $lead->id])
            ->fillForm(['status' => AffiliateLead::PAID, 'reward_minor' => '5000', 'confirmed_on' => '2027-01-20'])
            ->call('save')
            ->assertHasNoFormErrors();

        $lead->refresh();
        $this->assertSame('2027-01-20', $lead->confirmed_on->toDateString());
        $this->assertSame(500000, $lead->reward_minor);
        $this->assertNotNull($lead->paid_at);
        $this->assertSame(500000, $affiliate->balanceMinor());

        $withdrawal = $affiliate->withdrawals()->create([
            'amount_minor' => 200000, 'method' => AffiliateWithdrawal::BKASH, 'destination' => ['number' => '01711000000'],
            'status' => AffiliateWithdrawal::PROCESSING, 'request_key' => (string) Str::uuid(),
        ]);
        Livewire::test(ListAffiliateWithdrawals::class)->callTableAction('certify', $withdrawal);
        $this->get('/admin/affiliate-withdrawals/'.$withdrawal->id.'/edit')->assertOk()->assertSee('bKash 01711000000');

        Livewire::test(EditAffiliateWithdrawal::class, ['record' => $withdrawal->id])
            ->fillForm(['status' => AffiliateWithdrawal::PAID, 'note' => 'TX 8H2K'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertNotNull($withdrawal->fresh()->paid_at);
        $this->assertSame(300000, $affiliate->balanceMinor());
    }

    public function test_staff_review_a_consultants_programme(): void
    {
        $consultant = User::factory()->create();
        ConsultancyApplication::create([
            'user_id' => $consultant->id, 'name' => $consultant->name, 'email' => $consultant->email,
            'phone' => '1234567', 'location' => 'Barishal', 'occupation' => 'Consultant',
            'service_category_id' => ServiceCategory::create(['name' => 'Health', 'slug' => 'health'])->id,
            'education' => [], 'skills' => [], 'status' => ConsultancyApplication::APPROVED, 'signed_at' => now(),
        ]);
        $programme = AffiliateProgramme::create([
            'owner_id' => $consultant->id, 'title' => 'Hospital Referral', 'summary' => 'Refer patients.',
            'category' => 'consultancy', 'status' => AffiliateProgramme::PENDING, 'submitted_at' => now(),
        ]);
        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));

        $this->get('/admin/affiliate-programmes')->assertOk()->assertSee('Hospital Referral');
        $this->assertSame('1', AffiliateProgrammeResource::getNavigationBadge());

        // Sent back with a note the consultant sees.
        Livewire::test(ListAffiliateProgrammes::class)
            ->callTableAction('sendBack', $programme, ['note' => 'Add a thumbnail.'])
            ->assertHasNoTableActionErrors();
        $this->assertSame([AffiliateProgramme::DRAFT, 'Add a thumbnail.'], [$programme->fresh()->status, $programme->fresh()->review_note]);
        $this->actingAs($consultant)->get('/en/expert/dashboard/referral-programmes')->assertSee('Add a thumbnail.');

        // Sent again, then approved from its edit page.
        $programme->refresh()->update(['status' => AffiliateProgramme::PENDING, 'review_note' => null]);
        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));
        Livewire::test(EditAffiliateProgramme::class, ['record' => $programme->slug])->callAction('approve');
        $this->assertSame(AffiliateProgramme::LIVE, $programme->fresh()->status);
        $this->assertNotNull($programme->fresh()->published_at);
        $this->get('/en/earn-with-us')->assertSee('Hospital Referral');

        Livewire::test(ListAffiliateProgrammes::class)->callTableAction('close', $programme);
        $this->assertSame(AffiliateProgramme::CLOSED, $programme->fresh()->status);
        Livewire::test(ListAffiliateProgrammes::class)->callTableAction('reopen', $programme);
        $this->assertSame(AffiliateProgramme::LIVE, $programme->fresh()->status);
    }

    public function test_paying_or_rejecting_a_withdrawal_needs_a_note_and_is_final(): void
    {
        $affiliate = Affiliate::enrol(User::factory()->create(['role' => User::AFFILIATE]));
        $withdrawal = $affiliate->withdrawals()->create([
            'amount_minor' => 2500000, 'method' => AffiliateWithdrawal::BANK, 'status' => AffiliateWithdrawal::PROCESSING,
            'destination' => ['bank' => 'Sonali Bank', 'account_name' => 'Rafi', 'account_number' => '0123456789', 'branch' => 'Barishal', 'routing_number' => '200060541'],
            'request_key' => (string) Str::uuid(),
        ]);
        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));

        $this->get('/admin/affiliate-withdrawals/'.$withdrawal->id.'/edit')->assertOk()
            ->assertSee('Sonali Bank, Barishal, Rafi, 0123456789, routing 200060541');

        Livewire::test(EditAffiliateWithdrawal::class, ['record' => $withdrawal->id])
            ->fillForm(['status' => AffiliateWithdrawal::REJECTED, 'note' => ''])
            ->call('save')
            ->assertHasFormErrors(['note' => 'required']);

        Livewire::test(EditAffiliateWithdrawal::class, ['record' => $withdrawal->id])
            ->fillForm(['status' => AffiliateWithdrawal::REJECTED, 'note' => 'The account name does not match.'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(AffiliateWithdrawal::REJECTED, $withdrawal->fresh()->status);

        // A decided request stays decided.
        Livewire::test(EditAffiliateWithdrawal::class, ['record' => $withdrawal->id])
            ->assertFormFieldIsDisabled('status')
            ->fillForm(['status' => AffiliateWithdrawal::PAID])
            ->call('save');
        $this->assertSame(AffiliateWithdrawal::REJECTED, $withdrawal->fresh()->status);

        $nagad = $affiliate->withdrawals()->create([
            'amount_minor' => 500000, 'method' => AffiliateWithdrawal::NAGAD, 'status' => AffiliateWithdrawal::PROCESSING,
            'destination' => ['number' => '01811223344', 'name' => 'Rafi'], 'request_key' => (string) Str::uuid(),
        ]);
        $this->get('/admin/affiliate-withdrawals')->assertOk()->assertSee('Nagad ••3344');
        $this->get('/admin/affiliate-withdrawals/'.$nagad->id.'/edit')->assertSee('Nagad 01811223344, Rafi');
    }

    public function test_the_pr_pages_go_by_role_permissions(): void
    {
        $role = Role::create(['name' => 'pr_desk', 'display_name' => 'PR desk', 'group' => Role::DASHBOARD]);
        $role->permissions()->sync(Permission::where('name', User::ACCESS_PANEL)->pluck('id'));
        $staff = User::factory()->create(['role' => User::ADMIN, 'role_id' => $role->id]);
        AffiliateProgramme::create(['title' => 'Hospital Referral', 'summary' => 'Refer patients.',
            'category' => 'health', 'status' => AffiliateProgramme::PENDING, 'position' => 9]);

        $this->actingAs($staff)->get('/admin')->assertOk()->assertDontSee('PR withdrawals');
        $this->get('/admin/affiliate-programmes')->assertForbidden();
        $this->get('/admin/affiliate-withdrawals')->assertForbidden();

        // Listing programmes, but not reviewing them or touching partner money.
        $role->permissions()->attach(Permission::where('name', 'view_any_affiliate_programme')->value('id'));
        $staff->forgetPermissions();
        $this->get('/admin/affiliate-programmes')->assertOk()->assertSee('Hospital Referral')->assertDontSee('Approve and publish');
        $this->get('/admin/affiliate-leads')->assertForbidden();

        // The Consultancy Director role is given the whole programme by the migration.
        $director = Role::where('name', 'consultancy_director')->firstOrFail();
        $this->actingAs(User::factory()->create(['role' => User::ADMIN, 'role_id' => $director->id]));
        $this->get('/admin')->assertOk()->assertSeeInOrder(['PR programmes', 'PR leads', 'PR withdrawals']);
        $this->get('/admin/affiliate-programmes')->assertOk()->assertSee('Approve and publish');
        $this->get('/admin/affiliate-leads')->assertOk();
        $this->get('/admin/affiliate-withdrawals')->assertOk();
    }

    public function test_staff_verify_and_block_pr_partners(): void
    {
        $user = User::factory()->create(['role' => User::AFFILIATE, 'name' => 'Nila Das']);
        $affiliate = $this->withPrDetails(Affiliate::enrol($user), ['participant_type' => Affiliate::STAFF, 'identity_number' => 'EMP-0042']);
        $affiliate->enrolments()->create(['programme' => 'partnership', 'status' => AffiliateEnrolment::APPROVED, 'approved_at' => now()]);
        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));

        $this->get('/admin')->assertOk()->assertSeeInOrder(['PR partners', '1', 'PR leads']);
        $this->get('/admin/pr-partners')->assertOk()->assertSee('Nila Das')->assertSee('Waiting for verification');
        $this->get('/admin/pr-partners/'.$affiliate->id)->assertOk()->assertSee('Employee ID')->assertSee('EMP-0042');

        Livewire::test(ListAffiliates::class)->callTableAction('verify', $affiliate);
        $this->assertNotNull($affiliate->fresh()->verified_at);

        Livewire::test(ViewAffiliate::class, ['record' => $affiliate->id])
            ->callAction('block', ['reason' => 'Fake leads were sent.'])
            ->assertHasNoActionErrors();
        $this->assertTrue($affiliate->fresh()->isBlocked());

        // A blocked PR keeps their history but cannot send leads, and sees why.
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', ['programme' => 'partnership', 'name' => 'A', 'phone' => '01712345678'])
            ->assertSessionHasErrorsIn('lead', 'programme');
        $this->get('/en/affiliate/dashboard')->assertSee('Fake leads were sent.');
    }

    public function test_a_lead_moves_from_the_admission_office_to_rich_verification(): void
    {
        $this->travelTo('2027-01-10 10:00');
        $user = User::factory()->create(['role' => User::AFFILIATE]);
        $affiliate = $this->withPrDetails(Affiliate::enrol($user));
        $lead = $affiliate->leads()->create(['programme' => 'kingston-ambassador', 'name' => 'Rafi', 'phone' => '01811-223344',
            'level' => 'undergraduate', 'points' => 100, 'interest' => 'CSE', 'status' => AffiliateLead::PENDING]);

        // The Admission Office sees one page, and only the lead it searches for.
        $office = User::factory()->create(['role' => User::ADMIN, 'role_id' => Role::where('name', 'admission_office')->value('id')]);
        $this->actingAs($office)->get('/admin/admission-matching')->assertOk();
        $this->get('/admin/affiliate-leads')->assertForbidden();
        $this->get('/admin/pr-partners')->assertForbidden();
        Livewire::test(AdmissionMatching::class)->assertCanNotSeeTableRecords([$lead])
            ->searchTable('০১৮১১ ২২৩৩৪৪')->assertCanSeeTableRecords([$lead])
            ->searchTable($lead->reference)->assertCanSeeTableRecords([$lead])
            // An admission before the lead was registered does not count.
            ->callTableAction('admit', $lead, ['admitted_on' => '2027-01-09'])->assertHasTableActionErrors(['admitted_on']);

        $this->travelTo('2027-01-12 11:00');
        // The lead was registered on 10 January: an admission that same day is too late for it.
        Livewire::test(AdmissionMatching::class)->searchTable($lead->reference)
            ->callTableAction('admit', $lead, ['admitted_on' => '2027-01-10'])->assertHasTableActionErrors(['admitted_on']);
        // A day after it was registered, it counts.
        Livewire::test(AdmissionMatching::class)->searchTable($lead->reference)
            ->callTableAction('admit', $lead, ['admitted_on' => '2027-01-11'])->assertHasNoTableActionErrors();
        $lead->refresh();
        $this->assertSame([AffiliateLead::ADMITTED, '2027-01-11', $office->id], [$lead->status, $lead->confirmed_on->toDateString(), $lead->admitted_by]);
        $this->assertSame('2027-01-19', $lead->verifyBy()->toDateString());

        // RICH verifies within 7 days, and only once the PR's ID and age are checked.
        $admin = User::factory()->create(['role' => User::ADMIN]);
        $this->actingAs($admin)->get('/admin')->assertSeeInOrder(['PR leads', '1']);
        Livewire::test(ListAffiliateLeads::class)->callTableAction('verify', $lead);
        $this->assertSame(AffiliateLead::ADMITTED, $lead->fresh()->status);
        $affiliate->update(['verified_at' => now()]);
        Livewire::test(ListAffiliateLeads::class)->callTableAction('verify', $lead);
        $this->assertSame([AffiliateLead::PAID, 100000, $admin->id], [$lead->fresh()->status, $lead->fresh()->reward_minor, $lead->fresh()->verified_by]);
        $this->assertSame(100000, $affiliate->fresh()->balanceMinor());

        // Cancelled within 30 days of admission: the reward leaves the wallet.
        $this->travelTo('2027-02-05 09:00');
        Livewire::test(ListAffiliateLeads::class)->set('activeTab', 'paid')->callTableAction('cancel', $lead, ['reason' => 'Admission withdrawn']);
        $this->assertSame(AffiliateLead::CANCELLED, $lead->fresh()->status);
        $this->assertSame(0, $affiliate->fresh()->balanceMinor());
        $this->actingAs($user)->get('/en/affiliate/dashboard/leads')->assertSee('Admission cancelled');
    }

    public function test_rich_verifies_a_pending_lead_and_its_points_reach_the_pr_dashboard(): void
    {
        $this->travelTo('2027-01-10 10:00');
        $user = User::factory()->create(['role' => User::AFFILIATE]);
        $affiliate = $this->withPrDetails(Affiliate::enrol($user));
        $affiliate->update(['verified_at' => now()]);
        $lead = $affiliate->leads()->create(['programme' => 'kingston-ambassador', 'name' => 'Mitu', 'phone' => '01911-223344',
            'level' => 'undergraduate', 'points' => 100, 'status' => AffiliateLead::PENDING]);

        $admin = User::factory()->create(['role' => User::ADMIN]);
        $this->actingAs($admin);
        Livewire::test(ListAffiliateLeads::class)
            ->assertTableActionVisible('verify', $lead)
            ->callTableAction('verify', $lead, ['confirmed_on' => '2027-01-10', 'reward' => 1500])
            ->assertHasNoTableActionErrors();

        $lead->refresh();
        $this->assertSame([AffiliateLead::PAID, 150000, '2027-01-10', $admin->id], [$lead->status, $lead->reward_minor, $lead->confirmed_on->toDateString(), $lead->verified_by]);
        $this->assertSame(150000, $affiliate->fresh()->balanceMinor());
        Livewire::test(ListAffiliateLeads::class)->set('activeTab', 'paid')->assertTableActionHidden('verify', $lead);
    }

    public function test_partners_cannot_open_the_affiliate_admin(): void
    {
        $user = User::factory()->create(['role' => User::AFFILIATE]);
        Affiliate::enrol($user);

        $this->actingAs($user)->get('/admin/affiliate-leads')->assertForbidden();
    }
}

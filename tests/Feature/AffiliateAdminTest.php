<?php

namespace Tests\Feature;

use App\Filament\Resources\AffiliateLeads\Pages\EditAffiliateLead;
use App\Filament\Resources\AffiliateProgrammes\AffiliateProgrammeResource;
use App\Filament\Resources\AffiliateProgrammes\Pages\EditAffiliateProgramme;
use App\Filament\Resources\AffiliateProgrammes\Pages\ListAffiliateProgrammes;
use App\Filament\Resources\AffiliateWithdrawals\Pages\EditAffiliateWithdrawal;
use App\Models\Affiliate;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateWithdrawal;
use App\Models\ConsultancyApplication;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AffiliateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_confirm_a_lead_and_pay_its_reward_into_the_wallet(): void
    {
        $affiliate = Affiliate::enrol(User::factory()->create(['role' => User::AFFILIATE]));
        $lead = $affiliate->leads()->create(['programme' => 'ambassador', 'name' => 'Rafi', 'phone' => '01811223344', 'status' => AffiliateLead::PENDING]);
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

    public function test_partners_cannot_open_the_affiliate_admin(): void
    {
        $user = User::factory()->create(['role' => User::AFFILIATE]);
        Affiliate::enrol($user);

        $this->actingAs($user)->get('/admin/affiliate-leads')->assertForbidden();
    }
}

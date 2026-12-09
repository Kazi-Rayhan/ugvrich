<?php

namespace Tests\Feature;

use App\Filament\Resources\AffiliateLeads\Pages\EditAffiliateLead;
use App\Filament\Resources\AffiliateWithdrawals\Pages\EditAffiliateWithdrawal;
use App\Models\Affiliate;
use App\Models\AffiliateLead;
use App\Models\AffiliateWithdrawal;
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

    public function test_partners_cannot_open_the_affiliate_admin(): void
    {
        $user = User::factory()->create(['role' => User::AFFILIATE]);
        Affiliate::enrol($user);

        $this->actingAs($user)->get('/admin/affiliate-leads')->assertForbidden();
    }
}

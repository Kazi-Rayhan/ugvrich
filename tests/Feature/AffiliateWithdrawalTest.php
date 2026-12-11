<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateLead;
use App\Models\AffiliateWithdrawal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AffiliateWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/en/affiliate/dashboard/wallet/withdrawals';

    public function test_less_than_the_minimum_is_refused(): void
    {
        $user = $this->partnerWith(5000000);

        $this->actingAs($user)->post(self::URL, $this->mobile(['amount' => '99']))
            ->assertSessionHasErrorsIn('withdraw', ['amount' => 'The smallest withdrawal is BDT 100.']);
        $this->assertSame(0, AffiliateWithdrawal::count());
    }

    public function test_up_to_ten_thousand_goes_to_mobile_banking(): void
    {
        $user = $this->partnerWith(5000000);

        // Bank details do not count for a small amount.
        $this->actingAs($user)->post(self::URL, $this->bank(['amount' => '10000']))
            ->assertSessionHasErrorsIn('withdraw', ['method', 'number', 'holder']);

        $this->post(self::URL, $this->mobile(['amount' => '10000', 'method' => 'nagad', 'number' => '+88 ০১৮১১-২২৩৩৪৪']))
            ->assertSessionHasNoErrors();
        $withdrawal = AffiliateWithdrawal::sole();
        $this->assertSame([1000000, AffiliateWithdrawal::NAGAD], [$withdrawal->amount_minor, $withdrawal->method]);
        $this->assertSame(['number' => '01811223344', 'name' => 'Rafi Ahmed'], $withdrawal->destination);
        $this->assertSame('Nagad ••3344', $withdrawal->destinationLabel());

        $this->post(self::URL, $this->mobile(['amount' => '500', 'number' => '1234']))
            ->assertSessionHasErrorsIn('withdraw', 'number');
        $this->post(self::URL, $this->mobile(['amount' => '500', 'method' => 'upay']))
            ->assertSessionHasErrorsIn('withdraw', 'method');
    }

    public function test_more_than_ten_thousand_needs_a_bank_account(): void
    {
        $user = $this->partnerWith(5000000);

        $this->actingAs($user)->post(self::URL, $this->mobile(['amount' => '10001']))
            ->assertSessionHasErrorsIn('withdraw', ['bank', 'account_name', 'account_number', 'branch', 'routing_number']);
        $this->post(self::URL, $this->bank(['amount' => '25000', 'routing_number' => '1234']))
            ->assertSessionHasErrorsIn('withdraw', 'routing_number');

        $this->post(self::URL, $this->bank(['amount' => '25,000']))->assertSessionHasNoErrors();
        $withdrawal = AffiliateWithdrawal::sole();
        $this->assertSame([2500000, AffiliateWithdrawal::BANK], [$withdrawal->amount_minor, $withdrawal->method]);
        $this->assertSame([
            'bank' => 'Sonali Bank', 'account_name' => 'Rafi Ahmed', 'account_number' => '0123456789',
            'branch' => 'Barishal', 'routing_number' => '200060541',
        ], $withdrawal->destination);
        $this->assertSame(2500000, $user->affiliate->balanceMinor());
    }

    public function test_the_balance_still_caps_every_request(): void
    {
        $user = $this->partnerWith(1500000);

        $this->actingAs($user)->post(self::URL, $this->bank(['amount' => '20000']))
            ->assertSessionHasErrorsIn('withdraw', ['amount' => 'That is more than your available balance.']);
    }

    public function test_the_wallet_explains_the_limits_and_remembers_the_last_account(): void
    {
        $user = $this->partnerWith(5000000);
        $this->actingAs($user)->post(self::URL, $this->bank(['amount' => '20000']));

        $this->get('/en/affiliate/dashboard/wallet')->assertOk()
            ->assertSee('Withdraw at least BDT 100. Up to BDT 10,000 goes to mobile banking; larger amounts go to a bank account.')
            ->assertSee('data-mobile-max="10000"', escape: false)
            ->assertSee('value="200060541"', escape: false)
            ->assertSee('Rocket');
        $this->get('/affiliate/dashboard/wallet')->assertOk()->assertSee('১০,০০০ টাকা পর্যন্ত মোবাইল ব্যাংকিংয়ে যাবে');
    }

    private function mobile(array $overrides = []): array
    {
        return $overrides + ['method' => 'bkash', 'number' => '01711000000', 'holder' => 'Rafi Ahmed', 'request_key' => (string) Str::uuid()];
    }

    private function bank(array $overrides = []): array
    {
        return $overrides + [
            'bank' => 'Sonali Bank', 'account_name' => 'Rafi Ahmed', 'account_number' => '0123 456 789',
            'branch' => 'Barishal', 'routing_number' => '200060541', 'request_key' => (string) Str::uuid(),
        ];
    }

    private function partnerWith(int $paidMinor): User
    {
        $user = User::factory()->create(['role' => User::AFFILIATE, 'name' => 'Rafi Ahmed']);
        Affiliate::enrol($user)->leads()->create([
            'programme' => 'ambassador', 'name' => 'A', 'phone' => '017', 'status' => AffiliateLead::PAID, 'reward_minor' => $paidMinor,
        ]);

        return $user->fresh();
    }
}

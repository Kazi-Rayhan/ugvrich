<?php

namespace Tests\Feature;

use App\Filament\Resources\AffiliateWithdrawals\AffiliateWithdrawalResource;
use App\Filament\Resources\AffiliateWithdrawals\Pages\EditAffiliateWithdrawal;
use App\Filament\Resources\AffiliateWithdrawals\Pages\ListAffiliateWithdrawals;
use App\Models\Affiliate;
use App\Models\AffiliateLead;
use App\Models\AffiliateWithdrawal;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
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

    public function test_up_to_ten_thousand_goes_to_the_registered_wallet(): void
    {
        $user = $this->partnerWith(5000000);
        $user->affiliate->update(['payout_method' => 'nagad', 'payout_number' => '01811223344']);

        // Whatever number the form posts, the money goes to the wallet in the PR's details.
        $this->actingAs($user)->post(self::URL, $this->mobile(['amount' => '১০,০০০', 'method' => 'rocket', 'number' => '01999999999']))
            ->assertSessionHasNoErrors();
        $withdrawal = AffiliateWithdrawal::sole();
        $this->assertSame([1000000, AffiliateWithdrawal::NAGAD], [$withdrawal->amount_minor, $withdrawal->method]);
        $this->assertSame(['number' => '01811223344', 'name' => 'Rafi Ahmed'], $withdrawal->destination);
        $this->assertSame('Nagad ••3344', $withdrawal->destinationLabel());
    }

    public function test_a_pr_without_details_is_sent_to_the_profile(): void
    {
        $user = $this->partnerWith(5000000, complete: false);

        $this->actingAs($user)->post(self::URL, $this->mobile(['amount' => '500']))
            ->assertRedirect(route('en.affiliate.profile'));
        $this->assertSame(0, AffiliateWithdrawal::count());
    }

    public function test_admission_ambassador_rewards_never_go_to_a_bank(): void
    {
        $user = $this->partnerWith(5000000);

        $this->actingAs($user)->post(self::URL, $this->bank(['amount' => '25000']))
            ->assertSessionHasErrorsIn('withdraw', ['amount' => 'Admission Ambassador rewards are paid to bKash or Nagad only, up to BDT 10,000 per request. For more, send separate requests.']);
        $this->assertSame(0, AffiliateWithdrawal::count());

        $this->get('/en/affiliate/dashboard/wallet')->assertOk()
            ->assertSee('Withdraw at least BDT 100 and up to BDT 10,000 per request, paid to your registered bKash or Nagad.')
            ->assertDontSee('name="routing_number"', escape: false);
    }

    public function test_pr_partnership_earnings_over_ten_thousand_need_a_bank_account(): void
    {
        $user = $this->partnerWith(5000000, programme: 'partnership');

        $this->actingAs($user)->post(self::URL, $this->bank(['amount' => '25000', 'bank' => '', 'routing_number' => '1234']))
            ->assertSessionHasErrorsIn('withdraw', ['bank', 'routing_number']);

        $this->post(self::URL, $this->bank(['amount' => '25,000']))->assertSessionHasNoErrors();
        $withdrawal = AffiliateWithdrawal::sole();
        $this->assertSame([2500000, AffiliateWithdrawal::BANK], [$withdrawal->amount_minor, $withdrawal->method]);
        $this->assertSame([
            'bank' => 'Sonali Bank', 'account_name' => 'Rafi Ahmed', 'account_number' => '0123456789',
            'branch' => 'Barishal', 'routing_number' => '200060541',
        ], $withdrawal->destination);
        $this->assertSame(2500000, $user->affiliate->balanceMinor());

        $this->get('/en/affiliate/dashboard/wallet')->assertOk()
            ->assertSee('Withdraw at least BDT 100. Up to BDT 10,000 goes to mobile banking; larger amounts go to a bank account.')
            ->assertSee('data-mobile-max="10000"', escape: false)
            ->assertSee('value="200060541"', escape: false);
        $this->get('/affiliate/dashboard/wallet')->assertOk()->assertSee('১০,০০০ টাকা পর্যন্ত মোবাইল ব্যাংকিংয়ে যাবে');
    }

    public function test_the_balance_still_caps_every_request(): void
    {
        $user = $this->partnerWith(1500000, programme: 'partnership');

        $this->actingAs($user)->post(self::URL, $this->bank(['amount' => '20000']))
            ->assertSessionHasErrorsIn('withdraw', ['amount' => 'That is more than your available balance.']);
    }

    public function test_the_director_certifies_and_accounts_pays_within_seven_days(): void
    {
        $user = $this->partnerWith(5000000);
        $this->actingAs($user)->post(self::URL, $this->mobile(['amount' => '3000']));
        $withdrawal = AffiliateWithdrawal::sole();

        $director = User::factory()->create(['role' => User::ADMIN, 'role_id' => Role::where('name', 'rich_director')->value('id')]);
        $accounts = User::factory()->create(['role' => User::ADMIN, 'role_id' => Role::where('name', 'accounts')->value('id')]);

        // Accounts cannot pay a request the Director has not certified.
        $this->actingAs($accounts);
        $this->assertNull(AffiliateWithdrawalResource::getNavigationBadge());
        $this->get('/admin/affiliate-withdrawals/'.$withdrawal->id.'/edit')->assertOk()->assertSee('Awaiting certification');
        Livewire::test(EditAffiliateWithdrawal::class, ['record' => $withdrawal->id])
            ->fillForm(['status' => AffiliateWithdrawal::PAID, 'note' => 'TX 1'])
            ->call('save')
            ->assertHasFormErrors(['status']);
        Livewire::test(ListAffiliateWithdrawals::class)->assertTableActionHidden('certify', $withdrawal);
        $this->assertSame(AffiliateWithdrawal::PROCESSING, $withdrawal->fresh()->status);

        // The Director certifies it, but cannot pay it.
        $this->actingAs($director);
        $this->assertSame('1', AffiliateWithdrawalResource::getNavigationBadge());
        $this->get('/admin/affiliate-withdrawals')->assertOk()->assertSee('Awaiting certification');
        $this->get('/admin/affiliate-withdrawals/'.$withdrawal->id.'/edit')->assertForbidden();
        Livewire::test(ListAffiliateWithdrawals::class)->callTableBulkAction('certifyAll', [$withdrawal]);
        $withdrawal->refresh();
        $this->assertTrue($withdrawal->isCertified());
        $this->assertSame($director->id, $withdrawal->certified_by);
        $this->assertNull(AffiliateWithdrawalResource::getNavigationBadge());
        $this->actingAs($user)->get('/en/affiliate/dashboard/wallet')->assertOk()
            ->assertSee('Certified')->assertSee('Accounts pays it by');

        // Accounts pays it, recording the transaction ID; the badge turns red when it is late.
        $this->actingAs($accounts);
        $this->assertSame(['1', 'warning'], [AffiliateWithdrawalResource::getNavigationBadge(), AffiliateWithdrawalResource::getNavigationBadgeColor()]);
        $this->travel(AffiliateWithdrawal::PAY_DAYS + 1)->days();
        $this->assertTrue($withdrawal->isPayOverdue());
        $this->assertSame('danger', AffiliateWithdrawalResource::getNavigationBadgeColor());
        $this->get('/admin/affiliate-withdrawals')->assertOk()->assertSee('Certified, awaiting payment');

        Livewire::test(EditAffiliateWithdrawal::class, ['record' => $withdrawal->id])
            ->fillForm(['status' => AffiliateWithdrawal::PAID, 'note' => 'BK8H2K9'])
            ->call('save')
            ->assertHasNoFormErrors();
        $withdrawal->refresh();
        $this->assertSame([AffiliateWithdrawal::PAID, 'BK8H2K9', $accounts->id], [$withdrawal->status, $withdrawal->note, $withdrawal->paid_by]);
        $this->assertNotNull($withdrawal->paid_at);
        $this->assertSame(4700000, $user->affiliate->balanceMinor());

        // The PR sees the transaction ID on the dashboard and in the wallet.
        $this->actingAs($user)->get('/en/affiliate/dashboard')->assertOk()
            ->assertSee('Latest redemption')->assertSee('Transaction ID: BK8H2K9');
        $this->get('/affiliate/dashboard/wallet')->assertOk()->assertSee('লেনদেন আইডি: BK8H2K9');
    }

    private function mobile(array $overrides = []): array
    {
        return $overrides + ['request_key' => (string) Str::uuid()];
    }

    private function bank(array $overrides = []): array
    {
        return $overrides + [
            'bank' => 'Sonali Bank', 'account_name' => 'Rafi Ahmed', 'account_number' => '0123 456 789',
            'branch' => 'Barishal', 'routing_number' => '200060541', 'request_key' => (string) Str::uuid(),
        ];
    }

    private function partnerWith(int $paidMinor, string $programme = 'ambassador', bool $complete = true): User
    {
        $user = User::factory()->create(['role' => User::AFFILIATE, 'name' => 'Rafi Ahmed']);
        $affiliate = Affiliate::enrol($user);
        if ($complete) {
            $this->withPrDetails($affiliate);
        }
        $affiliate->leads()->create([
            'programme' => $programme, 'name' => 'A', 'phone' => '017', 'status' => AffiliateLead::PAID, 'reward_minor' => $paidMinor,
        ]);

        return $user->fresh();
    }
}

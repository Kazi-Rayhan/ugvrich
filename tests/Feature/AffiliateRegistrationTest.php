<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateWithdrawal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AffiliateRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_earn_with_us_page_is_available_in_both_locales(): void
    {
        $this->get('/earn-with-us')->assertOk()
            ->assertSee(__('affiliate.hero.title', locale: 'bn'))
            ->assertSee('href="'.route('affiliate.join').'"', escape: false);

        $this->get('/en/earn-with-us')->assertOk()
            ->assertSee(__('affiliate.hero.title', locale: 'en'))
            ->assertSee('action="'.route('en.affiliate.join.email').'"', escape: false);
    }

    public function test_a_new_email_creates_an_affiliate_account_and_opens_the_dashboard(): void
    {
        $this->post('/en/earn-with-us/join/email', ['email' => 'New.Partner@Example.com'])
            ->assertRedirect(route('en.affiliate.join'));

        $this->get('/en/earn-with-us/join')->assertOk()->assertSee('Create your partner account');

        $this->post('/en/earn-with-us/join/create', [
            'name' => 'Nusrat Jahan', 'phone' => '01711 000000',
            'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertRedirect(route('en.affiliate.dashboard'));

        $user = User::where('email', 'new.partner@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(User::AFFILIATE, $user->role);
        $this->assertSame('01711 000000', $user->affiliate->phone);
        $this->assertTrue($user->isAffiliate());

        $this->get('/en/affiliate/dashboard')->assertOk()
            ->assertSee($user->affiliate->code)
            ->assertSee('Your partner account is ready');
    }

    public function test_an_existing_email_joins_with_its_password_and_keeps_its_role(): void
    {
        $user = User::factory()->create(['email' => 'researcher@example.com', 'role' => User::RESEARCHER, 'password' => 'right-pass']);

        $this->post('/en/earn-with-us/join/email', ['email' => 'Researcher@example.com']);
        $this->get('/en/earn-with-us/join')->assertOk()
            ->assertSee('This email already has an account')
            ->assertSee('Yes, join as a partner');

        $this->post('/en/earn-with-us/join/connect', ['password' => 'wrong-pass'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->assertNull($user->fresh()->affiliate);

        $this->post('/en/earn-with-us/join/connect', ['password' => 'right-pass'])
            ->assertRedirect(route('en.affiliate.dashboard'));

        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertSame(User::RESEARCHER, $user->role);
        $this->assertTrue($user->isAffiliate());
    }

    public function test_the_create_step_cannot_take_over_an_existing_address(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $this->post('/en/earn-with-us/join/email', ['email' => 'taken@example.com']);

        $this->post('/en/earn-with-us/join/create', [
            'name' => 'Someone', 'phone' => '01700000000', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertRedirect(route('en.affiliate.join'));

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_a_signed_in_account_joins_with_one_confirmation(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATOR]);

        $this->actingAs($user)->get('/en/earn-with-us/join')->assertOk()->assertSee('Add the affiliate role');
        $this->actingAs($user)->post('/en/earn-with-us/join/account')->assertRedirect(route('en.affiliate.dashboard'));

        $this->assertTrue($user->fresh()->isAffiliate());
        $this->actingAs($user->fresh())->get('/en/earn-with-us/join')->assertRedirect(route('en.affiliate.dashboard'));
    }

    public function test_an_affiliate_joins_a_programme_in_one_click(): void
    {
        $this->post('/en/earn-with-us/join/email', ['email' => 'partner@example.com']);
        $this->post('/en/earn-with-us/join/create', [
            'name' => 'Partner', 'phone' => '01700000000', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ]);

        $this->from('/en/affiliate/dashboard/programmes')
            ->post('/en/affiliate/dashboard/programmes', ['programme' => 'ambassador'])
            ->assertRedirect('/en/affiliate/dashboard/programmes')
            ->assertSessionHas('status');
        $this->post('/en/affiliate/dashboard/programmes', ['programme' => 'nonsense'])
            ->assertSessionHasErrors('programme');

        $enrolment = AffiliateEnrolment::sole();
        $this->assertSame(AffiliateEnrolment::AMBASSADOR, $enrolment->programme);
        $this->assertSame(AffiliateEnrolment::APPROVED, $enrolment->status);

        $this->get('/en/affiliate/dashboard/programmes')->assertOk()->assertSee('Joined');
    }

    public function test_a_programme_chosen_before_sign_up_is_joined_with_the_account(): void
    {
        $this->get('/en/earn-with-us/join?programme=partnership')->assertOk();
        $this->post('/en/earn-with-us/join/email', ['email' => 'chosen@example.com']);
        $this->post('/en/earn-with-us/join/create', [
            'name' => 'Chosen', 'phone' => '01700000000', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertRedirect(route('en.affiliate.dashboard'));

        $this->assertSame(AffiliateEnrolment::PARTNERSHIP, AffiliateEnrolment::sole()->programme);
    }

    public function test_public_programme_pages_exist_only_for_known_programmes(): void
    {
        $this->get('/en/earn-with-us/programmes/ambassador')->assertOk()
            ->assertSee('UGV Admission Ambassador Programme');
        $this->get('/earn-with-us/programmes/partnership')->assertOk()
            ->assertSee('অ্যাফিলিয়েট পার্টনারশিপ প্রোগ্রাম');
        $this->get('/en/earn-with-us/programmes/nonsense')->assertNotFound();
    }

    public function test_dashboard_pages_render_in_both_locales(): void
    {
        $user = $this->partner(['ambassador']);

        foreach (['', '/programmes', '/programmes/ambassador', '/leads', '/leads?new=ambassador', '/wallet', '/profile'] as $page) {
            $this->actingAs($user)->get('/en/affiliate/dashboard'.$page)->assertOk();
            $this->actingAs($user)->get('/affiliate/dashboard'.$page)->assertOk();
        }
        $this->actingAs($user)->get('/en/affiliate/dashboard/programmes/nonsense')->assertNotFound();
    }

    public function test_a_lead_needs_a_joined_programme_and_a_department_for_ambassadors(): void
    {
        $user = $this->partner(['ambassador']);
        $lead = ['name' => 'Rafi Ahmed', 'phone' => '01811 223344', 'expected_on' => '2027-01-15'];

        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', $lead + ['programme' => 'partnership'])
            ->assertSessionHasErrorsIn('lead', 'programme');
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', $lead + ['programme' => 'ambassador'])
            ->assertSessionHasErrorsIn('lead', 'course');

        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', $lead + ['programme' => 'ambassador', 'course' => 'CSE'])
            ->assertRedirect(route('en.affiliate.leads.index'));

        $saved = AffiliateLead::sole();
        $this->assertSame('CSE', $saved->interest);
        $this->assertSame(AffiliateLead::PENDING, $saved->status);
        $this->actingAs($user)->get('/en/affiliate/dashboard/leads')->assertSee('Rafi Ahmed');
    }

    public function test_only_paid_rewards_can_be_withdrawn_and_once_per_request(): void
    {
        $user = $this->partner(['ambassador']);
        $affiliate = $user->affiliate;
        $affiliate->leads()->create(['programme' => 'ambassador', 'name' => 'A', 'phone' => '017', 'status' => AffiliateLead::PAID, 'reward_minor' => 500000]);
        $affiliate->leads()->create(['programme' => 'ambassador', 'name' => 'B', 'phone' => '017', 'status' => AffiliateLead::CONFIRMED, 'reward_minor' => 900000]);
        $this->assertSame(500000, $affiliate->balanceMinor());

        $request = ['method' => 'bkash', 'number' => '01711000000', 'holder' => 'Rafi Ahmed', 'request_key' => (string) Str::uuid()];

        $this->actingAs($user)->post('/en/affiliate/dashboard/wallet/withdrawals', ['amount' => 6000] + $request)
            ->assertSessionHasErrorsIn('withdraw', 'amount');
        $this->actingAs($user)->post('/en/affiliate/dashboard/wallet/withdrawals', ['amount' => 3000, 'number' => '12345'] + $request)
            ->assertSessionHasErrorsIn('withdraw', 'number');

        $this->actingAs($user)->post('/en/affiliate/dashboard/wallet/withdrawals', ['amount' => 3000] + $request)
            ->assertRedirect(route('en.affiliate.wallet'));
        $this->actingAs($user)->post('/en/affiliate/dashboard/wallet/withdrawals', ['amount' => 3000] + $request);

        $withdrawal = AffiliateWithdrawal::sole();
        $this->assertSame(300000, $withdrawal->amount_minor);
        $this->assertSame(['number' => '01711000000', 'name' => 'Rafi Ahmed'], $withdrawal->destination);
        $this->assertSame(200000, $affiliate->balanceMinor());

        $withdrawal->update(['status' => AffiliateWithdrawal::REJECTED]);
        $this->assertSame(500000, $affiliate->balanceMinor());
    }

    public function test_sign_in_sends_an_affiliate_to_the_affiliate_dashboard(): void
    {
        $user = User::factory()->create(['role' => User::AFFILIATE, 'password' => 'secret-pass']);
        Affiliate::enrol($user);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('affiliate.dashboard', absolute: false));
    }

    public function test_the_dashboard_needs_an_affiliate(): void
    {
        $this->get('/en/affiliate/dashboard')->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => User::CLIENT]))
            ->get('/en/affiliate/dashboard')->assertRedirect(route('en.affiliate.join'));
    }

    /** An affiliate who has joined the given programmes. */
    private function partner(array $programmes = []): User
    {
        $user = User::factory()->create(['role' => User::AFFILIATE]);
        $affiliate = Affiliate::enrol($user);
        foreach ($programmes as $programme) {
            $affiliate->enrolments()->create(['programme' => $programme, 'status' => AffiliateEnrolment::APPROVED, 'approved_at' => now()]);
        }

        return $user->fresh();
    }
}

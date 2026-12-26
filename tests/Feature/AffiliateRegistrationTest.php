<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateWithdrawal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

        // PR details come first: the dashboard sends a new PR to the profile, and the welcome goes along.
        $this->get('/en/affiliate/dashboard')->assertRedirect(route('en.affiliate.profile'));
        $this->get('/en/affiliate/dashboard/profile')->assertOk()
            ->assertSee($user->affiliate->code)
            ->assertSee('Your partner account is ready')
            ->assertSee('Complete your PR details to continue');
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

        $this->actingAs($user)->get('/en/earn-with-us/join')->assertOk()->assertSee('Make this account a PR partner account too?');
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

        // PR details come first (proposal 6.1): ID, age, address, payout wallet and consent.
        $this->get('/en/affiliate/dashboard/programmes')->assertRedirect(route('en.affiliate.profile'))->assertSessionHas('pr_required');
        $this->post('/en/affiliate/dashboard/programmes', ['programme' => 'ambassador'])
            ->assertRedirect(route('en.affiliate.profile'))->assertSessionHas('pr_required');
        $this->assertSame(0, AffiliateEnrolment::count());
        $details = ['name' => 'Partner', 'phone' => '01700000000', 'participant_type' => 'outsider', 'identity_number' => '1990123456789',
            'date_of_birth' => now()->subYears(17)->toDateString(), 'address' => 'Nathullabad, Barishal', 'payout_method' => 'nagad', 'payout_number' => '০১৮১১-২২২৩৩৩'];
        $this->from('/en/affiliate/dashboard/profile')->put('/en/affiliate/dashboard/profile', $details)
            ->assertSessionHasErrorsIn('profile', ['date_of_birth', 'agree']);
        $this->assertSame('PRs must be 18 or over.', session('errors')->getBag('profile')->first('date_of_birth'));
        // Complete now: on to the page they were sent away from.
        $this->put('/en/affiliate/dashboard/profile', ['date_of_birth' => '1999-02-14', 'agree' => '1'] + $details)
            ->assertSessionHasNoErrors()->assertRedirect('/en/affiliate/dashboard/programmes')
            ->assertSessionHas('status', 'Your PR details are complete. You can carry on now.');
        $affiliate = Affiliate::sole();
        $this->assertSame(['outsider', '01811222333', 'nagad'], [$affiliate->participant_type, $affiliate->payout_number, $affiliate->payout_method]);
        $this->assertNotNull($affiliate->agreed_at);
        $this->assertNull($affiliate->verified_at);
        $this->get('/en/affiliate/dashboard/profile')->assertSee('NID or birth registration number')->assertSee('Waiting for verification');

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

    public function test_missing_pr_details_keep_the_dashboard_closed_but_the_profile_and_password_open(): void
    {
        $user = User::factory()->create(['role' => User::AFFILIATE, 'password' => 'old-secret']);
        Affiliate::enrol($user);

        foreach (['/en/affiliate/dashboard', '/en/affiliate/dashboard/leads', '/en/affiliate/dashboard/wallet', '/affiliate/dashboard/programmes'] as $page) {
            $this->actingAs($user)->get($page)->assertRedirect(route(str_starts_with($page, '/en') ? 'en.affiliate.profile' : 'affiliate.profile'));
        }
        $this->get('/en/affiliate/dashboard/profile')->assertOk()->assertSee('Complete your PR details to continue');
        $this->get('/en/affiliate/dashboard/profile/password')->assertOk()->assertSee('name="current_password"', escape: false);
    }

    public function test_the_password_is_changed_on_its_own_screen(): void
    {
        $user = $this->partner();
        $user->update(['password' => 'old-secret']);

        // The profile links to it rather than carrying the form.
        $this->actingAs($user)->get('/en/affiliate/dashboard/profile')->assertOk()
            ->assertDontSee('name="current_password"', escape: false)
            ->assertSee('/en/affiliate/dashboard/profile/password', escape: false)
            ->assertDontSee('Complete your PR details to continue');

        $this->from('/en/affiliate/dashboard/profile/password')->put('/en/affiliate/dashboard/profile/password', [
            'current_password' => 'wrong', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertSessionHasErrorsIn('password', 'current_password');
        $this->put('/en/affiliate/dashboard/profile/password', [
            'current_password' => 'old-secret', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertRedirect(route('en.affiliate.password'))->assertSessionHas('status');
        $this->assertTrue(Hash::check('new-secret-1', $user->fresh()->password));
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
            ->assertSee('UGV Admission PR Program');
        $this->get('/earn-with-us/programmes/partnership')->assertOk()
            ->assertSee('UGV RICH কনসালটেন্সি PR প্রোগ্রাম');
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

    public function test_an_ambassador_lead_follows_the_programme_rules(): void
    {
        $user = $this->partner(['ambassador']);
        $user->affiliate->update(['phone' => '01999 000111']);
        [$father, $school, $area] = AffiliateProgramme::firstWhere('slug', 'ambassador')->fields;
        $lead = ['programme' => 'ambassador', 'name' => 'Rafi Ahmed', 'phone' => '01811 223344', 'level' => 'undergraduate', 'course' => 'B.Sc in Computer Science & Engineering (CSE)',
            'answers' => [$father->id => 'Kamal Ahmed', $school->id => 'Barishal Zilla School', $area->id => 'Barishal Sadar']];

        // The programme runs from 21 December 2026 to 31 March 2027.
        $this->travelTo('2026-12-20 10:00');
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', $lead)->assertSessionHasErrorsIn('lead', 'programme');
        $this->assertStringContainsString('opens on 21 December 2026', session('errors')->getBag('lead')->first('programme'));

        $this->travelTo('2027-01-10 10:00');
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', ['programme' => 'partnership'] + $lead)
            ->assertSessionHasErrorsIn('lead', 'programme');
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', array_diff_key($lead, ['level' => 1, 'course' => 1, 'answers' => 1]))
            ->assertSessionHasErrorsIn('lead', ['level', 'course', $father->ruleKey(), $school->ruleKey(), $area->ruleKey()]);
        // The course is one of UGV's programmes at the chosen level.
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', ['course' => 'Master of Public Health (MPH)'] + $lead)
            ->assertSessionHasErrorsIn('lead', 'course');
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', $lead)
            ->assertSessionHasNoErrors()->assertRedirect(route('en.affiliate.leads.index'));

        $saved = AffiliateLead::sole();
        $this->assertSame(['undergraduate', 100, 'B.Sc in Computer Science & Engineering (CSE)', '01811223344'], [$saved->level, $saved->points, $saved->interest, $saved->phone_key]);
        $this->assertSame('LD-270110-'.str_pad((string) $saved->id, 4, '0', STR_PAD_LEFT), $saved->reference);
        $this->assertSame(100000, $saved->rewardDueMinor());
        $this->assertSame(AffiliateLead::PENDING, $saved->status);
        $this->actingAs($user)->get('/en/affiliate/dashboard/leads')->assertSee('Rafi Ahmed');

        // One lead per mobile number, however it is written; and never your own number.
        $other = $this->partner(['ambassador']);
        $this->actingAs($other)->post('/en/affiliate/dashboard/leads', ['phone' => '+880 ১৮১১-২২৩৩৪৪'] + $lead)
            ->assertSessionHasErrorsIn('lead', 'phone');
        $this->assertStringContainsString('already registered', session('errors')->getBag('lead')->first('phone'));
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', ['phone' => '01999000111'] + $lead)
            ->assertSessionHasErrorsIn('lead', 'phone');
        $this->assertSame('You cannot register yourself as a lead.', session('errors')->getBag('lead')->first('phone'));

        // A master's lead is worth 50 points; after 31 March 2027 no more leads.
        $this->actingAs($other)->post('/en/affiliate/dashboard/leads', ['phone' => '01700 111222', 'level' => 'masters', 'course' => 'Master of Public Health (MPH)'] + $lead)->assertSessionHasNoErrors();
        $this->assertSame(50000, AffiliateLead::latest('id')->first()->rewardDueMinor());
        $this->travelTo('2027-04-01 09:00');
        $this->actingAs($other)->post('/en/affiliate/dashboard/leads', ['phone' => '01700 333444'] + $lead)
            ->assertSessionHasErrorsIn('lead', 'programme');
    }

    public function test_a_kingston_lead_earns_one_rate_for_any_class(): void
    {
        $user = $this->partner(['kingston-ambassador']);
        $fields = AffiliateProgramme::firstWhere('slug', 'kingston-ambassador')->fields;
        $answers = $fields->mapWithKeys(fn ($field) => [$field->id => 'Barishal'])->all();
        // A school: the form asks for the class, never a university department.
        $this->assertSame('Class for admission', $fields->first()->label);
        $this->actingAs($user)->get('/en/affiliate/dashboard/programmes/kingston-ambassador')->assertOk()
            ->assertSee('Class for admission')->assertDontSee('name="course"', escape: false);

        $this->travelTo('2027-01-10 10:00');
        // No level is sent: Kingston, a school, pays 80 points for any class.
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', [
            'programme' => 'kingston-ambassador', 'name' => 'Mitu Rahman', 'phone' => '01799 887766', 'answers' => $answers,
        ])->assertSessionHasNoErrors();

        $saved = AffiliateLead::sole();
        $this->assertSame(['admission', 80, 80000], [$saved->level, $saved->points, $saved->rewardDueMinor()]);
        $this->actingAs($user)->get('/en/affiliate/dashboard/leads')->assertSee('Any class (Play to Class 5)');
    }

    public function test_only_paid_rewards_can_be_withdrawn_and_once_per_request(): void
    {
        $user = $this->partner(['ambassador']);
        $affiliate = $user->affiliate;
        $affiliate->leads()->create(['programme' => 'ambassador', 'name' => 'A', 'phone' => '017', 'status' => AffiliateLead::PAID, 'reward_minor' => 500000]);
        $affiliate->leads()->create(['programme' => 'ambassador', 'name' => 'B', 'phone' => '017', 'status' => AffiliateLead::CONFIRMED, 'reward_minor' => 900000]);
        $this->assertSame(500000, $affiliate->balanceMinor());

        $request = ['request_key' => (string) Str::uuid()];

        $this->actingAs($user)->post('/en/affiliate/dashboard/wallet/withdrawals', ['amount' => 6000] + $request)
            ->assertSessionHasErrorsIn('withdraw', 'amount');

        $this->actingAs($user)->post('/en/affiliate/dashboard/wallet/withdrawals', ['amount' => 3000] + $request)
            ->assertRedirect(route('en.affiliate.wallet'));
        $this->actingAs($user)->post('/en/affiliate/dashboard/wallet/withdrawals', ['amount' => 3000] + $request);

        $withdrawal = AffiliateWithdrawal::sole();
        $this->assertSame(300000, $withdrawal->amount_minor);
        $this->assertSame(['number' => $affiliate->payout_number, 'name' => $user->name], $withdrawal->destination);
        $this->assertSame(200000, $affiliate->balanceMinor());

        $withdrawal->update(['status' => AffiliateWithdrawal::REJECTED]);
        $this->assertSame(500000, $affiliate->balanceMinor());
    }

    public function test_the_dashboard_shows_points_stages_and_pr_status(): void
    {
        $user = $this->partner(['ambassador', 'kingston-ambassador']);
        $affiliate = $user->affiliate;
        $affiliate->leads()->create(['programme' => 'ambassador', 'name' => 'Tania Akter', 'phone' => '01711000001', 'level' => 'undergraduate', 'points' => 100,
            'status' => AffiliateLead::PAID, 'reward_minor' => 100000]);
        $affiliate->leads()->create(['programme' => 'kingston-ambassador', 'name' => 'Rakib Hasan', 'phone' => '01711000002', 'level' => 'admission', 'points' => 80,
            'status' => AffiliateLead::ADMITTED, 'confirmed_on' => '2027-01-10']);

        $this->actingAs($user)->get('/en/affiliate/dashboard')->assertOk()
            ->assertSeeInOrder(['BDT 1,000', 'Balance to redeem', '100 points', 'Points earned', '1', 'Leads in progress', '1', 'Verified leads'])
            ->assertSee('Your PR status')->assertSee('Waiting for verification')->assertSee($affiliate->code)
            ->assertSee('No redemption requests yet.')
            ->assertSee('aria-current="step"', escape: false);

        $this->get('/en/affiliate/dashboard/leads')->assertOk()
            ->assertSee(AffiliateLead::firstWhere('name', 'Rakib Hasan')->reference)
            ->assertSee('Any class (Play to Class 5), 80 points', escape: false)
            ->assertSeeInOrder(['Rakib Hasan', 'Submitted', 'Admission confirmed', 'Verified, points added'])
            ->assertDontSee('Under review');
        $this->get('/affiliate/dashboard')->assertOk()->assertSee('১০০ পয়েন্ট');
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
        $affiliate = $this->withPrDetails(Affiliate::enrol($user));
        foreach ($programmes as $programme) {
            $affiliate->enrolments()->create(['programme' => $programme, 'status' => AffiliateEnrolment::APPROVED, 'approved_at' => now()]);
        }

        return $user->fresh();
    }
}

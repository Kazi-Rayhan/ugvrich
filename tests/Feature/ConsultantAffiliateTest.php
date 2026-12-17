<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\ConsultancyApplication as Application;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConsultantAffiliateTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/en/expert/dashboard/referral-programmes';

    public function test_a_consultant_creates_a_programme_with_its_lead_form_and_sends_it_for_review(): void
    {
        Storage::fake('public');
        $consultant = $this->consultant();

        $this->actingAs($consultant)->get(self::BASE)->assertOk()->assertSee('You have no PR programmes yet.');
        $this->get(self::BASE.'/new')->assertOk()->assertSee('Lead form')->assertSee('name="questions[n0][label]"', escape: false);

        $this->post(self::BASE, $this->programmeForm([
            'thumbnail' => UploadedFile::fake()->image('cover.jpg', 1600, 800),
            'questions' => [
                'n0' => ['type' => 'text', 'label' => 'Patient name', 'label_bn' => 'রোগীর নাম', 'required' => '1'],
                'n1' => ['type' => 'file', 'label' => 'Prescription'],
                'n2' => ['type' => 'text', 'label' => ''],
            ],
        ]))->assertRedirect();

        $programme = AffiliateProgramme::where('owner_id', $consultant->id)->sole();
        $this->assertSame([$consultant->id, AffiliateProgramme::DRAFT], [$programme->owner_id, $programme->status]);
        $this->assertSame(['Meet the hospital desk', 'Bring the referral slip'], $programme->instructions);
        $this->assertSame(250000, $programme->reward_minor);
        $this->assertSame(['Patient name', 'Prescription'], $programme->fields->pluck('label')->all());
        $this->assertTrue($programme->fields[0]->is_required);
        Storage::disk('public')->assertExists($programme->thumbnail);

        // A draft is nobody else's business.
        $this->get('/en/earn-with-us/programmes/'.$programme->slug)->assertNotFound();

        $this->post(self::BASE.'/'.$programme->slug.'/submit')->assertRedirect(self::BASE);
        $this->assertSame(AffiliateProgramme::PENDING, $programme->fresh()->status);
        $this->assertNotNull($programme->fresh()->submitted_at);
        $this->get(self::BASE)->assertSee('Waiting for review');
    }

    public function test_editing_reorders_renames_and_removes_questions(): void
    {
        $consultant = $this->consultant();
        $programme = $this->programme($consultant);
        [$first, $second] = $programme->fields;

        $this->actingAs($consultant)->get(self::BASE.'/'.$programme->slug.'/edit')->assertOk()
            ->assertSee('value="Organisation"', escape: false);

        $this->put(self::BASE.'/'.$programme->slug, $this->programmeForm([
            'title' => 'Hospital Referral',
            'intent' => 'save',
            'questions' => [
                'b' => ['id' => $second->id, 'type' => 'date', 'label' => 'Visit date'],
                'a' => ['id' => $first->id, 'type' => 'text', 'label' => 'Organisation', 'remove' => '1'],
                'n9' => ['type' => 'number', 'label' => 'Beds needed'],
            ],
        ]))->assertRedirect(self::BASE.'/'.$programme->slug.'/edit');

        $fields = $programme->fresh()->fields;
        $this->assertSame(['Visit date', 'Beds needed'], $fields->pluck('label')->all());
        $this->assertSame([1, 2], $fields->pluck('position')->all());
        $this->assertSame($second->id, $fields[0]->id);

        // An existing question cannot lose its label.
        $this->put(self::BASE.'/'.$programme->slug, $this->programmeForm([
            'questions' => ['x' => ['id' => $second->id, 'type' => 'date', 'label' => '']],
        ]))->assertSessionHasErrors('questions.x.label');
    }

    public function test_consultants_only_see_their_own_programmes_and_leads(): void
    {
        $owner = $this->consultant();
        $other = $this->consultant();
        $programme = $this->programme($owner, AffiliateProgramme::LIVE);
        $lead = $this->lead($programme);

        $this->actingAs($other)->get(self::BASE.'/'.$programme->slug.'/edit')->assertNotFound();
        $this->actingAs($other)->get(self::BASE.'/leads/'.$lead->id)->assertNotFound();
        $this->actingAs($other)->post(self::BASE.'/leads/'.$lead->id.'/confirm', ['confirmed_on' => '2027-01-10'])->assertNotFound();
        $this->actingAs($other)->get(self::BASE.'/leads')->assertOk()->assertDontSee('Rafi Ahmed');

        // Without an approved consultancy application there is no way in.
        $this->actingAs(User::factory()->create())->get(self::BASE)->assertNotFound();

        $this->actingAs($owner)->get(self::BASE.'/leads')->assertOk()->assertSee('Rafi Ahmed');
        $this->actingAs($owner)->get(self::BASE.'/leads/'.$lead->id)->assertOk()->assertSee('Organisation')->assertSee('Barishal Traders')->assertSee('Deal closing date');
    }

    public function test_confirming_a_lead_pays_the_reward_into_the_partners_wallet_once(): void
    {
        $consultant = $this->consultant();
        $programme = $this->programme($consultant, AffiliateProgramme::LIVE, ['reward_minor' => null]);
        $lead = $this->lead($programme);
        $wallet = fn () => $lead->affiliate->fresh()->balanceMinor();

        $this->actingAs($consultant)->post(self::BASE.'/leads/'.$lead->id.'/review')->assertRedirect();
        $this->assertSame(AffiliateLead::REVIEW, $lead->fresh()->status);

        // A programme without a fixed reward needs the amount.
        $this->post(self::BASE.'/leads/'.$lead->id.'/confirm', ['confirmed_on' => '2027-01-10'])
            ->assertSessionHasErrorsIn('confirm', 'reward');
        $this->assertSame(0, $wallet());

        $this->post(self::BASE.'/leads/'.$lead->id.'/confirm', ['confirmed_on' => '2027-01-10', 'reward' => '1250'])
            ->assertRedirect(self::BASE.'/leads/'.$lead->id);
        $lead->refresh();
        $this->assertSame([AffiliateLead::PAID, 125000, '2027-01-10'], [$lead->status, $lead->reward_minor, $lead->confirmed_on->toDateString()]);
        $this->assertSame(125000, $wallet());

        // Decided is decided.
        $this->post(self::BASE.'/leads/'.$lead->id.'/confirm', ['confirmed_on' => '2027-01-11', 'reward' => '9000'])->assertStatus(409);
        $this->post(self::BASE.'/leads/'.$lead->id.'/reject', ['reason' => 'x'])->assertStatus(409);
        $this->assertSame(125000, $wallet());

        // The partner sees the confirmation date under its own label.
        $this->actingAs($lead->affiliate->user)->get('/en/affiliate/dashboard/leads')->assertSee('Deal closing date: 10 Jan 2027');
    }

    public function test_a_fixed_reward_is_paid_as_set_and_a_rejection_needs_a_reason(): void
    {
        $consultant = $this->consultant();
        $programme = $this->programme($consultant, AffiliateProgramme::LIVE);
        $paid = $this->lead($programme);
        $turnedDown = $this->lead($programme);

        $this->actingAs($consultant)->post(self::BASE.'/leads/'.$paid->id.'/confirm', ['confirmed_on' => '2027-01-10', 'reward' => '99999'])
            ->assertRedirect();
        $this->assertSame(250000, $paid->fresh()->reward_minor);

        $this->post(self::BASE.'/leads/'.$turnedDown->id.'/reject', ['reason' => ''])->assertSessionHasErrorsIn('reject', 'reason');
        $this->post(self::BASE.'/leads/'.$turnedDown->id.'/reject', ['reason' => 'The patient went elsewhere.'])->assertRedirect();
        $this->assertSame([AffiliateLead::NOT_CONFIRMED, 'The patient went elsewhere.'], [$turnedDown->fresh()->status, $turnedDown->fresh()->reason]);
    }

    public function test_a_live_programme_can_be_closed_and_then_no_longer_changed(): void
    {
        $consultant = $this->consultant();
        $programme = $this->programme($consultant, AffiliateProgramme::LIVE);

        $this->actingAs($consultant)->get(self::BASE.'/'.$programme->slug.'/edit')->assertOk()->assertSee('Close programme');
        $this->post(self::BASE.'/'.$programme->slug.'/close')->assertRedirect(self::BASE);
        $this->assertSame(AffiliateProgramme::CLOSED, $programme->fresh()->status);
        $this->put(self::BASE.'/'.$programme->slug, $this->programmeForm())->assertForbidden();
        $this->post(self::BASE.'/'.$programme->slug.'/submit')->assertStatus(409);
    }

    public function test_the_dashboard_menu_links_to_referral_programmes(): void
    {
        $this->actingAs($this->consultant())->get('/en/expert/dashboard')->assertOk()
            ->assertSee('PR programmes')
            ->assertSee(route('en.expert.affiliate.leads.index'), escape: false);
    }

    public function test_every_consultant_page_renders_in_bangla(): void
    {
        $consultant = $this->consultant();
        $programme = $this->programme($consultant, AffiliateProgramme::LIVE, ['title_bn' => 'বাজার সমীক্ষা রেফারেল']);
        $lead = $this->lead($programme);
        $base = '/expert/dashboard/referral-programmes';

        $this->actingAs($consultant)->get($base)->assertOk()->assertSee('বাজার সমীক্ষা রেফারেল')->assertSee('চালু');
        $this->get($base.'/new')->assertOk()->assertSee('লিড ফর্ম');
        // The form edits the English and Bangla text side by side, whatever language the page is in.
        $this->get($base.'/'.$programme->slug.'/edit')->assertOk()
            ->assertSee('value="Market Study Referral"', escape: false)
            ->assertSee('value="বাজার সমীক্ষা রেফারেল"', escape: false);
        $this->get($base.'/leads')->assertOk()->assertSee('Rafi Ahmed');
        $this->get($base.'/leads/'.$lead->id)->assertOk()->assertSee('লিড নিশ্চিত করুন');
    }

    private function programmeForm(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Hospital Referral Programme',
            'summary' => 'Refer patients to the partner hospital.',
            'category' => 'consultancy',
            'instructions' => "Meet the hospital desk\n\n  Bring the referral slip  ",
            'reward' => '2500',
            'confirm_label' => 'Admission date',
            'intent' => 'save',
        ];
    }

    private function consultant(): User
    {
        $user = User::factory()->create();
        Application::create([
            'user_id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'phone' => '1234567', 'location' => 'Barishal', 'occupation' => 'Consultant',
            'service_category_id' => ServiceCategory::create(['name' => 'Health '.$user->id, 'slug' => 'health-'.$user->id])->id,
            'education' => [], 'skills' => [], 'status' => Application::APPROVED, 'signed_at' => now(),
        ]);

        return $user;
    }

    private function programme(User $owner, string $status = AffiliateProgramme::DRAFT, array $attributes = []): AffiliateProgramme
    {
        $programme = AffiliateProgramme::create($attributes + [
            'owner_id' => $owner->id, 'title' => 'Market Study Referral', 'summary' => 'Refer firms.',
            'category' => 'research', 'status' => $status, 'reward_minor' => 250000, 'confirm_label' => 'Deal closing date',
        ]);
        $programme->fields()->create(['type' => 'text', 'label' => 'Organisation', 'position' => 1]);
        $programme->fields()->create(['type' => 'date', 'label' => 'Expected start', 'position' => 2]);

        return $programme->load('fields');
    }

    private function lead(AffiliateProgramme $programme): AffiliateLead
    {
        $affiliate = $this->withPrDetails(Affiliate::enrol(User::factory()->create(['role' => User::AFFILIATE])));
        $affiliate->enrolments()->create(['programme' => $programme->slug, 'status' => AffiliateEnrolment::APPROVED]);

        return $affiliate->leads()->create([
            'programme' => $programme->slug, 'name' => 'Rafi Ahmed', 'phone' => '01811223344', 'status' => AffiliateLead::PENDING,
            'answers' => [(string) $programme->fields[0]->id => ['label' => 'Organisation', 'label_bn' => null, 'type' => 'text', 'value' => 'Barishal Traders']],
        ]);
    }
}

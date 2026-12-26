<?php

namespace Tests\Feature;

use App\Filament\Resources\AffiliateProgrammes\Pages\CreateAffiliateProgramme;
use App\Filament\Resources\AffiliateProgrammes\Pages\EditAffiliateProgramme;
use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateProgrammeField as Field;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AffiliateLeadFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_launch_programmes_keep_their_old_questions_and_name_a_confirmation_date(): void
    {
        $partnership = AffiliateProgramme::firstWhere('slug', 'partnership');
        $this->assertSame([Field::TEXT, Field::DATE], $partnership->fields->pluck('type')->all());
        $this->assertSame('Work order date', $partnership->confirmLabel());

        // The ambassador form follows the proposal (6.2), after the father's name that UGVOS admissions are matched by.
        $ambassador = AffiliateProgramme::firstWhere('slug', 'ambassador');
        $this->assertSame(['Father’s name', 'Previous institution', 'Area'], $ambassador->fields->pluck('label')->all());
        $this->assertTrue($ambassador->fields->every->is_required);
        app()->setLocale('bn');
        $this->assertSame('ভর্তির তারিখ', $ambassador->confirmLabel());
    }

    public function test_a_lead_answers_the_programmes_own_questions(): void
    {
        Storage::fake('local');
        $programme = $this->programmeWithEveryField();
        $user = $this->partner([$programme->slug]);
        [$text, $long, $number, $date, $file, $image] = $programme->fields;

        $base = ['programme' => $programme->slug, 'name' => 'Nila Das', 'phone' => '01711223344'];
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', $base + ['answers' => [$number->id => 'many']])
            ->assertSessionHasErrorsIn('lead', [$text->ruleKey(), $file->ruleKey(), $number->ruleKey()]);
        $this->assertStringContainsString('Organisation', session('errors')->getBag('lead')->first($text->ruleKey()));

        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', $base + ['answers' => [
            $text->id => '  Barishal Traders ',
            $long->id => "Needs a market study.\nBudget agreed.",
            $number->id => '১২০',
            $date->id => '2027-02-01',
            $file->id => UploadedFile::fake()->create('proposal.pdf', 200, 'application/pdf'),
            $image->id => UploadedFile::fake()->image('site.jpg'),
            999999 => 'not a field of this programme',
        ]])->assertRedirect(route('en.affiliate.leads.index'))->assertSessionHasNoErrors();

        $lead = AffiliateLead::sole();
        $this->assertSame(['Nila Das', null], [$lead->name, $lead->interest]);
        $this->assertSame('Barishal Traders', $lead->answers[$text->id]['value']);
        $this->assertSame(120, $lead->answers[$number->id]['value']);
        $this->assertSame('প্রতিষ্ঠান', $lead->answers[$text->id]['label_bn']);
        $this->assertArrayNotHasKey('999999', $lead->answers);
        $this->assertSame('proposal.pdf', $lead->answers[$file->id]['value']['name']);
        Storage::disk('local')->assertExists($lead->answers[$file->id]['value']['path']);
        Storage::disk('local')->assertExists($lead->answers[$image->id]['value']['path']);

        // The partner sees what they sent, in their leads.
        $this->actingAs($user)->get('/en/affiliate/dashboard/leads')->assertOk()
            ->assertSee('Barishal Traders')->assertSee('proposal.pdf')->assertSee('1 Feb 2027');

        // Renaming a question later leaves the lead as it was asked.
        $text->update(['label' => 'Company']);
        $this->assertSame('Organisation', $lead->fresh()->answerList()[0]['label']);
    }

    public function test_a_wrong_kind_of_upload_is_refused(): void
    {
        Storage::fake('local');
        $programme = $this->programmeWithEveryField();
        $user = $this->partner([$programme->slug]);
        $image = $programme->fields->firstWhere('type', Field::IMAGE);
        $file = $programme->fields->firstWhere('type', Field::FILE);

        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', [
            'programme' => $programme->slug, 'name' => 'Nila', 'phone' => '01711223344',
            'answers' => [
                $image->id => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
                $file->id => UploadedFile::fake()->create('run.exe', 10, 'application/octet-stream'),
            ],
        ])->assertSessionHasErrorsIn('lead', [$image->ruleKey(), $file->ruleKey()]);
        $this->assertSame(0, AffiliateLead::count());
    }

    public function test_only_the_partner_the_programme_owner_and_admins_can_open_a_leads_files(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $programme = $this->programmeWithEveryField(['owner_id' => $owner->id]);
        $user = $this->partner([$programme->slug]);
        $file = $programme->fields->firstWhere('type', Field::FILE);
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', [
            'programme' => $programme->slug, 'name' => 'Nila', 'phone' => '01711223344',
            'answers' => [
                $programme->fields->firstWhere('type', Field::TEXT)->id => 'Org',
                $file->id => UploadedFile::fake()->create('proposal.pdf', 20, 'application/pdf'),
            ],
        ])->assertSessionHasNoErrors();
        $url = '/affiliate/leads/'.AffiliateLead::sole()->id.'/files/'.$file->id;

        $this->actingAs($user)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs(User::factory()->create(['role' => User::ADMIN]))->get($url)->assertOk();
        $this->actingAs($this->partner([$programme->slug]))->get($url)->assertNotFound();
        $this->actingAs($user)->get('/affiliate/leads/'.AffiliateLead::sole()->id.'/files/'.$programme->fields->first()->id)->assertNotFound();

        auth()->logout();
        $this->get($url)->assertRedirect();
    }

    public function test_the_form_shows_only_the_chosen_programmes_questions(): void
    {
        $programme = $this->programmeWithEveryField();
        $user = $this->partner([$programme->slug, 'partnership']);

        $page = $this->actingAs($user)->get('/en/affiliate/dashboard/leads?new='.$programme->slug)->assertOk();
        $page->assertSee('enctype="multipart/form-data"', escape: false)
            ->assertSee('data-lead-fields="'.$programme->slug.'" class="grid gap-4 sm:col-span-2 sm:grid-cols-2" >', escape: false)
            ->assertSee('data-lead-fields="partnership" class="grid gap-4 sm:col-span-2 sm:grid-cols-2"  hidden disabled', escape: false)
            ->assertSee('name="answers['.$programme->fields->first()->id.']"', escape: false)
            ->assertSee('Organisation');
    }

    public function test_admins_build_a_programmes_lead_form(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));
        $this->get('/admin/affiliate-programmes')->assertOk()->assertSee('UGV RICH Consultancy PR Program');

        Livewire::test(CreateAffiliateProgramme::class)
            ->fillForm([
                'title' => 'Hospital Referral Programme',
                'title_bn' => 'হাসপাতাল রেফারেল প্রোগ্রাম',
                'summary' => 'Refer patients to the partner hospital.',
                'category' => 'consultancy',
                'status' => AffiliateProgramme::DRAFT,
                'reward_minor' => '1500',
                'confirm_label' => 'Admission date',
                'fields' => [
                    ['type' => Field::TEXT, 'label' => 'Patient name', 'is_required' => true],
                    ['type' => Field::FILE, 'label' => 'Prescription', 'is_required' => false],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $programme = AffiliateProgramme::firstWhere('title', 'Hospital Referral Programme');
        $this->assertSame('hospital-referral', $programme->slug);
        $this->assertSame(150000, $programme->reward_minor);
        $this->assertSame(['Patient name', 'Prescription'], $programme->fields->pluck('label')->all());
        $this->assertTrue($programme->fields[0]->is_required);

        // A launch programme keeps its built-in picture when saved without a new one.
        $launch = AffiliateProgramme::firstWhere('slug', 'ambassador');
        Livewire::test(EditAffiliateProgramme::class, ['record' => $launch->slug])
            ->fillForm(['title' => 'UGV Admission Ambassador'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['UGV Admission Ambassador', 'media/affiliate/ambassador.svg'], [$launch->fresh()->title, $launch->fresh()->thumbnail]);
        $this->assertCount(3, $launch->fresh()->fields);
    }

    private function programmeWithEveryField(array $attributes = []): AffiliateProgramme
    {
        $programme = AffiliateProgramme::create($attributes + [
            'title' => 'Market Study Referral', 'summary' => 'Refer firms that need a market study.',
            'category' => 'research', 'status' => AffiliateProgramme::LIVE, 'confirm_label' => 'Deal closing date',
        ]);
        foreach ([
            [Field::TEXT, 'Organisation', 'প্রতিষ্ঠান', true],
            [Field::TEXTAREA, 'Notes', null, false],
            [Field::NUMBER, 'Budget (BDT)', null, false],
            [Field::DATE, 'Expected start', null, false],
            [Field::FILE, 'Proposal', null, true],
            [Field::IMAGE, 'Site photo', null, false],
        ] as $i => [$type, $label, $labelBn, $required]) {
            $programme->fields()->create(['type' => $type, 'label' => $label, 'label_bn' => $labelBn, 'is_required' => $required, 'position' => $i]);
        }

        return $programme->load('fields');
    }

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

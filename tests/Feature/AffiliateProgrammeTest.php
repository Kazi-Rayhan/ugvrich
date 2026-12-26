<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AffiliateProgrammeTest extends TestCase
{
    use RefreshDatabase;

    public function test_earn_with_us_runs_pr_partnership_and_admission_ambassador(): void
    {
        $this->assertSame(['partnership', 'admission-ambassador'], AffiliateProgramme::live()->topLevel()->pluck('slug')->all());
        $this->assertSame(['ambassador', 'kingston-ambassador'], AffiliateProgramme::firstWhere('slug', 'admission-ambassador')->liveChildren->pluck('slug')->all());

        // Partners join a university's programme, never the group; the samples are closed, not deleted.
        $this->assertSame(['partnership', 'ambassador', 'kingston-ambassador'], AffiliateEnrolment::programmes());
        $this->assertSame(
            ['corporate-training', 'research-collaboration', 'startup-scout', 'internship-placement'],
            AffiliateProgramme::where('status', AffiliateProgramme::CLOSED)->ordered()->pluck('slug')->all(),
        );

        // Kingston is a school (Play to Class 5): one rate, and its form asks for the class, not a department.
        $ugv = AffiliateProgramme::firstWhere('slug', 'ambassador');
        $kingston = AffiliateProgramme::firstWhere('slug', 'kingston-ambassador');
        $this->assertTrue($ugv->asks_course);
        $this->assertFalse($kingston->asks_course);
        $this->assertSame('Kingston অ্যাডমিশন PR প্রোগ্রাম', $kingston->inLocale('title', 'bn'));
        $this->assertSame(['undergraduate' => 100, 'masters' => 50], array_map(fn ($tier) => $tier['points'], $ugv->tiers()));
        $this->assertSame(['admission' => 80], array_map(fn ($tier) => $tier['points'], $kingston->tiers()));
        $this->assertSame(['Class for admission', 'Previous institution', 'Area'], $kingston->fields->pluck('label')->all());
        $this->assertSame([true, false, true], $kingston->fields->pluck('is_required')->map(fn ($v) => (bool) $v)->all());
    }

    public function test_the_admission_ambassador_page_leads_to_each_university(): void
    {
        $this->get('/en/earn-with-us')->assertOk()
            ->assertSee('Promote as a UGV RICH PR and earn')
            ->assertSee('Choose how you want to earn')
            ->assertSee('Know an organisation that needs consultancy or research support?')
            ->assertSee('Admission PR Program')
            ->assertSee('verified and trusted by UGV RICH')
            ->assertDontSee('For students finishing college')
            ->assertSee('Earn on every admission at 2 verified institutions')
            ->assertDontSee('Kingston Admission PR Program')
            ->assertDontSee('Startup Scout');

        // The group page: an institution card each (logo, rates, details), then steps,
        // stages, conduct and questions. Only the cards name the institutions.
        $this->get('/en/earn-with-us/programmes/admission-ambassador')->assertOk()
            ->assertSee('Institutions verified by UGV RICH')
            ->assertDontSee('Two sister institutions')
            ->assertSee('media/affiliate/ugv-logo.png')
            ->assertSee('media/affiliate/kingston-logo.png')
            ->assertSee('Kingston International School')
            ->assertSee('a trilingual Play to Class 5 school')
            ->assertSee('Does it cost anything to join?')
            ->assertSee('Students, teachers and staff of the institutions in this programme')
            ->assertDontSee('at Kingston International School, all teachers and staff')
            ->assertSee('from a child’s first classroom to a university degree, at institutions UGV RICH has verified and trusts', escape: false)
            ->assertDontSee('first classroom at Kingston International School')
            ->assertDontSee('Regular students of the university')
            ->assertSee('/en/earn-with-us/programmes/ambassador', escape: false)
            ->assertSee('/en/earn-with-us/programmes/kingston-ambassador', escape: false)
            ->assertDontSee('21 December 2026')
            ->assertSeeInOrder(['UGV Admission PR Program', 'Undergraduate', '100 points', 'Master’s', '50 points', 'Kingston Admission PR Program', '80 points'], escape: false)
            ->assertSee('Full details and earnings')
            ->assertDontSee('id="points-title"', escape: false)
            ->assertSee('The admission must be final')
            ->assertDontSee('7 April 2027')->assertDontSee('id="dates-title"', escape: false)
            ->assertSeeInOrder(['How you earn', 'Register the student', 'Get a lead ID', 'Admission confirmed', 'Points added', 'Get paid'])
            ->assertDontSee('as a lead on the portal, with their consent')
            ->assertSeeInOrder(['Submitted', 'Admission confirmed', 'Verified, points added', 'Redemption requested', 'Paid'])
            ->assertSee('id="conduct-title"', escape: false)
            ->assertSee('Can I send leads to more than one institution?')
            ->assertDontSee('Can I send leads to both UGV and Kingston?')
            ->assertSee('/en/earn-with-us/join"', escape: false);
        $this->get('/earn-with-us/programmes/admission-ambassador')->assertOk()
            ->assertSee('অ্যাডমিশন PR প্রোগ্রাম')->assertSee('UGV RICH কর্তৃক যাচাইকৃত')->assertSee('১০০ পয়েন্ট')->assertDontSee('১,০০০ টাকা')->assertSee('UGV RICH কর্তৃক যাচাইকৃত শিক্ষা প্রতিষ্ঠান')->assertDontSee('দুই সহযোগী প্রতিষ্ঠান')->assertSee('ইউনিভার্সিটি অব গ্লোবাল ভিলেজ');

        $this->get('/en/earn-with-us/programmes/kingston-ambassador')->assertOk()
            ->assertSee('Kingston Admission PR Program')
            ->assertSee('Kingston International School, Barishal')
            ->assertSee('media/affiliate/kingston-logo.png')
            ->assertSee('How the point system works')
            ->assertSee('80 points')->assertSee('BDT 800')
            ->assertSee('What you earn for each class')
            ->assertSeeInOrder(['Foundation', 'Equivalent to Play', 'EY1', 'Age 3–4', 'Discovery', 'Preparation', 'Explorer', 'Thinker', 'Creator', 'Leader', 'Young Scholar', 'Equivalent to Class 5', 'L5'], escape: false)
            ->assertSee('How your earnings add up')
            ->assertSee('BDT 20,000') // 25 admissions
            ->assertSee('Each admission, in any class from Play to Class 5: 80 points')
            ->assertSee('UGV Admission PR Program') // the other institution, one step away
            ->assertSee('All teachers and staff of Kingston International School')
            ->assertSee('/en/earn-with-us/join?programme=kingston-ambassador', escape: false)
            ->assertSee('/en/earn-with-us/programmes/admission-ambassador', escape: false);
        $this->get('/en/earn-with-us/programmes/ambassador')->assertOk()
            ->assertSee('University of Global Village, Barishal')
            ->assertSee('Earn up to')
            ->assertSee('What you earn for each UGV programme')
            ->assertSee('All 15 programmes')
            ->assertSeeInOrder(['Undergraduate', 'B.Sc in Computer Science &amp; Engineering (CSE)', '100 points', 'BDT 1,000', 'Master’s', 'Master of Public Health (MPH)', '50 points', 'BDT 500'], escape: false)
            ->assertSee('BDT 25,000') // 25 undergraduate admissions
            ->assertSee('Kingston Admission PR Program');
        $this->get('/earn-with-us/programmes/ambassador')->assertOk()
            ->assertSee('UGV-এর প্রতিটি প্রোগ্রামে আপনার আয়')->assertSee('১০০ পয়েন্ট')->assertSee('১,০০০ টাকা');
        $this->get('/en/earn-with-us/programmes/startup-scout')->assertNotFound();

        $user = $this->partner();
        $this->actingAs($user)->get('/en/earn-with-us/programmes/admission-ambassador')->assertOk()
            ->assertSee('Join this programme')
            ->assertSee('100 points');
        $this->get('/en/affiliate/dashboard/programmes/kingston-ambassador')->assertOk()
            ->assertDontSee('100 points')->assertDontSee('BDT 1,000')->assertSee('The admission must be final');
        $this->get('/en/affiliate/dashboard/programmes')->assertOk()
            ->assertSeeInOrder(['UGV RICH Consultancy PR Program', 'Admission PR Program', 'UGV Admission PR Program', 'Kingston Admission PR Program']);
        $this->post('/en/affiliate/dashboard/programmes', ['programme' => 'admission-ambassador'])->assertSessionHasErrors('programme');
        $this->post('/en/affiliate/dashboard/programmes', ['programme' => 'kingston-ambassador'])->assertSessionHasNoErrors();
        $this->assertTrue($user->affiliate->fresh()->load('enrolments')->hasJoined('kingston-ambassador'));

        // Kingston, a school, pays one rate for any class. On the group page the cards
        // show every rate; the members' table below lists only the programmes joined.
        $this->get('/en/earn-with-us/programmes/kingston-ambassador')->assertOk()
            ->assertSeeInOrder(['80 points', 'BDT 10'])
            ->assertSeeInOrder(['Any class (Play to Class 5)', '80', 'BDT 800'], escape: false)
            ->assertSee('Each admission, in any class from Play to Class 5: 80 points')
            ->assertDontSee('Master’s', escape: false);
        $this->get('/en/earn-with-us/programmes/admission-ambassador')->assertOk()
            ->assertSee('id="points-title"', escape: false)
            ->assertSeeInOrder(['id="points-title"', 'Kingston', 'Any class (Play to Class 5)', 'BDT 800', 'id="how-title"'], escape: false);
        $this->get('/en/earn-with-us/programmes/ambassador')->assertOk()->assertSee('How the point system works');
        $this->get('/earn-with-us/programmes/kingston-ambassador')->assertOk()->assertSee('৮০ পয়েন্ট')->assertSee('৮০০ টাকা');
        $this->get('/en/affiliate/dashboard/programmes/kingston-ambassador')->assertOk()
            ->assertSee('80 points')->assertSee('BDT 800')
            // One rate: the lead form states it instead of asking for a level.
            ->assertSee('Each confirmed admission, in any class, earns 80 points.')
            ->assertDontSee('name="level"', escape: false);
        // The level is filled in for the PR, so it is never what a lead is refused for.
        $this->post('/en/affiliate/dashboard/leads', ['programme' => 'kingston-ambassador', 'name' => 'Mitu Rahman', 'phone' => '01799887766'])
            ->assertSessionHasErrorsIn('lead', 'programme')
            ->assertSessionDoesntHaveErrors('level', null, 'lead');
    }

    public function test_the_dashboard_opens_the_admission_ambassador_programme_in_full(): void
    {
        $user = $this->partner();

        // Featured on the dashboard home, with where the PR stands at each.
        $this->actingAs($user)->get('/en/affiliate/dashboard')->assertOk()
            ->assertSee('Featured programme')
            ->assertSeeInOrder(['UGV Admission PR Program', 'Not joined yet', 'Kingston Admission PR Program', 'Not joined yet'])
            ->assertSee('/en/affiliate/dashboard/programmes/admission-ambassador#universities', escape: false);

        // The programme page: the dashboard's programme layout with the full detail, and join forms that ask first.
        $this->get('/en/affiliate/dashboard/programmes/admission-ambassador')->assertOk()
            ->assertSee('id="universities"', escape: false)
            ->assertSee('bKash or Nagad')
            ->assertSeeInOrder(['Join UGV', 'Join Kingston'])
            ->assertSee('id="conduct"', escape: false)
            ->assertSee('id="stages-title"', escape: false)
            ->assertSee('Before you start')
            ->assertSee('data-confirm-title', escape: false)
            ->assertSee('name="programme" value="kingston-ambassador"', escape: false)
            ->assertDontSee('/en/earn-with-us/join', escape: false)
            ->assertDontSee('id="points-title"', escape: false);

        // Once joined: "Send a lead" opens the lead dialog, and the rates appear.
        $this->post('/en/affiliate/dashboard/programmes', ['programme' => 'kingston-ambassador'])->assertSessionHasNoErrors();
        $this->get('/en/affiliate/dashboard/programmes/admission-ambassador')->assertOk()
            ->assertSee('data-lead-programme="kingston-ambassador"', escape: false)
            ->assertSeeInOrder(['Join UGV', 'Lead for Kingston'])
            ->assertSee('id="lead-dialog"', escape: false)
            ->assertSee('id="points-title"', escape: false);
        $this->get('/en/affiliate/dashboard/programmes/kingston-ambassador')->assertOk()
            ->assertSee('Kingston Admission PR Program')
            ->assertSee('data-lead-programme="kingston-ambassador"', escape: false)
            ->assertSee('80 points');
        $this->get('/en/affiliate/dashboard')->assertOk()
            ->assertSeeInOrder(['Kingston Admission PR Program', 'Joined'])
            ->assertSee('data-lead-programme="kingston-ambassador"', escape: false);
        $this->get('/affiliate/dashboard')->assertOk()->assertSee('বিশেষ প্রোগ্রাম');
    }

    public function test_the_dashboard_lists_every_consultancy_service_as_the_public_page_does(): void
    {
        $area = ServiceCategory::create(['name' => 'PR Test Area', 'slug' => 'pr-test-area', 'is_active' => true]);
        $closed = ServiceCategory::create(['name' => 'PR Closed Area', 'slug' => 'pr-closed-area', 'is_active' => false]);
        foreach ([['Shown Service', $area, true], ['Hidden Service', $area, false], ['Closed Area Service', $closed, true]] as [$name, $category, $active]) {
            Service::create(['name' => $name, 'slug' => Str::slug($name), 'service_category_id' => $category->id, 'is_active' => $active]);
        }

        $this->actingAs($this->partner());
        foreach (['/en/earn-with-us', '/en/affiliate/dashboard/programmes', '/en/affiliate/dashboard/programmes/partnership'] as $page) {
            $this->get($page)->assertOk()
                ->assertSeeInOrder(['PR Test Area', 'Shown Service'])
                ->assertSee('/en/earn-with-us/programmes/services/shown-service', escape: false)
                ->assertDontSee('Hidden Service')
                ->assertDontSee('Closed Area Service');
        }
    }

    public function test_text_follows_the_page_language_and_falls_back_to_english(): void
    {
        $programme = $this->programme(['title' => 'Alumni Mentors', 'title_bn' => null, 'summary_bn' => 'বাংলা সারাংশ']);

        $this->get('/earn-with-us/programmes/'.$programme->slug)->assertOk()
            ->assertSee('Alumni Mentors')
            ->assertSee('বাংলা সারাংশ');
        $this->get('/en/earn-with-us/programmes/'.$programme->slug)->assertOk()
            ->assertSee('Refer alumni who mentor students.');
    }

    public function test_only_live_programmes_are_shown_or_joined(): void
    {
        $draft = $this->programme(['title' => 'Draft Scheme', 'status' => AffiliateProgramme::DRAFT]);
        $pending = $this->programme(['title' => 'Pending Scheme', 'status' => AffiliateProgramme::PENDING]);

        $this->get('/en/earn-with-us')->assertOk()->assertDontSee('Draft Scheme')->assertDontSee('Pending Scheme');
        $this->get('/en/earn-with-us/programmes/'.$draft->slug)->assertNotFound();
        $this->get('/en/earn-with-us/programmes/'.$pending->slug)->assertNotFound();

        $user = $this->partner();
        $this->actingAs($user)->get('/en/affiliate/dashboard/programmes/'.$draft->slug)->assertNotFound();
        $this->actingAs($user)->post('/en/affiliate/dashboard/programmes', ['programme' => $draft->slug])
            ->assertSessionHasErrors('programme');
    }

    public function test_a_closed_programme_keeps_its_history_but_takes_no_new_leads(): void
    {
        $user = $this->partner(['partnership']);
        $user->affiliate->leads()->create(['programme' => 'partnership', 'name' => 'Rafi', 'phone' => '01811223344', 'status' => AffiliateLead::PENDING]);
        AffiliateProgramme::where('slug', 'partnership')->update(['status' => AffiliateProgramme::CLOSED]);

        $this->get('/en/earn-with-us/programmes/partnership')->assertNotFound();
        $this->actingAs($user)->get('/en/affiliate/dashboard/programmes/partnership')->assertOk()
            ->assertSee('UGV RICH Consultancy PR Program')
            ->assertDontSee('data-lead-programme="partnership"', escape: false);
        $this->actingAs($user)->get('/en/affiliate/dashboard/leads')->assertOk()->assertSee('Consultancy PR');
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', ['programme' => 'partnership', 'name' => 'Nila', 'phone' => '01711223344'])
            ->assertSessionHasErrorsIn('lead', 'programme');

        // Someone who never joined it cannot open it at all.
        $this->actingAs($this->partner())->get('/en/affiliate/dashboard/programmes/partnership')->assertNotFound();
    }

    public function test_a_new_programme_gets_a_unique_slug_that_fits_the_programme_columns(): void
    {
        $first = $this->programme(['title' => 'Industrial Attachment and Apprenticeship Referral Scheme']);
        $second = $this->programme(['title' => 'Industrial Attachment and Apprenticeship Referral Scheme']);

        $this->assertLessThanOrEqual(30, strlen($first->slug));
        $this->assertLessThanOrEqual(30, strlen($second->slug));
        $this->assertNotSame($first->slug, $second->slug);
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $second->slug);
    }

    public function test_an_uploaded_thumbnail_is_served_from_the_public_disk(): void
    {
        $this->assertStringEndsWith('/media/affiliate/ambassador.svg', AffiliateProgramme::firstWhere('slug', 'ambassador')->thumbnailUrl());
        $this->assertStringEndsWith('/storage/affiliate/programmes/x.jpg', $this->programme(['thumbnail' => 'affiliate/programmes/x.jpg'])->thumbnailUrl());
        $this->assertNull($this->programme(['thumbnail' => null])->thumbnailUrl());
    }

    public function test_a_programme_page_shows_its_description_and_video(): void
    {
        $programme = $this->programme([
            'description' => "Mentors meet students monthly.\n\nRewards follow each completed term.",
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);
        $programme->fields()->create(['type' => 'file', 'label' => 'Mentor CV', 'is_required' => false]);

        $this->get('/en/earn-with-us/programmes/'.$programme->slug)->assertOk()
            ->assertSee('About this programme')
            ->assertSee('Rewards follow each completed term.')
            ->assertSee('src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"', escape: false);

        $user = $this->partner([$programme->slug]);
        $this->actingAs($user)->get('/en/affiliate/dashboard/programmes/'.$programme->slug)->assertOk()
            ->assertSee('Mentors meet students monthly.')
            ->assertSee('A lead asks for')
            ->assertSee('Mentor CV');

        // Any other link is offered as a link, never framed.
        $programme->update(['video_url' => 'https://example.org/intro.mp4']);
        $this->get('/en/earn-with-us/programmes/'.$programme->slug)->assertOk()
            ->assertSee('href="https://example.org/intro.mp4"', escape: false)
            ->assertDontSee('<iframe', escape: false);
        $this->assertSame('https://player.vimeo.com/video/76979871', $this->programme(['video_url' => 'https://vimeo.com/76979871'])->videoEmbedUrl());
    }

    public function test_the_home_page_invites_visitors_to_the_pr_programme(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-pr-banner', escape: false)
            ->assertSee("UGV RICH-\u{2060}এর PR হয়ে প্রচারের মাধ্যমে আয় করুন।")
            ->assertSee('href="'.route('affiliate.landing').'"', escape: false);
        $this->get('/en')->assertOk()->assertSee('Become a UGV RICH PR and earn through promotion.');

        // Only the home page carries it.
        $this->get('/en/earn-with-us')->assertOk()->assertDontSee('data-pr-banner', escape: false);
    }

    public function test_joining_asks_for_confirmation_first(): void
    {
        $user = $this->partner();

        $this->actingAs($user)->get('/en/affiliate/dashboard/programmes')->assertOk()
            ->assertSee('data-confirm-title="Join UGV RICH Consultancy PR Program?"', escape: false)
            ->assertSee('data-confirm-yes="Yes, join"', escape: false)
            ->assertSee('PR partners');
        $this->actingAs($user)->get('/affiliate/dashboard/programmes/ambassador')->assertOk()
            ->assertSee('data-confirm-title="ইউজিভি অ্যাডমিশন PR প্রোগ্রাম-এ যোগ দেবেন?"', escape: false);

        // The confirmation is in the browser; the join itself is unchanged.
        $this->actingAs($user)->post('/en/affiliate/dashboard/programmes', ['programme' => 'ambassador'])->assertRedirect();
        $this->assertTrue($user->affiliate->fresh()->load('enrolments')->hasJoined('ambassador'));
    }

    private function programme(array $attributes = []): AffiliateProgramme
    {
        return AffiliateProgramme::create($attributes + [
            'title' => 'Alumni Mentors',
            'summary' => 'Refer alumni who mentor students.',
            'category' => 'education',
            'status' => AffiliateProgramme::LIVE,
            'position' => 10,
        ]);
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

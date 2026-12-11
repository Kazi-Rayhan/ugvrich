<?php

namespace Tests\Feature;

use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AffiliateProgrammeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_launch_programmes_are_seeded_live_in_page_order(): void
    {
        $this->assertSame(
            ['partnership', 'ambassador', 'corporate-training', 'research-collaboration', 'startup-scout', 'internship-placement'],
            AffiliateProgramme::live()->pluck('slug')->all(),
        );
        $this->assertSame(AffiliateEnrolment::programmes(), AffiliateProgramme::live()->pluck('slug')->all());

        $ambassador = AffiliateProgramme::firstWhere('slug', 'ambassador');
        $this->assertTrue($ambassador->asks_course);
        $this->assertCount(4, $ambassador->inLocale('instructions', 'bn'));
        $this->assertTrue(AffiliateProgramme::firstWhere('slug', 'startup-scout')->is_sample);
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
            ->assertSee('Affiliate Partnership Programme')
            ->assertDontSee('data-lead-programme="partnership"', escape: false);
        $this->actingAs($user)->get('/en/affiliate/dashboard/leads')->assertOk()->assertSee('Affiliate Partnership');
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
        $affiliate = Affiliate::enrol($user);
        foreach ($programmes as $programme) {
            $affiliate->enrolments()->create(['programme' => $programme, 'status' => AffiliateEnrolment::APPROVED, 'approved_at' => now()]);
        }

        return $user->fresh();
    }
}

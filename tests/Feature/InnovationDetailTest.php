<?php

namespace Tests\Feature;

use App\Filament\Resources\IdeaSubmissions\Pages\EditIdeaSubmission;
use App\Models\IdeaSubmission;
use App\Models\Innovation;
use App\Models\User;
use App\Support\InnovationFramework;
use Database\Seeders\InnovationRecordSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Every innovation has a page of its own, in either phase.
 *
 * The Innovation page gives each a card with one paragraph on it; the rest of
 * the write-up lives on these pages.
 */
class InnovationDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_multiple_prototype_photos_for_the_public_carousel(): void
    {
        Storage::fake('local');
        $public = Storage::fake('public');
        $idea = IdeaSubmission::create([
            'name' => 'Team',
            'email' => 'team@example.com',
            'title' => 'Prototype gallery test',
            'status' => 'primary_selected',
            'stage' => 'deal_agreement',
            'details' => [
                'timeline_review' => ['status' => 'verified'],
                'timeline_phases' => [['title' => 'Planning']],
            ],
        ]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jQyoAAAAASUVORK5CYII=');

        $this->actingAs(User::factory()->create());
        Livewire::test(EditIdeaSubmission::class, ['record' => $idea->id])
            ->set('data.prototype_photos', [
                UploadedFile::fake()->createWithContent('front.png', $png),
                UploadedFile::fake()->createWithContent('side.png', $png),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $photos = $idea->refresh()->prototype_photos;
        $this->assertCount(2, $photos);
        Storage::disk('local')->assertExists($photos);

        [$front, $side] = array_map(
            fn ($path) => route('en.innovation.prototype-photo', ['idea' => $idea, 'file' => basename($path)]),
            $photos,
        );
        $this->assertSame('/en/innovation/prototypes/'.$idea->id.'/photos', parse_url($front, PHP_URL_PATH));
        $this->get('/en/innovation')->assertOk()->assertSeeInOrder([$front, $side], false);
        $attachedPhoto = 'idea-submissions/original.png';
        $public->put($attachedPhoto, $png);
        $idea->update(['document' => $attachedPhoto]);
        $this->get('/en/innovation')->assertOk()->assertSeeInOrder([$public->url($attachedPhoto), $front, $side], false);
        $attachedPdf = 'idea-submissions/proposal.pdf';
        $public->put($attachedPdf, '%PDF-1.4');
        $idea->update(['document' => $attachedPdf]);
        $this->get('/en/innovation')->assertOk()->assertDontSee($public->url($attachedPdf), false);
        $this->get($front)->assertOk()->assertHeader('Content-Type', 'image/png');
        $idea->update(['prototype_photos' => array_reverse($photos)]);
        $this->get('/en/innovation')->assertOk()->assertSeeInOrder([$side, $front], false);
        $idea->update(['prototype_photos' => [$photos[1]]]);
        $this->get($front)->assertNotFound();
        $idea->update(['status' => 'declined']);
        $this->get($side)->assertNotFound();
    }

    public function test_innovation_page_shows_signed_prototypes_immediately_after_the_hero(): void
    {
        $submission = [
            'name' => 'Private owner name',
            'email' => 'private-owner@example.com',
            'phone' => '01700000000',
            'status' => 'final_selected',
            'stage' => 'deal_agreement',
        ];
        $signed = [
            'agreement_signed_at' => '2026-12-01 10:00:00',
            'timeline_phases' => [['title' => 'Prototype development']],
        ];

        IdeaSubmission::create($submission + ['title' => 'Unsigned prototype', 'details' => ['timeline_phases' => $signed['timeline_phases']]]);
        $this->get('/en/innovation')->assertOk()->assertDontSee('id="prototypes"', false);

        IdeaSubmission::create($submission + ['title' => 'Signed prototype', 'details' => $signed]);
        IdeaSubmission::create($submission + ['title' => 'Finished prototype', 'details' => $signed + ['timeline_completed_count' => 1]]);
        IdeaSubmission::create(array_replace($submission, ['stage' => 'prototype', 'title' => 'Legacy prototype', 'details' => [
            'agreement_signed_at' => $signed['agreement_signed_at'],
        ]]));

        $this->get('/en/innovation')->assertOk()
            ->assertSeeInOrder(['id="prototypes"', 'prototype-carousel__track', 'Signed prototype', 'id="process"'], false)
            ->assertSee('media/pillars/innovation.jpg')
            ->assertDontSee('Agreement signed')
            ->assertDontSee('Vision, Mission & Focus')
            ->assertSee('Legacy prototype')
            ->assertDontSee('Unsigned prototype')
            ->assertDontSee('Finished prototype')
            ->assertDontSee('Private owner name')
            ->assertDontSee('private-owner@example.com');
    }

    public function test_every_proposal_has_a_page_before_anything_is_seeded(): void
    {
        // Straight from the document, which is what a fresh install serves.
        foreach (InnovationFramework::all()['proposed'] as $item) {
            $this->get(route('innovation.show', $item['slug']))
                ->assertOk()
                ->assertSee($item['name'])
                ->assertSee($item['how'])
                ->assertSee($item['why']);
        }
    }

    public function test_every_proposal_has_a_page_once_the_records_exist(): void
    {
        $this->seed(InnovationRecordSeeder::class);

        foreach (InnovationFramework::all()['proposed'] as $item) {
            $this->get(route('innovation.show', $item['slug']))->assertOk()->assertSee($item['name']);
        }
    }

    public function test_the_innovation_page_links_to_each_of_them(): void
    {
        $this->seed(InnovationRecordSeeder::class);
        $this->listUnderAnArea();

        $page = $this->get(route('innovation.index'))->assertOk();

        foreach (InnovationFramework::all()['proposed'] as $item) {
            $page->assertSee(route('innovation.show', $item['slug']), escape: false);
        }
    }

    public function test_an_unknown_innovation_is_a_404(): void
    {
        $this->get('/innovation/there-is-no-such-thing')->assertNotFound();
    }

    public function test_specifications_render_in_order_with_localized_text_and_media(): void
    {
        $this->seed(InnovationRecordSeeder::class);
        $innovation = Innovation::where('phase', Innovation::PROPOSED)->ordered()->firstOrFail();
        $innovation->update(['specifications' => [
            [
                'title' => 'Battery specifications',
                'title_bn' => 'ব্যাটারির বিবরণ',
                'description' => 'Removable battery.',
                'description_bn' => 'খুলে নেওয়া যায় এমন ব্যাটারি।',
                'image' => 'innovation/specifications/battery.jpg',
            ],
            [
                'title' => 'Road test',
                'description' => '<p><strong>Test results</strong></p><ul><li>Passed</li></ul><script>unsafeSpecification()</script>',
                'video' => 'innovation/specifications/videos/road.mp4',
            ],
        ]]);
        $slug = InnovationFramework::recordSlugs()[$innovation->id];

        $this->get('/en/innovation/'.$slug)->assertOk()
            ->assertSeeInOrder(['Battery specifications', 'Removable battery.', 'battery.jpg', 'Road test', 'road.mp4'])
            ->assertSee('<p><strong>Test results</strong></p><ul><li>Passed</li></ul>', escape: false)
            ->assertDontSee('unsafeSpecification()');
        $this->get('/innovation/'.$slug)->assertOk()
            ->assertSeeInOrder(['ব্যাটারির বিবরণ', 'খুলে নেওয়া যায় এমন ব্যাটারি।', 'Road test']);
        $this->actingAs(User::factory()->create())
            ->get('/admin/innovations/'.$innovation->id.'/edit')->assertOk()
            ->assertSee('Add specification')
            ->assertSee('x-ref="editor"', escape: false)
            ->assertSee('Description (English)')
            ->assertSee('বিবরণ (বাংলা)');
        $this->get('/admin/innovations/create')->assertOk()
            ->assertSee(\Illuminate\Support\Facades\Vite::asset('resources/js/summernote.js'), escape: false);
    }

    /**
     * The catch-all sits after these two in the route file. Were it registered
     * first it would swallow both, so this is worth holding down.
     */
    public function test_the_areas_and_plan_addresses_are_not_swallowed(): void
    {
        $this->get('/innovation/areas')->assertOk();
        $this->get('/innovation/plan')->assertRedirect('/innovation');
    }

    public function test_both_languages_use_the_same_address(): void
    {
        $this->seed(InnovationRecordSeeder::class);

        // The slug comes from the English name in either language, so a link
        // shared from the Bangla site opens the same page on the English one.
        $this->get('/innovation/solar-scooty')->assertOk()->assertSee('সোলার স্কুটি');
        $this->get('/en/innovation/solar-scooty')->assertOk()->assertSee('Solar Scooty');
    }

    public function test_every_current_innovation_has_a_page(): void
    {
        $doc = InnovationFramework::all();

        foreach ($doc['current_slugs'] as $i => $slug) {
            [$name, $lead, $highlights] = $doc['current'][$i];

            $page = $this->get(route('innovation.show', $slug))
                ->assertOk()
                ->assertSee($name);

            // The lead line is shown as one chip per department.
            foreach (preg_split('/\s*[,;+]\s*/u', rtrim($lead, '।. ')) as $part) {
                $page->assertSee(trim($part));
            }
        }
    }

    public function test_the_innovation_page_links_to_each_current_innovation(): void
    {
        $this->seed(InnovationRecordSeeder::class);
        $this->listUnderAnArea();

        $page = $this->get(route('innovation.index'))->assertOk();

        foreach (InnovationFramework::all()['current_slugs'] as $slug) {
            $page->assertSee(route('innovation.show', $slug), escape: false);
        }
    }

    /**
     * A current innovation has no concept / how / why and no SDG line, so the
     * page must not reach for them.
     */
    public function test_a_current_innovation_page_shows_what_it_has(): void
    {
        $this->seed(InnovationRecordSeeder::class);

        $doc = InnovationFramework::all();

        $this->get(route('innovation.show', $doc['current_slugs'][0]))
            ->assertOk()
            ->assertSee($doc['headings']['lead_support'])
            ->assertDontSee($doc['headings']['sdg']);
    }

    /**
     * The Innovation page lists innovations under their areas, as cards, so a
     * test that looks for them there first gives them an area.
     */
    protected function listUnderAnArea(): void
    {
        $area = \App\Models\InnovationArea::create(['name' => 'Mechanical & Mobility Innovation', 'slug' => 'mechanical-mobility', 'is_active' => true]);
        \App\Models\Innovation::query()->update(['innovation_area_id' => $area->id]);
    }
}

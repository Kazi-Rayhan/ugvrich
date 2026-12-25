<?php

namespace Tests\Feature;

use App\Models\ConsultancyApplication;
use App\Models\Expert;
use App\Models\Service;
use App\Models\ServiceCategory;
use Database\Seeders\RichContentSeeder;
use Database\Seeders\RichServiceDepartmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The services tree has three levels: a sector runs a main service, and a main
 * service holds the services people actually ask for.
 */
class ServiceTreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RichContentSeeder::class, RichServiceDepartmentSeeder::class]);
    }

    private function firstService(): Service
    {
        return Service::active()->with('category')->firstOrFail();
    }

    public function test_every_service_has_a_page_under_its_main_service(): void
    {
        foreach (Service::active()->with('category')->get() as $service) {
            $this->get(route('services.detail', [$service->category, $service]))
                ->assertOk()
                ->assertSee($service->name);
        }
    }

    public function test_the_main_service_page_links_to_each_service_beneath_it(): void
    {
        $category = ServiceCategory::active()->with('services')->firstOrFail();

        $page = $this->get(route('services.show', $category))->assertOk();

        foreach ($category->services as $service) {
            $page->assertSee(route('services.detail', [$category, $service]), escape: false);
        }
    }

    /**
     * The binding is scoped, so a service cannot be reached under a main service
     * it does not belong to — which would otherwise be a second address for the
     * same page, and a wrong one.
     */
    public function test_a_service_cannot_be_reached_under_the_wrong_parent(): void
    {
        $service = $this->firstService();

        $other = ServiceCategory::active()->whereKeyNot($service->service_category_id)->firstOrFail();

        $this->get("/services/{$other->slug}/{$service->slug}")->assertNotFound();
    }

    public function test_an_unknown_service_is_a_404(): void
    {
        $category = ServiceCategory::active()->firstOrFail();

        $this->get("/services/{$category->slug}/there-is-no-such-service")->assertNotFound();
    }

    public function test_a_hidden_service_is_not_reachable(): void
    {
        $service = $this->firstService();

        $service->update(['is_active' => false]);

        $this->get(route('services.detail', [$service->category, $service]))->assertNotFound();
    }

    public function test_each_main_service_names_the_sector_that_runs_it(): void
    {
        // Set from the departments of the services beneath it, by migration.
        foreach (ServiceCategory::active()->get() as $category) {
            $this->assertNotNull($category->department, "{$category->name} has no sector");

            $this->get(route('services.show', $category))
                ->assertOk()
                ->assertSee($category->sector_name);
        }
    }

    public function test_a_service_page_shows_the_detail_when_it_has_been_written(): void
    {
        $service = $this->firstService();

        $service->update([
            'body' => "First paragraph of the overview.\n\nSecond paragraph of the overview.",
            'highlights' => ['A written report', 'Two revision rounds'],
        ]);

        $this->get(route('services.detail', [$service->category, $service]))
            ->assertOk()
            ->assertSee('First paragraph of the overview.')
            ->assertSee('Second paragraph of the overview.')
            ->assertSee('A written report')
            ->assertSee('Two revision rounds');
    }

    public function test_a_service_page_stands_up_before_any_detail_is_written(): void
    {
        $service = $this->firstService();

        $service->update(['body' => null, 'highlights' => null]);

        $this->get(route('services.detail', [$service->category, $service]))
            ->assertOk()
            ->assertSee($service->name)
            ->assertDontSee(__('site.services.overview'));
    }

    public function test_both_languages_serve_the_service_page(): void
    {
        $service = $this->firstService();

        $path = "/services/{$service->category->slug}/{$service->slug}";

        $this->get($path)->assertOk();
        $this->get("/en{$path}")->assertOk();
    }

    public function test_service_details_only_show_experts_linked_to_that_service(): void
    {
        $service = $this->firstService();
        $categoryId = $service->category->id;
        $sibling = $service->category->services()->active()->whereKeyNot($service->id)->firstOrFail();

        foreach ([$service, $sibling] as $index => $expertise) {
            $expert = Expert::create([
                'name' => $index === 0 ? 'Matching Service Expert' : 'Sibling Service Expert',
                'slug' => 'service-expert-'.$index,
                'service_category_id' => $categoryId,
                'is_active' => true,
            ]);
            $application = ConsultancyApplication::create([
                'expert_id' => $expert->id,
                'service_category_id' => $categoryId,
                'name' => $expert->name,
                'email' => "service-expert-{$index}@example.test",
                'phone' => '1234567',
                'location' => 'Barishal',
                'occupation' => 'Consultant',
                'education' => [],
                'skills' => [],
                'status' => ConsultancyApplication::APPROVED,
                'signed_at' => now(),
            ]);
            $application->expertiseServices()->attach($expertise);
        }

        $this->get(route('services.detail', [$service->category, $service]))->assertOk()
            ->assertSee('Matching Service Expert')
            ->assertDontSee('Sibling Service Expert');
    }

    /** Skill Training holds trainings, each one a course of its own. */
    private function skillTraining(): array
    {
        $category = ServiceCategory::active()->firstOrFail();
        $parent = Service::create([
            'service_category_id' => $category->id,
            'name' => 'Skill Training',
            'slug' => 'skill-training',
            'is_active' => true,
            'sort_order' => 99,
        ]);
        $training = Service::create([
            'service_category_id' => $category->id,
            'parent_id' => $parent->id,
            'name' => 'Web Development Training',
            'slug' => 'web-development-training',
            'course_type' => true,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        return [$category, $parent, $training];
    }

    public function test_a_training_is_listed_on_its_parent_page_not_on_the_area_page(): void
    {
        [$category, $parent, $training] = $this->skillTraining();
        $trainingUrl = route('services.child', [$category, $parent, $training->slug]);

        $this->get(route('services.show', $category))->assertOk()
            ->assertSee(route('services.detail', [$category, $parent]), escape: false)
            ->assertDontSee($trainingUrl, escape: false);

        $this->get(route('services.detail', [$category, $parent]))->assertOk()
            ->assertSee('Web Development Training')
            ->assertSee($trainingUrl, escape: false);

        $this->get($trainingUrl)->assertOk()
            ->assertSee('Web Development Training')
            ->assertSee(route('services.detail', [$category, $parent]), escape: false);

        $this->assertSame($trainingUrl, $training->url());
    }

    public function test_a_training_reached_without_its_parent_is_sent_on_to_its_page(): void
    {
        [$category, $parent, $training] = $this->skillTraining();

        $this->get(route('services.detail', [$category, $training]))
            ->assertRedirect(route('services.child', [$category, $parent, $training->slug]));
    }

    public function test_a_training_cannot_be_reached_under_another_service(): void
    {
        [$category, , $training] = $this->skillTraining();
        $other = Service::main()->where('service_category_id', $category->id)->where('slug', '!=', 'skill-training')->firstOrFail();

        $this->get("/services/{$category->slug}/{$other->slug}/{$training->slug}")->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Expert;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpertDirectoryTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_directories_separate_types_and_keep_search_and_visibility(): void
    {
        $expert = Expert::create([
            'name' => 'Unique Faculty',
            'slug' => 'unique-faculty',
            'is_active' => true,
            'professional_skills' => ['Hydraulic modeling'],
            'professional_skills_bn' => ['জলবিদ্যা'],
        ]);
        $admin = Expert::create(['name' => 'Unique Administrator', 'slug' => 'unique-administrator', 'type' => 'administration', 'is_active' => true]);
        $hidden = Expert::create(['name' => 'Hidden Administrator', 'slug' => 'hidden-administrator', 'type' => 'administration', 'is_active' => false]);
        $unsigned = Expert::create(['name' => 'Unsigned Expert', 'slug' => 'unsigned-expert', 'is_active' => true]);
        $category = ServiceCategory::create(['name' => 'Advisory', 'slug' => 'advisory']);
        $expert->consultancyApplication()->create([
            'service_category_id' => $category->id,
            'name' => $expert->name,
            'email' => 'signed@example.org',
            'phone' => '1234567',
            'location' => 'Barishal',
            'occupation' => 'Consultant',
            'education' => [],
            'skills' => [],
            'signed_at' => now(),
        ]);

        foreach (['', '/en'] as $prefix) {
            $this->get($prefix.'/experts')->assertOk()
                ->assertViewHas('totalExperts', 1)
                ->assertViewHas('experts', fn ($rows) => $rows->contains($expert) && ! $rows->contains($admin) && ! $rows->contains($unsigned));
            $this->get($prefix.'/administrations')->assertOk()->assertViewHas('experts', fn ($rows) => $rows->contains($admin) && ! $rows->contains($expert) && ! $rows->contains($hidden));
            $this->get($prefix.'/administrations?q=nomatch')->assertOk()->assertViewHas('experts', fn ($rows) => $rows->isEmpty());
        }

        $this->get('/en/experts?q=Hydraulic')->assertOk()->assertSee('Hydraulic modeling')
            ->assertViewHas('experts', fn ($rows) => $rows->contains($expert));
        $this->get('/experts?q='.urlencode('জলবিদ্যা'))->assertOk()->assertSee('জলবিদ্যা')
            ->assertViewHas('experts', fn ($rows) => $rows->contains($expert));

        $expert->update(['type' => 'administration']);
        $this->get('/experts')->assertViewHas('experts', fn ($rows) => ! $rows->contains($expert));
        $this->get('/administrations')->assertViewHas('experts', fn ($rows) => $rows->contains($expert));
        $this->get('/experts/'.$admin->slug)->assertOk();
        $this->get('/experts/'.$hidden->slug)->assertNotFound();
    }
}

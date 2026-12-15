<?php

namespace Tests\Feature;

use App\Filament\Resources\Innovations\Pages\EditInnovation;
use App\Models\Innovation;
use App\Models\InnovationArea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class InnovationUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_specification_media_survives_edits_and_rejects_unrelated_paths(): void
    {
        $disk = Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => User::ADMIN]));
        $area = InnovationArea::create(['name' => 'Energy', 'slug' => 'test-energy']);
        $record = Innovation::create([
            'innovation_area_id' => $area->id,
            'name' => 'Sun car',
            'specifications' => [['title' => 'Battery']],
        ]);

        $page = Livewire::test(EditInnovation::class, ['record' => $record->id]);
        $key = array_key_first($page->get('data.specifications'));
        $page->set("data.specifications.$key.image", [UploadedFile::fake()->image('battery.jpg')])
            ->call('save')->assertHasNoFormErrors();

        $image = $record->refresh()->specifications[0]['image'];
        $disk->assertExists($image);
        $page->call('save')->assertHasNoFormErrors();
        $page = Livewire::test(EditInnovation::class, ['record' => $record->id]);
        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame($image, $record->refresh()->specifications[0]['image']);

        $key = array_key_first($page->get('data.specifications'));
        $page->set("data.specifications.$key.image", ['innovation/specifications/other.jpg'])
            ->call('save')->assertHasErrors(["data.specifications.$key.image"]);
    }
}

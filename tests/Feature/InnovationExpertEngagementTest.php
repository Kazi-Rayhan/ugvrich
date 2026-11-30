<?php

namespace Tests\Feature;

use App\Filament\Resources\InnovationExpertApplications\Pages\ViewInnovationExpertApplication;
use App\Filament\Resources\InnovationExpertPolicies\Pages\ManageInnovationExpertPolicies;
use App\Models\InnovationExpertApplication;
use App\Models\InnovationExpertPolicy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class InnovationExpertEngagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_assigns_policy_and_expert_must_review_and_sign_it(): void
    {
        Storage::fake('local');
        $expert = User::factory()->create(['role' => User::INNOVATION_EXPERT]);
        $application = InnovationExpertApplication::create([
            'name' => $expert->name, 'email' => $expert->email, 'phone' => '01700000000',
            'details' => [], 'proof' => [], 'status' => 'approved', 'user_id' => $expert->id,
        ]);
        $admin = User::factory()->create();
        $this->actingAs($admin);
        Livewire::test(ManageInnovationExpertPolicies::class)
            ->callAction('create', data: [
                'title' => 'Expert Framework Agreement',
                'sections' => [
                    ['title' => 'Confidentiality', 'description' => 'Keep proposals confidential.'],
                    ['title' => 'Conflicts', 'description' => 'Disclose conflicts before review.'],
                ],
            ])->assertHasNoActionErrors();
        $policy = InnovationExpertPolicy::sole();

        Livewire::test(ViewInnovationExpertApplication::class, ['record' => $application->id])
            ->callAction('assignEngagement', data: ['policy_id' => $policy->id])->assertHasNoActionErrors();
        $engagement = $application->engagement()->sole();
        $policy->update(['title' => 'Revised policy']);

        $this->actingAs($expert);
        $agreements = route('innovation.experts.section', 'agreements');
        $reviews = route('innovation.experts.section', 'reviews');
        $sign = route('innovation.experts.agreements.sign');
        $this->get($reviews)->assertRedirect($agreements);
        $this->get($agreements)->assertOk()->assertSeeText('Expert Framework Agreement')->assertDontSeeText('Revised policy');
        $this->post($sign, ['version' => $engagement->version])->assertSessionHasErrors(['reviewed.0', 'reviewed.1', 'signature', 'terms']);

        $canvas = imagecreatetruecolor(720, 240);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagesetthickness($canvas, 5);
        imageline($canvas, 80, 180, 450, 60, imagecolorallocate($canvas, 10, 30, 50));
        ob_start();
        imagepng($canvas);
        $signature = 'data:image/png;base64,'.base64_encode(ob_get_clean());

        $data = [
            'version' => $engagement->version,
            'reviewed' => ['1', '1'],
            'terms' => '1',
            'signature_name' => $expert->name,
            'signature' => $signature,
        ];
        $this->post($sign, $data)->assertRedirect($agreements);
        $engagement->refresh();
        $this->assertEquals($expert->id, $engagement->signed_by);
        Storage::disk('local')->assertExists($engagement->signature_path);
        $this->get($reviews)->assertOk();
        $this->get(route('innovation.experts.agreements.signature'))->assertDownload('innovation-expert-signature.png');
        $this->post($sign, $data)->assertConflict();
        $this->actingAs($admin)->get($agreements)->assertNotFound();
    }
}

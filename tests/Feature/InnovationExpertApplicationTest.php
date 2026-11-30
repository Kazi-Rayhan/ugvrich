<?php

namespace Tests\Feature;

use App\Filament\Resources\InnovationExpertApplications\Pages\ViewInnovationExpertApplication;
use App\Filament\Resources\InnovationExpertApplications\Pages\ListInnovationExpertApplications;
use Filament\Actions\Testing\TestAction;
use App\Models\InnovationExpertApplication;
use App\Models\InnovationArea;
use App\Models\User;
use App\Notifications\InnovationExpertApproved;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class InnovationExpertApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_and_submit_the_form_with_private_proof(): void
    {
        Storage::fake('local');
        Notification::fake();
        InnovationArea::create(['name' => 'Clean Mobility', 'slug' => 'clean-mobility', 'is_active' => true]);
        $this->get(route('en.login'))->assertOk()->assertSee(route('en.innovation.experts.register'));
        $this->get(route('en.innovation.experts.register'))->assertOk()
            ->assertSeeTextInOrder(['About you', 'What do you know best?', 'Clean Mobility', 'Study & work', 'Proof', 'Agree & send']);

        $this->post(route('en.innovation.experts.store'), [
            'name' => 'Example Expert',
            'email' => 'expert@example.com',
            'phone' => '01700000000',
            'city' => 'Barishal',
            'employer' => 'Example University',
            'designation' => 'Engineer',
            'affiliation' => 'external',
            'areas' => ['clean-mobility'],
            'support' => ['Judge ideas (give marks)'],
            'experience' => '10+ years',
            'hours' => '20+ hours',
            'skills' => 'Solar mobility',
            'studies' => [['title' => 'BSc', 'organization' => 'Example University', 'period' => '2016']],
            'linkedin' => 'https://linkedin.com/in/example-expert',
            'cv' => UploadedFile::fake()->create('cv.pdf', 80, 'application/pdf'),
            'accurate' => '1',
            'confidential' => '1',
            'conflict' => '1',
        ])->assertRedirect(route('en.innovation.experts.register'))->assertSessionHas('expert_reference');

        $application = InnovationExpertApplication::sole();
        $this->assertSame(['clean-mobility'], $application->details['areas']);
        $this->assertSame('received', $application->status);
        $this->assertNull($application->user_id);
        Notification::assertNothingSent();
        Storage::disk('local')->assertExists($application->proof[0]['path']);
        $url = route('admin.innovation-expert-proof', [$application, 0]);
        $this->get($url)->assertRedirect();
        $this->actingAs(User::factory()->create(['role' => User::INNOVATOR]))->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertDownload('cv.pdf');

        Livewire::test(ViewInnovationExpertApplication::class, ['record' => $application->getRouteKey()])
            ->assertSee('Example Expert')
            ->callAction('review', data: ['status' => 'in_review'])
            ->assertHasNoActionErrors();
        $this->assertSame('in_review', $application->fresh()->status);
        Livewire::test(ViewInnovationExpertApplication::class, ['record' => $application->getRouteKey()])
            ->assertActionVisible('approve');
        Livewire::test(ListInnovationExpertApplications::class)
            ->callAction(TestAction::make('approve')->table($application))->assertHasNoActionErrors();
        Livewire::test(ViewInnovationExpertApplication::class, ['record' => $application->getRouteKey()])
            ->assertActionHidden('approve');
        $application->refresh();
        $this->assertSame('approved', $application->status);
        $this->assertNotNull($application->approval_email_sent_at);
        $user = User::findOrFail($application->user_id);
        $this->assertSame(User::INNOVATION_EXPERT, $user->role);
        Notification::assertSentTimes(InnovationExpertApproved::class, 1);
        $mail = Notification::sent($user, InnovationExpertApproved::class)->sole()->toMail($user);
        $this->assertContains('Sign-in email: expert@example.com', $mail->introLines);
        auth()->logout();
        $this->get($mail->actionUrl)->assertOk();
        $this->post(route('password.store'), [
            'token' => basename(parse_url($mail->actionUrl, PHP_URL_PATH)),
            'email' => $user->email,
            'password' => 'secure-new-password',
            'password_confirmation' => 'secure-new-password',
        ])->assertRedirect(route('innovation.experts.dashboard', absolute: false));
        $this->get(route('innovation.experts.dashboard'))->assertOk()->assertSeeText('Innovation Expert dashboard');
    }

    public function test_incomplete_application_is_rejected(): void
    {
        $this->post(route('en.innovation.experts.store'), [])
            ->assertSessionHasErrors(['name', 'areas', 'cv', 'accurate', 'confidential', 'conflict']);
        $this->assertDatabaseCount('innovation_expert_applications', 0);
    }

    public function test_approval_reuses_an_existing_expert_account(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => User::EXPERT]);
        $application = InnovationExpertApplication::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '01700000000',
            'details' => [],
            'proof' => [],
        ]);

        $this->assertTrue(app(\App\Services\InnovationExpertReview::class)->approve($application));
        $this->assertDatabaseCount('users', 1);
        $this->assertSame(User::EXPERT, $user->fresh()->role);
        $mail = Notification::sent($user, InnovationExpertApproved::class)->sole()->toMail($user);
        $this->assertSame(route('innovation.experts.dashboard'), $mail->actionUrl);
        $this->actingAs($user)->get(route('innovation.experts.dashboard'))->assertOk();
        foreach (['requests', 'reviews', 'projects', 'messages', 'agreements', 'earnings', 'profile'] as $section) {
            $english = app('url')->inLocale('en', 'innovation.experts.section', [$section]);
            $bangla = app('url')->inLocale('bn', 'innovation.experts.section', [$section]);
            $this->get($english)->assertOk()->assertSee($bangla)->assertDontSee('expert-dashboard-metrics');
        }
        $this->get(route('innovation.experts.section', 'unknown'))->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => User::INNOVATOR]))
            ->get(route('innovation.experts.section', 'profile'))->assertNotFound();
    }
}

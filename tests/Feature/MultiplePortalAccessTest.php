<?php

namespace Tests\Feature;

use App\Models\ConsultancyApplication;
use App\Models\ConsultancyReviewStage;
use App\Models\IdeaSubmission;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\ConsultancyReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiplePortalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_researcher_registration_with_an_existing_email_resumes_after_sign_in(): void
    {
        Notification::fake();
        $account = User::factory()->create(['role' => User::INNOVATOR, 'email' => 'existing@example.org']);

        $this->post('/en/researcher/register', [
            'email' => 'EXISTING@example.org',
            'password' => 'never-store-this',
        ])->assertRedirect('/en/login?from=researcher-registration')
            ->assertSessionHasInput('email', $account->email)
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
        $this->assertFalse($account->fresh()->isResearcher());

        $this->get('/en/login?from=researcher-registration')->assertOk()->assertSee($account->email);
        $this->post('/en/login', ['email' => $account->email, 'password' => 'password'])
            ->assertRedirect('/en/researcher/register/account');
        $this->get('/en/researcher/register/account')->assertOk()->assertSee($account->email);
        $this->post('/en/researcher/register', ['affiliation' => 'external'])
            ->assertRedirect('/en/researcher/profile');
        $this->get('/en/researcher/profile')->assertOk()->assertSeeText('Thank you for registering as a researcher');
        Notification::assertSentTo($account, \App\Notifications\ResearcherWelcome::class, function ($notification) use ($account): bool {
            $mail = $notification->toMail($account);

            return $mail->actionUrl === route('en.researcher.dashboard')
                && str_contains($mail->subject, 'Congratulations');
        });
        $this->post('/en/researcher/register', ['affiliation' => 'external'])->assertRedirect('/en/researcher/profile');
        Notification::assertSentToTimes($account, \App\Notifications\ResearcherWelcome::class, 1);

        $this->assertDatabaseCount('users', 1);
        $this->assertSame(User::INNOVATOR, $account->fresh()->role);
        $this->assertTrue($account->fresh()->isResearcher());
        $this->get('/en/researcher/dashboard')->assertOk();
    }

    public function test_an_existing_account_can_add_roles_and_keep_its_profile_and_dashboard_access(): void
    {
        Notification::fake();
        Storage::fake('local');
        $account = User::factory()->create(['role' => User::CLIENT, 'email' => 'existing@example.org']);
        $account->client()->create(['name' => $account->name, 'email' => $account->email]);
        $account->profile()->update([
            'phone' => '01700000000',
            'city' => 'Barishal',
            'education' => [['qualification' => 'MSc', 'institution' => 'UGV', 'year' => 2024]],
        ]);

        $this->actingAs($account)->get('/en/client/dashboard')->assertOk()
            ->assertSee('class="portal-access-notice"', false)->assertSeeText('Interested in another role?');
        $this->get('/en/researcher/register/account')->assertOk()
            ->assertSee($account->email)->assertDontSee('name="password"', false);
        $this->post('/en/researcher/register', [
            'affiliation' => 'external', 'email' => 'someone-else@example.org',
        ])->assertRedirect('/en/researcher/profile');
        $this->get('/en/researcher/profile')->assertOk()->assertSeeText(__('portals.complete_profile'));
        $this->get('/en/researcher/dashboard')->assertOk()
            ->assertSee('class="portal-access-notice"', false)->assertSeeText('Register as an innovator');

        $this->get('/en/innovator/register?team_role=supervisor')->assertOk()
            ->assertSee('01700000000')->assertDontSee('name="password"', false);
        $this->post('/en/innovator/register', [
            'phone' => '01800000000', 'member_type' => 'lecturer', 'affiliation' => 'external',
            'team_role' => 'supervisor', 'designation' => 'Lecturer',
        ])->assertRedirect('/en/innovator/dashboard');
        $code = $account->fresh()->innovatorMembership->member_code;
        $this->post('/en/innovator/register/supervisor', ['team_role' => 'leader'])
            ->assertRedirect('/en/innovator/dashboard');
        $this->assertTrue($account->fresh()->canLeadInnovatorIdea());
        $this->assertTrue($account->fresh()->canSuperviseInnovatorIdea());

        $director = User::factory()->create(['role' => 'consultancy_staff']);
        ConsultancyReviewStage::where('key', ConsultancyApplication::DIRECTOR)->sole()->users()->attach($director);
        $category = ServiceCategory::create(['name' => 'Advisory', 'slug' => 'advisory', 'is_active' => true]);
        $this->get('/en/consultancy/expert-registration')->assertOk()->assertSee('01700000000')->assertSee('MSc');
        $this->post('/en/consultancy/expert-registration', [
            'name' => 'Different name', 'email' => 'someone-else@example.org',
            'phone' => '01700000000', 'location' => 'Barishal', 'affiliation_type' => 'external',
            'service_category_id' => $category->id, 'profile_photo' => UploadedFile::fake()->image('profile.png'),
            'education' => $account->profile()->education, 'skills_text' => 'Planning',
            'occupation' => 'Lecturer',
        ])->assertRedirect('/en/consultancy/expert-registration/thank-you');
        $application = ConsultancyApplication::sole();
        $this->assertSame($account->id, $application->user_id);
        $this->assertSame($account->email, $application->email);
        $this->assertSame('Lecturer', $application->occupation);
        $this->assertSame([], $application->occupations);
        $this->get('/en/expert/dashboard')->assertNotFound();
        $this->get('/en/innovator/dashboard')->assertOk()
            ->assertSee('class="portal-access-notice"', false)->assertSeeText(__('portals.application_pending'));

        $application->update(['status' => ConsultancyApplication::DIRECTOR, 'decisions' => [['user_id' => $account->id]]]);
        app(ConsultancyReview::class)->decide($application, $director, true, null);

        $account->refresh();
        $this->assertSame(User::CLIENT, $account->role);
        $this->assertSame('01700000000', $account->profile()->phone);
        $this->assertSame($code, $account->innovatorMembership->member_code);
        $this->assertDatabaseMissing('users', ['email' => 'someone-else@example.org']);
        foreach (['/en/researcher/dashboard', '/en/innovator/dashboard', '/en/expert/dashboard'] as $dashboard) {
            $this->get($dashboard)->assertOk()
                ->assertSee('/en/researcher/dashboard')
                ->assertSee('/en/innovator/dashboard')
                ->assertSee('/en/expert/dashboard');
        }
        $this->get('/en/researcher/dashboard')->assertSeeInOrder([
            'x-show="profileOpen"', 'My Profile', 'Researcher dashboard', 'Innovator dashboard',
        ], false);
        $this->get('/en/innovator/dashboard')->assertSeeInOrder([
            'x-show="profileOpen"', 'Profile', 'Researcher dashboard', 'Innovator dashboard',
        ], false);

        $leader = User::factory()->create(['role' => User::INNOVATOR]);
        $idea = IdeaSubmission::create(['user_id' => $leader->id, 'title' => 'Team idea', 'name' => $leader->name, 'email' => $leader->email]);
        $this->actingAs($leader)->post(route('innovator.ideas.team', $idea), ['supervisor_ids' => $code])->assertRedirect();
        $this->assertSame('supervisor', $idea->team()->sole()->pivot->team_role);
    }
}

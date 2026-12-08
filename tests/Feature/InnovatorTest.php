<?php

namespace Tests\Feature;

use App\Filament\Resources\InnovatorRegistrationPolicies\Pages\ListInnovatorRegistrationPolicies;
use App\Models\IdeaSubmission;
use App\Models\InnovatorRegistrationPolicy;
use App\Models\Role;
use App\Models\User;
use App\Notifications\InnovatorWelcome;
use App\Notifications\SetInnovatorPassword;
use Database\Seeders\RichContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Signed-in users can submit ideas and manage them from the innovator workspace. */
class InnovatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RichContentSeeder::class);
        Storage::fake('public');
        Notification::fake();
    }

    public function test_bulk_welcome_email_targets_registered_innovators(): void
    {
        $members = User::factory()->count(2)->create();
        foreach ($members as $member) {
            $member->innovatorMembership()->create([
                'member_code' => 'INV-TEST-'.$member->id,
                'member_type' => 'student',
                'affiliation' => 'ugv',
                'team_role' => 'member',
            ]);
        }
        $unregistered = User::factory()->create();

        $this->artisan('innovator:send-welcome-email')->assertFailed();
        $this->artisan('innovator:send-welcome-email', ['--all' => true, '--dry-run' => true])
            ->expectsOutput("{$members[0]->name} <{$members[0]->email}>")
            ->expectsOutput("{$members[1]->name} <{$members[1]->email}>")
            ->expectsOutput('Eligible recipients: 2')
            ->assertSuccessful();
        Notification::assertNothingSent();

        $this->artisan('innovator:send-welcome-email', ['--all' => true])->assertSuccessful();
        foreach ($members as $member) {
            Notification::assertSentToTimes($member, InnovatorWelcome::class, 1);
        }
        Notification::assertNotSentTo($unregistered, InnovatorWelcome::class);
    }

    public function test_welcome_email_preview_renders_without_sending(): void
    {
        $this->get(route('test.email'))->assertOk()
            ->assertSee('Dear Sample Innovator,')
            ->assertSee('Congratulations on completing your Innovator registration with UGV RICH!')
            ->assertSee('Open your Innovator Dashboard')
            ->assertSeeInOrder(['Regards,<br>', 'Deputy Director(Innovation Wing)<br>', 'UGV RICH'], escape: false);

        $this->get(route('test.email', ['lang' => 'bn']))->assertOk()
            ->assertSee('ইউজিভি রিচে ইনোভেটর নিবন্ধন সম্পন্ন করার জন্য অভিনন্দন!');

        Notification::assertNothingSent();
    }

    public function test_innovator_list_has_its_own_permission_and_only_lists_registered_innovators(): void
    {
        $this->artisan('permissions:sync')->assertSuccessful();
        $role = Role::create(['name' => 'innovator_reader', 'display_name' => 'Innovator reader', 'group' => Role::DASHBOARD]);
        $staff = User::factory()->create(['role' => User::ADMIN, 'role_id' => $role->id]);
        $member = User::factory()->create(['name' => 'Registered Test Innovator']);
        $member->innovatorMembership()->create(['member_code' => 'INV-TEST', 'member_type' => 'student', 'affiliation' => 'ugv', 'team_role' => 'leader']);
        $nonMember = User::factory()->create(['name' => 'Unregistered Test User']);
        $legacyUrl = '/admin/users?filters[innovator_membership][value]=registered';

        $role->syncPermissionNames([User::ACCESS_PANEL, 'view_any_user']);
        $this->actingAs($staff)->get('/admin/users')->assertOk();
        $this->get('/admin/innovators')->assertForbidden();
        $this->get($legacyUrl)->assertForbidden();

        $role->syncPermissionNames([User::ACCESS_PANEL, 'view_any_innovator_user']);
        $this->actingAs($staff->fresh())->get('/admin/innovators')
            ->assertOk()
            ->assertSee('Innovation Deputy Director')
            ->assertSee($member->name)
            ->assertDontSee($nonMember->name);
        $this->get($legacyUrl)->assertRedirect('/admin/innovators');
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_admin_policy_list_requires_the_innovator_policy_permission(): void
    {
        $this->artisan('permissions:sync')->assertSuccessful();
        $role = Role::create(['name' => 'member_reader', 'display_name' => 'Member reader', 'group' => Role::DASHBOARD]);
        $role->syncPermissionNames([User::ACCESS_PANEL]);
        $staff = User::factory()->create(['role' => User::ADMIN, 'role_id' => $role->id]);

        $this->actingAs($staff)->get('/admin/innovator-policies')->assertForbidden();

        $role->syncPermissionNames([User::ACCESS_PANEL, 'view_any_innovator_registration_policy']);
        $this->actingAs($staff->fresh())->get('/admin/innovator-policies')
            ->assertOk()
            ->assertSee('Deputy Director')
            ->assertSee('href="'.url('/admin/innovator-policies').'"', escape: false)
            ->assertSee('Innovator Policies');

        $role->syncPermissionNames([User::ACCESS_PANEL, 'view_any_innovator_registration_policy', 'create_innovator_registration_policy']);
        $this->actingAs($staff->fresh());
        Livewire::test(ListInnovatorRegistrationPolicies::class)
            ->callAction('create', ['policies' => [
                ['title' => 'Team conduct', 'description' => 'Work respectfully.', 'title_bn' => 'দলের আচরণ', 'description_bn' => 'সম্মান বজায় রাখুন।'],
                ['title' => 'Lab safety', 'description' => 'Follow lab instructions.'],
            ]])
            ->assertHasNoErrors();
        $this->assertDatabaseHas('innovator_registration_policies', ['title' => 'Team conduct', 'title_bn' => 'দলের আচরণ']);
        $this->assertDatabaseHas('innovator_registration_policies', ['title' => 'Lab safety']);
    }

    public function test_current_policies_are_required_only_after_timeline_verification(): void
    {
        Storage::fake('local');
        $policy = InnovatorRegistrationPolicy::create([
            'title' => 'Team policy', 'description' => 'Read before joining.',
            'title_bn' => 'দলের নীতিমালা', 'description_bn' => 'যোগ দেওয়ার আগে পড়ুন।',
        ]);

        $this->post(route('innovator.register.store'), [
            'name' => 'New Member', 'email' => 'new-member@example.test', 'phone' => '01700000000',
            'password' => 'example-pass-2026', 'password_confirmation' => 'example-pass-2026',
            'member_type' => 'student', 'affiliation' => 'ugv', 'team_role' => 'leader', 'student_id' => '20261205',
        ])->assertRedirect(route('innovator.dashboard'));

        $owner = auth()->user();
        Notification::assertSentToTimes($owner, InnovatorWelcome::class, 1);
        $this->artisan('innovator:send-welcome-email', ['email' => $owner->email])->assertSuccessful();
        Notification::assertSentToTimes($owner, InnovatorWelcome::class, 2);
        $idea = IdeaSubmission::create([
            'user_id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email, 'title' => 'New idea',
        ]);
        $this->get(route('innovator.ideas.index'))->assertOk();
        $this->get('/en/innovator/policies')->assertRedirect('/en/innovator/dashboard');

        $idea->update([
            'status' => 'primary_selected', 'stage' => 'delivery',
            'details' => [
                'timeline_phases' => [['title' => 'Prototype', 'start_date' => '2026-12-08', 'end_date' => '2026-12-20']],
                'timeline_review' => ['status' => 'team_confirmed'],
            ],
        ]);
        $this->get('/en/innovator/dashboard')->assertOk();
        $this->actingAs(User::factory()->create())->post(route('admin.ideas.timeline.verify', $idea), [
            'version' => $idea->timelineVersion(),
        ])->assertRedirect();
        $this->assertSame('verified', $idea->fresh()->timelineReviewStatus());
        $this->actingAs($owner)->get(route('innovator.ideas.index'))->assertRedirect(route('innovator.policies.show'));
        $this->get('/innovator/policies')->assertOk()->assertSee('যোগ দেওয়ার আগে পড়ুন।');
        $page = $this->get('/en/innovator/policies')->assertOk()
            ->assertSee('Read before joining.')->assertSee('data-signature-panel', false)
            ->assertSee('id="innovator-sidebar"', false)
            ->assertSee('data-confirm-all', false)
            ->assertSeeText('Your idea timeline has been verified.')
            ->assertSeeText('Confirm each engagement item before signing.');
        preg_match('/name="version" value="([a-f0-9]{64})"/', $page->getContent(), $matches);
        $this->post(route('innovator.policies.acknowledge'), ['version' => $matches[1]])->assertSessionHasErrors('acknowledged');

        $policy->update(['description' => 'Updated team policy.']);
        $this->post(route('innovator.policies.acknowledge'), ['version' => $matches[1], 'acknowledged' => '1'])
            ->assertSessionHasErrors('acknowledged');
        $page = $this->get('/en/innovator/policies')->assertOk()->assertSee('Updated team policy.');
        preg_match('/name="version" value="([a-f0-9]{64})"/', $page->getContent(), $matches);
        preg_match_all('/name="reviewed\[(\d+)\]"/', $page->getContent(), $reviewFields);
        $this->assertSame([(string) $policy->id], $reviewFields[1]);
        $agreement = ['version' => $matches[1], 'acknowledged' => '1'];
        $this->post(route('innovator.policies.acknowledge'), $agreement)
            ->assertSessionHasErrors(['reviewed.'.$policy->id, 'signature']);
        $this->get('/en/submit-idea')->assertRedirect('/en/innovator/ideas/assign-supervisor');

        $image = imagecreatetruecolor(720, 240);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagesetthickness($image, 7);
        imageline($image, 45, 190, 250, 60, imagecolorallocate($image, 12, 25, 40));
        ob_start();
        imagepng($image);
        $signature = 'data:image/png;base64,'.base64_encode(ob_get_clean());

        $this->post(route('innovator.policies.acknowledge'), $agreement + [
            'reviewed' => array_fill_keys($reviewFields[1], '1'), 'signature' => $signature,
        ])
            ->assertRedirect(route('innovator.dashboard'));
        $signed = auth()->user()->innovatorPolicySignatures()->sole();
        Storage::disk('local')->assertExists($signed->signature_path);
        $this->assertSame('Updated team policy.', $signed->policies[0]['description']);
        $this->get(route('innovator.ideas.index'))->assertOk();

        $policy->update(['description' => 'Revised after signing.']);
        $this->get('/en/innovator/dashboard')->assertRedirect('/en/innovator/policies');

        $supervisor = User::factory()->create(['role' => User::RESEARCHER]);
        $supervisor->innovatorMembership()->create([
            'member_code' => 'INV-SUPERVISOR', 'member_type' => 'lecturer', 'affiliation' => 'ugv', 'team_role' => 'supervisor',
        ]);
        $this->actingAs($supervisor)->get('/en/innovator/dashboard')->assertOk();
        $idea->team()->attach($supervisor, ['team_role' => 'supervisor']);
        $this->get('/en/innovator/dashboard')->assertRedirect('/en/innovator/policies');
    }

    public function test_logout_from_english_portal_redirects_to_site_root(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATOR]);

        $this->actingAs($user)->post('/en/innovator/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_an_existing_account_without_membership_can_submit_before_policy_review(): void
    {
        InnovatorRegistrationPolicy::create(['title' => 'Idea policy', 'description' => 'Read before opening verified work.']);
        $account = $this->signInForSubmission();

        $this->actingAs($account)->get('/en/innovator/register')->assertOk()
            ->assertDontSee('name="team_role"', false)->assertSee('/en/submit-idea');
        $this->get('/en/submit-idea')->assertRedirect('/en/innovator/ideas/assign-supervisor');
        $this->submit()->assertRedirect(route('ideas.thanks'));
        $this->assertSame(0, $account->innovatorPolicySignatures()->count());
        $this->get('/en/innovator/dashboard')->assertOk();
    }

    public function test_dashboard_links_to_dedicated_ideas_list_and_detail_pages(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATOR]);
        $anotherOwner = User::factory()->create(['role' => User::INNOVATOR]);
        $base = ['name' => 'Idea team', 'email' => 'team@example.test'];
        foreach (range(1, 9) as $index) {
            IdeaSubmission::create($base + ['user_id' => $user->id, 'title' => 'Earlier idea '.$index]);
        }
        $owned = IdeaSubmission::create($base + ['user_id' => $user->id, 'title' => 'Campus shade study']);
        $shared = IdeaSubmission::create($base + [
            'user_id' => $anotherOwner->id, 'title' => 'Shared irrigation system', 'status' => 'primary_selected', 'stage' => 'delivery',
            'details' => [
                'agreement_signed_at' => now()->toDateTimeString(),
                'timeline_phases' => [['title' => 'Install the sensor', 'start_date' => '2026-12-10', 'end_date' => '2026-12-20']],
                'timeline_completed_count' => 1,
            ],
        ]);
        $shared->team()->attach($user->id, ['team_role' => 'supervisor']);
        $private = IdeaSubmission::create($base + ['user_id' => $anotherOwner->id, 'title' => 'Private project']);

        $this->actingAs($user)->get('/en/innovator/dashboard')->assertOk()
            ->assertSee('Ideas dashboard')->assertSee('Ideas by stage')
            ->assertSee('/en/innovator/ideas')->assertSee('of 1')->assertDontSee('Shared irrigation system')
            ->assertViewHas('ideaCount', 11)->assertViewHas('signedCount', 1)->assertViewHas('completedPhases', 1);
        $this->get('/en/innovator/ideas')->assertOk()->assertSee('My ideas')
            ->assertSeeHtml('aria-current="page"')
            ->assertSee('Campus shade study')->assertSee('Shared irrigation system')->assertSee('Supervisor')
            ->assertSee('/en/innovator/ideas/'.$shared->id)->assertSee('1/1')
            ->assertDontSee('Ideas by stage')->assertDontSee('Private project')->assertDontSee('Install the sensor');
        $this->get('/en/innovator/ideas?page=2')->assertOk()->assertSee('Earlier idea 1');
        $this->get('/en/innovator/ideas/'.$shared->id)->assertOk()->assertSee('Back to my ideas')
            ->assertSee('Install the sensor')->assertDontSee('Campus shade study');
        $this->get('/en/innovator/ideas/'.$owned->id)->assertOk()->assertSee('Campus shade study');
        $this->get('/en/innovator/ideas/'.$private->id)->assertNotFound();
    }

    protected function submit(array $overrides = [])
    {
        return $this->post(route('ideas.store'), $overrides + [
            'supervisor_ids' => 'INV-SUBMISSION-SUPERVISOR',
            'name' => 'Team Green Campus',
            'email' => 'green@example.com',
            'phone' => '01700000000',
            'title' => 'Campus waste sorting assistant',
            'category' => 'engineering',
            'document' => UploadedFile::fake()->create('idea.pdf', 80, 'application/pdf'),
        ]);
    }

    public function test_an_existing_researcher_account_can_submit_and_lead_an_idea(): void
    {
        $user = $this->signInForSubmission();
        $this->submit(['email' => 'someone-else@example.org'])->assertRedirect(route('ideas.thanks'));

        $idea = IdeaSubmission::sole();
        $this->assertSame($user->id, $idea->user_id);
        $this->assertSame($user->email, $idea->email);
        $this->assertTrue($idea->isLedBy($user));
        $this->assertSame(User::RESEARCHER, $user->fresh()->role);
        $this->assertCount(1, $idea->team()->wherePivot('team_role', 'supervisor')->get());
        Notification::assertNotSentTo($user, SetInnovatorPassword::class);
        $this->get(route('ideas.thanks'))->assertRedirect(route('innovator.ideas.team.show', $idea));
        $this->get(route('innovator.ideas.index'))->assertOk()->assertSee('Campus waste sorting assistant');
    }

    public function test_a_guest_cannot_submit_using_an_existing_email(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATOR]);

        $this->submit(['email' => $user->email])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('idea_submissions', 0);
    }

    public function test_a_previously_issued_password_link_still_opens_the_dashboard(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATOR]);
        $token = Password::broker('innovators')->createToken($user);
        $idea = IdeaSubmission::create([
            'user_id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'title' => 'An earlier idea',
        ]);
        $mail = (new SetInnovatorPassword($token, $idea->title))->toMail($user);

        $this->get($mail->actionUrl)->assertOk();
        $this->post(route('innovator.password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'a-good-password',
            'password_confirmation' => 'a-good-password',
        ])->assertRedirect(route('innovator.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('innovator.ideas.index'))->assertOk()->assertSee($idea->title);
    }

    public function test_signing_in_takes_an_innovator_to_their_dashboard(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATOR, 'password' => 'secret-pass']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('innovator.dashboard', absolute: false));
    }

    public function test_retired_innovation_expert_portal_is_unavailable_and_existing_users_can_sign_in(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATION_EXPERT, 'password' => 'secret-pass']);
        $this->get('/en/login')->assertOk()->assertDontSee('/innovation/expert-registration');
        $this->post('/en/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect('/en');
        $this->get('/en/innovation/expert-dashboard')->assertNotFound();
        $this->get('/en/innovation/expert-dashboard/agreements')->assertNotFound();
    }

    public function test_workspace_profile_security_and_idea_messages(): void
    {
        $this->signInForSubmission();
        $this->submit()->assertRedirect(route('ideas.thanks'));
        $idea = IdeaSubmission::sole();
        $owner = $idea->user;
        $owner->update(['password' => 'current-password']);
        $this->actingAs($owner);

        $this->get(route('innovator.profile'))->assertOk();
        $this->patch(route('innovator.profile.update'), [
            'name' => 'Campus Innovator',
            'phone' => '01700000001',
            'extracurricular_activities' => 'Robotics club',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Robotics club', $owner->fresh()->researcherProfile->extracurricular_activities);

        $this->get(route('innovator.security'))->assertOk();
        $this->put(route('innovator.security.update'), [
            'current_password' => 'current-password',
            'password' => 'updated-password',
            'password_confirmation' => 'updated-password',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('updated-password', $owner->fresh()->password));

        $this->post(route('innovator.ideas.message', $idea), ['body' => 'I have an updated sketch.'])
            ->assertRedirect(route('innovator.ideas.show', $idea).'#messages');
        $this->actingAs(User::factory()->create());
        \Livewire\Livewire::test(\App\Filament\Resources\IdeaSubmissions\Pages\ViewIdeaSubmission::class, ['record' => $idea->getRouteKey()])
            ->callAction('reply', data: ['body' => 'Please share it with the Wing.']);
        $this->actingAs($owner)->get(route('innovator.ideas.show', $idea))
            ->assertOk()->assertSeeText('I have an updated sketch.')->assertSeeText('Please share it with the Wing.');

        $englishIdea = app('url')->inLocale('en', 'innovator.ideas.show', [$idea->id]);
        $banglaIdea = app('url')->inLocale('bn', 'innovator.ideas.show', [$idea->id]);
        $this->get($banglaIdea)->assertOk()->assertSeeText(__('innovator.workspace.messages', locale: 'bn'))
            ->assertSee($englishIdea)->assertSee('innovator-bottom-nav');
        $this->get($englishIdea)->assertOk()->assertSeeText('Messages from RICH')->assertSee($banglaIdea);

        $this->actingAs(User::factory()->create(['role' => User::INNOVATOR]));
        $this->get(route('innovator.ideas.show', $idea))->assertNotFound();
        $this->post(route('innovator.ideas.message', $idea), ['body' => 'Unrelated user'])->assertNotFound();
        $this->get(route('innovator.ideas.paper', [$idea, 'original']))->assertNotFound();
    }

    public function test_repeated_submissions_use_the_signed_in_account(): void
    {
        $user = $this->signInForSubmission();
        $this->submit()->assertRedirect(route('ideas.thanks'));
        $this->submit(['email' => 'another@example.com', 'title' => 'Second idea'])->assertRedirect(route('ideas.thanks'));

        $this->assertDatabaseCount('users', 2);
        $this->assertSame(2, $user->ideaSubmissions()->where('email', $user->email)->count());
        Notification::assertNotSentTo($user, SetInnovatorPassword::class);
    }

    public function test_only_innovators_reach_the_dashboard(): void
    {
        $this->get(route('innovator.dashboard'))->assertRedirect(route('login'));

        $researcher = User::factory()->create(['role' => User::RESEARCHER]);
        $this->actingAs($researcher)->get(route('innovator.dashboard'))
            ->assertRedirect(route('researcher.dashboard', absolute: false));
    }

    public function test_a_category_is_required(): void
    {
        $this->signInForSubmission();
        $this->submit(['category' => ''])->assertSessionHasErrors('category');
        $this->assertSame(0, IdeaSubmission::count());
    }
    private function signInForSubmission(): User
    {
        $supervisor = User::factory()->create(['role' => User::INNOVATOR]);
        $supervisor->innovatorMembership()->create([
            'member_code' => 'INV-SUBMISSION-SUPERVISOR', 'member_type' => 'lecturer',
            'affiliation' => 'ugv', 'team_role' => 'supervisor',
        ]);
        $user = User::factory()->create(['role' => User::RESEARCHER]);
        $this->actingAs($user);

        return $user;
    }

}

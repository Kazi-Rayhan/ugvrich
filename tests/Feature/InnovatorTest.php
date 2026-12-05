<?php

namespace Tests\Feature;

use App\Filament\Resources\InnovatorRegistrationPolicies\Pages\ListInnovatorRegistrationPolicies;
use App\Models\IdeaSubmission;
use App\Models\InnovatorRegistrationPolicy;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SetInnovatorPassword;
use Database\Seeders\RichContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Submitting an idea makes an innovator account, and the dashboard follows it. */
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

    public function test_team_leaders_must_review_and_sign_current_policies_before_access(): void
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

        $this->get(route('innovator.ideas.index'))->assertRedirect(route('innovator.policies.show'));
        $this->get('/innovator/policies')->assertOk()->assertSee('যোগ দেওয়ার আগে পড়ুন।');
        $page = $this->get('/en/innovator/policies')->assertOk()
            ->assertSee('Read before joining.')->assertSee('data-signature-panel', false)
            ->assertSee('id="innovator-sidebar"', false)
            ->assertSee('data-confirm-all', false)
            ->assertSeeText('You’re signed in.')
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
        $this->get('/en/submit-idea')->assertRedirect('/en/innovator/policies');
        $this->post('/en/submit-idea', ['wizard' => '1'])->assertRedirect('/en/innovator/policies');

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
        $this->actingAs($supervisor)->get('/en/innovator/dashboard')->assertRedirect('/en/innovator/policies');
    }

    public function test_logout_from_english_portal_redirects_to_site_root(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATOR]);

        $this->actingAs($user)->post('/en/innovator/logout')->assertRedirect('/');
        $this->assertGuest();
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
            'name' => 'Team Green Campus',
            'email' => 'green@example.com',
            'phone' => '01700000000',
            'title' => 'Campus waste sorting assistant',
            'category' => 'engineering',
            'document' => UploadedFile::fake()->create('idea.pdf', 80, 'application/pdf'),
        ]);
    }

    public function test_a_new_email_becomes_an_innovator_and_is_sent_a_password_link(): void
    {
        $this->submit()->assertRedirect(route('ideas.thanks'));

        $user = User::where('email', 'green@example.com')->sole();

        $this->assertTrue($user->isInnovator());
        $this->assertSame('engineering', IdeaSubmission::sole()->category);
        $this->assertSame($user->id, IdeaSubmission::sole()->user_id);
        Notification::assertSentTo($user, SetInnovatorPassword::class);

        // Signed in by the submission itself, and the thank-you page opens the dashboard.
        $this->assertAuthenticatedAs($user);
        $this->get(route('ideas.thanks'))->assertOk()->assertSee(route('innovator.dashboard'), false);
    }

    public function test_knowing_an_existing_innovators_email_does_not_sign_you_in(): void
    {
        $this->submit();
        auth()->logout();

        $this->submit(['title' => 'Somebody else using the same email'])->assertRedirect(route('ideas.thanks'));

        $this->assertGuest();
    }

    public function test_the_link_sets_the_password_and_opens_the_dashboard(): void
    {
        $this->submit();
        $user = User::where('email', 'green@example.com')->sole();

        $mail = Notification::sent($user, SetInnovatorPassword::class)->sole()->toMail($user);
        $this->assertContains(__('innovator.mail.login_email', ['email' => $user->email]), $mail->introLines);
        $this->assertContains(__('innovator.mail.sign_in', ['url' => route('login')]), $mail->outroLines);
        $token = basename(parse_url($mail->actionUrl, PHP_URL_PATH));

        auth()->logout();
        $this->get($mail->actionUrl)->assertOk();

        $this->post(route('innovator.password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'a-good-password',
            'password_confirmation' => 'a-good-password',
        ])->assertRedirect(route('innovator.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('innovator.ideas.index'))->assertOk()->assertSee('Campus waste sorting assistant');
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

    public function test_a_second_idea_from_the_same_email_joins_the_same_account(): void
    {
        $this->submit();
        $this->submit(['title' => 'Second idea', 'category' => 'business']);

        $this->assertSame(1, User::where('email', 'green@example.com')->count());
        $this->assertSame(2, User::where('email', 'green@example.com')->sole()->ideaSubmissions()->count());
        Notification::assertSentTimes(SetInnovatorPassword::class, 1);
    }

    public function test_the_same_email_in_other_capitals_or_with_spaces_is_still_one_account(): void
    {
        $this->submit();
        $this->submit(['email' => '  Green@EXAMPLE.com ', 'title' => 'Second idea']);
        $this->submit(['email' => 'GREEN@example.COM', 'title' => 'Third idea']);

        $this->assertSame(1, User::count());
        $this->assertSame('green@example.com', User::sole()->email);
        $this->assertSame(3, User::sole()->ideaSubmissions()->count());
        Notification::assertSentTimes(SetInnovatorPassword::class, 1);
    }

    public function test_an_account_made_by_a_racing_submit_is_reused_not_duplicated(): void
    {
        // The account appears between the lookup and the insert (a double
        // click): the second insert must fall back to it, not fail.
        User::creating(function (User $user) {
            if ($user->email === 'green@example.com' && ! User::where('email', 'green@example.com')->exists()) {
                User::withoutEvents(fn () => User::forceCreate([
                    'name' => 'Team Green Campus', 'email' => 'green@example.com',
                    'password' => 'x', 'role' => User::INNOVATOR,
                ]));
            }
        });

        $this->submit()->assertRedirect(route('ideas.thanks'));

        $this->assertSame(1, User::where('email', 'green@example.com')->count());
        $this->assertSame(User::sole()->id, IdeaSubmission::sole()->user_id);
    }

    public function test_a_staff_or_researcher_email_is_never_turned_into_an_innovator(): void
    {
        $researcher = User::factory()->create(['role' => User::RESEARCHER, 'email' => 'res@example.com']);

        $this->submit(['email' => 'res@example.com'])->assertRedirect(route('ideas.thanks'));

        $this->assertSame(User::RESEARCHER, $researcher->fresh()->role);
        $this->assertNull(IdeaSubmission::sole()->user_id);
        Notification::assertNothingSent();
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
        $this->submit(['category' => ''])->assertSessionHasErrors('category');
        $this->assertSame(0, IdeaSubmission::count());
    }
}

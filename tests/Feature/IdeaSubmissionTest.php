<?php

namespace Tests\Feature;

use App\Models\IdeaSubmission;
use App\Models\InnovationArea;
use App\Models\User;
use App\Notifications\IdeaApproved;
use App\Notifications\ResetAccountPassword;
use App\Filament\Pages\IdeaBoard;
use App\Filament\Resources\IdeaSubmissions\Pages\ListIdeaSubmissions;
use App\Filament\Resources\IdeaSubmissions\Pages\EditIdeaSubmission;
use Livewire\Livewire;
use Database\Seeders\RichContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Startup & Incubation: the journey page and the idea form behind it. */
class IdeaSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RichContentSeeder::class);
    }

    public function test_startup_page_lists_every_stage(): void
    {
        $response = $this->get(route('startup'))->assertOk();

        $response->assertSee('From Idea to', false);

        foreach (config('rich.startup_stages') as $label) {
            $response->assertSee($label, false);
        }
    }

    public function test_admin_list_only_offers_view_edit_and_delete_for_each_idea(): void
    {
        $this->actingAs(User::factory()->create());
        $idea = IdeaSubmission::create([
            'name' => 'Test team', 'email' => 'team@example.com',
            'phone' => '01700000000', 'title' => 'Test idea',
            'role' => 'student', 'stage' => 'idea', 'status' => 'new',
        ]);

        Livewire::test(ListIdeaSubmissions::class)
            ->assertTableActionVisible('view', $idea)
            ->assertTableActionVisible('edit', $idea)
            ->assertTableActionVisible('delete', $idea)
            ->assertTableActionDoesNotExist('primarySelect', record: $idea)
            ->assertTableActionDoesNotExist('approve', record: $idea)
            ->assertTableActionDoesNotExist('finalSelect', record: $idea);
    }

    public function test_approval_requests_a_timeline_from_the_entire_team(): void
    {
        $owner = User::factory()->create(['role' => User::INNOVATOR]);
        $member = User::factory()->create(['role' => User::INNOVATOR]);
        $supervisor = User::factory()->create(['role' => User::INNOVATOR]);
        $outsider = User::factory()->create(['role' => User::INNOVATOR]);
        $idea = IdeaSubmission::create([
            'user_id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email,
            'title' => 'Water monitoring', 'details' => ['items' => [['name' => 'Meter', 'quantity' => 1, 'price' => '500']]],
        ]);
        $idea->team()->attach([
            $member->id => ['team_role' => 'member'],
            $supervisor->id => ['team_role' => 'supervisor'],
        ]);
        $dashboard = '/en/innovator/ideas/'.$idea->id;
        $timeline = $dashboard.'/timeline';
        $saveTimeline = fn (array $phases) => $this->put($timeline, [
            'phases' => $phases, 'timeline_version' => $idea->fresh()->timelineVersion(),
        ]);
        $phases = [
            [
                'title' => 'Build the sensor', 'start_date' => '2026-12-10', 'end_date' => '2026-12-18',
                'milestone' => 'Working prototype', 'amount' => '1250.50', 'amount_description' => 'Sensor and enclosure',
            ],
            ['title' => 'Test in the field', 'start_date' => '2026-12-19', 'end_date' => '2026-12-22'],
        ];
        $this->actingAs($owner)->put($timeline, ['phases' => $phases])->assertForbidden();
        $admin = User::factory()->create();
        $this->actingAs($admin);
        Livewire::test(EditIdeaSubmission::class, ['record' => $idea->id])
            ->fillForm(['status' => 'primary_selected'])->call('save')->assertHasNoFormErrors();
        Livewire::test(EditIdeaSubmission::class, ['record' => $idea->id])
            ->call('save')->assertHasNoFormErrors();

        foreach ([$owner, $member, $supervisor] as $recipient) {
            $this->assertSame(1, $recipient->notifications()->where('type', IdeaApproved::class)->count());
            $this->actingAs($recipient)->get($dashboard)->assertOk()
                ->assertSee('Plan the project phases for RICH to verify.')
                ->assertSee('Create timeline')
                ->assertSee($dashboard.'#project-timeline');
        }
        $signedUrl = route('admin.ideas.agreement.signed', $idea);
        $this->actingAs($admin)->post($signedUrl, ['signed' => '1'])->assertForbidden();
        Livewire::test(IdeaBoard::class)->assertSee('Waiting for project phases');
        $this->actingAs($outsider)->get($dashboard)->assertNotFound();
        $this->put($timeline, ['phases' => $phases])->assertNotFound();
        $this->actingAs($owner)->get($dashboard)->assertSee('Create timeline')
            ->assertSeeHtml('class="innovator-phase-editor"  open');
        $invalid = $phases;
        $invalid[1]['end_date'] = '2026-12-18';
        $invalid[1]['amount'] = '10.999';
        $saveTimeline($invalid)->assertRedirect($dashboard.'#project-timeline')
            ->assertSessionHasErrorsIn('timeline', ['phases.1.end_date', 'phases.1.amount'])
            ->assertSessionHasInput('phases.1.title', 'Test in the field');
        $this->get($dashboard)->assertOk();
        $staleVersion = $idea->fresh()->timelineVersion();
        $this->actingAs($member);
        $saveTimeline($phases)->assertRedirect($dashboard.'#project-timeline')
            ->assertSessionHasNoErrors();

        $this->assertSame($phases, $idea->fresh()->timelinePhases());
        $this->actingAs($owner)->put($timeline, ['phases' => [$phases[0]], 'timeline_version' => $staleVersion])
            ->assertSessionHas('timeline_conflict', true);
        $this->assertSame($phases, $idea->fresh()->timelinePhases());
        $this->assertSame(50000, $idea->fresh()->requestedAmountInPaisa());
        $this->post($timeline.'/0/complete', ['version' => $idea->fresh()->currentPhaseVersion()])->assertForbidden();
        $updated = $phases;
        $updated[1]['title'] = 'Field validation';
        $this->actingAs($supervisor);
        $saveTimeline($updated)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.ideas.timeline.verify', $idea), [
            'version' => $idea->fresh()->timelineVersion(), 'from_board' => '1',
        ])->assertRedirect(IdeaBoard::getUrl());
        $this->post($signedUrl, ['signed' => '1'])->assertRedirect(IdeaBoard::getUrl());
        $this->post($signedUrl, ['signed' => '1'])->assertRedirect(IdeaBoard::getUrl());
        foreach ([$owner, $member, $supervisor] as $recipient) {
            $this->assertSame(2, $recipient->notifications()->where('type', IdeaApproved::class)->count());
            $this->actingAs($recipient)->get('/en/innovator/notifications')->assertOk()
                ->assertSee('Open phase planner')->assertSee('View project timeline');
        }
        $this->actingAs($owner)->get($dashboard)->assertSeeHtml('aria-label="3 unread notifications"');
        $this->post('/en/innovator/notifications/read')->assertRedirect('/en/innovator/notifications');
        $this->get($dashboard)->assertDontSee('Latest team update')->assertSeeHtml('aria-label="Notifications"');
        $this->get('/en/innovator/notifications')->assertSee('Open phase planner')->assertDontSee('Mark all as read');
        $this->assertSame(3, $member->unreadNotifications()->count());
        $this->assertSame(0, $outsider->notifications()->count());
        $version = $idea->fresh()->currentPhaseVersion();
        $this->post($timeline.'/1/complete', ['version' => $version])->assertRedirect($dashboard.'#project-timeline');
        $this->assertSame(0, $idea->fresh()->completedPhaseCount());
        $this->post($timeline.'/0/complete', ['version' => $version])->assertRedirect($dashboard.'#project-timeline');
        $this->post($timeline.'/0/complete', ['version' => $version])->assertRedirect($dashboard.'#project-timeline');
        $this->assertSame(1, $idea->fresh()->completedPhaseCount());
        $updated = $phases;
        $this->put($timeline, ['phases' => $updated, 'timeline_version' => $idea->fresh()->timelineVersion()])->assertForbidden();
        $this->assertSame('Field validation', $idea->fresh()->currentPhase()['title']);
        $this->actingAs($member)->get($dashboard)->assertSee('Working prototype')->assertDontSee('Edit timeline')
            ->assertSee('1,250.50')->assertSee('Sensor and enclosure');
        $this->post($timeline.'/1/complete', ['version' => $idea->fresh()->currentPhaseVersion()])->assertNotFound();
        $this->actingAs($admin)->get('/admin/idea-submissions/'.$idea->id)->assertOk()->assertSee('Working prototype')
            ->assertSee('1,250.50')->assertSee('Sensor and enclosure');
        Livewire::test(IdeaBoard::class)->assertSee('Field validation')->assertSee('1 of 2 complete');
    }

    public function test_editing_cannot_skip_primary_selection(): void
    {
        $this->actingAs(User::factory()->create());
        $idea = IdeaSubmission::create([
            'name' => 'Test team', 'email' => 'team@example.com',
            'phone' => '01700000000', 'title' => 'Test idea',
            'role' => 'student', 'stage' => 'idea', 'status' => 'new',
        ]);

        Livewire::test(EditIdeaSubmission::class, ['record' => $idea->getRouteKey()])
            ->fillForm(['status' => 'final_selected'])
            ->call('save')
            ->assertHasFormErrors(['status']);

        $this->assertSame('new', $idea->fresh()->status);
    }

    public function test_admin_can_edit_submission_details_and_replace_the_attached_file(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());
        $innovator = User::factory()->create(['role' => User::INNOVATOR]);
        $idea = IdeaSubmission::create([
            'name' => 'Original team', 'email' => 'original@example.com', 'title' => 'Original title',
            'role' => 'student', 'department' => 'Former', 'stage' => 'idea', 'status' => 'new',
        ]);

        $changes = [
            'name' => 'Updated team', 'email' => 'updated@example.com', 'phone' => '+8801700000000',
            'role' => 'faculty', 'department' => 'CSE', 'programme' => 'Faculty',
            'title' => 'Updated title', 'category' => 'engineering', 'user_id' => $innovator->id,
            'problem' => 'Updated problem', 'solution' => 'Updated solution', 'beneficiaries' => 'Students',
            'resources_needed' => 'Lab access', 'team_size' => '4', 'stage' => 'evaluation',
            'status' => 'in_review', 'admin_notes' => 'Edited by admin',
        ];
        Livewire::test(EditIdeaSubmission::class, ['record' => $idea->id])
            ->assertFormSet(['department' => 'Former'])
            ->fillForm($changes)
            ->set('data.document', [UploadedFile::fake()->create('proposal.pdf', 32, 'application/pdf')])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('idea_submissions', ['id' => $idea->id] + $changes);
        Storage::disk('public')->assertExists($idea->refresh()->document);
    }

    public function test_idea_form_renders(): void
    {
        $this->signInForSubmission()
            ->withSession(['pending_idea_supervisors.'.auth()->id() => 'INV-SUPERVISOR'])
            ->get('/en/innovator/ideas/create')->assertOk()
            ->assertSeeTextInOrder(['About you', 'Your idea', 'Money needed', 'Check & send'])
            ->assertSee('name="phone"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('name="name"', false);
        $this->get('/innovator/ideas/create')->assertOk()->assertSeeText('প্রয়োজনীয় বাজেট');
    }

    public function test_admin_can_create_a_proposal_for_an_innovator_and_assign_the_team(): void
    {
        $admin = User::factory()->create();
        [$leader, $supervisor, $member] = User::factory()->count(3)->create(['role' => User::INNOVATOR])->all();
        foreach ([[$leader, 'LEADER', 'member'], [$supervisor, 'SUPERVISOR', 'supervisor'], [$member, 'MEMBER', 'member']] as [$user, $code, $role]) {
            $user->innovatorMembership()->create([
                'member_code' => 'INV-'.$code,
                'member_type' => $role === 'supervisor' ? 'lecturer' : 'student',
                'affiliation' => 'ugv',
                'team_role' => $role,
            ]);
        }

        $teamUrl = route('filament.admin.resources.idea-submissions.create.team');
        $proposalUrl = route('filament.admin.resources.idea-submissions.create.proposal');
        $this->actingAs($leader)->get($teamUrl)->assertForbidden();
        $this->post(route('filament.admin.resources.idea-submissions.create.store'))->assertForbidden();

        $this->actingAs($admin)->get(route('filament.admin.resources.idea-submissions.index'))
            ->assertOk()->assertSee('Create Idea Submission');
        $this->get($proposalUrl)->assertRedirect($teamUrl);
        $this->get($teamUrl)->assertOk()->assertSee('fi-sidebar', false)->assertSee('Team leader membership ID');
        $this->from($teamUrl)->post(route('filament.admin.resources.idea-submissions.create.team.store'), ['leader_code' => 'INV-LEADER'])
            ->assertSessionHasErrors('supervisor_ids');
        $this->post(route('filament.admin.resources.idea-submissions.create.team.store'), [
            'leader_code' => 'INV-LEADER',
            'supervisor_ids' => 'INV-SUPERVISOR',
            'team_member_ids' => 'INV-MEMBER',
        ])->assertRedirect($proposalUrl);

        $form = $this->get($proposalUrl)->assertOk()->assertSee('fi-sidebar', false)->assertSeeText($leader->name);
        $token = session('admin_idea_submission_team.'.$admin->id.'.token');
        $form->assertSee('name="team_token" value="'.$token.'"', false);
        $response = $this->from($proposalUrl)->post(route('filament.admin.resources.idea-submissions.create.store'), [
            'team_token' => $token,
            'phone' => '01700000000',
            'title' => 'Admin-entered proposal',
            'area' => 'other',
            'problem' => 'Campus waste is hard to sort.',
            'solution' => 'A labeled sorting station.',
            'own_idea' => '1',
            'contact' => '1',
            'profit_share' => '1',
        ])->assertSessionHasNoErrors();

        $idea = IdeaSubmission::sole();
        $response->assertRedirect(route('filament.admin.resources.idea-submissions.view', $idea));
        $this->assertSame($leader->id, $idea->user_id);
        $this->assertSame($leader->id, $idea->team_leader_id);
        $this->assertSame($leader->email, $idea->email);
        $this->assertEquals([
            $supervisor->id => 'supervisor',
            $member->id => 'member',
        ], $idea->team->mapWithKeys(fn (User $user) => [$user->id => $user->pivot->team_role])->all());
    }

    public function test_admin_can_create_all_team_account_roles_and_keep_the_previous_assignments(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $teamUrl = route('filament.admin.resources.idea-submissions.create.team');
        $accountUrl = route('filament.admin.resources.idea-submissions.create.account');
        $this->actingAs(User::factory()->create(['role' => User::INNOVATOR]))->post($accountUrl)->assertForbidden();
        $this->actingAs($admin);

        $roster = [];
        foreach (['leader' => 'leader_code', 'supervisor' => 'supervisor_ids', 'member' => 'team_member_ids'] as $role => $field) {
            $email = $role.'@example.com';
            $account = $roster + [
                'account_role' => $role,
                'account_name' => ucfirst($role),
                'account_email' => $email,
                'account_phone' => '01700000000',
                'account_member_type' => match ($role) {
                    'supervisor' => 'lecturer',
                    'member' => 'partner',
                    default => 'student',
                },
                'account_affiliation' => 'ugv',
                'account_student_id' => '20260101',
                'account_designation' => 'Lecturer',
            ];
            if ($role === 'member') {
                unset($account['account_phone']);
                $this->from($teamUrl)->post($accountUrl, $account)->assertSessionHasErrors('account_organization');
                $account['account_organization'] = 'Campus Sustainability Foundation';
            }
            $this->from($teamUrl)->post($accountUrl, $account)->assertSessionHasNoErrors()->assertRedirect($teamUrl);

            $user = User::whereEmail($email)->firstOrFail();
            $membership = $user->innovatorMembership;
            $this->assertSame($role, $membership->team_role);
            $this->assertSame($role === 'supervisor', $user->canSuperviseInnovatorIdea());
            $this->assertSame($account['account_phone'] ?? null, $user->registrationProfile()['phone']);
            $this->assertSame($account['account_organization'] ?? null, $user->registrationProfile()['organization']);
            $roster[$field] = $membership->member_code;
            $this->assertSame($roster, session()->getOldInput());
            Notification::assertSentTo($user, ResetAccountPassword::class);
            $this->assertAuthenticatedAs($admin);
        }

        $this->post(route('filament.admin.resources.idea-submissions.create.team.store'), $roster)
            ->assertRedirect(route('filament.admin.resources.idea-submissions.create.proposal'));
    }

    public function test_an_idea_is_stored_with_its_attachment(): void
    {
        Storage::fake('public');

        // Step one registers (name or team, email, phone, title); step two is the file.
        $this->signInForSubmission()->post(route('ideas.store'), [
            'supervisor_ids' => 'INV-SUPERVISOR',
            'name' => 'Team Green Campus',
            'email' => 'rafiq@example.com',
            'phone' => '01700000000',
            'title' => 'Campus waste sorting assistant',
            'category' => 'engineering',
            'document' => UploadedFile::fake()->create('sketch.pdf', 80, 'application/pdf'),
        ])->assertRedirect(route('ideas.thanks'));

        $idea = IdeaSubmission::sole();

        $this->assertSame('Campus waste sorting assistant', $idea->title);
        $this->assertSame('student', $idea->role);
        $this->assertSame('idea', $idea->stage);
        $this->assertSame('new', $idea->status);
        Storage::disk('public')->assertExists($idea->document);
    }

    public function test_the_wizard_persists_proposal_details_and_protects_attachments(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => User::INNOVATOR]);
        $user->researcherProfile()->create([
            'phone' => '01800000000', 'member_type' => 'faculty', 'department' => 'CSE',
            'designation' => 'Senior Lecturer',
        ]);
        $this->actingAs($user);
        $supervisor = User::factory()->create(['role' => User::INNOVATOR]);
        $supervisor->innovatorMembership()->create([
            'member_code' => 'INV-SUPERVISOR', 'member_type' => 'lecturer',
            'affiliation' => 'ugv', 'team_role' => 'supervisor',
        ]);
        $this->post(route('innovator.ideas.supervisors.store'), ['supervisor_ids' => 'INV-SUPERVISOR'])
            ->assertRedirect(route('innovator.ideas.create'));
        $area = InnovationArea::create(['name' => 'Clean Mobility', 'slug' => 'clean-mobility', 'is_active' => true]);
        $form = $this->get(route('ideas.create'))->assertOk()->assertSeeText($area->name);
        foreach (['name', 'email', 'phone', 'role', 'department', 'designation'] as $field) {
            $form->assertDontSee('name="'.$field.'"', false);
        }

        $submission = [
            'wizard' => '1',
            'name' => 'Test team',
            'email' => 'team@example.com',
            'phone' => '01700000000',
            'role' => 'student',
            'student_id' => 'OLD-STUDENT-ID',
            'designation' => 'Different designation',
            'title' => 'Solar prototype',
            'area' => $area->slug,
            'problem' => 'Charging is expensive.',
            'solution' => 'Use a solar panel.',
            'members' => [['name' => 'Test member', 'identifier' => 'CSE-123']],
            'expected_amount' => '13001.50',
            'help' => ['Money'],
            'own_idea' => '1',
            'contact' => '1',
            'profit_share' => '1',
            'attachments' => [UploadedFile::fake()->create('sketch.pdf', 80, 'application/pdf')],
            'signed_letter' => UploadedFile::fake()->create('signed-proposal.pdf', 80, 'application/pdf'),
            'letter_text' => 'Draft text replaced by the signed letter.',
        ];
        $this->post(route('ideas.store'), $submission)->assertRedirect(route('ideas.thanks'));

        $idea = IdeaSubmission::sole();
        $this->assertSame($user->id, $idea->user_id);
        $this->assertSame($user->name, $idea->name);
        $this->assertSame('01800000000', $idea->phone);
        $this->assertSame('CSE', $idea->department);
        $this->assertTrue($idea->user->isInnovator());
        $this->get(route('ideas.thanks'))->assertRedirect(route('innovator.ideas.team.show', $idea));
        $this->get(route('innovator.ideas.index'))->assertOk()->assertSeeText($idea->title);
        $this->assertSame('Clean Mobility', $idea->details['area_name']);
        $this->assertSame('staff', $idea->role);
        $this->assertSame('Senior Lecturer', $idea->details['designation']);
        $this->assertArrayNotHasKey('student_id', $idea->details);
        $this->assertArrayNotHasKey('members', $idea->details);
        $this->assertArrayNotHasKey('items', $idea->details);
        $this->assertSame(1300150, $idea->requestedAmountInPaisa());
        Storage::disk('local')->assertExists($idea->details['attachments'][0]['path']);
        Storage::disk('local')->assertExists($idea->details['signed_letter']['path']);
        $this->assertArrayNotHasKey('letter_text', $idea->details);

        $url = route('admin.ideas.attachment', [$idea, 0]);
        $letterUrl = route('admin.ideas.attachment', [$idea, 'letter']);
        $this->get($url)->assertForbidden();
        $this->get($letterUrl)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertDownload('sketch.pdf');
        $this->get($letterUrl)->assertDownload('signed-proposal.pdf');

        auth()->logout();
        $this->post(route('ideas.store'), $submission)->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame(1, IdeaSubmission::count());
    }

    public function test_signing_in_from_the_idea_form_returns_to_it(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATOR]);

        $this->get('/submit-idea')->assertRedirect('/login');
        $this->get('/en/submit-idea')->assertRedirect('/en/login');
        $this->get('/en/login')->assertOk();
        $this->post('/en/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/en/submit-idea');
        $this->assertAuthenticatedAs($user);
        $this->get('/en/submit-idea')->assertRedirect('/en/innovator/ideas/assign-supervisor');
    }

    public function test_an_idea_needs_the_registration_details_and_a_file(): void
    {
        $this->signInForSubmission()->post(route('ideas.store'), [
            'supervisor_ids' => 'INV-SUPERVISOR',
            'name' => '',
            'email' => 'not-an-email',
            'title' => '',
        ])->assertSessionHasErrors(['name', 'phone', 'title', 'document']);

        $this->assertSame(0, IdeaSubmission::count());
    }

    public function test_honeypot_submissions_are_rejected(): void
    {
        $this->signInForSubmission()->post(route('ideas.store'), [
            'supervisor_ids' => 'INV-SUPERVISOR',
            'name' => 'Spam Bot',
            'email' => 'spam@example.com',
            'phone' => '01700000000',
            'title' => 'Buy cheap things',
            'document' => UploadedFile::fake()->create('spam.pdf', 10, 'application/pdf'),
            'website' => 'http://spam.example',
        ])->assertSessionHasErrors('website');

        $this->assertSame(0, IdeaSubmission::count());
    }

    public function test_thank_you_page_is_not_reachable_directly(): void
    {
        $this->get(route('ideas.thanks'))->assertRedirect(route('startup'));
    }
    private function signInForSubmission(): static
    {
        $supervisor = User::factory()->create(['role' => User::INNOVATOR]);
        $supervisor->innovatorMembership()->create([
            'member_code' => 'INV-SUPERVISOR', 'member_type' => 'lecturer',
            'affiliation' => 'ugv', 'team_role' => 'supervisor',
        ]);

        return $this->actingAs(User::factory()->create(['role' => User::RESEARCHER]));
    }

}

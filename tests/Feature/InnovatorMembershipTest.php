<?php

namespace Tests\Feature;

use App\Models\IdeaSubmission;
use App\Models\User;
use App\Notifications\InnovatorIdeaAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

class InnovatorMembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_and_supervisors_can_join_a_leaders_idea_by_id(): void
    {
        config(['mail.default' => 'array']);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->get('/en')->assertOk()->assertDontSee('/en/innovator/register');
        $this->get('/en/innovator/register')->assertOk()->assertSeeText('Register as an Innovator Member');

        $leader = $this->register('leader', 'student');
        $member = $this->register('member', 'student');
        $supervisor = $this->register('supervisor', 'lecturer');
        $secondSupervisor = User::factory()->create(['role' => User::INNOVATOR]);
        $secondSupervisor->innovatorMembership()->create([
            'member_code' => 'INV-SECOND-SUPERVISOR', 'member_type' => 'lecturer',
            'affiliation' => 'ugv', 'team_role' => 'member', 'can_supervise' => true,
        ]);
        $other = User::factory()->create(['role' => User::INNOVATOR]);
        $this->assertNotSame($member->innovatorMembership->member_code, $supervisor->innovatorMembership->member_code);
        $this->assertSame('S-101', $member->innovatorMembership->student_id);
        $this->assertSame('Senior Lecturer', $supervisor->innovatorMembership->designation);

        $this->actingAs($member)->get(route('innovator.dashboard'))->assertOk()
            ->assertSee($member->innovatorMembership->member_code)
            ->assertSee('class="innovator-overview-submit"', false);
        $this->get(route('ideas.create'))->assertRedirect(route('innovator.ideas.supervisors'));
        $this->get('/en/innovator/ideas/create')->assertRedirect('/en/innovator/ideas/assign-supervisor');
        $this->post(route('ideas.store'), [])->assertRedirect(route('innovator.ideas.supervisors'));

        $this->actingAs($leader);
        $this->get('/en/innovator/ideas/create')->assertRedirect('/en/innovator/ideas/assign-supervisor');
        $this->get('/en/innovator/ideas/assign-supervisor')->assertOk()
            ->assertSee('name="supervisor_ids"', false)->assertSeeText('Scan supervisor ID')
            ->assertSee('name="team_member_ids"', false)->assertSeeText('Scan team member ID')
            ->assertSeeText('Supervisor ID (required)')->assertSeeText('Team Member IDs (optional)');
        $submission = [
            'wizard' => '1', 'name' => $leader->name, 'email' => $leader->email, 'phone' => '01700000000',
            'title' => 'Solar team idea', 'area' => 'other', 'problem' => 'High electricity costs.', 'solution' => 'Use solar panels.',
            'own_idea' => '1', 'contact' => '1', 'profit_share' => '1',
            'role' => 'student', 'student_id' => 'S-101', 'designation' => 'Old designation',
        ];
        $this->post(route('ideas.store'), $submission)
            ->assertRedirect(route('innovator.ideas.supervisors'))
            ->assertSessionHasErrors('supervisor_ids');
        $this->post('/en/submit-idea')
            ->assertRedirect('/en/innovator/ideas/assign-supervisor')
            ->assertSessionHasErrors('supervisor_ids');
        $this->post('/en/innovator/ideas/assign-supervisor', [
            'supervisor_ids' => $member->innovatorMembership->member_code,
        ])->assertRedirect('/en/innovator/ideas/assign-supervisor')
            ->assertSessionHasErrors('supervisor_ids');
        $this->assertDatabaseCount('idea_submissions', 0);
        $this->post('/en/innovator/ideas/assign-supervisor', [
            'team_member_ids' => $member->innovatorMembership->member_code,
        ])->assertRedirect('/en/innovator/ideas/assign-supervisor')->assertSessionHasErrors('supervisor_ids');
        $this->post('/en/innovator/ideas/assign-supervisor', [
            'supervisor_ids' => $supervisor->innovatorMembership->member_code.', INV-SECOND-SUPERVISOR',
        ])->assertSessionHasErrors('supervisor_ids');
        $this->post('/en/innovator/ideas/assign-supervisor', [
            'supervisor_ids' => $supervisor->innovatorMembership->member_code,
            'team_member_ids' => $member->innovatorMembership->member_code,
        ])->assertRedirect('/en/innovator/ideas/create');
        $this->get('/en/innovator/ideas/create')->assertOk()
            ->assertDontSee('name="supervisor_ids"', false)->assertSeeText('Change team');
        $this->post(route('ideas.store'), $submission)->assertRedirect(route('ideas.thanks'));
        $idea = IdeaSubmission::sole();
        $this->assertSame('S-101', $idea->details['student_id']);
        $this->assertArrayNotHasKey('designation', $idea->details);
        $teamUrl = route('innovator.ideas.team.show', $idea);
        $this->get(route('ideas.thanks'))->assertRedirect($teamUrl);
        $this->get('/en/innovator/ideas/create')->assertRedirect('/en/innovator/ideas/assign-supervisor');
        $this->assertSame('supervisor', $idea->team()->findOrFail($supervisor->id)->pivot->team_role);
        $this->assertSame('member', $idea->team()->findOrFail($member->id)->pivot->team_role);
        $this->get($teamUrl)->assertOk()
            ->assertSee('name="team_member_ids"', false)->assertDontSee('name="supervisor_ids"', false)
            ->assertSeeText('Scan team member ID')->assertSeeText('Transfer leadership')
            ->assertDontSee('data:image/svg+xml;base64,', false);
        $this->post(route('innovator.ideas.team', $idea), [
            'team_member_ids' => strtolower($member->innovatorMembership->member_code),
            'supervisor_ids' => $supervisor->innovatorMembership->member_code,
        ])->assertRedirect($teamUrl);
        $idea->refresh();
        $this->assertCount(2, $idea->team);
        $this->post(route('innovator.ideas.team', $idea), [
            'supervisor_ids' => 'INV-SECOND-SUPERVISOR',
        ])->assertSessionHasErrors('supervisor_ids');
        $idea->messages()->create(['body' => 'Private owner correspondence', 'from_team' => true]);

        foreach ([$member, $supervisor] as $teammate) {
            $this->assertSame(1, $teammate->notifications()->where('type', InnovatorIdeaAssigned::class)->count());
            $this->actingAs($teammate)->get(route('innovator.dashboard'))
                ->assertOk()->assertSeeText('Solar team idea')->assertSeeText('All notifications')
                ->assertSee($teammate->innovatorMembership->member_code)
                ->assertSee('data:image/svg+xml;base64,', false)
                ->assertDontSeeText('Scan team member ID')
                ->assertDontSeeText('Private owner correspondence');
            $this->post(route('innovator.ideas.team', $idea), [])->assertForbidden();
            $this->get($teamUrl)->assertForbidden();
        }
        $this->actingAs($other)->get(route('innovator.ideas.show', $idea))->assertNotFound();

        $this->actingAs($leader);
        $this->post(route('innovator.ideas.team', $idea), ['team_member_ids' => $member->innovatorMembership->member_code])
            ->assertRedirect();
        $this->assertSame(1, $member->notifications()->where('type', InnovatorIdeaAssigned::class)->count());
        $this->post(route('innovator.ideas.team', $idea), ['team_member_ids' => $supervisor->innovatorMembership->member_code])
            ->assertRedirect($teamUrl);
        $this->assertSame('supervisor', $idea->team()->findOrFail($supervisor->id)->pivot->team_role);

        $lateMember = User::factory()->create(['role' => User::INNOVATOR]);
        $lateMembership = $lateMember->innovatorMembership()->create([
            'member_code' => 'INV-'.\Illuminate\Support\Str::upper((string) \Illuminate\Support\Str::ulid()),
            'member_type' => 'student', 'affiliation' => 'external', 'team_role' => 'member', 'student_id' => 'S-202',
        ]);
        $this->post(route('innovator.ideas.team', $idea), ['team_member_ids' => $lateMembership->member_code])
            ->assertRedirect();
        $this->assertCount(3, $idea->fresh()->team);
        $this->actingAs($lateMember)->get(route('innovator.ideas.show', $idea))
            ->assertOk()->assertSeeText('Solar team idea')->assertSeeText('All notifications');

        $this->actingAs($supervisor)->get('/en/innovator/dashboard')->assertOk()
            ->assertSee('href="'.route('en.innovator.ideas.create').'" class="innovator-overview-submit"', false)
            ->assertSee('innovator-submit-art', false);
        $this->get('/en/innovator/ideas/create')->assertOk();
        $this->get('/en/innovator/ideas/assign-supervisor')->assertOk()
            ->assertDontSee('name="supervisor_ids"', false)
            ->assertSeeText('You will lead and supervise this idea.');
        $supervisorSubmission = array_replace($submission, [
            'name' => $supervisor->name, 'email' => $supervisor->email, 'title' => 'Independent supervisor idea',
        ]);
        $this->post('/en/innovator/ideas/assign-supervisor', [
            'team_member_ids' => $lateMembership->member_code,
        ])->assertRedirect('/en/innovator/ideas/create');
        $this->post('/en/submit-idea', $supervisorSubmission)->assertRedirect('/en/submit-idea/thank-you');
        $secondIdea = $supervisor->ideaSubmissions()->sole();
        $this->assertTrue($secondIdea->isLedBy($supervisor));
        $this->assertSame($supervisor->id, $secondIdea->team()->wherePivot('team_role', 'supervisor')->sole()->id);
        $this->get(route('innovator.ideas.team.show', $secondIdea))->assertSeeText('Team leader and supervisor');
        $this->post(route('innovator.ideas.team.leader', $secondIdea), ['leader_id' => $lateMember->id])->assertRedirect();
        $this->assertTrue($secondIdea->refresh()->isLedBy($lateMember));
        $this->assertSame($supervisor->id, $secondIdea->team()->wherePivot('team_role', 'supervisor')->sole()->id);

        $transferUrl = route('innovator.ideas.team.leader', $idea);
        $this->post($transferUrl, ['leader_id' => $member->id])->assertForbidden();
        $this->actingAs($leader);
        $this->post($transferUrl, ['leader_id' => $supervisor->id])->assertSessionHasErrors('leader_id');
        $this->post($transferUrl, ['leader_id' => $member->id])->assertRedirect(route('innovator.ideas.show', $idea));
        $this->assertTrue($idea->refresh()->isLedBy($member));
        $this->assertSame($leader->id, $idea->user_id);
        $this->assertSame('member', $idea->team()->findOrFail($leader->id)->pivot->team_role);
        $this->get($teamUrl)->assertForbidden();
        $this->post($transferUrl, ['leader_id' => $lateMember->id])->assertForbidden();
        $this->actingAs($member)->get($teamUrl)->assertOk()->assertSeeText('Transfer leadership');
        $this->post($transferUrl, ['leader_id' => $leader->id])->assertRedirect();
        $this->assertTrue($idea->refresh()->isLedBy($leader));
    }

    private function register(string $role, string $type): User
    {
        auth()->logout();
        $email = $role.'@example.com';
        $this->post('/en/innovator/register', [
            'name' => ucfirst($role), 'phone' => '01700000000', 'email' => $email,
            'password' => 'test-password', 'password_confirmation' => 'test-password',
            'team_role' => $role, 'member_type' => $type, 'affiliation' => $role === 'supervisor' ? 'external' : 'ugv',
            'student_id' => 'S-101', 'designation' => 'Senior Lecturer',
        ])->assertRedirect('/en/innovator/dashboard');
        $user = User::where('email', $email)->sole();
        $this->assertAuthenticatedAs($user);

        return $user;
    }
}

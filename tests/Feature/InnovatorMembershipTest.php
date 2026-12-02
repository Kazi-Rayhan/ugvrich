<?php

namespace Tests\Feature;

use App\Models\IdeaSubmission;
use App\Models\User;
use App\Notifications\InnovatorIdeaAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InnovatorMembershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_and_supervisors_can_join_a_leaders_idea_by_id(): void
    {
        config(['mail.default' => 'array']);
        $this->get('/en')->assertOk()->assertSee('/en/innovator/register');
        $this->get('/en/innovator/register')->assertOk()->assertSeeText('Register as an Innovator Member');

        $leader = $this->register('leader', 'student');
        $member = $this->register('member', 'student');
        $supervisor = $this->register('supervisor', 'lecturer');
        $other = User::factory()->create(['role' => User::INNOVATOR]);
        $this->assertNotSame($member->innovatorMembership->member_code, $supervisor->innovatorMembership->member_code);
        $this->assertSame('S-101', $member->innovatorMembership->student_id);
        $this->assertSame('Senior Lecturer', $supervisor->innovatorMembership->designation);

        $this->actingAs($member)->get(route('innovator.dashboard'))->assertOk()
            ->assertSee($member->innovatorMembership->member_code);
        $this->get(route('ideas.create'))->assertRedirect(route('innovator.dashboard'));
        $this->post(route('ideas.store'), [])->assertRedirect(route('innovator.dashboard'));

        $this->actingAs($leader);
        $this->get(route('ideas.create'))->assertOk()
            ->assertDontSee('name="team_member_ids"', false)->assertDontSeeText('Add member');
        $this->post(route('ideas.store'), [
            'wizard' => '1', 'name' => $leader->name, 'email' => $leader->email, 'phone' => '01700000000',
            'title' => 'Solar team idea', 'area' => 'other', 'problem' => 'High electricity costs.', 'solution' => 'Use solar panels.',
            'own_idea' => '1', 'contact' => '1', 'profit_share' => '1',
            'role' => 'student', 'student_id' => 'S-101', 'designation' => 'Old designation',
            'team_member_ids' => $member->innovatorMembership->member_code,
            'supervisor_ids' => $supervisor->innovatorMembership->member_code,
        ])->assertRedirect(route('ideas.thanks'));
        $idea = IdeaSubmission::sole();
        $this->assertSame('S-101', $idea->details['student_id']);
        $this->assertArrayNotHasKey('designation', $idea->details);
        $teamUrl = route('innovator.ideas.team.show', $idea);
        $this->get(route('ideas.thanks'))->assertRedirect($teamUrl);
        $this->assertCount(0, $idea->team);
        $this->get($teamUrl)->assertOk()
            ->assertSee('name="team_member_ids"', false)->assertSee('name="supervisor_ids"', false)
            ->assertSeeText('Scan team member ID')->assertSeeText('Scan supervisor ID')
            ->assertDontSee('data:image/svg+xml;base64,', false);
        $this->post(route('innovator.ideas.team', $idea), [
            'team_member_ids' => strtolower($member->innovatorMembership->member_code),
            'supervisor_ids' => $supervisor->innovatorMembership->member_code,
        ])->assertRedirect($teamUrl);
        $idea->refresh();
        $this->assertCount(2, $idea->team);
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
            ->assertSessionHasErrors('team_member_ids');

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

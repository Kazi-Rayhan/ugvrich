<?php

namespace Tests\Feature;

use App\Filament\Pages\AssignInnovationExperts;
use App\Filament\Pages\EditInnovationExpertAssignment;
use App\Filament\Pages\ListInnovationExpertAssignments;
use App\Models\IdeaSubmission;
use App\Models\InnovationExpertApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssignInnovationExpertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_multiple_approved_experts_to_one_idea(): void
    {
        $admin = User::factory()->create();
        $idea = IdeaSubmission::create(['name' => 'Test Team', 'email' => 'team@example.com', 'title' => 'Solar mobility prototype']);
        [$first, $second, $other] = collect(range(1, 3))->map(function () {
            $user = User::factory()->create(['role' => User::INNOVATION_EXPERT]);

            return InnovationExpertApplication::create([
                'name' => $user->name, 'email' => $user->email, 'phone' => '01700000000',
                'details' => [], 'proof' => [], 'status' => 'approved', 'user_id' => $user->id,
            ]);
        })->all();
        $otherUser = User::findOrFail($other->user_id);

        $this->actingAs($admin);
        Livewire::test(AssignInnovationExperts::class)
            ->set('data.idea_id', $idea->id)
            ->set('data.expert_ids', [$first->id, $second->id])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect(ListInnovationExpertAssignments::getUrl(panel: 'admin'));
        $list = ListInnovationExpertAssignments::getUrl(panel: 'admin');
        $edit = EditInnovationExpertAssignment::getUrl(['idea' => $idea->id], panel: 'admin');
        $this->get($list)->assertOk()
            ->assertSee('Assigned ideas')
            ->assertSee($first->email)
            ->assertSee($second->email)
            ->assertSee($edit);
        $this->get($edit)->assertOk()->assertSeeText('Edit expert assignment');
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $idea->innovationExperts()->pluck('innovation_expert_applications.id')->all());

        foreach ([$first, $second] as $expert) {
            $this->actingAs(User::findOrFail($expert->user_id))
                ->get(route('innovation.experts.section', 'reviews'))->assertOk()->assertSeeText($idea->title);
        }
        $this->actingAs($otherUser)->get(route('innovation.experts.section', 'reviews'))->assertOk()->assertDontSeeText($idea->title);
        $this->get(AssignInnovationExperts::getUrl(panel: 'admin'))->assertForbidden();

        $this->actingAs($admin);
        Livewire::test(EditInnovationExpertAssignment::class, ['idea' => $idea->id])
            ->set('data.expert_ids', [$second->id])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame([$second->id], $idea->innovationExperts()->pluck('innovation_expert_applications.id')->all());
    }
}

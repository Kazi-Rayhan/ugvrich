<?php

namespace Tests\Feature;

use App\Filament\Pages\IdeaBoard;
use App\Models\IdeaSubmission;
use App\Models\User;
use App\Notifications\IdeaStageAdvanced;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class IdeaBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_submissions_appear_first_in_a_full_received_column(): void
    {
        $this->actingAs(User::factory()->create());
        $data = ['name' => 'Idea team', 'email' => 'team@example.com'];
        foreach (range(1, 10) as $number) {
            IdeaSubmission::create($data + ['title' => 'Earlier submission '.$number]);
        }

        $board = Livewire::test(IdeaBoard::class)->assertSee('Earlier submission 1');
        IdeaSubmission::create($data + ['title' => 'Just submitted']);

        $board->call('$refresh')
            ->assertSeeInOrder(['Received', 'Just submitted', 'Earlier submission 10', 'First check'], escape: false)
            ->assertSee('Show more (1)');
    }

    public function test_the_board_distinguishes_new_ideas_from_legacy_approvals(): void
    {
        $this->actingAs(User::factory()->create());
        $idea = IdeaSubmission::create(['name' => 'Test team', 'email' => 'team@example.com', 'title' => 'New idea']);
        $approved = IdeaSubmission::create([
            'name' => 'Test team', 'email' => 'team@example.com', 'title' => 'Previously approved',
            'stage' => 'idea', 'status' => 'primary_selected',
        ]);
        IdeaSubmission::create([
            'name' => 'Review team', 'email' => 'review@example.com', 'title' => 'Previously in expert review',
            'stage' => 'mentorship', 'status' => 'in_review',
        ]);

        Livewire::test(IdeaBoard::class)
            ->assertSeeInOrder(['1 · Received', 'New idea', '2 · First check', 'Previously in expert review', '3 · Project phases', 'Previously approved', '4 · Agreement pending'], escape: false)
            ->assertDontSee('Expert review')
            ->assertDontSeeHtml('wire:click="approve(')
            ->assertDontSee(route('admin.ideas.agreement.print', $approved));
        $this->post(route('admin.ideas.agreement.signed', $idea), ['signed' => '1'])->assertForbidden();
        $this->get(route('admin.ideas.agreement.print', $idea))->assertNotFound();

        $this->assertFalse($idea->fresh()->hasTimelineAccess());
        $this->assertFalse($approved->fresh()->hasTimelineAccess());

        $printUrl = route('admin.ideas.agreement.print', $approved);
        $signedUrl = route('admin.ideas.agreement.signed', $approved);
        $this->get($printUrl)->assertNotFound();
        $this->post($signedUrl, ['signed' => '1'])->assertForbidden();
        $approved->update(['details' => ['timeline_phases' => [
            ['title' => 'Design', 'start_date' => '2026-12-08', 'end_date' => '2026-12-12'],
        ]]]);
        Livewire::test(IdeaBoard::class)->assertSee('Verify and move to Agreement pending');
        $this->post(route('admin.ideas.timeline.verify', $approved), [
            'version' => $approved->timelineVersion(), 'from_board' => '1',
        ])->assertRedirect(IdeaBoard::getUrl());
        $this->assertSame('deal_agreement', $approved->fresh()->boardStage());

        $this->get($printUrl)->assertOk()->assertSee('Agreement signature sheet')
            ->assertSee($approved->reference)->assertSeeHtml('name="signed"');
        $this->from($printUrl)->post($signedUrl)->assertRedirect($printUrl)->assertSessionHasErrors('signed');
        $this->post($signedUrl, ['signed' => '1'])->assertRedirect(IdeaBoard::getUrl());
        $this->assertSame('deal_agreement', $approved->fresh()->boardStage());
        $this->assertTrue($approved->fresh()->hasTimelineAccess());
        $this->get($printUrl)->assertSee('Agreement recorded as signed')->assertDontSeeHtml('name="signed"');
        Livewire::test(IdeaBoard::class)->assertSeeInOrder(['4 · Agreement pending', 'Previously approved', 'Agreement signed']);
    }

    public function test_the_board_filters_and_advances_one_stage_with_an_email(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->create());
        $data = ['name' => 'Test Team', 'email' => 'team@example.com', 'stage' => 'idea'];
        $idea = IdeaSubmission::create($data + [
            'title' => 'Old solar idea',
            'details' => ['area' => 'solar', 'area_name' => 'Solar'],
            'created_at' => now()->subDays(16),
        ]);
        IdeaSubmission::create($data + [
            'title' => 'New health idea',
            'details' => ['area' => 'health', 'area_name' => 'Health'],
        ]);

        Livewire::test(IdeaBoard::class)
            ->assertSeeInOrder(['1 · Received', '2 · First check', '3 · Project phases', '4 · Agreement pending'], escape: false)
            ->assertSee('Move to First check')
            ->assertSeeHtml('aria-label="Move Old solar idea to First check"')
            ->assertSee('Old solar idea')
            ->assertSee('New health idea')
            ->set('area', 'area:solar')
            ->assertDontSee('New health idea')
            ->set('onlyLate', true)
            ->assertSee('Old solar idea')
            ->call('advance', $idea->id, 'idea', 'mentorship')
            ->assertSee('Old solar idea')
            ->call('advance', $idea->id, 'idea', 'evaluation')
            ->assertDontSee('Old solar idea')
            ->call('advance', $idea->id, 'idea', 'evaluation');

        $this->assertSame('evaluation', $idea->fresh()->stage);
        $this->assertSame('in_review', $idea->fresh()->status);
        $this->assertNotNull($idea->fresh()->stage_changed_at);
        Notification::assertSentOnDemand(IdeaStageAdvanced::class, fn ($notification, $channels, $notifiable) =>
            $notifiable->routes['mail'] === 'team@example.com');

        $moveUrl = route('admin.ideas.phases.move', $idea);
        Livewire::test(IdeaBoard::class)->assertSee('Move to Project phases')->assertSee($moveUrl);
        $this->post($moveUrl)->assertRedirect(IdeaBoard::getUrl());
        $this->assertSame('delivery', $idea->fresh()->boardStage());
        $this->assertTrue(IdeaSubmission::inJourneyStage('delivery')->whereKey($idea)->exists());
        $this->assertFalse(IdeaSubmission::inJourneyStage('deal_agreement')->whereKey($idea)->exists());
        Livewire::test(IdeaBoard::class)->assertDontSee('Verify and move to Agreement pending')->assertDontSee('Print agreement');
    }
}

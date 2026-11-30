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
            ->assertSeeInOrder(['1 · Received', '2 · First check', '3 · Expert review', '4 · Deal &amp; agreement', '5 · Prototype', '6 · Testing', '7 · Patent / IP', '8 · Production'], escape: false)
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
        $this->assertNotNull($idea->fresh()->stage_changed_at);
        Notification::assertSentOnDemand(IdeaStageAdvanced::class, fn ($notification, $channels, $notifiable) =>
            $notifiable->routes['mail'] === 'team@example.com');
    }
}

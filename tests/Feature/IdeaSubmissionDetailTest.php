<?php

namespace Tests\Feature;

use App\Filament\Resources\IdeaSubmissions\Pages\ViewIdeaSubmission;
use App\Models\IdeaSubmission;
use App\Models\User;
use App\Notifications\IdeaOwnerMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class IdeaSubmissionDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_detail_shows_budget_and_keeps_internal_history_private(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['role' => User::INNOVATOR]);
        $idea = IdeaSubmission::create([
            'user_id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
            'title' => 'Solar prototype',
            'details' => ['items' => [['name' => 'Solar panel', 'quantity' => 2, 'price' => 6500]]],
        ]);
        $this->actingAs(User::factory()->create());
        Livewire::test(ViewIdeaSubmission::class, ['record' => $idea->id])
            ->assertSee('Contact the owner')
            ->assertSee('Tk 13,000')
            ->set('note', 'Keep this internal.')
            ->call('saveNote')
            ->assertSee('Keep this internal.')
            ->set('subject', 'Prototype meeting')
            ->set('message', 'Please bring your design.')
            ->set('meetingDate', '2026-12-02')
            ->set('meetingTime', '11:00')
            ->set('meetingPlace', 'RICH office')
            ->call('sendOwnerMessage')
            ->assertSee('Prototype meeting');
        Notification::assertSentOnDemand(IdeaOwnerMessage::class);

        $this->actingAs($owner)->get(route('innovator.ideas.show', $idea))
            ->assertOk()->assertSeeText('Prototype meeting')->assertSeeText('RICH office')->assertDontSeeText('Keep this internal.');
    }
}

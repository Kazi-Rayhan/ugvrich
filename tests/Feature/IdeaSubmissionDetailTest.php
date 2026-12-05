<?php

namespace Tests\Feature;

use App\Filament\Resources\IdeaSubmissions\Pages\ViewIdeaSubmission;
use App\Models\IdeaSubmission;
use App\Models\User;
use App\Notifications\IdeaOwnerMessage;
use App\Notifications\IdeaRequestedAmountChanged;
use App\Notifications\IdeaTimelineReviewed;
use App\Services\IdeaBudget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class IdeaSubmissionDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_revises_a_phase_and_verifies_the_timeline_after_team_confirmation(): void
    {
        $owner = User::factory()->create(['role' => User::INNOVATOR]);
        $member = User::factory()->create(['role' => User::INNOVATOR]);
        $admin = User::factory()->create();
        $phase = [
            'title' => 'Build', 'start_date' => '2026-12-10', 'end_date' => '2026-12-20',
            'milestone' => 'Working sensor', 'amount' => '700.00', 'amount_description' => 'Sensor parts',
        ];
        $idea = IdeaSubmission::create([
            'name' => $owner->name, 'email' => $owner->email, 'user_id' => $owner->id,
            'title' => 'Solar prototype', 'status' => 'primary_selected', 'stage' => 'delivery',
            'details' => ['agreement_signed_at' => now()->toDateTimeString(), 'timeline_phases' => [$phase]],
        ]);
        $idea->team()->attach($member->id, ['team_role' => 'member']);
        $dashboard = '/en/innovator/ideas/'.$idea->id;
        $adminPage = '/admin/idea-submissions/'.$idea->id;
        $editPage = $adminPage.'?edit_timeline_phase=0';
        $saveUrl = route('admin.ideas.timeline.update', [$idea, 0]);
        $verifyUrl = route('admin.ideas.timeline.verify', $idea);
        $payload = $phase + ['version' => $idea->timelineVersion()];

        $this->actingAs($admin);
        $this->get($adminPage)->assertOk()
            ->assertSee('Current stage')->assertSee('Current phase')->assertSee('Verify timeline')
            ->assertSee($editPage.'#project-timeline');
        $this->get($editPage)->assertOk()
            ->assertSeeHtml('method="POST" action="'.$saveUrl.'"')
            ->assertSeeHtml('name="_token"')
            ->assertSeeHtml('name="title" value="Build"')
            ->assertSeeHtml('name="start_date" value="2026-12-10"')
            ->assertSeeHtml('name="end_date" value="2026-12-20"')
            ->assertSeeHtml('name="amount" value="700.00"')
            ->assertSeeHtml('maxlength="500">Working sensor</textarea>')
            ->assertSeeHtml('maxlength="500">Sensor parts</textarea>');
        $this->post($saveUrl, array_replace($payload, ['end_date' => '2026-12-09']))
            ->assertRedirect($editPage.'#project-timeline')
            ->assertSessionHasErrorsIn('timelinePhase', ['end_date'])
            ->assertSessionHasInput('end_date', '2026-12-09');
        $this->assertNull($idea->fresh()->timelineReviewStatus());
        $this->post($saveUrl, $payload)->assertRedirect($adminPage.'#project-timeline')->assertSessionHasNoErrors();
        $this->get($adminPage)->assertSee('Verify timeline');
        $this->assertNull($idea->fresh()->timelineReviewStatus());
        $this->post($saveUrl, array_replace($payload, ['amount' => '825.50']))
            ->assertRedirect($adminPage.'#project-timeline')->assertSessionHasNoErrors();
        $this->get($adminPage)->assertOk()->assertDontSeeHtml('method="POST" action="'.$saveUrl.'"')
            ->assertSee('825.50')->assertDontSee('700.00')
            ->assertSee('Waiting for one team member')->assertDontSee('Verify timeline');
        $this->post($saveUrl, $payload)->assertRedirect($editPage.'#project-timeline')
            ->assertSessionHasErrorsIn('timelinePhase', ['version']);
        $this->assertSame('awaiting_team', $idea->fresh()->timelineReviewStatus());
        $this->assertSame(1, $member->notifications()->where('type', IdeaTimelineReviewed::class)->count());
        $this->post($verifyUrl, ['version' => $idea->fresh()->timelineVersion()])
            ->assertRedirect($adminPage.'#project-timeline');
        $this->assertSame('awaiting_team', $idea->fresh()->timelineReviewStatus());

        $this->actingAs($member)->get($dashboard)->assertSee('Timeline changes to review')
            ->assertSee('825.50')->assertSee('Verify changes');
        $this->post($saveUrl, $payload)->assertForbidden();
        $this->post($verifyUrl, ['version' => $idea->fresh()->timelineVersion()])->assertForbidden();
        $this->post($dashboard.'/timeline/confirm', ['version' => $idea->fresh()->timelineVersion()])
            ->assertRedirect($dashboard.'#project-timeline');
        $this->assertSame('team_confirmed', $idea->fresh()->timelineReviewStatus());

        $this->actingAs($admin);
        $this->get($adminPage)->assertSee('Verify timeline')->assertSeeHtml('method="POST" action="'.$verifyUrl.'"');
        $this->post($verifyUrl, ['version' => $idea->fresh()->timelineVersion()])
            ->assertRedirect($adminPage.'#project-timeline');
        $this->get($adminPage)->assertSee('Team editing locked')->assertSee('Edit phase')->assertDontSee('Verify and lock timeline');
        $this->assertSame('verified', $idea->fresh()->timelineReviewStatus());
        $this->actingAs($member)->get($dashboard)->assertSee('Timeline verified')->assertDontSee('Edit timeline');
        $this->put($dashboard.'/timeline', ['timeline_version' => $idea->fresh()->timelineVersion(), 'phases' => [$phase]])
            ->assertForbidden();
        $this->actingAs($admin)->post($saveUrl, array_replace($payload, [
            'version' => $idea->fresh()->timelineVersion(), 'amount' => '950.00',
        ]))->assertRedirect($adminPage.'#project-timeline');
        $this->get($adminPage)->assertSee('950.00')->assertSee('Waiting for one team member')->assertDontSee('Verify timeline');
        $this->actingAs($member)->get($dashboard)->assertSee('Verify changes')->assertDontSee('Edit timeline');
    }

    public function test_admin_can_verify_an_unrevised_timeline_directly(): void
    {
        $idea = IdeaSubmission::create([
            'name' => 'Idea owner', 'email' => 'owner@example.test', 'title' => 'Solar prototype',
            'status' => 'primary_selected', 'stage' => 'delivery',
            'details' => [
                'agreement_signed_at' => now()->toDateTimeString(),
                'timeline_phases' => [['title' => 'Build', 'start_date' => '2026-12-10', 'end_date' => '2026-12-20']],
            ],
        ]);

        $this->actingAs(User::factory()->create());
        $this->post(route('admin.ideas.timeline.verify', $idea), ['version' => $idea->timelineVersion()])
            ->assertRedirect('/admin/idea-submissions/'.$idea->id.'#project-timeline');
        $this->get('/admin/idea-submissions/'.$idea->id)->assertSee('Team editing locked')->assertSee('Edit phase');
        $this->assertSame('verified', $idea->fresh()->timelineReviewStatus());
    }

    public function test_admin_can_open_the_idea_submissions_list_with_records(): void
    {
        IdeaSubmission::create([
            'name' => 'Idea owner', 'email' => 'owner@example.test', 'title' => 'Solar prototype',
        ]);

        $this->actingAs(User::factory()->create())
            ->get('/admin/idea-submissions')
            ->assertOk()
            ->assertSee('Solar prototype');
    }

    public function test_editing_money_asked_records_history_and_notifies_the_idea_team(): void
    {
        $owner = User::factory()->create(['role' => User::INNOVATOR]);
        $member = User::factory()->create(['role' => User::INNOVATOR]);
        $supervisor = User::factory()->create(['role' => User::INNOVATOR]);
        $unrelated = User::factory()->create(['role' => User::INNOVATOR]);
        $items = [
            ['name' => 'Solar panel', 'quantity' => '2', 'price' => '6500'],
            ['name' => 'Donated mount', 'quantity' => 1, 'price' => '0.00'],
        ];
        $idea = IdeaSubmission::create([
            'user_id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email,
            'title' => 'Solar prototype', 'details' => ['items' => $items],
        ]);
        $idea->team()->attach([
            $member->id => ['team_role' => 'member'],
            $supervisor->id => ['team_role' => 'supervisor'],
        ]);
        $admin = User::factory()->create();
        $this->actingAs($admin);
        Livewire::test(ViewIdeaSubmission::class, ['record' => $idea->id])
            ->assertSee('Edit money asked')
            ->call('editRequestedAmount')
            ->assertSee('Requested amount (Tk)')
            ->assertSet('requestedAmount', '13000.00')
            ->set('requestedAmount', '15000.251')
            ->call('saveRequestedAmount')
            ->assertHasErrors(['requestedAmount' => 'regex'])
            ->set('requestedAmount', '15000.25')
            ->call('saveRequestedAmount')
            ->assertHasNoErrors()
            ->assertSee('Money asked updated')
            ->assertSee('Tk 13,000.00 → Tk 15,000.25 · '.$admin->name)
            ->call('editRequestedAmount')
            ->call('saveRequestedAmount')
            ->assertHasNoErrors()
            ->assertSet('editingRequestedAmount', false);

        $this->assertSame(1500025, $idea->fresh()->requestedAmountInPaisa());
        $this->assertSame($items, $idea->fresh()->details['items']);
        $this->assertSame(1, $idea->messages()->where('kind', 'requested_amount')->count());
        foreach ([$owner, $member, $supervisor] as $recipient) {
            $this->assertSame(1, $recipient->notifications()->where('type', IdeaRequestedAmountChanged::class)->count());
            $this->actingAs($recipient)->get('/en/innovator/dashboard')->assertOk()
                ->assertSeeText('The requested amount for “Solar prototype” was updated to Tk 15,000.25.');
        }
        $this->assertSame(0, $unrelated->notifications()->count());

        $this->actingAs($admin);
        $viewUrl = '/admin/idea-submissions/'.$idea->id;
        $editUrl = $viewUrl.'?edit_budget_row=0#money-asked';
        $saveUrl = route('admin.ideas.budget.update', [$idea, 0]);
        $version = IdeaBudget::rowVersion($items[0]);
        $this->get($viewUrl)->assertOk()->assertSee($editUrl);
        $this->get($editUrl)->assertOk()
            ->assertSee('2 × Tk 6,500')
            ->assertSeeHtml('method="POST" action="'.$saveUrl.'"')
            ->assertSeeHtml('name="name" value="Solar panel"')
            ->assertSeeHtml('name="quantity" value="2"')
            ->assertSeeHtml('name="price" inputmode="decimal" value="6500.00"');
        $this->post($saveUrl, ['name' => 'Solar panel', 'quantity' => '0', 'price' => '6500.00', 'version' => $version])
            ->assertRedirect($editUrl)->assertSessionHasErrorsIn('budgetRow', ['quantity']);
        $this->post($saveUrl, ['name' => 'Updated panel', 'quantity' => '3', 'price' => '5000.50', 'version' => $version])
            ->assertRedirect($viewUrl.'#money-asked')->assertSessionHasNoErrors();
        $this->get($viewUrl)->assertOk()
            ->assertSee('Budget row updated')
            ->assertSee('Tk 15,001.50');
        $this->post($saveUrl, ['name' => 'Stale edit', 'quantity' => '1', 'price' => '1.00', 'version' => $version])
            ->assertRedirect($editUrl)->assertSessionHasErrorsIn('budgetRow', ['name']);

        $this->assertSame($items[1], $idea->fresh()->details['items'][1]);
        $this->assertSame(1500150, $idea->fresh()->requestedAmountInPaisa());
        $this->assertArrayNotHasKey('requested_amount_paisa', $idea->fresh()->details);
        $this->assertSame(2, $idea->messages()->where('kind', 'requested_amount')->count());
        foreach ([$owner, $member, $supervisor] as $recipient) {
            $this->actingAs($recipient)->get('/en/innovator/notifications')->assertOk()
                ->assertSeeText('The budget item “Updated panel” was updated for “Solar prototype”. The requested total is Tk 15,001.50.');
        }
        $this->actingAs($owner)->post($saveUrl, [
            'name' => 'Unauthorized edit', 'quantity' => '1', 'price' => '1.00', 'version' => $version,
        ])->assertForbidden();
    }

    public function test_budget_row_save_refreshes_the_livewire_detail(): void
    {
        $row = ['name' => 'Solar panel', 'quantity' => 2, 'price' => '6500.00'];
        $idea = IdeaSubmission::create([
            'name' => 'Idea owner', 'email' => 'owner@example.test', 'title' => 'Solar prototype',
            'details' => ['items' => [$row], 'requested_amount_paisa' => 1300000],
        ]);
        $this->actingAs(User::factory()->create());

        Livewire::withQueryParams(['edit_budget_row' => '0'])
            ->test(ViewIdeaSubmission::class, ['record' => $idea->id])
            ->assertSet('editingBudgetRow', 0)
            ->assertSee('Save row')
            ->call('saveBudgetRow', array_replace($row, [
                'quantity' => '0', 'version' => IdeaBudget::rowVersion($row),
            ]))
            ->assertHasErrors(['budgetRow.quantity'])
            ->assertSee('Save row')
            ->call('saveBudgetRow', [
                'name' => 'Updated panel', 'quantity' => '3', 'price' => '5000.50',
                'version' => IdeaBudget::rowVersion($row),
            ])
            ->assertHasNoErrors()
            ->assertSet('editingBudgetRow', -1)
            ->assertDontSee('Save row')
            ->assertSee('Edit Updated panel')
            ->assertSee('Tk 15,001.50');
    }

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
            ->assertSee('Keep this internal.');
        $this->post(route('admin.ideas.contact', $idea), [
            'channel' => 'email', 'subject' => 'Prototype meeting', 'message' => 'Please bring your design.',
            'meetingDate' => '2026-12-02', 'meetingTime' => '11:00', 'meetingPlace' => 'RICH office',
        ])->assertRedirect('/admin/idea-submissions/'.$idea->id.'#contact-owner')
            ->assertSessionHas('owner_contact_status', 'Email submitted for delivery.');
        Notification::assertSentOnDemand(IdeaOwnerMessage::class, fn ($notice, $channels, $notifiable) => $notifiable->routeNotificationFor('mail') === $owner->email);

        $this->actingAs($owner)->get(route('innovator.ideas.show', $idea))
            ->assertOk()->assertSeeText('Prototype meeting')->assertSeeText('RICH office')->assertDontSeeText('Keep this internal.');
    }

    public function test_owner_receives_portal_only_messages_and_can_see_the_assigned_share(): void
    {
        $owner = User::factory()->create(['role' => User::INNOVATOR]);
        $member = User::factory()->create(['role' => User::INNOVATOR]);
        $idea = IdeaSubmission::create([
            'user_id' => $owner->id, 'name' => $owner->name, 'email' => $owner->email,
            'title' => 'Prototype', 'details' => ['area_name' => 'Energy'],
        ]);
        $idea->team()->attach($member, ['team_role' => 'member']);

        $this->actingAs(User::factory()->create())->put(route('admin.ideas.owner-share.update', $idea), ['owner_share' => '101'])
            ->assertSessionHasErrors('owner_share', null, 'ownerShare');
        $this->put(route('admin.ideas.owner-share.update', $idea), ['owner_share' => '37.50'])
            ->assertRedirect('/admin/idea-submissions/'.$idea->id.'#owner-share');
        $this->assertSame('37.50', $idea->fresh()->ownerSharePercentage());
        $this->assertSame('Energy', $idea->fresh()->details['area_name']);
        $this->post(route('admin.ideas.contact', $idea), [
            'channel' => 'portal', 'subject' => 'Project update', 'message' => 'Review the revised prototype plan.',
        ])->assertRedirect('/admin/idea-submissions/'.$idea->id.'#contact-owner');
        $this->assertSame('portal', $idea->messages()->where('kind', 'message')->sole()->channel);
        $this->assertSame(1, $owner->unreadNotifications()->count());
        $this->assertSame(0, $member->unreadNotifications()->count());
        $this->actingAs($owner)->get('/en/innovator/notifications')->assertOk()->assertSeeText('Project update');
        $this->get('/en/innovator/ideas/'.$idea->id)->assertOk()->assertSeeText('37.50%')->assertSeeText('Review the revised prototype plan.');
        $this->actingAs($member)->get('/en/innovator/ideas/'.$idea->id)->assertOk()->assertDontSeeText('37.50%')->assertDontSeeText('Review the revised prototype plan.');
    }
}

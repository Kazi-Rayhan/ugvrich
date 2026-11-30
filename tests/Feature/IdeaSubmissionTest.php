<?php

namespace Tests\Feature;

use App\Models\IdeaSubmission;
use App\Models\InnovationArea;
use App\Models\User;
use App\Filament\Resources\IdeaSubmissions\Pages\ListIdeaSubmissions;
use App\Filament\Resources\IdeaSubmissions\Pages\EditIdeaSubmission;
use Livewire\Livewire;
use Database\Seeders\RichContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

    public function test_admin_selects_an_idea_in_two_stages(): void
    {
        $this->actingAs(User::factory()->create());
        $idea = IdeaSubmission::create([
            'name' => 'Test team', 'email' => 'team@example.com',
            'phone' => '01700000000', 'title' => 'Test idea',
            'role' => 'student', 'stage' => 'idea', 'status' => 'new',
        ]);

        Livewire::test(ListIdeaSubmissions::class)
            ->assertTableActionVisible('primarySelect', $idea)
            ->assertTableActionHidden('finalSelect', $idea)
            ->callTableAction('primarySelect', $idea);

        $this->assertSame('primary_selected', $idea->fresh()->status);
        $this->assertNotNull($idea->fresh()->reviewed_at);

        Livewire::test(ListIdeaSubmissions::class)
            ->assertTableActionVisible('finalSelect', $idea)
            ->callTableAction('finalSelect', $idea);

        $this->assertSame('final_selected', $idea->fresh()->status);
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

    public function test_idea_form_renders(): void
    {
        $this->get(route('ideas.create'))->assertOk()
            ->assertSeeTextInOrder(['Send your idea', 'About you', 'Your idea', 'Money needed', 'Check & send']);
    }

    public function test_an_idea_is_stored_with_its_attachment(): void
    {
        Storage::fake('public');

        // Step one registers (name or team, email, phone, title); step two is the file.
        $this->post(route('ideas.store'), [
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
        $area = InnovationArea::create(['name' => 'Clean Mobility', 'slug' => 'clean-mobility', 'is_active' => true]);
        $this->get(route('ideas.create'))->assertOk()->assertSeeText($area->name);

        $submission = [
            'wizard' => '1',
            'name' => 'Test team',
            'email' => 'team@example.com',
            'phone' => '01700000000',
            'role' => 'company',
            'title' => 'Solar prototype',
            'area' => $area->slug,
            'problem' => 'Charging is expensive.',
            'solution' => 'Use a solar panel.',
            'members' => [
                ['name' => 'Test member', 'identifier' => 'CSE-123'],
                ['name' => '', 'identifier' => ''],
            ],
            'items' => [
                ['name' => '', 'quantity' => '', 'price' => ''],
                ['name' => 'Panel', 'quantity' => '2', 'price' => '6500.50'],
            ],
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
        $this->assertAuthenticatedAs($idea->user);
        $this->assertTrue($idea->user->isInnovator());
        $this->get(route('ideas.thanks'))->assertOk()->assertSee(route('innovator.dashboard'));
        $this->get(route('innovator.dashboard'))->assertOk()->assertSeeText($idea->title);
        $this->assertSame('Clean Mobility', $idea->details['area_name']);
        $this->assertSame('company', $idea->role);
        $this->assertSame([['name' => 'Test member', 'identifier' => 'CSE-123']], $idea->details['members']);
        $this->assertSame([['name' => 'Panel', 'quantity' => '2', 'price' => '6500.50']], $idea->details['items']);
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
        $this->post(route('ideas.store'), $submission)->assertSessionHasErrors(['email']);
        $this->assertGuest();
        $this->assertSame(1, IdeaSubmission::count());
    }

    public function test_signing_in_from_the_idea_form_returns_to_it(): void
    {
        $user = User::factory()->create(['role' => User::INNOVATOR]);

        $this->get(route('login', ['from' => 'submit-idea']))->assertOk();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('ideas.create'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_idea_needs_the_registration_details_and_a_file(): void
    {
        $this->post(route('ideas.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'title' => '',
        ])->assertSessionHasErrors(['name', 'email', 'phone', 'title', 'document']);

        $this->assertSame(0, IdeaSubmission::count());
    }

    public function test_honeypot_submissions_are_rejected(): void
    {
        $this->post(route('ideas.store'), [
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
}

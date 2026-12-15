<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResearcherProposalTest extends TestCase
{
    use RefreshDatabase;

    public function test_researchers_start_proposals_directly(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::RESEARCHER]));

        foreach (['/en/researcher', '/researcher'] as $base) {
            $this->get("$base/ideas")->assertRedirect("$base/proposals");
            $this->get("$base/ideas/1")->assertRedirect("$base/proposals");
            $this->post("$base/ideas")->assertStatus(405);
            $this->get("$base/dashboard")->assertOk()->assertDontSee('/researcher/ideas')
                ->assertSee("$base/proposals/new");
            $this->get("$base/proposals")->assertOk()->assertDontSee('/researcher/ideas');
            $this->get("$base/proposals/new")->assertOk()->assertDontSee('research_idea_id');
        }
    }
}

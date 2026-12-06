<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResearchCollaborationTest extends TestCase
{
    use RefreshDatabase;

    public function test_collaboration_page_uses_the_localized_form_action(): void
    {
        foreach (['', 'en.'] as $prefix) {
            $this->get(route($prefix.'research.collaborate'))
                ->assertOk()
                ->assertSee('Be Part Of Us')
                ->assertSee('Session Chairs')
                ->assertSee(route($prefix.'research.collaborate.store'), escape: false);
        }
    }

    public function test_collaboration_enquiries_require_a_phone_and_reach_the_contact_inbox(): void
    {
        $route = route('en.research.collaborate');
        $action = route('en.research.collaborate.store');
        $enquiry = [
            'first_name' => 'Nusrat',
            'last_name' => 'Jahan',
            'email' => 'nusrat@example.org',
            'message' => 'I would like to discuss a joint study.',
        ];

        $this->from($route)->post($action, $enquiry)->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('contact_messages', 0);

        $this->post($action, $enquiry + ['phone' => '+8801700000000'])
            ->assertRedirect($route.'#message-form')
            ->assertSessionHas('contact_sent', true);

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Nusrat Jahan',
            'email' => $enquiry['email'],
            'phone' => '+8801700000000',
            'message' => $enquiry['message'],
        ]);
    }

    public function test_general_contact_still_accepts_one_name_and_an_optional_phone(): void
    {
        $this->from(route('contact'))->post(route('contact.store'), [
            'name' => 'Nusrat Jahan',
            'email' => 'nusrat@example.org',
            'message' => 'I have a general question about the site.',
        ])->assertRedirect(route('contact').'#message-form')
            ->assertSessionHas('contact_sent', true);

        $this->assertDatabaseHas('contact_messages', ['name' => 'Nusrat Jahan', 'phone' => null]);
    }
}

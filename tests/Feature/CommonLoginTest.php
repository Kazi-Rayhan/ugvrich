<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommonLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_common_login_page_is_available_in_both_site_locales(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('href="'.url('/en/login').'"', escape: false)
            ->assertSee('hreflang="en"', escape: false)
            ->assertSee('action="'.route('login.store').'"', escape: false)
            ->assertSee('href="'.route('innovator.register').'"', escape: false);

        $this->get('/en/login')
            ->assertOk()
            ->assertSee('href="'.url('/login').'"', escape: false)
            ->assertSee('hreflang="bn"', escape: false)
            ->assertSee('action="'.route('en.login.store').'"', escape: false)
            ->assertSee('href="'.route('en.innovator.register').'"', escape: false);
    }

    public function test_researcher_registration_validates_and_records_affiliation(): void
    {
        $paths = $this->get('/en/research')->assertOk()->assertSeeText('Start where you are');
        foreach (['faculty', 'student', 'external', 'partner'] as $category) {
            $registration = route('en.researcher.register.account', ['category' => $category]);
            $paths->assertSee('href="'.$registration.'"', escape: false);
            $this->get($registration)->assertOk()->assertSee('value="'.$category.'" selected', escape: false);
        }
        $paths->assertSee('href="'.route('en.consultancy.registration.register').'"', escape: false);

        $this->get('/en/researcher/register/account')->assertOk()
            ->assertSee('name="affiliation"', escape: false)
            ->assertSeeTextInOrder(['Personal information', 'Education', 'Occupation', 'Work experience']);
        $this->get('/en/researcher/register/account?choose=1')->assertOk()
            ->assertSeeTextInOrder(['Start where you are', 'UGV Faculty', 'UGV Student', 'External Researcher', 'Expert / Consultant', 'Partner Organization'])
            ->assertSee(route('en.researcher.register.account', ['category' => 'student']), escape: false)
            ->assertSee(route('en.researcher.register.account', ['category' => 'partner']), escape: false)
            ->assertSee(route('en.consultancy.registration.register'), escape: false);
        $this->get('/en/researcher/register/account?category=partner')->assertOk()
            ->assertSee('value="partner" selected', escape: false);
        $this->get('/en/researcher/register/account?category=student')->assertOk()
            ->assertSee('UGV member type')
            ->assertSee('Google Scholar')
            ->assertSee('Other research profile URL')
            ->assertSee('name="department"', escape: false)
            ->assertSee('value="student" selected', escape: false);

        $account = [
            'name' => 'Research Applicant', 'email' => 'applicant@example.test',
            'password' => 'example-pass-2026', 'password_confirmation' => 'example-pass-2026',
        ];
        $history = [
            'education' => [['qualification' => 'BSc', 'institution' => 'UGV', 'year' => 2025]],
            'occupations' => [['title' => 'Lecturer', 'institution' => 'UGV', 'start_date' => '2026-01-01']],
            'experience' => [['position' => 'Research Assistant', 'organization' => 'UGV', 'period' => '2024 to 2025']],
        ];
        $this->post(route('researcher.register.store'), $account)->assertSessionHasErrors('affiliation');
        $this->post(route('researcher.register.store'), $account + ['affiliation' => 'ugv'])->assertSessionHasErrors('member_type');
        $this->post(route('researcher.register.store'), $account + ['affiliation' => 'ugv', 'member_type' => 'faculty'])->assertSessionHasErrors('designation');
        $this->post(route('researcher.register.store'), $account + ['affiliation' => 'ugv', 'member_type' => 'student'])->assertSessionHasErrors('student_id');
        $this->post(route('researcher.register.store'), $account + [
            'affiliation' => 'ugv', 'member_type' => 'student', 'student_id' => 'UGV-123',
        ])->assertSessionHasErrors('department');
        $this->post(route('researcher.register.store'), $account + [
            'affiliation' => 'ugv', 'member_type' => 'faculty', 'designation' => 'Lecturer',
        ])->assertSessionHasErrors('department');
        $this->post(route('researcher.register.store'), $account + ['affiliation' => 'partner'])->assertSessionHasErrors('organization');
        $this->post(route('researcher.register.store'), $account + [
            'affiliation' => 'external', 'google_scholar' => 'invalid',
        ])->assertSessionHasErrors('google_scholar');

        $department = \App\Support\ResearchTaxonomy::departments()[0];
        $scholar = 'https://scholar.google.com/citations?user=example';
        $profileUrl = 'https://example.org/research';
        foreach ([
            ['affiliation' => 'ugv', 'member_type' => 'faculty', 'designation' => 'Lecturer', 'student_id' => 'Ignored', 'department' => $department],
            ['affiliation' => 'ugv', 'member_type' => 'student', 'designation' => 'Ignored', 'student_id' => 'UGV-123', 'department' => $department, 'google_scholar' => $scholar, 'profile_website' => $profileUrl],
            ['affiliation' => 'external', 'member_type' => 'faculty', 'designation' => 'Ignored', 'student_id' => 'Ignored', 'department' => $department],
            ['affiliation' => 'partner', 'organization' => 'Research Partner'],
        ] as $index => $membership) {
            $email = "applicant-$index@example.test";
            $this->post(route('researcher.register.store'), array_replace($account, ['email' => $email], $membership, $index === 0 ? $history : []))
                ->assertRedirect(route('researcher.dashboard'));
            $user = User::whereEmail($email)->sole();
            $this->assertDatabaseHas('researcher_profiles', [
                'user_id' => $user->id,
                'affiliation' => $membership['affiliation'],
                'member_type' => $membership['affiliation'] === 'ugv' ? $membership['member_type'] : null,
                'designation' => $index === 0 ? 'Lecturer' : null,
                'student_id' => $index === 1 ? 'UGV-123' : null,
                'department' => $membership['affiliation'] === 'ugv' ? $department : null,
                'google_scholar' => $index === 1 ? $scholar : null,
                'website' => $index === 1 ? $profileUrl : null,
                'organization' => $membership['organization'] ?? null,
            ]);
            if ($index === 0) {
                foreach ($history as $group => $records) {
                    $this->assertSame($records, $user->researcherProfile->{$group});
                }
            }
            auth()->logout();
        }
    }

    public function test_legacy_researcher_login_url_redirects_to_common_login_page(): void
    {
        $this->get('/researcher/login')->assertRedirect('/login');
        $this->get('/en/researcher/login')->assertRedirect('/en/login');
    }

    public function test_successful_researcher_login_opens_researcher_dashboard(): void
    {
        $researcher = User::factory()->create([
            'email' => 'researcher@example.org',
            'role' => User::RESEARCHER,
        ]);

        $this->post('/login', [
            'email' => $researcher->email,
            'password' => 'password',
        ])->assertRedirect(route('researcher.dashboard', absolute: false));

        $this->assertAuthenticatedAs($researcher);
    }

    public function test_english_researcher_login_keeps_the_english_portal_url(): void
    {
        $researcher = User::factory()->create([
            'email' => 'english-researcher@example.org',
            'role' => User::RESEARCHER,
        ]);

        $this->post('/en/login', [
            'email' => $researcher->email,
            'password' => 'password',
        ])->assertRedirect('/en/researcher/dashboard');
    }

    public function test_successful_staff_login_opens_admin_dashboard(): void
    {
        $staff = User::factory()->create([
            'email' => 'staff@example.org',
            'role' => 'reviewer',
        ]);

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($staff);
    }

    public function test_homepage_main_navigation_includes_projects_and_common_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('projects.index').'"', escape: false)
            ->assertSee('href="'.route('login').'"', escape: false);
    }

    public function test_authenticated_header_user_menu_links_to_dashboard_and_logs_out(): void
    {
        $researcher = User::factory()->create([
            'email' => 'menu-researcher@example.org',
            'role' => User::RESEARCHER,
        ]);

        $this->actingAs($researcher)
            ->get('/')
            ->assertOk()
            ->assertSee('aria-label="'.__('site.nav.dashboard').'"', escape: false)
            ->assertSee('href="'.route('researcher.dashboard', absolute: false).'"', escape: false)
            ->assertSee('action="'.route('researcher.logout').'"', escape: false)
            ->assertSee(__('researcher.nav.logout'));
    }

    public function test_researcher_logout_redirects_to_the_root_in_both_languages(): void
    {
        $researcher = User::factory()->create(['role' => User::RESEARCHER]);

        foreach (['/researcher/logout', '/en/researcher/logout'] as $url) {
            $this->actingAs($researcher)->post($url)->assertRedirect('/');
            $this->assertGuest();
        }
    }

    public function test_desktop_account_dropdown_is_not_clipped_by_the_utility_strip(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('header-strip relative z-20 hidden overflow-visible lg:block', escape: false)
            ->assertSee('@click="accountOpen = ! accountOpen"', escape: false)
            ->assertSee('x-show="accountOpen"', escape: false);
    }
}

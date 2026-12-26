<?php

namespace Tests\Feature;

use App\Exceptions\UgvosApiException;
use App\Filament\Resources\AdmissionIntegration\Pages\ListAdmissions;
use App\Filament\Resources\AdmissionIntegration\Pages\ViewAdmission;
use App\Jobs\SyncUgvosAdmissions;
use App\Models\AdmissionMatchEvent;
use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\Permission;
use App\Models\PrAdmissionMapping as Mapping;
use App\Models\Role;
use App\Models\UgvosAdmissionRecord as Record;
use App\Models\UgvosSyncLog;
use App\Models\User;
use App\Services\Ugvos\AdmissionAttribution;
use App\Services\Ugvos\AdmissionMatcher;
use App\Services\Ugvos\AdmissionSync;
use App\Services\Ugvos\UgvosClient;
use App\Support\BangladeshPhone;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

class UgvosAdmissionIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private int $number = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-20 06:00:00');
        config(['ugvos.base_url' => 'https://ugvos.test', 'ugvos.token' => 'secret-token', 'ugvos.sync.from' => '2027-01-01']);
        Http::preventStrayRequests();
    }

    // ---- Phones -------------------------------------------------------------

    public function test_one_mobile_number_has_one_form(): void
    {
        foreach (['01712345678', '+8801712345678', '8801712345678', '008801712345678', '01712-345 678', '1712345678', '০১৭১২৩৪৫৬৭৮'] as $phone) {
            $this->assertSame('01712345678', BangladeshPhone::normalize($phone), $phone);
        }
        foreach ([null, '', '0171234567', '017123456789', '01212345678', '043162345', 'abc'] as $phone) {
            $this->assertNull(BangladeshPhone::normalize($phone), (string) $phone);
        }
        $this->assertSame('017*****678', BangladeshPhone::mask('01712345678'));
    }

    // ---- Matching -----------------------------------------------------------

    public function test_same_phone_name_and_father_links_by_itself(): void
    {
        $lead = $this->lead(['phone' => '+880 1712-345678', 'name' => 'md. rafi  Hasan']);
        $record = $this->record();

        $this->assertSame(Record::MATCHED, $this->match($record));
        $mapping = Mapping::sole();
        $this->assertSame([$lead->id, 'exact', 'high', 'automatic', 'attributed'], [
            $mapping->affiliate_lead_id, $mapping->match_method, $mapping->match_confidence, $mapping->verification_status, $mapping->attribution_status,
        ]);
        $this->assertSame(['linked_automatically'], AdmissionMatchEvent::pluck('action')->all());
        $this->assertSame(AffiliateLead::PENDING, $lead->fresh()->status);
    }

    public function test_a_lead_sent_through_the_ugv_form_links_by_itself(): void
    {
        $user = User::factory()->create(['role' => User::AFFILIATE]);
        $this->withPrDetails(Affiliate::enrol($user))->enrolments()->create(['programme' => 'ambassador', 'status' => AffiliateEnrolment::APPROVED, 'approved_at' => now()]);
        $answers = AffiliateProgramme::firstWhere('slug', 'ambassador')->fields
            ->mapWithKeys(fn ($field) => [$field->id => $field->label === 'Father’s name' ? 'ABDUL  Hasan' : 'Barishal'])->all();

        $this->travelTo('2027-01-10 05:00:00');
        $this->actingAs($user)->post('/en/affiliate/dashboard/leads', ['programme' => 'ambassador', 'name' => 'Md Rafi Hasan', 'phone' => '01712-345678',
            'level' => 'undergraduate', 'course' => 'B.Sc in Computer Science & Engineering (CSE)', 'answers' => $answers])->assertSessionHasNoErrors();
        $this->assertSame(1, AffiliateLead::count());

        $this->assertSame(Record::MATCHED, $this->match($this->record()));
    }

    public function test_anything_less_goes_to_a_person_with_the_reason(): void
    {
        $cases = [
            'no father' => [['father' => null], [], 'medium'],
            'another father' => [['father' => 'Karim Mia'], [], 'medium'],
            'near name' => [['name' => 'Md Rafi Hassan'], [], 'medium'],
            'phone only' => [['name' => 'Someone Else'], [], 'low'],
            'another phone' => [['phone' => '01999999999'], [], 'low'],
            'no submission date' => [[], ['submitted_at' => null], 'no_submission_date'],
        ];
        foreach ($cases as $case => [$lead, $record, $reason]) {
            AffiliateLead::query()->delete();
            Record::query()->delete();
            $lead = $this->lead($lead);
            $record = $this->record($record);
            $this->assertSame(Record::PENDING, $this->match($record), $case);
            $this->assertSame([$reason, [$lead->id]], [$record->review()->first()->review_reason, $record->review()->first()->candidate_lead_ids], $case);
        }
        $this->assertSame(0, Mapping::count());
    }

    public function test_phone_alone_never_links_even_if_the_rules_say_high(): void
    {
        config(['ugvos.matching.rules.phone_only.confidence' => 'high']);
        $this->lead(['name' => 'Someone Else']);

        $this->assertSame(Record::PENDING, $this->match($this->record()));
        $this->assertSame(0, Mapping::count());
    }

    public function test_leads_that_cannot_have_brought_the_applicant_do_not_match(): void
    {
        $record = $this->record();
        $late = $this->lead(['created_at' => '2027-01-16 00:00:00']);
        $this->assertSame(Record::UNMATCHED, $this->match($record));
        $this->assertStringContainsString('after the application', $record->fresh()->match_note);

        $late->delete();
        $this->lead(['programme' => 'kingston-ambassador']);
        $this->lead(['status' => AffiliateLead::CANCELLED]);
        $this->assertSame(Record::UNMATCHED, $this->match($record));

        $this->lead();
        $this->assertSame(Record::UNMATCHED, $this->match($this->record(['application_status' => 'rejected'])));
        $this->assertSame(0, Mapping::count());
    }

    public function test_conflicts_are_never_settled_by_themselves(): void
    {
        // Two PRs sent the same person.
        $first = $this->lead();
        $second = $this->lead(['phone' => '01811111111']);
        $record = $this->record();
        $this->assertSame(Record::CONFLICT, $this->match($record));
        $this->assertSame('several_leads', $record->review()->first()->review_reason);

        // The same person applied twice.
        $second->delete();
        $twin = $this->record();
        $this->assertSame(Record::CONFLICT, $this->match($record));
        $this->assertSame('duplicate_application', $record->review()->first()->review_reason);

        // The lead already belongs to another admission.
        $this->service()->confirm($record, $first, $this->admin(), 'Checked by phone');
        $this->assertSame(Record::CONFLICT, $this->match($twin));
        $this->assertSame('lead_taken', $twin->review()->first()->review_reason);
        $this->assertSame(1, Mapping::count());
    }

    public function test_a_blocked_pr_is_not_credited_without_a_person(): void
    {
        $lead = $this->lead();
        $lead->affiliate->forceFill(['blocked_at' => now()])->save();
        $this->assertTrue($lead->affiliate->fresh()->isBlocked());

        $record = $this->record();
        $this->assertSame(Record::PENDING, $this->match($record));
        $this->assertSame('pr_blocked', $record->review()->first()->review_reason);
    }

    // ---- Attribution --------------------------------------------------------

    public function test_one_admission_and_one_lead_can_be_linked_once(): void
    {
        [$first, $second] = [$this->lead(), $this->lead(['phone' => '01811111111'])];
        [$record, $other] = [$this->record(), $this->record()];
        $this->service()->confirm($record, $first, $this->admin(), 'ok');

        foreach ([[$record, $second], [$other, $first]] as [$admission, $lead]) {
            try {
                $this->service()->confirm($admission, $lead, $this->admin(), 'again');
                $this->fail('A second link was made.');
            } catch (DomainException) {
            }
        }

        // The database refuses it too.
        $this->expectException(UniqueConstraintViolationException::class);
        Mapping::sole()->replicate()->fill(['affiliate_lead_id' => $second->id])->save();
    }

    public function test_a_late_lead_cannot_be_confirmed_by_hand(): void
    {
        $lead = $this->lead(['created_at' => '2027-01-16 00:00:00']);
        $this->expectException(DomainException::class);
        $this->service()->confirm($this->record(), $lead, $this->admin(), 'please');
    }

    public function test_a_final_paid_admission_moves_the_lead_on_but_pays_nothing(): void
    {
        $lead = $this->lead();
        $record = $this->record();
        $this->match($record);

        // Approved but not fully paid: still waiting.
        $record->update(['application_status' => 'approved', 'ugvos_student_id' => 'S-101', 'admitted_on' => '2027-01-18', 'payment_status' => 'partial', 'first_installment_paid' => true]);
        $this->match($record);
        $this->assertSame(['S-101', 'attributed'], [Mapping::sole()->ugvos_student_id, Mapping::sole()->attribution_status]);
        $this->assertSame(['The admission fee is not fully paid.'], $this->service()->missingConditions($record, $lead));

        $record->update(['payment_status' => 'paid']);
        $this->match($record);
        $this->match($record);
        $lead->refresh();
        $this->assertSame('eligible', Mapping::sole()->attribution_status);
        $this->assertSame([AffiliateLead::ADMITTED, '2027-01-18', null], [$lead->status, $lead->confirmed_on->toDateString(), $lead->admitted_by]);
        $this->assertSame([null, 0], [$lead->paid_at, $lead->affiliate->balanceMinor()]);
        $this->assertSame(['linked_automatically', 'student_id', 'eligible'], AdmissionMatchEvent::orderBy('id')->pluck('action')->all());

        // Cancelled in UGVOS: the lead goes back, and the link stays for a person to see.
        $record->update(['application_status' => 'cancelled']);
        $this->match($record);
        $this->assertSame(['attention', AffiliateLead::PENDING], [Mapping::sole()->attribution_status, $lead->fresh()->status]);
    }

    public function test_a_verified_reward_is_never_undone_by_the_integration(): void
    {
        $lead = $this->lead();
        $record = $this->record(['application_status' => 'approved', 'admitted_on' => '2027-01-18', 'payment_status' => 'paid', 'first_installment_paid' => true]);
        $this->match($record);
        $lead->refresh()->update(['status' => AffiliateLead::PAID, 'reward_minor' => 100000]);

        $record->update(['application_status' => 'cancelled']);
        $this->match($record);
        $this->assertSame(['attention', AffiliateLead::PAID], [Mapping::sole()->attribution_status, $lead->fresh()->status]);

        $this->expectException(DomainException::class);
        $this->service()->unlink($record, $this->admin(), 'wrong');
    }

    public function test_the_admission_offices_own_confirmation_stands(): void
    {
        $office = $this->admin();
        $lead = $this->lead(['status' => AffiliateLead::ADMITTED, 'admitted_by' => $office->id, 'confirmed_on' => '2027-01-17']);
        $record = $this->record();
        $this->match($record);
        $this->service()->unlink($record, $office, 'wrong person');

        $this->assertSame(AffiliateLead::ADMITTED, $lead->fresh()->status);
        // The removed lead does not come back by itself.
        $this->assertSame(Record::UNMATCHED, $this->match($record));
        $this->assertSame(0, Mapping::count());
    }

    public function test_after_a_rejection_a_person_chooses_the_next_lead(): void
    {
        $wrong = $this->lead(['name' => 'Someone Else']);
        $record = $this->record();
        $this->match($record);
        $this->service()->reject($record, $wrong, $this->admin(), 'Not the same person');

        $right = $this->lead(['phone' => '01712345678']);
        $this->assertSame(Record::PENDING, $this->match($record));
        $this->assertSame([$right->id], $record->review()->first()->candidate_lead_ids);
        $this->assertNotNull($wrong->fresh());
    }

    public function test_the_audit_log_cannot_be_changed(): void
    {
        AdmissionMatchEvent::record('1', 'remark', null, $this->admin(), 'note');
        $this->expectException(LogicException::class);
        AdmissionMatchEvent::sole()->update(['remarks' => 'other']);
    }

    // ---- Synchronization ----------------------------------------------------

    public function test_a_run_reads_every_page_and_repeats_safely(): void
    {
        $lead = $this->lead();
        Http::fake(function (Request $request) {
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer secret-token'));

            return isset($request['cursor'])
                ? $this->page([$this->row(['application_id' => '2', 'phone' => '01900000000', 'applicant_name' => 'Mita', 'father_name' => 'Kamal'])])
                : $this->page([$this->row(), ['application_id' => '9', 'application_status' => 'nonsense']], 'next');
        });

        $this->sync();
        $log = UgvosSyncLog::sole();
        $this->assertSame([UgvosSyncLog::SUCCESS, 3, 2, 1, 1, 1], [$log->status, $log->records_fetched, $log->records_created, $log->records_invalid, $log->records_matched, $log->records_unmatched]);
        $record = Record::firstWhere('ugvos_application_id', '1');
        $this->assertSame(['01712345678', '2027-01-15 04:00:00'], [$record->normalized_phone, $record->submitted_at->toDateTimeString()]);
        $this->assertSame($lead->id, $record->mapping->affiliate_lead_id);

        $this->sync();
        $again = UgvosSyncLog::latest('id')->first();
        $this->assertSame([0, 0], [$again->records_created, $again->records_updated]);
        $this->assertSame('2027-01-20T11:50:00+06:00', $again->updated_since); // ten minutes before the last run's end
        $this->assertSame([2, 1, 1], [Record::count(), Mapping::count(), AdmissionMatchEvent::count()]);
    }

    public function test_an_older_copy_does_not_replace_a_newer_one(): void
    {
        Http::fakeSequence()
            ->pushResponse($this->page([$this->row(['student_id' => 'S-1', 'updated_at' => '2027-01-19T10:00:00+06:00'])]))
            ->pushResponse($this->page([$this->row(['student_id' => null, 'updated_at' => '2027-01-18T10:00:00+06:00'])]));
        $this->sync();
        $this->sync();
        $this->assertSame('S-1', Record::sole()->ugvos_student_id);
    }

    public function test_a_lead_sent_after_the_copy_still_finds_its_admission(): void
    {
        Http::fake(fn () => $this->page([$this->row()]));
        $this->sync();
        $this->assertSame(Record::UNMATCHED, Record::sole()->match_status);

        $lead = $this->lead();
        $lead->forceFill(['updated_at' => now()])->saveQuietly();
        $this->travel(1)->minutes();
        $this->sync();
        $this->assertSame(Record::MATCHED, Record::sole()->match_status);
    }

    public function test_a_temporary_failure_is_tried_again_from_the_same_page(): void
    {
        Http::fakeSequence()->pushResponse($this->page([$this->row()], 'next'))->pushStatus(503)
            ->pushResponse($this->page([$this->row(['application_id' => '2'])]));

        try {
            $this->sync();
            $this->fail('The job should be retried.');
        } catch (UgvosApiException $error) {
            $this->assertTrue($error->temporary);
        }
        $log = UgvosSyncLog::sole();
        $this->assertSame([UgvosSyncLog::RUNNING, 'next'], [$log->status, $log->cursor]);
        $this->assertStringNotContainsString('secret', $log->error_summary);

        $this->sync();
        $this->assertSame(UgvosSyncLog::SUCCESS, UgvosSyncLog::sole()->status);
        $this->assertSame(2, Record::count());
        Http::assertSent(fn (Request $request) => ($request['cursor'] ?? null) === 'next');
    }

    public function test_a_refused_token_ends_the_run_and_leaves_leads_alone(): void
    {
        $lead = $this->lead();
        Http::fake(fn () => Http::response(['success' => false], 401));
        try {
            SyncUgvosAdmissions::dispatchSync();
        } catch (UgvosApiException) {
        }
        $this->assertSame([UgvosSyncLog::FAILED, 'UGVOS refused the API token.'], [UgvosSyncLog::sole()->status, UgvosSyncLog::sole()->error_summary]);
        $this->assertSame(AffiliateLead::PENDING, $lead->fresh()->status);
    }

    public function test_two_runs_never_overlap(): void
    {
        $lock = Cache::lock('ugvos-admission-sync', 60);
        $this->assertTrue($lock->get());
        $this->sync();
        $this->assertSame(0, UgvosSyncLog::count());
        $lock->release();
    }

    public function test_an_admission_deleted_in_ugvos_is_noticed_and_the_lead_stays(): void
    {
        $lead = $this->lead();
        $deleted = false;
        Http::fake(function (Request $request) use (&$deleted) {
            return match (true) {
                str_ends_with($request->url(), '/admissions/1') => Http::response(['success' => false], 404),
                default => $this->page($deleted ? [] : [$this->row()]),
            };
        });
        $this->sync();
        $deleted = true;
        $this->travel(25)->hours();
        $this->sync();

        $this->assertNotNull(Record::sole()->missing_at);
        $this->assertSame('attention', Mapping::sole()->attribution_status);
        $this->assertNotNull($lead->fresh());
    }

    public function test_production_refuses_plain_http(): void
    {
        config(['ugvos.base_url' => 'http://ugvos.test']);
        $this->app->detectEnvironment(fn () => 'production');
        $this->expectExceptionMessage('https://');
        app(UgvosClient::class)->admissions([]);
    }

    // ---- Admin pages --------------------------------------------------------

    public function test_only_staff_with_the_permission_open_the_pages(): void
    {
        $record = $this->record();
        $url = '/admin/admission-integration';

        $this->actingAs($this->staff([]))->get($url)->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('Admission Integration');

        // Looking is not deciding: phones stay masked and nothing can be changed.
        $viewer = $this->staff(['view_any_ugvos_admission_record']);
        $this->lead(['father' => null]);
        $this->match($record);
        $this->actingAs($viewer)->get($url)->assertOk()->assertSee('017*****678')->assertDontSee('01712345678');
        $this->get("{$url}/{$record->id}")->assertOk()->assertSee('017*****678')->assertDontSee('01712345678');
        Livewire::test(ListAdmissions::class)->assertActionHidden('sync');
        Livewire::test(ViewAdmission::class, ['record' => $record->id])->assertActionHidden('confirmMatch')->assertActionHidden('remark');

        // A PR has no way in.
        $pr = AffiliateLead::first()->affiliate->user;
        $this->assertFalse($pr->allowedTo('viewAny', Record::class));
        $this->assertNotSame(200, $this->actingAs($pr)->get($url)->status());

        $this->assertContains('update_ugvos_admission_record', Role::firstWhere('name', 'consultancy_director')->permissions->pluck('name'));
    }

    public function test_the_list_has_figures_tabs_and_a_sync_button(): void
    {
        Queue::fake();
        $this->lead();
        $this->match($linked = $this->record());
        $this->lead(['phone' => '01811111111', 'name' => 'Mita Rani', 'father' => null]);
        $this->match($pending = $this->record(['normalized_phone' => '01811111111', 'applicant_name' => 'Mita Rani']));
        $this->match($none = $this->record(['normalized_phone' => '01500000000', 'applicant_name' => 'Nobody', 'program' => 'Law']));
        $this->actingAs($this->admin());

        $this->get('/admin/admission-integration')->assertOk()->assertSee('Not synchronized yet.')
            ->assertSeeInOrder(['UGVOS applications synced', 'Automatically matched', 'Pending verification', 'Unmatched applications', 'Conflicted applications', 'Verified admissions', 'Incentive eligible admissions'])
            ->assertSee('Review')->assertSee('View details');
        foreach (['automatic' => $linked, 'pending' => $pending, 'unmatched' => $none] as $tab => $record) {
            Livewire::test(ListAdmissions::class)->set('activeTab', $tab)->assertCanSeeTableRecords([$record])->assertCountTableRecords(1);
        }
        Livewire::test(ListAdmissions::class)->set('activeTab', 'conflicts')->assertCountTableRecords(0);
        Livewire::test(ListAdmissions::class)->searchTable('+8801811111111')->assertCountTableRecords(1);
        Livewire::test(ListAdmissions::class)->searchTable('0181')->assertCountTableRecords(0);

        Livewire::test(ListAdmissions::class)->callAction('sync');
        Queue::assertPushed(SyncUgvosAdmissions::class, fn (SyncUgvosAdmissions $job) => $job->type === 'manual' && $job->userId === auth()->id());
    }

    public function test_staff_confirm_and_remove_a_match_with_a_remark(): void
    {
        $lead = $this->lead(['father' => null]);
        $record = $this->record();
        $this->match($record);
        $this->actingAs($admin = $this->admin());

        $page = fn () => Livewire::test(ViewAdmission::class, ['record' => $record->id]);
        $page()->assertSee($lead->reference)->assertSee('Md Rafi Hasan (same)')->assertSee('before the application')
            ->assertActionHidden('unlink')
            ->callAction('confirmMatch', ['lead' => $lead->id, 'remarks' => ''])->assertHasActionErrors(['remarks' => 'required']);
        $page()->callAction('confirmMatch', ['lead' => $lead->id, 'remarks' => 'Called the father'])->assertHasNoActionErrors();

        $mapping = Mapping::sole();
        $this->assertSame(['manual', 'verified', $admin->id], [$mapping->match_method, $mapping->verification_status, $mapping->verified_by]);
        $page()->assertSee('Called the father')->assertSee('The admission is not approved in UGVOS.')->assertActionHidden('confirmMatch');

        $page()->callAction('unlink', ['remarks' => 'Wrong person'])->assertHasNoActionErrors();
        $this->assertSame(0, Mapping::count());
        $this->assertSame(['linked_manually', 'unlinked'], AdmissionMatchEvent::where('user_id', $admin->id)->orderBy('id')->pluck('action')->all());

        // Rejecting works from the page too.
        $other = $this->lead(['name' => 'Someone Else']);
        $this->match($record);
        $page()->callAction('rejectCandidate', ['lead' => $other->id, 'remarks' => 'No'])->assertHasNoActionErrors();
        $this->assertSame(Record::UNMATCHED, $record->fresh()->match_status);
        $page()->callAction('remark', ['remarks' => 'Closed'])->assertSee('Closed');
    }

    // ---- Helpers ------------------------------------------------------------

    private function lead(array $values = []): AffiliateLead
    {
        $father = array_key_exists('father', $values) ? $values['father'] : 'Abdul Hasan';
        $created = $values['created_at'] ?? '2027-01-10 05:00:00';
        unset($values['father'], $values['created_at']);

        $lead = Affiliate::enrol(User::factory()->create(['role' => User::AFFILIATE]))->leads()->create($values + [
            'programme' => 'ambassador', 'name' => 'Md Rafi Hasan', 'phone' => '01712345678', 'interest' => 'B.Sc in CSE',
            'status' => AffiliateLead::PENDING,
            'answers' => $father ? ['f1' => ['label' => 'Father’s name', 'type' => 'text', 'value' => $father]] : null,
        ]);
        $lead->forceFill(['created_at' => $created, 'updated_at' => $created])->saveQuietly();

        return $lead;
    }

    private function record(array $values = []): Record
    {
        return Record::create($values + [
            'ugvos_application_id' => (string) (1000 + ++$this->number), 'applicant_name' => 'Md. Rafi Hasan', 'normalized_phone' => '01712345678',
            'father_name' => 'Abdul Hasan', 'program' => 'B.Sc in CSE', 'application_status' => 'pending', 'submitted_at' => '2027-01-15 04:00:00',
        ]);
    }

    private function row(array $values = []): array
    {
        return $values + [
            'application_id' => '1', 'application_code' => 'A-1', 'applicant_name' => 'Md Rafi Hasan', 'phone' => '+8801712345678',
            'father_name' => 'Abdul Hasan', 'department' => 'CSE', 'program' => 'B.Sc in CSE', 'application_status' => 'pending',
            'payment_status' => null, 'first_installment_paid' => null, 'student_id' => null, 'admitted_on' => null,
            'submitted_at' => '2027-01-15T10:00:00+06:00', 'updated_at' => '2027-01-15T10:00:00+06:00',
        ];
    }

    private function page(array $rows, ?string $next = null)
    {
        return Http::response(['success' => true, 'data' => $rows, 'meta' => [
            'next_cursor' => $next, 'has_more' => $next !== null, 'last_synced_at' => '2027-01-20T12:00:00+06:00',
        ]]);
    }

    private function match(Record $record): string
    {
        app(AdmissionMatcher::class)->forgetLeads();

        return app()->make(AdmissionMatcher::class)->match($record->refresh());
    }

    private function sync(): void
    {
        (new SyncUgvosAdmissions)->handle(app(AdmissionSync::class));
    }

    private function service(): AdmissionAttribution
    {
        return app(AdmissionAttribution::class);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ADMIN]);
    }

    private function staff(array $permissions): User
    {
        $role = Role::create(['name' => 'desk'.++$this->number, 'display_name' => 'Desk', 'group' => Role::DASHBOARD]);
        $role->permissions()->sync(Permission::whereIn('name', [User::ACCESS_PANEL, ...$permissions])->pluck('id'));

        return User::factory()->create(['role' => User::ADMIN, 'role_id' => $role->id]);
    }
}

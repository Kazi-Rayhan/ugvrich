<?php

namespace Tests\Feature;

use App\Filament\Resources\AdmissionIntegration\Pages\ListAdmissions;
use App\Filament\Resources\AdmissionIntegration\Pages\ViewAdmission;
use App\Filament\Resources\AdmissionIntegration\Widgets\SyncProgress;
use App\Filament\Resources\AdmissionSyncRuns\AdmissionSyncRunResource;
use App\Filament\Resources\AdmissionSyncRuns\Pages\ViewAdmissionSyncRun;
use App\Filament\Resources\AdmissionSyncRuns\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\AffiliateLeads\Pages\EditAffiliateLead;
use App\Filament\Resources\AffiliateLeads\Pages\ListAffiliateLeads;
use App\Models\AdmissionMatchEvent;
use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\Permission;
use App\Models\PrAdmissionMapping as Mapping;
use App\Models\Role;
use App\Models\UgvosAdmissionRecord as Record;
use App\Models\UgvosSyncItem;
use App\Models\UgvosSyncLog;
use App\Models\User;
use App\Services\Ugvos\AdmissionAttribution;
use App\Services\Ugvos\AdmissionMatcher;
use App\Services\Ugvos\AdmissionSync;
use App\Services\Ugvos\LeadTimeReport;
use App\Services\Ugvos\UgvosClient;
use App\Support\BangladeshPhone;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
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
        config(['ugvos.base_url' => 'https://ugvos.test', 'ugvos.token' => 'secret-token']);
        Http::preventStrayRequests();
        Sleep::fake();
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
        $this->assertStringContainsString('at least 12 hours before', $record->fresh()->match_note);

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

    public function test_a_lead_must_be_12_hours_older_than_the_application(): void
    {
        // Bangladesh time, as the application runs on. The last two have a date only: the day before is enough.
        foreach ([
            ['2027-01-14 22:00:00', '2027-01-15 10:00:00', Record::MATCHED],
            ['2027-01-14 21:59:00', '2027-01-15 10:00:00', Record::MATCHED],
            ['2027-01-14 22:00:01', '2027-01-15 10:00:00', Record::UNMATCHED],
            ['2027-01-14 22:01:00', '2027-01-15 10:00:00', Record::UNMATCHED],
            ['2027-01-15 11:00:00', '2027-01-15 10:00:00', Record::UNMATCHED],
            ['2027-01-15 09:00:00', '2027-01-15 10:00:00', Record::UNMATCHED],
            ['2027-01-14 23:00:00', '2027-01-15 00:00:00', Record::MATCHED],
            ['2027-01-15 00:00:00', '2027-01-15 00:00:00', Record::UNMATCHED],
        ] as [$registered, $applied, $expected]) {
            AffiliateLead::query()->delete();
            Record::query()->delete();
            $this->lead(['created_at' => $registered]);
            $this->assertSame($expected, $this->match($this->record(['submitted_at' => $applied])), "$registered, $applied");
        }
    }

    public function test_a_very_new_lead_is_not_looked_up_yet(): void
    {
        $this->lead(['created_at' => now()->subHours(11)]);
        $this->fakeUgvosWith([]);
        $this->sync();
        $this->assertSame([], $this->asked());

        $this->travel(1)->hours();
        $this->sync();
        $this->assertSame([['01712345678']], $this->asked());
    }

    public function test_a_late_lead_cannot_be_confirmed_by_hand(): void
    {
        $lead = $this->lead(['created_at' => '2027-01-14 16:01:00']); // 11 hours 59 minutes
        $record = $this->record();
        $this->match($record);
        $this->actingAs($this->admin());

        // Unmatched: there is nothing to confirm.
        $page = fn () => Livewire::test(ViewAdmission::class, ['record' => $record->id]);
        $page()->assertSee('not registered at least 12 hours before the application')->assertActionHidden('confirmMatch');

        // Beside a good lead it is listed; the form says why it cannot be chosen, and the service refuses it whoever asks.
        $this->lead(['father' => null]);
        $this->assertSame(Record::PENDING, $this->match($record));
        $page()
            ->callAction('confirmMatch', ['lead' => $lead->id, 'remarks' => 'please'])
            ->assertHasActionErrors(['lead' => AdmissionAttribution::TOO_LATE]);
        $this->assertSame(0, Mapping::count());
        $this->expectException(DomainException::class);
        $this->service()->confirm($record, $lead, auth()->user(), 'please');
    }

    public function test_a_person_confirms_an_automatic_match(): void
    {
        $lead = $this->lead();
        $record = $this->record();
        $this->match($record);
        $this->actingAs($admin = $this->admin());
        $page = fn () => Livewire::test(ViewAdmission::class, ['record' => $record->id]);

        $page()->assertActionVisible('confirmMatch')->callAction('confirmMatch', ['remarks' => 'Checked'])->assertHasNoActionErrors();
        $mapping = Mapping::sole();
        $this->assertSame([$lead->id, 'verified', $admin->id], [$mapping->affiliate_lead_id, $mapping->verification_status, $mapping->verified_by]);
        $page()->assertActionHidden('confirmMatch')->assertSee('Checked')->assertSee('Confirmed by '.$admin->name);

        // The 12 hours hold here too, without touching the link.
        $mapping->update(['verification_status' => Mapping::AUTOMATIC, 'verified_by' => null, 'verified_at' => null]);
        $lead->forceFill(['created_at' => '2027-01-15 03:00:00'])->saveQuietly();
        $page()->callAction('confirmMatch', ['remarks' => 'Again'])->assertNotified('Not changed');
        $this->assertSame('automatic', Mapping::sole()->verification_status);
    }

    public function test_the_page_shows_what_the_reward_waits_for_and_links_to_ugvos(): void
    {
        $lead = $this->lead();
        $record = $this->record(['payment_status' => 'partial', 'admitted_on' => '2027-01-18']);
        $this->match($record);
        $this->actingAs($this->admin());
        $page = fn () => Livewire::test(ViewAdmission::class, ['record' => $record->id]);

        $page()->assertSee('Admission not complete')->assertSeeInOrder(['Admission approved', 'Pending', 'Not yet', '18 Jan 2027', 'Complete', 'applied 15 Jan 2027'])
            ->assertDontSee('Admission fee paid in full')->assertDontSee('towards the first instalment')
            ->assertActionHasUrl('openInUgvos', "https://ugvos.test/dashboard/admissions/{$record->ugvos_application_id}")->assertActionHidden('openLedger');
        $this->assertSame(['The admission is not approved in UGVOS.'], $this->service()->missingConditions($record, $lead));

        $record->update(['application_status' => 'approved', 'ugvos_student_id' => 'S 1']);
        $this->match($record);
        $page()->assertSee('Ready to verify')->assertDontSee('Admission not complete')->assertDontSee('Not yet')->assertActionHasUrl('openLedger', 'https://ugvos.test/dashboard/students/ledger?search=S+1');
    }

    public function test_the_12_hours_do_not_touch_an_existing_link(): void
    {
        $lead = $this->lead();
        $record = $this->record();
        $this->match($record);
        $before = Mapping::sole()->getAttributes();

        $lead->forceFill(['created_at' => '2027-01-15 03:00:00'])->saveQuietly();
        app(AdmissionSync::class)->rematchAll();
        $this->assertSame(Record::MATCHED, $this->match($record->fresh()));
        $this->assertSame($before, Mapping::sole()->getAttributes());
    }

    public function test_ugvos_times_are_compared_in_bangladesh_time(): void
    {
        $this->assertSame('Asia/Dhaka', config('app.timezone'));
        // 04:00 UTC is 10:00 in Bangladesh: no six hours more or less.
        $this->fakeUgvosWith([$this->row(['submitted_at' => '2027-01-15T04:00:00+00:00'])]);
        $lead = $this->lead(['created_at' => '2027-01-14 22:01:00']);
        $this->sync();
        $this->assertSame('2027-01-15 10:00:00', Record::sole()->submitted_at->toDateTimeString());
        $this->assertSame('unmatched', UgvosSyncItem::sole()->status);

        $lead->forceFill(['created_at' => '2027-01-14 22:00:00', 'updated_at' => now()->addMinute()])->saveQuietly();
        $this->sync();
        $this->assertSame($lead->id, Mapping::sole()->affiliate_lead_id);
    }

    public function test_the_dry_run_shows_old_lead_times_and_changes_nothing(): void
    {
        // Saved in UTC before the change on 14 January, 6 pm: really 11:00, so 11 hours before the application.
        $old = $this->lead(['created_at' => '2027-01-14 05:00:00']);
        $new = $this->lead(['created_at' => '2027-01-14 18:30:00', 'phone' => '01811111111', 'name' => 'Mita']);
        $record = $this->record(['submitted_at' => '2027-01-14 22:00:00']);
        // Linked before, although really too late.
        $linked = $this->lead(['created_at' => '2027-01-13 05:00:00', 'phone' => '01900000000', 'name' => 'Rina']);
        $this->match($this->record(['submitted_at' => '2027-01-13 20:00:00', 'normalized_phone' => '01900000000', 'applicant_name' => 'Rina']));
        $all = fn () => array_map(fn (string $table) => DB::table($table)->orderBy('id')->get()->toJson(),
            ['affiliate_leads', 'ugvos_admission_records', 'pr_admission_mappings', 'admission_match_reviews', 'admission_match_events']);
        $before = $all();

        $report = app(LeadTimeReport::class)->make(now()->setDateTime(2027, 1, 14, 18, 0));
        $this->assertSame([[$old->reference, '2027-01-14 05:00:00', '2027-01-14 11:00:00'], [$linked->reference, '2027-01-13 05:00:00', '2027-01-13 11:00:00']],
            array_map(fn (array $row) => array_slice($row, 0, 3), $report['leads']));
        $this->assertNotContains($new->reference, array_column($report['leads'], 0));
        $this->assertSame([[$record->ugvos_application_id, '2027-01-14 22:00:00', 'Unmatched', Record::MATCH_STATUSES['matched'], 'Unmatched', $old->reference]], $report['admissions']);
        $this->assertSame(['12 hours or more', 'less than 12 hours'], array_slice($report['linked'][0], 3));

        $this->artisan('ugvos:lead-times', ['--utc-before' => '2027-01-14 18:00'])->expectsOutputToContain('Dry run: nothing is changed.')->assertSuccessful();
        $this->artisan('ugvos:lead-times')->expectsOutputToContain('Without --utc-before')->assertSuccessful();
        $this->artisan('ugvos:lead-times', ['--utc-before' => 'soonish?'])->assertFailed();
        $this->assertSame($before, $all());
    }

    public function test_an_approved_admission_moves_the_lead_on_but_pays_nothing(): void
    {
        $lead = $this->lead();
        $record = $this->record();
        $this->match($record);

        // Pending, though fully paid: still waiting.
        $record->update(['ugvos_student_id' => 'S-101', 'admitted_on' => '2027-01-18', 'payment_status' => 'paid', 'first_installment_paid' => true]);
        $this->match($record);
        $this->assertSame(['S-101', 'attributed'], [Mapping::sole()->ugvos_student_id, Mapping::sole()->attribution_status]);
        $this->assertSame(['The admission is not approved in UGVOS.'], $this->service()->missingConditions($record, $lead));

        $record->update(['application_status' => 'approved', 'payment_status' => 'unpaid', 'first_installment_paid' => false]);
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

    public function test_payments_do_not_matter_but_the_other_conditions_do(): void
    {
        $approved = ['application_status' => 'approved', 'admitted_on' => '2027-01-18'];
        $ends = fn (?string $day) => AffiliateProgramme::firstWhere('slug', 'ambassador')->update(['ends_on' => $day]);
        foreach ([
            'fee unpaid' => [['payment_status' => 'unpaid', 'first_installment_paid' => true], true],
            'instalment unpaid' => [['payment_status' => 'paid', 'first_installment_paid' => false], true],
            'both unpaid' => [['payment_status' => 'unpaid', 'first_installment_paid' => false], true],
            'nothing on the ledger' => [[], true],
            'pending' => [['application_status' => 'pending', 'payment_status' => 'paid', 'first_installment_paid' => true], false],
            'rejected' => [['application_status' => 'rejected'], false],
            'no admission date' => [['admitted_on' => null], false],
            'exactly 12 hours' => [['submitted_at' => '2027-01-10 17:00:00'], true],
            'a second less' => [['submitted_at' => '2027-01-10 16:59:59'], false],
            'more than 12 hours' => [['submitted_at' => '2027-01-13 05:00:00'], true],
            'date only, the next day' => [['submitted_at' => '2027-01-11 00:00:00'], true],
            'no application time' => [['submitted_at' => null], false],
            'on the last day' => [[], true, '2027-01-18'],
            'after the end' => [[], false, '2027-01-17'],
        ] as $case => $row) {
            [$values, $eligible] = $row;
            $ends($row[2] ?? null);
            AffiliateLead::query()->delete();
            Record::query()->delete();
            $lead = $this->lead();
            $record = $this->record();
            $this->match($record);
            $record->update($values + $approved);
            $this->match($record->fresh());

            $this->assertSame($eligible, Mapping::sole()->attribution_status === Mapping::ELIGIBLE, $case);
            $this->assertSame($eligible ? AffiliateLead::ADMITTED : AffiliateLead::PENDING, $lead->fresh()->status, $case);
            $this->assertSame($eligible, $this->service()->rewardProblems($lead->fresh()) === [], $case);
            $this->assertSame(0, $lead->affiliate->balanceMinor(), $case);
        }

        // Not linked and no application time: a person decides.
        AffiliateLead::query()->delete();
        Record::query()->delete();
        $this->lead();
        $this->assertSame(Record::PENDING, $this->match($this->record(['submitted_at' => null] + $approved)));
    }

    public function test_verifying_needs_the_conditions_and_pays_once_without_payment(): void
    {
        $lead = $this->lead();
        $partner = $lead->affiliate;
        $partner->update(['verified_at' => now()]);
        $this->actingAs($this->admin());
        $verify = fn () => Livewire::test(ListAffiliateLeads::class)->callTableAction('verify', $lead, ['confirmed_on' => '2027-01-18', 'reward' => 1000]);
        $edit = fn () => Livewire::test(EditAffiliateLead::class, ['record' => $lead->id])
            ->fillForm(['status' => AffiliateLead::PAID, 'reward_minor' => '1000', 'confirmed_on' => '2027-01-18'])->call('save');
        $refused = function (string $why) use ($edit, $lead, $partner): void {
            $this->assertStringContainsString($why, implode(' ', $this->service()->rewardProblems($lead->fresh())));
            Livewire::test(ListAffiliateLeads::class)->assertCanNotSeeTableRecords([$lead])->set('activeTab', 'waiting')->assertCanSeeTableRecords([$lead])
                ->assertTableActionHidden('verify', $lead);
            $edit()->assertHasFormErrors(['status']);
            $this->assertNotSame(AffiliateLead::PAID, $lead->fresh()->status);
            $this->assertSame(0, $partner->balanceMinor());
        };

        $refused('not matched');
        $record = $this->record();
        $this->match($record);
        $refused('not approved');
        $record->update(['application_status' => 'approved', 'admitted_on' => '2027-01-18', 'payment_status' => 'unpaid', 'first_installment_paid' => false, 'submitted_at' => '2027-01-10 16:59:00']);
        $refused('12 hours');

        // Exactly enough, and nothing paid.
        $record->update(['submitted_at' => '2027-01-10 17:00:00']);
        $this->match($record);
        $this->assertSame(0, $partner->balanceMinor());
        Livewire::test(ListAffiliateLeads::class)->assertCanSeeTableRecords([$lead])->assertSee('Ready to verify');

        // The credit fails half way: nothing of it stays.
        $fails = true;
        AdmissionMatchEvent::creating(function (AdmissionMatchEvent $event) use (&$fails): void {
            throw_if($fails && $event->action === 'rewarded', 'RuntimeException', 'disk full');
        });
        $verify()->assertNotified('Something went wrong: nothing was verified and no reward was added');
        $this->assertSame([AffiliateLead::ADMITTED, null, 0, 'ready'], [$lead->fresh()->status, $lead->fresh()->paid_at, $partner->balanceMinor(), $lead->fresh()->rewardStatus()]);
        $fails = false;

        $verify()->assertHasNoTableActionErrors();
        $page = Livewire::test(ViewAdmission::class, ['record' => $record->id]);
        $page->assertSeeInOrder(['PR reward', 'Sent'])->assertSee('Reward sent')->assertDontSee('Admission not complete');
        $this->assertSame([AffiliateLead::PAID, 100000], [$lead->fresh()->status, $partner->balanceMinor()]);

        // Again, and synchronized again: still one reward.
        $paidAt = $lead->fresh()->paid_at;
        $edit()->assertHasNoFormErrors();
        $this->match($record);
        app(AdmissionSync::class)->rematchAll();
        Livewire::test(ListAffiliateLeads::class)->set('activeTab', 'paid')->assertTableActionHidden('verify', $lead);
        $this->assertEquals([$paidAt, 100000], [$lead->fresh()->paid_at, $partner->balanceMinor()]);
        $this->assertSame(1, AdmissionMatchEvent::where('action', 'rewarded')->count());

        // Not even a withdrawn admission or an old form takes "Sent" back; cancelling does.
        $record->update(['application_status' => 'cancelled']);
        $this->match($record);
        $this->assertSame(['sent', 100000], [$lead->fresh()->rewardStatus(), $partner->balanceMinor()]);
        Livewire::test(EditAffiliateLead::class, ['record' => $lead->id])->fillForm(['status' => AffiliateLead::PENDING])->call('save')->assertHasFormErrors(['status']);
        $this->assertSame(100000, $partner->balanceMinor());
    }

    public function test_staff_can_verify_a_waiting_lead_by_hand_with_a_reason(): void
    {
        $unmatched = $this->lead(['phone' => '01900000000', 'name' => 'Mita']);
        $late = $this->lead(['created_at' => '2027-01-10 05:00:00']);
        $record = $this->record();
        $this->match($record);
        $this->actingAs($admin = $this->admin());
        $list = fn () => Livewire::test(ListAffiliateLeads::class)->set('activeTab', 'waiting');
        $data = ['confirmed_on' => '2027-01-18', 'reward' => 1000, 'remarks' => 'Seen the admission form'];

        // The PR is checked first, and a reason is needed.
        $list()->assertTableActionVisible('forceVerify', $unmatched)->assertTableActionHidden('verify', $unmatched)
            ->callTableAction('forceVerify', $unmatched, $data)->assertNotified('Verify the PR first');
        foreach ([$unmatched, $late] as $lead) {
            $lead->affiliate->update(['verified_at' => now()]);
            $list()->callTableAction('forceVerify', $lead, ['remarks' => ''] + $data)->assertHasTableActionErrors(['remarks' => 'required']);
            $this->assertSame(0, $lead->affiliate->balanceMinor());

            $list()->callTableAction('forceVerify', $lead, $data)->assertHasNoTableActionErrors();
            $this->assertSame(['sent', $admin->id, 100000], [$lead->fresh()->rewardStatus(), $lead->fresh()->verified_by, $lead->affiliate->balanceMinor()]);
            Livewire::test(ListAffiliateLeads::class)->set('activeTab', 'paid')->assertTableActionHidden('forceVerify', $lead)->assertTableActionHidden('verify', $lead);
            Livewire::test(EditAffiliateLead::class, ['record' => $lead->id])->assertSee('Verified by hand')->assertSee('Seen the admission form');
        }
        $this->assertStringContainsString('not matched', AdmissionMatchEvent::firstWhere('affiliate_lead_id', $unmatched->id)->remarks);
        Livewire::test(ViewAdmission::class, ['record' => $record->id])->assertSee('Verified by hand, reward sent')->assertSee('not approved');

        // Synchronizing changes nothing about it.
        $this->match($record);
        app(AdmissionSync::class)->rematchAll();
        $this->assertSame(['sent', 'sent', 100000], [$late->fresh()->rewardStatus(), $unmatched->fresh()->rewardStatus(), $late->affiliate->balanceMinor()]);
    }

    public function test_a_stale_status_is_put_right_when_a_page_opens(): void
    {
        $lead = $this->lead();
        $record = $this->record(['application_status' => 'approved', 'admitted_on' => '2027-01-18', 'payment_status' => 'unpaid']);
        $this->match($record);
        // As the payment rule left it on the server.
        $stale = function () use ($lead): void {
            Mapping::sole()->update(['attribution_status' => Mapping::ATTRIBUTED]);
            $lead->fresh()->update(['status' => AffiliateLead::PENDING, 'confirmed_on' => null, 'admitted_at' => null]);
        };
        $this->actingAs($this->admin());
        foreach ([
            fn () => Livewire::test(ViewAdmission::class, ['record' => $record->id]),
            fn () => Livewire::test(ListAdmissions::class)->filterTable('attribution', 'ready')->assertCanSeeTableRecords([$record]),
            fn () => Livewire::test(ListAffiliateLeads::class)->assertCanSeeTableRecords([$lead]),
        ] as $open) {
            $stale();
            $open()->assertSee('Ready to verify');
            $this->assertSame([Mapping::ELIGIBLE, AffiliateLead::ADMITTED], [Mapping::sole()->attribution_status, $lead->fresh()->status]);
        }
        $this->assertSame(0, $lead->affiliate->balanceMinor());
        Livewire::test(ListAdmissions::class)->filterTable('attribution', 'sent')->assertCanNotSeeTableRecords([$record]);
    }

    public function test_every_synchronization_applies_the_rules_to_linked_admissions_and_pays_nothing(): void
    {
        $lead = $this->lead();
        $row = $this->row(['application_status' => 'approved', 'admitted_on' => '2027-01-18', 'payment_status' => 'unpaid', 'first_installment_paid' => false]);
        $this->fakeUgvosWith([$row]);
        $this->sync();
        $this->assertSame(['eligible', AffiliateLead::ADMITTED], [Mapping::sole()->attribution_status, $lead->fresh()->status]);

        // As the old rule left it: UGVOS sends nothing new, and the next run still finds it.
        Mapping::sole()->update(['attribution_status' => Mapping::ATTRIBUTED]);
        $lead->fresh()->update(['status' => AffiliateLead::PENDING, 'confirmed_on' => null, 'admitted_at' => null]);
        $this->travel(1)->hours();
        $this->sync();
        $this->assertSame(['eligible', AffiliateLead::ADMITTED], [Mapping::sole()->attribution_status, $lead->fresh()->status]);

        // The programme ends earlier after all: not eligible any more, and it is logged.
        AffiliateProgramme::firstWhere('slug', 'ambassador')->update(['ends_on' => '2027-01-17']);
        $this->travel(25)->hours();
        $this->sync();
        $this->assertSame(['attributed', AffiliateLead::PENDING], [Mapping::sole()->attribution_status, $lead->fresh()->status]);
        $this->assertSame('not_eligible', AdmissionMatchEvent::latest('id')->first()->action);
        $this->assertSame([null, 0], [$lead->fresh()->paid_at, $lead->affiliate->balanceMinor()]);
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

    public function test_leads_are_taken_date_by_date_and_only_their_phones_are_sent(): void
    {
        // Registered out of order; three on one day, two of them with one number.
        $this->lead(['phone' => '01811111111', 'name' => 'Late', 'created_at' => '2027-01-12 05:00:00']);
        $first = $this->lead(['phone' => '+880 1712-345678', 'created_at' => '2027-01-10 05:00:00']);
        $this->lead(['phone' => '01712345678', 'name' => 'Same Number', 'created_at' => '2027-01-10 06:00:00']);
        $this->lead(['phone' => '01900000000', 'name' => 'Third', 'created_at' => '2027-01-10 07:00:00']);
        // Not looked up: another programme, closed, already linked, too old.
        $this->lead(['phone' => '01511111111', 'programme' => 'kingston-ambassador']);
        $this->lead(['phone' => '01522222222', 'status' => AffiliateLead::CANCELLED]);
        $this->lead(['phone' => '01533333333', 'created_at' => '2026-01-10 05:00:00']);
        $this->fakeUgvosWith([$this->row()]);

        $this->sync();
        $this->assertSame([['01712345678'], ['01712345678'], ['01900000000'], ['01811111111']], $this->asked());

        $run = UgvosSyncLog::sole();
        $this->assertSame([UgvosSyncLog::COMPLETED, 4, 4, 2, 0], [$run->status, $run->total_records, $run->records_processed, $run->lead_dates, $run->lead_dates_left]);
        // Two leads carry the number, so a person decides, as before.
        $this->assertSame('conflict', $run->items()->firstWhere('affiliate_lead_id', $first->id)->status);
    }

    public function test_a_lead_finds_its_admission_and_repeating_adds_nothing(): void
    {
        $lead = $this->lead();
        $other = $this->lead(['phone' => '01900000000', 'name' => 'Mita']);
        $this->fakeUgvosWith([$this->row()]);
        $this->sync();

        $run = UgvosSyncLog::sole();
        $this->assertSame([1, 1, 1, 0], [$run->records_fetched, $run->records_matched, $run->records_unmatched, $run->records_failed]);
        $this->assertSame([$lead->id, '1'], [Mapping::sole()->affiliate_lead_id, Mapping::sole()->ugvos_application_id]);
        $this->assertSame('No admission has this phone number yet.', $run->items()->firstWhere('affiliate_lead_id', $other->id)->message);
        $this->assertSame('2027-01-15 04:00:00', Record::sole()->submitted_at->utc()->toDateTimeString());

        // The linked lead is not looked up again; the open one is.
        $this->sync();
        $this->assertSame([['01712345678'], ['01900000000'], ['01900000000']], $this->asked());
        $this->assertSame([1, 1, 1], [Record::count(), Mapping::count(), AdmissionMatchEvent::count()]);
    }

    public function test_an_admission_that_comes_later_is_found_by_a_later_run(): void
    {
        $lead = $this->lead();
        $rows = [];
        $this->fakeUgvos($rows);
        $this->sync();
        $this->assertSame('unmatched', UgvosSyncItem::sole()->status);

        $rows[] = $this->row();
        $this->travel(2)->hours();
        $this->sync();
        $this->assertSame($lead->id, Mapping::sole()->affiliate_lead_id);
    }

    public function test_scheduled_runs_leave_a_lead_alone_that_was_just_looked_up(): void
    {
        $lead = $this->lead(['created_at' => '2027-01-10 05:00:00']);
        $this->lead(['phone' => '01900000000', 'created_at' => '2026-12-01 05:00:00']);
        $this->fakeUgvosWith([]);
        $scheduled = fn () => $this->sync(UgvosSyncLog::SCHEDULED);

        $scheduled();
        $this->travel(10)->minutes();
        $scheduled();
        $this->assertCount(2, $this->asked());

        // An edited lead does not wait.
        $lead->update(['phone' => '01712345679']);
        $scheduled();
        $this->assertSame(['01712345679'], $this->asked()[2]);

        // New leads after an hour, older ones after a day.
        $this->travel(61)->minutes();
        $scheduled();
        $this->assertCount(4, $this->asked());
        $this->travel(24)->hours();
        $scheduled();
        $this->assertCount(6, $this->asked());
    }

    public function test_the_other_matching_rules_still_decide(): void
    {
        $this->lead(['father' => null]);
        $late = $this->lead(['phone' => '01900000000', 'name' => 'Mita', 'created_at' => '2027-01-16 05:00:00']);
        $noPhone = $this->lead(['phone' => '0431-62345', 'name' => 'Nobody']);
        $this->fakeUgvosWith([$this->row(), $this->row(['application_id' => '2', 'phone' => '1900000000', 'applicant_name' => 'Mita'])]);
        $this->sync();

        $run = UgvosSyncLog::sole();
        $this->assertSame([0, 1, 1, 1], [$run->records_matched, $run->needReview(), $run->records_unmatched, $run->records_skipped]);
        $this->assertStringContainsString('at least 12 hours before', $run->items()->firstWhere('affiliate_lead_id', $late->id)->message);
        $this->assertSame('skipped', $run->items()->firstWhere('affiliate_lead_id', $noPhone->id)->status);
        $this->assertSame(0, Mapping::count());
    }

    public function test_an_older_copy_does_not_replace_a_newer_one(): void
    {
        $this->lead(['father' => null]);
        $rows = [$this->row(['student_id' => 'S-1', 'updated_at' => '2027-01-19T10:00:00+06:00'])];
        $this->fakeUgvos($rows);
        $this->sync();
        $rows = [$this->row(['student_id' => null, 'updated_at' => '2027-01-18T10:00:00+06:00'])];
        $this->sync();
        $this->assertSame('S-1', Record::sole()->ugvos_student_id);
    }

    public function test_linked_admissions_are_read_again_by_id(): void
    {
        $lead = $this->lead();
        $rows = [$this->row()];
        $this->fakeUgvos($rows);
        $this->sync();
        $this->travel(1)->hours();

        $rows = [$this->row(['application_status' => 'approved', 'student_id' => 'S-1', 'admitted_on' => '2027-01-18', 'payment_status' => 'paid', 'first_installment_paid' => true, 'updated_at' => '2027-01-20T12:30:00+06:00'])];
        $this->sync();
        $this->assertSame(['eligible', AffiliateLead::ADMITTED], [Mapping::sole()->attribution_status, $lead->fresh()->status]);
        Http::assertSent(fn (Request $request) => $request->data() === ['application_ids' => ['1']]);

        // Eligible ones once a day; gone from UGVOS, the link stays for a person to see.
        $rows = [];
        $this->travel(1)->hours();
        $this->sync();
        $this->assertNull(Record::sole()->missing_at);
        $this->travel(25)->hours();
        $this->sync();
        $this->assertNotNull(Record::sole()->missing_at);
        $this->assertSame('attention', Mapping::sole()->attribution_status);
        $this->assertNotNull($lead->fresh());
    }

    public function test_a_temporary_failure_goes_on_with_the_same_date(): void
    {
        $this->lead(['created_at' => '2027-01-10 05:00:00']);
        $this->lead(['phone' => '01900000000', 'name' => 'Mita', 'created_at' => '2027-01-11 05:00:00']);
        $this->lead(['phone' => '01811111111', 'name' => 'Last', 'created_at' => '2027-01-12 05:00:00']);
        $down = true;
        $this->fakeUgvosWith([$this->row()], function (Request $request) use (&$down) {
            return $down && $request['phones'] === ['01900000000'] ? Http::response(null, 503) : null;
        });

        $this->sync();
        $run = UgvosSyncLog::sole();
        $this->assertSame([UgvosSyncLog::FETCHING, '2027-01-11', 1, 2], [$run->status, $run->current_lead_date->toDateString(), $run->records_processed, $run->lead_dates_left]);
        $this->assertStringNotContainsString('secret', $run->error_summary);

        // Not again at once; and after five tries in a row the run ends.
        $this->sync();
        $this->assertCount(2, $this->asked());
        for ($try = 2; $try <= 5; $try++) {
            $this->assertTrue($run->fresh()->isActive());
            $this->travel(16)->seconds();
            $this->sync();
        }
        $this->assertSame([UgvosSyncLog::FAILED, 'UGVOS answered with status 503.'], [$run->fresh()->status, $run->fresh()->error_summary]);

        $down = false;
        app(AdmissionSync::class)->retry($run->fresh());
        $this->travel(16)->seconds();
        $this->sync();
        $this->assertSame(UgvosSyncLog::COMPLETED, UgvosSyncLog::sole()->status);
        $this->assertSame([['01712345678'], ...array_fill(0, 6, ['01900000000']), ['01811111111']], $this->asked());
    }

    public function test_a_refused_token_ends_the_run_and_a_retry_goes_on(): void
    {
        $lead = $this->lead();
        $refused = true;
        $this->fakeUgvosWith([$this->row()], function () use (&$refused) {
            return $refused ? Http::response(['success' => false], 401) : null;
        });
        $this->sync();
        $run = UgvosSyncLog::sole();
        $this->assertSame([UgvosSyncLog::FAILED, 'UGVOS refused the API token.', 'fetching'], [$run->status, $run->error_summary, $run->stage]);
        $this->assertSame(AffiliateLead::PENDING, $lead->fresh()->status);

        $refused = false;
        app(AdmissionSync::class)->retry($run);
        $this->sync();
        $this->assertSame([UgvosSyncLog::COMPLETED, 1], [UgvosSyncLog::sole()->status, UgvosSyncLog::sole()->records_matched]);
    }

    public function test_a_long_answer_is_read_page_by_page(): void
    {
        $this->lead(['father' => null]);
        Http::fake(fn (Request $request) => isset($request['after'])
            ? $this->page([$this->row(['application_id' => '2', 'applicant_name' => 'Another'])]) : $this->page([$this->row()], 1));
        $this->sync();
        $this->assertSame([2, 2], [UgvosSyncLog::sole()->records_fetched, Record::count()]);
    }

    public function test_two_runs_never_overlap(): void
    {
        $lock = Cache::lock('ugvos-admission-sync', 60);
        $this->assertTrue($lock->get());
        $this->lead();
        $this->sync(); // Sends nothing: a request would fail this test.
        $this->assertSame(UgvosSyncLog::PENDING, UgvosSyncLog::sole()->status);
        $lock->release();
    }

    public function test_production_refuses_plain_http(): void
    {
        config(['ugvos.base_url' => 'http://ugvos.test']);
        $this->app->detectEnvironment(fn () => 'production');
        $this->expectExceptionMessage('https://');
        app(UgvosClient::class)->lookup('phones', ['01712345678']);
    }

    // ---- Progress and history -----------------------------------------------

    public function test_a_run_counts_its_work_date_by_date(): void
    {
        $this->lead(['created_at' => '2027-01-10 05:00:00']);
        $this->lead(['phone' => '01900000000', 'name' => 'Mita', 'created_at' => '2027-01-10 06:00:00']);
        $this->lead(['phone' => '01811111111', 'name' => 'Last', 'created_at' => '2027-01-12 05:00:00']);
        $this->fakeUgvosWith([$this->row()]);
        $sync = app(AdmissionSync::class);
        $run = $sync->open(UgvosSyncLog::MANUAL);
        $this->assertSame([UgvosSyncLog::PENDING, 0, null], [$run->status, $run->percent(), $run->total_records]);

        // No time at all: one lead at a time, and it says what it has done.
        $seen = [];
        do {
            $done = $sync->advance($run, 0);
            $saved = $run->fresh();
            $seen[] = [$saved->status, $saved->current_lead_date->toDateString(), $saved->current_date_processed, $saved->records_processed, $saved->lead_dates_left, $saved->percent()];
        } while (! $done && count($seen) < 10);
        $this->assertSame([
            ['matching', '2027-01-10', 1, 1, 2, 33],
            ['matching', '2027-01-10', 2, 2, 1, 66],
            ['matching', '2027-01-12', 1, 3, 0, 99],
            ['completed', '2027-01-12', 1, 3, 0, 100],
        ], $seen);
    }

    public function test_failed_leads_are_named_and_can_be_retried(): void
    {
        $lead = $this->lead();
        $rows = [$this->row(['application_status' => 'nonsense'])];
        $this->fakeUgvos($rows);
        $this->sync();
        $item = UgvosSyncItem::sole();
        $this->assertSame(['failed', 'Application 1: The selected application status is invalid.'], [$item->status, $item->message]);
        $this->assertTrue(UgvosSyncLog::sole()->canBeRetried());

        // Sent well now, but matching breaks.
        $rows = [$this->row()];
        $rules = config('ugvos.matching.rules');
        config(['ugvos.matching.rules' => null]);
        app(AdmissionSync::class)->retry(UgvosSyncLog::sole());
        $this->sync();
        $this->assertStringContainsString('could not be matched', $item->fresh()->message);

        config(['ugvos.matching.rules' => $rules]);
        app(AdmissionSync::class)->retry(UgvosSyncLog::sole());
        $this->sync();
        $this->assertSame(['matched', 3, $lead->id], [$item->fresh()->status, $item->fresh()->attempts, Mapping::sole()->affiliate_lead_id]);
        $this->assertNull(Record::sole()->failed_at);
        $this->assertFalse(UgvosSyncLog::sole()->canBeRetried());
    }

    public function test_only_one_run_is_active_at_a_time(): void
    {
        $sync = app(AdmissionSync::class);
        $run = $sync->open(UgvosSyncLog::MANUAL);
        $this->assertTrue($sync->open(UgvosSyncLog::SCHEDULED)->is($run));

        $old = UgvosSyncLog::create(['sync_type' => 'manual', 'status' => UgvosSyncLog::COMPLETED, 'records_failed' => 1]);
        $old->items()->create(['affiliate_lead_id' => $this->lead()->id, 'lead_date' => '2027-01-10', 'status' => 'failed']);
        try {
            $sync->retry($old);
            $this->fail('Two runs were active.');
        } catch (DomainException $error) {
            $this->assertStringContainsString('Another synchronization is running', $error->getMessage());
        }

        // Nothing is left to do for a finished run.
        $run->update(['status' => UgvosSyncLog::COMPLETED]);
        $sync->work();
        $this->assertSame(2, UgvosSyncLog::count());
    }

    public function test_the_page_follows_a_run_and_the_history_opens_it(): void
    {
        $lead = $this->lead();
        $this->lead(['phone' => '01900000000', 'name' => 'Mita', 'created_at' => '2027-01-12 05:00:00']);
        $this->actingAs($this->admin());
        $this->fakeUgvosWith([$this->row(['application_status' => 'nonsense'])]);

        $sync = Livewire::test(ListAdmissions::class)->callAction('sync');
        $run = UgvosSyncLog::sole();
        $sync->assertRedirect(AdmissionSyncRunResource::getUrl('view', ['record' => $run]));
        // The progress is on the history and the run's page; the list only says that it is not finished.
        $this->get('/admin/admission-integration')->assertSee('SYNC-0001 is not finished yet')->assertSee('Continue sync')->assertDontSee('Leads processed');

        $panel = Livewire::test(SyncProgress::class)->assertSee('Waiting to start')->assertSee('0%')->assertSeeHtml('wire:poll.1s')->assertSee('Keep this page open');
        // Without a queue: the panel's own poll does the work. Someone else is busy, so it only shows what is saved.
        app(AdmissionSync::class)->advance($run, 0);
        $busy = Cache::lock('ugvos-admission-sync', 60);
        $busy->get();
        $panel->call('poll')->assertSee('Matching PR leads')->assertSeeHtmlInOrder(['Current lead date', '10 Jan 2027', '1 / 1 leads'])
            ->assertSeeHtmlInOrder(['Leads processed', '1 / 2', 'Lead dates left', '1 / 2', 'Candidates from UGVOS', '<dd>1</dd>'])->assertNotDispatched('admissions-synced');
        $busy->release();
        $panel->call('poll')->assertSee('Synchronization completed')->assertSee('100%')->assertDispatched('admissions-synced')
            ->assertDontSeeHtml('wire:poll.1s')->assertDontSee('secret-token');

        $this->get('/admin/admission-sync-history')->assertOk()->assertSee($run->reference())->assertSee('Leads processed');
        $this->get("/admin/admission-sync-history/{$run->id}")->assertOk()->assertSeeInOrder(['Leads processed', 'Run information', 'Started by']);
        Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $run->fresh(), 'pageClass' => ViewAdmissionSyncRun::class])
            ->assertSee([$lead->reference, $lead->name, '017*****678', $lead->affiliate->user->name])->assertDontSee('01712345678')
            ->assertSee('The selected application status is invalid.')->assertTableActionHidden('admission', UgvosSyncItem::firstWhere('affiliate_lead_id', $lead->id));
        Livewire::test(ViewAdmissionSyncRun::class, ['record' => $run->id])->callAction('retry');
        $this->assertSame(UgvosSyncLog::FETCHING, $run->fresh()->status);
    }

    public function test_the_run_page_opens_the_admission_found_for_a_lead(): void
    {
        $this->lead(['father' => null]);
        $this->actingAs($this->admin());
        $this->fakeUgvosWith([$this->row()]);
        $this->sync();
        Livewire::test(ItemsRelationManager::class, ['ownerRecord' => UgvosSyncLog::sole(), 'pageClass' => ViewAdmissionSyncRun::class])
            ->callTableAction('admission', UgvosSyncItem::sole())
            ->assertRedirect('/admin/admission-integration/'.Record::sole()->id);
    }

    public function test_the_history_and_progress_need_the_same_permissions(): void
    {
        $run = UgvosSyncLog::create(['sync_type' => 'manual', 'status' => UgvosSyncLog::FAILED, 'error_summary' => 'UGVOS could not be reached.']);
        $this->actingAs($this->staff([]));
        $this->get('/admin/admission-sync-history')->assertForbidden();
        $this->get("/admin/admission-sync-history/{$run->id}")->assertForbidden();
        Livewire::test(SyncProgress::class)->assertForbidden();

        // Looking on is not starting.
        $this->actingAs($this->staff(['view_any_ugvos_admission_record']));
        $this->get("/admin/admission-sync-history/{$run->id}")->assertOk()->assertSee('UGVOS could not be reached.');
        Livewire::test(ViewAdmissionSyncRun::class, ['record' => $run->id])->assertActionHidden('retry');

        // Nor does their open page do any work.
        $this->lead();
        app(AdmissionSync::class)->open(UgvosSyncLog::MANUAL);
        Livewire::test(SyncProgress::class)->call('poll')->assertSee('Waiting to start')->assertDontSee('Keep this page open');
        $this->assertSame(UgvosSyncLog::PENDING, UgvosSyncLog::latest('id')->first()->status);
    }

    public function test_the_command_does_a_whole_run(): void
    {
        $this->lead();
        $this->fakeUgvosWith([$this->row()]);
        $this->artisan('ugvos:sync --scheduled')->expectsOutputToContain('SYNC-0001: completed, 1 of 1 leads, 1 matched.')->assertSuccessful();
        $this->assertSame(UgvosSyncLog::SCHEDULED, UgvosSyncLog::sole()->sync_type);
    }

    public function test_the_policies_follow_the_three_permissions(): void
    {
        $record = $this->record();
        $run = UgvosSyncLog::create(['sync_type' => 'manual', 'status' => UgvosSyncLog::FAILED]);
        // look at admissions, look at history, review, sync, retry
        $may = fn (User $user) => [
            $user->can('viewAny', Record::class) && $user->can('view', $record), $user->can('viewAny', UgvosSyncLog::class) && $user->can('view', $run),
            $user->can('update', $record), $user->can('sync', Record::class), $user->can('retry', $run),
        ];
        [$view, $review, $sync] = ['view_any_ugvos_admission_record', 'update_ugvos_admission_record', 'sync_ugvos_admission_record'];

        $this->assertSame([false, false, false, false, false], $may($this->staff([])));
        $this->assertSame([true, true, false, false, false], $may($this->staff([$view])));
        $this->assertSame([true, true, true, false, false], $may($this->staff([$view, $review])));
        $this->assertSame([true, true, false, true, true], $may($this->staff([$view, $sync])));
        // Without the right to look, the others open nothing.
        $this->assertSame([false, false, false, false, false], $may($this->staff([$review, $sync])));

        $admin = $this->admin();
        $this->assertSame([true, true, true, true, true], $may($admin));
        // The records are UGVOS's and the history is the audit trail: not even an administrator adds or deletes.
        foreach ([$record, $run] as $model) {
            $this->assertFalse($admin->can('create', $model::class) || $admin->can('delete', $model) || $admin->can('deleteAny', $model::class));
        }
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
        $this->assertSame(['manual', auth()->id()], [UgvosSyncLog::sole()->sync_type, UgvosSyncLog::sole()->user_id]);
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
        $page()->assertSee('Called the father')->assertSeeInOrder(['Before the PR gets the reward', 'Admission approved', 'Pending', 'Not yet', 'Not set yet', 'Lead registered at least 12 hours before the application', 'Complete'])->assertActionHidden('confirmMatch');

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

    private function page(array $rows, ?int $next = null)
    {
        return Http::response(['success' => true, 'data' => $rows, 'meta' => ['next_after' => $next, 'has_more' => $next !== null]]);
    }

    /** UGVOS with these admissions: it returns only the ones asked for. $rows may change between runs. */
    private function fakeUgvos(array &$rows, ?callable $before = null): void
    {
        Http::fake(function (Request $request) use (&$rows, $before) {
            $this->assertSame(['POST', 'https://ugvos.test/api/v1/integrations/ugv-rich/admissions/lookup'], [$request->method(), $request->url()]);
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer secret-token'));

            return ($before ? $before($request) : null) ?? $this->page(array_values(array_filter($rows, fn (array $row) => isset($request['phones'])
                ? in_array(BangladeshPhone::normalize($row['phone']), $request['phones'], true)
                : in_array($row['application_id'], $request['application_ids'], true))));
        });
    }

    private function fakeUgvosWith(array $rows, ?callable $before = null): void
    {
        $this->fakeUgvos($rows, $before);
    }

    /** @return list<list<string>> the phone numbers of each request, in order */
    private function asked(): array
    {
        return Http::recorded(fn (Request $request) => isset($request['phones']))->map(fn (array $pair) => $pair[0]['phones'])->values()->all();
    }

    private function match(Record $record): string
    {
        app(AdmissionMatcher::class)->forgetLeads();

        return app()->make(AdmissionMatcher::class)->match($record->refresh());
    }

    private function sync(string $type = UgvosSyncLog::MANUAL): void
    {
        app(AdmissionSync::class)->open($type);
        app(AdmissionSync::class)->work(35);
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

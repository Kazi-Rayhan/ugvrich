<?php

namespace App\Http\Controllers;

use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateWithdrawal;
use App\Support\PrServices;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * The affiliate partner dashboard: an overview, the programmes to join, the
 * leads a partner records, the wallet they withdraw from and their profile.
 * Every route sits behind EnsureAffiliate.
 */
class AffiliateDashboardController extends Controller
{
    public function index(Request $request)
    {
        $affiliate = $this->affiliate($request);
        $counts = $affiliate->leads()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        // Rewards paid into the wallet over the last six months, oldest first.
        $months = collect(range(5, 0))->map(fn ($back) => now()->startOfMonth()->subMonths($back));
        $paid = $affiliate->leads()->where('status', AffiliateLead::PAID)->where('paid_at', '>=', $months->first())
            ->get(['paid_at', 'reward_minor'])
            ->groupBy(fn ($lead) => $lead->paid_at->format('Y-m'))
            ->map(fn ($leads) => (int) $leads->sum('reward_minor'));
        $earnings = $months->map(fn (Carbon $month) => [
            'label' => $month->translatedFormat('M'),
            'minor' => $paid[$month->format('Y-m')] ?? 0,
            'current' => $month->isSameMonth(now()),
        ]);

        return view('affiliate.dashboard.index', [
            'affiliate' => $affiliate,
            'stats' => [
                'balance' => $affiliate->balanceMinor(),
                'pending' => ($counts[AffiliateLead::PENDING] ?? 0) + ($counts[AffiliateLead::REVIEW] ?? 0) + ($counts[AffiliateLead::ADMITTED] ?? 0),
                'confirmed' => ($counts[AffiliateLead::CONFIRMED] ?? 0) + ($counts[AffiliateLead::PAID] ?? 0),
                'earned' => $affiliate->earnedMinor(),
                'points' => (int) $affiliate->leads()->where('status', AffiliateLead::PAID)->sum('points'),
                'verified' => $counts[AffiliateLead::PAID] ?? 0,
            ],
            'recent' => $affiliate->leads()->with('programmeRecord')->latest()->take(5)->get(),
            'admission' => AffiliateProgramme::admissionSlugs(),
            'redemption' => $affiliate->withdrawals()->latest('id')->first(),
            'earnings' => $earnings,
            'joined' => $request->session()->get('affiliate_joined'),
            'featured' => AffiliateProgramme::live()->where('slug', AffiliateProgramme::ADMISSION_GROUP)->with('liveChildren')->first(),
        ]);
    }

    public function programmes(Request $request)
    {
        return view('affiliate.dashboard.programmes', [
            'affiliate' => $this->affiliate($request),
            'programmes' => AffiliateProgramme::live()->topLevel()->with('liveChildren')->get(),
            'serviceGroups' => PrServices::groups(),
        ]);
    }

    /** A live programme, or a closed one the partner had joined, so its history stays reachable. */
    public function programme(Request $request, string $programme)
    {
        $affiliate = $this->affiliate($request);
        $programme = AffiliateProgramme::where('slug', $programme)->with(['liveChildren', 'parent.liveChildren'])->firstOrFail();
        abort_unless($programme->isLive() || ($programme->status === AffiliateProgramme::CLOSED && $affiliate->hasJoined($programme->slug)), 404);

        // The Admission Ambassador programme opens in full, as on its public page, with the PR's own actions.
        if ($family = $programme->admissionFamily()) {
            return view('affiliate.dashboard.ambassador', [
                'programme' => $programme,
                'family' => $family,
                'universities' => $family->liveChildren,
                'rules' => $programme->is($family) ? ($family->liveChildren->first() ?? $family) : $programme,
                'affiliate' => $affiliate,
                'joined' => $affiliate->enrolments->where('status', '!=', AffiliateEnrolment::DECLINED)->pluck('programme')->all(),
            ]);
        }

        return view('affiliate.dashboard.programme', [
            'affiliate' => $affiliate,
            'programme' => $programme,
            'serviceGroups' => $programme->slug === AffiliateProgramme::CONSULTANCY ? PrServices::groups() : [],
        ]);
    }

    /** One click joins a programme; rewards still depend on UGV RICH confirming each result. */
    public function join(Request $request)
    {
        $affiliate = $this->affiliate($request);
        if ($reason = $affiliate->cannotSendReason()) {
            return redirect()->route('affiliate.profile')->with('error', $reason);
        }
        $programme = $request->validate([
            'programme' => ['required', Rule::in(AffiliateEnrolment::programmes())],
        ])['programme'];

        $affiliate->enrolments()->firstOrCreate(
            ['programme' => $programme],
            ['status' => AffiliateEnrolment::APPROVED, 'approved_at' => now()],
        );

        $name = AffiliateProgramme::firstWhere('slug', $programme)->title;

        return back(fallback: route('affiliate.programmes.index'))
            ->with('status', __('affiliate.dashboard.joined', ['programme' => $name]));
    }

    public function leads(Request $request)
    {
        $affiliate = $this->affiliate($request);
        $status = $request->query('status');
        $status = in_array($status, AffiliateLead::STATUSES, true) ? $status : null;

        return view('affiliate.dashboard.leads', [
            'affiliate' => $affiliate,
            'counts' => $affiliate->leads()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'leads' => $affiliate->leads()->with('programmeRecord')->when($status, fn ($q) => $q->where('status', $status))->latest()->paginate(20)->withQueryString(),
            'status' => $status,
            'admission' => AffiliateProgramme::admissionSlugs(),
            'joinedProgrammes' => $this->joinedProgrammes($affiliate),
            'newFor' => $request->query('new'),
        ]);
    }

    public function storeLead(Request $request)
    {
        $affiliate = $this->affiliate($request);
        $joined = $this->joinedProgrammes($affiliate);
        $programme = $joined[$request->input('programme')] ?? null;
        $programme?->load('fields');
        // The course must be one the chosen level offers: an undergraduate admission names a bachelor's programme.
        $offered = config('rich.ugv_courses', []);
        $courses = $programme?->asks_course
            ? ($offered[$request->input('level')] ?? array_merge(...array_values($offered)))
            : null;

        // Numbers may be typed in Bangla digits.
        if ($programme && is_array($answers = $request->input('answers'))) {
            foreach ($programme->fields->where('type', 'number') as $field) {
                if (is_string($answers[$field->id] ?? null)) {
                    $answers[$field->id] = str_replace([',', ' '], '', strtr($answers[$field->id], ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']));
                }
            }
            $request->merge(['answers' => $answers]);
        }

        // A programme with one rate (Kingston: every class alike) needs no choice of level.
        if ($programme?->hasTiers() && count($tiers = $programme->tiers()) === 1) {
            $request->merge(['level' => array_key_first($tiers)]);
        }

        $data = $request->validateWithBag('lead', [
            'programme' => ['required', Rule::in(array_keys($joined)), function (string $attribute, mixed $value, \Closure $fail) use ($programme, $affiliate) {
                if ($message = $affiliate->cannotSendReason() ?? $programme?->leadWindowMessage()) {
                    $fail($message);
                }
            }],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9০-৯+\-\s()]{6,40}$/u', function (string $attribute, mixed $value, \Closure $fail) use ($programme, $affiliate, $request) {
                $key = AffiliateLead::phoneKey(is_string($value) ? $value : null);
                if ($programme === null || $key === null) {
                    return;
                }
                // One lead per number: the first valid one counts (proposal 4.গ).
                if (AffiliateLead::where('programme', $programme->slug)->where('phone_key', $key)->where('status', '!=', AffiliateLead::NOT_CONFIRMED)->exists()) {
                    $fail(__('affiliate.leads.duplicate'));
                } elseif (in_array($key, array_filter([AffiliateLead::phoneKey($affiliate->phone), AffiliateLead::phoneKey($request->user()->phone ?? null)]), true)) {
                    $fail(__('affiliate.leads.self'));
                }
            }],
            'level' => $programme?->hasTiers() ? ['required', Rule::in(array_keys($programme->tiers()))] : ['exclude'],
            'course' => $courses ? ['required', Rule::in($courses)] : ['exclude'],
        ] + ($programme?->answerRules() ?? []),
            ['programme.in' => __('affiliate.dashboard.lead_join_first')],
            ['level' => __('affiliate.leads.level')] + ($programme?->answerAttributes() ?? []),
        );

        $affiliate->leads()->create([
            'programme' => $programme->slug,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'level' => $data['level'] ?? null,
            'points' => isset($data['level']) ? $programme->pointsFor($data['level']) : null,
            'interest' => $data['course'] ?? null,
            'answers' => $programme->answersFrom($data['answers'] ?? [], $affiliate->id) ?: null,
            'status' => AffiliateLead::PENDING,
        ]);

        return redirect()->route('affiliate.leads.index')->with('status', __('affiliate.dashboard.lead_saved'));
    }

    public function wallet(Request $request)
    {
        $affiliate = $this->affiliate($request);

        return view('affiliate.dashboard.wallet', [
            'affiliate' => $affiliate,
            'balance' => $affiliate->balanceMinor(),
            'withdrawals' => $affiliate->withdrawals()->latest()->take(10)->get(),
            'minimum' => AffiliateWithdrawal::minimumMinor(),
            'mobileMax' => AffiliateWithdrawal::mobileMaxMinor(),
            // The last account used, to fill the form again.
            'lastBank' => $affiliate->withdrawals()->where('method', AffiliateWithdrawal::BANK)->latest('id')->first(),
        ]);
    }

    /**
     * A withdrawal request. The amount decides where the money can go: up to
     * the mobile banking limit it goes to the PR's registered bKash or Nagad; above it,
     * only to a bank account.
     */
    public function withdraw(Request $request)
    {
        $affiliate = $this->affiliate($request);
        $digits = ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9'];
        $clean = fn ($value) => is_string($value) ? preg_replace('/[\s-]+/', '', strtr($value, $digits)) : $value;
        $request->merge([
            'amount' => is_string($request->input('amount')) ? str_replace(',', '', strtr($request->input('amount'), $digits)) : $request->input('amount'),
            'account_number' => $clean($request->input('account_number')),
            'routing_number' => $clean($request->input('routing_number')),
        ]);

        $minimum = AffiliateWithdrawal::minimumMinor();
        $amountRules = ['required', 'numeric', 'min:'.($minimum / 100), 'max:10000000'];
        $amount = is_numeric($request->input('amount')) ? (int) round($request->input('amount') * 100) : null;
        $mobile = $amount === null || AffiliateWithdrawal::isMobileAmount($amount);

        // Mobile payouts go only to the bKash or Nagad number registered in the PR's own name (6.4).
        if ($mobile && ! ($affiliate->isComplete() && in_array($affiliate->payout_method, Affiliate::PAYOUT_METHODS, true))) {
            return redirect()->route('affiliate.profile')->with('error', __('affiliate.pr.incomplete'));
        }
        // Admission Ambassador rewards never go to a bank: above the mobile limit, only PR Partnership earnings may.
        if (! $mobile && ! $affiliate->mayUseBank()) {
            throw ValidationException::withMessages(['amount' => __('affiliate.wallet.mobile_only', ['amount' => Affiliate::money(AffiliateWithdrawal::mobileMaxMinor())])])->errorBag('withdraw');
        }

        $data = $request->validateWithBag('withdraw', [
            'amount' => $amountRules,
            'request_key' => ['required', 'uuid'],
        ] + ($mobile ? [] : [
            'bank' => ['required', 'string', 'max:120'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{6,20}$/'],
            'branch' => ['required', 'string', 'max:120'],
            'routing_number' => ['required', 'string', 'regex:/^[0-9]{9}$/'],
        ]), [
            'amount.min' => __('affiliate.wallet.below_minimum', ['amount' => Affiliate::money($minimum)]),
            'routing_number.regex' => __('affiliate.wallet.bad_routing'),
            'account_number.regex' => __('affiliate.wallet.bad_account'),
        ], [
            'bank' => __('affiliate.wallet.bank_name'),
            'account_name' => __('affiliate.wallet.account_name'),
            'account_number' => __('affiliate.wallet.account_number'),
            'branch' => __('affiliate.wallet.branch'),
            'routing_number' => __('affiliate.wallet.routing_number'),
        ]);

        DB::transaction(function () use ($affiliate, $data, $amount, $mobile) {
            // One request at a time per partner, so two tabs cannot both spend the same balance.
            $locked = Affiliate::lockForUpdate()->findOrFail($affiliate->id);
            if (AffiliateWithdrawal::where('request_key', $data['request_key'])->exists()) {
                return;
            }
            if ($amount > $locked->balanceMinor()) {
                throw ValidationException::withMessages(['amount' => __('affiliate.wallet.too_much')])->errorBag('withdraw');
            }

            $locked->withdrawals()->create([
                'amount_minor' => $amount,
                'method' => $mobile ? $locked->payout_method : AffiliateWithdrawal::BANK,
                'destination' => $mobile
                    ? ['number' => $locked->payout_number, 'name' => $locked->user->name]
                    : collect($data)->only(['bank', 'account_name', 'account_number', 'branch', 'routing_number'])->all(),
                'status' => AffiliateWithdrawal::PROCESSING,
                'request_key' => $data['request_key'],
            ]);
        });

        return redirect()->route('affiliate.wallet')->with('status', __('affiliate.wallet.requested'));
    }

    public function profile(Request $request)
    {
        return view('affiliate.dashboard.profile', ['affiliate' => $this->affiliate($request), 'user' => $request->user()]);
    }

    /** Changing the password, on its own screen. */
    public function password(Request $request)
    {
        return view('affiliate.dashboard.password', ['affiliate' => $this->affiliate($request), 'user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $affiliate = $this->affiliate($request);
        $wasComplete = $affiliate->isComplete();
        // Mobile numbers may be typed with Bangla digits, spaces or dashes.
        $request->merge(['payout_number' => AffiliateLead::phoneKey($request->input('payout_number'))]);
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9০-৯+\-\s()]{6,40}$/u'],
            'participant_type' => ['required', Rule::in(Affiliate::TYPES)],
            'identity_number' => ['required', 'string', 'max:40'],
            'date_of_birth' => ['required', 'date', 'after:1900-01-01', 'before_or_equal:'.now()->subYears(Affiliate::MINIMUM_AGE)->toDateString()],
            'address' => ['required', 'string', 'max:255'],
            'payout_method' => ['required', Rule::in(Affiliate::PAYOUT_METHODS)],
            'payout_number' => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
            'agree' => $affiliate->agreed_at ? ['nullable'] : ['accepted'],
        ], [
            'date_of_birth.before_or_equal' => __('affiliate.pr.too_young'),
            'payout_number.regex' => __('affiliate.pr.payout_number_format'),
            'agree.accepted' => __('affiliate.pr.agree_required'),
        ], [
            'participant_type' => __('affiliate.pr.type'),
            'identity_number' => $affiliate->forceFill(['participant_type' => $request->input('participant_type')])->identityLabel(),
            'date_of_birth' => __('affiliate.pr.date_of_birth'),
            'address' => __('affiliate.pr.address'),
            'payout_method' => __('affiliate.pr.payout_method'),
            'payout_number' => __('affiliate.pr.payout_number'),
        ]);
        $affiliate->refresh();

        $request->user()->update(['name' => $data['name']]);
        $affiliate->fill([
            'phone' => $data['phone'],
            'participant_type' => $data['participant_type'],
            'identity_number' => trim($data['identity_number']),
            'date_of_birth' => $data['date_of_birth'],
            'address' => trim($data['address']),
            'payout_method' => $data['payout_method'],
            'payout_number' => $data['payout_number'],
        ]);
        $affiliate->agreed_at ??= now();
        // Who they are or where the money goes changed: staff check again.
        if ($affiliate->verified_at && $affiliate->isDirty(['participant_type', 'identity_number', 'date_of_birth', 'payout_method', 'payout_number'])) {
            $affiliate->verified_at = null;
            $affiliate->verified_by = null;
        }
        $affiliate->save();

        // Details just completed: on to the page they were sent here from, or the dashboard.
        if (! $wasComplete && $affiliate->isComplete()) {
            return redirect()->intended(route('affiliate.dashboard'))->with('status', __('affiliate.profile.completed'));
        }

        return redirect()->route('affiliate.profile')->with('status', __('affiliate.profile.saved'));
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => __('affiliate.join.wrong_password')])->errorBag('password');
        }

        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('affiliate.password')->with('status', __('affiliate.profile.password_saved'));
    }

    private function affiliate(Request $request): Affiliate
    {
        return $request->user()->affiliate->load('enrolments');
    }

    /** @return array<string, AffiliateProgramme> the live programmes this partner has joined, keyed by slug */
    private function joinedProgrammes(Affiliate $affiliate): array
    {
        return AffiliateProgramme::joinable()->get()
            ->filter(fn (AffiliateProgramme $p) => $affiliate->hasJoined($p->slug))
            ->keyBy('slug')
            ->all();
    }
}

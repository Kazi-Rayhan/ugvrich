<?php

namespace App\Http\Controllers;

use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateLead;
use App\Models\AffiliateProgramme;
use App\Models\AffiliateWithdrawal;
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
                'pending' => ($counts[AffiliateLead::PENDING] ?? 0) + ($counts[AffiliateLead::REVIEW] ?? 0),
                'confirmed' => ($counts[AffiliateLead::CONFIRMED] ?? 0) + ($counts[AffiliateLead::PAID] ?? 0),
                'earned' => $affiliate->earnedMinor(),
            ],
            'recent' => $affiliate->leads()->with('programmeRecord')->latest()->take(5)->get(),
            'earnings' => $earnings,
            'joined' => $request->session()->get('affiliate_joined'),
        ]);
    }

    public function programmes(Request $request)
    {
        return view('affiliate.dashboard.programmes', [
            'affiliate' => $this->affiliate($request),
            'programmes' => AffiliateProgramme::live()->get(),
        ]);
    }

    /** A live programme, or a closed one the partner had joined, so its history stays reachable. */
    public function programme(Request $request, string $programme)
    {
        $affiliate = $this->affiliate($request);
        $programme = AffiliateProgramme::where('slug', $programme)->firstOrFail();
        abort_unless($programme->isLive() || ($programme->status === AffiliateProgramme::CLOSED && $affiliate->hasJoined($programme->slug)), 404);

        return view('affiliate.dashboard.programme', [
            'affiliate' => $affiliate,
            'programme' => $programme,
        ]);
    }

    /** One click joins a programme; rewards still depend on UGV RICH confirming each result. */
    public function join(Request $request)
    {
        $affiliate = $this->affiliate($request);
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
        $courses = $programme?->asks_course ? array_keys(config('rich.researcher_registration_departments', [])) : null;

        // Numbers may be typed in Bangla digits.
        if ($programme && is_array($answers = $request->input('answers'))) {
            foreach ($programme->fields->where('type', 'number') as $field) {
                if (is_string($answers[$field->id] ?? null)) {
                    $answers[$field->id] = str_replace([',', ' '], '', strtr($answers[$field->id], ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']));
                }
            }
            $request->merge(['answers' => $answers]);
        }

        $data = $request->validateWithBag('lead', [
            'programme' => ['required', Rule::in(array_keys($joined))],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9০-৯+\-\s()]{6,40}$/u'],
            'course' => $courses ? ['required', Rule::in($courses)] : ['exclude'],
        ] + ($programme?->answerRules() ?? []),
            ['programme.in' => __('affiliate.dashboard.lead_join_first')],
            $programme?->answerAttributes() ?? [],
        );

        $affiliate->leads()->create([
            'programme' => $programme->slug,
            'name' => $data['name'],
            'phone' => $data['phone'],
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
            'minimum' => (int) config('affiliate.minimum_withdrawal_minor', 0),
        ]);
    }

    public function withdraw(Request $request)
    {
        $affiliate = $this->affiliate($request);
        $data = $request->validateWithBag('withdraw', [
            'method' => ['required', Rule::in([AffiliateWithdrawal::BKASH, AffiliateWithdrawal::BANK])],
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'number' => ['exclude_unless:method,bkash', 'required', 'string', 'regex:/^01[3-9][0-9\s-]{8,10}$/'],
            'bank' => ['exclude_unless:method,bank', 'required', 'string', 'max:120'],
            'account_name' => ['exclude_unless:method,bank', 'required', 'string', 'max:150'],
            'account_number' => ['exclude_unless:method,bank', 'required', 'string', 'max:40'],
            'branch' => ['exclude_unless:method,bank', 'nullable', 'string', 'max:120'],
            'request_key' => ['required', 'uuid'],
        ]);
        $amount = (int) round($data['amount'] * 100);
        $minimum = (int) config('affiliate.minimum_withdrawal_minor', 0);

        DB::transaction(function () use ($affiliate, $data, $amount, $minimum) {
            // One request at a time per partner, so two tabs cannot both spend the same balance.
            $locked = Affiliate::lockForUpdate()->findOrFail($affiliate->id);
            if (AffiliateWithdrawal::where('request_key', $data['request_key'])->exists()) {
                return;
            }
            if ($amount < $minimum || $amount > $locked->balanceMinor()) {
                throw ValidationException::withMessages(['amount' => __('affiliate.wallet.too_much')])->errorBag('withdraw');
            }

            $destination = $data['method'] === AffiliateWithdrawal::BKASH
                ? ['number' => $data['number']]
                : collect($data)->only(['bank', 'account_name', 'account_number', 'branch'])->filter()->all();

            $locked->withdrawals()->create([
                'amount_minor' => $amount,
                'method' => $data['method'],
                'destination' => $destination,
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

    public function updateProfile(Request $request)
    {
        $affiliate = $this->affiliate($request);
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9০-৯+\-\s()]{6,40}$/u'],
        ]);

        $request->user()->update(['name' => $data['name']]);
        $affiliate->update(['phone' => $data['phone']]);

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

        return redirect()->route('affiliate.profile')->with('status', __('affiliate.profile.password_saved'));
    }

    private function affiliate(Request $request): Affiliate
    {
        return $request->user()->affiliate->load('enrolments');
    }

    /** @return array<string, AffiliateProgramme> the live programmes this partner has joined, keyed by slug */
    private function joinedProgrammes(Affiliate $affiliate): array
    {
        return AffiliateProgramme::live()->get()
            ->filter(fn (AffiliateProgramme $p) => $affiliate->hasJoined($p->slug))
            ->keyBy('slug')
            ->all();
    }
}

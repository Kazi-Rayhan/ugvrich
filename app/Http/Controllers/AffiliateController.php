<?php

namespace App\Http\Controllers;

use App\Models\Affiliate;
use App\Models\AffiliateEnrolment;
use App\Models\AffiliateProgramme;
use App\Models\Service;
use App\Models\User;
use App\Support\PrServices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Earn with us: the public page, the email-first registration and the
 * affiliate dashboard.
 *
 * Registration asks for the email alone first. An address that already has
 * an account is joined to the programme with that account's password (the
 * email by itself proves nothing); a new address goes on to name, phone and
 * password. Either way the person lands in the affiliate dashboard, signed in.
 */
class AffiliateController extends Controller
{
    private const EMAIL_KEY = 'affiliate_join_email';

    /** A programme chosen on its own page before signing up; requested once the account exists. */
    private const PROGRAMME_KEY = 'affiliate_join_programme';

    public function landing()
    {
        return view('affiliate.landing', [
            'programmes' => AffiliateProgramme::live()->topLevel()->with('liveChildren')->get(),
            'admissionProgramme' => AffiliateProgramme::live()->where('slug', 'admission-ambassador')->first(),
            'serviceGroups' => PrServices::groups(),
        ]);
    }

    public function programme(Request $request, string $programme)
    {
        $programme = AffiliateProgramme::live()->where('slug', $programme)->with(['liveChildren', 'parent.liveChildren'])->firstOrFail();
        $affiliate = $request->user()?->affiliate;

        // The Admission Ambassador group and its universities share one detailed page.
        if ($family = $programme->admissionFamily()) {
            return view('affiliate.ambassador', [
                'programme' => $programme,
                'family' => $family,
                'universities' => $family->liveChildren,
                // The rules are the same at every university; a university page shows its own.
                'rules' => $programme->is($family) ? ($family->liveChildren->first() ?? $family) : $programme,
                'affiliate' => $affiliate,
                'joined' => $affiliate?->enrolments()->where('status', '!=', AffiliateEnrolment::DECLINED)->pluck('programme')->all() ?? [],
            ]);
        }

        return view('affiliate.programme', [
            'programme' => $programme,
            'enrolment' => $affiliate?->enrolments()->where('programme', $programme->slug)->first(),
            'affiliate' => $affiliate,
            'others' => AffiliateProgramme::live()->topLevel()->whereKeyNot(array_filter([$programme->id, $programme->parent_id]))->take(3)->get(),
        ]);
    }

    public function serviceProgramme(Service $service)
    {
        $service->load('category');
        abort_unless($service->is_active && $service->category?->is_active, 404);

        return view('affiliate.service-programme', [
            'service' => $service,
            'programme' => AffiliateProgramme::joinable()->where('slug', AffiliateProgramme::CONSULTANCY)->firstOrFail(),
        ]);
    }

    public function join(Request $request)
    {
        $user = $request->user();
        $chosen = $request->query('programme');
        if (is_string($chosen) && in_array($chosen, AffiliateEnrolment::programmes(), true)) {
            $request->session()->put(self::PROGRAMME_KEY, $chosen);
        }

        if ($user?->isAffiliate()) {
            $this->requestChosenProgramme($request, $user->affiliate);

            return redirect()->route('affiliate.dashboard');
        }

        if ($request->boolean('change')) {
            $request->session()->forget(self::EMAIL_KEY);

            return redirect()->route('affiliate.join');
        }

        $email = $user ? null : $request->session()->get(self::EMAIL_KEY);
        $step = match (true) {
            $user !== null => 'signed-in',
            $email === null => 'email',
            $this->findAccount($email) !== null => 'connect',
            default => 'create',
        };

        return view('affiliate.join', [
            'step' => $step, 'email' => $email, 'user' => $user,
            'chosen' => AffiliateProgramme::joinable()->where('slug', $request->session()->get(self::PROGRAMME_KEY))->first(),
        ]);
    }

    /** Step one: remember the address and decide which form comes next. */
    public function checkEmail(Request $request)
    {
        if ($request->user()) {
            return redirect()->route('affiliate.join');
        }

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $email = $request->validate(['email' => ['required', 'email:rfc', 'max:180']])['email'];
        $request->session()->put(self::EMAIL_KEY, $email);

        return redirect()->route('affiliate.join');
    }

    /** The address has an account: its password confirms the person owns it. */
    public function connect(Request $request)
    {
        $email = $request->session()->get(self::EMAIL_KEY);
        $account = $email ? $this->findAccount($email) : null;
        if (! $account) {
            return redirect()->route('affiliate.join');
        }

        $request->validate(['password' => ['required', 'string']]);
        if (! Hash::check($request->input('password'), $account->password)) {
            throw ValidationException::withMessages(['password' => __('affiliate.join.wrong_password')]);
        }

        Affiliate::enrol($account);

        return $this->signIn($request, $account, 'connected');
    }

    /** A new address: the account and the affiliate role in one go. */
    public function store(Request $request)
    {
        $email = $request->session()->get(self::EMAIL_KEY);
        if (! $email || $request->user()) {
            return redirect()->route('affiliate.join');
        }
        if ($this->findAccount($email)) {
            return redirect()->route('affiliate.join');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9০-৯+\-\s()]{6,40}$/u'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($data, $email) {
            $user = User::query()->createOrFirst(
                ['email' => $email],
                ['name' => $data['name'], 'password' => $data['password'], 'role' => User::AFFILIATE],
            );
            if (! $user->wasRecentlyCreated) {
                return null;
            }
            Affiliate::enrol($user, $data['phone']);

            return $user;
        });

        if (! $user) {
            return redirect()->route('affiliate.join');
        }

        return $this->signIn($request, $user, 'created');
    }

    /** Already signed in with another role: one confirmation adds this one. */
    public function joinSignedIn(Request $request)
    {
        $this->requestChosenProgramme($request, Affiliate::enrol($request->user()));

        return redirect()->route('affiliate.dashboard')->with('affiliate_joined', 'connected');
    }

    private function requestChosenProgramme(Request $request, ?Affiliate $affiliate): void
    {
        $chosen = $request->session()->pull(self::PROGRAMME_KEY);
        if ($affiliate && in_array($chosen, AffiliateEnrolment::programmes(), true)) {
            $affiliate->enrolments()->firstOrCreate(['programme' => $chosen], ['status' => AffiliateEnrolment::APPROVED, 'approved_at' => now()]);
        }
    }

    private function findAccount(string $email): ?User
    {
        return User::whereRaw('LOWER(email) = ?', [Str::lower($email)])->first();
    }

    private function signIn(Request $request, User $user, string $how)
    {
        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->forget(self::EMAIL_KEY);
        $this->requestChosenProgramme($request, $user->affiliate()->first());

        return redirect()->route('affiliate.dashboard')->with('affiliate_joined', $how);
    }
}

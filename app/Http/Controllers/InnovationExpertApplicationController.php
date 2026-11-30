<?php

namespace App\Http\Controllers;

use App\Models\InnovationExpertApplication;
use App\Models\InnovationArea;
use App\Models\User;
use App\Support\InnovationExpertSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class InnovationExpertApplicationController extends Controller
{
    private const SUPPORT = ['Judge ideas (give marks)', 'Guide: idea → prototype', 'Factory & production', 'Patent & legal', 'Business & selling'];

    private const EXPERIENCE = ['Under 2 years', '2–5 years', '5–10 years', '10+ years'];

    private const HOURS = ['Under 5 hours', '5–10 hours', '10–20 hours', '20+ hours'];

    public function create(Request $request)
    {
        $user = $request->user();

        return view('pages.innovation-expert-registration', [
            'areas' => $this->areas(),
            'support' => self::SUPPORT,
            'experience' => self::EXPERIENCE,
            'hours' => self::HOURS,
            'approvedExpert' => $user && InnovationExpertApplication::where('user_id', $user->id)
                ->where('status', 'approved')->exists(),
        ]);
    }

    public function store(Request $request)
    {
        $areas = $this->areas();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email:rfc', 'max:180'],
            'city' => ['required', 'string', 'max:150'],
            'employer' => ['required', 'string', 'max:180'],
            'designation' => ['required', 'string', 'max:180'],
            'affiliation' => ['required', Rule::in(['internal', 'external'])],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'areas' => ['required', 'array', 'min:1', 'max:'.count($areas)],
            'areas.*' => ['required', 'distinct', Rule::in(array_keys($areas))],
            'support' => ['required', 'array', 'min:1', 'max:5'],
            'support.*' => ['required', 'distinct', Rule::in(self::SUPPORT)],
            'experience' => ['required', Rule::in(self::EXPERIENCE)],
            'hours' => ['required', Rule::in(self::HOURS)],
            'skills' => ['required', 'string', 'max:500'],
            'studies' => ['nullable', 'array', 'max:10'],
            'studies.*' => ['required', 'array:title,organization,period'],
            'studies.*.title' => ['required', 'string', 'max:150'],
            'studies.*.organization' => ['required', 'string', 'max:180'],
            'studies.*.period' => ['required', 'string', 'max:80'],
            'jobs' => ['nullable', 'array', 'max:10'],
            'jobs.*' => ['required', 'array:title,organization,period'],
            'jobs.*.title' => ['required', 'string', 'max:150'],
            'jobs.*.organization' => ['required', 'string', 'max:180'],
            'jobs.*.period' => ['required', 'string', 'max:80'],
            'projects' => ['nullable', 'string', 'max:1500'],
            'cv' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'certificates' => ['nullable', 'array', 'max:5'],
            'certificates.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg', 'max:10240'],
            'identity' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'linkedin' => ['nullable', 'url:http,https', 'max:500', 'regex:~^https?://(?:[a-z]{2,3}\.|www\.)?linkedin\.com/in/[^/?#]+(?:[/?#].*)?$~i'],
            'accurate' => ['accepted'],
            'confidential' => ['accepted'],
            'conflict' => ['accepted'],
            'website' => ['nullable', 'size:0'],
        ]);

        $user = $request->user();
        $data['email'] = Str::lower($user?->email ?? $data['email']);
        if (! $user && User::whereRaw('LOWER(email) = ?', [$data['email']])->exists()) {
            throw ValidationException::withMessages(['email' => 'This email already has an account. Sign in before applying.']);
        }
        if (InnovationExpertApplication::where('email', $data['email'])->where('status', '!=', 'declined')->exists()) {
            throw ValidationException::withMessages(['email' => 'An application is already on file for this email. If approved, use your account to sign in.']);
        }
        $data['area_names'] = array_intersect_key($areas, array_flip($data['areas']));

        $proof = [];
        try {
            foreach (['photo', 'cv', 'certificates', 'identity'] as $kind) {
                foreach (Arr::wrap($data[$kind] ?? []) as $file) {
                    $path = $file->store('innovation-expert-applications', 'local');
                    throw_unless($path, new RuntimeException('Unable to store application proof.'));
                    $proof[] = ['kind' => $kind, 'path' => $path, 'name' => $file->getClientOriginalName()];
                }
            }

            $application = InnovationExpertApplication::create([
                ...Arr::only($data, ['name', 'email', 'phone']),
                'details' => Arr::except($data, ['name', 'email', 'phone', 'photo', 'cv', 'certificates', 'identity', 'website']),
                'proof' => $proof,
                'user_id' => $user?->id,
            ]);
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_column($proof, 'path'));
            throw $e;
        }

        return redirect()->route('innovation.experts.register')->with('expert_reference', $application->reference);
    }

    public function dashboard(Request $request, string $section = 'home')
    {
        $application = $request->attributes->get(InnovationExpertApplication::class);

        $assignedIdeas = in_array($section, ['home', 'reviews'], true) && (! $application->engagement || $application->engagement->signed_at)
            ? $application->assignedIdeas()->latest('idea_expert_assignments.created_at')->get()
            : collect();

        return view('pages.innovation-expert-dashboard', compact('application', 'section', 'assignedIdeas'));
    }

    public function signAgreement(Request $request)
    {
        $application = $request->attributes->get(InnovationExpertApplication::class);
        $engagement = $application->engagement;
        abort_unless($engagement, 404);
        abort_if($engagement->signed_at, 409);
        $version = $engagement->version;
        $reviewRules = array_fill_keys(array_map(fn ($index) => 'reviewed.'.$index, array_keys($engagement->terms['sections'])), ['accepted']);
        $data = $request->validate([
            'version' => ['required', Rule::in([$version])],
            ...$reviewRules,
            'terms' => ['accepted'],
            'signature_name' => ['required', 'string', 'max:150'],
            'signature' => ['required', 'string', 'max:180000'],
        ]);

        $bytes = InnovationExpertSignature::png($data['signature']);
        $path = 'innovation-expert-signatures/'.Str::uuid().'.png';
        $storage = Storage::disk('local');
        throw_unless($storage->put($path, $bytes), new RuntimeException('Unable to store the signature.'));
        try {
            DB::transaction(function () use ($application, $request, $version, $data, $path) {
                $current = InnovationExpertApplication::lockForUpdate()->findOrFail($application->id);
                abort_unless($current->status === 'approved' && (int) $current->user_id === (int) $request->user()->id, 403);
                $engagement = $current->engagement()->firstOrFail();
                abort_if($engagement->signed_at || $engagement->version !== $version, 409);
                $engagement->update([
                    'signed_at' => now(),
                    'signed_by' => $request->user()->id,
                    'signature_name' => $data['signature_name'],
                    'signature_path' => $path,
                ]);
            });
        } catch (Throwable $exception) {
            $storage->delete($path);
            throw $exception;
        }

        return redirect()->route('innovation.experts.section', 'agreements')->with('saved', __('innovation_expert.agreement_signed'));
    }

    public function agreementSignature(Request $request)
    {
        $engagement = $request->attributes->get(InnovationExpertApplication::class)->engagement;
        abort_unless($engagement?->signed_at && $engagement->signature_path && Storage::disk('local')->exists($engagement->signature_path), 404);

        return Storage::disk('local')->download($engagement->signature_path, 'innovation-expert-signature.png');
    }

    private function areas(): array
    {
        return InnovationArea::active()->orderBy('sort_order')->orderBy('id')->get()
            ->mapWithKeys(fn (InnovationArea $area) => [$area->slug => $area->name])->all();
    }

    public function proof(Request $request, InnovationExpertApplication $application, int $index)
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $file = $application->proof[$index] ?? null;
        abort_unless($file && Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], $file['name']);
    }
}

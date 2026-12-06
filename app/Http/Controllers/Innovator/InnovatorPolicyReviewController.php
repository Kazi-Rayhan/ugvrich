<?php

namespace App\Http\Controllers\Innovator;

use App\Models\InnovatorRegistrationPolicy;
use App\Models\User;
use App\Support\SignatureImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class InnovatorPolicyReviewController
{
    public function show(Request $request)
    {
        $user = $request->user();
        $policies = InnovatorRegistrationPolicy::current();
        $version = InnovatorRegistrationPolicy::version($policies);
        if ($policies->isEmpty() || ! $user->requiresInnovatorPolicySignature()
            || $user->innovatorPolicySignatures()->where('version', $version)->exists()) {
            return redirect()->route('innovator.dashboard');
        }

        $reviewItems = $policies->mapWithKeys(fn ($policy) => [$policy->id => [
            'title' => app()->isLocale('bn') ? ($policy->title_bn ?: $policy->title) : $policy->title,
            'description' => app()->isLocale('bn') ? ($policy->description_bn ?: $policy->description) : $policy->description,
        ]])->all();

        return view('innovator.policies', compact('version', 'reviewItems'));
    }

    public function acknowledge(Request $request)
    {
        $user = $request->user();
        $policies = InnovatorRegistrationPolicy::current();
        if ($policies->isEmpty() || ! $user->requiresInnovatorPolicySignature()) {
            return redirect()->route('innovator.dashboard');
        }

        $data = $request->validate(['acknowledged' => ['accepted'], 'version' => ['required', 'string', 'size:64']]);
        $version = InnovatorRegistrationPolicy::version($policies);

        if (! hash_equals($version, $data['version'])) {
            throw ValidationException::withMessages(['acknowledged' => __('innovator.policy_review.changed')]);
        }

        if (! $user->innovatorPolicySignatures()->where('version', $version)->exists()) {
            $input = $request->validate([
                ...array_fill_keys($policies->pluck('id')->map(fn ($id) => 'reviewed.'.$id)->all(), ['accepted']),
                'signature' => ['required', 'string', 'max:180000'],
            ], ['reviewed.*.accepted' => __('consultancy_engagement.review_required')]);
            $png = SignatureImage::png($input['signature']);
            $path = 'innovator-policy-signatures/'.Str::uuid().'.png';
            $disk = Storage::disk('local');

            try {
                DB::transaction(function () use ($user, $policies, $version, $png, $path, $disk) {
                    $account = User::query()->lockForUpdate()->findOrFail($user->id);
                    if ($account->innovatorPolicySignatures()->where('version', $version)->exists()) {
                        return;
                    }
                    if (! hash_equals(InnovatorRegistrationPolicy::version(InnovatorRegistrationPolicy::current()), $version)) {
                        throw ValidationException::withMessages(['acknowledged' => __('innovator.policy_review.changed')]);
                    }
                    if (! $disk->put($path, $png)) {
                        throw new RuntimeException('Could not store the innovator policy signature.');
                    }
                    $account->innovatorPolicySignatures()->create([
                        'version' => $version,
                        'policies' => $policies->toArray(),
                        'signature_path' => $path,
                        'signed_at' => now(),
                    ]);
                });
            } catch (Throwable $exception) {
                $disk->delete($path);
                throw $exception;
            }
        }

        return redirect()->route('innovator.dashboard');
    }
}

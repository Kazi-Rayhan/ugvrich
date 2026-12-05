<?php

namespace App\Http\Controllers\Innovator;

use App\Models\InnovatorRegistrationPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class InnovatorPolicyReviewController
{
    public function show()
    {
        $policies = $this->policies();
        $version = $this->version($policies);

        return view('innovator.policies', compact('policies', 'version'));
    }

    public function acknowledge(Request $request)
    {
        $data = $request->validate(['acknowledged' => ['accepted'], 'version' => ['required', 'string', 'size:64']]);

        if (! hash_equals($this->version($this->policies()), $data['version'])) {
            throw ValidationException::withMessages(['acknowledged' => __('innovator.policy_review.changed')]);
        }

        $request->user()->innovatorMembership?->update(['policy_review_required' => false]);

        return redirect()->route('innovator.dashboard');
    }

    private function policies(): Collection
    {
        return InnovatorRegistrationPolicy::query()->orderBy('id')->get(['id', 'title', 'description', 'title_bn', 'description_bn']);
    }

    private function version(Collection $policies): string
    {
        return hash('sha256', $policies->toJson());
    }
}

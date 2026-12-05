<x-innovator-workspace :user="auth()->user()" section="policies" :submit-idea="false">
    <section class="mx-auto w-full max-w-3xl" aria-labelledby="innovator-policy-heading">
        <header class="mb-5">
            <h1 id="innovator-policy-heading" class="font-display text-2xl font-bold text-navy-900">{{ __('innovator.policy_review.title') }}</h1>
            <p class="mt-1 text-sm text-ink-600">{{ __($requiresSignature && $policies->isNotEmpty() ? 'innovator.policy_review.signed_in_lead' : 'innovator.policy_review.lead') }}</p>
        </header>
        @if ($policies->isEmpty())
            <a class="btn-primary mt-5" href="{{ route('innovator.dashboard') }}">{{ __('innovator.policy_review.continue') }}</a>
        @elseif ($requiresSignature)
            <div class="mt-5">
                <x-policy-signing-form
                    :action="route('innovator.policies.acknowledge')"
                    :version="$version"
                    :review-items="$reviewItems"
                    :heading="__('innovator.policy_review.sign_heading')"
                    :submit-label="__('innovator.policy_review.sign_continue')"
                    :instructions="__('innovator.policy_review.confirm_items')"
                    :confirm-all-label="__('innovator.policy_review.confirm_all')"
                    :show-errors="false"
                    form-id="innovator-onboarding"
                    version-field="version"
                    consent-field="acknowledged"
                />
            </div>
        @else
            @foreach ($reviewItems as $item)
                <article class="my-5 rounded-xl border border-ink-200 p-4">
                    <h2 class="font-semibold">{{ $item['title'] }}</h2>
                    <p class="mt-2 whitespace-pre-wrap text-sm leading-relaxed">{{ $item['description'] }}</p>
                </article>
            @endforeach
            <form method="POST" action="{{ route('innovator.policies.acknowledge') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="version" value="{{ $version }}">
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="acknowledged" value="1" required>
                    {{ __('innovator.policy_review.acknowledge') }}
                </label>
                <button type="submit" class="btn-primary">{{ __('innovator.policy_review.continue') }}</button>
            </form>
        @endif
    </section>
</x-innovator-workspace>

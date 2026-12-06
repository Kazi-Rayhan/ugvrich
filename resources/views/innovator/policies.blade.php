<x-innovator-workspace :user="auth()->user()" section="policies" :submit-idea="false">
    <section class="mx-auto w-full max-w-3xl" aria-labelledby="innovator-policy-heading">
        <header class="mb-5">
            <h1 id="innovator-policy-heading" class="font-display text-2xl font-bold text-navy-900">{{ __('innovator.policy_review.title') }}</h1>
            <p class="mt-1 text-sm text-ink-600">{{ __('innovator.policy_review.signed_in_lead') }}</p>
        </header>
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
    </section>
</x-innovator-workspace>

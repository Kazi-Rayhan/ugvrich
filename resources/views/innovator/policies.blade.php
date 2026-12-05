<x-layouts.app :title="__('innovator.policy_review.title')" workspace>
    <section class="mx-auto max-w-3xl px-5 py-12" aria-labelledby="innovator-policy-heading">
        <h1 id="innovator-policy-heading" class="text-3xl font-bold">{{ __('innovator.policy_review.title') }}</h1>
        <p class="mt-2">{{ __('innovator.policy_review.lead') }}</p>
        @forelse ($policies as $policy)
            <article class="my-5 rounded-xl border border-ink-200 p-4">
                <h2 class="font-semibold">{{ app()->isLocale('bn') ? ($policy->title_bn ?: $policy->title) : $policy->title }}</h2>
                <p class="mt-2 whitespace-pre-wrap text-sm leading-relaxed">{{ app()->isLocale('bn') ? ($policy->description_bn ?: $policy->description) : $policy->description }}</p>
            </article>
        @empty
            <a class="btn-primary mt-5" href="{{ route('innovator.dashboard') }}">{{ __('innovator.policy_review.continue') }}</a>
        @endforelse

        @if ($policies->isNotEmpty())
            <form method="POST" action="{{ route('innovator.policies.acknowledge') }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="version" value="{{ $version }}">
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="acknowledged" value="1" required>
                    {{ __('innovator.policy_review.acknowledge') }}
                </label>
                @error('acknowledged')
                    <p class="text-sm text-rose-700" role="alert">{{ $message }}</p>
                @enderror
                <button type="submit" class="btn-primary">{{ __('innovator.policy_review.continue') }}</button>
            </form>
        @endif
    </section>
</x-layouts.app>

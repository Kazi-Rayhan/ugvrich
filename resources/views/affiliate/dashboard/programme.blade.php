@php use App\Models\Affiliate; @endphp

<x-affiliate-dashboard page="programmes" :title="__('affiliate.programmes.'.$key.'.short')">
    <a href="{{ route('affiliate.programmes.index') }}" class="inline-flex items-center gap-1.5 text-[14px] font-semibold text-brand-700 underline-offset-4 hover:underline">
        <x-ui-icon name="arrow-left" class="size-4" /> {{ __('affiliate.dashboard.back') }}
    </a>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(18rem,1fr)]">
        <div class="space-y-5">
            <img src="{{ asset($programme['image']) }}" alt="" width="1600" height="800" class="aspect-[2/1] w-full rounded-2xl object-cover">
            <h2 class="font-display text-[22px] font-bold text-ink-950">{{ __("affiliate.programmes.$key.name") }}</h2>
            @if ($programme['placeholder'])
                <p class="rounded-xl border border-dashed border-ink-300 bg-white p-4 text-[14px] text-ink-600">{{ __('affiliate.programmes.placeholder') }}</p>
            @endif
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="flex items-center gap-3 rounded-2xl border border-ink-200 bg-white p-4">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-gold-100 text-gold-700"><x-ui-icon name="star" class="size-5" /></span>
                    <div class="min-w-0">
                        <p class="font-display text-[17px] font-bold">{{ $programme['reward_minor'] ? Affiliate::money($programme['reward_minor']) : __('affiliate.reward.schedule') }}</p>
                        <p class="text-[13px] text-ink-600">{{ __('affiliate.dashboard.reward_label') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-ink-200 bg-white p-4">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-800"><x-ui-icon name="wallet" class="size-5" /></span>
                    <div class="min-w-0">
                        <p class="font-display text-[17px] font-bold">{{ __('affiliate.dashboard.payout') }}</p>
                        <p class="text-[13px] text-ink-600">{{ __('affiliate.dashboard.payout_label') }}</p>
                    </div>
                </div>
            </div>
            <section class="rounded-2xl border border-ink-200 bg-white p-5 sm:p-6">
                <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.programmes.incentive') }}</h3>
                <ul class="mt-2 list-disc space-y-1.5 pl-5 text-[15px] text-ink-700 marker:text-brand-600">
                    @foreach (__("affiliate.programmes.$key.incentive") as $line)<li>{{ $line }}</li>@endforeach
                </ul>
                <h3 class="mt-5 font-display text-[16px] font-bold">{{ __('affiliate.programmes.who') }}</h3>
                <p class="mt-2 text-[15px] text-ink-700">{{ __("affiliate.programmes.$key.who") }}</p>
                <h3 class="mt-5 font-display text-[16px] font-bold">{{ __('affiliate.programmes.conduct') }}</h3>
                <p class="mt-2 text-[15px] text-ink-700">{{ __("affiliate.programmes.$key.conduct_text") }}</p>
            </section>
        </div>

        <aside class="h-fit space-y-4 rounded-2xl border border-ink-200 bg-white p-5 sm:p-6 lg:sticky lg:top-6">
            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.dashboard.about') }}</h3>
            <p class="text-[15px] text-ink-700">{{ __("affiliate.programmes.$key.tag") }}</p>
            <h3 class="font-display text-[16px] font-bold">{{ __('affiliate.dashboard.how') }}</h3>
            <ol class="list-decimal space-y-2 pl-5 text-[15px] text-ink-700 marker:font-bold marker:text-brand-700">
                @foreach (__("affiliate.programmes.$key.how") as $line)<li>{{ $line }}</li>@endforeach
            </ol>
            @include('affiliate.dashboard.partials.programme-actions', ['key' => $key, 'wide' => true])
        </aside>
    </div>

    @include('affiliate.dashboard.partials.lead-dialog', ['preselect' => $key])
</x-affiliate-dashboard>
